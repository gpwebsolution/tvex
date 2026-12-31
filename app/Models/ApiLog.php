<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $guarded = ['id'];
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime'];
    public function provider() { return $this->belongsTo(ApiProvider::class, 'api_provider_id'); }
}
