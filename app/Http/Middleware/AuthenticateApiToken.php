<?php
namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if (! $plain) {
            return ApiResponse::error('unauthenticated', 'Token de acesso ausente.', 401);
        }

        $token = ApiToken::findPlain($plain);
        if (! $token || $token->isExpired() || ! $token->user) {
            return ApiResponse::error('unauthenticated', 'Token de acesso inválido ou expirado.', 401);
        }

        if ($token->user->isBlocked()) {
            return ApiResponse::error('user_blocked', 'Sua conta está bloqueada.', 403);
        }

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        $request->attributes->set('api_token', $token);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
