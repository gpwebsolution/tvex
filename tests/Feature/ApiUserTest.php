<?php
namespace Tests\Feature;

use App\Models\{ApiToken, Channel, ChannelCategory, Episode, Favorite, Movie, Season, Series, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiUserTest extends TestCase
{
    use RefreshDatabase;

    private function token(User $user): string
    {
        return ApiToken::issue($user)[1];
    }

    private function source($playable): void
    {
        $playable->sources()->create([
            'url' => 'https://example.com/video.m3u8', 'format' => 'hls', 'license' => 'CC BY',
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://example.com/licenca',
            'territories' => 'mundo', 'active' => true, 'verified_at' => now(),
        ]);
    }

    private function playableContent(): array
    {
        $movie = Movie::create(['title' => 'Filme API', 'slug' => 'filme-api', 'kind' => 'standard']);
        $this->source($movie);
        $series = Series::create(['title' => 'Série API', 'slug' => 'serie-api', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Ep API']);
        $this->source($episode);
        $category = ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal API', 'slug' => 'canal-api', 'active' => true]);
        $this->source($channel);

        return [$movie, $series, $episode, $channel];
    }

    public function test_user_endpoints_require_bearer_token(): void
    {
        $this->getJson('/api/v1/favorites')->assertStatus(401)->assertJsonPath('error.code', 'unauthenticated');
        $this->getJson('/api/v1/history')->assertStatus(401);
        $this->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => 1])->assertStatus(401);
        $this->withHeaders(['Authorization' => 'Bearer inválido'])->getJson('/api/v1/favorites')->assertStatus(401);
    }

    public function test_favorites_add_list_and_remove_with_ownership_check(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-fav@example.com', 'password' => 'segredo123']);
        $other = User::create(['name' => 'Bia', 'email' => 'bia-fav@example.com', 'password' => 'segredo123']);
        [$movie, $series, , $channel] = $this->playableContent();
        $hidden = Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte-fav', 'kind' => 'standard']);

        $token = $this->token($user);
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $movie->id])
            ->assertCreated()->assertJsonPath('data.item.id', $movie->id);
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $movie->id])
            ->assertOk();
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'series', 'id' => $series->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'channel', 'id' => $channel->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $hidden->id])->assertStatus(404);
        $this->assertSame(3, Favorite::where('user_id', $user->id)->count());

        $list = $this->withToken($token)->getJson('/api/v1/favorites')->assertOk();
        $this->assertCount(3, $list->json('data'));
        $ids = collect($list->json('data'))->pluck('item.id')->all();
        $this->assertContains($movie->id, $ids);
        $this->assertContains($series->id, $ids);
        $this->assertContains($channel->id, $ids);

        $favorite = Favorite::where('user_id', $user->id)->where('watchable_id', $movie->id)->first();
        $this->withToken($this->token($other))->deleteJson('/api/v1/favorites/'.$favorite->id)->assertStatus(403);
        $this->withToken($token)->deleteJson('/api/v1/favorites/'.$favorite->id)->assertNoContent();
        $this->assertDatabaseMissing('favorites', ['id' => $favorite->id]);
        $this->withToken($token)->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_history_save_list_clamp_and_delete(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-hist@example.com', 'password' => 'segredo123']);
        [$movie, , $episode, $channel] = $this->playableContent();
        $hidden = Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte-hist', 'kind' => 'standard']);
        $token = $this->token($user);

        $this->withToken($token)->postJson('/api/v1/history', ['type' => 'movie', 'id' => $movie->id, 'position' => 150, 'duration' => 100])
            ->assertOk()
            ->assertJsonPath('data.position', 100)
            ->assertJsonPath('data.progress', 100);
        $this->withToken($token)->postJson('/api/v1/history', ['type' => 'episode', 'id' => $episode->id, 'position' => 20, 'duration' => 80])
            ->assertOk()->assertJsonPath('data.item.id', $episode->id);
        $this->withToken($token)->postJson('/api/v1/history', ['type' => 'channel', 'id' => $channel->id, 'position' => 77, 'duration' => 100])
            ->assertOk()->assertJsonPath('data.position', 0)->assertJsonPath('data.duration', 0);
        $this->withToken($token)->postJson('/api/v1/history', ['type' => 'movie', 'id' => $hidden->id, 'position' => 1])
            ->assertStatus(404);

        $list = $this->withToken($token)->getJson('/api/v1/history')->assertOk();
        $this->assertCount(3, $list->json('data'));
        $this->assertDatabaseHas('watch_histories', ['user_id' => $user->id, 'watchable_type' => 'channel', 'position' => 0, 'duration' => 0]);

        $entry = $list->json('data.0');
        $this->withToken($token)->deleteJson('/api/v1/history/'.$entry['id'])->assertNoContent();
        $this->assertDatabaseCount('watch_histories', 2);
        $this->withToken($token)->deleteJson('/api/v1/history')->assertNoContent();
        $this->assertDatabaseCount('watch_histories', 0);
    }

    public function test_continue_watching_endpoint_requires_auth_and_returns_only_in_progress_playable_items(): void
    {
        $this->getJson('/api/v1/continue-watching')->assertStatus(401);

        $user = User::create(['name' => 'Ana', 'email' => 'ana-continue@example.com', 'password' => 'segredo123']);
        [$movie, $series, $episode, $channel] = $this->playableContent();
        $completed = Movie::create(['title' => 'Filme Terminado API', 'slug' => 'filme-terminado-api', 'kind' => 'standard']);
        $this->source($completed);
        $hidden = Movie::create(['title' => 'Filme Oculto API', 'slug' => 'filme-oculto-api', 'kind' => 'standard']);
        $token = $this->token($user);

        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 30, 'duration' => 120, 'watched_at' => now()->subMinute()]);
        $user->histories()->create(['watchable_type' => 'episode', 'watchable_id' => $episode->id, 'position' => 20, 'duration' => 80, 'watched_at' => now()]);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $completed->id, 'position' => 100, 'duration' => 100, 'watched_at' => now()->subMinutes(2)]);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $hidden->id, 'position' => 10, 'duration' => 100, 'watched_at' => now()->subMinutes(3)]);
        $user->histories()->create(['watchable_type' => 'channel', 'watchable_id' => $channel->id, 'position' => 0, 'duration' => 0, 'watched_at' => now()->subMinutes(4)]);

        $this->withToken($token)->getJson('/api/v1/continue-watching')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'episode')
            ->assertJsonPath('data.0.item.id', $episode->id)
            ->assertJsonPath('data.0.progress', 25)
            ->assertJsonPath('data.1.type', 'movie')
            ->assertJsonPath('data.1.item.id', $movie->id)
            ->assertJsonPath('data.1.progress', 25);

        $this->withToken($token)->getJson('/api/v1/continue-watching?limit=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item.id', $episode->id);

        $this->withToken($token)->getJson('/api/v1/continue-watching?limit=0')->assertStatus(422);

        $movie->sources()->update(['active' => false]);
        $this->withToken($token)->getJson('/api/v1/continue-watching')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item.id', $episode->id);
    }

    public function test_history_and_favorites_hide_items_that_lost_authorized_source(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-hide@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme Vai Sair', 'slug' => 'filme-vai-sair', 'kind' => 'standard']);
        $this->source($movie);
        $token = $this->token($user);
        $this->withToken($token)->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $movie->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/history', ['type' => 'movie', 'id' => $movie->id, 'position' => 10, 'duration' => 100])->assertOk();

        $movie->sources()->update(['active' => false]);
        $this->withToken($token)->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($token)->getJson('/api/v1/history')->assertOk()->assertJsonCount(0, 'data');
    }
}
