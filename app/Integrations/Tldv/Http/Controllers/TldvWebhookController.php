<?php

namespace App\Integrations\Tldv\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Tldv\Enums\TldvWebhookEvent;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Integrations\Tldv\Services\TldvRecordingService;
use App\Models\WebhookSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TldvWebhookController extends Controller
{
    public function __construct(
        private TldvRecordingService $recordingService
    ) {}

    public function handle(Request $request, WebhookSubscription $webhookSubscription): Response
    {
        $connection = $webhookSubscription->integrationConnection;

        if (! $connection instanceof TldvConnection) {
            \abort(404);
        }

        // Raw body: request input has empty strings converted to null
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            Log::warning('tl;dv webhook with invalid JSON', ['connection_id' => $connection->id]);

            return \response()->noContent(200);
        }

        match (TldvWebhookEvent::tryFrom($request->string('event')->toString())) {
            TldvWebhookEvent::MeetingReady => $this->recordingService->storeMeetingReady($connection, $payload),
            default => Log::info('tl;dv webhook ignored', ['connection_id' => $connection->id, 'event' => $request->input('event')]),
        };

        return \response()->noContent(200);
    }
}
