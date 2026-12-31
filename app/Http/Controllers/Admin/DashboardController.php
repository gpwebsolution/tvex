<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Database\Eloquent\Relations\Relation;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $this->authorize('admin');

        return view('admin.dashboard', [
            'totals' => [
                'Usuários' => User::count(),
                'Filmes' => Movie::count(),
                'Séries' => Series::count(),
                'Canais' => Channel::count(),
                'Fontes' => \App\Models\MediaSource::count(),
            ],
            'recentUsers' => User::with('role')->latest()->limit(8)->get(),
            'recentHistory' => WatchHistory::with(['user', 'watchable'])->latest('watched_at')->limit(10)->get(),
            'mostWatched' => WatchHistory::query()->selectRaw('watchable_type, watchable_id, count(*) as total')->groupBy('watchable_type', 'watchable_id')->orderByDesc('total')->limit(8)->get()->map(function ($row) {
                $class = Relation::getMorphedModel($row->watchable_type) ?? $row->watchable_type;
                $item = class_exists($class) ? $class::find($row->watchable_id) : null;
                $row->title = $item->title ?? $item->name ?? '#'.$row->watchable_id;
                $row->type_label = $row->watchable_type === 'episode' ? 'Episódio' : ($row->watchable_type === 'channel' ? 'Canal' : ($row->watchable_type === 'series' ? 'Série' : 'Filme'));
                return $row;
            }),
        ]);
    }
}
