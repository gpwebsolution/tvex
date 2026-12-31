<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'movie',
            'title' => $this->title,
            'slug' => $this->slug,
            'original_title' => $this->original_title,
            'overview' => $this->overview,
            'kind' => $this->kind,
            'released_on' => $this->released_on?->toDateString(),
            'runtime' => $this->runtime !== null ? (int) $this->runtime : null,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'age_rating' => $this->age_rating,
            'poster_url' => $this->poster_url,
            'backdrop_url' => $this->backdrop_url,
            'trailer_url' => $this->trailer_url,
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
            'playable' => $this->relationLoaded('playableSources')
                ? $this->playableSources->isNotEmpty()
                : $this->playableSources()->exists(),
        ];
    }
}
