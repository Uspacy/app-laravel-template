<?php

namespace App\Services;

use App\DTOs\Recordings\TranscriptSegment;
use App\Factories\UspacySDKFactory;
use App\Models\MeetingRecording;
use Illuminate\Support\Facades\Log;

/**
 * Copies a recording onto the Uspacy activity whose meeting has the same conference id (activities-backend `meet_id`).
 */
class MeetingRecordingActivitySync
{
    public function __construct(
        private UspacySDKFactory $sdkFactory
    ) {}

    public function sync(MeetingRecording $recording): void
    {
        $activities = $this->sdkFactory->fromPortal($recording->loadMissing('integrationConnection.portal')->integrationConnection->portal)->activities();

        // `old_filter` bypasses OpenSearch, which does not index `meet_id`
        $activityId = $activities->getActivities([
            'meet_id' => $recording->conference_id,
            'old_filter' => 'true',
            'list' => 1,
        ])->throw()->json('data.0.id');

        if (! is_int($activityId)) {
            Log::info('No activity for meeting recording', ['recording_id' => $recording->id, 'meet_id' => $recording->conference_id]);

            return;
        }

        $activities->patchActivity($activityId, [
            'recording_url' => $recording->external_url,
            'summary' => $recording->summary,
            'transcription' => $recording->transcript?->map($this->transcriptLine(...))->implode("\n"),
        ])->throw();

        $recording->update(['activity_id' => $activityId]);
    }

    private function transcriptLine(TranscriptSegment $segment): string
    {
        $time = $segment->start_seconds === null ? '' : '['.gmdate('H:i:s', (int) $segment->start_seconds).'] ';
        $speaker = $segment->speaker === null ? '' : "{$segment->speaker}: ";

        return $time.$speaker.$segment->text;
    }
}
