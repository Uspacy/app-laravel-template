<?php

namespace App\DTOs;

use App\Casts\ConnectionSettingsCast;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Support\Arrayable;

/**
 * Settings of an IntegrationConnection, stored as JSON. Subclasses declare public properties with defaults
 * and their validation rules; unknown keys are dropped.
 *
 * @implements Arrayable<string, mixed>
 *
 * @phpstan-consistent-constructor
 */
class ConnectionSettings implements \JsonSerializable, Arrayable, Castable
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): static
    {
        $settings = new static;

        foreach (array_intersect_key($data, get_class_vars(static::class)) as $property => $value) {
            $settings->{$property} = $value;
        }

        return $settings;
    }

    /**
     * @return array<string, mixed> Validation rules keyed by property name
     */
    public static function rules(): array
    {
        return [];
    }

    /**
     * @param  array<mixed>  $arguments
     */
    public static function castUsing(array $arguments): ConnectionSettingsCast
    {
        return new ConnectionSettingsCast(static::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public function jsonSerialize(): object
    {
        return (object) $this->toArray();
    }
}
