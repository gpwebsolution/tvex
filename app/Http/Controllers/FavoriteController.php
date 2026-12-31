<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreFavoriteRequest;
use App\Models\Channel;
use App\Models\Favorite;
use App\Models\Movie;
use App\Models\Series;
use App\Services\ContentAccessService;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FavoriteController extends Controller
{
    public function __construct(private ProfileService $profiles, private ContentAccessService $access) {}

    public function index(Request $request)
    {
        $profile = $this->profiles->active($request);
        $favorites = $profile->favorites()
            ->with('watchable')
            ->whereHasMorph('watchable', [Movie::class, Series::class, Channel::class], function (Builder $query, string $type) use ($profile) {
                $this->access->constrain($query, $type, $profile);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();
        return view('favorites.index', compact('favorites'));
    }

    public function store(StoreFavoriteRequest $request)
    {
        $data = $request->validated();
        $model = $this->resolve($data['type'], (int) $data['id']);
        $profile = $this->profiles->active($request);
        abort_unless($this->access->allows($model, $profile), 404);
        $favorite = $profile->favorites()
            ->where('watchable_type', $model->getMorphClass())
            ->where('watchable_id', $model->id)
            ->first();
        if ($favorite) {
            $favorite->delete();
            return back()->with('status', 'Removido da sua lista.');
        }
        $profile->favorites()->create([
            'watchable_type' => $model->getMorphClass(),
            'watchable_id' => $model->id,
        ]);
        return back()->with('status', 'Adicionado à sua lista.');
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        Gate::authorize('delete', $favorite);
        $favorite->delete();
        return back()->with('status', 'Removido da sua lista.');
    }

    private function resolve(string $type, int $id)
    {
        $class = match ($type) {
            'movie' => Movie::class,
            'series' => Series::class,
            'channel' => Channel::class,
        };
        return $class::findOrFail($id);
    }
}
