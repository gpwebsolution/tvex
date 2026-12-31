<?php

namespace App\Http\Middleware;

use App\Services\ProfileService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveProfile
{
    public function __construct(private ProfileService $profiles) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('active_profile', null);
        if ($request->user()) {
            $request->attributes->set('active_profile', $this->profiles->active($request));
        }

        return $next($request);
    }
}
