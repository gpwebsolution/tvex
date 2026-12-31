<?php
namespace App\Jobs;

use App\Models\Genre;
use App\Models\Movie;
use App\Services\TMDBService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ImportMovieFromTmdb implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tmdbId) {}

    public function handle(TMDBService $tmdb): void
    {
        $data = $tmdb->find((string) $this->tmdbId);
        if (! $data) {
            return;
        }
        $movie = Movie::updateOrCreate(['tmdb_id' => $data['tmdb_id']], [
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
        ]);
        $ids = collect($data['genres'])->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        $movie->genres()->sync($ids);
    }
}
