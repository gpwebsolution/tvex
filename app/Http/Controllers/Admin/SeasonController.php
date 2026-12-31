<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SeasonRequest;
use App\Models\Season;
use App\Models\Series;

class SeasonController extends Controller
{
    public function store(SeasonRequest $request, Series $series)
    {
        $this->authorize('create', Season::class);
        $data = $request->validated();
        $series->seasons()->firstOrCreate(['number' => $data['number']], ['title' => $data['title'] ?? null]);
        return back()->with('status', 'Temporada adicionada.');
    }

    public function update(SeasonRequest $request, Season $season)
    {
        $this->authorize('update', $season);
        $season->update($request->validated());
        return back()->with('status', 'Temporada atualizada.');
    }

    public function destroy(Season $season)
    {
        $this->authorize('delete', $season);
        $season->delete();
        return back()->with('status', 'Temporada excluída.');
    }
}
