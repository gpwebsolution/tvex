<?php
namespace App\Models;

use App\Models\Concerns\CleansUpContent;
use Illuminate\Database\Eloquent\Model;

class Season extends Model
{
    use CleansUpContent;

    protected $guarded = ['id'];
    public function series() { return $this->belongsTo(Series::class); }
    public function episodes() { return $this->hasMany(Episode::class)->orderBy("number"); }
    protected function dependentEpisodeIds(): array { return $this->episodes()->pluck('id')->all(); }
}
