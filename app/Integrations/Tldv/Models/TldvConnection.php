<?php

namespace App\Integrations\Tldv\Models;

use App\Enums\ConnectionStatus;
use App\Enums\Integration;
use App\Integrations\Tldv\DTOs\TldvConnectionSettings;
use App\Integrations\Tldv\Observers\TldvConnectionObserver;
use App\Models\IntegrationConnection;
use App\Models\MeetingRecording;
use App\Models\Portal;
use App\Models\WebhookSubscription;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $portal_id
 * @property Integration $integration_code
 * @property string|null $name
 * @property ConnectionStatus $status
 * @property TldvConnectionSettings $settings
 * @property-read Collection<int, MeetingRecording> $meetingRecordings
 * @property-read int|null $meeting_recordings_count
 * @property-read Portal $portal
 * @property-read Collection<int, WebhookSubscription> $webhookSubscriptions
 * @property-read int|null $webhook_subscriptions_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereIntegrationCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection wherePortalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereSettings($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TldvConnection whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[ObservedBy(TldvConnectionObserver::class)]
class TldvConnection extends IntegrationConnection
{
    public static function settingsClass(): string
    {
        return TldvConnectionSettings::class;
    }
}
