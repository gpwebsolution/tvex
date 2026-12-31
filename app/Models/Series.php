<?php
namespace App\Models;

use App\Models\Concerns\CleansUpContent;
use Illuminate\Database\Eloquent\Model;

class Series extends Model
{
    use CleansUpContent;

    protected $guarded = ['id'];
    protected $casts = ["released_on" => "date", "credits" => "array"];
    public function genres() { return $this->morphToMany(Genre::class, "genreable"); }
    public function category() { return $this->belongsTo(Category::class); }
    public function seasons() { return $this->hasMany(Season::class)->orderBy("number"); }
    public function favorites() { return $this->morphMany(Favorite::class, 'watchable'); }
    public function histories() { return $this->morphMany(WatchHistory::class, 'watchable'); }
    public function firstPlayableEpisode(): ?Episode
    {
        $this->loadMissing('seasons.episodes.playableSources');
        foreach ($this->seasons as $season) {
            $episode = $season->episodes->first(fn (Episode $episode) => $episode->playableSources->isNotEmpty());
            if ($episode) {
                return $episode;
            }
        }
        return null;
    }
    public function canPlay(): bool
    {
        return $this->firstPlayableEpisode() !== null;
    }
    public function scopeKind($q, string $kind) { return $q->where('kind', $kind); }
    public function scopeSearch($q, string $term) { return $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('original_title', 'like', "%{$term}%")->orWhere('overview', 'like', "%{$term}%")->orWhere('credits', 'like', "%{$term}%")); }

    protected function dependentEpisodeIds(): array
    {
        return Episode::whereHas('season', fn ($q) => $q->where('series_id', $this->id))->pluck('id')->all();
    }
}
