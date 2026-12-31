<?php
namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use App\Services\ContentAccessService;
use App\Services\ProfileContext;

class SearchController extends Controller
{
    public function index(SearchRequest $request, ContentAccessService $access, ProfileContext $context)
    {
        $data = $request->validated();
        $profile = $context->profile();
        $term = trim((string) ($data['q'] ?? ''));
        $movies = collect();
        $cartoons = collect();
        $documentaries = collect();
        $series = collect();
        $channels = collect();
        $people = collect();

        if (mb_strlen($term) >= 2) {
            $movieQuery = fn () => $access->constrainMovies(Movie::query()->with(['genres', 'playableSources']), $profile);
            $movies = $movieQuery()->where('kind', 'standard')->search($term)->orderByDesc('rating')->paginate(12, ['*'], 'filmes_page')->withQueryString();
            $cartoons = $movieQuery()->where('kind', 'cartoon')->search($term)->orderByDesc('rating')->paginate(12, ['*'], 'desenhos_page')->withQueryString();
            $documentaries = $movieQuery()->where('kind', 'documentary')->search($term)->orderByDesc('rating')->paginate(12, ['*'], 'documentarios_page')->withQueryString();
            $series = $access->constrainSeries(Series::query()->with(['genres', 'seasons.episodes.playableSources']), $profile)->search($term)->orderByDesc('rating')->paginate(12, ['*'], 'series_page')->withQueryString();
            $channels = $access->constrainChannels(Channel::query()->with(['category', 'playableSources']), $profile)->search($term)->active()->orderBy('name')->paginate(12, ['*'], 'canais_page')->withQueryString();

            $needle = mb_strtolower($term);
            $people = $movies->getCollection()->concat($cartoons->getCollection())->concat($documentaries->getCollection())->concat($series->getCollection())
                ->flatMap(function ($item) {
                    $credits = $item->credits ?? [];
                    $names = [];
                    if (! empty($credits['director'])) {
                        $names[] = ['name' => $credits['director'], 'role' => 'Direção'];
                    }
                    foreach ((array) ($credits['cast'] ?? []) as $actor) {
                        $names[] = ['name' => $actor, 'role' => 'Elenco'];
                    }
                    return $names;
                })
                ->filter(fn (array $person) => str_contains(mb_strtolower($person['name']), $needle))
                ->unique(fn (array $person) => mb_strtolower($person['name']))
                ->take(10)
                ->values();
        }

        $groups = [
            ['title' => 'Filmes', 'items' => $movies],
            ['title' => 'Desenhos', 'items' => $cartoons],
            ['title' => 'Documentários', 'items' => $documentaries],
            ['title' => 'Séries', 'items' => $series],
            ['title' => 'Canais', 'items' => $channels],
        ];
        $hasResults = $people->isNotEmpty() || collect($groups)->contains(fn (array $group) => $group['items']->isNotEmpty());

        return view('search.index', compact('term', 'groups', 'hasResults', 'people'));
    }
}
