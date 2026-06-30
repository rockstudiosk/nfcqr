# Tap Portal

Symfony backend for Demo Portal: customer API, device lifecycle, commerce flows, and
the admin panel.

## Architecture

| Area | Location |
|------|----------|
| Domain models | Doctrine ORM entities (`src/Entity`) |
| Migrations | Doctrine migrations (`migrations/`) |
| Queries | Repositories + DBAL (`src/Repository`) |
| Enums | Backed enums with `label()` / `color()` (`src/Enum`) |
| Business logic | Services (`src/Service/Device`, `src/Service/Commerce`, …) |
| Customer API | `src/Controller/Api` + `ResourcePresenter` |
| API errors | `src/Exception` + `ApiExceptionListener` |
| Authentication | `access_token` authenticator + session firewall |
| API tokens | `PersonalAccessToken` entity + token manager |
| Authorization | Security voter (`DeviceVoter`) |
| Admin panel | EasyAdmin (`src/Controller/Admin`) |
| Push notifications | `FcmSender` service |
| Email | `ActivationCodeMailer` + Twig templates |
| Scheduled work | Console commands (`src/Command`) + cron |
| Configuration | `config/packages/*.yaml`, parameters in `app.yaml` |

## Customer API — `/api/app/*`

REST endpoints for the mobile app and customer SPA. `auth` issues a bearer token
when `device_name` is present (mobile), otherwise a session cookie (SPA). Domain
errors render as `{ "error_code": "...", "message": "..." }`.

## Setup

```bash
composer install
# configure DATABASE_URL in .env.local (MariaDB/MySQL in production)
php bin/console doctrine:migrations:migrate
php bin/console app:create-admin
symfony serve
```

Admin panel: `/admin` (login at `/login`). Customer API: `/api/app/*`.
