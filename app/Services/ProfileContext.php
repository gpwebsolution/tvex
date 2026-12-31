<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Http\Request;

class ProfileContext
{
    public function profile(): ?Profile
    {
        $request = app()->bound('request') ? request() : null;

        return $request?->attributes->get('active_profile');
    }

    public function set(?Profile $profile): void
    {
        if (app()->bound('request')) {
            request()->attributes->set('active_profile', $profile);
        }
    }

    public function id(): ?int
    {
        return $this->profile()?->id;
    }

    public function isKids(): bool
    {
        return (bool) $this->profile()?->is_kids;
    }

    public function request(): ?Request
    {
        return app()->bound('request') ? request() : null;
    }
}
