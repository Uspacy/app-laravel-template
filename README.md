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

Every URL starts with `/{integration}/v1`, where `{integration}` is a key in [config/uspacy.php](config/uspacy.php).

| Method | URL | Called by |
|---|---|---|
| `POST` | `/{integration}/v1/portals/install` | Uspacy internal service |
| `DELETE` | `/{integration}/v1/portals/uninstall` | Uspacy internal service |
| `GET` | `/{integration}/v1/portals/me` | Portal user |
| `POST` | `/{integration}/v1/uspacy/webhooks` | Uspacy internal events emitter |

## Development

```bash
composer checks              # lint, analyse, test (same as CI)
vendor/bin/pint --dirty      # format the code
```

## Resources

- [Uspacy API reference](https://uspacy.readme.io/reference/introduction)
- [uspacy-php-sdk](https://github.com/Uspacy/uspacy-php-sdk)
