<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\Api\ProfileResource;
use App\Models\Profile;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profiles) {}

    public function index(Request $request)
    {
        $profiles = $this->profiles->forUser($request->user())->get();

        return ApiResponse::data(ProfileResource::collection($profiles)->resolve($request));
    }

    public function store(ProfileRequest $request)
    {
        $profile = $this->profiles->create($request->user(), $request->validated());

        return ApiResponse::data((new ProfileResource($profile))->resolve($request), 201);
    }

    public function update(ProfileRequest $request, Profile $profile)
    {
        if ($denied = $this->ownerError($request, $profile)) {
            return $denied;
        }
        $profile = $this->profiles->update($request->user(), $profile, $request->validated());

        return ApiResponse::data((new ProfileResource($profile))->resolve($request));
    }

    public function destroy(Request $request, Profile $profile)
    {
        if ($denied = $this->ownerError($request, $profile)) {
            return $denied;
        }
        $this->profiles->delete($request->user(), $profile);

        return response()->noContent();
    }

    private function ownerError(Request $request, Profile $profile)
    {
        if ((int) $profile->user_id === (int) $request->user()->id) {
            return null;
        }

        return ApiResponse::error('forbidden', 'Este perfil não pertence ao usuário.', 403);
    }
}
