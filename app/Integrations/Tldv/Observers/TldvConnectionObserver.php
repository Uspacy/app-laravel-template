<?php

namespace App\Integrations\Tldv\Observers;

use App\Integrations\Tldv\Enums\TldvWebhookEvent;
use App\Integrations\Tldv\Models\TldvConnection;

class TldvConnectionObserver
{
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
