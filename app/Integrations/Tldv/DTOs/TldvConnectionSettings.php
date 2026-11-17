<?php

namespace App\Integrations\Tldv\DTOs;

use App\DTOs\ConnectionSettings;

class TldvConnectionSettings extends ConnectionSettings
{
    /** Personal tl;dv API key */
    public ?string $api_key = null;

    public static function rules(): array
    {
        return [
            'api_key' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function hidden(): array
    {
        return ['api_key'];
    }
}
