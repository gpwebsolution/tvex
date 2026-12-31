<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\MediaSource;
use App\Services\ApiCatalogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PlaybackController extends Controller
{
    public function __construct(private ApiCatalogService $catalog) {}

    public function movie(Request $request, string $movie)
    {
        $model = $this->catalog->resolveMovie($movie);
        $sources = $model->playableSources;
        if ($sources->isEmpty()) {
            return ApiResponse::error('source_unavailable', 'Nenhuma fonte autorizada disponível para este filme.', 404);
        }

        return ApiResponse::data(array_merge([
            'type' => 'movie',
            'id' => $model->id,
            'title' => $model->title,
            'is_live' => false,
        ], $this->sourcePayload($sources)));
    }

    public function episode(Request $request, int $episode)
    {
        $model = $this->catalog->resolveEpisode($episode);
        $sources = $model->playableSources;
        if ($sources->isEmpty()) {
            return ApiResponse::error('source_unavailable', 'Nenhuma fonte autorizada disponível para este episódio.', 404);
        }

        $series = $model->season->series;
        $siblings = Episode::query()
            ->select('episodes.id')
            ->join('seasons', 'seasons.id', '=', 'episodes.season_id')
            ->where('seasons.series_id', $series->id)
            ->whereHas('playableSources')
            ->orderBy('seasons.number')
            ->orderBy('seasons.id')
            ->orderBy('episodes.number')
            ->orderBy('episodes.id')
            ->pluck('episodes.id')->values();
        $index = $siblings->search($model->id);

        return ApiResponse::data(array_merge([
            'type' => 'episode',
            'id' => $model->id,
            'title' => $model->title,
            'series' => ['id' => $series->id, 'title' => $series->title, 'slug' => $series->slug],
            'season' => ['id' => $model->season->id, 'number' => (int) $model->season->number],
            'episode_number' => (int) $model->number,
            'previous_episode_id' => $index > 0 ? $siblings[$index - 1] : null,
            'next_episode_id' => $index !== false && $index < $siblings->count() - 1 ? $siblings[$index + 1] : null,
            'is_live' => false,
        ], $this->sourcePayload($sources)));
    }

    public function channel(Request $request, string $channel)
    {
        $model = $this->catalog->resolveChannel($channel);
        $sources = $model->playableSources;
        if ($sources->isEmpty()) {
            return ApiResponse::error('source_unavailable', 'Nenhuma fonte autorizada disponível para este canal.', 404);
        }

        return ApiResponse::data(array_merge([
            'type' => 'channel',
            'id' => $model->id,
            'name' => $model->name,
            'title' => $model->name,
            'category' => $model->category ? ['id' => $model->category->id, 'name' => $model->category->name, 'slug' => $model->category->slug] : null,
            'is_live' => true,
        ], $this->sourcePayload($sources)));
    }

    private function sourcePayload(Collection $sources): array
    {
        $primary = $sources->first();
        $payload = $this->one($primary);
        $payload['alternatives'] = $sources->slice(1)->map(fn (MediaSource $source) => $this->one($source))->values()->all();

        return $payload;
    }

    private function one(MediaSource $source): array
    {
        $subtitles = collect($source->subtitles ?? [])->map(function ($track) {
            $track = (array) $track;
            return [
                'label' => $track['label'] ?? ($track['lang'] ?? null),
                'lang' => $track['lang'] ?? null,
                'url' => $track['url'] ?? null,
            ];
        })->filter(fn ($track) => ! empty($track['url']))->values()->all();

        return [
            'url' => $source->url,
            'format' => $source->format,
            'mime' => match ($source->format) {
                'hls' => 'application/x-mpegURL',
                'webm' => 'video/webm',
                default => 'video/mp4',
            },
            'subtitles' => $subtitles,
        ];
    }
}
