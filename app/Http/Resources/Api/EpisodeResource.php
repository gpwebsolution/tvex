<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EpisodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $playable = $this->relationLoaded('playableSources')
            ? $this->playableSources->isNotEmpty()
            : $this->playableSources()->exists();

        return [
            'id' => $this->id,
            'type' => 'episode',
            'title' => $this->title,
            'number' => (int) $this->number,
            'overview' => $this->overview,
            'runtime' => $this->runtime !== null ? (int) $this->runtime : null,
            'image_url' => $this->image_url,
            'season' => $this->relationLoaded('season') ? [
                'id' => $this->season->id,
                'number' => (int) $this->season->number,
                'title' => $this->season->title,
            ] : null,
            'series' => $this->relationLoaded('season') && $this->season->relationLoaded('series') ? [
                'id' => $this->season->series->id,
                'title' => $this->season->series->title,
                'slug' => $this->season->series->slug,
            ] : null,
            'playable' => $playable,
        ];
    }
}
