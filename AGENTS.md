# AGENTS.md

Guidance for AI coding agents working in this repository.

## Summary

Laravel 13 (PHP 8.4) backend for a Uspacy CRM integration app. Gets installed on Uspacy portals, calls the Uspacy API on the portal's behalf (via `uspacy/uspacy-php-sdk`), and receives Uspacy webhooks from the Uspacy internal events emitter. API-only: no `/api` prefix; every exception renders as JSON.

## Commands

```bash
composer setup                              # install, .env, key, migrate (SQLite by default)
php artisan serve
composer checks                             # lint, analyse, test (same as CI)
composer test                               # or: php artisan test
php artisan test --filter=test_method_name  # single test
php artisan test tests/Feature/CrmDealsTest.php
vendor/bin/pint --dirty                     # format (Laravel preset)
composer lint                               # Pint in test mode
composer analyse                            # Larastan (level 8, phpstan.neon)
composer ide-helper:model                   # regenerate model PHPDoc, then pint
```

## Architecture

**Integrations.** One deployment serves several Uspacy apps. The registry is the `App\Enums\Integration` enum; its value is the Uspacy `integration_code` and the URL prefix `/{value}/v1` (e.g. `tldv-integration-app`); `slug()` (lowercased case name, e.g. `tldv`) names `config/integrations/{slug}.php` (`client_id`, `client_secret` from env) and `routes/{slug}_v1.php`. [bootstrap/app.php](bootstrap/app.php) loads each routes file with route name prefix `{slug}.` and route metadata `integration`, read by the global `integration()` helper. Integration-specific code lives in `app/Integrations/{Name}/`; shared controllers (`PortalController`, `IntegrationConnectionController`) are referenced from each routes file.

To add an integration: enum case, config file, env vars, routes file, `app/Integrations/{Name}/`; if it has connections, a connection model registered in `IntegrationConnection::MODELS`.

**Portal = one installation.** `Portal` model is unique per `(domain, integration_code)` and stores the Uspacy access/refresh tokens (encrypted casts) and `expiry_date`.

**Lifecycle.** The Uspacy team registers each app by hand, on Stage and then production. Each environment has its own `client_id`/`client_secret`, but `integration_code` is the same everywhere. When a portal admin or owner clicks Install/Uninstall in the Marketplace, a Uspacy internal service calls `install`/`uninstall` here. Webhook subscriptions are also set up by hand on the Uspacy side.

**Auth flow.** Uspacy sends a HS256 JWT as the Bearer token, signed with the integration's `client_secret`. `domain`, `integration_code`, `client_id` are read from the JWT **headers**, not claims.
- `IntegrationTokenDecoder` verifies the signature with the integration's secret (`JwtService`) and checks `integration_code`. Decode failures throw `JwtDecodeException` → 401 (configured in [bootstrap/app.php](bootstrap/app.php)).
- `POST /{integration}/v1/portals/install` / `DELETE .../uninstall` (`PortalController`) additionally check `client_id` and upsert/delete the portal via `PortalInstaller`.
- Portal users can also call routes directly (e.g. `/connections`) with such a JWT; `ResolvePortalMiddleware` decodes the JWT, loads the portal, and stores it in the request-scoped `PortalContext`; controllers read it with the global `portal()` helper ([app/helpers.php](app/helpers.php)).

**Calling Uspacy.** `UspacySDKFactory::fromPortal()` builds a `UspacySDK` for `https://{domain}`; signs in with client credentials if the stored token is expired, and attaches `RefreshApplicationTokenMiddleware`, which on a `401` signs in again, retries the request, and persists the new tokens back to the portal.

**Connections.** A portal has many `IntegrationConnection`s (`/{integration}/v1/connections` CRUD, shared `IntegrationConnectionController`). Single table inheritance on `integration_code`: each integration subclasses it (e.g. `TldvConnection`), declares its `ConnectionSettings` subclass (typed DTO stored as encrypted JSON in `settings`; `rules()` validates `settings.*`, `hidden()` keeps credentials out of responses). `status` (`ConnectionStatus`) is `not_connected` / `connected` / `connection_error`; the integration's observer sets it, e.g. `TldvConnectionObserver` checks the tl;dv API key via `TldvClient` when it changes. Integration-specific side effects, e.g. creating static webhook subscriptions, live in a model observer (`TldvConnectionObserver`).

**Incoming webhooks** (third-party → us) are `WebhookSubscription` rows of a connection; the random `webhook_key` (UUID) in the URL authenticates the sender. Each integration with webhooks names its handler route `webhooks` (URL `/{integration}/v1/webhooks/{webhook_key}`), which `IntegrationConnectionResource` returns to the frontend.

`AppServiceProvider` enables `preventLazyLoading` and `preventSilentlyDiscardingAttributes` outside production. `RequestLoggingMiddleware` is global.
