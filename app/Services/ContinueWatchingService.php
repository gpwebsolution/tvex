<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Profile;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

class ContinueWatchingService
{
    public function __construct(private ContentAccessService $access, private ProfileContext $context) {}

    public function histories(User $user, int $limit = 12, ?Profile $profile = null): Collection
    {
        $profile ??= $this->context->profile();
        if (! $profile || (int) $profile->user_id !== (int) $user->id) {
            $profile = app(ProfileService::class)->primary($user);
        }

        return $profile->histories()
            ->with(['watchable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Movie::class => ['playableSources'],
                    Episode::class => ['playableSources', 'season.series'],
                ]);
            }])
            ->whereHasMorph('watchable', [Movie::class, Episode::class], function (Builder $query, string $type) use ($profile) {
                $query->whereHas('sources', fn (Builder $sources) => $sources->authorized());
                $this->access->constrain($query, $type, $profile);
            })
            ->latest('watched_at')
            ->get()
            ->filter(fn (WatchHistory $history) => $this->isInProgress($history))
            ->take($limit)
            ->values();
    }

    public function forUser(User $user, int $limit = 12, ?Profile $profile = null): Collection
    {
        return $this->histories($user, $limit, $profile)->map(function (WatchHistory $history) {
            $item = $history->watchable;
            $isMovie = $item instanceof Movie;
            $isEpisode = $item instanceof Episode;
            $duration = (int) $history->duration;
            $position = (int) $history->position;
            $episode = $isEpisode ? $item : null;
            $series = $episode?->season?->series;
            $remaining = $duration > 0 ? max(0, $duration - $position) : null;

            return [
                'history_id' => $history->id,
                'type' => $item->getMorphClass(),
                'id' => $item->id,
                'title' => $isMovie ? $item->title : ($series?->title ?? $item->title),
                'subtitle' => $isEpisode
                    ? 'T'.$item->season->number.' E'.$item->number.' · '.$item->title
                    : ($isMovie && $item->released_on ? 'Filme · '.$item->released_on->year : 'Filme'),
                'poster' => $isMovie ? $item->poster_url : ($item->image_url ?: $series?->poster_url),
                'url' => $isMovie ? route('player.movie', $item) : route('player.episode', $item),
                'percent' => $duration > 0 ? min(100, (int) round($position / $duration * 100)) : 0,
                'position' => $position,
                'duration' => $duration,
                'remaining_text' => $remaining !== null ? $this->formatDuration($remaining).' restantes' : 'Retomar',
            ];
        })->values();
    }

    public function isInProgress(WatchHistory $history): bool
    {
        $item = $history->watchable;
        if (! $item) {
            return false;
        }
        $position = (int) $history->position;
        $duration = (int) $history->duration;
        if ($position <= 0) {
            return false;
        }
        if ($duration > 0 && ($position >= $duration - 5 || ($position / $duration) >= 0.98)) {
            return false;
        }

        return true;
    }

    private function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        if ($hours > 0) {
            return sprintf('%dh %02dmin', $hours, $minutes);
        }

        return sprintf('%dmin', max(1, $minutes));
    }
}
