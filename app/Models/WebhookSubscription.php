<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Webhook endpoint of a connection; the webhook_key in its URL authenticates the sender.
 *
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $integration_connection_id
 * @property string $webhook_key
 * @property array<array-key, mixed> $events
 * @property-read IntegrationConnection $integrationConnection
 *
 * @method static Builder<static>|WebhookSubscription newModelQuery()
 * @method static Builder<static>|WebhookSubscription newQuery()
 * @method static Builder<static>|WebhookSubscription query()
 * @method static Builder<static>|WebhookSubscription whereCreatedAt($value)
 * @method static Builder<static>|WebhookSubscription whereEvents($value)
 * @method static Builder<static>|WebhookSubscription whereId($value)
 * @method static Builder<static>|WebhookSubscription whereIntegrationConnectionId($value)
 * @method static Builder<static>|WebhookSubscription whereUpdatedAt($value)
 * @method static Builder<static>|WebhookSubscription whereWebhookKey($value)
 *
 * @mixin \Eloquent
 */
class WebhookSubscription extends Model
{
    protected $fillable = [
        'events',
    ];

    public function getRouteKeyName(): string
    {
        return 'webhook_key';
    }

    protected function casts(): array
    {
        return [
            'events' => 'array',
        ];
    }

    /**
     * @return BelongsTo<IntegrationConnection, $this>
     */
    public function integrationConnection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class);
    }

    protected static function booted(): void
    {
        static::creating(fn (WebhookSubscription $subscription) => $subscription->webhook_key = (string) Str::uuid());
    }
}
