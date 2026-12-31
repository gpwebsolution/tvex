<?php
namespace App\Services;

use App\Services\Contracts\CatalogProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TVMazeService implements CatalogProvider
{
    public function __construct(private ApiLogger $logger) {}

    public function search(string $query): array
    {
        $data = Cache::remember('tvmaze:search:'.md5(Str::lower(trim($query))), 3600, fn () => $this->request('/search/shows', ['q' => $query]));
        return collect($data ?? [])->map(fn (array $row) => $this->normalizeShow($row['show'] ?? []))->filter()->values()->all();
    }

    public function find(string $id): ?array
    {
        $data = Cache::remember('tvmaze:show:'.$id, 3600, fn () => $this->request('/shows/'.rawurlencode($id), ['embed[]' => 'episodes']));
        return $data ? $this->normalizeShow($data, true) : null;
    }

    public function normalizeShow(array $show, bool $details = false): ?array
    {
        if (empty($show['id']) || empty($show['name'])) {
            return null;
        }
        $result = [
            'tvmaze_id' => (int) $show['id'],
            'title' => (string) $show['name'],
            'slug' => Str::slug($show['name']).'-'.$show['id'],
            'overview' => isset($show['summary']) ? trim(strip_tags((string) $show['summary'])) : null,
            'released_on' => $show['premiered'] ?? null,
            'rating' => isset($show['rating']['average']) ? round((float) $show['rating']['average'], 1) : null,
            'poster_url' => $this->safeUrl($show['image']['medium'] ?? null),
            'backdrop_url' => $this->safeUrl($show['image']['original'] ?? null),
            'genres' => collect($show['genres'] ?? [])->filter(fn ($g) => is_string($g))->map(fn ($g) => trim($g))->filter()->values()->all(),
            'seasons' => [],
        ];
        if ($details) {
            $episodes = collect($show['_embedded']['episodes'] ?? [])->groupBy('season');
            foreach ($episodes as $seasonNumber => $items) {
                $result['seasons'][] = [
                    'number' => (int) $seasonNumber,
                    'title' => 'Temporada '.$seasonNumber,
                    'episodes' => $items->map(fn (array $ep) => [
                        'number' => (int) ($ep['number'] ?? 0),
                        'title' => (string) ($ep['name'] ?? 'Episódio'),
                        'overview' => isset($ep['summary']) ? trim(strip_tags((string) $ep['summary'])) : null,
                        'runtime' => $ep['runtime'] ?? null,
                        'image_url' => $this->safeUrl($ep['image']['medium'] ?? null),
                    ])->values()->all(),
                ];
            }
        }
        return $result;
    }

    private function safeUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }
        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? $url : null;
    }

    private function request(string $path, array $query = []): ?array
    {
        $url = rtrim((string) config('services.tvmaze.base_url'), '/').$path;
        $started = microtime(true);
        try {
            $response = Http::timeout(10)
                ->retry(2, 200, throw: false)
                ->acceptJson()
                ->get($url, $query);
            $this->logger->record('tvmaze', $url, $response->status(), (int) ((microtime(true) - $started) * 1000), $response->successful() ? null : $response->body());
            if (! $response->successful()) {
                return null;
            }
            $json = $response->json();
            return is_array($json) ? $json : null;
        } catch (Throwable $e) {
            $this->logger->record('tvmaze', $url, null, (int) ((microtime(true) - $started) * 1000), $e->getMessage());
            return null;
        }
    }
}
