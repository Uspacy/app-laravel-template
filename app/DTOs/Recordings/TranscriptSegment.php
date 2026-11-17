<?php

namespace App\DTOs\Recordings;

use Illuminate\Support\Arr;
use JsonSerializable;

readonly class TranscriptSegment implements JsonSerializable
{
    public function __construct(
        public string $text,
        public ?string $speaker = null,
        public ?float $start_seconds = null,
        public ?float $end_seconds = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            text: Arr::string($data, 'text'),
            speaker: Arr::get($data, 'speaker'),
            start_seconds: Arr::get($data, 'start_seconds'),
            end_seconds: Arr::get($data, 'end_seconds'),
        );
    }

    /**
     * @return array{text: string, speaker: ?string, start_seconds: ?float, end_seconds: ?float}
     */
    public function jsonSerialize(): array
    {
        return [
            'text' => $this->text,
            'speaker' => $this->speaker,
            'start_seconds' => $this->start_seconds,
            'end_seconds' => $this->end_seconds,
        ];
    }
}
