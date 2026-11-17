<?php

namespace App\Integrations\Tldv\Enums;

enum TldvWebhookEvent: string
{
    case MeetingReady = 'MeetingReady';
    case TranscriptReady = 'TranscriptReady';
}
