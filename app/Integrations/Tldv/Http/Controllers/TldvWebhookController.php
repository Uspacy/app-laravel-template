<?php

namespace App\Integrations\Tldv\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Integrations\Tldv\Enums\TldvWebhookEvent;
use App\Integrations\Tldv\Models\TldvConnection;
use App\Integrations\Tldv\Services\TldvRecordingService;
use App\Models\WebhookSubscription;
use App\Support\PortalContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TldvWebhookController extends Controller
{
    public function __construct(
        private TldvRecordingService $recordingService,
        private PortalContext $portalContext,
    ) {}

    /**
     * Unknown subscriptions get 200 too: any other status makes tl;dv retry a URL that will never work.
     */
    public function handle(Request $request, string $webhookKey): Response
    {
        $connection = WebhookSubscription::query()
            ->with('integrationConnection.portal')
            ->whereWebhookKey($webhookKey)
            ->first()
            ?->integrationConnection;

        if (! $connection instanceof TldvConnection) {
            Log::warning('tl;dv webhook for unknown subscription', ['webhook_key' => $webhookKey]);

            return \response()->noContent(200);
        }

        $this->portalContext->set($connection->portal);
        $payload = $request->json()->all();

        $event = TldvWebhookEvent::tryFrom($request->string('event')->toString());

        // tl;dv retries after a 10 s timeout, so reply first and process after the response is sent
        \defer(fn () => match ($event) {
            TldvWebhookEvent::MeetingReady => $this->recordingService->storeMeetingReady($connection, $payload),
            default => Log::info('tl;dv webhook ignored', ['connection_id' => $connection->id, 'event' => $payload['event'] ?? null]),
        });

        return \response()->noContent(200);
    }
}
