<?php

namespace Tests\Feature;

use App\Models\Portal;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalInstallTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => self::SECRET]]);
    }

    public function test_it_installs_portal(): void
    {
        $expiryDate = now()->addHour()->startOfSecond();

        $this->withToken($this->makeToken('acme.uspacy.com'))
            ->postJson('/tldv-integration-app/v1/portals/install', [
                'token' => 'access',
                'refresh_token' => 'refresh',
                'expiry_date' => $expiryDate->getTimestamp(),
            ])
            ->assertOk();

        $portal = Portal::where('domain', 'acme.uspacy.com')->where('integration_code', 'tldv-integration-app')->sole();
        $this->assertSame('access', $portal->token);
        $this->assertSame('refresh', $portal->refresh_token);
        $this->assertTrue($portal->expiry_date->equalTo($expiryDate));
    }

    public function test_it_rejects_install_with_foreign_client_id(): void
    {
        $this->withToken($this->makeToken('acme.uspacy.com', clientId: 'other-client'))
            ->postJson('/tldv-integration-app/v1/portals/install', [
                'token' => 'access',
                'refresh_token' => 'refresh',
                'expiry_date' => now()->addHour()->getTimestamp(),
            ])
            ->assertUnauthorized();
    }

    public function test_it_rejects_install_without_integration_code(): void
    {
        $this->withToken($this->makeToken('acme.uspacy.com', null))
            ->postJson('/tldv-integration-app/v1/portals/install', [
                'token' => 'access',
                'refresh_token' => 'refresh',
                'expiry_date' => now()->addHour()->getTimestamp(),
            ])
            ->assertUnauthorized();
    }

    public function test_it_uninstalls_only_token_portal(): void
    {
        Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);
        Portal::factory()->create(['domain' => 'other.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($this->makeToken('acme.uspacy.com'))
            ->deleteJson('/tldv-integration-app/v1/portals/uninstall')
            ->assertOk();

        $this->assertDatabaseMissing('portals', ['domain' => 'acme.uspacy.com']);
        $this->assertDatabaseHas('portals', ['domain' => 'other.uspacy.com']);
    }

    private function makeToken(string $domain, ?string $integrationCode = 'tldv-integration-app', string $clientId = 'tldv-client'): string
    {
        return JWT::encode(['iat' => time()], self::SECRET, 'HS256', head: array_filter([
            'client_id' => $clientId,
            'domain' => $domain,
            'integration_code' => $integrationCode,
        ]));
    }
}
