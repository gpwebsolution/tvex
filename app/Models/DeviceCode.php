<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class DeviceCode extends Model
{
    public const MAX_POLL_ATTEMPTS = 120;

    protected $guarded = ['id'];
    protected $casts = [
        'expires_at' => 'datetime',
        'approved_at' => 'datetime',
        'consumed_at' => 'datetime',
        'poll_attempts' => 'integer',
    ];

    public string $plainDeviceCode = '';

    public function user() { return $this->belongsTo(User::class); }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public static function normalizeUserCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public function formattedUserCode(): string
    {
        $code = static::normalizeUserCode((string) $this->user_code);

        return strlen($code) === 8 ? substr($code, 0, 4).'-'.substr($code, 4) : $code;
    }

    public static function findByDeviceCode(string $deviceCode): ?self
    {
        $deviceCode = trim($deviceCode);
        if ($deviceCode === '') {
            return null;
        }

        return static::query()
            ->where('device_code_hash', hash('sha256', $deviceCode))
            ->first();
    }

    public static function generate(?string $deviceName = null): self
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $userCode = '';
            for ($i = 0; $i < 8; $i++) {
                $userCode .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::query()->where('user_code', $userCode)->exists());

        $deviceCode = bin2hex(random_bytes(32));

        $device = static::create([
            'user_code' => $userCode,
            'device_code_hash' => hash('sha256', $deviceCode),
            'device_name' => $deviceName ?: null,
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);
        $device->plainDeviceCode = $deviceCode;

        return $device;
    }

    public function expireIfNeeded(): void
    {
        if ($this->status === 'pending' && $this->isExpired()) {
            $this->forceFill(['status' => 'expired'])->save();
        }
    }
}
