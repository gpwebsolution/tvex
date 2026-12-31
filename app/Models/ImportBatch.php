<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public const TYPES = [
        'movie_tmdb' => 'Filmes (TMDB)',
        'series_tvmaze' => 'Séries (TVmaze)',
        'channels' => 'Canais (M3U/CSV)',
    ];

    public const STATUSES = [
        'pending' => 'Pendente',
        'running' => 'Em andamento',
        'paused' => 'Pausado',
        'completed' => 'Concluído',
        'failed' => 'Falhou',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(ImportBatchItem::class)->orderBy('position');
    }

    public function pendingCount(): int
    {
        return $this->items()->where('status', 'pending')->count();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'completed' => 'text-bg-success',
            'failed' => 'text-bg-danger',
            'running' => 'text-bg-primary',
            'paused' => 'text-bg-warning',
            default => 'text-bg-secondary',
        };
    }

    public function isChannelBatch(): bool
    {
        return $this->type === 'channels';
    }

    public function isResumable(): bool
    {
        return in_array($this->status, ['pending', 'running', 'paused', 'failed'], true);
    }
}
