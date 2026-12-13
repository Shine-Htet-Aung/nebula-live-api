<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\DataProvider\Infrastructure\Persistence\Eloquent\ProviderEntity;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\MatchIncidentImporter;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Http\JsonResponse;

class ShowMatchCenterController
{
    public function __invoke(int $match, SportScoreClient $client, MatchIncidentImporter $incidentImporter): JsonResponse
    {
        $localMatch = FootballMatch::query()->find($match);

        if (!$localMatch) {
            return response()->json([
                'message' => 'Match not found.',
            ], 404);
        }

        $mapping = ProviderEntity::query()
            ->where('provider', 'sportscore')
            ->where('entity_type', 'match')
            ->where('entity_id', $localMatch->id)
            ->first();

        if (!$mapping) {
            return response()->json([
                'message' => 'No SportScore mapping exists for this match.',
            ], 409);
        }

        try {
            $response = $client->getMatch($mapping->external_id);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to retrieve match details from the provider.',
            ], 502);
        }

        $providerMatch = $response['match'] ?? null;

        if (!is_array($providerMatch)) {
            return response()->json([
                'message' => 'The provider returned an invalid match response.',
            ], 502);
        }

        $providerIncidents = is_array($providerMatch['incidents'] ?? null)
            ? $providerMatch['incidents']
            : [];

        try {
            $incidentImporter->sync($localMatch, $providerIncidents);
        } catch (\Throwable $exception) {
            report($exception);
        }

        $incidents = $localMatch->incidents()
            ->orderBy('minute')
            ->orderBy('id')
            ->get()
            ->map(fn ($incident) => [
                'id' => $incident->id,
                'minute' => $incident->minute,
                'type' => $incident->type,
                'type_id' => $incident->type_id,
                'side' => $incident->side,
                'player' => $incident->player,
                'is_goal' => $incident->is_goal,
                'home_score' => $incident->home_score,
                'away_score' => $incident->away_score,
            ])
            ->values();

        return response()->json([
            'data' => [
                'id' => $localMatch->id,
                'provider_id' => $mapping->external_id,
                'home' => [
                    'name' => $providerMatch['home'] ?? null,
                    'slug' => $providerMatch['home_slug'] ?? null,
                    'logo' => $providerMatch['home_logo'] ?? null,
                    'score' => isset($providerMatch['home_score'])
                        ? (int) $providerMatch['home_score']
                        : null,
                    'half_time_score' => $providerMatch['home_ht_score'] ?? null,
                ],
                'away' => [
                    'name' => $providerMatch['away'] ?? null,
                    'slug' => $providerMatch['away_slug'] ?? null,
                    'logo' => $providerMatch['away_logo'] ?? null,
                    'score' => isset($providerMatch['away_score'])
                        ? (int) $providerMatch['away_score']
                        : null,
                    'half_time_score' => $providerMatch['away_ht_score'] ?? null,
                ],
                'competition' => [
                    'name' => $providerMatch['competition'] ?? null,
                    'slug' => $providerMatch['competition_slug'] ?? null,
                    'logo' => $providerMatch['competition_logo'] ?? null,
                    'round' => $providerMatch['round'] ?? null,
                ],
                'country' => [
                    'name' => $providerMatch['country'] ?? null,
                    'slug' => $providerMatch['country_slug'] ?? null,
                    'logo' => $providerMatch['country_logo'] ?? null,
                ],
                'status' => $providerMatch['status'] ?? null,
                'status_text' => $providerMatch['status_text'] ?? null,
                'minute' => $providerMatch['live_minute'] ?? null,
                'kickoff_at' => $providerMatch['time'] ?? null,
                'coverage_mlive' => $providerMatch['coverage_mlive'] ?? false,
                'incidents' => $incidents,
                'statistics' => $providerMatch['stats'] ?? [],
                'lineups' => $providerMatch['lineups'] ?? null,
                'tracker' => $providerMatch['tracker'] ?? null,
            ],
            'provider_updated_at' => $response['updated'] ?? null,
        ]);
    }
}
