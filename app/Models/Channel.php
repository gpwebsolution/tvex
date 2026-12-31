<?php
namespace App\Models;

use App\Models\Concerns\CleansUpContent;
use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    use CleansUpContent;

    protected $guarded = ['id'];
    public function category() { return $this->belongsTo(ChannelCategory::class, "channel_category_id"); }
    public function sources() { return $this->morphMany(MediaSource::class, "playable"); }
    public function playableSources() { return $this->sources()->authorized()->prioritized(); }
    public function favorites() { return $this->morphMany(Favorite::class, 'watchable'); }
    public function histories() { return $this->morphMany(WatchHistory::class, 'watchable'); }
    public function scopeActive($q) { return $q->where('active', true); }
    public function scopeSearch($q, string $term) { return $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")); }
}
