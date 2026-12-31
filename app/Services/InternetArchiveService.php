<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class InternetArchiveService
{
    public function __construct(private ApiLogger $logger) {}

    public function search(string $query): array
    {
        $key = 'archive:search:'.md5(Str::lower(trim($query)));
        $data = Cache::get($key);
        if (! is_array($data)) {
            $data = $this->fetch($query);
            if ($data === null) {
                return [];
            }
            Cache::put($key, $data, 3600);
        }

        return collect($data['response']['docs'] ?? [])->map(fn (array $doc) => [
            'identifier' => (string) ($doc['identifier'] ?? ''),
            'title' => (string) ($doc['title'] ?? $doc['identifier'] ?? 'Sem título'),
            'description' => is_array($doc['description'] ?? null) ? implode(' ', $doc['description']) : ($doc['description'] ?? null),
            'year' => $doc['year'] ?? null,
            'creator' => is_array($doc['creator'] ?? null) ? implode(', ', $doc['creator']) : ($doc['creator'] ?? null),
            'url' => ! empty($doc['identifier']) ? 'https://archive.org/details/'.rawurlencode($doc['identifier']) : null,
        ])->filter(fn ($item) => $item['identifier'] !== '')->values()->all();
    }

    private function fetch(string $query): ?array
    {
        $base = rtrim((string) config('services.internet_archive.base_url'), '/').'/advancedsearch.php';
        $queryString = http_build_query([
            'q' => $query.' AND mediatype:movies',
            'rows' => 12,
            'output' => 'json',
        ]);
        $fields = collect(['identifier', 'title', 'description', 'year', 'creator'])
            ->map(fn (string $field) => 'fl[]='.rawurlencode($field))
            ->implode('&');
        $url = $base.'?'.$queryString.'&'.$fields;
        $started = microtime(true);
        try {
            $response = Http::timeout(10)->retry(2, 200, throw: false)->acceptJson()->get($url);
            $this->logger->record('internet_archive', $url, $response->status(), (int) ((microtime(true) - $started) * 1000), $response->successful() ? null : $response->body());
            $json = $response->successful() ? $response->json() : null;
            return is_array($json) ? $json : null;
        } catch (Throwable $e) {
            $this->logger->record('internet_archive', $url, null, (int) ((microtime(true) - $started) * 1000), $e->getMessage());
            return null;
        }
    }
}
