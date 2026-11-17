# Uspacy App (Laravel)

Backend for a [Uspacy](https://uspacy.com) CRM Marketplace app: handles install/uninstall per portal, calls the Uspacy API on the portal's behalf (tokens refresh automatically), and receives Uspacy webhooks.

Requires PHP 8.4 and Composer.

## Quick start

```bash
composer setup        # installs dependencies, creates .env, generates the app key and runs migrations
php artisan serve     # http://localhost:8000
```

Put the app's credentials in `.env`. Stage and production have their own `client_id`/`client_secret`; the integration code is the same in both.

## Endpoints

Every URL starts with `/{integration}/v1`, where `{integration}` is a case of [app/Enums/Integration.php](app/Enums/Integration.php) (e.g. `tldv-integration-app`), with credentials in `config/integrations/{slug}.php` and routes in `routes/{slug}_v1.php` (`slug` is the lowercased case name, e.g. `tldv`).

| Method | URL | Called by |
|---|---|---|
| `POST` | `/{integration}/v1/portals/install` | Uspacy internal service |
| `DELETE` | `/{integration}/v1/portals/uninstall` | Uspacy internal service |
| `GET` | `/{integration}/v1/portals/me` | Portal user |
| `GET`, `POST` | `/{integration}/v1/connections` | Portal user |
| `GET`, `PATCH`, `DELETE` | `/{integration}/v1/connections/{id}` | Portal user |
| `POST` | `/{integration}/v1/webhooks/{uuid}` | Third-party service (e.g. tl;dv) |

## Development

```bash
composer checks              # lint, analyse, test (same as CI)
vendor/bin/pint --dirty      # format the code
```

## Resources

- [Uspacy API reference](https://uspacy.readme.io/reference/introduction)
- [uspacy-php-sdk](https://github.com/Uspacy/uspacy-php-sdk)
