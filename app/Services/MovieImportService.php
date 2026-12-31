<?php

namespace App\Services;

use App\Models\Genre;
use App\Models\Movie;
use Illuminate\Support\Str;

class MovieImportService
{
    public function __construct(private TMDBService $tmdb) {}

    public function import(int $tmdbId): array
    {
        $data = $this->tmdb->find((string) $tmdbId);
        if (! $data) {
            return ['ok' => false, 'message' => 'Não foi possível obter os dados do filme no TMDB.', 'subject' => null];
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

        return ['ok' => true, 'message' => 'Filme importado: '.$movie->title.'.', 'subject' => $movie];
    }
}
