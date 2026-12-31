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
            ->assertJsonStructure(['data' => ['device_code', 'user_code', 'device_name', 'verification_url', 'expires_at', 'interval']])
            ->assertJsonMissingPath('data.code');
        $deviceCode = $start->json('data.device_code');
        $userCode = $start->json('data.user_code');
        $storedUserCode = str_replace('-', '', $userCode);
        $this->assertStringContainsString('code='.$userCode, $start->json('data.verification_url'));
        $this->assertGreaterThanOrEqual(64, strlen($deviceCode));

        $this->assertDatabaseMissing('device_codes', ['device_code_hash' => $deviceCode]);
        $this->assertDatabaseHas('device_codes', [
            'user_code' => $storedUserCode,
            'device_code_hash' => hash('sha256', $deviceCode),
            'device_name' => 'Android TV',
            'status' => 'pending',
        ]);

        $this->getJson('/api/v1/auth/device/'.$deviceCode)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/v1/auth/device/'.$userCode)->assertStatus(404)
            ->assertJsonPath('error.code', 'invalid_device_code');
        $this->getJson('/api/v1/auth/device/'.$storedUserCode)->assertStatus(404)
            ->assertJsonPath('error.code', 'invalid_device_code');

        $this->post('/tv/entrar', ['code' => $userCode])->assertRedirect('/entrar');
        $this->actingAs($user)->get('/tv/entrar?code='.$userCode)->assertOk()
            ->assertSee('Entrar na TV')->assertSee('Android TV')->assertSee('Autorizar acesso');
        $this->actingAs($user)->post('/tv/entrar', ['code' => strtolower($userCode)])
            ->assertRedirect(route('tv.confirm', ['code' => $userCode]));
        $this->assertDatabaseHas('device_codes', [
            'user_code' => $storedUserCode, 'user_id' => null, 'status' => 'pending',
        ]);

        $this->actingAs($user)->post('/tv/entrar/autorizar', ['code' => $userCode])
            ->assertRedirect(route('tv.confirm', ['code' => $userCode]));
        $this->assertDatabaseHas('device_codes', [
            'user_code' => $storedUserCode, 'user_id' => $user->id, 'status' => 'approved',
        ]);

        $approved = $this->getJson('/api/v1/auth/device/'.$deviceCode)->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.user.id', $user->id);
        $token = $approved->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('device_codes', ['user_code' => $storedUserCode, 'status' => 'consumed']);

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->getJson('/api/v1/auth/device/'.$deviceCode)->assertStatus(410)
            ->assertJsonPath('error.code', 'device_code_consumed');
        $this->assertSame(1, \App\Models\ApiToken::count());
    }

    public function test_expired_and_unknown_device_codes_are_rejected(): void
    {
        $this->getJson('/api/v1/auth/device/ZZZZZZZZ')->assertStatus(404)
            ->assertJsonPath('error.code', 'invalid_device_code');
        $device = DeviceCode::generate();
        $device->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->getJson('/api/v1/auth/device/'.$device->plainDeviceCode)->assertStatus(410)
            ->assertJsonPath('error.code', 'device_code_expired');
    }

    public function test_device_polling_and_site_confirmation_are_rate_limited(): void
    {
        $device = DeviceCode::generate('TV Limite');
        $device->forceFill(['poll_attempts' => DeviceCode::MAX_POLL_ATTEMPTS])->save();
        $this->getJson('/api/v1/auth/device/'.$device->plainDeviceCode)->assertStatus(429)
            ->assertJsonPath('error.code', 'too_many_requests');

        $user = User::create(['name' => 'Limite', 'email' => 'limite@example.com', 'password' => 'segredo123']);
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post('/tv/entrar', ['code' => 'INVALIDO'])->assertStatus(302);
        }
        $this->actingAs($user)->post('/tv/entrar', ['code' => 'INVALIDO'])->assertStatus(429);
    }

    public function test_expired_device_cannot_be_authorized_on_site(): void
    {
        $user = User::create(['name' => 'Site', 'email' => 'site-tv@example.com', 'password' => 'segredo123']);
        $device = DeviceCode::generate('TV Antiga');
        $device->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->actingAs($user)->post('/tv/entrar/autorizar', ['code' => $device->formattedUserCode()])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('device_codes', [
            'id' => $device->id, 'user_id' => $user->id, 'status' => 'approved',
        ]);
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
