<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ApiResponse;

class AppVersionController extends Controller
{
    private const KEYS = [
        'app_version_code',
        'app_version_name',
        'app_download_url',
        'app_update_notes',
    ];

    public function show()
    {
        $values = Setting::whereIn('key', self::KEYS)->pluck('value', 'key');
        $versionCode = max(0, (int) ($values['app_version_code'] ?? 0));
        $versionName = trim((string) ($values['app_version_name'] ?? ''));
        $notes = trim((string) ($values['app_update_notes'] ?? ''));
        $downloadUrl = trim((string) ($values['app_download_url'] ?? ''));
        if (! $this->isHttpUrl($downloadUrl)) {
            $downloadUrl = '';
        }

        return ApiResponse::data([
            'version_code' => $versionCode,
            'version_name' => $versionName !== '' ? $versionName : null,
            'download_url' => $downloadUrl !== '' ? $downloadUrl : null,
            'notes' => $notes !== '' ? $notes : null,
        ]);
    }

    private function isHttpUrl(string $value): bool
    {
        if ($value === '' || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
