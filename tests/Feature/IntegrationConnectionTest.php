<?php

namespace Tests\Feature;

use App\Integrations\Tldv\Models\TldvConnection;
use App\Models\IntegrationConnection;
use App\Models\Portal;
use App\Models\WebhookSubscription;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationConnectionTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret';

    private Portal $portal;

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => self::SECRET]]);
        $this->portal = Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);
    }

    public function test_it_creates_connection_with_webhook_subscription(): void
    {
        $response = $this->withToken($this->makeToken())
            ->postJson('/tldv-integration-app/v1/connections', ['name' => 'Sales'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sales')
            ->assertJsonPath('data.integration_code', 'tldv-integration-app')
            ->assertJsonPath('data.webhooks.0.events', ['MeetingReady', 'TranscriptReady']);

        $connection = TldvConnection::sole();
        $subscription = $connection->webhookSubscriptions()->sole();
        $this->assertSame($this->portal->id, $connection->portal_id);
        $response->assertJsonPath('data.webhooks.0.url', url("/tldv-integration-app/v1/webhooks/{$subscription->uuid}"));
    }

    public function test_it_lists_only_current_portal_connections(): void
    {
        $own = $this->createConnection($this->portal);
        $this->createConnection(Portal::factory()->create(['integration_code' => 'tldv-integration-app']));

        $this->withToken($this->makeToken())
            ->getJson('/tldv-integration-app/v1/connections')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_it_hides_other_portal_connection(): void
    {
        $foreign = $this->createConnection(Portal::factory()->create(['integration_code' => 'tldv-integration-app']));

        $this->withToken($this->makeToken())->getJson("/tldv-integration-app/v1/connections/{$foreign->id}")->assertNotFound();
        $this->withToken($this->makeToken())->deleteJson("/tldv-integration-app/v1/connections/{$foreign->id}")->assertNotFound();
    }

    public function test_it_updates_connection_name(): void
    {
        $connection = $this->createConnection($this->portal);

        $this->withToken($this->makeToken())
            ->patchJson("/tldv-integration-app/v1/connections/{$connection->id}", ['name' => 'Renamed', 'settings' => ['unknown' => 1]])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonPath('data.settings', []);
    }

    public function test_it_deletes_connection_with_subscriptions(): void
    {
        $connection = $this->createConnection($this->portal);

        $this->withToken($this->makeToken())
            ->deleteJson("/tldv-integration-app/v1/connections/{$connection->id}")
            ->assertNoContent();

        $this->assertSame(0, IntegrationConnection::count());
        $this->assertSame(0, WebhookSubscription::count());
    }

    public function test_it_rejects_missing_token(): void
    {
        $this->getJson('/tldv-integration-app/v1/connections')->assertUnauthorized();
    }

    private function createConnection(Portal $portal): TldvConnection
    {
        return $portal->integrationConnections()->save(new TldvConnection);
    }

    private function makeToken(): string
    {
        return JWT::encode(['iat' => time()], self::SECRET, 'HS256', head: [
            'domain' => 'acme.uspacy.com',
            'integration_code' => 'tldv-integration-app',
        ]);
    }
}
