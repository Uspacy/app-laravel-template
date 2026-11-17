<?php

namespace App\Factories;

use App\Models\Portal;
use Saloon\Http\Auth\TokenAuthenticator;
use Uspacy\SDK\Http\Client\Middlewares\RefreshApplicationTokenMiddleware;
use Uspacy\SDK\Http\Client\Requests\Auth\Tokens;
use Uspacy\SDK\Http\Client\UspacySDK;

class UspacySDKFactory
{
    public function fromPortal(Portal $portal): UspacySDK
    {
        [$clientId, $clientSecret] = $portal->integration_code->credentials();
        $storeTokens = function (Tokens $tokens) use ($portal): void {
            $portal->update([
                'token' => $tokens->token,
                'refresh_token' => $tokens->refreshToken,
                'expiry_date' => now()->addSeconds((int) $tokens->expiresIn),
            ]);
        };

        $sdk = new UspacySDK("https://{$portal->domain}", $portal->token);

        if ($portal->isTokenExpired()) {
            $tokens = $sdk->auth()->applicationSignIn($clientId, $clientSecret);
            $sdk->authenticate(new TokenAuthenticator($tokens->token));
            $storeTokens($tokens);
        }

        $sdk->middleware()->onResponse(new RefreshApplicationTokenMiddleware($clientId, $clientSecret, $storeTokens));

        return $sdk;
    }
}
