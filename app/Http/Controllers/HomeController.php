<?php
namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use App\Services\ContentAccessService;
use App\Services\ContinueWatchingService;
use App\Services\ProfileContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HomeController extends Controller
{
    public function __invoke(ContinueWatchingService $continueWatchingService, ContentAccessService $access, ProfileContext $profileContext)
    {
        $profile = $profileContext->profile();
        $movieQuery = fn () => $access->constrainMovies(Movie::query()->with(['genres', 'category', 'playableSources']), $profile);
        $standardMovies = fn () => $movieQuery()->where('kind', 'standard');
        $seriesQuery = fn () => $access->constrainSeries(Series::query()->with(['genres', 'category', 'seasons.episodes.playableSources']), $profile);
        $standardSeries = fn () => $seriesQuery()->where('kind', 'standard');

        $sections = [
            'Populares' => $standardMovies()->orderByDesc('rating')->limit(12)->get(),
            'Mais bem avaliados' => $standardMovies()->whereNotNull('rating')->orderByDesc('rating')->orderByDesc('released_on')->limit(12)->get(),
            'Lançamentos' => $standardMovies()->orderByDesc('released_on')->limit(12)->get(),
            'Séries populares' => $standardSeries()->orderByDesc('rating')->limit(12)->get(),
            'Séries em destaque' => $standardSeries()->whereNotNull('backdrop_url')->orderByDesc('rating')->limit(12)->get(),
            'Desenhos' => $movieQuery()->where('kind', 'cartoon')->orderByDesc('rating')->limit(12)->get(),
            'Séries de animação' => $seriesQuery()->where('kind', 'cartoon')->orderByDesc('rating')->limit(12)->get(),
            'Documentários' => $movieQuery()->where('kind', 'documentary')->orderByDesc('rating')->limit(12)->get(),
            'Clássicos' => $standardMovies()->whereNotNull('released_on')->where('released_on', '<', '2000-01-01')->orderByDesc('rating')->limit(12)->get(),
            'Gratuitos' => $standardMovies()->whereHas('sources', fn (Builder $q) => $q->authorized())->orderByDesc('rating')->limit(12)->get(),
        ];

        $continueWatching = auth()->check()
            ? $continueWatchingService->forUser(auth()->user(), 12, $profile)
            : collect();

        $channels = $access->constrainChannels(Channel::query()->with(['category', 'playableSources']), $profile)->active()
            ->whereDoesntHave('category', fn (Builder $q) => $q->where('slug', 'esportes'))
            ->orderBy('name')->limit(8)->get();
        $sportsChannels = $access->constrainChannels(Channel::query()->with(['category', 'playableSources']), $profile)->active()
            ->whereHas('category', fn (Builder $q) => $q->where('slug', 'esportes'))
            ->orderBy('name')->limit(8)->get();

        $sections = collect($sections)->filter(fn ($items) => $items->isNotEmpty())->all();

        $banner = Banner::with(['bannerable' => function (MorphTo $morphTo) {
            $morphTo->morphWith([
                Movie::class => ['genres', 'playableSources'],
                Series::class => ['genres', 'seasons.episodes.playableSources'],
            ]);
        }])->where('active', true)->orderBy('position')->first();
        $bannerItem = $banner?->bannerable;
        if ($bannerItem && ! $access->allows($bannerItem, $profile)) {
            $banner = null;
            $bannerItem = null;
        }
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
            'sportsChannels' => $sportsChannels,
        ]);
    }
}
