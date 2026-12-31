<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public const MAX_PROFILES = 5;
    public const MAX_PIN_ATTEMPTS = 5;
    public const PIN_LOCK_MINUTES = 15;

    public function forUser(User $user)
    {
        return $user->profiles()->orderByDesc('is_main')->orderBy('id');
    }

    public function primary(User $user): Profile
    {
        $profile = $this->forUser($user)->first();
        if ($profile) {
            if (! $profile->is_main && ! $user->profiles()->where('is_main', true)->exists()) {
                $profile->forceFill(['is_main' => true])->save();
            }

            return $profile;
        }

        return $user->profiles()->create([
            'name' => mb_substr($user->name ?: 'Principal', 0, 60),
            'is_main' => true,
        ]);
    }

    public function active(Request $request): ?Profile
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $resolved = $request->attributes->get('active_profile');
        if ($resolved instanceof Profile && (int) $resolved->user_id === (int) $user->id) {
            return $resolved;
        }

        $id = $request->hasSession() ? $request->session()->get('active_profile_id') : null;
        $profile = $id ? $user->profiles()->whereKey($id)->first() : null;
        if (! $profile) {
            $profile = $this->primary($user);
            if ($request->hasSession()) {
                $request->session()->put('active_profile_id', $profile->id);
            }
        }

        return $profile;
    }

    public function create(User $user, array $data): Profile
    {
        return DB::transaction(function () use ($user, $data) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->profiles()->count() >= self::MAX_PROFILES) {
                throw ValidationException::withMessages([
                    'profile' => 'Você pode criar até '.self::MAX_PROFILES.' perfis por conta.',
                ]);
            }

            $attributes = [
                'name' => trim($data['name']),
                'is_kids' => (bool) ($data['is_kids'] ?? false),
                'is_main' => $user->profiles()->count() === 0,
            ];
            if (! empty($data['pin'])) {
                $attributes['pin_hash'] = Hash::make((string) $data['pin']);
            }
            if (($data['avatar'] ?? null) instanceof UploadedFile) {
                $attributes['avatar_path'] = $data['avatar']->store('profile-avatars', 'public');
            }

            return $user->profiles()->create($attributes);
        });
    }

    public function update(User $user, Profile $profile, array $data): Profile
    {
        $attributes = [
            'name' => trim($data['name']),
            'is_kids' => array_key_exists('is_kids', $data) ? (bool) $data['is_kids'] : $profile->is_kids,
        ];

        if (($data['avatar'] ?? null) instanceof UploadedFile) {
            $this->deleteAvatar($profile);
            $attributes['avatar_path'] = $data['avatar']->store('profile-avatars', 'public');
        } elseif (! empty($data['remove_avatar'])) {
            $this->deleteAvatar($profile);
            $attributes['avatar_path'] = null;
        }

        if (! empty($data['remove_pin'])) {
            $attributes['pin_hash'] = null;
            $attributes['pin_attempts'] = 0;
            $attributes['pin_locked_until'] = null;
        } elseif (! empty($data['pin'])) {
            $attributes['pin_hash'] = Hash::make((string) $data['pin']);
            $attributes['pin_attempts'] = 0;
            $attributes['pin_locked_until'] = null;
        }

        $profile->forceFill($attributes)->save();

        return $profile->fresh();
    }

    public function delete(User $user, Profile $profile): void
    {
        DB::transaction(function () use ($user, $profile) {
            if ($user->profiles()->count() <= 1) {
                throw ValidationException::withMessages([
                    'profile' => 'A conta precisa manter pelo menos um perfil.',
                ]);
            }

            $wasMain = $profile->is_main;
            $this->deleteAvatar($profile);
            $profile->delete();

            if ($wasMain) {
                $next = $user->profiles()->orderBy('id')->first();
                $next?->forceFill(['is_main' => true])->save();
            }
        });
    }

    public function select(User $user, Profile $profile, ?string $pin, Request $request): Profile
    {
        $this->verifyPin($profile, $pin);
        $request->session()->put('active_profile_id', $profile->id);

        return $profile;
    }

    public function verifyPin(Profile $profile, ?string $pin): void
    {
        if (! $profile->hasPin()) {
            return;
        }

        $result = DB::transaction(function () use ($profile, $pin) {
            $locked = Profile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPinLocked()) {
                return 'locked';
            }
            if ($locked->pin_locked_until !== null) {
                $locked->forceFill(['pin_attempts' => 0, 'pin_locked_until' => null])->save();
            }

            if ($pin === null || $pin === '' || ! Hash::check((string) $pin, (string) $locked->pin_hash)) {
                $attempts = $locked->pin_attempts + 1;
                $attributes = ['pin_attempts' => $attempts];
                if ($attempts >= self::MAX_PIN_ATTEMPTS) {
                    $attributes['pin_locked_until'] = now()->addMinutes(self::PIN_LOCK_MINUTES);
                }
                $locked->forceFill($attributes)->save();

                return $attempts >= self::MAX_PIN_ATTEMPTS ? 'locked' : 'invalid';
            }

            $locked->forceFill(['pin_attempts' => 0, 'pin_locked_until' => null])->save();

            return 'ok';
        });

        if ($result === 'locked') {
            throw ValidationException::withMessages([
                'pin' => 'Perfil temporariamente bloqueado por excesso de tentativas. Tente novamente em '.self::PIN_LOCK_MINUTES.' minutos.',
            ]);
        }
        if ($result === 'invalid') {
            throw ValidationException::withMessages([
                'pin' => 'PIN incorreto.',
            ]);
        }
    }

    public function purgeAvatars(User $user): void
    {
        foreach ($user->profiles()->get() as $profile) {
            $this->deleteAvatar($profile);
        }
    }

    private function deleteAvatar(Profile $profile): void
    {
        if ($profile->avatar_path) {
            Storage::disk('public')->delete($profile->avatar_path);
        }
    }
}
