<?php
namespace Tests\Feature;

use App\Models\{ApiToken, Channel, ChannelCategory, Episode, Favorite, MediaSource, Movie, Profile, Season, Series, User, WatchHistory};
use App\Services\ProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function source($playable, array $overrides = []): MediaSource
    {
        return $playable->sources()->create(array_merge([
            'url' => 'https://example.com/video.m3u8', 'format' => 'hls', 'license' => 'CC BY',
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://example.com/licenca',
            'territories' => 'mundo', 'active' => true, 'verified_at' => now(), 'priority' => 0,
        ], $overrides));
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'avatar.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2n0sAAAAASUVORK5CYII=')
        );
    }

    public function test_profiles_crud_validation_avatar_pin_and_ownership(): void
    {
        Storage::fake('public');
        $user = User::create(['name' => 'Ana', 'email' => 'ana-profile@example.com', 'password' => 'segredo123']);
        $main = $user->profiles()->firstOrFail();
        $this->assertTrue($main->is_main);
        $this->assertSame('Ana', $main->name);

        $this->actingAs($user)->get('/perfis')->assertOk()
            ->assertSee('Quem está assistindo?')->assertSee('Ana')->assertSee('Principal');

        $this->actingAs($user)->post('/perfis', [
            'name' => 'Infantil', 'is_kids' => 1, 'pin' => '1234', 'avatar' => $this->photo(),
        ])->assertRedirect(route('profiles.index'));

        $kid = $user->profiles()->where('name', 'Infantil')->firstOrFail();
        $this->assertTrue($kid->is_kids);
        $this->assertNotSame('1234', $kid->pin_hash);
        $this->assertTrue(Hash::check('1234', $kid->pin_hash));
        $this->assertNotNull($kid->avatar_path);
        Storage::disk('public')->assertExists($kid->avatar_path);

        $this->actingAs($user)->post('/perfis', ['name' => 'Pin inválido', 'pin' => 'abc'])
            ->assertSessionHasErrors('pin');

        $this->actingAs($user)->put('/perfis/'.$kid->id, [
            'name' => 'Criança', 'is_kids' => 0, 'remove_pin' => 1, 'remove_avatar' => 1,
        ])->assertRedirect(route('profiles.index'));
        $kid->refresh();
        $this->assertSame('Criança', $kid->name);
        $this->assertFalse($kid->is_kids);
        $this->assertNull($kid->pin_hash);
        $this->assertNull($kid->avatar_path);
        Storage::disk('public')->assertMissing($kid->avatar_path ?? 'profile-avatars/missing.png');

        $other = User::create(['name' => 'Bia', 'email' => 'bia-profile@example.com', 'password' => 'segredo123']);
        $this->actingAs($other)->get('/perfis/'.$kid->id.'/editar')->assertForbidden();
        $this->actingAs($other)->put('/perfis/'.$kid->id, ['name' => 'Invasão'])->assertForbidden();
        $this->actingAs($other)->post('/perfis/'.$kid->id.'/selecionar')->assertForbidden();
        $this->actingAs($other)->delete('/perfis/'.$kid->id)->assertForbidden();

        $this->actingAs($other)->delete('/perfis/'.$other->profiles()->firstOrFail()->id)
            ->assertSessionHasErrors('profile');
        $this->actingAs($user)->delete('/perfis/'.$kid->id)->assertRedirect();
        $this->assertDatabaseMissing('profiles', ['id' => $kid->id]);
    }

    public function test_profile_limit_and_main_profile_promotion(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-limit@example.com', 'password' => 'segredo123']);
        for ($i = 1; $i <= 4; $i++) {
            $this->actingAs($user)->post('/perfis', ['name' => 'Extra '.$i])->assertRedirect(route('profiles.index'));
        }
        $this->assertSame(ProfileService::MAX_PROFILES, $user->profiles()->count());

        $this->actingAs($user)->post('/perfis', ['name' => 'Sexto'])
            ->assertSessionHasErrors('profile');
        $this->assertSame(ProfileService::MAX_PROFILES, $user->profiles()->count());

        $main = $user->profiles()->where('is_main', true)->firstOrFail();
        $this->actingAs($user)->delete('/perfis/'.$main->id)->assertRedirect();
        $this->assertSame(4, $user->profiles()->count());
        $this->assertSame(1, $user->profiles()->where('is_main', true)->count());
    }

    public function test_profile_selection_pin_attempts_and_temporary_lock(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-pin@example.com', 'password' => 'segredo123']);
        $locked = $user->profiles()->create(['name' => 'Protegido', 'pin_hash' => Hash::make('1234')]);

        $this->actingAs($user)->post('/perfis/'.$locked->id.'/selecionar', ['pin' => '0000'])
            ->assertSessionHasErrors('pin');
        $this->assertSame(1, $locked->fresh()->pin_attempts);

        $this->actingAs($user)->post('/perfis/'.$locked->id.'/selecionar', ['pin' => '1234'])
            ->assertRedirect()->assertSessionHas('active_profile_id', $locked->id);
        $this->assertSame(0, $locked->fresh()->pin_attempts);

        for ($i = 0; $i < ProfileService::MAX_PROFILES; $i++) {
            $this->actingAs($user)->post('/perfis/'.$locked->id.'/selecionar', ['pin' => '9999'])
                ->assertSessionHasErrors('pin');
        }
        $locked->refresh();
        $this->assertNotNull($locked->pin_locked_until);
        $this->assertTrue($locked->isPinLocked());

        $this->actingAs($user)->post('/perfis/'.$locked->id.'/selecionar', ['pin' => '1234'])
            ->assertSessionHasErrors('pin');
        $this->assertTrue($locked->fresh()->isPinLocked());

        $this->travel(16)->minutes();
        $this->actingAs($user)->post('/perfis/'.$locked->id.'/selecionar', ['pin' => '1234'])
            ->assertRedirect()->assertSessionHas('active_profile_id', $locked->id);
        $this->assertSame(0, $locked->fresh()->pin_attempts);
        $this->assertNull($locked->fresh()->pin_locked_until);
    }

    public function test_kids_profile_filters_catalog_search_channel_pages_playback_and_api(): void
    {
        $allowedMovies = [];
        foreach ([['Livre', 'L'], ['Dez', '10'], ['Doze', '12'], ['G', 'G'], ['Dez Anos', '10 anos']] as [$name, $rating]) {
            $movie = Movie::create(['title' => 'Conteudo '.$name, 'slug' => 'conteudo-'.mb_strtolower($name), 'kind' => 'standard', 'age_rating' => $rating]);
            $this->source($movie);
            $allowedMovies[$name] = $movie;
        }
        $unrated = Movie::create(['title' => 'Conteudo Sem', 'slug' => 'conteudo-sem', 'kind' => 'standard']);
        $this->source($unrated);

        $allowedSeries = Series::create(['title' => 'Serie Livre', 'slug' => 'serie-livre', 'kind' => 'standard', 'age_rating' => 'L']);
        $season = Season::create(['series_id' => $allowedSeries->id, 'number' => 1]);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Piloto']);
        $this->source($episode);
        $blockedSeries = Series::create(['title' => 'Serie Adulta', 'slug' => 'serie-adulta', 'kind' => 'standard', 'age_rating' => '16']);
        $blockedSeason = Season::create(['series_id' => $blockedSeries->id, 'number' => 1]);
        $blockedEpisode = Episode::create(['season_id' => $blockedSeason->id, 'number' => 1, 'title' => 'Adulto']);
        $this->source($blockedEpisode);

        $kidsCategory = ChannelCategory::create(['name' => 'Infantil', 'slug' => 'infantil']);
        $kidsChannel = Channel::create(['channel_category_id' => $kidsCategory->id, 'name' => 'Canal Infantil', 'slug' => 'canal-infantil', 'active' => true]);
        $this->source($kidsChannel);
        $adultCategory = ChannelCategory::create(['name' => 'Esportes', 'slug' => 'esportes']);
        $adultChannel = Channel::create(['channel_category_id' => $adultCategory->id, 'name' => 'Canal Adulto', 'slug' => 'canal-adulto', 'active' => true]);
        $this->source($adultChannel);

        $user = User::create(['name' => 'Ana', 'email' => 'ana-kids@example.com', 'password' => 'segredo123']);
        $kids = $user->profiles()->create(['name' => 'Kids', 'is_kids' => true]);
        $this->actingAs($user)->post('/perfis/'.$kids->id.'/selecionar')->assertRedirect();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Conteudo Livre')->assertSee('Conteudo Dez')
            ->assertDontSee('Conteudo Doze')->assertDontSee('Conteudo Sem')->assertDontSee('Canal Adulto');
        $this->actingAs($user)->get('/filmes')->assertOk()
            ->assertSee('Conteudo Livre')->assertSee('Conteudo Dez')->assertSee('Conteudo G')->assertSee('Conteudo Dez Anos')
            ->assertDontSee('Conteudo Doze')->assertDontSee('Conteudo Sem');
        $this->actingAs($user)->get('/series')->assertOk()
            ->assertSee('Serie Livre')->assertDontSee('Serie Adulta');
        $this->actingAs($user)->get('/tv-ao-vivo')->assertOk()
            ->assertSee('Canal Infantil')->assertDontSee('Canal Adulto');
        $this->actingAs($user)->get('/tv-ao-vivo/canal-adulto')->assertNotFound();
        $this->actingAs($user)->get('/tv-ao-vivo/canal-infantil')->assertOk();
        $this->actingAs($user)->get('/pesquisa?q=Conteudo')->assertOk()
            ->assertSee('Conteudo Livre')->assertSee('Conteudo Dez')
            ->assertDontSee('Conteudo Doze')->assertDontSee('Conteudo Sem');

        $this->actingAs($user)->get('/assistir/filme/conteudo-doze')->assertNotFound();
        $this->actingAs($user)->get('/assistir/filme/conteudo-livre')->assertOk();
        $this->actingAs($user)->get('/assistir/episodio/'.$blockedEpisode->id)->assertNotFound();
        $this->actingAs($user)->get('/assistir/episodio/'.$episode->id)->assertOk();
        $this->actingAs($user)->get('/assistir/canal/canal-adulto')->assertNotFound();
        $this->actingAs($user)->get('/assistir/canal/canal-infantil')->assertOk();

        [, $token] = ApiToken::issue($user);
        $headers = ['Authorization' => 'Bearer '.$token, 'X-Profile-Id' => (string) $kids->id];
        $this->getJson('/api/v1/movies', $headers)->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonMissing(['title' => 'Conteudo Doze'])
            ->assertJsonMissing(['title' => 'Conteudo Sem']);
        $this->getJson('/api/v1/movies/conteudo-doze', $headers)->assertNotFound();
        $this->getJson('/api/v1/movies/conteudo-livre', $headers)->assertOk();
        $this->getJson('/api/v1/series', $headers)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Serie Livre');
        $this->getJson('/api/v1/channels', $headers)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Canal Infantil');
        $this->getJson('/api/v1/playback/movie/'.$allowedMovies['Doze']->id, $headers)->assertNotFound();
        $this->getJson('/api/v1/playback/channel/'.$adultChannel->id, $headers)->assertNotFound();
    }

    public function test_favorites_history_and_continue_watching_are_isolated_per_profile(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-isolation@example.com', 'password' => 'segredo123']);
        $main = $user->profiles()->firstOrFail();
        $second = $user->profiles()->create(['name' => 'Segundo']);
        $movie = Movie::create(['title' => 'Filme Isolado', 'slug' => 'filme-isolado', 'kind' => 'standard']);
        $this->source($movie);

        $this->actingAs($user)->post('/minha-lista', ['type' => 'movie', 'id' => $movie->id])->assertRedirect();
        $this->actingAs($user)->postJson('/historico', ['type' => 'movie', 'id' => $movie->id, 'position' => 40, 'duration' => 100])->assertOk();

        $mainFavorite = Favorite::where('profile_id', $main->id)->firstOrFail();
        $this->assertDatabaseHas('watch_histories', ['profile_id' => $main->id, 'watchable_id' => $movie->id]);

        $this->actingAs($user)->get('/minha-lista')->assertOk()->assertSee('Filme Isolado');
        $this->actingAs($user)->get('/historico')->assertOk()->assertSee('Filme Isolado');
        $this->actingAs($user)->get('/continuar-assistindo')->assertOk()->assertSee('Filme Isolado');

        $this->actingAs($user)->post('/perfis/'.$second->id.'/selecionar')->assertRedirect();
        $this->actingAs($user)->get('/minha-lista')->assertOk()->assertDontSee('Filme Isolado');
        $this->actingAs($user)->get('/historico')->assertOk()->assertDontSee('Filme Isolado');
        $this->actingAs($user)->get('/continuar-assistindo')->assertOk()->assertDontSee('Filme Isolado');
        $this->assertSame(0, $second->histories()->count());

        $this->actingAs($user)->post('/minha-lista', ['type' => 'movie', 'id' => $movie->id])->assertRedirect();
        $this->assertSame(2, Favorite::where('watchable_id', $movie->id)->count());
        $this->assertDatabaseHas('favorites', ['profile_id' => $second->id, 'watchable_id' => $movie->id]);
        $this->actingAs($user)->delete('/minha-lista/'.$mainFavorite->id)->assertForbidden();
        $this->assertDatabaseHas('favorites', ['id' => $mainFavorite->id]);
    }

    public function test_api_profile_crud_pin_protection_and_scoped_favorites_and_history(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-api-profile@example.com', 'password' => 'segredo123']);
        $main = $user->profiles()->firstOrFail();
        $protected = $user->profiles()->create(['name' => 'Protegido API', 'pin_hash' => Hash::make('4321')]);
        [, $token] = ApiToken::issue($user);
        $auth = ['Authorization' => 'Bearer '.$token];

        $this->getJson('/api/v1/profiles', $auth)->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.is_main', true)
            ->assertJsonMissingPath('data.0.pin_hash');

        $created = $this->postJson('/api/v1/profiles', array_merge($auth, ['name' => 'API Nova']), $auth)
            ->assertCreated()
            ->assertJsonPath('data.name', 'API Nova')
            ->assertJsonPath('data.has_pin', false)
            ->assertJsonMissingPath('data.pin_hash');
        $newId = $created->json('data.id');

        $other = User::create(['name' => 'Bia', 'email' => 'bia-api-profile@example.com', 'password' => 'segredo123']);
        [, $otherToken] = ApiToken::issue($other);
        $this->withToken($otherToken)->putJson('/api/v1/profiles/'.$newId, ['name' => 'Invasão'])->assertForbidden();
        $this->withToken($otherToken)->deleteJson('/api/v1/profiles/'.$newId)->assertForbidden();

        $this->putJson('/api/v1/profiles/'.$newId, ['name' => 'API Editada'], $auth)->assertOk()
            ->assertJsonPath('data.name', 'API Editada');
        $this->deleteJson('/api/v1/profiles/'.$newId, [], $auth)->assertNoContent();

        $movie = Movie::create(['title' => 'Filme API Perfil', 'slug' => 'filme-api-perfil', 'kind' => 'standard']);
        $this->source($movie);
        $this->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $movie->id], $auth)->assertCreated();
        $this->assertDatabaseHas('favorites', ['profile_id' => $main->id, 'watchable_id' => $movie->id]);

        $protectedHeaders = array_merge($auth, ['X-Profile-Id' => (string) $protected->id]);
        $this->getJson('/api/v1/favorites', $protectedHeaders)->assertStatus(423)
            ->assertJsonPath('error.code', 'profile_pin_required');
        $this->getJson('/api/v1/favorites', array_merge($protectedHeaders, ['X-Profile-Pin' => '0000']))->assertStatus(422)
            ->assertJsonPath('error.code', 'profile_pin_invalid');
        $this->getJson('/api/v1/favorites', array_merge($protectedHeaders, ['X-Profile-Pin' => '4321']))->assertOk()
            ->assertJsonPath('data', []);

        $pinHeaders = array_merge($protectedHeaders, ['X-Profile-Pin' => '4321']);
        $this->postJson('/api/v1/favorites', ['type' => 'movie', 'id' => $movie->id], $pinHeaders)->assertCreated();
        $this->assertDatabaseHas('favorites', ['profile_id' => $protected->id, 'watchable_id' => $movie->id]);
        $this->assertSame(2, Favorite::where('watchable_id', $movie->id)->count());

        $this->postJson('/api/v1/history', ['type' => 'movie', 'id' => $movie->id, 'position' => 10, 'duration' => 100], $pinHeaders)->assertOk();
        $this->assertDatabaseHas('watch_histories', ['profile_id' => $protected->id, 'watchable_id' => $movie->id]);
        $this->assertSame(0, $main->histories()->count());
        $this->getJson('/api/v1/continue-watching', $auth)->assertOk()->assertJsonPath('data', []);
        $this->assertCount(1, $this->getJson('/api/v1/continue-watching', $pinHeaders)->json('data'));

        $this->getJson('/api/v1/favorites', array_merge($auth, ['X-Profile-Id' => '999999']))->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/v1/favorites', array_merge($protectedHeaders, ['X-Profile-Pin' => '1111']))
                ->assertStatus($i === 4 ? 423 : 422);
        }
        $this->assertTrue($protected->fresh()->isPinLocked());
        $this->getJson('/api/v1/favorites', $pinHeaders)->assertStatus(423)
            ->assertJsonPath('error.code', 'profile_locked');
    }

    public function test_multi_profile_login_opens_selector_even_with_intended_url(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-login-profile@example.com', 'password' => 'segredo123']);
        $second = $user->profiles()->create(['name' => 'Segundo']);

        $this->get('/minha-lista')->assertRedirect(route('login'));
        $this->post('/entrar', ['email' => 'ana-login-profile@example.com', 'password' => 'segredo123'])
            ->assertRedirect(route('profiles.index'));
        $this->assertAuthenticatedAs($user);

        $this->post('/perfis/'.$second->id.'/selecionar')->assertRedirect('/minha-lista');
    }
}
