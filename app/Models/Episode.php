<?php
namespace App\Models;

use App\Models\Concerns\CleansUpContent;
use Illuminate\Database\Eloquent\Model;

class Episode extends Model
{
    use CleansUpContent;

    protected $guarded = ['id'];
    public function season() { return $this->belongsTo(Season::class); }
    public function sources() { return $this->morphMany(MediaSource::class, "playable"); }
    public function playableSources() { return $this->sources()->authorized()->prioritized(); }
    public function histories() { return $this->morphMany(WatchHistory::class, 'watchable'); }
    public function scopeSearch($q, string $term) { return $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('overview', 'like', "%{$term}%")); }
}
