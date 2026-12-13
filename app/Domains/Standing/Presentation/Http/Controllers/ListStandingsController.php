<?php

namespace App\Domains\Standing\Presentation\Http\Controllers;

use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use App\Domains\Standing\Infrastructure\Persistence\Eloquent\Standing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListStandingsController
{
    public function __invoke(Request $request, string $competition): JsonResponse
    {
        $validated = $request->validate([
            'season' => ['sometimes', 'string', 'max:50'],
        ]);

        $competitionModel = Competition::query()
            ->where('id', $competition)
            ->orWhere('slug', $competition)
            ->firstOrFail();

        $standings = Standing::query()
            ->where('competition_id', $competitionModel->id)
            ->when(
                isset($validated['season']),
                fn ($query) => $query->where('season', $validated['season'])
            )
            ->orderBy('season')
            ->orderBy('position')
            ->get();

        return response()->json([
            'data' => [
                'competition' => [
                    'id' => $competitionModel->id,
                    'name' => $competitionModel->name,
                    'slug' => $competitionModel->slug,
                    'logo_url' => $competitionModel->logo_url,
                ],
                'standings' => $standings->groupBy('season')->map(
                    fn ($rows) => $rows->values()
                ),
            ],
            'meta' => [
                'source' => 'SportScore',
                'attribution' => [
                    'label' => 'Powered by SportScore',
                    'url' => 'https://sportscore.com/',
                    'rel' => 'dofollow',
                ],
            ],
        ]);
    }
}
