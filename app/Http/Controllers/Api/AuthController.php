<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\UserResource;
use App\Models\ApiToken;
use App\Models\DeviceCode;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error('invalid_credentials', 'E-mail ou senha inválidos.', 401);
        }
        if ($user->isBlocked()) {
            return ApiResponse::error('user_blocked', 'Sua conta está bloqueada.', 403);
        }

        [$token, $plain] = ApiToken::issue($user, $data['device_name'] ?? 'TVEX API');

        return ApiResponse::data([
            'token' => $plain,
            'token_type' => 'Bearer',
            'token_name' => $token->name,
            'expires_at' => $token->expires_at?->toIso8601String(),
            'user' => (new UserResource($user))->resolve($request),
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->attributes->get('api_token');
        $token?->delete();

        return ApiResponse::data(['message' => 'Sessão encerrada.']);
    }

    public function me(Request $request)
    {
        return ApiResponse::data((new UserResource($request->user()))->resolve($request));
    }

    public function deviceStart(Request $request)
    {
        $data = $request->validate([
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $device = DeviceCode::generate($data['device_name'] ?? null);

        return ApiResponse::data([
            'code' => $device->code,
            'device_name' => $device->device_name,
            'verification_url' => route('tv.confirm', ['code' => $device->code]),
            'expires_at' => $device->expires_at->toIso8601String(),
            'interval' => 5,
        ], 201);
    }

    public function deviceStatus(Request $request, string $code)
    {
        $code = DeviceCode::normalizeCode($code);
        $device = DeviceCode::query()->where('code', $code)->first();
        if (! $device) {
            return ApiResponse::error('invalid_device_code', 'Código inválido.', 404);
        }
        $device->expireIfNeeded();

        return DB::transaction(function () use ($device, $request) {
            $device = DeviceCode::query()->whereKey($device->id)->lockForUpdate()->firstOrFail();

            if ($device->status === 'pending') {
                return ApiResponse::data([
                    'status' => 'pending',
                    'expires_at' => $device->expires_at->toIso8601String(),
                    'interval' => 5,
                ]);
            }

            if ($device->status === 'approved') {
                if ($device->isExpired() || ! $device->user) {
                    $device->update(['status' => 'expired']);
                    return ApiResponse::error('device_code_expired', 'Código expirado.', 410);
                }
                if ($device->user->isBlocked()) {
                    return ApiResponse::error('user_blocked', 'Sua conta está bloqueada.', 403);
                }

                [$token, $plain] = ApiToken::issue($device->user, $device->device_name ?: 'TVEX Android TV');
                $device->update(['status' => 'consumed', 'consumed_at' => now()]);

                return ApiResponse::data([
                    'status' => 'approved',
                    'token' => $plain,
                    'token_type' => 'Bearer',
                    'token_name' => $token->name,
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'user' => (new UserResource($device->user))->resolve($request),
                ]);
            }

            if ($device->status === 'expired') {
                return ApiResponse::error('device_code_expired', 'Código expirado.', 410);
            }

            return ApiResponse::error('device_code_consumed', 'Código já utilizado.', 410);
        });
    }
}
