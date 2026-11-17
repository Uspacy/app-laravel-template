<?php

namespace Tests\Unit\DTOs;

use App\Casts\ConnectionSettingsCast;
use App\DTOs\ConnectionSettings;
use App\Models\IntegrationConnection;
use PHPUnit\Framework\TestCase;

class ConnectionSettingsTest extends TestCase
{
    public function test_it_fills_known_properties_and_drops_unknown(): void
    {
        $settings = $this->settingsClass()::fromArray(['funnel_id' => 7, 'unknown' => 'x']);

        $this->assertSame(['funnel_id' => 7, 'source' => 'tldv'], $settings->toArray());
    }

    public function test_cast_round_trips_through_json(): void
    {
        $cast = new ConnectionSettingsCast($this->settingsClass());
        $model = new IntegrationConnection;

        $json = $cast->set($model, 'settings', ['funnel_id' => 7], []);
        $settings = $cast->get($model, 'settings', $json, []);

        $this->assertSame('{"funnel_id":7,"source":"tldv"}', $json);
        $this->assertSame(['funnel_id' => 7, 'source' => 'tldv'], $settings->toArray());
    }

    public function test_empty_settings_serialize_as_object(): void
    {
        $this->assertSame('{}', json_encode(new ConnectionSettings));
    }

    /**
     * @return class-string<ConnectionSettings>
     */
    private function settingsClass(): string
    {
        $settings = new class extends ConnectionSettings
        {
            public ?int $funnel_id = null;

            public string $source = 'tldv';
        };

        return $settings::class;
    }
}
