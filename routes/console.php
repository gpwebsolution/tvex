<?php
use App\Jobs\VerifyMediaSource;
use App\Models\{Role, User};
use App\Models\ApiLog;
use App\Models\{Channel, Episode, MediaSource, Movie};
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
