<?php
namespace Tests\Feature;

use App\Jobs\VerifyMediaSource;
use App\Models\{Channel, ChannelCategory, Episode, MediaSource, Movie, Role, Season, Series, User};
use App\Services\MediaSourceService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MediaSourceVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function source($playable, array $overrides = []): MediaSource
    {
        return $playable->sources()->create(array_merge([
            'url' => 'https://93.184.216.34/video.mp4',
            'format' => 'mp4',
            'license' => 'CC BY',
            'rights_holder' => 'TVEX',
            'license_type' => 'creative_commons',
            'rights_url' => 'https://93.184.216.34/licenca',
            'territories' => 'mundo',
            'active' => true,
            'verified_at' => now(),
        ], $overrides));
    }

    private function movie(string $slug = 'filme'): Movie
    {
        return Movie::create(['title' => ucfirst($slug), 'slug' => $slug, 'kind' => 'standard']);
    }

    public function test_verification_follows_safe_redirects_and_uses_final_destination(): void
    {
        Http::fake([
            'https://93.184.216.34/start.mp4' => Http::response('', 302, ['Location' => '/middle.mp4']),
            'https://93.184.216.34/middle.mp4' => Http::response('', 301, ['Location' => 'https://1.1.1.1/final.mp4']),
            'https://1.1.1.1/final.mp4' => Http::response('', 200, ['Content-Type' => 'video/mp4']),
            '*' => Http::response('', 500),
        ]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/start.mp4', 'verified_at' => null]);

        $this->assertTrue(app(MediaSourceService::class)->verify($source));
        $source->refresh();
        $this->assertNotNull($source->verified_at);
        $this->assertNull($source->last_test_error);
        $this->assertNotNull($source->last_tested_at);
        $this->assertSame(0, $source->consecutive_failures);
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'HEAD' && str_ends_with($request->url(), '/final.mp4'));
    }

    public function test_verification_blocks_unsafe_redirect_without_requesting_internal_target(): void
    {
        Http::fake([
            'https://93.184.216.34/start.mp4' => Http::response('', 302, ['Location' => 'http://127.0.0.1/private.mp4']),
            '*' => Http::response('', 200, ['Content-Type' => 'video/mp4']),
        ]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/start.mp4', 'verified_at' => null]);

        $this->assertFalse(app(MediaSourceService::class)->verify($source));
        $source->refresh();
        $this->assertNull($source->verified_at);
        $this->assertStringContainsString('não permitida', (string) $source->last_test_error);
        Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '127.0.0.1'));
    }

    public function test_verification_fails_after_more_than_five_redirects(): void
    {
        Http::fake(function (ClientRequest $request) {
            if (preg_match('#/r(\d+)\.mp4$#', $request->url(), $matches)) {
                $n = (int) $matches[1];
                if ($n < 6) {
                    return Http::response('', 302, ['Location' => '/r'.($n + 1).'.mp4']);
                }
                return Http::response('', 200, ['Content-Type' => 'video/mp4']);
            }
            return Http::response('', 404);
        });
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/r0.mp4', 'verified_at' => null]);

        $this->assertFalse(app(MediaSourceService::class)->verify($source));
        $this->assertStringContainsString('redirecionamentos', (string) $source->fresh()->last_test_error);
    }

    public function test_head_not_allowed_falls_back_to_range_get_without_full_download(): void
    {
        Http::fake(function (ClientRequest $request) {
            if ($request->method() === 'HEAD') {
                return Http::response('', 405);
            }
            if ($request->method() === 'GET') {
                return Http::response(str_repeat('a', 512), 206, ['Content-Type' => 'video/mp4', 'Content-Range' => 'bytes 0-511/999999']);
            }
            return Http::response('', 500);
        });
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/video.mp4', 'verified_at' => null]);

        $this->assertTrue(app(MediaSourceService::class)->verify($source));
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'GET' && $request->hasHeader('Range'));
    }

    public function test_verification_rejects_wrong_content_type(): void
    {
        Http::fake(['*' => Http::response('<html>erro</html>', 200, ['Content-Type' => 'text/html'])]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/video.mp4', 'verified_at' => null]);

        $this->assertFalse(app(MediaSourceService::class)->verify($source));
        $this->assertStringContainsString('Content-Type', (string) $source->fresh()->last_test_error);
    }

    public function test_hls_requires_extm3u_and_checks_a_variant(): void
    {
        $master = "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=800000\nsub/720.m3u8\n";
        $variant = "#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n";
        Http::fake([
            'https://93.184.216.34/live/master.m3u8' => Http::response($master, 200, ['Content-Type' => 'application/vnd.apple.mpegurl', 'Access-Control-Allow-Origin' => '*']),
            'https://93.184.216.34/live/sub/720.m3u8' => Http::response($variant, 200, ['Content-Type' => 'application/vnd.apple.mpegurl', 'Access-Control-Allow-Origin' => '*']),
            '*' => Http::response('', 404),
        ]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/live/master.m3u8', 'format' => 'hls', 'verified_at' => null]);

        $this->assertTrue(app(MediaSourceService::class)->verify($source));
        $source->refresh();
        $this->assertNotNull($source->verified_at);
        $this->assertNull($source->last_test_warning);
        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), '/live/sub/720.m3u8'));
    }

    public function test_hls_rejects_manifest_without_extm3u(): void
    {
        Http::fake(['*' => Http::response('não é playlist', 200, ['Content-Type' => 'application/vnd.apple.mpegurl'])]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/live.m3u8', 'format' => 'hls', 'verified_at' => null]);
        $this->assertFalse(app(MediaSourceService::class)->verify($source));
        $this->assertStringContainsString('#EXTM3U', (string) $source->fresh()->last_test_error);
    }

    public function test_hls_rejects_unsafe_variant_without_requesting_internal_url(): void
    {
        Http::fake(['*' => Http::response("#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1\nhttp://127.0.0.1/evil.m3u8\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl'])]);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/master.m3u8', 'format' => 'hls', 'verified_at' => null]);
        $this->assertFalse(app(MediaSourceService::class)->verify($source));
        $this->assertStringContainsString('não permitida', (string) $source->fresh()->last_test_error);
        Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '127.0.0.1'));
    }

    public function test_hls_without_cors_is_verified_but_warns(): void
    {
        Http::fake([
            'https://93.184.216.34/live.m3u8' => Http::response("#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl']),
        ]);
        config(['app.url' => 'https://tvex.example.com']);
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/live.m3u8', 'format' => 'hls', 'verified_at' => null]);

        $this->assertTrue(app(MediaSourceService::class)->verify($source));
        $this->assertNotNull($source->fresh()->verified_at);
        $this->assertStringContainsString('CORS', (string) $source->fresh()->last_test_warning);
    }

    public function test_one_failure_clears_verified_at_and_only_three_deactivate_source(): void
    {
        $recovered = false;
        Http::fake(function () use (&$recovered) {
            return $recovered
                ? Http::response('', 200, ['Content-Type' => 'video/mp4'])
                : Http::response('', 404);
        });
        $source = $this->source($this->movie(), ['url' => 'https://93.184.216.34/video.mp4', 'active' => true, 'verified_at' => now()]);
        $media = app(MediaSourceService::class);

        for ($i = 1; $i <= 2; $i++) {
            $this->assertFalse($media->verify($source));
            $source->refresh();
            $this->assertNull($source->verified_at);
            $this->assertSame($i, $source->consecutive_failures);
            $this->assertTrue($source->active);
            $this->assertNotEmpty($source->last_test_error);
            $this->assertNotNull($source->last_tested_at);
        }

        $this->assertFalse($media->verify($source));
        $source->refresh();
        $this->assertSame(3, $source->consecutive_failures);
        $this->assertFalse($source->active);
        $this->assertTrue($source->auto_disabled);

        $recovered = true;
        $this->assertTrue($media->verify($source));
        $source->refresh();
        $this->assertTrue($source->active);
        $this->assertFalse($source->auto_disabled);
        $this->assertSame(0, $source->consecutive_failures);
        $this->assertNotNull($source->verified_at);
        $this->assertNull($source->last_test_error);
    }

    public function test_sources_are_ordered_by_priority_and_fallback_to_next_after_failure(): void
    {
        $movie = $this->movie('prioridade');
        $low = $this->source($movie, ['url' => 'https://93.184.216.34/low.mp4', 'priority' => 1]);
        $high = $this->source($movie, ['url' => 'https://93.184.216.34/high.mp4', 'priority' => 10]);
        $media = app(MediaSourceService::class);

        $this->assertSame($high->id, $media->playableSource($movie)->id);
        $response = $this->get('/assistir/filme/prioridade');
        $response->assertOk()->assertSee('https://93.184.216.34/high.mp4', false);
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'low.mp4'), strpos($html, 'high.mp4'));

        Http::fake(['*' => Http::response('', 404)]);
        $this->assertFalse($media->verify($high));
        $this->assertSame($low->id, $media->playableSource($movie->fresh())->id);
    }

    public function test_verify_sources_command_dispatches_jobs_and_is_scheduled(): void
    {
        Queue::fake();
        $movieSource = $this->source($this->movie('comando'));
        $series = Series::create(['title' => 'Série', 'slug' => 'serie', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Ep']);
        $episodeSource = $this->source($episode);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal', 'slug' => 'canal', 'active' => true]);
        $channelSource = $this->source($channel);
        $inactiveSource = $this->source($this->movie('inativo'), ['active' => false]);

        $this->artisan('tvex:verify-sources')->assertSuccessful();
        Queue::assertPushed(VerifyMediaSource::class, 3);
        Queue::assertPushed(VerifyMediaSource::class, fn ($job) => $job->sourceId === $movieSource->id);
        Queue::assertPushed(VerifyMediaSource::class, fn ($job) => $job->sourceId === $episodeSource->id);
        Queue::assertPushed(VerifyMediaSource::class, fn ($job) => $job->sourceId === $channelSource->id);
        Queue::assertNotPushed(VerifyMediaSource::class, fn ($job) => $job->sourceId === $inactiveSource->id);

        $events = collect(app(Schedule::class)->events());
        $this->assertTrue($events->contains(fn ($event) => str_contains((string) ($event->command ?? ''), 'tvex:verify-sources')));
    }

    public function test_admin_source_index_shows_diagnostics_and_test_all_action(): void
    {
        Http::fake(['*' => Http::response("#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl', 'Access-Control-Allow-Origin' => '*'])]);
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-stage1@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $source = $this->source($this->movie('admin-source'), [
            'url' => 'http://93.184.216.34/live.m3u8',
            'format' => 'hls',
            'verified_at' => null,
            'priority' => 5,
            'last_tested_at' => now()->subHour(),
            'last_test_error' => 'Falha de exemplo',
            'last_test_warning' => 'HLS sem CORS',
            'consecutive_failures' => 2,
        ]);

        $this->actingAs($admin)->get('/admin/fontes')
            ->assertOk()
            ->assertSee('Testar todas')
            ->assertSee('Prioridade')
            ->assertSee('Último teste')
            ->assertSee('Falha de exemplo')
            ->assertSee('HLS sem CORS')
            ->assertSee('HTTP');

        $this->actingAs($admin)->post('/admin/fontes/testar-todas')->assertRedirect();
        $source->refresh();
        $this->assertNotNull($source->verified_at);
        $this->assertNull($source->last_test_error);
        $this->assertSame(0, $source->consecutive_failures);
    }
}
