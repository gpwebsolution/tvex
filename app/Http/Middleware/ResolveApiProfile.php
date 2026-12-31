<?php

namespace App\Http\Middleware;

use App\Models\Profile;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiProfile
{
    public function __construct(private ProfileService $profiles) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('active_profile', null);
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $profileId = $request->header('X-Profile-Id') ?? $request->input('profile_id');
        $profile = $profileId
            ? $user->profiles()->whereKey((int) $profileId)->first()
            : $this->profiles->primary($user);

        if (! $profile) {
            return ApiResponse::error('not_found', 'Perfil não encontrado.', 404);
        }

        if ($profile->hasPin()) {
            if ($profile->isPinLocked()) {
                return ApiResponse::error('profile_locked', 'Perfil temporariamente bloqueado por excesso de tentativas.', 423);
            }
            $pin = $request->header('X-Profile-Pin') ?? $request->input('profile_pin');
            if ($pin === null || $pin === '') {
                return ApiResponse::error('profile_pin_required', 'Informe o PIN do perfil para continuar.', 423);
            }
            try {
                $this->profiles->verifyPin($profile, (string) $pin);
            } catch (ValidationException $exception) {
                $profile->refresh();
                if ($profile->isPinLocked()) {
                    return ApiResponse::error('profile_locked', 'Perfil temporariamente bloqueado por excesso de tentativas.', 423);
                }

                return ApiResponse::error('profile_pin_invalid', 'PIN do perfil incorreto.', 422, $exception->errors());
            }
        }

        $request->attributes->set('active_profile', $profile);

        return $next($request);
    }
}
