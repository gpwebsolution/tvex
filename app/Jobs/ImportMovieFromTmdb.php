<?php
namespace App\Jobs;

use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Movie;
use App\Services\TMDBService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class ImportMovieFromTmdb implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tmdbId) {}

    public function handle(TMDBService $tmdb): void
    {
        $data = $tmdb->find((string) $this->tmdbId);
        if (! $data) {
            $this->record('failed', 'Não foi possível obter os dados do filme no TMDB.');
            return;
        }
        $movie = Movie::firstOrNew(['tmdb_id' => $data['tmdb_id']]);
        $isNew = ! $movie->exists;
        $fields = [
            'title' => $data['title'],
            'original_title' => $data['original_title'],
            'slug' => $data['slug'],
            'overview' => $data['overview'],
            'released_on' => $data['released_on'] ?: null,
            'runtime' => $data['runtime'],
            'rating' => $data['rating'],
            'poster_url' => $data['poster_url'],
            'backdrop_url' => $data['backdrop_url'],
            'trailer_url' => $data['trailer_url'],
            'credits' => $data['credits'],
        ];
        foreach ($fields as $key => $value) {
            if ($isNew || blank($movie->getAttribute($key))) {
                $movie->setAttribute($key, $value);
            }
        }
        $movie->save();
        $ids = collect($data['genres'])->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        if ($isNew || $movie->genres()->doesntExist()) {
            $movie->genres()->sync($ids);
        }
        $this->record('success', 'Filme importado: '.$movie->title.'.');
    }

    public function failed(Throwable $exception): void
    {
        $this->record('failed', Str::limit($exception->getMessage(), 500));
    }

    private function record(string $status, string $message): void
    {
        ImportRun::create([
            'provider' => 'tmdb',
            'external_id' => (string) $this->tmdbId,
            'status' => $status,
            'message' => $message,
        ]);
    }
}
