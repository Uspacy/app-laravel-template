<?php

namespace App\Integrations\Tldv\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * @see https://doc.tldv.io
 */
class TldvClient
{
    private const BASE_URL = 'https://pasta.tldv.io/v1alpha1';

    public function __construct(
        #[\SensitiveParameter] private string $apiKey
    ) {}

    public function isApiKeyValid(): bool
    {
        try {
            return $this->request()->get('/meetings', ['limit' => 1])->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    private function request(): PendingRequest
    {
        // tl;dv answers 403 to default library user agents
        return Http::baseUrl(self::BASE_URL)
            ->withHeader('x-api-key', $this->apiKey)
            ->withUserAgent('Uspacy-tldv-integration')
            ->acceptJson()
            ->timeout(10);
    }
}
