<?php
namespace App\Http\Controllers;

use App\Http\Requests\UpdateHistoryRequest;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Movie;
use App\Services\ContentAccessService;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function __construct(private ProfileService $profiles, private ContentAccessService $access) {}

    public function index(Request $request)
    {
        $profile = $this->profiles->active($request);
        $histories = $profile->histories()
            ->with('watchable')
            ->whereHasMorph('watchable', [Movie::class, Episode::class, Channel::class], function (Builder $query, string $type) use ($profile) {
                $this->access->constrain($query, $type, $profile);
            })
            ->latest('watched_at')
            ->paginate(20)
            ->withQueryString()
            ->through(function ($history) {
                $item = $history->watchable;
                $isMovie = $item instanceof Movie;
                $isEpisode = $item instanceof Episode;
                $isChannel = $item instanceof Channel;
                return [
                    'id' => $history->id,
                    'title' => $isChannel ? $item->name : $item->title,
                    'watched_at' => $history->watched_at?->format('d/m/Y H:i'),
                    'position_text' => $history->duration > 0 ? $this->formatPosition((int) $history->position) : 'Ao vivo',
                    'play_url' => $isMovie
                        ? route('player.movie', $item)
                        : ($isEpisode ? route('player.episode', $item) : route('player.channel', $item)),
                    'has_source' => $isChannel
                        ? $item->active && $item->playableSources()->exists()
                        : $item->playableSources()->exists(),
                    'percent' => $history->duration > 0 ? min(100, (int) round($history->position / $history->duration * 100)) : 0,
                    'has_duration' => $history->duration > 0,
                ];
            });
        return view('history.index', compact('histories'));
    }

    public function update(UpdateHistoryRequest $request)
    {
        $data = $request->validated();
        $class = match ($data['type']) {
            'movie' => Movie::class,
            'episode' => Episode::class,
            'channel' => Channel::class,
        };
        $model = $class::findOrFail($data['id']);
        $profile = $this->profiles->active($request);
        abort_unless($this->access->allows($model, $profile), 404);
        $duration = (int) ($data['duration'] ?? 0);
        $position = (int) $data['position'];
        if ($model instanceof Channel) {
            $duration = 0;
            $position = 0;
        } elseif ($duration > 0) {
            $position = min($position, $duration);
        }
        $profile->histories()->updateOrCreate(
            ['watchable_type' => $model->getMorphClass(), 'watchable_id' => $model->id],
            ['position' => $position, 'duration' => $duration, 'watched_at' => now()]
        );
        return response()->json(['ok' => true]);
    }

    public function destroyAll(Request $request)
    {
        $this->profiles->active($request)->histories()->delete();
        return back()->with('status', 'Histórico limpo.');
    }

    private function formatPosition(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, intdiv($seconds % 3600, 60), $seconds % 60)
            : sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    public function destroy(Request $request, int $id)
    {
        $history = $this->profiles->active($request)->histories()->findOrFail($id);
        $history->delete();
        return back()->with('status', 'Item removido do histórico.');
    }
}
