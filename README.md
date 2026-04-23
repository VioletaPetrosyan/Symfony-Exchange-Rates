# Exchange Rates Application

A full-stack application that fetches daily exchange rates from the Central Bank of Russia (CBR) and displays them in a responsive React widget.

## Tech Stack

### Backend
- **PHP 8.2+** with **Symfony 6.4**
- **Doctrine ORM** for database management
- **MySQL 8.0** for persistent storage
- **Redis 7** for caching
- **PHPUnit** for testing

### Frontend
- **React 18** with functional components and hooks
- Vanilla CSS (no UI framework dependencies)
- Auto-polling with configurable interval

### Infrastructure
- **Docker Compose** for orchestration
- **Nginx** as reverse proxy
- **phpMyAdmin** for database inspection

## Architecture Overview

```
┌─────────────────┐     ┌──────────────────────┐
│  React Frontend │────▶│  Nginx (port 8080)   │
│   (port 3000)   │     │                      │
└─────────────────┘     └──────────┬───────────┘
                                   │
                        ┌──────────▼───────────┐
                        │  PHP-FPM / Symfony    │
                        │  REST API             │
                        └──┬───────────────┬───┘
                           │               │
                  ┌────────▼──┐    ┌───────▼────┐
                  │  MySQL    │    │   Redis     │
                  │ (port 3307)│    │ (port 6380) │
                  └───────────┘    └────────────┘
```

### Key Design Decisions

- **Service layer pattern**: All business logic lives in services (`CbrXmlParser`, `RateSyncService`, `WidgetService`), controllers are thin.
- **Upsert logic**: The sync command uses find-or-create pattern with a unique constraint on `(currency_id, rate_date)` to prevent duplicates.
- **Normalized values**: CBR returns rates for a given nominal (e.g., 100 JPY = 64.51 RUB). We store both the raw value and the normalized per-1-unit rate.
- **Redis caching**: Widget endpoint responses are cached in Redis and invalidated after each sync.
- **DTOs**: `CbrCurrencyData` and `WidgetRateData` provide typed, immutable data transfer between layers.

## Quick Start

### Prerequisites
- Docker & Docker Compose
- Make (optional, for convenience commands)

### One-Command Setup

```bash
make setup
```

This runs: build → start containers → install deps → migrate → seed → sync yesterday's rates → sync today's rates.

### Manual Setup

```bash
# 1. Build and start containers
docker compose build
docker compose up -d

# 2. Install PHP dependencies
docker compose exec php composer install

# 3. Run database migrations
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

# 4. Seed default currencies and settings
docker compose exec php php bin/console app:db:seed

# 5. Sync yesterday's rates (for comparison data)
docker compose exec php php bin/console app:rates:sync --date=$(date -v-1d +%Y-%m-%d 2>/dev/null || date -d "yesterday" +%Y-%m-%d)

# 6. Sync today's rates
docker compose exec php php bin/console app:rates:sync
```

### Access Points

| Service       | URL                        |
|---------------|----------------------------|
| Frontend      | http://localhost:3000       |
| Backend API   | http://localhost:8080/api   |
| phpMyAdmin    | http://localhost:8081       |

## Environment Variables

### Backend (`backend/.env`)

| Variable       | Default                          | Description              |
|----------------|----------------------------------|--------------------------|
| `APP_ENV`      | `dev`                            | Symfony environment      |
| `APP_SECRET`   | `change_me_in_production`        | Application secret       |
| `DATABASE_URL` | `mysql://app_user:app_password@mysql:3306/exchange_rates` | MySQL DSN |
| `REDIS_DSN`    | `redis://redis:6379`             | Redis connection         |
| `CBR_URL`      | `http://www.cbr.ru/scripts/XML_daily.asp` | CBR XML endpoint |

### Frontend (`frontend/.env`)

| Variable                 | Default                      | Description    |
|--------------------------|------------------------------|----------------|
| `REACT_APP_API_BASE_URL` | `http://localhost:8080/api`  | Backend API URL|

## Database Schema

### `currencies`
| Column                | Type         | Description                     |
|-----------------------|--------------|---------------------------------|
| `id`                  | INT (PK)     | Auto-increment                  |
| `code`                | VARCHAR(10)  | CBR internal code (e.g., R01235)|
| `char_code`           | VARCHAR(10)  | ISO char code (e.g., USD)       |
| `name`                | VARCHAR(255) | Currency name                   |
| `nominal`             | INT          | Nominal amount                  |
| `is_enabled_for_import` | BOOLEAN    | Include in sync                 |
| `is_enabled_for_widget` | BOOLEAN    | Show in widget                  |
| `created_at`          | DATETIME     |                                 |
| `updated_at`          | DATETIME     |                                 |

