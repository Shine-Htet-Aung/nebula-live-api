<?php

namespace App\Domains\Club\Presentation\Http\Controllers;

use App\Domains\Club\Infrastructure\Persistence\Eloquent\Club;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClubController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'country' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $clubs = Club::query()
            ->withCount(['homeMatches', 'awayMatches'])
            ->when($filters['search'] ?? null, fn ($query, $search) =>
                $query->where('name', 'like', "%{$search}%")
            )
            ->when($filters['country'] ?? null, fn ($query, $country) =>
                $query->where('country', $country)
            )
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 30));

        return response()->json($clubs);
    }

    public function show(int $club): JsonResponse
    {
        $item = Club::query()
            ->withCount(['homeMatches', 'awayMatches'])
            ->findOrFail($club);

        return response()->json([
            'data' => $item,
        ]);
    }

    public function matches(Request $request, int $club): JsonResponse
    {
        Club::query()->findOrFail($club);

        $filters = $request->validate([
            'status' => ['sometimes', 'string', 'max:30'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $matches = FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->where(function ($query) use ($club) {
                $query->where('home_club_id', $club)
                    ->orWhere('away_club_id', $club);
            })
            ->when($filters['status'] ?? null, fn ($query, $status) =>
                $query->where('status', $status)
            )
            ->orderByDesc('kickoff_at')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return MatchResource::collection($matches)->response();
    }
}
