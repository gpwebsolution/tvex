<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportMovieRequest;
use App\Http\Requests\Admin\MovieRequest;
use App\Models\Category;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Movie;
use Illuminate\Http\Request;
use App\Jobs\ImportMovieFromTmdb;
use App\Services\TMDBService;
use Illuminate\Support\Str;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Movie::class);
        $tmdb = app(TMDBService::class);
        $q = trim((string) $request->input('q', ''));
        $movies = Movie::with('category')->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))->latest()->paginate(20)->withQueryString();
        $importQuery = trim((string) $request->input('import_q', ''));
        $importConfigured = $tmdb->configured();
        $importResults = $importQuery !== '' && $importConfigured ? $tmdb->search($importQuery) : [];
        $importRuns = ImportRun::where('provider', 'tmdb')->latest()->limit(5)->get();
        return view('admin.movies.index', compact('movies', 'q', 'importQuery', 'importConfigured', 'importResults', 'importRuns'));
    }

    public function create()
    {
        $this->authorize('create', Movie::class);
        return view('admin.movies.form', $this->formData(new Movie()));
    }

    public function store(MovieRequest $request)
    {
        $this->authorize('create', Movie::class);
        $movie = Movie::create($this->validated($request));
        $this->syncGenres($movie, $request->input('genres'));
        return redirect()->route('admin.movies.index')->with('status', 'Filme criado.');
    }

    public function edit(Movie $movie)
    {
        $this->authorize('update', $movie);
        return view('admin.movies.form', $this->formData($movie));
    }

    public function update(MovieRequest $request, Movie $movie)
    {
        $this->authorize('update', $movie);
        $movie->update($this->validated($request, $movie));
        $this->syncGenres($movie, $request->input('genres'));
        return redirect()->route('admin.movies.index')->with('status', 'Filme atualizado.');
    }

    public function destroy(Movie $movie)
    {
        $this->authorize('delete', $movie);
        $movie->delete();
        return back()->with('status', 'Filme excluído.');
    }

    public function import(ImportMovieRequest $request)
    {
        $this->authorize('create', Movie::class);
        $data = $request->validated();
        ImportMovieFromTmdb::dispatch((int) $data['tmdb_id']);
        return back()->with('status', 'Importação enfileirada.');
    }

    private function formData(Movie $movie): array
    {
        return [
            'movie' => $movie,
            'categories' => Category::orderBy('name')->get(),
            'genresText' => $movie->exists ? $movie->genres->pluck('name')->implode(', ') : '',
            'directorText' => $movie->credits['director'] ?? '',
            'castText' => implode(', ', (array) ($movie->credits['cast'] ?? [])),
        ];
    }

    private function validated(MovieRequest $request, ?Movie $movie = null): array
    {
        $data = $request->validated();
        $director = trim((string) ($data['director'] ?? ''));
        $cast = collect(explode(',', (string) ($data['cast'] ?? '')))->map(fn ($n) => trim($n))->filter()->values()->all();
        unset($data['genres'], $data['director'], $data['cast']);
        $data['credits'] = ($director !== '' || $cast) ? array_filter(['director' => $director ?: null, 'cast' => $cast]) : null;
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['title'], $movie?->id);
        return $data;
    }

    private function uniqueSlug(?string $slug, string $title, ?int $ignoreId = null): string
    {
        $slug = $slug ?: Str::slug($title);
        $exists = Movie::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        return $exists ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }

    private function syncGenres(Movie $movie, ?string $text): void
    {
        $names = collect(explode(',', (string) $text))->map(fn ($n) => trim($n))->filter()->unique();
        $ids = $names->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        $movie->genres()->sync($ids);
    }
}
