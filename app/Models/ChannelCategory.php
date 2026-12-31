<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelCategory extends Model
{
    protected $guarded = ['id'];
    public function channels() { return $this->hasMany(Channel::class); }
}
