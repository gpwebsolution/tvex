<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatchItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Pendente',
        'success' => 'Sucesso',
        'failed' => 'Falha',
        'skipped' => 'Ignorado',
        'needs_review' => 'Aguardando revisão',
    ];

    public function batch()
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'success' => 'text-bg-success',
            'failed' => 'text-bg-danger',
            'needs_review' => 'text-bg-warning',
            'skipped' => 'text-bg-secondary',
            default => 'text-bg-light',
        };
    }
}
