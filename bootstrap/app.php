<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\AuthenticateApiTokenOptional;
use App\Http\Middleware\ResolveActiveProfile;
use App\Http\Middleware\ResolveApiProfile;
use App\Support\ApiResponse;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureUserNotBlocked;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureUserNotBlocked::class, ResolveActiveProfile::class]);
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'api.token' => AuthenticateApiToken::class,
            'api.token.optional' => AuthenticateApiTokenOptional::class,
            'api.profile' => ResolveApiProfile::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('validation_error', $e->getMessage(), 422, $e->errors());
        });
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('not_found', 'Recurso não encontrado.', 404);
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('not_found', 'Recurso não encontrado.', 404);
        });
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('method_not_allowed', 'Método não permitido.', 405);
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('unauthenticated', 'Autenticação necessária.', 401);
        });
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('forbidden', 'Acesso negado.', 403);
        });
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return ApiResponse::error('too_many_requests', 'Muitas requisições. Tente novamente em instantes.', 429);
        });
    })->create();
