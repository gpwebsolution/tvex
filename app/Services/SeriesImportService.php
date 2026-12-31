<?php

namespace App\Services;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Season;
use App\Models\Series;
use Illuminate\Support\Str;

class SeriesImportService
{
    public function __construct(private TVMazeService $tvmaze) {}

    public function import(int $tvmazeId): array
    {
        $data = $this->tvmaze->find((string) $tvmazeId);
        if (! $data) {
            return ['ok' => false, 'message' => 'Não foi possível obter os dados da série no TVmaze.', 'subject' => null];
        }

        $series = Series::firstOrNew(['tvmaze_id' => $data['tvmaze_id']]);
        $isNew = ! $series->exists;
        $fields = [
            'title' => $data['title'],
            'slug' => $data['slug'],
            'overview' => $data['overview'],
            'released_on' => $data['released_on'] ?: null,
            'rating' => $data['rating'],
            'poster_url' => $data['poster_url'],
            'backdrop_url' => $data['backdrop_url'],
        ];
        foreach ($fields as $key => $value) {
            if ($isNew || blank($series->getAttribute($key))) {
                $series->setAttribute($key, $value);
            }
        }
        $series->save();
        $ids = collect($data['genres'])->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        if ($isNew || $series->genres()->doesntExist()) {
            $series->genres()->sync($ids);
        }
        foreach ($data['seasons'] as $seasonData) {
            $season = Season::firstOrNew(['series_id' => $series->id, 'number' => $seasonData['number']]);
            if (! $season->exists || blank($season->title)) {
                $season->title = $seasonData['title'];
            }
            $season->save();
            foreach ($seasonData['episodes'] as $episodeData) {
                $episode = Episode::firstOrNew(['season_id' => $season->id, 'number' => $episodeData['number']]);
                $episodeNew = ! $episode->exists;
                $episodeFields = [
                    'title' => $episodeData['title'],
                    'overview' => $episodeData['overview'],
                    'runtime' => $episodeData['runtime'],
                    'image_url' => $episodeData['image_url'],
                ];
                foreach ($episodeFields as $key => $value) {
                    if ($episodeNew || blank($episode->getAttribute($key))) {
                        $episode->setAttribute($key, $value);
                    }
                }
                $episode->save();
            }
        }

        return ['ok' => true, 'message' => 'Série importada: '.$series->title.'.', 'subject' => $series];
    }
}
