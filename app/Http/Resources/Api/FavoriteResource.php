<?php
namespace App\Http\Resources\Api;

use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FavoriteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $watchable = $this->watchable;
        $item = match (true) {
            $watchable instanceof Movie => (new MovieResource($watchable))->resolve($request),
            $watchable instanceof Series => (new SeriesResource($watchable))->resolve($request),
            $watchable instanceof Channel => (new ChannelResource($watchable))->resolve($request),
            default => null,
        };

        return [
            'id' => $this->id,
            'type' => $watchable?->getMorphClass(),
            'created_at' => $this->created_at?->toIso8601String(),
            'item' => $item,
        ];
    }
}
