<?php

namespace App\Http\Requests;

use App\Models\IntegrationConnection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class IntegrationConnectionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $settingsClass = IntegrationConnection::modelFor(\integration())::settingsClass();

        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'settings' => ['sometimes', 'array'],
            ...Arr::prependKeysWith($settingsClass::rules(), 'settings.'),
        ];
    }
}
