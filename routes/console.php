<?php
use App\Jobs\VerifyMediaSource;
use App\Models\{Role, User};
use App\Models\ApiLog;
use App\Models\{Channel, Episode, MediaSource, Movie};
use App\Services\MediaSourceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tvex:admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();
    if (! $user) { $this->error('Cadastre o usuário pelo site primeiro.'); return 1; }
    $user->forceFill(['role_id' => Role::where('name', 'admin')->firstOrFail()->id])->save();
    $this->info("{$email} agora é administrador.");
})->purpose('Promove um usuário a administrador');

Artisan::command('tvex:prune-api-logs {--days=30}', function () {
    $days = max(1, (int) $this->option('days'));
    $deleted = ApiLog::where('created_at', '<', now()->subDays($days))->delete();
    $this->info("{$deleted} log(s) de API com mais de {$days} dia(s) removido(s).");
})->purpose('Remove logs antigos de integrações externas');

Artisan::command('tvex:verify-sources', function () {
    $sources = MediaSource::query()
        ->testable()
        ->whereHasMorph('playable', [Movie::class, Episode::class, Channel::class])
        ->pluck('id');
    foreach ($sources as $sourceId) {
        VerifyMediaSource::dispatch($sourceId);
    }
    $this->info($sources->count().' fonte(s) enfileirada(s) para teste.');
})->purpose('Enfileira a verificação das fontes de filmes, episódios e canais');

Schedule::command('tvex:prune-api-logs')->daily()->withoutOverlapping()->name('tvex-prune-api-logs');
Schedule::command('tvex:verify-sources')->daily()->withoutOverlapping()->name('tvex-verify-sources');


Artisan::command('tvex:check-links {--all : inclui fontes inativas} {--id=* : verifica apenas os IDs informados} {--dry-run : verifica sem gravar resultados} {--json : imprime o resultado em JSON}', function () {
    $media = app(MediaSourceService::class);
    $ids = [];
    foreach ((array) $this->option('id') as $raw) {
        foreach (explode(',', (string) $raw) as $part) {
            if (ctype_digit(trim($part))) {
                $ids[] = (int) trim($part);
            }
        }
    }

    $query = MediaSource::query()->with('playable');
    if ($ids !== []) {
        $query->whereIn('id', array_values(array_unique($ids)));
    } elseif (! $this->option('all')) {
        $query->testable();
    }
    $sources = $query->orderBy('id')->get();
    $dryRun = (bool) $this->option('dry-run');

    $summary = ['total' => $sources->count(), 'ok' => 0, 'failed' => 0, 'warnings' => 0];
    $rows = [];
    foreach ($sources as $source) {
        $result = $media->checkUrl($source->url, $source->format);
        $passed = (bool) ($result['ok'] ?? false);
        if (! $dryRun) {
            $media->recordResult($source, $result);
            $source->refresh()->load('playable');
        }
        $warning = $passed ? ($result['warning'] ?? null) : null;
        if ($passed) {
            $summary['ok']++;
            if ($warning) {
                $summary['warnings']++;
            }
        } else {
            $summary['failed']++;
        }

        $playable = $source->playable;
        $itemType = match (true) {
            $playable instanceof Movie => 'filme',
            $playable instanceof Episode => 'episódio',
            $playable instanceof Channel => 'canal',
            default => 'desconhecido',
        };
        $title = match (true) {
            $playable instanceof Movie, $playable instanceof Episode => $playable->title,
            $playable instanceof Channel => $playable->name,
            default => '—',
        };

        $rows[] = [
            'id' => $source->id,
            'type' => $itemType,
            'title' => $title,
            'url' => $source->url,
            'format' => $source->format,
            'priority' => (int) $source->priority,
            'ok' => $passed,
            'status' => $result['status'] ?? null,
            'content_type' => $result['content_type'] ?? null,
            'error' => $passed ? null : ($result['error'] ?? 'Falha ao verificar a fonte.'),
            'warning' => $warning,
            'active' => (bool) $source->active,
            'verified_at' => $source->verified_at?->toIso8601String(),
            'consecutive_failures' => (int) $source->consecutive_failures,
            'auto_disabled' => (bool) $source->auto_disabled,
        ];
    }

    if ($this->option('json')) {
        $this->line(json_encode($summary + ['dry_run' => $dryRun, 'sources' => $rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    } else {
        if ($rows === []) {
            $this->info('Nenhuma fonte cadastrada para verificar.');
        } else {
            $this->table(
                ['ID', 'Tipo', 'Título', 'Formato', 'Prioridade', 'Resultado', 'HTTP', 'Detalhe'],
                array_map(fn (array $row) => [
                    $row['id'],
                    $row['type'],
                    $row['title'],
                    strtoupper($row['format']),
                    $row['priority'],
                    $row['ok'] ? 'OK' : 'FALHA',
                    $row['status'] ?? '—',
                    $row['error'] ?? $row['warning'] ?? ($row['content_type'] ?: '—'),
                ], $rows)
            );
            $this->info(sprintf(
                '%d fonte(s): %d OK, %d falha(s), %d aviso(s)%s.',
                $summary['total'],
                $summary['ok'],
                $summary['failed'],
                $summary['warnings'],
                $dryRun ? ' (dry-run: nada foi gravado)' : ''
            ));
        }
    }

    return $summary['failed'] > 0 ? 1 : 0;
})->purpose('Verifica as URLs das fontes cadastradas e mostra o resultado');