### `currency_rates`
| Column             | Type          | Description                      |
|--------------------|---------------|----------------------------------|
| `id`               | INT (PK)      | Auto-increment                   |
| `currency_id`      | INT (FK)      | References currencies.id         |
| `rate_date`        | DATE          | The date of the rate             |
| `nominal`          | INT           | Nominal from CBR for this rate   |
| `value`            | DECIMAL(15,6) | Raw CBR value                    |
| `normalized_value` | DECIMAL(15,6) | Value per 1 unit of currency     |
| `created_at`       | DATETIME      |                                  |
| `updated_at`       | DATETIME      |                                  |

Unique index: `(currency_id, rate_date)`

### `settings`
| Column       | Type         | Description      |
|--------------|--------------|------------------|
| `id`         | INT (PK)     | Auto-increment   |
| `key`        | VARCHAR(100) | Setting key      |
| `value`      | TEXT         | Setting value    |
| `created_at` | DATETIME     |                  |
| `updated_at` | DATETIME     |                  |

## API Endpoints

### `GET /api/widget/rates`

Returns widget data with exchange rates for the current day.

**Response:**
```json
{
  "rates": [
    {
      "code": "USD",
      "name": "Доллар США",
      "nominal": 1,
      "value": "91.750000",
      "normalized_value": "91.750000",
      "previous_day_value": "91.500000",
      "difference": "0.250000",
      "difference_percent": "0.2732",
      "trend": "up",
      "updated_at": "2026-04-23T12:00:00+00:00"
    },
    {
      "code": "EUR",
      "name": "Евро",
      "nominal": 1,
      "value": "100.213400",
      "normalized_value": "100.213400",
      "previous_day_value": "100.500000",
      "difference": "-0.286600",
      "difference_percent": "-0.2852",
      "trend": "down",
      "updated_at": "2026-04-23T12:00:00+00:00"
    }
  ],
  "refresh_interval": 60
}
```

### `GET /api/currencies`

Returns all currencies with their configuration flags.

**Response:**
```json
[
  {
    "id": 1,
    "code": "R01235",
    "char_code": "USD",
    "name": "Доллар США",
    "nominal": 1,
    "is_enabled_for_import": true,
    "is_enabled_for_widget": true,
    "created_at": "2026-04-23T10:00:00+00:00",
    "updated_at": "2026-04-23T10:00:00+00:00"
  }
]
```

### `PATCH /api/currencies/{id}`

Update currency settings.

**Request:**
```json
{
  "is_enabled_for_import": true,
  "is_enabled_for_widget": false
}
```

**Response:**
```json
{
  "id": 1,
  "code": "R01235",
  "char_code": "USD",
  "name": "Доллар США",
  "nominal": 1,
  "is_enabled_for_import": true,
  "is_enabled_for_widget": false,
  "updated_at": "2026-04-23T12:30:00+00:00"
}
```

### `GET /api/settings`

Returns all application settings.

**Response:**
```json
{
  "widget_refresh_interval": "60"
}
```

### `PATCH /api/settings`

Update application settings.

**Request:**
```json
{
  "widget_refresh_interval": "30"
}
```

**Response:**
```json
{
  "updated": {
    "widget_refresh_interval": "30"
  }
}
```

### `POST /api/rates/sync`

Manually trigger a rate sync from CBR.

**Response:**
```json
{
  "success": true,
  "synced": 8,
  "date": "2026-04-23"
}
```

## Console Commands

```bash
# Sync today's rates
docker compose exec php php bin/console app:rates:sync

# Sync rates for a specific date
docker compose exec php php bin/console app:rates:sync --date=2026-04-22

# Seed default data
docker compose exec php php bin/console app:db:seed

# Clear cache
docker compose exec php php bin/console cache:clear
```

## Redis Caching

- The `GET /api/widget/rates` response is cached in Redis with a 1-hour TTL.
- Cache is automatically invalidated after every rate sync (both CLI command and API trigger).
- Redis is configured as the Symfony cache adapter via `REDIS_DSN`.

## Scheduler / Cron

To auto-sync rates daily, add a cron job to the PHP container or host:

```bash
# Run every day at 12:00 Moscow time (09:00 UTC)
0 9 * * * docker compose exec -T php php bin/console app:rates:sync >> /var/log/exchange-rates-sync.log 2>&1
```

Or add to the PHP container's crontab for a production deployment.

## Testing

