<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListResultsController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'date'],
            'competition_id' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $matches = FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->whereIn('status', ['finished', 'ft', 'completed', 'ended'])
            ->when(
                isset($validated['date']),
                fn ($query) => $query->whereDate('kickoff_at', $validated['date'])
            )
            ->when(
                isset($validated['competition_id']),
                fn ($query) => $query->where('competition_id', $validated['competition_id'])
            )
            ->orderByDesc('kickoff_at')
            ->paginate($validated['per_page'] ?? 30)
            ->withQueryString();

        return MatchResource::collection($matches);
    }
}
