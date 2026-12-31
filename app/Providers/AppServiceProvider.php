<?php
namespace App\Providers;

use App\Models\{Channel, Episode, Movie, Season, Series, User};
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\{Gate, RateLimiter};
use App\Models\Setting;
use App\Services\ProfileContext;
use Illuminate\Support\Facades\View;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'movie' => Movie::class, 'series' => Series::class, 'episode' => Episode::class,
            'channel' => Channel::class, 'season' => Season::class, 'user' => User::class,
        ]);
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        RateLimiter::for('auth', fn ($request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->bearerToken() ?: $request->ip()));
        RateLimiter::for('api-auth', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('tv-confirm', fn (Request $request) => Limit::perMinute(10)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip()));
        Paginator::useBootstrapFive();
        Paginator::defaultView('pagination.tvex');
        View::composer('layouts.app', function ($view) {
            $notice = null;
            try {
                $notice = Setting::query()->where('key', 'site_aviso')->value('value');
            } catch (\Throwable) {
            }
            $view->with('siteNotice', $notice);
            $view->with('activeProfile', app(ProfileContext::class)->profile());
        });
    }
}
