<?php

namespace App\Models;

use App\DTOs\ConnectionSettings;
use App\Enums\ConnectionStatus;
use App\Enums\Integration;
use App\Integrations\Tldv\Models\TldvConnection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Single table inheritance: rows are hydrated into the subclass registered for their integration_code.
 *
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $portal_id
 * @property Integration $integration_code
 * @property string|null $name
 * @property ConnectionStatus $status
 * @property ConnectionSettings $settings
 * @property-read Collection<int, MeetingRecording> $meetingRecordings
 * @property-read int|null $meeting_recordings_count
 * @property-read Portal $portal
 * @property-read Collection<int, WebhookSubscription> $webhookSubscriptions
 * @property-read int|null $webhook_subscriptions_count
 *
 * @method static Builder<static>|IntegrationConnection newModelQuery()
 * @method static Builder<static>|IntegrationConnection newQuery()
 * @method static Builder<static>|IntegrationConnection query()
 * @method static Builder<static>|IntegrationConnection whereCreatedAt($value)
 * @method static Builder<static>|IntegrationConnection whereId($value)
 * @method static Builder<static>|IntegrationConnection whereIntegrationCode($value)
 * @method static Builder<static>|IntegrationConnection whereName($value)
 * @method static Builder<static>|IntegrationConnection wherePortalId($value)
 * @method static Builder<static>|IntegrationConnection whereSettings($value)
 * @method static Builder<static>|IntegrationConnection whereStatus($value)
 * @method static Builder<static>|IntegrationConnection whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class IntegrationConnection extends Model
{
    /** @var array<string, class-string<IntegrationConnection>> */
    private const MODELS = [
        Integration::TLDV->value => TldvConnection::class,
    ];

    protected $table = 'integration_connections';

    protected $attributes = [
        'status' => ConnectionStatus::NOT_CONNECTED->value,
    ];

    protected function casts(): array
    {
        return [
            'integration_code' => Integration::class,
            'status' => ConnectionStatus::class,
            'settings' => static::settingsClass(),
        ];
    }

    /**
     * @return class-string<IntegrationConnection>
     */
    public static function modelFor(Integration $integration): string
    {
        return self::MODELS[$integration->value];
    }

    /**
     * @return class-string<ConnectionSettings>
     */
    public static function settingsClass(): string
    {
        return ConnectionSettings::class;
    }

    /**
     * @return BelongsTo<Portal, $this>
     */
    public function portal(): BelongsTo
    {
        return $this->belongsTo(Portal::class);
    }

    /**
     * @return HasMany<MeetingRecording, $this>
     */
    public function meetingRecordings(): HasMany
    {
        return $this->hasMany(MeetingRecording::class, 'integration_connection_id');
    }

    /**
     * @return HasMany<WebhookSubscription, $this>
     */
    public function webhookSubscriptions(): HasMany
    {
        return $this->hasMany(WebhookSubscription::class, 'integration_connection_id');
    }

    /**
     * @param  array<string, mixed>|object  $attributes
     * @param  string|null  $connection
     */
    public function newFromBuilder($attributes = [], $connection = null): static
    {
        $attributes = (array) $attributes;
        $class = self::MODELS[$attributes['integration_code'] ?? ''] ?? static::class;
        $model = (new $class)->newInstance([], true);

        $model->setRawAttributes($attributes, true);
        $model->setConnection($connection ?? $this->getConnectionName());
        $model->fireModelEvent('retrieved', false);

        return $model;
    }

    protected static function booted(): void
    {
        $integrationCode = array_search(static::class, self::MODELS, true);

        if ($integrationCode === false) {
            return;
        }

        static::addGlobalScope('integration', fn (Builder $query) => $query->where('integration_code', $integrationCode));
        static::creating(fn (IntegrationConnection $connection) => $connection->integration_code = Integration::from($integrationCode));
    }
}
