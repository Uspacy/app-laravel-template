<?php

namespace Tests\Feature;

use App\Models\Portal;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalMeTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => self::SECRET],
        ]);
    }

    public function test_it_returns_current_portal(): void
    {
        $portal = Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);
        $token = JWT::encode(['iat' => time()], self::SECRET, 'HS256', head: ['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($token)
            ->getJson('/tldv-integration-app/v1/portals/me')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $portal->id,
                'domain' => 'acme.uspacy.com',
                'integration_code' => 'tldv-integration-app',
                'created_at' => $portal->created_at->toJSON(),
                'updated_at' => $portal->updated_at->toJSON(),
            ]]);
    }

    public function test_it_rejects_missing_token(): void
    {
        $this->getJson('/tldv-integration-app/v1/portals/me')->assertUnauthorized();
    }
}
