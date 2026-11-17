<?php

namespace Tests\Feature;

use App\Enums\Integration;
use App\Http\Middleware\ResolvePortalMiddleware;
use App\Models\Portal;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ResolvePortalTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret';

    private const OTHER_SECRET = 'other-secret-other-secret-other-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.tldv' => ['client_id' => 'tldv-client', 'client_secret' => self::SECRET]]);

        Route::metadata(['integration' => Integration::TLDV->value])
            ->middleware(ResolvePortalMiddleware::class)
            ->get('/tldv-integration-app/_test/portal', fn () => [
                'domain' => \portal()->domain,
                'integration_code' => \portal()->integration_code,
            ]);
    }

    public function test_it_sets_portal_context(): void
    {
        Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);
        Portal::factory()->create(['domain' => 'other.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($this->makeToken('acme.uspacy.com'))
            ->getJson('/tldv-integration-app/_test/portal')
            ->assertOk()
            ->assertJson(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);
    }

    public function test_it_rejects_missing_token(): void
    {
        $this->getJson('/tldv-integration-app/_test/portal')->assertUnauthorized();
    }

    public function test_it_rejects_invalid_token(): void
    {
        $this->withToken('invalid')->getJson('/tldv-integration-app/_test/portal')->assertUnauthorized();
    }

    public function test_it_rejects_token_without_domain(): void
    {
        $this->withToken($this->makeToken(null))->getJson('/tldv-integration-app/_test/portal')->assertUnauthorized();
    }

    public function test_it_rejects_token_without_integration_code(): void
    {
        Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($this->makeToken('acme.uspacy.com', null))
            ->getJson('/tldv-integration-app/_test/portal')
            ->assertUnauthorized();
    }

    public function test_it_rejects_integration_code_not_matching_pathname(): void
    {
        Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($this->makeToken('acme.uspacy.com', 'other'))
            ->getJson('/tldv-integration-app/_test/portal')
            ->assertUnauthorized();
    }

    public function test_it_rejects_token_signed_with_another_integration_secret(): void
    {
        Portal::factory()->create(['domain' => 'acme.uspacy.com', 'integration_code' => 'tldv-integration-app']);

        $this->withToken($this->makeToken('acme.uspacy.com', 'tldv-integration-app', self::OTHER_SECRET))
            ->getJson('/tldv-integration-app/_test/portal')
            ->assertUnauthorized();
    }

    public function test_it_rejects_unknown_portal(): void
    {
        $this->withToken($this->makeToken('unknown.uspacy.com'))
            ->getJson('/tldv-integration-app/_test/portal')
            ->assertUnauthorized();
    }

    private function makeToken(?string $domain, ?string $integrationCode = 'tldv-integration-app', string $secret = self::SECRET): string
    {
        return JWT::encode(['iat' => time()], $secret, 'HS256', head: array_filter([
            'domain' => $domain,
            'integration_code' => $integrationCode,
        ]));
    }
}
