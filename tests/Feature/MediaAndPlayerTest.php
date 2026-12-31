<?php
namespace Tests\Feature;

use App\Models\{Channel, ChannelCategory, Episode, MediaSource, Movie, Season, Series, User};
use App\Services\MediaSourceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaAndPlayerTest extends TestCase
{
    use RefreshDatabase;

    private function source($playable, array $overrides = []): MediaSource
    {
        return $playable->sources()->create(array_merge([
            'url' => 'https://example.com/video.m3u8', 'format' => 'hls', 'license' => 'CC BY',
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://example.com/licenca',
            'territories' => 'mundo', 'active' => true, 'verified_at' => now(),
        ], $overrides));
    }

    public function test_only_active_verified_source_plays(): void
    {
        $movie = Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte', 'kind' => 'standard']);
        $this->get('/assistir/filme/sem-fonte')->assertNotFound();
        $this->source($movie, ['verified_at' => null]);
        $this->get('/assistir/filme/sem-fonte')->assertNotFound();
        $this->source($movie, ['active' => false]);
        $this->get('/assistir/filme/sem-fonte')->assertNotFound();
        $this->source($movie);
        $this->get('/filmes/sem-fonte')->assertOk()->assertSee('Assistir');
        $this->get('/assistir/filme/sem-fonte')->assertOk()->assertSee('video-js');
    }

    public function test_incomplete_or_expired_authorization_does_not_play(): void
    {
        $movie = Movie::create(['title' => 'Fonte Vencida', 'slug' => 'fonte-vencida', 'kind' => 'standard']);
        $this->source($movie, ['valid_until' => now()->subDay()]);
        $this->get('/assistir/filme/fonte-vencida')->assertNotFound();
        $movie2 = Movie::create(['title' => 'Ficha Incompleta', 'slug' => 'ficha-incompleta', 'kind' => 'standard']);
        $this->source($movie2, ['rights_holder' => null]);
        $this->get('/assistir/filme/ficha-incompleta')->assertNotFound();
        $movie3 = Movie::create(['title' => 'Ficha Completa', 'slug' => 'ficha-completa', 'kind' => 'standard']);
        $source = $this->source($movie3, ['valid_until' => now()->addMonth()]);
        $this->assertTrue($source->hasCompleteAuthorization());
        $this->get('/assistir/filme/ficha-completa')->assertOk();
    }

    public function test_progress_saved_per_user_and_resumed(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme', 'kind' => 'standard']);
        $this->source($movie);
        $this->postJson('/historico', ['type' => 'movie', 'id' => $movie->id, 'position' => 42, 'duration' => 100])
            ->assertUnauthorized();
        $this->actingAs($user)->postJson('/historico', ['type' => 'movie', 'id' => $movie->id, 'position' => 42, 'duration' => 100])->assertOk();
        $this->assertDatabaseHas('watch_histories', ['user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 42]);
        $this->actingAs($user)->get('/assistir/filme/filme')->assertOk()->assertSee('data-resume="42"', false);
        $this->actingAs($user)->get('/historico')->assertOk()->assertSee('Filme');
    }

    public function test_episode_player_and_channel_player(): void
    {
        $series = Series::create(['title' => 'S', 'slug' => 's', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'E1']);
        $this->source($episode, ['format' => 'mp4', 'url' => 'https://example.com/v.mp4']);
        $episode2 = Episode::create(['season_id' => $season->id, 'number' => 2, 'title' => 'E2 sem fonte']);
        $episode3 = Episode::create(['season_id' => $season->id, 'number' => 3, 'title' => 'E3']);
        $this->source($episode3, ['format' => 'mp4', 'url' => 'https://example.com/v3.mp4']);
        $this->get('/series/s')->assertOk()->assertSee('Assistir');
        $this->get('/filmes')->assertOk();
        $this->get('/assistir/episodio/'.$episode->id)->assertOk()->assertSee('Episódio 1')->assertSee(route('player.episode', $episode3), false);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal', 'slug' => 'canal', 'active' => true]);
        $this->get('/assistir/canal/canal')->assertNotFound();
        $this->source($channel);
        $this->get('/assistir/canal/canal')->assertOk()->assertSee('Canal');
    }

    public function test_episode_navigation_follows_season_number_not_creation_order(): void
    {
        $series = Series::create(['title' => 'Ordem', 'slug' => 'ordem', 'kind' => 'standard']);
        $season2 = Season::create(['series_id' => $series->id, 'number' => 2]);
        $episodeSeason2 = Episode::create(['season_id' => $season2->id, 'number' => 1, 'title' => 'T2E1']);
        $season1 = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episodeSeason1 = Episode::create(['season_id' => $season1->id, 'number' => 1, 'title' => 'T1E1']);
        $this->source($episodeSeason1, ['url' => 'https://example.com/t1.mp4', 'format' => 'mp4']);
        $this->source($episodeSeason2, ['url' => 'https://example.com/t2.mp4', 'format' => 'mp4']);

        $this->get('/assistir/episodio/'.$episodeSeason1->id)->assertOk()
            ->assertSee(route('player.episode', $episodeSeason2), false)
            ->assertDontSee('Episódio anterior');
        $this->get('/assistir/episodio/'.$episodeSeason2->id)->assertOk()
            ->assertSee(route('player.episode', $episodeSeason1), false)
            ->assertDontSee('Próximo episódio');
    }

    public function test_ssrf_blocking_and_stream_test(): void
    {
        $media = app(MediaSourceService::class);
        foreach (['http://127.0.0.1/x', 'http://localhost/x', 'ftp://example.com/x', 'http://192.168.0.10/x', 'http://169.254.169.254', 'http://[::1]/x', 'http://[fc00::1]/x', 'http://[fe80::1]/x'] as $url) {
            $this->assertFalse($media->isSafeUrl($url), $url);
        }
        $this->assertTrue($media->isSafeUrl('https://93.184.216.34/video.m3u8'));
        $this->assertTrue($media->isSafeUrl('https://[2001:4860:4860::8888]/video.m3u8'));
        Http::fake(['*' => Http::response("#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl', 'Access-Control-Allow-Origin' => '*'])]);
        $movie = Movie::create(['title' => 'M', 'slug' => 'm', 'kind' => 'standard']);
        $source = $this->source($movie, ['verified_at' => null, 'url' => 'https://93.184.216.34/video.m3u8']);
        $this->assertTrue($media->verify($source));
        $this->assertNotNull($source->fresh()->verified_at);
    }

    public function test_home_banner_for_series_uses_first_playable_episode(): void
    {
        $series = Series::create(['title' => 'Série Banner', 'slug' => 'serie-banner', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Piloto']);
        $this->source($episode);
        \App\Models\Banner::create([
            'title' => 'Destaque Série', 'active' => true,
            'bannerable_type' => 'series', 'bannerable_id' => $series->id,
        ]);
        $this->get('/')->assertOk()->assertSee('Destaque Série')->assertSee(route('player.episode', $episode), false);
    }


    public function test_deleting_content_removes_polymorphic_dependents(): void
    {
        $user = User::create(['name' => 'Lia', 'email' => 'lia@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme Excluído', 'slug' => 'filme-excluido', 'kind' => 'standard']);
        $this->source($movie);
        $user->favorites()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 1, 'duration' => 2, 'watched_at' => now()]);
        \App\Models\Banner::create(['title' => 'Banner do Filme', 'active' => true, 'bannerable_type' => 'movie', 'bannerable_id' => $movie->id]);
        $movie->delete();
        $this->assertDatabaseMissing('media_sources', ['playable_type' => 'movie', 'playable_id' => $movie->id]);
        $this->assertDatabaseMissing('favorites', ['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $this->assertDatabaseMissing('watch_histories', ['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $this->assertDatabaseMissing('banners', ['bannerable_type' => 'movie', 'bannerable_id' => $movie->id]);

        $series = Series::create(['title' => 'Série Excluída', 'slug' => 'serie-excluida', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'E1']);
        $this->source($episode);
        $user->histories()->create(['watchable_type' => 'episode', 'watchable_id' => $episode->id, 'position' => 1, 'duration' => 2, 'watched_at' => now()]);
        $series->delete();
        $this->assertDatabaseMissing('seasons', ['id' => $season->id]);
        $this->assertDatabaseMissing('episodes', ['id' => $episode->id]);
        $this->assertDatabaseMissing('media_sources', ['playable_type' => 'episode', 'playable_id' => $episode->id]);
        $this->assertDatabaseMissing('watch_histories', ['watchable_type' => 'episode', 'watchable_id' => $episode->id]);

        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal Excluído', 'slug' => 'canal-excluido', 'active' => true]);
        $this->source($channel);
        $user->favorites()->create(['watchable_type' => 'channel', 'watchable_id' => $channel->id]);
        $channel->delete();
        $this->assertDatabaseMissing('media_sources', ['playable_type' => 'channel', 'playable_id' => $channel->id]);
        $this->assertDatabaseMissing('favorites', ['watchable_type' => 'channel', 'watchable_id' => $channel->id]);
    }


    public function test_live_channel_does_not_resume_or_expose_progress_save(): void
    {
        $user = User::create(['name' => 'Live', 'email' => 'live@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme-live', 'kind' => 'standard']);
        $this->source($movie);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv-live']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal', 'slug' => 'canal-live', 'active' => true]);
        $this->source($channel);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 42, 'duration' => 100, 'watched_at' => now()]);
        $user->histories()->create(['watchable_type' => 'channel', 'watchable_id' => $channel->id, 'position' => 33, 'duration' => 100, 'watched_at' => now()]);

        $this->actingAs($user)->get('/assistir/filme/filme-live')->assertOk()
            ->assertSee('data-is-live="0"', false)
            ->assertSee('data-resume="42"', false)
            ->assertSee('data-save-url="'.route('history.update').'"', false);
        $this->actingAs($user)->get('/assistir/canal/canal-live')->assertOk()
            ->assertSee('data-is-live="1"', false)
            ->assertSee('data-resume="0"', false)
            ->assertDontSee('data-resume="33"', false)
            ->assertSee('data-save-url=""', false)
            ->assertDontSee('data-save-url="'.route('history.update').'"', false);
    }

    public function test_channel_history_update_never_stores_progress(): void
    {
        $user = User::create(['name' => 'Live', 'email' => 'live2@example.com', 'password' => 'segredo123']);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv-live-2']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal', 'slug' => 'canal-live-2', 'active' => true]);
        $this->actingAs($user)->postJson('/historico', ['type' => 'channel', 'id' => $channel->id, 'position' => 77, 'duration' => 100])->assertOk();
        $this->assertDatabaseHas('watch_histories', [
            'user_id' => $user->id, 'watchable_type' => 'channel', 'watchable_id' => $channel->id,
            'position' => 0, 'duration' => 0,
        ]);
    }

    public function test_player_script_supports_auto_quality_and_saves_ended_once(): void
    {
        $script = file_get_contents(public_path('js/player.js'));
        $this->assertStringContainsString('Automático', $script);
        $this->assertStringContainsString("auto.value = '-1'", $script);
        $this->assertStringContainsString('isLive', $script);
        $this->assertSame(1, substr_count($script, 'fetch(saveUrl'));
    }

    public function test_continue_watching_page_home_and_removal_handle_progress_and_authorization(): void
    {
        $user = User::create(['name' => 'Carla', 'email' => 'carla-continue@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme Em Andamento', 'slug' => 'filme-em-andamento', 'kind' => 'standard', 'poster_url' => '/images/demo/big-buck-bunny-poster.jpg']);
        $this->source($movie);
        $series = Series::create(['title' => 'Série Em Andamento', 'slug' => 'serie-em-andamento', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Episódio Inicial']);
        $this->source($episode, ['format' => 'mp4', 'url' => 'https://example.com/ep.mp4']);
        $completed = Movie::create(['title' => 'Filme Concluído', 'slug' => 'filme-concluido', 'kind' => 'standard']);
        $this->source($completed);
        $hidden = Movie::create(['title' => 'Filme Sem Fonte', 'slug' => 'filme-sem-fonte-continue', 'kind' => 'standard']);
        $zero = Movie::create(['title' => 'Filme Não Iniciado', 'slug' => 'filme-nao-iniciado', 'kind' => 'standard']);
        $this->source($zero);

        $movieHistory = \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $movie->id,
            'position' => 30, 'duration' => 120, 'watched_at' => now()->subMinutes(5),
        ]);
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'episode', 'watchable_id' => $episode->id,
            'position' => 20, 'duration' => 80, 'watched_at' => now(),
        ]);
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $completed->id,
            'position' => 100, 'duration' => 100, 'watched_at' => now()->subMinute(),
        ]);
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $hidden->id,
            'position' => 10, 'duration' => 100, 'watched_at' => now()->subMinutes(2),
        ]);
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $zero->id,
            'position' => 0, 'duration' => 100, 'watched_at' => now()->subMinutes(3),
        ]);

        $this->get('/continuar-assistindo')->assertRedirect(route('login'));

        $this->actingAs($user)->get('/continuar-assistindo')->assertOk()
            ->assertSee('Filme Em Andamento')->assertSee('Série Em Andamento')->assertSee('T1 E1')
            ->assertSee('restantes')
            ->assertDontSee('Filme Concluído')->assertDontSee('Filme Sem Fonte')->assertDontSee('Filme Não Iniciado')
            ->assertViewHas('items', fn ($items) => $items->count() === 2 && $items->first()['id'] === $episode->id && $items->last()['id'] === $movie->id);

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Continue assistindo')
            ->assertViewHas('continueWatching', fn ($items) => $items->count() === 2
                && $items->pluck('title')->contains('Filme Em Andamento')
                && $items->pluck('title')->contains('Série Em Andamento'));

        $this->actingAs($user)->from('/continuar-assistindo')->delete(route('history.destroy', $movieHistory->id))
            ->assertRedirect('/continuar-assistindo');
        $this->assertDatabaseMissing('watch_histories', ['id' => $movieHistory->id]);
        $this->actingAs($user)->get('/continuar-assistindo')->assertOk()
            ->assertDontSee('Filme Em Andamento')->assertSee('Série Em Andamento');
    }

    public function test_player_view_css_and_script_expose_custom_controls_and_cast(): void
    {
        $movie = Movie::create(['title' => 'Filme Player Novo', 'slug' => 'filme-player-novo', 'kind' => 'standard']);
        $this->source($movie);

        $this->get('/assistir/filme/filme-player-novo')->assertOk()
            ->assertSee('tvex-player-shell', false)
            ->assertSee('tvex-player-ui', false)
            ->assertSee('tvex-settings-panel', false)
            ->assertSee('tvexCastHelp', false)
            ->assertSee('data-cast-trigger', false)
            ->assertSee('x-webkit-airplay="allow"', false)
            ->assertSee('tvex-play-center', false)
            ->assertSee('tvex-seek', false)
            ->assertSee('tvex-subtitles', false);

        $script = file_get_contents(public_path('js/player.js'));
        foreach (['controls: false', 'CastContext', 'CC1AD845', 'webkitShowPlaybackTargetPicker', 'requestPictureInPicture', 'ArrowRight', 'tvex-settings-toggle', 'tvex-cast-badge'] as $needle) {
            $this->assertStringContainsString($needle, $script);
        }

        $css = file_get_contents(public_path('css/tvex.css'));
        foreach (['.tvex-player-shell', '.tvex-player-ui', '.tvex-player-shell.is-idle .tvex-player-ui', '.tvex-settings-panel', '.tvex-cast-badge', '.tvex-seek::-webkit-slider-thumb'] as $needle) {
            $this->assertStringContainsString($needle, $css);
        }
    }

    public function test_home_continue_watching_hides_items_without_authorized_source(): void
    {
        $user = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte-home', 'kind' => 'standard']);
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $movie->id,
            'position' => 10, 'duration' => 100, 'watched_at' => now(),
        ]);
        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('Continue assistindo');
        $this->source($movie);
        $this->actingAs($user)->get('/')->assertOk()->assertSee('Continue assistindo');
    }

}
