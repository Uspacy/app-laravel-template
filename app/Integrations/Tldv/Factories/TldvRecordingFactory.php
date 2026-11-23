<?php

namespace App\Integrations\Tldv\Factories;

use App\DTOs\Recordings\TranscriptSegment;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class TldvRecordingFactory
{
    private const string APP_URL = 'https://tldv.io';

    /**
     * Notes without a topic (the meeting overview and the user's own notes) are missing from `markdownContent`.
     *
     * @param  array<mixed>  $notes  tl;dv `notes`
     */
    public function markdownFromNotes(array $notes): ?string
    {
        $untopicedNotes = collect(Arr::array($notes, 'structuredNotes'))
            ->filter(fn (array $note) => ! isset($note['topicId']))
            ->map(fn (array $note) => Arr::string($note, 'text'))
            ->filter()
            ->implode("\n\n");
        $topics = Arr::get($notes, 'markdownContent');

        $markdown = collect([
            $untopicedNotes === '' ? null : '# '.__('meeting_recordings.overview')."\n\n{$untopicedNotes}",
            is_string($topics) && $topics !== '' ? '# '.__('meeting_recordings.topics')."\n\n{$topics}" : null,
        ])->filter()->implode("\n\n");

        if ($markdown === '') {
            return null;
        }

        return Str::of($markdown)
            ->replaceMatches('/@\[([^\]]+)\]\([^)]*\)/', '@$1')
            ->replace('](/', ']('.self::APP_URL.'/')
            ->toString();
    }

    /**
     * @param  array<mixed>  $segments  tl;dv `transcript.data`
     * @return list<TranscriptSegment>
     */
    public function transcriptFromArray(array $segments): array
    {
        return array_values(array_map(fn (array $segment) => new TranscriptSegment(
            text: Arr::string($segment, 'text'),
            speaker: Arr::get($segment, 'speaker'),
            start_seconds: Arr::get($segment, 'startTime'),
            end_seconds: Arr::get($segment, 'endTime'),
        ), $segments));
    }
}
