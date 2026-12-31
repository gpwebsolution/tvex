<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Setting::class);
        $settings = Setting::orderBy('key')->get();
        return view('admin.settings.index', compact('settings'));
    }

    public function update(SettingRequest $request)
    {
        $this->authorize('update', Setting::class);
        $data = $request->validated();
        foreach ($data['settings'] ?? [] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        if (! empty($data['new_key'])) {
            Setting::updateOrCreate(['key' => $data['new_key']], ['value' => $data['new_value'] ?? null]);
        }
        return back()->with('status', 'Configurações salvas.');
    }
}
