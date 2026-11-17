<?php

namespace App\Casts;

use App\DTOs\ConnectionSettings;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Stores settings as encrypted JSON: they may hold third-party credentials.
 *
 * @implements CastsAttributes<ConnectionSettings, ConnectionSettings|array<string, mixed>>
 */
class ConnectionSettingsCast implements CastsAttributes, ComparesCastableAttributes
{
    /**
     * @param  class-string<ConnectionSettings>  $settingsClass
     */
    public function __construct(private string $settingsClass) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ConnectionSettings
    {
        return $this->settingsClass::fromArray($this->decode($value));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $settings = $value instanceof ConnectionSettings ? $value : $this->settingsClass::fromArray($value ?? []);

        return Crypt::encryptString(json_encode($settings->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * Ciphertext differs on every encryption, so compare decrypted values to keep the attribute clean.
     */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return $this->decode($firstValue) === $this->decode($secondValue);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(?string $value): array
    {
        return $value === null ? [] : json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR);
    }
}
