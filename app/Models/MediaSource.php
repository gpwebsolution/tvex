<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaSource extends Model
{
    protected $guarded = ['id'];
    protected $casts = ["verified_at" => "datetime", "valid_until" => "date", "active" => "boolean", "subtitles" => "array"];
    public function playable() { return $this->morphTo(); }
    public function verifiedBy() { return $this->belongsTo(User::class, 'verified_by'); }
    public function scopeAuthorized($q)
    {
        return $q->where('active', true)->whereNotNull('verified_at')
            ->whereNotNull('license')->where('license', '<>', '')
            ->whereNotNull('rights_holder')->where('rights_holder', '<>', '')
            ->whereNotNull('license_type')->where('license_type', '<>', '')
            ->whereNotNull('rights_url')->where('rights_url', '<>', '')
            ->whereNotNull('territories')->where('territories', '<>', '')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));
    }
    public function hasCompleteAuthorization(): bool
    {
        return $this->active && $this->verified_at !== null
            && filled($this->license) && filled($this->rights_holder) && filled($this->license_type)
            && filled($this->rights_url) && filled($this->territories)
            && ($this->valid_until === null || $this->valid_until->toDateString() >= today()->toDateString());
    }
}
