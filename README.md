# Hello API

[![Laravel CI](https://github.com/BroTarek/laravel-app-demo/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/BroTarek/laravel-app-demo/actions/workflows/ci.yml)

A JSON API built on Laravel 13. It provides a consistent response envelope, versioned routes, Paymob payments with verified webhooks, and production tooling (Sentry, structured logs, health checks, Horizon queues, scheduled maintenance).

> **Status: early stage.** Authentication is not wired up yet, so the authenticated routes (`/api/v1/orders`) return `401` without a token and `501 Not Implemented` with one. See [Roadmap](#roadmap).

## Contents

- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [API overview](#api-overview)
- [Payments (Paymob)](#payments-paymob)
- [Project structure](#project-structure)
- [Testing and code quality](#testing-and-code-quality)
- [Observability](#observability)
- [Background work](#background-work)
- [Deployment](#deployment)
- [Roadmap](#roadmap)

## Tech stack

| Area | Choice |
|---|---|
| Language / framework | PHP 8.4.1+ (CI tests 8.4 and 8.5), Laravel 13 |
| Main database | PostgreSQL (CI uses 18); SQLite in memory for tests |
| Audit logs | MongoDB 8 (`audit_logs` collection, 30-day TTL) via `mongodb/laravel-mongodb` |
| Cache, sessions, queue | Redis in production (Laravel Horizon); the database driver locally |
| Auth | Laravel Sanctum (installed; endpoints not built yet) |
| Payments | Paymob Unified Checkout (Intention API) |
| Error tracking | Sentry (`sentry/sentry-laravel`) |
| Quality | PHPUnit 12, Larastan (level max), Pint, Dependabot, GitHub Actions |

## Getting started

### Prerequisites

- PHP 8.4.1 or newer with `pdo_pgsql`, `mongodb`, `pcntl`, `posix`, `mbstring`, `bcmath`
- Composer 2, Node.js (for Vite)
- PostgreSQL and MongoDB running locally (Redis is **not** needed for local development)

### Setup

```bash
git clone https://github.com/BroTarek/laravel-app-demo.git
cd laravel-app-demo

composer install            # also enables the versioned git hooks in .githooks/
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your local `DB_*` and `MONGODB_*` values (the defaults expect PostgreSQL on `127.0.0.1:5432`, database `hello_api`, and MongoDB on `127.0.0.1:27017`). Then:

```bash
php artisan migrate
composer dev                # server, queue listener, log tail (pail) and Vite
```

The API is then available at `http://localhost:8000` (try `GET /api/hello`).

`composer setup` runs the same steps (install, `.env`, key, migrate, npm build) in one go.

> Payment webhooks are processed on the queue. `composer dev` runs a queue listener; if you start the server another way, also run `php artisan queue:work`.

### Environment files

| File | Purpose |
|---|---|
| `.env.example` | Local development defaults, including every `PAYMOB_*` and `SENTRY_*` key |
| `.env.production.example` | Documented production settings: `APP_DEBUG=false`, JSON logs, Redis for cache/sessions/queue, all required secrets |

## API overview

### Response envelope

Every API response, success or error, uses the same shape:

```json
{
  "statusCode": 200,
  "isSuccess": true,
  "message": "Hello World",
  "data": { "status": "ok", "timestamp": "2026-12-19T10:00:00+00:00" },
  "errors": null
}
```

- Validation failures return `422` with `errors` keyed by field: `{"email": ["The email field is required."]}`.
- Domain exceptions (`app/Exceptions`) render their own status code: `400`, `401`, `404`, `501`, `502`.
- Unexpected errors return `500` with a generic message unless `APP_DEBUG=true`.
- Every response carries an `X-Request-Id` header (see [Observability](#observability)).

### Endpoints

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/api/hello` | none | Heartbeat: status and server timestamp |
| `GET` | `/up` | none | Health check: database, MongoDB and queue (`200` up, `500` down) |
| `POST` | `/api/v1/webhooks/payments/{provider}` | signature | Payment provider callbacks (`paymob`) |
| `GET` `POST` `GET` `PUT/PATCH` `DELETE` | `/api/v1/orders[/{order}]` | Sanctum | Placeholder: returns `501` until implemented |
| `GET` | `/horizon` | local only | Queue dashboard (closed in other environments until auth exists) |

### Rate limits

| Limiter | Limit | Applies to |
|---|---|---|
| `api` | 60 requests/minute per user, or per IP for guests | `/api/hello`, authenticated v1 routes |
| `auth` | 5 requests/minute per IP | Auth routes (`routes/api/v1/auth.php`, empty for now) |

Exceeding a limit returns `429` in the standard envelope with a `Retry-After` header. Webhooks are not rate-limited (providers retry in bursts).

## Payments (Paymob)

Payments use a driver-based design so more providers can be added:

- `App\Contracts\PaymentGateway`: the interface each provider implements (`createCheckout`, `handleWebhook`).
- `App\Services\Payments\PaymentManager`: Laravel `Manager` that picks the driver (`PAYMENT_DRIVER`, default `paymob`).
- `App\Services\Payments\Gateways\PaymobGateway`: Paymob adapter, configured by the typed `PaymobConfig`.
- `App\Services\Payments\PaymentService`: records payments and applies webhooks.

### Flow

1. **Checkout:** `PaymentService::checkout()` creates a Paymob intention and stores a `pending` row in `payments` (amounts in integer cents, Paymob's order ID, intention ID). It returns the Unified Checkout URL for the frontend.
2. **Webhook:** Paymob calls `POST /api/v1/webhooks/payments/paymob?hmac=...`. The request verifies the HMAC-SHA512 signature over Paymob's signed fields: an invalid signature returns `401`, and non-`TRANSACTION` events are acknowledged and ignored.
3. **Processing:** a verified webhook is queued as `ProcessPaymentWebhook` and Paymob gets `200` immediately. The job locks the payment row and marks it `paid` only if the transaction succeeded and its signed amount and currency match the stored payment. Repeated deliveries are no-ops. The job retries 5 times with backoff and logs `critical` if every attempt fails.

Payments are matched on Paymob's signed `order.id`, never on unsigned fields such as `merchant_order_id`.

### Configuration

Set the `PAYMOB_*` keys in `.env` (documented in `.env.example`). `PAYMOB_HMAC_SECRET` is required: every webhook is rejected while it is empty. Point `PAYMOB_NOTIFICATION_URL` at `${APP_URL}/api/v1/webhooks/payments/paymob`.

> Before going live, run one sandbox payment to confirm the field names this integration relies on (`intention_order_id` in the intention response, `order.id` in the webhook).

## Project structure

```
app/
├── Contracts/          Interfaces (PaymentGateway)
├── DTOs/               Readonly data objects (query params, payment DTOs)
├── Enums/              Backed enums (PaymentStatus, UserStatus, UserType, SortOption) + HasLookup
├── Exceptions/         DomainException hierarchy rendered into the API envelope
├── Http/
│   ├── Controllers/Api Versioned controllers (V1)
│   ├── Middleware/     AssignRequestId
│   ├── Requests/       Form requests (BaseQueryRequest for paging/search)
│   └── Responses/      ApiResponse envelope
├── Jobs/               Queued jobs (ProcessPaymentWebhook)
├── Listeners/          CheckServiceHealth (for /up)
├── Models/             One folder per entity (User/, Payment/)
├── Providers/          App, Horizon and rate-limit service providers
└── Services/           Payments (manager, gateways, service)
deploy/supervisor/      Supervisor programs for Horizon and the scheduler
routes/api/v1/          Versioned route files (auth, users, orders, webhooks)
```

## Testing and code quality

```bash
composer test                                   # full suite (in-memory SQLite)
php artisan test --compact --filter=Webhook     # a subset
vendor/bin/pint                                 # fix code style
vendor/bin/phpstan analyse --memory-limit=2G    # Larastan, level max
composer dump-autoload --strict-psr             # namespace/folder check
```

- Tests run on in-memory SQLite by default (`phpunit.xml`). The MongoDB migration is skipped unless `MONGODB_URI` is set.
- To run against PostgreSQL and MongoDB, set real environment variables (they take precedence over `phpunit.xml`). Use a throwaway database: tests reset it.

  ```bash
  DB_CONNECTION=pgsql DB_DATABASE=hello_api_test MONGODB_URI=mongodb://127.0.0.1:27017 MONGODB_DATABASE=hello_api_test_logs php artisan test
  ```

- **Pre-commit hook** (`.githooks/pre-commit`, enabled by `composer install`): runs Pint and Larastan on staged PHP files. Fully staged files are auto-fixed and re-staged; files with unstaged edits are only checked, so those edits are never committed by accident.

### Continuous integration

`.github/workflows/ci.yml` runs on every push and pull request to `main`:

- **Code quality:** PSR-4 check, Pint, Larastan (level max on `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`), `composer audit`.
- **Tests:** PHP 8.5 and 8.4 against PostgreSQL 18 + MongoDB 8.0 service containers, plus PHP 8.5 on SQLite.
- **Coverage:** collected on PHP 8.5 + PostgreSQL; the build fails below 80%. A summary appears on the run page and `coverage.xml` is uploaded.

Dependabot opens weekly grouped updates for Composer, npm and GitHub Actions.

## Observability

- **Sentry:** set `SENTRY_LARAVEL_DSN` to enable (empty disables it). Expected 4xx domain exceptions are not reported; 5xx ones (e.g. a Paymob outage) are. PII collection is off.
- **Request IDs:** `AssignRequestId` keeps a well-formed incoming `X-Request-Id` or generates a UUID. It is added to Laravel's `Context`, so it appears on every log entry and in queued jobs, tagged on Sentry events, and returned in the response.
- **JSON logs:** the `json` channel writes one JSON object per line to `storage/logs/laravel-YYYY-MM-DD.json` (production default via `LOG_STACK=json`). For containers, use `LOG_STACK=stderr` with `LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter`.
- **Health:** `/up` runs a database query, pings MongoDB and checks the queue backend. A failure returns `500` (`{"status":"down"}` for JSON) without details; the failed checks are logged and reported to Sentry. MongoDB fails fast after `MONGODB_SERVER_SELECTION_TIMEOUT_MS` (default 5000).

## Background work

- **Queue:** Redis + Horizon in production (`QUEUE_CONNECTION=redis`, settings in `config/horizon.php`); the database driver locally.
- **Scheduler** (`routes/console.php`):

  | Task | When |
  |---|---|
  | `horizon:snapshot` (dashboard metrics) | every 5 minutes, Redis queue only |
  | `queue:prune-failed --hours=168` | daily |
  | `queue:prune-batches --hours=48 --unfinished=168` | daily |
  | `sanctum:prune-expired --hours=24` | daily |

  Each task runs on one server and never overlaps itself. Locally, run `php artisan schedule:work`.

## Deployment

1. Install PHP 8.4.1+ with the extensions listed above plus `redis` (or set `REDIS_CLIENT=predis` and add `predis/predis`), and provision PostgreSQL, MongoDB and Redis.
2. Copy `.env.production.example` to `.env` and fill in every empty value (`APP_KEY`, database, MongoDB, Redis, mail, `PAYMOB_*`, `SENTRY_LARAVEL_DSN`).
3. Deploy the code, then:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan event:cache
   php artisan horizon:terminate      # Supervisor restarts Horizon on the new code
   ```

4. Install the Supervisor programs from `deploy/supervisor/` (`horizon.conf`, `scheduler.conf`) after adjusting their paths (`/var/www/hello-api`) and user (`www-data`). Restart the scheduler on each deploy.
5. Point your load balancer's health check at `/up`.

## Roadmap

- Authentication with Sanctum (register, login, logout), then open the Horizon dashboard to admins.
- Users endpoints (`GET /api/v1/users` with paging, search, filters): the request, query params and filter scope exist; the `status`/`type` columns still need a migration (the related code is commented out with `TODO`s).
- Implement orders (currently `501`) and connect them to checkout.
- Stripe as a second payment driver (`PaymentManager::createStripeDriver`).
- Set a Sanctum token expiration (`config/sanctum.php`) so expired tokens can be pruned.

## License

MIT.
