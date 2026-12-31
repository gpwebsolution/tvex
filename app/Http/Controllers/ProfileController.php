<?php
namespace App\Http\Controllers;

use App\Http\Requests\DeleteProfileRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $attributes = ['name' => $data['name'], 'email' => $data['email']];
        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $attributes['password'] = $data['password'];
            $attributes['remember_token'] = Str::random(60);
        }
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $attributes['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->forceFill($attributes)->save();
        if ($passwordChanged) {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return back()->with('status', 'Perfil atualizado.');
    }

    public function destroy(DeleteProfileRequest $request, ProfileService $profiles)
    {
        $request->validated();
        $user = $request->user();
        $profiles->purgeAvatars($user);
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        $user->favorites()->delete();
        $user->histories()->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Conta excluída.');
    }
}
