<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\DeviceCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeviceAuthController extends Controller
{
    public function show(Request $request)
    {
        $rawCode = (string) $request->query('code', '');
        $code = DeviceCode::normalizeUserCode($rawCode);
        $pendingDevice = null;
        $invalidCode = false;

        if ($code !== '' && ! $request->session()->has('status')) {
            $device = DeviceCode::query()->where('user_code', $code)->first();
            if ($device && $device->status === 'pending' && ! $device->isExpired()) {
                $pendingDevice = $device;
            } else {
                $invalidCode = true;
            }
        }

        return view('auth.device', compact('code', 'pendingDevice', 'invalidCode'));
    }

    public function confirm(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);
        $code = DeviceCode::normalizeUserCode($data['code']);
        $device = DeviceCode::query()->where('user_code', $code)->first();
        if ($device) {
            $device->expireIfNeeded();
        }
        if (! $device || $device->status !== 'pending' || $device->isExpired()) {
            throw ValidationException::withMessages(['code' => 'Código inválido ou expirado.']);
        }

        return redirect()->route('tv.confirm', ['code' => $device->formattedUserCode()]);
    }

    public function approve(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);
        $code = DeviceCode::normalizeUserCode($data['code']);

        $device = DB::transaction(function () use ($code, $request) {
            $device = DeviceCode::query()
                ->where('user_code', $code)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $device || $device->isExpired()) {
                if ($device) {
                    $device->forceFill(['status' => 'expired'])->save();
                }
                return null;
            }

            $device->update([
                'user_id' => $request->user()->id,
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            return $device;
        });

        if (! $device) {
            throw ValidationException::withMessages(['code' => 'Código inválido ou expirado.']);
        }

        return redirect()->route('tv.confirm', ['code' => $device->formattedUserCode()])
            ->with('status', 'Código confirmado. A TV já pode continuar o acesso.');
    }
}
