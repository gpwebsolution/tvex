<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\DeviceCode;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DeviceAuthController extends Controller
{
    public function show(Request $request)
    {
        $code = old('code', DeviceCode::normalizeCode((string) $request->query('code', '')));

        return view('auth.device', compact('code'));
    }

    public function confirm(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);
        $code = DeviceCode::normalizeCode($data['code']);
        $device = DeviceCode::query()->where('code', $code)->first();
        if (! $device || $device->status !== 'pending' || $device->isExpired()) {
            throw ValidationException::withMessages(['code' => 'Código inválido ou expirado.']);
        }

        $device->update([
            'user_id' => $request->user()->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return redirect()->route('tv.confirm', ['code' => $code])
            ->with('status', 'Código confirmado. A TV já pode continuar o acesso.');
    }
}
