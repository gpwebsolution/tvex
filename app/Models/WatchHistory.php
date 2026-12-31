<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WatchHistory extends Model
{
    protected $guarded = ['id'];
    protected $casts = ["watched_at" => "datetime"];
    public function watchable() { return $this->morphTo(); }
}
