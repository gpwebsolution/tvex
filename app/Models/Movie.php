<?php
namespace App\Models;

use App\Models\Concerns\CleansUpContent;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    use CleansUpContent;

    protected $guarded = ['id'];
    protected $casts = ["released_on" => "date", "credits" => "array"];
    public function genres() { return $this->morphToMany(Genre::class, "genreable"); }
    public function category() { return $this->belongsTo(Category::class); }
    public function sources() { return $this->morphMany(MediaSource::class, "playable"); }
    public function playableSources() { return $this->sources()->authorized()->prioritized(); }
    public function favorites() { return $this->morphMany(Favorite::class, 'watchable'); }
    public function histories() { return $this->morphMany(WatchHistory::class, 'watchable'); }
    public function scopeKind($q, string $kind) { return $q->where('kind', $kind); }
    public function scopeSearch($q, string $term) { return $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('original_title', 'like', "%{$term}%")->orWhere('overview', 'like', "%{$term}%")->orWhere('credits', 'like', "%{$term}%")); }
}
