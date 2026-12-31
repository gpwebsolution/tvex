<?php
namespace Tests\Feature;

use App\Models\DeviceCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_me_and_logout(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana-api@example.com', 'password' => 'segredo123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ana-api@example.com', 'password' => 'errada'])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'invalid_credentials');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'ana-api@example.com', 'password' => 'segredo123', 'device_name' => 'TV Sala',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.token_name', 'TV Sala')
            ->assertJsonPath('data.user.email', 'ana-api@example.com')
            ->assertJsonMissingPath('data.user.password');

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('api_tokens', ['user_id' => $user->id, 'name' => 'TV Sala']);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->assertDatabaseCount('api_tokens', 0);
    }

    public function test_blocked_user_and_expired_token_cannot_access_api(): void
    {
        $user = User::create(['name' => 'Bloqueado', 'email' => 'bloqueado@example.com', 'password' => 'segredo123']);
        [, $plain] = \App\Models\ApiToken::issue($user);
        $this->withToken($plain)->getJson('/api/v1/auth/me')->assertOk();

        $user->forceFill(['blocked_at' => now()])->save();
        $this->postJson('/api/v1/auth/login', ['email' => 'bloqueado@example.com', 'password' => 'segredo123'])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'user_blocked');
        $this->withToken($plain)->getJson('/api/v1/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'user_blocked');

        $user2 = User::create(['name' => 'Expirado', 'email' => 'expirado@example.com', 'password' => 'segredo123']);
        [, $plain2] = \App\Models\ApiToken::issue($user2, 'TV', now()->subMinute());
        $this->withToken($plain2)->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_device_code_flow_confirm_on_site_and_consume_once(): void
    {
        $user = User::create(['name' => 'TV', 'email' => 'tv@example.com', 'password' => 'segredo123']);
        $start = $this->postJson('/api/v1/auth/device', ['device_name' => 'Android TV'])->assertCreated()
            ->assertJsonStructure(['data' => ['code', 'verification_url', 'expires_at', 'interval']]);
        $code = $start->json('data.code');
        $this->assertStringContainsString('code='.$code, $start->json('data.verification_url'));

        $this->getJson('/api/v1/auth/device/'.$code)->assertOk()->assertJsonPath('data.status', 'pending');

        $this->post('/tv/entrar', ['code' => $code])->assertRedirect('/entrar');
        $this->actingAs($user)->get('/tv/entrar?code='.$code)->assertOk()->assertSee('Entrar na TV');
        $this->actingAs($user)->post('/tv/entrar', ['code' => strtolower($code)])
            ->assertRedirect(route('tv.confirm', ['code' => $code]));
        $this->assertDatabaseHas('device_codes', ['code' => $code, 'user_id' => $user->id, 'status' => 'approved']);

        $approved = $this->getJson('/api/v1/auth/device/'.$code)->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.user.id', $user->id);
        $token = $approved->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('device_codes', ['code' => $code, 'status' => 'consumed']);

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->getJson('/api/v1/auth/device/'.$code)->assertStatus(410)
            ->assertJsonPath('error.code', 'device_code_consumed');
        $this->assertSame(1, \App\Models\ApiToken::count());
    }

    public function test_expired_and_unknown_device_codes_are_rejected(): void
    {
        $this->getJson('/api/v1/auth/device/ZZZZZZZZ')->assertStatus(404)
            ->assertJsonPath('error.code', 'invalid_device_code');
        $device = DeviceCode::generate();
        $device->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->getJson('/api/v1/auth/device/'.$device->code)->assertStatus(410)
            ->assertJsonPath('error.code', 'device_code_expired');
    }

    public function test_api_validation_errors_use_standard_error_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', [])->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_error')
            ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['email', 'password']]]);
        $this->getJson('/api/v1/nao-existe')->assertStatus(404)
            ->assertJsonPath('error.code', 'not_found');
    }
}
