<?php
namespace App\Http\Resources\Api;

use App\Models\Channel;
use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $watchable = $this->watchable;
        $item = match (true) {
            $watchable instanceof Movie => (new MovieResource($watchable))->resolve($request),
            $watchable instanceof Episode => (new EpisodeResource($watchable))->resolve($request),
            $watchable instanceof Channel => (new ChannelResource($watchable))->resolve($request),
            default => null,
        };
        $duration = (int) $this->duration;
        $position = (int) $this->position;

        return [
            'id' => $this->id,
            'type' => $watchable?->getMorphClass(),
            'position' => $position,
            'duration' => $duration,
            'progress' => $duration > 0 ? min(100, (int) round($position / $duration * 100)) : 0,
            'watched_at' => $this->watched_at?->toIso8601String(),
            'item' => $item,
        ];
    }
}
