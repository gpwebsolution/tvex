<?php
namespace Tests\Feature;

use App\Models\{Channel, ChannelCategory, Episode, MediaSource, Movie, Season, Series};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckLinksCommandTest extends TestCase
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

    private function movie(string $slug): Movie
    {
        return Movie::create(['title' => ucfirst($slug), 'slug' => $slug, 'kind' => 'standard']);
    }

    public function test_check_links_reports_ok_warning_and_failure_and_updates_sources(): void
    {
        Http::fake([
            'https://93.184.216.34/ok.mp4' => Http::response('', 200, ['Content-Type' => 'video/mp4']),
            'https://93.184.216.34/live.m3u8' => Http::response("#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl']),
            'https://93.184.216.34/broken.mp4' => Http::response('', 404),
        ]);
        $movie = $this->movie('links');
        $ok = $this->source($movie, ['url' => 'https://93.184.216.34/ok.mp4']);
        $warning = $this->source($movie, ['url' => 'https://93.184.216.34/live.m3u8', 'format' => 'hls']);
        $broken = $this->source($movie, ['url' => 'https://93.184.216.34/broken.mp4', 'verified_at' => now()]);

        $exit = Artisan::call('tvex:check-links', ['--json' => true]);
        $data = json_decode(trim(Artisan::output()), true);

        $this->assertSame(1, $exit);
        $this->assertSame(3, $data['total']);
        $this->assertSame(2, $data['ok']);
        $this->assertSame(1, $data['failed']);
        $this->assertSame(1, $data['warnings']);
        $this->assertSame('https://93.184.216.34/live.m3u8', $data['sources'][1]['url']);
        $this->assertNull($data['sources'][1]['error']);
        $this->assertStringContainsString('CORS', $data['sources'][1]['warning']);
        $this->assertSame(404, $data['sources'][2]['status']);
        $this->assertStringContainsString('HTTP 404', $data['sources'][2]['error']);
        $this->assertNull($broken->fresh()->verified_at);
        $this->assertSame(1, $broken->fresh()->consecutive_failures);
        $this->assertNotNull($ok->fresh()->verified_at);
        $this->assertStringContainsString('CORS', (string) $warning->fresh()->last_test_warning);
    }

    public function test_check_links_dry_run_does_not_change_database(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $source = $this->source($this->movie('dry'), ['verified_at' => now(), 'consecutive_failures' => 0]);
        $before = $source->fresh()->only(['verified_at', 'last_tested_at', 'last_test_error', 'consecutive_failures', 'active']);

        $exit = Artisan::call('tvex:check-links', ['--dry-run' => true, '--json' => true]);
        $data = json_decode(trim(Artisan::output()), true);

        $this->assertSame(1, $exit);
        $this->assertTrue($data['dry_run']);
        $this->assertSame(1, $data['failed']);
        $after = $source->fresh()->only(['verified_at', 'last_tested_at', 'last_test_error', 'consecutive_failures', 'active']);
        $this->assertEquals($before, $after);
    }

    public function test_check_links_filters_inactive_by_default_and_supports_all_and_ids(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'video/mp4'])]);
        $active = $this->source($this->movie('active'));
        $inactive = $this->source($this->movie('inactive'), ['active' => false]);

        $this->assertSame(0, Artisan::call('tvex:check-links', ['--json' => true]));
        $default = json_decode(trim(Artisan::output()), true);
        $this->assertSame(1, $default['total']);
        $this->assertSame($active->id, $default['sources'][0]['id']);

        $this->assertSame(0, Artisan::call('tvex:check-links', ['--all' => true, '--json' => true]));
        $all = json_decode(trim(Artisan::output()), true);
        $this->assertSame(2, $all['total']);

        $this->assertSame(0, Artisan::call('tvex:check-links', ['--id' => [$inactive->id], '--json' => true]));
        $one = json_decode(trim(Artisan::output()), true);
        $this->assertSame(1, $one['total']);
        $this->assertSame($inactive->id, $one['sources'][0]['id']);
    }

    public function test_check_links_handles_series_episode_channel_and_empty_database(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'video/mp4'])]);
        $this->assertSame(0, Artisan::call('tvex:check-links', ['--json' => true]));
        $empty = json_decode(trim(Artisan::output()), true);
        $this->assertSame(0, $empty['total']);
        $this->assertSame([], $empty['sources']);

        $series = Series::create(['title' => 'Série Links', 'slug' => 'serie-links', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Episódio Links']);
        $this->source($episode);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal Links', 'slug' => 'canal-links', 'active' => true]);
        $this->source($channel);

        $this->assertSame(0, Artisan::call('tvex:check-links', ['--json' => true]));
        $data = json_decode(trim(Artisan::output()), true);
        $this->assertSame(2, $data['total']);
        $this->assertSame(['episódio', 'canal'], array_column($data['sources'], 'type'));
    }
}
