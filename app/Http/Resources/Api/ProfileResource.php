<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => $this->avatarUrl(),
            'is_kids' => (bool) $this->is_kids,
            'is_main' => (bool) $this->is_main,
            'has_pin' => $this->hasPin(),
        ];
    }
}
