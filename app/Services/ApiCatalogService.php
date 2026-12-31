<?php
namespace App\Services;

use App\Models\Channel;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;

class ApiCatalogService
{
    public function __construct(private ContentAccessService $access, private ProfileContext $context) {}

    public function movieQuery(?string $kind = null): Builder
    {
        $query = Movie::query()
            ->whereHas('sources', fn (Builder $q) => $q->authorized())
            ->with(['genres', 'category', 'playableSources']);
        $query = $this->access->constrainMovies($query, $this->context->profile());

        if ($kind !== null) {
            $query->where('kind', $kind);
        }

        return $query;
    }

    public function seriesQuery(?string $kind = null): Builder
    {
        $query = Series::query()
            ->whereHas('seasons.episodes.sources', fn (Builder $q) => $q->authorized())
            ->with(['genres', 'category']);
        $query = $this->access->constrainSeries($query, $this->context->profile());

        if ($kind !== null) {
            $query->where('kind', $kind);
        }

        return $query;
    }

    public function channelQuery(): Builder
    {
        return $this->access->constrainChannels(
            Channel::query()
                ->where('active', true)
                ->whereHas('sources', fn (Builder $q) => $q->authorized())
                ->with(['category', 'playableSources']),
            $this->context->profile(),
        );
    }

    public function resolveMovie(string $key): Movie
    {
        return $this->keyed($this->movieQuery(), $key)->firstOrFail();
    }

    public function resolveSeries(string $key, bool $withSeasons = false): Series
    {
        $series = $this->keyed($this->seriesQuery(), $key)->firstOrFail();

        if ($withSeasons) {
            $seasons = $series->seasons()
                ->whereHas('episodes.sources', fn (Builder $q) => $q->authorized())
                ->with(['episodes' => fn ($q) => $q->whereHas('sources', fn ($s) => $s->authorized())->with('playableSources')])
                ->get();

            foreach ($seasons as $season) {
                $season->setRelation('series', $series);
                $season->episodes->each->setRelation('season', $season);
            }

            $series->setRelation('seasons', $seasons);
        }

        return $series;
    }

    public function resolveChannel(string $key): Channel
    {
        return $this->keyed($this->channelQuery(), $key)->firstOrFail();
    }

    public function resolveEpisode(int $id): Episode
    {
        $query = Episode::query()
            ->whereKey($id)
            ->whereHas('sources', fn (Builder $q) => $q->authorized())
            ->with(['season.series', 'playableSources']);
        $this->access->constrainEpisodes($query, $this->context->profile());

        return $query->firstOrFail();
    }

    public function resolveSeason(Series $series, string $seasonKey): \App\Models\Season
    {
        if (! ctype_digit($seasonKey)) {
            abort(404);
        }
        $base = fn () => $series->seasons()
            ->whereHas('episodes.sources', fn (Builder $q) => $q->authorized())
            ->with(['episodes' => fn ($q) => $q->whereHas('sources', fn ($s) => $s->authorized())->with('playableSources')]);

        $season = $base()->whereKey((int) $seasonKey)->first() ?? $base()->where('number', (int) $seasonKey)->first();
        if (! $season) {
            abort(404);
        }

        $season->setRelation('series', $series);
        $season->episodes->each->setRelation('season', $season);

        return $season;
    }

    public function constrainWatchable(Builder $query, string $type): void
    {
        if ($type === Movie::class) {
            $query->whereHas('sources', fn (Builder $q) => $q->authorized());
        } elseif ($type === Series::class) {
            $query->whereHas('seasons.episodes.sources', fn (Builder $q) => $q->authorized());
        } elseif ($type === Episode::class) {
            $query->whereHas('sources', fn (Builder $q) => $q->authorized());
        } elseif ($type === Channel::class) {
            $query->where('active', true)->whereHas('sources', fn (Builder $q) => $q->authorized());
        }
        $this->access->constrain($query, $type, $this->context->profile());
    }

    private function keyed(Builder $query, string $key): Builder
    {
        return $query->where(function (Builder $q) use ($key) {
            if (ctype_digit($key)) {
                $q->where('id', (int) $key);
            } else {
                $q->where('slug', $key);
            }
        });
    }
}
