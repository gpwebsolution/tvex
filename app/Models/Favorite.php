<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    protected $guarded = ['id'];
    protected static function booted(): void
    {
        static::creating(function (Favorite $favorite) {
            if (! $favorite->profile_id && $favorite->user_id) {
                $favorite->profile_id = app(\App\Services\ProfileService::class)->primary(\App\Models\User::findOrFail($favorite->user_id))->id;
            }
            if (! $favorite->user_id && $favorite->profile_id) {
                $favorite->user_id = \App\Models\Profile::whereKey($favorite->profile_id)->value('user_id');
            }
        });
    }

    public function watchable() { return $this->morphTo(); }
    public function profile() { return $this->belongsTo(Profile::class); }
    public function user() { return $this->belongsTo(User::class); }
}
