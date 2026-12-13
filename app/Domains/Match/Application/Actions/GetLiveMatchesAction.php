<?php

namespace App\Domains\Match\Application\Actions;

use App\Domains\Match\Domain\Contracts\MatchRepository;
use Illuminate\Database\Eloquent\Collection;

class GetLiveMatchesAction
{
    public function __construct(
        private readonly MatchRepository $matches
    ) {}

    public function execute(): Collection
    {
        return $this->matches->getLiveMatches();
    }
}
