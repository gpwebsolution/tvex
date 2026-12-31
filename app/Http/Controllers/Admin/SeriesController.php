<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSeriesRequest;
use App\Http\Requests\Admin\SeriesRequest;
use App\Models\Category;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Series;
use Illuminate\Http\Request;
use App\Jobs\ImportShowFromTvMaze;
use App\Services\TVMazeService;
use Illuminate\Support\Str;

class SeriesController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Series::class);
        $tvmaze = app(TVMazeService::class);
        $q = trim((string) $request->input('q', ''));
        $series = Series::with('category')->withCount('seasons')->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))->latest()->paginate(20)->withQueryString();
        $importQuery = trim((string) $request->input('import_q', ''));
        $importResults = $importQuery !== '' ? $tvmaze->search($importQuery) : [];
        $importRuns = ImportRun::where('provider', 'tvmaze')->latest()->limit(5)->get();
        return view('admin.series.index', compact('series', 'q', 'importQuery', 'importResults', 'importRuns'));
    }

    public function create()
    {
        $this->authorize('create', Series::class);
        return view('admin.series.form', $this->formData(new Series()));
    }

    public function store(SeriesRequest $request)
    {
        $this->authorize('create', Series::class);
        $series = Series::create($this->validated($request));
        $this->syncGenres($series, $request->input('genres'));
        return redirect()->route('admin.series.index')->with('status', 'Série criada.');
    }

    public function show(Series $series)
    {
        $this->authorize('view', $series);
        $series->load(['genres', 'seasons.episodes']);
        return view('admin.series.show', compact('series'));
    }

    public function edit(Series $series)
    {
        $this->authorize('update', $series);
        return view('admin.series.form', $this->formData($series));
    }

    public function update(SeriesRequest $request, Series $series)
    {
        $this->authorize('update', $series);
        $series->update($this->validated($request, $series));
        $this->syncGenres($series, $request->input('genres'));
        return redirect()->route('admin.series.index')->with('status', 'Série atualizada.');
    }

    public function destroy(Series $series)
    {
        $this->authorize('delete', $series);
        $series->delete();
        return back()->with('status', 'Série excluída.');
    }

    public function import(ImportSeriesRequest $request)
    {
        $this->authorize('create', Series::class);
        $data = $request->validated();
        ImportShowFromTvMaze::dispatch((int) $data['tvmaze_id']);
        return back()->with('status', 'Importação enfileirada.');
    }

    private function formData(Series $series): array
    {
        return [
            'series' => $series,
            'categories' => Category::orderBy('name')->get(),
            'genresText' => $series->exists ? $series->genres->pluck('name')->implode(', ') : '',
            'directorText' => $series->credits['director'] ?? '',
            'castText' => implode(', ', (array) ($series->credits['cast'] ?? [])),
        ];
    }

    private function validated(SeriesRequest $request, ?Series $series = null): array
    {
        $data = $request->validated();
        $director = trim((string) ($data['director'] ?? ''));
        $cast = collect(explode(',', (string) ($data['cast'] ?? '')))->map(fn ($n) => trim($n))->filter()->values()->all();
        unset($data['genres'], $data['director'], $data['cast']);
        $data['credits'] = ($director !== '' || $cast) ? array_filter(['director' => $director ?: null, 'cast' => $cast]) : null;
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['title'], $series?->id);
        return $data;
    }

    private function uniqueSlug(?string $slug, string $title, ?int $ignoreId = null): string
    {
        $slug = $slug ?: Str::slug($title);
        $exists = Series::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        return $exists ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }

    private function syncGenres(Series $series, ?string $text): void
    {
        $names = collect(explode(',', (string) $text))->map(fn ($n) => trim($n))->filter()->unique();
        $ids = $names->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        $series->genres()->sync($ids);
    }
}
