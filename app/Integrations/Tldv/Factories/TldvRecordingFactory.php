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
    public function summaryFromNotes(array $notes): ?string
    {
        $untopicedNotes = collect(Arr::array($notes, 'structuredNotes'))
            ->filter(fn (array $note) => ! isset($note['topicId']))
            ->map(fn (array $note) => Arr::string($note, 'text'));

        $summary = $untopicedNotes
            ->push(Arr::get($notes, 'markdownContent'))
            ->filter()
            ->implode("\n\n");

        if ($summary === '') {
            return null;
        }

        return Str::of($summary)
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
