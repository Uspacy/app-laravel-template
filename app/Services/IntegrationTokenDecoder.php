<?php

namespace App\Services;

use App\Enums\Integration;
use Illuminate\Support\Arr;

class IntegrationTokenDecoder
{
    public function __construct(
        private JwtService $jwtService
    ) {}

    /**
     * @return array{headers: array<string, mixed>, claims: array<string, mixed>}
     */
    public function decode(string $token, Integration $integration): array
    {
        [, $clientSecret] = $integration->credentials();

        $decoded = $this->jwtService->decode($token, $clientSecret);

        if (Arr::get($decoded, 'headers.integration_code') !== $integration->value) {
            \abort(401, 'Integration code does not match');
        }

        return $decoded;
    }
}
