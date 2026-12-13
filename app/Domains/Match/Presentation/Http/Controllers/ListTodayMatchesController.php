<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListTodayMatchesController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'date'],
            'competition_id' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $matches = FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->whereDate('kickoff_at', $date)
            ->when(
                isset($validated['competition_id']),
                fn ($query) => $query->where('competition_id', $validated['competition_id'])
            )
            ->orderBy('kickoff_at')
            ->paginate($validated['per_page'] ?? 30)
            ->withQueryString();

        return MatchResource::collection($matches);
    }
}
