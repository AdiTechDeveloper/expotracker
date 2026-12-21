<?php

namespace Tests\Feature;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_falls_back_to_config_defaults_and_persists_overrides(): void
    {
        config(['expotrack.voice.max_seconds' => 300]);
        $settings = app(SettingsService::class);
        $settings->flush();

        $this->assertSame(300, $settings->int('voice.max_seconds'));
        $this->assertSame(['mobile'], settings('duplicate.match_fields'));

        $settings->set(['voice.max_seconds' => 120, 'whatsapp.enabled' => false]);

        $this->assertSame(120, app(SettingsService::class)->int('voice.max_seconds'));
        $this->assertFalse(settings()->bool('whatsapp.enabled'));
        $this->assertDatabaseHas('settings', ['key' => 'voice.max_seconds']);
    }

    public function test_activity_logger_scrubs_secrets(): void
    {
        $log = activity()->log('test.action', null, ['access_token' => 'abc', 'nested' => ['password' => 'x', 'ok' => 1]]);

        $this->assertSame('[redacted]', $log->properties['access_token']);
        $this->assertSame('[redacted]', $log->properties['nested']['password']);
        $this->assertSame(1, $log->properties['nested']['ok']);
    }
}
