<?php
namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Genre;
use App\Models\Movie;
use Illuminate\Http\Request;
use App\Services\ContentAccessService;
use App\Services\ProfileContext;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Builder;

class MovieController extends Controller
{
    public function index(CatalogFilterRequest $request, ContentAccessService $access, ProfileContext $profileContext)
    {
        $filters = $request->validated();
        $profile = $profileContext->profile();

        $movies = $access->constrainMovies(Movie::query()
            ->with(['genres', 'category', 'playableSources'])
            , $profile)
            ->where('kind', 'standard')
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->search($term))
            ->when($filters['genre'] ?? null, fn (Builder $q, $genre) => $q->whereHas('genres', fn (Builder $g) => $g->where('genres.id', $genre)))
            ->when($filters['year'] ?? null, fn (Builder $q, $year) => $q->whereYear('released_on', $year))
            ->when($filters['rating'] ?? null, fn (Builder $q, $rating) => $q->where('rating', '>=', $rating))
            ->when(($filters['sort'] ?? 'recent') === 'rating', fn (Builder $q) => $q->orderByDesc('rating'))
            ->when(($filters['sort'] ?? 'recent') === 'title', fn (Builder $q) => $q->orderBy('title'))
            ->when(($filters['sort'] ?? 'recent') === 'oldest', fn (Builder $q) => $q->orderBy('released_on'))
            ->when(($filters['sort'] ?? 'recent') === 'recent', fn (Builder $q) => $q->orderByDesc('released_on'))
            ->paginate(12)
            ->withQueryString();

        return view('movies.index', [
            'movies' => $movies,
            'genres' => Genre::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Movie $movie, ContentAccessService $access, ProfileService $profiles)
    {
        $profile = $profiles->active($request);
        abort_unless($access->allows($movie, $profile), 404);
        $movie->load(['genres', 'category', 'playableSources', 'sources']);
        $favorite = auth()->check()
            ? $profile->favorites()->where('watchable_type', $movie->getMorphClass())->where('watchable_id', $movie->id)->exists()
            : false;

        return view('movies.show', [
            'movie' => $movie,
            'canPlay' => $movie->playableSources->isNotEmpty(),
            'favorite' => $favorite,
            'history' => auth()->check()
                ? $profile->histories()->where('watchable_type', $movie->getMorphClass())->where('watchable_id', $movie->id)->first()
                : null,
        ]);
    }
}
