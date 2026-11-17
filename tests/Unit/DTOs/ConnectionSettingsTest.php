<?php

namespace Tests\Unit\DTOs;

use App\Casts\ConnectionSettingsCast;
use App\DTOs\ConnectionSettings;
use App\Models\IntegrationConnection;
use Tests\TestCase;

class ConnectionSettingsTest extends TestCase
{
    public function test_it_fills_known_properties_and_drops_unknown(): void
    {
        $settings = $this->settingsClass()::fromArray(['token' => 'secret', 'unknown' => 'x']);

        $this->assertSame(['token' => 'secret', 'source' => 'tldv'], $settings->toArray());
    }

    public function test_it_hides_hidden_properties_from_json(): void
    {
        $settings = $this->settingsClass()::fromArray(['token' => 'secret']);

        $this->assertSame('{"source":"tldv"}', json_encode($settings));
    }

    public function test_cast_stores_encrypted_settings(): void
    {
        $cast = new ConnectionSettingsCast($this->settingsClass());
        $model = new IntegrationConnection;

        $stored = $cast->set($model, 'settings', ['token' => 'secret'], []);

        $this->assertStringNotContainsString('secret', $stored);
        $this->assertSame(['token' => 'secret', 'source' => 'tldv'], $cast->get($model, 'settings', $stored, [])->toArray());
        $this->assertTrue($cast->compare($model, 'settings', $stored, $cast->set($model, 'settings', ['token' => 'secret'], [])));
    }

    public function test_cast_returns_defaults_for_null(): void
    {
        $settings = (new ConnectionSettingsCast($this->settingsClass()))->get(new IntegrationConnection, 'settings', null, []);

        $this->assertSame(['token' => null, 'source' => 'tldv'], $settings->toArray());
    }

    /**
     * @return class-string<ConnectionSettings>
     */
    private function settingsClass(): string
    {
        $settings = new class extends ConnectionSettings
        {
            public ?string $token = null;

            public string $source = 'tldv';

            public static function hidden(): array
            {
                return ['token'];
            }
        };

        return $settings::class;
    }
}
