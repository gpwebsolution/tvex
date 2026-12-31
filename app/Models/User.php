<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'blocked_at' => 'datetime'];

    public function role() { return $this->belongsTo(Role::class); }
    public function favorites() { return $this->hasMany(Favorite::class); }
    public function histories() { return $this->hasMany(WatchHistory::class); }
    public function apiTokens() { return $this->hasMany(ApiToken::class); }
    public function deviceCodes() { return $this->hasMany(DeviceCode::class); }
    public function isAdmin(): bool { return $this->role?->name === 'admin' && ! $this->blocked_at; }
    public function isBlocked(): bool { return $this->blocked_at !== null; }
    public function avatarUrl(): ?string { return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null; }
    public function favoriteMap(): array
    {
        $key = 'tvex.favorite-map.'.$this->id;
        $attributes = request()->attributes;
        $map = $attributes->get($key);
        if ($map === null) {
            $map = $this->favorites()->get(['watchable_type', 'watchable_id'])
                ->mapWithKeys(fn ($favorite) => [$favorite->watchable_type.':'.$favorite->watchable_id => true])
                ->all();
            $attributes->set($key, $map);
        }
        return $map;
    }
    public function watchableType(string $type): ?string
    {
        return match ($type) {
            'movie' => Movie::class,
            'series' => Series::class,
            'episode' => Episode::class,
            'channel' => Channel::class,
            default => null,
        };
    }
}
