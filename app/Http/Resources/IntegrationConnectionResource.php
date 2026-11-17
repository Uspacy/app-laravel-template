<?php

namespace App\Http\Resources;

use App\Models\IntegrationConnection;
use App\Models\WebhookSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property IntegrationConnection $resource
 */
class IntegrationConnectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $connection = $this->resource;

        return [
            'id' => $connection->id,
            'integration_code' => $connection->integration_code,
            'name' => $connection->name,
            'status' => $connection->status,
            'settings' => $connection->settings,
            'webhooks' => $this->whenLoaded('webhookSubscriptions', fn () => $connection->webhookSubscriptions->map(
                fn (WebhookSubscription $subscription) => [
                    'events' => $subscription->events,
                    // Each integration with webhooks names its handler route "webhooks"
                    'url' => \route("{$connection->integration_code->slug()}.webhooks", $subscription),
                ],
            )),
            'created_at' => $connection->created_at,
            'updated_at' => $connection->updated_at,
        ];
    }
}
