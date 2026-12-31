<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiProvider extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['active' => 'boolean'];
    public function logs() { return $this->hasMany(ApiLog::class); }
}
