<?php

namespace App\Services;

use App\Enums\Integration;
use App\Models\Portal;

class PortalInstaller
{
    public function install(
        string $domain,
        Integration $integration,
        string $token,
        string $refreshToken,
        int $expiryDate
    ): Portal {
        return Portal::updateOrCreate(
            [
                'domain' => $domain,
                'integration_code' => $integration,
            ],
            [
                'token' => $token,
                'refresh_token' => $refreshToken,
                'expiry_date' => $expiryDate,
            ]
        );
    }

    public function uninstall(string $domain, Integration $integration): int
    {
        return Portal::where('domain', $domain)
            ->where('integration_code', $integration)
            ->delete();
    }
}
