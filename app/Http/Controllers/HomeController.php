<?php
namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HomeController extends Controller
{
    public function __invoke()
    {
        $movieQuery = fn () => Movie::query()->with(['genres', 'category', 'playableSources']);
        $seriesQuery = fn () => Series::query()->with(['genres', 'category', 'seasons.episodes.playableSources']);

        $sections = [
            'Populares' => $movieQuery()->orderByDesc('rating')->limit(12)->get(),
            'Mais bem avaliados' => $movieQuery()->whereNotNull('rating')->orderByDesc('rating')->orderByDesc('released_on')->limit(12)->get(),
            'Lançamentos' => $movieQuery()->orderByDesc('released_on')->limit(12)->get(),
            'Séries populares' => $seriesQuery()->orderByDesc('rating')->limit(12)->get(),
            'Séries em destaque' => $seriesQuery()->whereNotNull('backdrop_url')->orderByDesc('rating')->limit(12)->get(),
            'Desenhos' => $movieQuery()->where('kind', 'cartoon')->orderByDesc('rating')->limit(12)->get(),
            'Documentários' => $movieQuery()->where('kind', 'documentary')->orderByDesc('rating')->limit(12)->get(),
            'Clássicos' => $movieQuery()->whereNotNull('released_on')->where('released_on', '<', '2000-01-01')->orderByDesc('rating')->limit(12)->get(),
            'Gratuitos' => $movieQuery()->whereHas('sources', fn (Builder $q) => $q->authorized())->orderByDesc('rating')->limit(12)->get(),
        ];

        $continueWatching = auth()->check()
            ? auth()->user()->histories()->with('watchable')->latest('watched_at')->limit(12)->get()
                ->map(function ($history) {
                    $item = $history->watchable;
                    if (! $item || ! $item->playableSources()->exists() || ($item instanceof Channel && ! $item->active)) {
                        return null;
                    }
                    $isMovie = $item instanceof Movie;
                    $isEpisode = $item instanceof \App\Models\Episode;
                    return [
                        'title' => $isMovie || $isEpisode ? $item->title : $item->name,
                        'poster' => $isMovie ? $item->poster_url : ($isEpisode ? $item->image_url : $item->logo_url),
                        'url' => $isMovie
                            ? route('player.movie', $item)
                            : ($isEpisode ? route('player.episode', $item) : route('player.channel', $item)),
                        'percent' => $history->duration > 0 ? min(100, (int) round($history->position / $history->duration * 100)) : 0,
                    ];
                })->filter()->values()
            : collect();

        $channels = Channel::query()->with(['category', 'playableSources'])->active()->withCount('sources')->limit(8)->get();

        $sections = collect($sections)->filter(fn ($items) => $items->isNotEmpty())->all();

        $banner = Banner::with(['bannerable' => function (MorphTo $morphTo) {
            $morphTo->morphWith([
                Movie::class => ['genres', 'playableSources'],
                Series::class => ['genres', 'seasons.episodes.playableSources'],
            ]);
        }])->where('active', true)->orderBy('position')->first();
        $bannerItem = $banner?->bannerable;
        $bannerIsMovie = $bannerItem instanceof Movie;
        $bannerIsSeries = $bannerItem instanceof Series;
        $bannerUrl = $bannerIsMovie
            ? route('movies.show', $bannerItem)
            : ($bannerIsSeries ? route('series.show', $bannerItem) : null);
        $bannerPlay = null;
        if ($bannerIsMovie && $bannerItem->playableSources->isNotEmpty()) {
            $bannerPlay = route('player.movie', $bannerItem);
        } elseif ($bannerIsSeries && ($bannerEpisode = $bannerItem->firstPlayableEpisode())) {
            $bannerPlay = route('player.episode', $bannerEpisode);
        }

        return view('home.index', [
            'banner' => $banner,
            'bannerItem' => $bannerItem,
            'bannerUrl' => $bannerUrl,
            'bannerPlay' => $bannerPlay,
            'sections' => $sections,
            'continueWatching' => $continueWatching,
            'channels' => $channels,
        ]);
    }
}
