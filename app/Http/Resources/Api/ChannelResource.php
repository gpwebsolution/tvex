<?php
namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChannelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $playable = $this->active && ($this->relationLoaded('playableSources')
            ? $this->playableSources->isNotEmpty()
            : $this->playableSources()->exists());

        return [
            'id' => $this->id,
            'type' => 'channel',
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'logo_url' => $this->logo_url,
            'country' => $this->country,
            'language' => $this->language,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'is_live' => true,
            'playable' => $playable,
        ];
    }
}
