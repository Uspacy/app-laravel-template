<?php

namespace App\Http\Controllers;

use App\Http\Requests\Portals\InstallPortalRequest;
use App\Services\IntegrationTokenDecoder;
use App\Services\PortalInstaller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class PortalController extends Controller
{
    public function __construct(
        private PortalInstaller $portalInstaller,
        private IntegrationTokenDecoder $integrationTokenDecoder
    ) {}

    public function install(InstallPortalRequest $request): JsonResponse
    {
        $this->portalInstaller->install(
            $this->resolveInstallationDomain($request),
            \integration(),
            $request->validated('token'),
            $request->validated('refresh_token'),
            $request->integer('expiry_date')
        );

        return response()->json(['message' => 'Portal installed successfully']);
    }

    public function uninstall(Request $request): JsonResponse
    {
        $this->portalInstaller->uninstall($this->resolveInstallationDomain($request), \integration());

        return response()->json(['message' => 'Portal uninstalled successfully']);
    }

    public function me(): JsonResource
    {
        return \portal()->toResource();
    }

    private function resolveInstallationDomain(Request $request): string
    {
        $token = $request->bearerToken();

        if (! $token) {
            \abort(401, 'Token is required');
        }

        $integration = \integration();
        $decoded = $this->integrationTokenDecoder->decode($token, $integration);
        $domain = Arr::get($decoded, 'headers.domain');
        $tokenIntegrationCode = Arr::get($decoded, 'headers.integration_code');

        if (Arr::get($decoded, 'headers.client_id') !== $integration->credentials()[0]) {
            \abort(401, 'Invalid client ID');
        } elseif (! is_string($domain) || $domain === '') {
            \abort(401, 'Domain is required in token header');
        } elseif (! is_string($tokenIntegrationCode) || $tokenIntegrationCode === '') {
            \abort(401, 'Integration code is required in token header');
        } elseif ($tokenIntegrationCode !== $integration->value) {
            \abort(401, 'Integration code in token header does not match current integration');
        }

        return $domain;
    }
}
