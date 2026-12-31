<?php
namespace App\Services;

use App\Models\MediaSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Throwable;

class MediaSourceService
{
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

    public function verifyUrl(string $url): bool
    {
        if (! $this->isSafeUrl($url)) {
            return false;
        }
        try {
            $response = Http::timeout(8)->connectTimeout(5)->withOptions(['allow_redirects' => false])->head($url);
            return $response->status() >= 200 && $response->status() < 400;
        } catch (Throwable) {
            return false;
        }
    }

    public function verify(MediaSource $source): bool
    {
        $ok = $this->verifyUrl($source->url);
        $attributes = ['verified_at' => $ok ? now() : null];
        if ($ok && auth()->check()) {
            $attributes['verified_by'] = auth()->id();
        } elseif (! $ok) {
            $attributes['verified_by'] = null;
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
        return $playable->sources()->authorized()->orderByDesc('verified_at')->first();
    }

    public function canPlay(Model $playable): bool
    {
        return $playable->relationLoaded('playableSources')
            ? $playable->playableSources->isNotEmpty()
            : $playable->playableSources()->exists();
    }
}
