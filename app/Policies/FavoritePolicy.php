<?php

namespace App\Policies;

use App\Models\Favorite;
use App\Models\User;
use App\Services\ProfileContext;

class FavoritePolicy
{
    public function delete(User $user, Favorite $favorite): bool
    {
        if ($favorite->user_id !== $user->id) {
            return false;
        }
        $profile = app(ProfileContext::class)->profile();

        return $profile === null || (int) $favorite->profile_id === (int) $profile->id;
    }
}
