# Laravel Ticket API

[![CI](https://github.com/fazal-urrehman/laravel-ticket-api/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/fazal-urrehman/laravel-ticket-api/actions/workflows/tests.yml)

<!-- FAZAL-VISUALS-START -->

![Project overview](docs/portfolio-visuals/cover.png)

![Conceptual architecture diagram](docs/portfolio-visuals/architecture.png)

<!-- FAZAL-VISUALS-END -->

**Laravel 13 · PHP 8.4+ · MySQL · Sanctum**

A backend portfolio demonstration of a private, owner-scoped support ticket API. No frontend or external services are required. Each authenticated user can access only their own tickets.

## Architecture

`HTTP request → token guard / throttle → validation → owner-scoped Eloquent query → MySQL → JSON response`

- Sanctum bearer tokens expire after 24 hours; logout revokes the current token.
- Passwords use Laravel hashing; credentials and `.env` are not committed.
- Owner scope is derived from the authenticated user, never the request body.
- Foreign keys, composite filter indexes, bounded pagination, enum validation.

## Run locally

Requires PHP 8.4+, Composer 2 and MySQL. Create an empty database `ticket_api` and configure `.env`.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1
```

Use `Accept: application/json` and `Content-Type: application/json` for JSON requests. Base URL: `http://127.0.0.1:8000/api/v1`.

| Method | Path | Response |
|---|---|---|
| POST | /register | 201 |
| POST | /login | 200, bearer token |
| POST | /logout | 204 |
| GET | /tickets | 200, paginated |
| POST | /tickets | 201 |
| GET | /tickets/{id} | 200 |
| PATCH / PUT | /tickets/{id} | 200 |
| DELETE | /tickets/{id} | 204 |

```powershell
$base = 'http://127.0.0.1:8000/api/v1'
$account = @{name='Demo';email='demo@example.test';password='Example-password-123'} | ConvertTo-Json
Invoke-RestMethod "$base/register" -Method Post -ContentType 'application/json' -Body $account
$login = Invoke-RestMethod "$base/login" -Method Post -ContentType 'application/json' -Body $account
$headers = @{Authorization="Bearer $($login.token)";Accept='application/json'}
$ticket = Invoke-RestMethod "$base/tickets" -Method Post -Headers $headers -ContentType 'application/json' -Body (@{subject='Printer offline';description='Office printer cannot connect';priority='high'} | ConvertTo-Json)
Invoke-RestMethod "$base/tickets?status=open&per_page=10" -Headers $headers
Invoke-RestMethod "$base/tickets/$($ticket.data.id)" -Method Patch -Headers $headers -ContentType 'application/json' -Body '{"status":"closed"}'
Invoke-RestMethod "$base/logout" -Method Post -Headers $headers
```

## Verification

The feature suite covers unauthenticated access, register/login/revoke, CRUD, validation, filtering and cross-owner access. **Use a dedicated disposable MySQL database ending in `_test`: RefreshDatabase can recreate tables.** GitHub Actions provisions a disposable MySQL instance and executes the suite. Local PHP syntax was checked; dependency installation and actual MySQL tests have not yet been executed in the build environment. No passing CI claim until results exist. No production security audit. Composer lockfile is not included; first installation resolves dependencies.

Independent AI-assisted portfolio demonstration by Fazal ur Rehman.
