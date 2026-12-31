<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Http\Requests\SelectProfileRequest;
use App\Models\Profile;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class ProfileSelectionController extends Controller
{
    public function index(Request $request, ProfileService $profiles)
    {
        return view('profiles.index', [
            'profiles' => $profiles->forUser($request->user())->get(),
            'maxProfiles' => ProfileService::MAX_PROFILES,
            'activeProfileId' => $request->session()->get('active_profile_id'),
        ]);
    }

    public function create()
    {
        return view('profiles.create');
    }

    public function store(ProfileRequest $request, ProfileService $profiles)
    {
        $profile = $profiles->create($request->user(), $request->validated());

        return redirect()->route('profiles.index')->with('status', 'Perfil "'.$profile->name.'" criado.');
    }

    public function edit(Request $request, Profile $profile)
    {
        $this->ensureOwner($request, $profile);

        return view('profiles.edit', compact('profile'));
    }

    public function update(ProfileRequest $request, Profile $profile, ProfileService $profiles)
    {
        $this->ensureOwner($request, $profile);
        $profile = $profiles->update($request->user(), $profile, $request->validated());

        return redirect()->route('profiles.index')->with('status', 'Perfil "'.$profile->name.'" atualizado.');
    }

    public function destroy(Request $request, Profile $profile, ProfileService $profiles)
    {
        $this->ensureOwner($request, $profile);
        $profiles->delete($request->user(), $profile);
        if ((int) $request->session()->get('active_profile_id') === (int) $profile->id) {
            $request->session()->forget('active_profile_id');
        }

        return back()->with('status', 'Perfil excluído.');
    }

    public function select(SelectProfileRequest $request, Profile $profile, ProfileService $profiles)
    {
        $this->ensureOwner($request, $profile);
        $profiles->select($request->user(), $profile, $request->validated('pin'), $request);

        return redirect()->intended(route('home'))->with('status', 'Perfil "'.$profile->name.'" ativado.');
    }

    private function ensureOwner(Request $request, Profile $profile): void
    {
        abort_unless((int) $profile->user_id === (int) $request->user()->id, 403);
    }
}
