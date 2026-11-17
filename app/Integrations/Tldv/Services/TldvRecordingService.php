<?php

namespace App\Integrations\Tldv\Services;

use App\Integrations\Tldv\Factories\TldvRecordingFactory;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\MeetingRecording;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class TldvRecordingService
{
    public function __construct(
        private TldvRecordingFactory $recordingFactory
    ) {}

    /**
     * @param  array<string, mixed>  $payload  MeetingReady webhook body
     */
    public function storeMeetingReady(TldvConnection $connection, array $payload): ?MeetingRecording
    {
        $meeting = Arr::array($payload, 'data');
        $notes = Arr::get($meeting, 'notes');
        $transcript = Arr::get($meeting, 'transcript.data');
        $conferenceId = Arr::get($meeting, 'extraProperties.conferenceId');

        // Uploaded files and phone calls have no conference to attach the recording to
        if (! is_string($conferenceId) || $conferenceId === '') {
            Log::info('tl;dv recording without conference id skipped', [
                'connection_id' => $connection->id,
                'external_id' => Arr::get($meeting, 'id'),
            ]);

            return null;
        }

        return $connection->meetingRecordings()->updateOrCreate(
            ['external_id' => Arr::string($meeting, 'id')],
            [
                'external_url' => Arr::get($meeting, 'url'),
                'conference_id' => $conferenceId,
                'summary' => is_array($notes) ? $this->recordingFactory->summaryFromNotes($notes) : null,
                'transcript' => is_array($transcript) ? $this->recordingFactory->transcriptFromArray($transcript) : null,
                'raw' => $payload,
            ],
        );
    }
}
