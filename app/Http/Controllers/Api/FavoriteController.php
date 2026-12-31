<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\FavoriteResource;
use App\Models\Channel;
use App\Models\Favorite;
use App\Models\Movie;
use App\Models\Series;
use App\Services\ApiCatalogService;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(private ApiCatalogService $catalog, private ProfileService $profiles) {}

    public function index(Request $request)
    {
        $perPage = (int) ($request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']])['per_page'] ?? 12);
        $profile = $this->profiles->active($request);
        $favorites = $profile->favorites()
            ->with(['watchable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Movie::class => ['genres', 'category', 'playableSources'],
                    Series::class => ['genres', 'category'],
                    Channel::class => ['category', 'playableSources'],
                ]);
            }])
            ->whereHasMorph('watchable', [Movie::class, Series::class, Channel::class], function (Builder $query, string $type) {
                $this->catalog->constrainWatchable($query, $type);
            })
            ->latest()
            ->paginate($perPage);

        return FavoriteResource::collection($favorites)->response();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:movie,series,channel'],
            'id' => ['required', 'integer'],
        ]);
        $model = match ($data['type']) {
            'movie' => $this->catalog->resolveMovie((string) $data['id']),
            'series' => $this->catalog->resolveSeries((string) $data['id']),
            'channel' => $this->catalog->resolveChannel((string) $data['id']),
        };
        $profile = $this->profiles->active($request);
        $favorite = $profile->favorites()
            ->where('watchable_type', $model->getMorphClass())
            ->where('watchable_id', $model->id)
            ->first();
        $created = false;
        if (! $favorite) {
            $favorite = $profile->favorites()->create([
                'watchable_type' => $model->getMorphClass(),
                'watchable_id' => $model->id,
            ]);
            $created = true;
        }

        return ApiResponse::data((new FavoriteResource($favorite))->resolve($request), $created ? 201 : 200);
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        $profile = $this->profiles->active($request);
        if ($favorite->user_id !== $request->user()->id || (int) $favorite->profile_id !== (int) $profile->id) {
            return ApiResponse::error('forbidden', 'Este favorito não pertence ao perfil ativo.', 403);
        }
        $favorite->delete();

        return response()->noContent();
    }
}
