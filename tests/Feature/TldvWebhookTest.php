<?php

namespace Tests\Feature;

use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TldvWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_webhook_for_subscription(): void
    {
        Log::spy();
        $connection = Portal::factory()->create(['integration_code' => 'tldv-integration-app'])
            ->integrationConnections()
            ->save(new TldvConnection);
        $payload = ['event' => 'MeetingReady', 'data' => ['id' => 'meeting-1']];

        $this->postJson("/tldv-integration-app/v1/webhooks/{$connection->webhookSubscriptions()->sole()->uuid}", $payload)->assertOk();

        Log::shouldHaveReceived('info')
            ->with('tl;dv webhook received', ['connection_id' => $connection->id, 'payload' => $payload])
            ->once();
    }

    public function test_it_rejects_unknown_subscription(): void
    {
        $this->postJson('/tldv-integration-app/v1/webhooks/00000000-0000-0000-0000-000000000000', [])->assertNotFound();
    }
}
