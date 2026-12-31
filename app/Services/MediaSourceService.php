<?php
namespace App\Services;

use App\Models\MediaSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class MediaSourceService
{
    private const MAX_REDIRECTS = 5;
    private const MAX_BYTES = 4096;
    private const REDIRECT_STATUSES = [301, 302, 303, 307, 308];
    private const HEAD_FALLBACK_STATUSES = [403, 405, 501];

    public function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }
        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            return false;
        }
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $resolved = @gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
            foreach ((array) @dns_get_record($host, DNS_AAAA) as $record) {
                if (! empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
            if ($ips === []) {
                return false;
            }
        }
        foreach (array_unique($ips) as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }
        return true;
    }

    public function verifyUrl(string $url, string $format = 'mp4'): bool
    {
        return $this->checkUrl($url, $format)['ok'];
    }

    public function checkUrl(string $url, string $format = 'mp4'): array
    {
        $format = in_array($format, ['hls', 'mp4', 'webm'], true) ? $format : 'mp4';
        if (! $this->isSafeUrl($url)) {
            return $this->result(false, 'URL inválida ou não permitida (use http/https público).');
        }
        try {
            $head = $this->follow($url, 'HEAD', false);
            $headNotAllowed = in_array($head['status'] ?? null, self::HEAD_FALLBACK_STATUSES, true);
            if (! $head['ok'] && ! $headNotAllowed) {
                return $this->result(false, $head['error'] ?? 'Falha ao verificar a fonte.', $head['status'] ?? null, $head['content_type'] ?? null);
            }

            $response = null;
            if ($headNotAllowed) {
                $response = $this->follow($url, 'GET', true);
            } elseif ($format === 'hls' || blank($head['content_type'] ?? null)) {
                $response = $this->follow($head['url'] ?? $url, 'GET', true);
            }

            if ($response !== null) {
                if (! $response['ok']) {
                    return $this->result(false, $response['error'] ?? 'Falha ao verificar a fonte.', $response['status'] ?? null, $response['content_type'] ?? null);
                }
            } else {
                $response = $head;
            }

            $contentType = strtolower((string) ($response['content_type'] ?? ''));
            if (! $this->contentTypeAllowed($format, $contentType)) {
                return $this->result(false, 'Content-Type incompatível com o formato '.strtoupper($format).': '.($contentType ?: 'ausente').'.', $response['status'] ?? null, $contentType);
            }

            if ($format === 'hls') {
                $body = ltrim((string) ($response['body'] ?? ''));
                if (! str_starts_with($body, '#EXTM3U')) {
                    return $this->result(false, 'Manifesto HLS não contém #EXTM3U.', $response['status'] ?? null, $contentType);
                }
                if (str_contains($body, '#EXT-X-STREAM-INF')) {
                    $variantUrl = $this->firstVariantUrl($body, $response['url']);
                    if (! $variantUrl) {
                        return $this->result(false, 'Manifesto HLS sem variante para testar.', $response['status'] ?? null, $contentType);
                    }
                    if (! $this->isSafeUrl($variantUrl)) {
                        return $this->result(false, 'Variante HLS aponta para URL não permitida.', $response['status'] ?? null, $contentType);
                    }
                    $variant = $this->follow($variantUrl, 'GET', true);
                    if (! $variant['ok']) {
                        return $this->result(false, 'Variante HLS indisponível: '.($variant['error'] ?? 'falha desconhecida'), $variant['status'] ?? null, $variant['content_type'] ?? null);
                    }
                    $variantType = strtolower((string) ($variant['content_type'] ?? ''));
                    $variantBody = ltrim((string) ($variant['body'] ?? ''));
                    if (! $this->contentTypeAllowed('hls', $variantType) && ! str_starts_with($variantBody, '#EXTM3U')) {
                        return $this->result(false, 'Content-Type da variante HLS incompatível: '.($variantType ?: 'ausente').'.', $variant['status'] ?? null, $variantType);
                    }
                    if (! str_starts_with($variantBody, '#EXTM3U')) {
                        return $this->result(false, 'Variante HLS não contém #EXTM3U.', $variant['status'] ?? null, $variantType);
                    }
                }
            }

            $warning = null;
            if ($format === 'hls' && ! $this->hasCorsOrSameOrigin($response['url'], $response['headers'] ?? [])) {
                $warning = 'HLS sem cabeçalho CORS (Access-Control-Allow-Origin); o navegador pode bloquear a reprodução.';
            }

            return [
                'ok' => true,
                'error' => null,
                'warning' => $warning,
                'status' => $response['status'] ?? null,
                'content_type' => $contentType,
                'url' => $response['url'] ?? $url,
            ];
        } catch (Throwable) {
            return $this->result(false, 'Falha de conexão ao verificar a fonte.');
        }
    }

    public function verify(MediaSource $source): bool
    {
        return $this->recordResult($source, $this->checkUrl($source->url, $source->format));
    }

    public function recordResult(MediaSource $source, array $result): bool
    {
        $ok = (bool) ($result['ok'] ?? false);
        $attributes = [
            'last_tested_at' => now(),
            'last_test_error' => $ok ? null : ($result['error'] ?? 'Falha ao verificar a fonte.'),
            'last_test_warning' => $ok ? ($result['warning'] ?? null) : null,
        ];
        if ($ok) {
            $attributes['verified_at'] = now();
            $attributes['consecutive_failures'] = 0;
            if (auth()->check()) {
                $attributes['verified_by'] = auth()->id();
            }
            if ($source->auto_disabled) {
                $attributes['active'] = true;
                $attributes['auto_disabled'] = false;
            }
        } else {
            $failures = (int) $source->consecutive_failures + 1;
            $attributes['verified_at'] = null;
            $attributes['verified_by'] = null;
            $attributes['consecutive_failures'] = $failures;
            if ($failures >= 3 && $source->active) {
                $attributes['active'] = false;
                $attributes['auto_disabled'] = true;
            }
        }
        $source->forceFill($attributes)->save();
        return $ok;
    }

    public function authorizeUrl(string $url, string $license): bool
    {
        return trim($license) !== '' && $this->isSafeUrl($url);
    }

    public function playableSource(Model $playable): ?MediaSource
    {
        return $playable->sources()->authorized()->prioritized()->first();
    }

    public function playableSources(Model $playable): Collection
    {
        return $playable->sources()->authorized()->prioritized()->get();
    }

    public function canPlay(Model $playable): bool
    {
        return $playable->relationLoaded('playableSources')
            ? $playable->playableSources->isNotEmpty()
            : $playable->playableSources()->exists();
    }

    private function follow(string $url, string $method, bool $withRange): array
    {
        $current = $url;
        $redirects = 0;
        while (true) {
            if (! $this->isSafeUrl($current)) {
                return $this->result(false, 'URL de redirecionamento não permitida (SSRF).');
            }
            $client = Http::timeout(8)
                ->connectTimeout(5)
                ->accept('*/*')
                ->withOptions(['allow_redirects' => false, 'stream' => $withRange && $method === 'GET']);
            if ($method === 'GET') {
                $client = $client->withHeaders(array_filter([
                    'Range' => $withRange ? 'bytes=0-'.(self::MAX_BYTES - 1) : null,
                    'Origin' => $this->appOrigin(),
                ]));
            }
            $response = $method === 'HEAD' ? $client->head($current) : $client->get($current);
            $status = $response->status();
            $headers = $response->headers();
            $contentType = $this->firstHeader($headers, 'content-type');

            if (in_array($status, self::REDIRECT_STATUSES, true)) {
                if ($method === 'GET') {
                    $this->closeBody($response);
                }
                if ($redirects >= self::MAX_REDIRECTS) {
                    return $this->result(false, 'Muitos redirecionamentos (máximo '.self::MAX_REDIRECTS.').', $status, $contentType);
                }
                $location = $this->firstHeader($headers, 'location');
                if (blank($location)) {
                    return $this->result(false, 'Redirecionamento sem destino (Location).', $status, $contentType);
                }
                $next = $this->resolveUrl($current, $location);
                if (! $this->isSafeUrl($next)) {
                    return $this->result(false, 'Redirecionamento para URL não permitida (SSRF).', $status, $contentType);
                }
                $current = $next;
                $redirects++;
                continue;
            }

            if ($status < 200 || $status >= 300) {
                if ($method === 'GET') {
                    $this->closeBody($response);
                }
                return $this->result(false, 'A fonte respondeu HTTP '.$status.'.', $status, $contentType);
            }

            $body = '';
            if ($method === 'GET') {
                $body = $this->readLimited($response);
            }

            return [
                'ok' => true,
                'error' => null,
                'status' => $status,
                'content_type' => $contentType,
                'headers' => $headers,
                'url' => $current,
                'body' => $body,
            ];
        }
    }

    private function readLimited(Response $response): string
    {
        $psr = $response->toPsrResponse();
        $body = $psr->getBody();
        $contents = '';
        try {
            if ($body->isSeekable()) {
                $body->rewind();
            }
            while (! $body->eof() && strlen($contents) < self::MAX_BYTES) {
                $chunk = $body->read(self::MAX_BYTES - strlen($contents));
                if ($chunk === '') {
                    break;
                }
                $contents .= $chunk;
            }
        } finally {
            $this->closeBody($response);
        }
        return $contents;
    }

    private function closeBody(Response $response): void
    {
        try {
            $response->toPsrResponse()->getBody()->close();
        } catch (Throwable) {
        }
    }

    private function contentTypeAllowed(string $format, string $contentType): bool
    {
        $type = strtolower(trim(explode(';', $contentType)[0] ?? ''));
        if ($type === '') {
            return false;
        }
        if ($format === 'hls') {
            return str_contains($type, 'mpegurl')
                || in_array($type, ['application/vnd.apple.mpegurl', 'application/x-mpegurl', 'audio/mpegurl', 'audio/x-mpegurl', 'application/octet-stream', 'text/plain'], true);
        }
        if ($format === 'webm') {
            return in_array($type, ['video/webm', 'application/octet-stream'], true);
        }
        return in_array($type, ['video/mp4', 'application/octet-stream'], true);
    }

    private function firstVariantUrl(string $manifest, string $manifestUrl): ?string
    {
        $lines = preg_split('/\r\n|\r|\n/', $manifest) ?: [];
        $expect = false;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '#EXT-X-STREAM-INF')) {
                $expect = true;
                continue;
            }
            if ($expect) {
                if (str_starts_with($line, '#')) {
                    continue;
                }
                return $this->resolveUrl($manifestUrl, $line);
            }
        }
        return null;
    }

    private function resolveUrl(string $base, string $location): string
    {
        $location = trim($location);
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location)) {
            return $location;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        if (str_contains($host, ':') && ! str_starts_with($host, '[')) {
            $host = '['.$host.']';
        }
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }
        if (str_starts_with($location, '/')) {
            return $scheme.'://'.$host.$port.$location;
        }
        $path = $parts['path'] ?? '/';
        $dir = preg_replace('#/[^/]*$#', '/', $path) ?: '/';
        return $scheme.'://'.$host.$port.$dir.$location;
    }

    private function appOrigin(): string
    {
        $parts = parse_url((string) config('app.url'));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return 'http://localhost';
        }
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        return strtolower($parts['scheme'].'://'.$parts['host'].$port);
    }

    private function hasCorsOrSameOrigin(string $url, array $headers): bool
    {
        $parts = parse_url($url);
        if (is_array($parts) && ! empty($parts['host'])) {
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';
            $origin = strtolower(($parts['scheme'] ?? 'https').'://'.$parts['host'].$port);
            if ($origin === $this->appOrigin()) {
                return true;
            }
        }
        $acao = trim((string) $this->firstHeader($headers, 'access-control-allow-origin'));
        return $acao === '*' || ($acao !== '' && strtolower($acao) === $this->appOrigin());
    }

    private function firstHeader(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $values) {
            if (strtolower((string) $key) === strtolower($name)) {
                return is_array($values) ? (($values[0] ?? '') !== '' ? (string) $values[0] : null) : (string) $values;
            }
        }
        return null;
    }

    private function result(bool $ok, ?string $error, ?int $status = null, ?string $contentType = null): array
    {
        return [
            'ok' => $ok,
            'error' => $error,
            'status' => $status,
            'content_type' => $contentType,
        ];
    }
}
