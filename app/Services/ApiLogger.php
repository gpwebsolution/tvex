<?php
namespace App\Services;

use App\Models\ApiLog;
use App\Models\ApiProvider;
use Throwable;

class ApiLogger
{
    public function record(string $provider, string $endpoint, ?int $status, int $durationMs, ?string $error = null): void
    {
        try {
            $model = ApiProvider::firstOrCreate(
                ['name' => $provider],
                ['base_url' => (string) config("services.{$provider}.base_url", ''), 'active' => true]
            );
            ApiLog::create([
                'api_provider_id' => $model->id,
                'endpoint' => mb_substr($endpoint, 0, 2048),
                'status' => $status,
                'duration_ms' => max(0, min(65535, $durationMs)),
                'error' => $error ? mb_substr($error, 0, 2000) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Log de integração nunca deve derrubar a página.
        }
    }
}
