<?php

namespace App\Domains\DataProvider\Infrastructure\Providers\SportScore;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Support\Facades\DB;

class MatchIncidentImporter
{
    /**
     * Persist provider incidents without creating duplicates.
     */
    public function sync(FootballMatch $match, array $incidents): int
    {
        $processed = 0;

        DB::transaction(function () use ($match, $incidents, &$processed): void {
            foreach ($incidents as $index => $incident) {
                if (!is_array($incident)) {
                    continue;
                }

                $normalized = [
                    'minute' => is_numeric($incident['time'] ?? null)
                        ? max(0, (int) $incident['time'])
                        : null,

                    'type' => isset($incident['type'])
                        ? mb_substr((string) $incident['type'], 0, 100)
                        : null,

                    'type_id' => isset($incident['type_id'])
                        ? (string) $incident['type_id']
                        : null,

                    'side' => isset($incident['side'])
                        ? mb_substr((string) $incident['side'], 0, 20)
                        : null,

                    'player' => isset($incident['player'])
                        ? mb_substr((string) $incident['player'], 0, 255)
                        : null,

                    'is_goal' => (bool) ($incident['is_goal'] ?? false),

                    'home_score' => is_numeric($incident['home_score'] ?? null)
                        ? max(0, (int) $incident['home_score'])
                        : null,

                    'away_score' => is_numeric($incident['away_score'] ?? null)
                        ? max(0, (int) $incident['away_score'])
                        : null,
                ];

                // Prefer a provider event identifier if one becomes available.
                $providerId = $incident['id']
                    ?? $incident['event_id']
                    ?? null;

                $identity = $providerId !== null
                    ? ['provider_id' => (string) $providerId]
                    : ['event' => $normalized, 'position' => $index];

                $eventKey = hash(
                    'sha256',
                    json_encode($identity, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );

                MatchIncident::class; // Keep this importer independent of controller code.

                \App\Domains\Match\Infrastructure\Persistence\Eloquent\MatchIncident::query()
                    ->updateOrCreate(
                        [
                            'match_id' => $match->id,
                            'provider' => 'sportscore',
                            'event_key' => $eventKey,
                        ],
                        $normalized + [
                            'payload' => $incident,
                        ],
                    );

                $processed++;
            }
        });

        return $processed;
    }
}
