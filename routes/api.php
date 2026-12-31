<?php
use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\PlaybackController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    Route::middleware('throttle:api')->group(function () {
        Route::get('/app/version', [AppVersionController::class, 'show'])->name('app.version');
        Route::middleware('throttle:api-auth')->group(function () {
            Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
            Route::post('/auth/device', [AuthController::class, 'deviceStart'])->name('auth.device.start');
            Route::get('/auth/device/{code}', [AuthController::class, 'deviceStatus'])->name('auth.device.status');
        });

        Route::middleware('api.token')->group(function () {
            Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

            Route::get('/profiles', [ProfileController::class, 'index'])->name('profiles.index');
            Route::post('/profiles', [ProfileController::class, 'store'])->name('profiles.store');
            Route::put('/profiles/{profile}', [ProfileController::class, 'update'])->whereNumber('profile')->name('profiles.update');
            Route::delete('/profiles/{profile}', [ProfileController::class, 'destroy'])->whereNumber('profile')->name('profiles.destroy');
        });

        Route::middleware(['api.token', 'api.profile'])->group(function () {
            Route::get('/continue-watching', [HistoryController::class, 'continueWatching'])->name('continue-watching');
            Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
            Route::post('/favorites', [FavoriteController::class, 'store'])->name('favorites.store');
            Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy'])->whereNumber('favorite')->name('favorites.destroy');

            Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
            Route::post('/history', [HistoryController::class, 'store'])->name('history.store');
            Route::delete('/history', [HistoryController::class, 'destroyAll'])->name('history.destroy-all');
            Route::delete('/history/{id}', [HistoryController::class, 'destroy'])->whereNumber('id')->name('history.destroy');
        });

        Route::middleware(['api.token.optional', 'api.profile'])->group(function () {
            Route::get('/home', [CatalogController::class, 'home'])->name('home');
            Route::get('/movies', [CatalogController::class, 'movies'])->name('movies.index');
            Route::get('/movies/{movie}', [CatalogController::class, 'movie'])->name('movies.show');
            Route::get('/cartoons', [CatalogController::class, 'cartoons'])->name('cartoons.index');
            Route::get('/documentaries', [CatalogController::class, 'documentaries'])->name('documentaries.index');
            Route::get('/series', [CatalogController::class, 'series'])->name('series.index');
            Route::get('/series/{series}', [CatalogController::class, 'seriesDetail'])->name('series.show');
            Route::get('/series/{series}/seasons', [CatalogController::class, 'seasons'])->name('series.seasons.index');
            Route::get('/series/{series}/seasons/{season}', [CatalogController::class, 'season'])->name('series.seasons.show');
            Route::get('/episodes/{episode}', [CatalogController::class, 'episode'])->whereNumber('episode')->name('episodes.show');
            Route::get('/channels', [CatalogController::class, 'channels'])->name('channels.index');
            Route::get('/channels/{channel}', [CatalogController::class, 'channel'])->name('channels.show');
            Route::get('/genres', [CatalogController::class, 'genres'])->name('genres.index');
            Route::get('/categories', [CatalogController::class, 'categories'])->name('categories.index');
            Route::get('/channel-categories', [CatalogController::class, 'channelCategories'])->name('channel-categories.index');
            Route::get('/search', [CatalogController::class, 'search'])->name('search');

            Route::get('/playback/movie/{movie}', [PlaybackController::class, 'movie'])->name('playback.movie');
            Route::get('/playback/episode/{episode}', [PlaybackController::class, 'episode'])->whereNumber('episode')->name('playback.episode');
            Route::get('/playback/channel/{channel}', [PlaybackController::class, 'channel'])->name('playback.channel');
        });
    });
});
