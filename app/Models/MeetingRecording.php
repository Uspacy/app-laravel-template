<?php

namespace App\Models;

use App\DTOs\Recordings\TranscriptSegment;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A conference recording made by a recorder integration such as tl;dv. external_id is the recording's id in that
 * recorder; conference_id is the conference's id on its platform (Meet, Zoom). summary is Markdown.
 *
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $integration_connection_id
 * @property string $external_id
 * @property string|null $external_url
 * @property string $conference_id
 * @property string|null $summary
 * @property Collection<int, TranscriptSegment>|null $transcript
 * @property int|null $activity_id
 * @property object $raw
 * @property-read IntegrationConnection $integrationConnection
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereActivityId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereConferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereExternalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereIntegrationConnectionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereSummary($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereRaw($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereTranscript($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MeetingRecording whereExternalUrl($value)
 *
 * @mixin \Eloquent
 */
class MeetingRecording extends Model
{
    protected $fillable = [
        'external_id',
        'external_url',
        'conference_id',
        'summary',
        'transcript',
        'activity_id',
        'raw',
    ];

    /**
     * @return BelongsTo<IntegrationConnection, $this>
     */
    public function integrationConnection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class);
    }

    protected function casts(): array
    {
        return [
            'transcript' => AsCollection::of([TranscriptSegment::class, 'fromArray']),
            'raw' => 'object',
        ];
    }
}
