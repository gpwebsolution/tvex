<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\DeviceAuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\ContinueWatchingController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileSelectionController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeriesController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/filmes', [MovieController::class, 'index'])->name('movies.index');
Route::get('/filmes/{movie:slug}', [MovieController::class, 'show'])->name('movies.show');
Route::get('/series', [SeriesController::class, 'index'])->name('series.index');
Route::get('/series/{series:slug}', [SeriesController::class, 'show'])->name('series.show');
Route::get('/desenhos', [CatalogController::class, 'cartoons'])->name('cartoons.index');
Route::get('/documentarios', [CatalogController::class, 'documentaries'])->name('documentaries.index');
Route::get('/tv-ao-vivo', [ChannelController::class, 'index'])->name('channels.index');
Route::get('/tv-ao-vivo/{channel:slug}', [ChannelController::class, 'show'])->name('channels.show');
Route::get('/esportes', [ChannelController::class, 'sports'])->name('sports.index');
Route::get('/pesquisa', [SearchController::class, 'index'])->middleware('throttle:60,1')->name('search');
Route::view('/privacidade', 'legal.privacy')->name('legal.privacy');
Route::view('/termos', 'legal.terms')->name('legal.terms');

Route::get('/assistir/filme/{movie:slug}', [PlayerController::class, 'movie'])->name('player.movie');
Route::get('/assistir/episodio/{episode}', [PlayerController::class, 'episode'])->name('player.episode');
Route::get('/assistir/canal/{channel:slug}', [PlayerController::class, 'channel'])->name('player.channel');

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/senha', [AuthController::class, 'showForgot'])->name('password.request');
    Route::get('/senha/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/entrar', 'login');
        Route::post('/cadastro', 'register');
        Route::post('/senha', 'sendLink')->name('password.email');
        Route::post('/redefinir', 'reset')->name('password.update');
    });
});
Route::post('/sair', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/tv/entrar', [DeviceAuthController::class, 'show'])->name('tv.confirm');
    Route::middleware('throttle:tv-confirm')->group(function () {
        Route::post('/tv/entrar', [DeviceAuthController::class, 'confirm'])->name('tv.confirm.submit');
        Route::post('/tv/entrar/autorizar', [DeviceAuthController::class, 'approve'])->name('tv.confirm.authorize');
    });
    Route::get('/minha-lista', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/minha-lista', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/minha-lista/{favorite}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/continuar-assistindo', [ContinueWatchingController::class, 'index'])->name('continue.index');
    Route::get('/historico', [HistoryController::class, 'index'])->name('history.index');
    Route::post('/historico', [HistoryController::class, 'update'])->name('history.update');
    Route::delete('/historico', [HistoryController::class, 'destroyAll'])->name('history.destroy-all');
    Route::delete('/historico/{id}', [HistoryController::class, 'destroy'])->name('history.destroy');
    Route::get('/perfis', [ProfileSelectionController::class, 'index'])->name('profiles.index');
    Route::get('/perfis/novo', [ProfileSelectionController::class, 'create'])->name('profiles.create');
    Route::post('/perfis', [ProfileSelectionController::class, 'store'])->name('profiles.store');
    Route::get('/perfis/{profile}/editar', [ProfileSelectionController::class, 'edit'])->name('profiles.edit');
    Route::put('/perfis/{profile}', [ProfileSelectionController::class, 'update'])->name('profiles.update');
    Route::delete('/perfis/{profile}', [ProfileSelectionController::class, 'destroy'])->name('profiles.destroy');
    Route::post('/perfis/{profile}/selecionar', [ProfileSelectionController::class, 'select'])->name('profiles.select');
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/usuarios', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/{user}/editar', [Admin\UserController::class, 'edit'])->name('users.edit');
    Route::put('/usuarios/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/usuarios/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::post('/filmes/importar', [Admin\MovieController::class, 'import'])->name('movies.import');
    Route::resource('filmes', Admin\MovieController::class)->parameters(['filmes' => 'movie'])->names('movies')->except(['show']);
    Route::post('/series/importar', [Admin\SeriesController::class, 'import'])->name('series.import');
    Route::resource('series', Admin\SeriesController::class)->names('series');
    Route::post('/series/{series}/temporadas', [Admin\SeasonController::class, 'store'])->name('seasons.store');
    Route::put('/temporadas/{season}', [Admin\SeasonController::class, 'update'])->name('seasons.update');
    Route::delete('/temporadas/{season}', [Admin\SeasonController::class, 'destroy'])->name('seasons.destroy');
    Route::post('/temporadas/{season}/episodios', [Admin\EpisodeController::class, 'store'])->name('episodes.store');
    Route::put('/episodios/{episode}', [Admin\EpisodeController::class, 'update'])->name('episodes.update');
    Route::delete('/episodios/{episode}', [Admin\EpisodeController::class, 'destroy'])->name('episodes.destroy');

    Route::resource('canais', Admin\ChannelController::class)->parameters(['canais' => 'channel'])->names('channels')->except(['show']);
    Route::post('/canais/{channel}/testar', [Admin\ChannelController::class, 'test'])->name('channels.test');

    Route::get('/taxonomias/{type}', [Admin\TaxonomyController::class, 'index'])->name('taxonomies.index');
    Route::post('/taxonomias/{type}', [Admin\TaxonomyController::class, 'store'])->name('taxonomies.store');
    Route::put('/taxonomias/{type}/{id}', [Admin\TaxonomyController::class, 'update'])->name('taxonomies.update');
    Route::delete('/taxonomias/{type}/{id}', [Admin\TaxonomyController::class, 'destroy'])->name('taxonomies.destroy');

    Route::resource('banners', Admin\BannerController::class)->names('banners')->except(['show']);
    Route::get('/fontes', [Admin\MediaSourceController::class, 'index'])->name('sources.index');
    Route::get('/fontes/{source}/editar', [Admin\MediaSourceController::class, 'edit'])->name('sources.edit');
    Route::post('/fontes', [Admin\MediaSourceController::class, 'store'])->name('sources.store');
    Route::post('/fontes/testar-todas', [Admin\MediaSourceController::class, 'testAll'])->name('sources.test-all');
    Route::put('/fontes/{source}', [Admin\MediaSourceController::class, 'update'])->name('sources.update');
    Route::delete('/fontes/{source}', [Admin\MediaSourceController::class, 'destroy'])->name('sources.destroy');
    Route::post('/fontes/{source}/testar', [Admin\MediaSourceController::class, 'test'])->name('sources.test');

    Route::get('/configuracoes', [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('/configuracoes', [Admin\SettingController::class, 'update'])->name('settings.update');
});
