<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchMatchesController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'status' => ['sometimes', 'string', 'in:live,halftime,extra_time,penalties,scheduled,finished'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $search = trim($validated['q']);

        $matches = FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->where(function ($query) use ($search) {
                $query->whereHas('homeClub', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('awayClub', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('competition', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where('status', $validated['status'])
            )
            ->orderByDesc('kickoff_at')
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return MatchResource::collection($matches);
    }
}
