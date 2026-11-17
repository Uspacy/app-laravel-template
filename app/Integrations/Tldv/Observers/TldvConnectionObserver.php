<?php

namespace App\Integrations\Tldv\Observers;

use App\Enums\ConnectionStatus;
use App\Integrations\Tldv\DTOs\TldvConnectionSettings;
use App\Integrations\Tldv\Enums\TldvWebhookEvent;
use App\Integrations\Tldv\Factories\TldvClientFactory;
use App\Integrations\Tldv\Models\TldvConnection;

class TldvConnectionObserver
{
    public function __construct(
        private TldvClientFactory $clientFactory
    ) {}

    public function saving(TldvConnection $connection): void
    {
        $apiKey = $connection->settings->api_key;
        $original = $connection->getOriginal('settings');

        if ($original instanceof TldvConnectionSettings && $original->api_key === $apiKey) {
            return;
        }

        $connection->status = match (true) {
            $apiKey === null || $apiKey === '' => ConnectionStatus::NOT_CONNECTED,
            $this->clientFactory->fromApiKey($apiKey)->isApiKeyValid() => ConnectionStatus::CONNECTED,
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
}
