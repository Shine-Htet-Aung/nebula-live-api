# Nebula Live code review

## Fixed in this patch

- Moved Club, Competition and FootballMatch Eloquent models from `app/Models/Domains/...` to `app/Domains/...`, matching their declared namespaces and the `App\\` PSR-4 mapping.
- Renamed `ClientSportScore.php` to `SportScoreClient.php` and `SportScore.php` to `SportScoreServiceProvider.php` so PSR-4 class discovery works.
- Registered the provider class that now exists at its expected path.
- Added a default SportScore base URL and configurable timeout/cache duration.
- Expanded the HTTP client to the documented matches, match detail, standings and top-scorers endpoints; added response validation, timeout, retry and 60-second cache for match lists.
- Updated the fetch command to validate and store the documented `matches` envelope.
- Consolidated API v1 routes and made resource relationship output conditional on eager-loaded relations.

## Still required before calling this a complete real-data integration

1. Inspect a real response from `GET https://sportscore.com/api/widget/matches/?sport=football&limit=10` in the user's runtime.
2. Confirm exact stable provider identifiers and nested field names for match, competition, and teams. The public endpoint reference documents the envelope but not all `MatchSummary` fields.
3. Add a provider-entity mapping table with unique `(provider, entity_type, external_id)` keys.
4. Implement an idempotent importer/upserter for competitions, clubs and matches, with explicit status mapping and UTC date parsing.
5. Add scheduled/queued synchronization, stale-data handling, provider health/last-success metadata, and tests using recorded provider fixtures.
6. Add attribution in the client-facing UI if SportScore's attribution tier is used.

Do not invent external IDs from names or silently map unknown statuses. Do not truncate provider data on failed syncs.

## Licensing caution

SportScore's developer page advertises a no-key attribution tier and asks for a visible dofollow attribution link. Its general Terms of Use also contain restrictions on commercial use and database extraction. Confirm with SportScore that the intended app use and server-side persistence/redisplay are permitted before launching commercially. See https://sportscore.com/developers/ and https://sportscore.com/terms/.
