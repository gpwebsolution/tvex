<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeriesResource extends JsonResource
{
    public function __construct($resource, private bool $withSeasons = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'type' => 'series',
            'title' => $this->title,
            'slug' => $this->slug,
            'original_title' => $this->original_title,
            'overview' => $this->overview,
            'kind' => $this->kind,
            'released_on' => $this->released_on?->toDateString(),
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'age_rating' => $this->age_rating,
            'poster_url' => $this->poster_url,
            'backdrop_url' => $this->backdrop_url,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'genres' => $this->genres->map(fn ($genre) => [
                'id' => $genre->id,
                'name' => $genre->name,
                'slug' => $genre->slug,
            ])->values()->all(),
            'credits' => $this->credits,
            'playable' => $this->withSeasons
                ? $this->seasons->contains(fn ($season) => $season->episodes->isNotEmpty())
                : true,
        ];

        if ($this->withSeasons) {
            $data['seasons'] = SeasonResource::collection($this->seasons)->resolve($request);
        }

        return $data;
    }
}
