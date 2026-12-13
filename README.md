# Nebula Live API

Nebula Live is a Laravel 12 football scores API using a modular-monolith structure with DDD-inspired boundaries.

## Stack

- PHP 8.2+
- Laravel 12
- MySQL (recommended for local development)
- SportScore public football widget API adapter

## Setup

1. Install PHP dependencies: `composer install`
2. Copy `.env.example` to `.env` and set your own database credentials.
3. Generate the app key: `php artisan key:generate`
4. Create the configured MySQL database and user.
5. Run migrations: `php artisan migrate`
6. Fetch and import current/recent provider matches: `php artisan football:sportscore:fetch --fresh`
7. Start the API: `php artisan serve`

Do not commit `.env` or production credentials.

## API

- `GET /api/v1/health`
- `GET /api/v1/matches/live`

The live endpoint reads Nebula Live's database. It does not call the external provider per visitor request.

## Provider synchronization

- Command: `php artisan football:sportscore:fetch` (alias: `football:sportscore:sync`)
- Force a fresh upstream request: `php artisan football:sportscore:fetch --fresh`
- Limit: `php artisan football:sportscore:fetch --limit=20`
- Scheduler: run `php artisan schedule:work` locally, or configure Laravel's scheduler cron entry in production.

The importer uses `provider_entities` to map provider identifiers to Nebula Live's internal IDs. It uses provider IDs when present and a deterministic match fingerprint when a feed row has no ID. Rows missing team names, competition, or kickoff time are skipped rather than creating fabricated data.

## Provider and attribution

The adapter currently targets `https://sportscore.com/api/widget`. The provider documentation describes public JSON endpoints, a free attribution tier, a visible dofollow SportScore attribution link, and edge caching. The API response shape can evolve; validate the actual live response before relying on optional fields. The importer accepts the documented match summary fields and common object/string forms for team and competition values.

The API response includes attribution metadata. The client application must visibly render a link labelled **Powered by SportScore** on every page that displays SportScore data. Review SportScore's current developer terms and obtain written permission for any commercial use or automated database reuse if required by the provider's terms.

## Tests

Run `php artisan test`. Tests use Laravel's in-memory SQLite configuration and fake the external HTTP response; they do not require a live SportScore connection.
