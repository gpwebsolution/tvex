<?php
namespace Tests\Feature;

use App\Models\{Favorite, Movie, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_are_per_user_and_removable(): void
    {
        $ana = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $bia = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme', 'kind' => 'standard']);
        $this->actingAs($ana)->post('/minha-lista', ['type' => 'movie', 'id' => $movie->id])->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $ana->id, 'watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $favorite = Favorite::firstOrFail();
        $this->actingAs($bia)->delete('/minha-lista/'.$favorite->id)->assertForbidden();
        $this->actingAs($ana)->get('/minha-lista')->assertOk()->assertSee('Filme');
        $this->actingAs($bia)->get('/minha-lista')->assertOk()->assertSee('Sua lista está vazia');
        $this->actingAs($ana)->delete('/minha-lista/'.$favorite->id)->assertRedirect();
        $this->assertDatabaseMissing('favorites', ['id' => $favorite->id]);
    }

    public function test_favorites_and_history_paginate(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        for ($i = 1; $i <= 21; $i++) {
            $movie = Movie::create(['title' => 'Filme '.$i, 'slug' => 'filme-'.$i, 'kind' => 'standard']);
            $user->favorites()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
            $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 10, 'duration' => 100, 'watched_at' => now()->subMinutes($i)]);
        }

        $this->actingAs($user)->get('/minha-lista')->assertOk()
            ->assertSee('Exibindo')->assertSee('page=2', false)
            ->assertViewHas('favorites', fn ($favorites) => $favorites->count() === 12);
        $this->actingAs($user)->get('/minha-lista?page=2')->assertOk()
            ->assertViewHas('favorites', fn ($favorites) => $favorites->currentPage() === 2 && $favorites->count() === 9);

        $this->actingAs($user)->get('/historico')->assertOk()
            ->assertSee('Exibindo')->assertSee('page=2', false)
            ->assertViewHas('histories', fn ($histories) => $histories->count() === 20);
        $this->actingAs($user)->get('/historico?page=2')->assertOk()
            ->assertViewHas('histories', fn ($histories) => $histories->currentPage() === 2 && $histories->count() === 1);
    }

    public function test_profile_avatar_update_and_account_deletion(): void
    {
        Storage::fake('public');
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme', 'kind' => 'standard']);
        $user->favorites()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 1, 'duration' => 2, 'watched_at' => now()]);
        $file = UploadedFile::fake()->createWithContent('avatar.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2n0sAAAAASUVORK5CYII='));
        $this->actingAs($user)->put('/perfil', [
            'name' => 'Ana Nova', 'email' => 'ana2@example.com', 'avatar' => $file,
        ])->assertRedirect();
        $user->refresh();
        $this->assertSame('Ana Nova', $user->name);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->actingAs($user)->put('/perfil', ['name' => 'X', 'email' => 'ana2@example.com', 'avatar' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('avatar');
        $this->actingAs($user)->get('/perfil')->assertOk()->assertSee('data-confirm="Excluir sua conta', false);
        $this->actingAs($user)->delete('/perfil', ['password' => 'errada'])->assertSessionHasErrors('password');
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert(['email' => 'ana2@example.com', 'token' => 'x', 'created_at' => now()]);
        $this->actingAs($user)->delete('/perfil', ['password' => 'segredo123'])->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'ana2@example.com']);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('watch_histories', ['user_id' => $user->id]);
    }

    public function test_profile_password_change_rotates_remember_token_and_prunes_other_sessions(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $user->forceFill(['remember_token' => 'token-antigo'])->save();
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'outra-sessao', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'teste', 'payload' => '', 'last_activity' => time(),
        ]);
        $this->actingAs($user)->put('/perfil', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'novasenha123', 'password_confirmation' => 'novasenha123',
        ])->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'outra-sessao']);
        $this->assertNotSame('token-antigo', $user->fresh()->remember_token);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('novasenha123', $user->fresh()->password));
    }

    public function test_blocked_user_loses_active_session(): void
    {
        $user = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $this->actingAs($user)->get('/')->assertOk();
        $user->forceFill(['blocked_at' => now()])->save();
        $this->actingAs($user)->get('/')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_history_clamps_position_formats_hours_and_is_private(): void
    {
        $ana = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $bia = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme', 'kind' => 'movie']);
        $this->actingAs($ana)->postJson('/historico', ['type' => 'movie', 'id' => $movie->id, 'position' => 5000, 'duration' => 4000])->assertOk();
        $this->assertDatabaseHas('watch_histories', ['user_id' => $ana->id, 'position' => 4000, 'duration' => 4000]);
        $this->actingAs($ana)->get('/historico')->assertOk()->assertSee('1:06:40');
        $historyId = \Illuminate\Support\Facades\DB::table('watch_histories')->value('id');
        $this->actingAs($bia)->delete('/historico/'.$historyId)->assertNotFound();
        $this->assertDatabaseHas('watch_histories', ['id' => $historyId]);
        $this->actingAs($ana)->delete('/historico/'.$historyId)->assertRedirect();
        $this->assertDatabaseMissing('watch_histories', ['id' => $historyId]);
    }


    public function test_history_can_be_cleared_for_current_user_only(): void
    {
        $ana = User::create(['name' => 'Ana', 'email' => 'ana-clear@example.com', 'password' => 'segredo123']);
        $bia = User::create(['name' => 'Bia', 'email' => 'bia-clear@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme-clear', 'kind' => 'standard']);
        $ana->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 10, 'duration' => 100, 'watched_at' => now()]);
        $bia->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 20, 'duration' => 100, 'watched_at' => now()]);

        $this->actingAs($ana)->get('/historico')->assertOk()->assertSee('Limpar histórico');
        $this->actingAs($ana)->delete('/historico')->assertRedirect();
        $this->assertDatabaseMissing('watch_histories', ['user_id' => $ana->id]);
        $this->assertDatabaseHas('watch_histories', ['user_id' => $bia->id]);
    }

    public function test_admin_update_without_blocked_field_preserves_block_state(): void
    {
        $role = Role::create(['name' => 'admin', 'label' => 'Admin']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $user = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $user->forceFill(['blocked_at' => now()])->save();
        $this->actingAs($admin)->put('/admin/usuarios/'.$user->id, ['name' => 'Bia Nova', 'email' => 'bia@example.com'])->assertRedirect();
        $this->assertNotNull($user->fresh()->blocked_at);
        $this->assertSame('Bia Nova', $user->fresh()->name);
    }

    public function test_admin_gate_denies_regular_user(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_admin_pages_and_crud(): void
    {
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Dashboard');
        foreach (['/admin/usuarios', '/admin/filmes', '/admin/series', '/admin/canais', '/admin/taxonomias/categories', '/admin/banners', '/admin/fontes', '/admin/configuracoes'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->post('/admin/filmes', [
            'title' => 'Novo Filme', 'kind' => 'standard', 'overview' => 'Oi', 'genres' => 'Ação, Drama', 'director' => 'Diretor X', 'cast' => 'Ator A, Ator B',
        ])->assertRedirect('/admin/filmes');
        $this->assertDatabaseHas('movies', ['title' => 'Novo Filme', 'slug' => 'novo-filme']);
        \Illuminate\Support\Facades\Queue::fake();
        $this->actingAs($admin)->post('/admin/filmes/importar', ['tmdb_id' => 123])->assertRedirect();
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\ImportMovieFromTmdb::class);
        $this->actingAs($admin)->post('/admin/series/importar', ['tvmaze_id' => 456])->assertRedirect();
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\ImportShowFromTvMaze::class);
        $movie = Movie::firstOrFail();
        $this->assertSame('Diretor X', $movie->credits['director']);
        $this->assertSame(['Ator A', 'Ator B'], $movie->credits['cast']);
        $this->actingAs($admin)->put('/admin/filmes/'.$movie->id, [
            'title' => 'Editado', 'kind' => 'cartoon', 'slug' => 'editado',
        ])->assertRedirect('/admin/filmes');
        $this->assertDatabaseHas('movies', ['title' => 'Editado', 'kind' => 'cartoon']);
        $this->actingAs($admin)->post('/admin/series', ['title' => 'Série', 'kind' => 'standard'])->assertRedirect('/admin/series');
        $series = \App\Models\Series::firstOrFail();
        $this->actingAs($admin)->get('/admin/series/'.$series->id)->assertOk();
        $this->actingAs($admin)->post('/admin/series/'.$series->id.'/temporadas', ['number' => 1, 'title' => 'T1'])->assertRedirect();
        $this->actingAs($admin)->post('/admin/series/'.$series->id.'/temporadas', ['number' => 1, 'title' => 'Duplicada'])->assertSessionHasErrors('number');
        $season = \App\Models\Season::firstOrFail();
        $this->actingAs($admin)->post('/admin/temporadas/'.$season->id.'/episodios', ['number' => 1, 'title' => 'Piloto'])->assertRedirect();
        $this->actingAs($admin)->post('/admin/temporadas/'.$season->id.'/episodios', ['number' => 1, 'title' => 'Duplicado'])->assertSessionHasErrors('number');
        $this->assertDatabaseHas('episodes', ['title' => 'Piloto']);
        $this->actingAs($admin)->delete('/admin/temporadas/'.$season->id)->assertRedirect();
        $this->assertDatabaseMissing('seasons', ['id' => $season->id]);
        $this->assertDatabaseMissing('episodes', ['title' => 'Piloto']);
        $this->actingAs($admin)->post('/admin/taxonomias/categories', ['name' => 'Aventura'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'aventura']);
        $this->actingAs($admin)->post('/admin/banners', ['title' => 'Banner X', 'active' => 1, 'bannerable_type' => 'movie', 'bannerable_id' => $movie->id])->assertRedirect('/admin/banners');
        $this->assertDatabaseHas('banners', ['title' => 'Banner X', 'bannerable_type' => 'movie', 'bannerable_id' => $movie->id]);
        $this->get('/')->assertOk()->assertSee('Banner X')->assertSee('Mais informações');
        $this->actingAs($admin)->put('/admin/configuracoes', ['new_key' => 'site_aviso', 'new_value' => 'Olá'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Olá');
        $this->assertDatabaseHas('settings', ['key' => 'site_aviso', 'value' => 'Olá']);
        $this->actingAs($admin)->post('/admin/canais', [
            'channel_category_id' => \App\Models\ChannelCategory::firstOrCreate(['slug' => 'tv'], ['name' => 'TV'])->id,
            'name' => 'Canal', 'country' => 'BR', 'language' => 'pt-BR', 'status' => 'unknown', 'active' => 1,
        ])->assertRedirect('/admin/canais');
        $this->assertDatabaseHas('channels', ['slug' => 'canal']);
        $category = \App\Models\ChannelCategory::where('slug', 'tv')->firstOrFail();
        $this->actingAs($admin)->delete('/admin/taxonomias/channel_categories/'.$category->id)->assertSessionHasErrors('name');
        $this->assertDatabaseHas('channel_categories', ['id' => $category->id]);
        $this->actingAs($admin)->get('/admin/usuarios/'.$admin->id.'/editar')->assertOk()->assertSee('Editar usuário')->assertSee('name="blocked" value="0"', false);
        $this->actingAs($admin)->get('/admin/usuarios')->assertOk()->assertSee('name="blocked" value="0"', false);
        $this->actingAs($admin)->put('/admin/usuarios/'.$admin->id, ['name' => 'Admin Novo', 'email' => 'admin@example.com', 'role_id' => $role->id, 'blocked' => 0, 'redirect_to_index' => 1])->assertRedirect('/admin/usuarios');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'name' => 'Admin Novo']);
        $this->actingAs($admin)->delete('/admin/usuarios/'.$admin->id)->assertForbidden();
    }

    public function test_admin_cannot_lock_self_out_and_removes_sessions_on_block_and_delete(): void
    {
        Storage::fake('public');
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin4@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $user = User::create(['name' => 'Bia', 'email' => 'bia4@example.com', 'password' => 'segredo123']);
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme-admin', 'kind' => 'standard']);

        $this->actingAs($admin)->put('/admin/usuarios/'.$admin->id, [
            'name' => 'Admin', 'email' => 'admin4@example.com', 'role_id' => $role->id, 'blocked' => 1,
        ])->assertSessionHasErrors('role_id');
        $this->assertNull($admin->fresh()->blocked_at);
        $this->actingAs($admin)->put('/admin/usuarios/'.$admin->id, [
            'name' => 'Admin', 'email' => 'admin4@example.com', 'role_id' => '', 'blocked' => 0,
        ])->assertSessionHasErrors('role_id');
        $this->assertSame($role->id, $admin->fresh()->role_id);

        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'sessao-bia', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'teste', 'payload' => '', 'last_activity' => time(),
        ]);
        $this->actingAs($admin)->put('/admin/usuarios/'.$user->id, [
            'name' => 'Bia', 'email' => 'bia4@example.com', 'role_id' => '', 'blocked' => 1,
        ])->assertRedirect();
        $this->assertNotNull($user->fresh()->blocked_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-bia']);

        $this->actingAs($admin)->put('/admin/usuarios/'.$user->id, [
            'name' => 'Bia', 'email' => 'bia4@example.com', 'role_id' => '', 'blocked' => 0,
        ])->assertRedirect();
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'sessao-bia-senha', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'teste', 'payload' => '', 'last_activity' => time(),
        ]);
        $user->forceFill(['remember_token' => 'token-antigo'])->save();
        $this->actingAs($admin)->put('/admin/usuarios/'.$user->id, [
            'name' => 'Bia', 'email' => 'bia4@example.com', 'role_id' => '', 'blocked' => 0,
            'password' => 'novasenha123', 'password_confirmation' => 'novasenha123',
        ])->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-bia-senha']);
        $this->assertNotSame('token-antigo', $user->fresh()->remember_token);
        $path = 'avatars/bia.png';
        Storage::disk('public')->put($path, 'x');
        $user->forceFill(['avatar_path' => $path])->save();
        $user->favorites()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id]);
        $user->histories()->create(['watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position' => 1, 'duration' => 3, 'watched_at' => now()]);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'sessao-bia-2', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'teste', 'payload' => '', 'last_activity' => time(),
        ]);

        $this->actingAs($admin)->delete('/admin/usuarios/'.$user->id)->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('watch_histories', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-bia-2']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'bia4@example.com']);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_media_sources_require_license_and_pass_ssrf_test(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 200, ['Content-Type' => 'video/mp4'])]);
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin2@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $movie = Movie::create(['title' => 'Filme', 'slug' => 'filme', 'kind' => 'standard']);

        $this->actingAs($admin)->post('/admin/fontes', [
            'playable_type' => 'movie', 'playable_id' => $movie->id,
            'url' => 'https://93.184.216.34/video.m3u8', 'format' => 'hls', 'active' => 1,
        ])->assertSessionHasErrors('license');

        $this->actingAs($admin)->post('/admin/fontes', [
            'playable_type' => 'movie', 'playable_id' => $movie->id,
            'url' => 'http://127.0.0.1/privado.m3u8', 'format' => 'hls', 'license' => 'CC BY', 'active' => 1,
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://93.184.216.34/licenca', 'territories' => 'Brasil',
        ])->assertSessionHasErrors('url');

        $this->actingAs($admin)->post('/admin/fontes', [
            'playable_type' => 'movie', 'playable_id' => $movie->id,
            'url' => 'https://93.184.216.34/video.m3u8', 'format' => 'hls', 'license' => 'CC BY', 'active' => 1,
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://93.184.216.34/licenca',
            'territories' => 'Brasil', 'valid_until' => now()->addYear()->toDateString(),
            'subtitles' => "pt|Português|https://93.184.216.34/pt.vtt",
        ])->assertRedirect();
        $source = \App\Models\MediaSource::firstOrFail();
        $this->assertNull($source->verified_at);
        $this->assertSame('pt', $source->subtitles[0]['lang']);
        $this->get('/filmes/filme')->assertOk()->assertSee('Sem fonte autorizada');

        $this->actingAs($admin)->get('/admin/fontes/'.$source->id.'/editar')->assertOk()->assertSee('Editar fonte');
        $this->actingAs($admin)->put('/admin/fontes/'.$source->id, [
            'url' => $source->url, 'format' => 'mp4', 'license' => 'CC BY-SA', 'active' => 1,
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://93.184.216.34/licenca',
            'territories' => 'Brasil',
            'subtitles' => json_encode([
                ['lang' => 'en', 'label' => 'English', 'url' => 'https://93.184.216.34/en.vtt'],
                ['lang' => 'pt', 'label' => 'Insegura', 'url' => 'javascript:alert(1)'],
            ]),
        ])->assertRedirect();
        $source->refresh();
        $this->assertDatabaseHas('media_sources', ['id' => $source->id, 'format' => 'mp4', 'license' => 'CC BY-SA']);
        $this->assertCount(1, $source->subtitles);
        $this->assertSame('en', $source->subtitles[0]['lang']);
        $this->actingAs($admin)->post('/admin/fontes/'.$source->id.'/testar')->assertRedirect();
        $this->assertNotNull($source->fresh()->verified_at);
        $this->assertSame($admin->id, $source->fresh()->verified_by);
        $this->assertSame('93.184.216.34', $source->fresh()->url ? parse_url($source->fresh()->url, PHP_URL_HOST) : null);
        $this->get('/filmes/filme')->assertOk()->assertSee('Assistir');
    }


    public function test_admin_channel_stream_test_updates_status(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response("#EXTM3U\n#EXT-X-TARGETDURATION:10\n#EXTINF:10,\nseg.ts\n", 200, ['Content-Type' => 'application/vnd.apple.mpegurl', 'Access-Control-Allow-Origin' => '*'])]);
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin3@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $category = \App\Models\ChannelCategory::create(['name' => 'TV', 'slug' => 'tv']);
        $channel = \App\Models\Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal', 'slug' => 'canal', 'active' => true]);
        $channel->sources()->create(['url' => 'https://93.184.216.34/live.m3u8', 'format' => 'hls', 'license' => 'Autorizado', 'rights_holder' => 'Emissora', 'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://93.184.216.34/autorizacao', 'territories' => 'Brasil', 'active' => true]);
        $this->actingAs($admin)->post('/admin/canais/'.$channel->id.'/testar')->assertRedirect();
        $this->assertSame('online', $channel->fresh()->status);
    }

}
