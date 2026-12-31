<?php
namespace App\Http\Controllers;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Channel;
use App\Services\ContentAccessService;
use App\Services\MediaSourceService;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class PlayerController extends Controller
{
    public function __construct(private MediaSourceService $media, private ContentAccessService $access, private ProfileService $profiles) {}

    public function movie(Request $request, Movie $movie)
    {
        $profile = $this->profiles->active($request);
        abort_unless($this->access->allows($movie, $profile), 404);
        $sources = $this->media->playableSources($movie);
        $source = $sources->first();
        abort_unless($source, 404);
        $history = $this->historyFor($request, $movie);
        return view('player.show', [
            'playable' => $movie,
            'source' => $source,
            'playerSources' => $this->playerSources($sources),
            'title' => $movie->title,
            'subtitle' => $movie->released_on?->year,
            'backUrl' => route('movies.show', $movie),
            'previousUrl' => null,
            'nextUrl' => null,
            'resumePosition' => $history?->position ?? 0,
            'isLive' => false,
            'watchableType' => $movie->getMorphClass(),
        ]);
    }

    public function episode(Request $request, Episode $episode)
    {
        $episode->load(['season.series', 'playableSources']);
        $profile = $this->profiles->active($request);
        abort_unless($this->access->allows($episode, $profile), 404);
        $sources = $episode->playableSources;
        $source = $sources->first();
        abort_unless($source, 404);
        $series = $episode->season->series;
        $siblings = Episode::query()
            ->select('episodes.*')
            ->join('seasons', 'seasons.id', '=', 'episodes.season_id')
            ->where('seasons.series_id', $series->id)
            ->whereHas('playableSources')
            ->with(['season', 'playableSources'])
            ->orderBy('seasons.number')
            ->orderBy('seasons.id')
            ->orderBy('episodes.number')
            ->orderBy('episodes.id')
            ->get();
        $index = $siblings->search(fn (Episode $item) => $item->id === $episode->id);
        $previous = $index > 0 ? $siblings[$index - 1] : null;
        $next = $index !== false && $index < $siblings->count() - 1 ? $siblings[$index + 1] : null;
        $history = $this->historyFor($request, $episode);

        return view('player.show', [
            'playable' => $episode,
            'source' => $source,
            'playerSources' => $this->playerSources($sources),
            'title' => $series->title.' — '.$episode->title,
            'subtitle' => 'Temporada '.$episode->season->number.' · Episódio '.$episode->number,
            'backUrl' => route('series.show', $series),
            'previousUrl' => $previous && $previous->playableSources->isNotEmpty() ? route('player.episode', $previous) : null,
            'nextUrl' => $next && $next->playableSources->isNotEmpty() ? route('player.episode', $next) : null,
            'resumePosition' => $history?->position ?? 0,
            'isLive' => false,
            'watchableType' => $episode->getMorphClass(),
        ]);
    }

    public function channel(Request $request, Channel $channel)
    {
        abort_unless($channel->active, 404);
        $channel->load(['category', 'playableSources']);
        $profile = $this->profiles->active($request);
        abort_unless($this->access->allows($channel, $profile), 404);
        $sources = $channel->playableSources;
        $source = $sources->first();
        abort_unless($source, 404);
        return view('player.show', [
            'playable' => $channel,
            'source' => $source,
            'playerSources' => $this->playerSources($sources),
            'title' => $channel->name,
            'subtitle' => $channel->category?->name.' · Ao vivo',
            'backUrl' => route('channels.show', $channel),
            'previousUrl' => null,
            'nextUrl' => null,
            'resumePosition' => 0,
            'isLive' => true,
            'watchableType' => $channel->getMorphClass(),
        ]);
    }

    private function historyFor(Request $request, $playable)
    {
        if (! $request->user()) {
            return null;
        }
        return $this->profiles->active($request)->histories()
            ->where('watchable_type', $playable->getMorphClass())
            ->where('watchable_id', $playable->id)
            ->first();
    }

    private function playerSources($sources): array
    {
        return $sources->map(fn ($source) => [
            'url' => $source->url,
            'type' => $this->mimeType($source->format),
        ])->values()->all();
    }

    private function mimeType(string $format): string
    {
        return match ($format) {
            'hls' => 'application/x-mpegURL',
            'webm' => 'video/webm',
            default => 'video/mp4',
        };
    }
}
