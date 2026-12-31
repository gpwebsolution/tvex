<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['pin_hash'];
    protected $casts = [
        'is_kids' => 'boolean',
        'is_main' => 'boolean',
        'pin_attempts' => 'integer',
        'pin_locked_until' => 'datetime',
    ];
    protected $attributes = [
        'is_kids' => false,
        'is_main' => false,
        'pin_attempts' => 0,
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function favorites() { return $this->hasMany(Favorite::class); }
    public function histories() { return $this->hasMany(WatchHistory::class); }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null;
    }

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }

    public function isPinLocked(): bool
    {
        return $this->pin_locked_until !== null && $this->pin_locked_until->isFuture();
    }
}
