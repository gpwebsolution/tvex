<?php
namespace App\Http\Resources\Api;

use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatarUrl(),
            'profiles' => ProfileResource::collection(app(ProfileService::class)->forUser($this->resource)->get())->resolve($request),
        ];
    }
}
