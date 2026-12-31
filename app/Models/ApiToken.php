<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['token_hash'];
    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public static function issue(User $user, ?string $name = null, ?Carbon $expiresAt = null): array
    {
        $plain = 'tvex_'.Str::random(64);
        $token = static::create([
            'user_id' => $user->id,
            'name' => $name ?: 'Dispositivo',
            'token_hash' => hash('sha256', $plain),
            'expires_at' => $expiresAt,
        ]);

        return [$token, $plain];
    }

    public static function findPlain(string $plain): ?self
    {
        return static::query()->where('token_hash', hash('sha256', $plain))->first();
    }
}
