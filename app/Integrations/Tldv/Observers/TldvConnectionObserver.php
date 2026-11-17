<?php

namespace App\Integrations\Tldv\Observers;

use App\Enums\ConnectionStatus;
use App\Integrations\Tldv\DTOs\TldvConnectionSettings;
use App\Integrations\Tldv\Enums\TldvWebhookEvent;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Integrations\Tldv\Services\TldvClient;

class TldvConnectionObserver
{
    public function saving(TldvConnection $connection): void
    {
        $apiKey = $this->apiKey($connection->settings);

        if ($apiKey === $this->apiKey($connection->getOriginal('settings'))) {
            return;
        }

        $connection->status = match (true) {
            $apiKey === null || $apiKey === '' => ConnectionStatus::NOT_CONNECTED,
            (new TldvClient($apiKey))->isApiKeyValid() => ConnectionStatus::CONNECTED,
            default => ConnectionStatus::CONNECTION_ERROR,
        };
    }

    /**
     * tl;dv has no webhook API: the user pastes the subscription URL into tl;dv settings.
     */
    public function created(TldvConnection $connection): void
    {
        $connection->webhookSubscriptions()->create([
            'events' => array_column(TldvWebhookEvent::cases(), 'value'),
        ]);
    }

    private function apiKey(mixed $settings): ?string
    {
        return $settings instanceof TldvConnectionSettings ? $settings->api_key : null;
    }
}
