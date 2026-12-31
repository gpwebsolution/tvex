<?php
namespace App\Jobs;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Season;
use App\Models\Series;
use App\Services\TVMazeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class ImportShowFromTvMaze implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tvmazeId) {}

    public function handle(TVMazeService $tvmaze): void
    {
        $data = $tvmaze->find((string) $this->tvmazeId);
        if (! $data) {
            $this->record('failed', 'Não foi possível obter os dados da série no TVmaze.');
            return;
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
        $this->record('success', 'Série importada: '.$series->title.'.');
    }

    public function failed(Throwable $exception): void
    {
        $this->record('failed', Str::limit($exception->getMessage(), 500));
    }

    private function record(string $status, string $message): void
    {
        ImportRun::create([
            'provider' => 'tvmaze',
            'external_id' => (string) $this->tvmazeId,
            'status' => $status,
            'message' => $message,
        ]);
    }
}
