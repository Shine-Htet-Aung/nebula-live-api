<?php

namespace App\Domains\Match\Infrastructure\Repositories;

use App\Domains\Match\Domain\Contracts\MatchRepository;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Database\Eloquent\Collection;

class EloquentMatchRepository implements MatchRepository
{
    public function getLiveMatches(): Collection
    {
        return FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->whereIn('status', ['live', 'halftime', 'extra_time', 'penalties'])
            ->orderBy('kickoff_at')
            ->get();
    }
}
