# Nebula Live source review and rebuild notes

This rebuild is based on the user-uploaded `nebula-live-api-main.zip` snapshot.

## Original defects addressed

- Duplicate SportScore service provider classes and mismatched filenames/namespaces.
- Duplicate/misplaced Club, Competition, and FootballMatch model copies under `app/Models/Domains`.
- SportScore client was only fetching/saving JSON; no importer populated the existing database.
- SportScore base URL/path joining could drop the `/api/widget` path when endpoint paths started with a leading slash; changed to a directory base URL plus relative endpoint paths.
- `User` lacked Sanctum's `HasApiTokens` trait despite an `auth:sanctum` API route.
- `SPORT_SCORE_URL` had no default in configuration.
- API v1 routes were split across duplicate groups.
- MatchResource directly dereferenced relationships without guarding relationship load state.
- No external provider-to-internal entity mapping existed.
- No provider synchronization scheduler or integration tests existed.
- `.env.example` defaulted to SQLite despite the project's stated MySQL development setup.

## New implementation

- One canonical `SportScoreClient` and one canonical provider service provider.
- `SportScoreMatchImporter` normalizes match summaries and upserts competitions, clubs, matches, and provider mappings transactionally.
- `provider_entities` maps SportScore external identifiers to Nebula internal IDs.
- Match rows store elapsed minute, period, provider update time, and last synchronization time.
- Existing `GET /api/v1/matches/live` continues to query MySQL and now returns source/attribution metadata.
- `football:sportscore:fetch` imports feed data; `football:sportscore:sync` is a separate command alias class. Laravel scheduler is configured for every-minute sync.
- Feature tests fake the provider response and verify persistence + endpoint output.

## Provider payload limitation

The public developer documentation explicitly describes the matches envelope (`sport`, `count`, `matches`, `updated`) and a `MatchSummary[]`, but the public docs do not expose every nested field in the text schema. The mapper supports the documented sample fields (`home`, `away`, `home_score`, `away_score`, `status`, `competition`, `time`) and common scalar/object variants. It intentionally skips incomplete rows. A live provider call could not be executed in this build environment because outbound DNS/network access was unavailable. Therefore, do not treat the live upstream integration as externally verified until you run `php artisan football:sportscore:sync --fresh` in your environment and inspect the results.

## Validation status

- PHP syntax lint: run across all application, migration, route, and test PHP files during packaging.
- Automated PHPUnit integration tests: included, but not executed here because Composer dependencies/vendor are not present in the uploaded source snapshot.
- Live API connectivity: not verified in this environment due unavailable outbound network/DNS.
- MySQL runtime migration: not executed here.

## Environment

No `.env` file or secrets are included. Create your own `.env` from `.env.example` and set credentials locally.
