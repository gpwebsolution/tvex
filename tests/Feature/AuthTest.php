<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_logout(): void
    {
        $this->post('/cadastro', ['name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'segredo123', 'password_confirmation' => 'segredo123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/sair');
        $this->assertGuest();
    }

    public function test_blocked_user_cannot_login(): void
    {
        $user = User::create(['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'segredo123']);
        $user->forceFill(['blocked_at' => now()])->save();
        $this->post('/entrar', ['email' => $user->email, 'password' => 'segredo123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_success_and_invalid_credentials(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'errada'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'segredo123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_flow(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        \Illuminate\Support\Facades\Notification::fake();
        $this->post('/senha', ['email' => 'ana@example.com'])->assertSessionHas('status');
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class);
        $token = \Illuminate\Support\Facades\Password::createToken($user);
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'sessao-antiga', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'teste', 'payload' => '', 'last_activity' => time(),
        ]);
        $this->post('/redefinir', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'novasegredo123',
            'password_confirmation' => 'novasegredo123',
        ])->assertRedirect('/entrar');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('novasegredo123', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-antiga']);
        $this->post('/redefinir', [
            'token' => 'invalido', 'email' => 'ana@example.com',
            'password' => 'outra12345', 'password_confirmation' => 'outra12345',
        ])->assertSessionHasErrors('email');
    }

    public function test_tvex_admin_command_promotes_user(): void
    {
        \App\Models\Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $this->artisan('tvex:admin', ['email' => 'ana@example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());
    }

}
