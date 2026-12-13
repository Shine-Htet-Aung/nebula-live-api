<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Http\JsonResponse;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\MatchIncident;

class ShowMatchTimelineController
{
    public function __invoke(string $match): JsonResponse
    {
        $footballMatch = FootballMatch::find($match);

        if (! $footballMatch) {
            return response()->json([
                'message' => 'Match not found.',
            ], 404);
        }

        $incidents = $footballMatch->incidents()
            ->orderByRaw('minute IS NULL')
            ->orderBy('minute')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => [
                'match_id' => $footballMatch->id,
                'events' => $incidents->map(fn (MatchIncident $incident) => [
                    'id' => $incident->id,
                    'minute' => $incident->minute,
                    'type' => $incident->type,
                    'type_id' => $incident->type_id,
                    'side' => $incident->side,
                    'player' => $incident->player,
                    'is_goal' => $incident->is_goal,
                    'score' => [
                        'home' => $incident->home_score,
                        'away' => $incident->away_score,
                    ],
                ])->values(),
            ],
            'meta' => [
                'total_events' => $incidents->count(),
            ],
        ]);
    }
}
