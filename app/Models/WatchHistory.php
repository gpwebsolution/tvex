<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WatchHistory extends Model
{
    protected $guarded = ['id'];
    protected static function booted(): void
    {
        static::creating(function (WatchHistory $history) {
            if (! $history->profile_id && $history->user_id) {
                $history->profile_id = app(\App\Services\ProfileService::class)->primary(\App\Models\User::findOrFail($history->user_id))->id;
            }
            if (! $history->user_id && $history->profile_id) {
                $history->user_id = \App\Models\Profile::whereKey($history->profile_id)->value('user_id');
            }
        });
    }

    protected $casts = ["watched_at" => "datetime"];
    public function watchable() { return $this->morphTo(); }
    public function profile() { return $this->belongsTo(Profile::class); }
    public function user() { return $this->belongsTo(User::class); }
}
