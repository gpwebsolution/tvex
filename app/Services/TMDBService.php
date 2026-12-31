<?php
namespace App\Services;

use App\Services\Contracts\CatalogProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TMDBService implements CatalogProvider
{
    public function __construct(private ApiLogger $logger) {}

    public function configured(): bool
    {
        return filled(config('services.tmdb.token'));
    }

    public function search(string $query): array
    {
        if (! $this->configured()) {
            return [];
        }
        $language = $this->language();
        $key = 'tmdb:search:'.$language.':'.md5(Str::lower(trim($query)));
        $data = Cache::remember($key, 3600, fn () => $this->request('/search/movie', ['query' => $query, 'language' => $language]));
        return collect($data['results'] ?? [])->map(fn (array $item) => $this->normalizeMovie($item))->filter()->values()->all();
    }

    public function find(string $id): ?array
    {
        if (! $this->configured()) {
            return null;
        }
        $language = $this->language();
        $key = 'tmdb:movie:'.$language.':'.$id;
        $data = Cache::remember($key, 3600, fn () => $this->request('/movie/'.rawurlencode($id), ['append_to_response' => 'credits,videos', 'language' => $language]));
        return $data ? $this->normalizeMovie($data, true) : null;
    }

    public function normalizeMovie(array $item, bool $details = false): ?array
    {
        if (empty($item['id']) || empty($item['title'])) {
            return null;
        }
        $image = config('services.tmdb.image_url');
        $trailer = collect($item['videos']['results'] ?? [])->first(fn ($v) => ($v['site'] ?? null) === 'YouTube' && is_string($v['key'] ?? null) && preg_match('/^[A-Za-z0-9_-]+$/', $v['key']));
        $poster = $this->imagePath($item['poster_path'] ?? null);
        $backdrop = $this->imagePath($item['backdrop_path'] ?? null);
        return [
            'tmdb_id' => (int) $item['id'],
            'title' => (string) $item['title'],
            'original_title' => $item['original_title'] ?? null,
            'slug' => Str::slug($item['title']).'-'.$item['id'],
            'overview' => $item['overview'] ?? null,
            'released_on' => $item['release_date'] ?? null,
            'runtime' => $details ? ($item['runtime'] ?? null) : null,
            'rating' => isset($item['vote_average']) ? round((float) $item['vote_average'], 1) : null,
            'poster_url' => $poster ? $image.'/w500'.$poster : null,
            'backdrop_url' => $backdrop ? $image.'/w1280'.$backdrop : null,
            'trailer_url' => $trailer ? 'https://www.youtube.com/embed/'.$trailer['key'] : null,
            'genres' => collect($item['genres'] ?? [])->pluck('name')->all(),
            'credits' => $details ? [
                'cast' => collect($item['credits']['cast'] ?? [])->take(10)->pluck('name')->all(),
                'director' => collect($item['credits']['crew'] ?? [])->firstWhere('job', 'Director')['name'] ?? null,
            ] : [],
        ];
    }

    private function language(): string
    {
        $language = trim((string) config('services.tmdb.language', 'pt-BR'));
        return $language !== '' ? $language : 'pt-BR';
    }

    private function imagePath(mixed $path): ?string
    {
        return is_string($path) && preg_match('#^/[A-Za-z0-9._/-]+$#', $path) && ! str_contains($path, '..') ? $path : null;
    }

    private function request(string $path, array $query = []): ?array
    {
        $url = rtrim((string) config('services.tmdb.base_url'), '/').$path;
        $started = microtime(true);
        try {
            $response = Http::withToken((string) config('services.tmdb.token'))
                ->timeout(10)
                ->retry(2, 200, throw: false)
                ->acceptJson()
                ->get($url, $query);
            $this->logger->record('tmdb', $url, $response->status(), (int) ((microtime(true) - $started) * 1000), $response->successful() ? null : $response->body());
            if (! $response->successful()) {
                return null;
            }
            $json = $response->json();
            return is_array($json) ? $json : null;
        } catch (Throwable $e) {
            $this->logger->record('tmdb', $url, null, (int) ((microtime(true) - $started) * 1000), $e->getMessage());
            return null;
        }
    }
}
