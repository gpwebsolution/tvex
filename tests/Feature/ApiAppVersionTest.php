<?php
namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAppVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_version_defaults_when_not_configured(): void
    {
        $this->getJson('/api/v1/app/version')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'version_code' => 0,
                    'version_name' => null,
                    'download_url' => null,
                    'notes' => null,
                ],
            ]);
    }

    public function test_app_version_returns_configured_settings_without_authentication(): void
    {
        Setting::create(['key' => 'app_version_code', 'value' => '3']);
        Setting::create(['key' => 'app_version_name', 'value' => '1.2.0']);
        Setting::create(['key' => 'app_download_url', 'value' => 'https://downloads.example.com/tvex-1.2.0.apk']);
        Setting::create(['key' => 'app_update_notes', 'value' => 'Melhorias no player e correções.']);

        $this->getJson('/api/v1/app/version')
            ->assertOk()
            ->assertJsonPath('data.version_code', 3)
            ->assertJsonPath('data.version_name', '1.2.0')
            ->assertJsonPath('data.download_url', 'https://downloads.example.com/tvex-1.2.0.apk')
            ->assertJsonPath('data.notes', 'Melhorias no player e correções.');
    }

    public function test_app_version_discards_invalid_or_blank_values(): void
    {
        Setting::create(['key' => 'app_version_code', 'value' => '-5']);
        Setting::create(['key' => 'app_version_name', 'value' => '   ']);
        Setting::create(['key' => 'app_download_url', 'value' => 'javascript:alert(1)']);
        Setting::create(['key' => 'app_update_notes', 'value' => '  ']);

        $this->getJson('/api/v1/app/version')
            ->assertOk()
            ->assertJsonPath('data.version_code', 0)
            ->assertJsonPath('data.version_name', null)
            ->assertJsonPath('data.download_url', null)
            ->assertJsonPath('data.notes', null);
    }
}
