<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowMatchController
{
    public function __invoke(Request $request, int $match): JsonResource
    {
        $footballMatch = FootballMatch::query()
            ->with(['competition', 'homeClub', 'awayClub'])
            ->findOrFail($match);

        return MatchResource::make($footballMatch);
    }
}
