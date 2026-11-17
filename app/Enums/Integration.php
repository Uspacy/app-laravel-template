<?php

namespace App\Enums;

/**
 * Value is the Uspacy integration_code and the URL prefix.
 */
enum Integration: string
{
    case TLDV = 'tldv-integration-app';

    /**
     * Name of config/integrations/{slug}.php, routes/{slug}_v1.php and the route name prefix.
     */
    public function slug(): string
    {
        return strtolower($this->name);
    }

    /**
     * @return array{string, string} [client id, client secret]
     */
    public function credentials(): array
    {
        $clientId = config("integrations.{$this->slug()}.client_id");
        $clientSecret = config("integrations.{$this->slug()}.client_secret");

        if (! is_string($clientId) || $clientId === '' || ! is_string($clientSecret) || $clientSecret === '') {
            throw new \RuntimeException("Client ID and secret must be configured for integration: {$this->value}");
        }

        return [$clientId, $clientSecret];
    }
}
