<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $q = trim((string) $request->input('q', ''));
        $users = User::with('role')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->latest()->paginate(20)->withQueryString();
        return view('admin.users.index', ['users' => $users, 'roles' => Role::orderBy('name')->get()]);
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);
        return view('admin.users.edit', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $this->authorize('update', $user);
        $data = $request->validated();
        $newRoleId = array_key_exists('role_id', $data) ? $data['role_id'] : $user->role_id;
        $newBlocked = array_key_exists('blocked', $data) ? $request->boolean('blocked') : $user->blocked_at !== null;
        $this->guardOwnAdminAccess($request, $user, $newRoleId, $newBlocked);
        $this->guardLastActiveAdmin($user, $newRoleId, $newBlocked);

        $attributes = [
            'role_id' => $newRoleId,
            'blocked_at' => $newBlocked ? ($user->blocked_at ?? now()) : null,
        ];
        if (! empty($data['name'])) {
            $attributes['name'] = $data['name'];
        }
        if (! empty($data['email'])) {
            $attributes['email'] = $data['email'];
        }
        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
            $attributes['remember_token'] = Str::random(60);
        }
        $user->forceFill($attributes)->save();
        if ($newBlocked || (! empty($data['password']) && $user->id !== $request->user()->id)) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        return $request->filled('redirect_to_index')
            ? redirect()->route('admin.users.index')->with('status', 'Usuário atualizado.')
            : back()->with('status', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $user, ProfileService $profiles)
    {
        $this->authorize('delete', $user);
        abort_if($user->id === $request->user()->id, 403, 'Não é possível excluir a própria conta.');
        if ($user->isAdmin() && ! User::where('role_id', $user->role_id)->whereNull('blocked_at')->whereKeyNot($user->id)->exists()) {
            abort(403, 'Não é possível excluir o último administrador ativo.');
        }
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $profiles->purgeAvatars($user);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->delete();
        return back()->with('status', 'Usuário excluído.');
    }

    private function isAdminRole(?int $roleId): bool
    {
        return $roleId !== null && Role::whereKey($roleId)->where('name', 'admin')->exists();
    }

    private function guardOwnAdminAccess(Request $request, User $user, ?int $newRoleId, bool $newBlocked): void
    {
        if ($user->id !== $request->user()->id || ! $user->isAdmin()) {
            return;
        }
        if ($newBlocked || ! $this->isAdminRole($newRoleId)) {
            throw ValidationException::withMessages([
                'role_id' => 'Você não pode bloquear ou remover o próprio acesso de administrador.',
            ]);
        }
    }

    private function guardLastActiveAdmin(User $user, ?int $newRoleId, bool $newBlocked): void
    {
        if (! $user->isAdmin() || ($this->isAdminRole($newRoleId) && ! $newBlocked)) {
            return;
        }
        $hasOtherAdmin = User::where('role_id', $user->role_id)
            ->whereNull('blocked_at')
            ->whereKeyNot($user->id)
            ->exists();
        if (! $hasOtherAdmin) {
            throw ValidationException::withMessages([
                'role_id' => 'Não é possível remover ou bloquear o último administrador ativo.',
            ]);
        }
    }
}
