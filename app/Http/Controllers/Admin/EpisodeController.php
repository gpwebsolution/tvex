<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EpisodeRequest;
use App\Models\Episode;
use App\Models\Season;

class EpisodeController extends Controller
{
    public function store(EpisodeRequest $request, Season $season)
    {
        $this->authorize('create', Episode::class);
        $season->episodes()->create($this->validated($request));
        return back()->with('status', 'Episódio adicionado.');
    }

    public function update(EpisodeRequest $request, Episode $episode)
    {
        $this->authorize('update', $episode);
        $episode->update($this->validated($request));
        return back()->with('status', 'Episódio atualizado.');
    }

    public function destroy(Episode $episode)
    {
        $this->authorize('delete', $episode);
        $episode->delete();
        return back()->with('status', 'Episódio excluído.');
    }

    private function validated(EpisodeRequest $request): array
    {
        return $request->validated();
    }
}
