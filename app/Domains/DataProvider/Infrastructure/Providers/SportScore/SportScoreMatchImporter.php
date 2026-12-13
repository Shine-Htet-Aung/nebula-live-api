<?php

namespace App\Domains\DataProvider\Infrastructure\Providers\SportScore;

use App\Domains\Club\Infrastructure\Persistence\Eloquent\Club;
use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use App\Domains\DataProvider\Infrastructure\Persistence\Eloquent\ProviderEntity;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Maps provider summaries into Nebula Live's own database model. */
class SportScoreMatchImporter
{
    /** @return array{received:int,created:int,updated:int,skipped:int} */
    public function import(array $envelope): array
    {
        $rows = $envelope['matches'] ?? null;
        if (! is_array($rows)) {
            throw new \InvalidArgumentException('Expected SportScore envelope with a matches array.');
        }

        $stats = ['received' => count($rows), 'created' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                $stats['skipped']++;
                continue;
            }

            try {
                $normalized = $this->normalize($row);
                if ($normalized === null) {
                    $stats['skipped']++;
                    continue;
                }

                DB::transaction(function () use ($normalized, &$stats): void {
                    $competition = $this->resolveCompetition($normalized['competition']);
                    $homeClub = $this->resolveClub($normalized['home']);
                    $awayClub = $this->resolveClub($normalized['away']);

                    if ($homeClub->is($awayClub)) {
                        $stats['skipped']++;
                        return;
                    }

                    $mapping = ProviderEntity::query()
                        ->where('provider', 'sportscore')
                        ->where('entity_type', 'match')
                        ->where('external_id', $normalized['external_id'])
                        ->first();

                    // Migrate previously imported fingerprint mappings to real provider IDs.
                    if (! $mapping && ! empty($normalized['legacy_external_id'])) {
                        $mapping = ProviderEntity::query()
                            ->where('provider', 'sportscore')
                            ->where('entity_type', 'match')
                            ->where('external_id', $normalized['legacy_external_id'])
                            ->first();
                    }

                    $match = $mapping
                        ? FootballMatch::query()->find($mapping->entity_id)
                        : null;

                    $created = $match === null;
                    $match ??= new FootballMatch();
                    $match->fill([
                        'competition_id' => $competition->id,
                        'home_club_id' => $homeClub->id,
                        'away_club_id' => $awayClub->id,
                        'kickoff_at' => $normalized['kickoff_at'],
                        'status' => $normalized['status'],
                        'home_score' => $normalized['home_score'],
                        'away_score' => $normalized['away_score'],
                        'venue' => $normalized['venue'],
                        'elapsed_minute' => $normalized['elapsed_minute'],
                        'period' => $normalized['period'],
                        'provider_updated_at' => $normalized['provider_updated_at'],
                        'last_synced_at' => now(),
                    ]);
                    $match->save();

                    // Remove obsolete fingerprint/ID mappings for this local match.
                    ProviderEntity::query()
                        ->where('provider', 'sportscore')
                        ->where('entity_type', 'match')
                        ->where('entity_id', $match->id)
                        ->where('external_id', '!=', $normalized['external_id'])
                        ->delete();

                    ProviderEntity::query()->updateOrCreate(
                        [
                            'provider' => 'sportscore',
                            'entity_type' => 'match',
                            'external_id' => $normalized['external_id'],
                        ],
                        [
                            'entity_id' => $match->id,
                            'external_slug' => $normalized['external_slug'],
                            'metadata' => ['provider' => 'SportScore'],
                        ],
                    );

                    $stats[$created ? 'created' : 'updated']++;
                });
            } catch (Throwable $exception) {
                report($exception);
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    private function normalize(array $row): ?array
    {
        $home = $this->teamData($row, ['home', 'home_team', 'homeTeam', 'team_home'], ['home_name', 'homeName']);
        $away = $this->teamData($row, ['away', 'away_team', 'awayTeam', 'team_away'], ['away_name', 'awayName']);
        $competition = $this->namedEntity($row['competition'] ?? $row['league'] ?? $row['tournament'] ?? null);
        $time = $row['time'] ?? $row['kickoff_at'] ?? $row['kickoff'] ?? $row['start_time'] ?? $row['date'] ?? null;

        if (! $home || ! $away || ! $competition || ! is_string($time) || trim($time) === '') {
            return null;
        }

        try {
            $kickoff = CarbonImmutable::parse($time)->utc();
        } catch (Throwable) {
            return null;
        }

        $matchUrl = $this->firstScalar($row, ['url', 'match_url']);
        $urlPath = $matchUrl ? (string) parse_url($matchUrl, PHP_URL_PATH) : '';
        $urlSegments = array_values(array_filter(explode('/', trim($urlPath, '/'))));
        $urlMatchId = $urlSegments !== [] ? end($urlSegments) : null;

        $externalId = $this->firstScalar($row, [
            'id', 'match_id', 'fixture_id', 'event_id', 'slug',
        ]) ?? $urlMatchId;

        $externalSlug = $this->firstScalar($row, ['slug', 'match_slug']);

        // Preserve the previous fingerprint so existing local records can be migrated.
        $legacyExternalId = 'fingerprint:'.hash('sha256', implode('|', [
            Str::lower($competition['name']),
            Str::lower($home['name']),
            Str::lower($away['name']),
            $kickoff->toIso8601String(),
        ]));

        if ($externalId === null) {
            $externalId = $legacyExternalId;
        }

        $score = is_array($row['score'] ?? null) ? $row['score'] : [];
        $homeScore = $this->numericOrNull($row['home_score'] ?? $row['homeScore'] ?? $score['home'] ?? null);
        $awayScore = $this->numericOrNull($row['away_score'] ?? $row['awayScore'] ?? $score['away'] ?? null);
        $statusRaw = Str::lower((string) ($row['status'] ?? 'scheduled'));

        return [
            'external_id' => (string) $externalId,
            'legacy_external_id' => $legacyExternalId,
            'external_slug' => $externalSlug,
            'home' => $home,
            'away' => $away,
            'competition' => $competition,
            'kickoff_at' => $kickoff,
            'status' => $this->normalizeStatus($statusRaw),
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'venue' => $this->venueName($row['venue'] ?? null),
            'elapsed_minute' => $this->numericOrNull($row['minute'] ?? $row['elapsed'] ?? $row['elapsed_minute'] ?? null),
            'period' => isset($row['period']) ? Str::limit((string) $row['period'], 30, '') : null,
            'provider_updated_at' => $this->dateOrNull($row['updated'] ?? $row['updated_at'] ?? null),
        ];
    }

    private function teamData(array $row, array $objectKeys, array $nameKeys): ?array
    {
        foreach ($objectKeys as $key) {
            if (array_key_exists($key, $row)) {
                $entity = $this->namedEntity($row[$key]);
                if ($entity) return $entity;
            }
        }
        foreach ($nameKeys as $key) {
            if (isset($row[$key]) && is_scalar($row[$key]) && trim((string) $row[$key]) !== '') {
                return ['name' => trim((string) $row[$key]), 'external_id' => null, 'slug' => null, 'country' => null, 'logo_url' => null];
            }
        }
        return null;
    }

    private function namedEntity(mixed $value): ?array
    {
        if (is_string($value) && trim($value) !== '') {
            return ['name' => trim($value), 'external_id' => null, 'slug' => null, 'country' => null, 'logo_url' => null];
        }
        if (! is_array($value)) return null;

        $name = $this->firstScalar($value, ['name', 'title', 'short_name', 'display_name']);
        if ($name === null) return null;

        return [
            'name' => $name,
            'external_id' => $this->firstScalar($value, ['id', 'team_id', 'competition_id', 'league_id']),
            'slug' => $this->firstScalar($value, ['slug']),
            'country' => $this->firstScalar($value, ['country', 'country_name']),
            'logo_url' => $this->firstScalar($value, ['logo_url', 'logo', 'image', 'crest', 'badge']),
        ];
    }

    private function resolveCompetition(array $data): Competition
    {
        $externalId = (string) ($data['external_id'] ?? 'name:'.Str::slug($data['name']));
        $mapped = $this->mappedEntity('competition', $externalId);
        if ($mapped instanceof Competition) return $this->updateCompetition($mapped, $data);

        $slug = $this->uniqueSlug(Competition::class, $data['slug'] ?: $data['name'], $externalId);
        $model = Competition::query()->firstOrCreate(['slug' => $slug], [
            'name' => $data['name'], 'country' => $data['country'], 'logo_url' => $data['logo_url'], 'is_active' => true,
        ]);
        $this->saveMapping('competition', $externalId, $model->id, $data['slug']);
        return $model;
    }

    private function updateCompetition(Competition $model, array $data): Competition
    {
        $model->fill(['name' => $data['name'], 'country' => $data['country'], 'logo_url' => $data['logo_url'], 'is_active' => true])->save();
        return $model;
    }

    private function resolveClub(array $data): Club
    {
        $externalId = (string) ($data['external_id'] ?? 'name:'.Str::slug($data['name']));
        $mapped = $this->mappedEntity('club', $externalId);
        if ($mapped instanceof Club) {
            $mapped->fill(['name' => $data['name'], 'country' => $data['country'], 'logo_url' => $data['logo_url']])->save();
            return $mapped;
        }

        $slug = $this->uniqueSlug(Club::class, $data['slug'] ?: $data['name'], $externalId);
        $model = Club::query()->firstOrCreate(['slug' => $slug], [
            'name' => $data['name'], 'country' => $data['country'], 'logo_url' => $data['logo_url'],
        ]);
        $this->saveMapping('club', $externalId, $model->id, $data['slug']);
        return $model;
    }

    private function mappedEntity(string $type, string $externalId): Competition|Club|null
    {
        $mapping = ProviderEntity::query()->where('provider', 'sportscore')
            ->where('entity_type', $type)->where('external_id', $externalId)->first();
        if (! $mapping) return null;
        return $type === 'club' ? Club::query()->find($mapping->entity_id) : Competition::query()->find($mapping->entity_id);
    }

    private function saveMapping(string $type, string $externalId, int $entityId, ?string $slug): void
    {
        ProviderEntity::query()->updateOrCreate(
            ['provider' => 'sportscore', 'entity_type' => $type, 'external_id' => $externalId],
            ['entity_id' => $entityId, 'external_slug' => $slug],
        );
    }

    private function uniqueSlug(string $modelClass, string $source, string $externalId): string
    {
        $base = Str::slug($source) ?: Str::slug($externalId);
        $existing = $modelClass::query()->where('slug', $base)->first();
        if ($existing) return $base.'-'.substr(hash('sha256', $externalId), 0, 8);
        return $base;
    }

    private function normalizeStatus(string $status): string
    {
        return match ($status) {
            'live', 'in_progress', 'in-progress', 'playing', '1h', '2h', 'first_half', 'second_half' => 'live',
            'halftime', 'half_time', 'ht', 'break' => 'halftime',
            'extra_time', 'extra-time', 'et' => 'extra_time',
            'penalties', 'penalty_shootout', 'pens' => 'penalties',
            'finished', 'full_time', 'ft', 'ended' => 'finished',
            'postponed' => 'postponed',
            'cancelled', 'canceled' => 'cancelled',
            'suspended' => 'suspended',
            'abandoned' => 'abandoned',
            default => 'scheduled',
        };
    }

    private function firstScalar(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_scalar($data[$key]) && trim((string) $data[$key]) !== '') {
                return trim((string) $data[$key]);
            }
        }
        return null;
    }

    private function numericOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    private function venueName(mixed $value): ?string
    {
        if (is_string($value)) return $value !== '' ? Str::limit($value, 255, '') : null;
        if (is_array($value)) return $this->firstScalar($value, ['name', 'title']);
        return null;
    }

    private function dateOrNull(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') return null;
        try { return CarbonImmutable::parse($value)->utc(); } catch (Throwable) { return null; }
    }
}