```bash
# Run all tests
make test

# Or manually
docker compose exec php php bin/phpunit

# Run a specific test
docker compose exec php php bin/phpunit --filter CbrXmlParserTest
```

### Test Coverage

- **Unit test**: `CbrXmlParserTest` — validates XML parsing, comma decimal handling, nominal support, date extraction.
- **Integration test**: `WidgetControllerTest` — validates API endpoints return correct JSON structure.

## Makefile Commands

```bash
make help            # Show all available commands
make setup           # Full one-command setup
make up              # Start containers
make down            # Stop containers
make install         # Install composer dependencies
make migrate         # Run migrations
make seed            # Seed database
make sync            # Sync today's rates
make sync-yesterday  # Sync yesterday's rates
make test            # Run tests
make shell-php       # Open PHP shell
make shell-node      # Open Node shell
make cache-clear     # Clear Symfony cache
make status          # Show container status
```

## Assumptions and Tradeoffs

1. **CBR availability**: The CBR endpoint may be unreliable or slow. The app handles HTTP errors gracefully and logs warnings for missing currencies.

2. **Weekend/holiday rates**: CBR does not publish rates on weekends. The "previous day" comparison uses the calendar previous day. If no rate exists for the previous day, the diff fields return `null`.

3. **Timezone**: All dates are stored without timezone. The sync command uses the date from the CBR XML response, not the server clock.

4. **Comma decimals**: CBR uses Russian locale with comma as decimal separator (e.g., `91,7500`). The parser converts commas to dots before casting to float.

5. **No authentication**: This is a demo/test assignment. Production deployments should add authentication to mutation endpoints.

6. **CORS**: Configured to allow all origins for `/api/` routes in development. Restrict in production.

7. **Cache strategy**: Simple invalidation-on-write. For high-traffic production use, consider cache warming or background refresh.

## Project Structure

```
exchange-rates/
├── backend/
│   ├── bin/console
│   ├── config/
│   │   ├── packages/
│   │   │   ├── doctrine.yaml
│   │   │   ├── framework.yaml
│   │   │   └── nelmio_cors.yaml
│   │   ├── routes/
│   │   │   └── attributes.yaml
│   │   ├── bundles.php
│   │   ├── routes.yaml
│   │   └── services.yaml
│   ├── migrations/
│   │   └── Version20240101000000.php
│   ├── public/
│   │   └── index.php
│   ├── src/
│   │   ├── Command/
│   │   │   ├── SeedDatabaseCommand.php
│   │   │   └── SyncRatesCommand.php
│   │   ├── Controller/
│   │   │   ├── CurrencyController.php
│   │   │   ├── RateSyncController.php
│   │   │   ├── SettingController.php
│   │   │   └── WidgetController.php
│   │   ├── DTO/
│   │   │   ├── CbrCurrencyData.php
│   │   │   └── WidgetRateData.php
│   │   ├── Entity/
│   │   │   ├── Currency.php
│   │   │   ├── CurrencyRate.php
│   │   │   └── Setting.php
│   │   ├── EventListener/
│   │   │   └── ApiExceptionListener.php
│   │   ├── Repository/
│   │   │   ├── CurrencyRateRepository.php
│   │   │   ├── CurrencyRepository.php
│   │   │   └── SettingRepository.php
│   │   ├── Service/
│   │   │   ├── CbrXmlParser.php
│   │   │   ├── DatabaseSeeder.php
│   │   │   ├── RateSyncService.php
│   │   │   ├── WidgetCacheService.php
│   │   │   └── WidgetService.php
│   │   └── Kernel.php
│   ├── tests/
│   │   ├── Controller/
│   │   │   └── WidgetControllerTest.php
│   │   ├── Service/
│   │   │   └── CbrXmlParserTest.php
│   │   └── bootstrap.php
│   ├── .env
│   ├── composer.json
│   └── phpunit.xml.dist
├── docker/
│   ├── nginx/
│   │   ├── Dockerfile
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       └── php.ini
├── frontend/
│   ├── public/
│   │   └── index.html
│   ├── src/
│   │   ├── components/
│   │   │   ├── CurrencyRateCard.css
│   │   │   ├── CurrencyRateCard.js
│   │   │   ├── CurrencyRatesWidget.css
│   │   │   └── CurrencyRatesWidget.js
│   │   ├── hooks/
│   │   │   └── useRates.js
│   │   ├── services/
│   │   │   └── api.js
│   │   ├── App.css
│   │   ├── App.js
│   │   ├── index.css
│   │   └── index.js
│   ├── .env
│   └── package.json
├── .env.example
├── .gitignore
├── docker-compose.yml
├── Makefile
└── README.md
```

## License

MIT
