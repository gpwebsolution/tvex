<?php
namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Series;

class CatalogController extends Controller
{
    public function cartoons()
    {
        return $this->byKind('cartoon', 'Desenhos');
    }

    public function documentaries()
    {
        return $this->byKind('documentary', 'Documentários');
    }

    private function byKind(string $kind, string $title)
    {
        $movies = Movie::query()->with(['genres', 'playableSources'])->where('kind', $kind)->orderByDesc('rating')->paginate(12, ['*'], 'filmes_page')->withQueryString();
        $series = Series::query()->with(['genres', 'seasons.episodes.playableSources'])->where('kind', $kind)->orderByDesc('rating')->paginate(12, ['*'], 'series_page')->withQueryString();
        return view('catalog.kind', compact('movies', 'series', 'kind', 'title'));
    }
}
