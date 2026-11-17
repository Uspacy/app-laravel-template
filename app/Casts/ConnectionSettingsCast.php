<?php

namespace App\Casts;

use App\DTOs\ConnectionSettings;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<ConnectionSettings, ConnectionSettings|array<string, mixed>>
 */
class ConnectionSettingsCast implements CastsAttributes
{
    /**
     * @param  class-string<ConnectionSettings>  $settingsClass
     */
    public function __construct(private string $settingsClass) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ConnectionSettings
    {
        return $this->settingsClass::fromArray(json_decode($value, true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $settings = $value instanceof ConnectionSettings ? $value : $this->settingsClass::fromArray($value ?? []);

        return json_encode($settings, JSON_THROW_ON_ERROR);
    }
}
