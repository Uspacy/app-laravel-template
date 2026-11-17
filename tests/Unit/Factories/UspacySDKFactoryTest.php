<?php

namespace Tests\Unit\Factories;

use App\Factories\UspacySDKFactory;
use App\Models\Portal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\TestCase;

class UspacySDKFactoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => 'tldv-secret'],
        ]);
    }

    protected function tearDown(): void
    {
        MockClient::destroyGlobal();

        parent::tearDown();
    }

    public function test_it_refreshes_and_stores_tokens_on_unauthorized_response(): void
    {
        $this->freezeSecond();
        $portal = Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app', 'token' => 'stale']);
        $sdk = (new UspacySDKFactory)->fromPortal($portal);
        $sdk->withMockClient(new MockClient([
            MockResponse::make([], 401),
            MockResponse::make(['jwt' => 'fresh', 'refreshToken' => 'fresh-refresh', 'expireInSeconds' => 3600]),
            MockResponse::make([]),
        ]));

        $sdk->http()->get('/some/endpoint');

        $portal->refresh();
        $this->assertSame('fresh', $portal->token);
        $this->assertSame('fresh-refresh', $portal->refresh_token);
        $this->assertTrue($portal->expiry_date->equalTo(now()->addHour()));
    }

    public function test_it_refreshes_expired_token_before_first_request(): void
    {
        $this->freezeSecond();
        $portal = Portal::factory()->create([
            'integration_code' => 'tldv-integration-app',
            'token' => 'stale',
            'expiry_date' => now()->subMinute(),
        ]);
        $mock = MockClient::global([
            MockResponse::make(['jwt' => 'fresh', 'refreshToken' => 'fresh-refresh', 'expireInSeconds' => 3600]),
            MockResponse::make([]),
        ]);

        (new UspacySDKFactory)->fromPortal($portal)->http()->get('/some/endpoint');

        $portal->refresh();
        $this->assertSame('fresh', $portal->token);
        $this->assertTrue($portal->expiry_date->equalTo(now()->addHour()));
        $this->assertSame('Bearer fresh', $mock->getLastPendingRequest()->headers()->get('Authorization'));
    }

    public function test_it_requires_integration_credentials(): void
    {
        config(['integrations.tldv.client_secret' => null]);
        $portal = Portal::factory()->make(['integration_code' => 'tldv-integration-app']);

        $this->expectException(\RuntimeException::class);

        (new UspacySDKFactory)->fromPortal($portal);
    }
}
