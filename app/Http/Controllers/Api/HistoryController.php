<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\HistoryResource;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Movie;
use App\Services\ApiCatalogService;
use App\Services\ContinueWatchingService;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function __construct(private ApiCatalogService $catalog, private ProfileService $profiles) {}

    public function index(Request $request)
    {
        $perPage = (int) ($request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']])['per_page'] ?? 20);
        $profile = $this->profiles->active($request);
        $histories = $profile->histories()
            ->with(['watchable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Movie::class => ['genres', 'category', 'playableSources'],
                    Episode::class => ['playableSources', 'season.series'],
                    Channel::class => ['category', 'playableSources'],
                ]);
            }])
            ->whereHasMorph('watchable', [Movie::class, Episode::class, Channel::class], function (Builder $query, string $type) {
                $this->catalog->constrainWatchable($query, $type);
            })
            ->latest('watched_at')
            ->paginate($perPage);

        return HistoryResource::collection($histories)->response();
    }

    public function continueWatching(Request $request, ContinueWatchingService $continueWatching)
    {
        $limit = (int) ($request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:50']])['limit'] ?? 20);
        $histories = $continueWatching->histories($request->user(), $limit, $this->profiles->active($request));

        return ApiResponse::data(HistoryResource::collection($histories)->resolve($request));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:movie,episode,channel'],
            'id' => ['required', 'integer'],
            'position' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
        ]);
        $model = match ($data['type']) {
            'movie' => $this->catalog->resolveMovie((string) $data['id']),
            'episode' => $this->catalog->resolveEpisode((int) $data['id']),
            'channel' => $this->catalog->resolveChannel((string) $data['id']),
        };
        $duration = (int) ($data['duration'] ?? 0);
        $position = (int) $data['position'];
        if ($model instanceof Channel) {
            $duration = 0;
            $position = 0;
        } elseif ($duration > 0) {
            $position = min($position, $duration);
        }

        $profile = $this->profiles->active($request);
        $history = $profile->histories()->updateOrCreate(
            ['watchable_type' => $model->getMorphClass(), 'watchable_id' => $model->id],
            ['position' => $position, 'duration' => $duration, 'watched_at' => now()]
        );

        $history->load(['watchable' => function (MorphTo $morphTo) {
            $morphTo->morphWith([
                Movie::class => ['genres', 'category', 'playableSources'],
                Episode::class => ['playableSources', 'season.series'],
                Channel::class => ['category', 'playableSources'],
            ]);
        }]);

        return ApiResponse::data((new HistoryResource($history))->resolve($request));
    }

    public function destroyAll(Request $request)
    {
        $this->profiles->active($request)->histories()->delete();

        return response()->noContent();
    }

    public function destroy(Request $request, int $id)
    {
        $history = $this->profiles->active($request)->histories()->findOrFail($id);
        $history->delete();

        return response()->noContent();
    }
}
