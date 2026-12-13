<?php

namespace App\Domains\Match\Domain\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface MatchRepository
{
    public function getLiveMatches(): Collection;
}
