<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaSource extends Model
{
    protected $guarded = ['id'];
    protected $casts = [
        "verified_at" => "datetime",
        "last_tested_at" => "datetime",
        "valid_until" => "date",
        "active" => "boolean",
        "auto_disabled" => "boolean",
        "priority" => "integer",
        "consecutive_failures" => "integer",
        "subtitles" => "array",
    ];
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
    public function scopePrioritized($q)
    {
        return $q->orderByDesc('priority')->orderByDesc('verified_at')->orderBy('id');
    }
    public function scopeTestable($q)
    {
        return $q->where(fn ($q) => $q->where('active', true)->orWhere('auto_disabled', true));
    }
    public function hasCompleteAuthorization(): bool
    {
        return $this->active && $this->verified_at !== null
            && filled($this->license) && filled($this->rights_holder) && filled($this->license_type)
            && filled($this->rights_url) && filled($this->territories)
            && ($this->valid_until === null || $this->valid_until->toDateString() >= today()->toDateString());
    }
    public function statusLabel(): string
    {
        if (! $this->active) {
            return $this->auto_disabled ? 'Desativada após 3 falhas' : 'Inativa';
        }
        if ($this->last_test_error) {
            return 'Falha no teste ('.$this->consecutive_failures.'/3)';
        }
        if ($this->verified_at) {
            return 'Verificada';
        }
        return $this->last_tested_at ? 'Testada sem verificação' : 'Pendente';
    }
    public function statusClass(): string
    {
        if (! $this->active) {
            return 'text-secondary';
        }
        if ($this->last_test_error) {
            return 'text-warning';
        }
        return $this->verified_at ? 'text-success' : 'text-secondary';
    }
    public function httpMixedContentWarning(): ?string
    {
        return str_starts_with(strtolower((string) $this->url), 'http://')
            ? 'URL HTTP: em site HTTPS o navegador bloqueia o conteúdo misto.'
            : null;
    }
}
