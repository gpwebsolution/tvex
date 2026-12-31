<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MovieController;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\MediaSource;
use App\Models\Movie;
use App\Models\Role;
use App\Models\Season;
use App\Models\Series;
use App\Models\Setting;
use App\Models\User;
use App\Policies\AdminPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'admin@example.com', ?Role $role = null): User
    {
        $role ??= Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => $email, 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();

        return $admin;
    }

    public function test_admin_policies_allow_only_active_admins(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrador']);
        $admin = $this->makeAdmin('admin@example.com', $role);
        $common = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        $blockedAdmin = $this->makeAdmin('blocked@example.com', $role);
        $blockedAdmin->forceFill(['blocked_at' => now()])->save();

        $models = [
            Movie::class, Series::class, Season::class, Episode::class, Channel::class,
            Banner::class, MediaSource::class, Category::class, Genre::class,
            ChannelCategory::class, Setting::class, User::class,
        ];

        foreach ($models as $model) {
            $this->assertInstanceOf(AdminPolicy::class, Gate::getPolicyFor($model), $model);
            foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
                $this->assertFalse(Gate::forUser($common)->allows($ability, $model), "{$model} {$ability}");
                $this->assertFalse(Gate::forUser($blockedAdmin)->allows($ability, $model), "{$model} {$ability} bloqueado");
                $this->assertTrue(Gate::forUser($admin)->allows($ability, $model), "{$model} {$ability} admin");
            }
        }
    }

    public function test_admin_routes_reject_regular_users(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/filmes')->assertForbidden();
        $this->actingAs($user)->post('/admin/filmes', ['title' => 'X'])->assertForbidden();
        $this->actingAs($user)->put('/admin/configuracoes', [])->assertForbidden();
    }

    public function test_admin_controller_checks_policy_even_without_middleware(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'segredo123']);
        Auth::login($user);

        $this->expectException(AuthorizationException::class);
        app(MovieController::class)->index(Request::create('/admin/filmes'));
    }
}
