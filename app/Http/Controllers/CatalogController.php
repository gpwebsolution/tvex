<?php
namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Series;
use App\Services\ContentAccessService;
use App\Services\ProfileContext;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function cartoons(Request $request, ContentAccessService $access, ProfileContext $context)
    {
        return $this->byKind($request, $access, $context, 'cartoon', 'Desenhos');
    }

    public function documentaries(Request $request, ContentAccessService $access, ProfileContext $context)
    {
        return $this->byKind($request, $access, $context, 'documentary', 'Documentários');
    }

    private function byKind(Request $request, ContentAccessService $access, ProfileContext $context, string $kind, string $title)
    {
        $profile = $context->profile();
        $movies = $access->constrainMovies(Movie::query()->with(['genres', 'playableSources']), $profile)->where('kind', $kind)->orderByDesc('rating')->paginate(12, ['*'], 'filmes_page')->withQueryString();
        $series = $access->constrainSeries(Series::query()->with(['genres', 'seasons.episodes.playableSources']), $profile)->where('kind', $kind)->orderByDesc('rating')->paginate(12, ['*'], 'series_page')->withQueryString();
        return view('catalog.kind', compact('movies', 'series', 'kind', 'title'));
    }
}
