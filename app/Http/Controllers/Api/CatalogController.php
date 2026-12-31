<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ChannelResource;
use App\Http\Resources\Api\EpisodeResource;
use App\Http\Resources\Api\MovieResource;
use App\Http\Resources\Api\SeasonResource;
use App\Http\Resources\Api\SeriesResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ChannelCategory;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Services\ApiCatalogService;
use App\Services\ContentAccessService;
use App\Services\ProfileContext;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private ApiCatalogService $catalog) {}

    public function home(Request $request)
    {
        $banners = Banner::query()->where('active', true)->orderBy('position')->get()
            ->map(function (Banner $banner) use ($request) {
                $item = $banner->bannerable;
                try {
                    if ($item instanceof Movie) {
                        $item = $this->catalog->resolveMovie((string) $item->id);
                        $resource = (new MovieResource($item))->resolve($request);
                    } elseif ($item instanceof Series) {
                        $item = $this->catalog->resolveSeries((string) $item->id);
                        $resource = (new SeriesResource($item))->resolve($request);
                    } else {
                        return null;
                    }
                } catch (ModelNotFoundException) {
                    return null;
                }

                return [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'description' => $banner->description,
                    'image_url' => $banner->image_url,
                    'position' => (int) $banner->position,
                    'item_type' => $item->getMorphClass(),
                    'item' => $resource,
                ];
            })->filter()->values()->all();

        $rowDefinitions = [
            ['key' => 'popular_movies', 'title' => 'Populares', 'type' => 'movie', 'items' => $this->catalog->movieQuery('standard')->orderByDesc('rating')->limit(12)->get()],
            ['key' => 'top_rated_movies', 'title' => 'Mais bem avaliados', 'type' => 'movie', 'items' => $this->catalog->movieQuery('standard')->whereNotNull('rating')->orderByDesc('rating')->orderByDesc('released_on')->limit(12)->get()],
            ['key' => 'latest_movies', 'title' => 'Lançamentos', 'type' => 'movie', 'items' => $this->catalog->movieQuery('standard')->orderByDesc('released_on')->limit(12)->get()],
            ['key' => 'popular_series', 'title' => 'Séries populares', 'type' => 'series', 'items' => $this->catalog->seriesQuery('standard')->orderByDesc('rating')->limit(12)->get()],
            ['key' => 'featured_series', 'title' => 'Séries em destaque', 'type' => 'series', 'items' => $this->catalog->seriesQuery('standard')->whereNotNull('backdrop_url')->orderByDesc('rating')->limit(12)->get()],
            ['key' => 'cartoons', 'title' => 'Desenhos', 'type' => 'movie', 'items' => $this->catalog->movieQuery('cartoon')->orderByDesc('rating')->limit(12)->get()],
            ['key' => 'documentaries', 'title' => 'Documentários', 'type' => 'movie', 'items' => $this->catalog->movieQuery('documentary')->orderByDesc('rating')->limit(12)->get()],
            ['key' => 'classics', 'title' => 'Clássicos', 'type' => 'movie', 'items' => $this->catalog->movieQuery('standard')->whereNotNull('released_on')->where('released_on', '<', '2000-01-01')->orderByDesc('rating')->limit(12)->get()],
        ];

        $rows = [];
        foreach ($rowDefinitions as $row) {
            if ($row['items']->isEmpty()) {
                continue;
            }
            $rows[] = [
                'key' => $row['key'],
                'title' => $row['title'],
                'type' => $row['type'],
                'items' => $row['type'] === 'movie'
                    ? MovieResource::collection($row['items'])->resolve($request)
                    : SeriesResource::collection($row['items'])->resolve($request),
            ];
        }

        $channels = $this->catalog->channelQuery()->orderBy('name')->limit(8)->get();

        return ApiResponse::data([
            'banners' => $banners,
            'rows' => $rows,
            'channels' => ChannelResource::collection($channels)->resolve($request),
        ]);
    }

    public function movies(Request $request)
    {
        return $this->movieList($request, 'standard');
    }

    public function cartoons(Request $request)
    {
        return $this->movieList($request, 'cartoon');
    }

    public function documentaries(Request $request)
    {
        return $this->movieList($request, 'documentary');
    }

    private function movieList(Request $request, string $kind)
    {
        $data = $this->validateFilters($request);
        $query = $this->catalog->movieQuery($kind)
            ->when($data['q'] ?? null, fn ($q, $term) => $q->search($term))
            ->when($data['genre'] ?? null, fn ($q, $genre) => $q->whereHas('genres', fn ($g) => $g->where('genres.id', $genre)))
            ->when($data['year'] ?? null, fn ($q, $year) => $q->whereYear('released_on', $year))
            ->when($data['rating'] ?? null, fn ($q, $rating) => $q->where('rating', '>=', $rating));

        $this->applySort($query, $data['sort'] ?? 'recent');

        return MovieResource::collection($query->paginate((int) ($data['per_page'] ?? 12)))->response();
    }

    public function movie(Request $request, string $movie)
    {
        $model = $this->catalog->resolveMovie($movie);

        return ApiResponse::data((new MovieResource($model))->resolve($request));
    }

    public function series(Request $request)
    {
        $data = $this->validateFilters($request);
        $query = $this->catalog->seriesQuery()
            ->when($data['q'] ?? null, fn ($q, $term) => $q->search($term))
            ->when($data['genre'] ?? null, fn ($q, $genre) => $q->whereHas('genres', fn ($g) => $g->where('genres.id', $genre)))
            ->when($data['year'] ?? null, fn ($q, $year) => $q->whereYear('released_on', $year))
            ->when($data['rating'] ?? null, fn ($q, $rating) => $q->where('rating', '>=', $rating));

        $this->applySort($query, $data['sort'] ?? 'recent');

        return SeriesResource::collection($query->paginate((int) ($data['per_page'] ?? 12)))->response();
    }

    public function seriesDetail(Request $request, string $series)
    {
        $model = $this->catalog->resolveSeries($series, true);

        return ApiResponse::data((new SeriesResource($model, true))->resolve($request));
    }

    public function seasons(Request $request, string $series)
    {
        $model = $this->catalog->resolveSeries($series, true);

        return ApiResponse::data(SeasonResource::collection($model->seasons)->resolve($request));
    }

    public function season(Request $request, string $series, string $season)
    {
        $seriesModel = $this->catalog->resolveSeries($series);
        $seasonModel = $this->catalog->resolveSeason($seriesModel, $season);

        return ApiResponse::data((new SeasonResource($seasonModel))->resolve($request));
    }

    public function episode(Request $request, int $episode)
    {
        $model = $this->catalog->resolveEpisode($episode);

        return ApiResponse::data((new EpisodeResource($model))->resolve($request));
    }

    public function channels(Request $request)
    {
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $query = $this->catalog->channelQuery()
            ->when($data['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($data['q'] ?? null, fn ($q, $term) => $q->search($term))
            ->orderBy('name');

        return ChannelResource::collection($query->paginate((int) ($data['per_page'] ?? 12)))->response();
    }

    public function channel(Request $request, string $channel)
    {
        $model = $this->catalog->resolveChannel($channel);

        return ApiResponse::data((new ChannelResource($model))->resolve($request));
    }

    public function genres()
    {
        return ApiResponse::data(Genre::query()->orderBy('name')->get(['id', 'name', 'slug'])->all());
    }

    public function categories()
    {
        return ApiResponse::data(Category::query()->orderBy('name')->get(['id', 'name', 'slug'])->all());
    }

    public function channelCategories(ContentAccessService $access, ProfileContext $context)
    {
        $profile = $context->profile();
        $categories = ChannelCategory::query()
            ->withCount(['channels' => function ($query) use ($access, $profile) {
                $query->where('active', true)->whereHas('sources', fn ($s) => $s->authorized());
                $access->constrainChannels($query, $profile);
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (ChannelCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'channels_count' => (int) $category->channels_count,
            ])->all();

        return ApiResponse::data($categories);
    }

    public function search(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim((string) ($data['q'] ?? ''));
        $empty = ['query' => $term, 'movies' => [], 'cartoons' => [], 'documentaries' => [], 'series' => [], 'channels' => []];
        if (mb_strlen($term) < 2) {
            return ApiResponse::data($empty);
        }

        $movies = $this->catalog->movieQuery('standard')->search($term)->orderByDesc('rating')->limit(12)->get();
        $cartoons = $this->catalog->movieQuery('cartoon')->search($term)->orderByDesc('rating')->limit(12)->get();
        $documentaries = $this->catalog->movieQuery('documentary')->search($term)->orderByDesc('rating')->limit(12)->get();
        $series = $this->catalog->seriesQuery()->search($term)->orderByDesc('rating')->limit(12)->get();
        $channels = $this->catalog->channelQuery()->search($term)->orderBy('name')->limit(12)->get();

        return ApiResponse::data([
            'query' => $term,
            'movies' => MovieResource::collection($movies)->resolve($request),
            'cartoons' => MovieResource::collection($cartoons)->resolve($request),
            'documentaries' => MovieResource::collection($documentaries)->resolve($request),
            'series' => SeriesResource::collection($series)->resolve($request),
            'channels' => ChannelResource::collection($channels)->resolve($request),
        ]);
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'sort' => ['nullable', 'in:recent,rating,title,oldest'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
    }

    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'rating' => $query->orderByDesc('rating'),
            'title' => $query->orderBy('title'),
            'oldest' => $query->orderBy('released_on'),
            default => $query->orderByDesc('released_on'),
        };
    }
}
