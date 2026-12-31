<?php
namespace App\Jobs;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Season;
use App\Models\Series;
use App\Services\TVMazeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ImportShowFromTvMaze implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tvmazeId) {}

    public function handle(TVMazeService $tvmaze): void
    {
        $data = $tvmaze->find((string) $this->tvmazeId);
        if (! $data) {
            return;
        }
        $series = Series::updateOrCreate(['tvmaze_id' => $data['tvmaze_id']], [
            'title' => $data['title'],
            'slug' => $data['slug'],
            'overview' => $data['overview'],
            'released_on' => $data['released_on'] ?: null,
            'rating' => $data['rating'],
            'poster_url' => $data['poster_url'],
            'backdrop_url' => $data['backdrop_url'],
        ]);
        $ids = collect($data['genres'])->map(fn (string $name) => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
        $series->genres()->sync($ids);
        foreach ($data['seasons'] as $seasonData) {
            $season = Season::updateOrCreate(['series_id' => $series->id, 'number' => $seasonData['number']], ['title' => $seasonData['title']]);
            foreach ($seasonData['episodes'] as $episodeData) {
                Episode::updateOrCreate(['season_id' => $season->id, 'number' => $episodeData['number']], [
                    'title' => $episodeData['title'],
                    'overview' => $episodeData['overview'],
                    'runtime' => $episodeData['runtime'],
                    'image_url' => $episodeData['image_url'],
                ]);
            }
        }
    }
}
