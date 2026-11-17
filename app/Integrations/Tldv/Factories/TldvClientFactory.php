<?php

namespace App\Integrations\Tldv\Factories;

use App\Integrations\Tldv\Models\TldvConnection;
use App\Integrations\Tldv\Services\TldvClient;

class TldvClientFactory
{
    public function fromConnection(TldvConnection $connection): TldvClient
    {
        $apiKey = $connection->settings->api_key;

        if ($apiKey === null || $apiKey === '') {
            throw new \LogicException("tl;dv connection {$connection->id} has no API key");
        }

        return $this->fromApiKey($apiKey);
    }

    public function fromApiKey(#[\SensitiveParameter] string $apiKey): TldvClient
    {
        return new TldvClient($apiKey);
    }
}
