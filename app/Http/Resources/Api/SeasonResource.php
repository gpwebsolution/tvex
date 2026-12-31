<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeasonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => (int) $this->number,
            'title' => $this->title,
            'episodes' => $this->relationLoaded('episodes')
                ? EpisodeResource::collection($this->episodes)->resolve($request)
                : [],
        ];
    }
}
