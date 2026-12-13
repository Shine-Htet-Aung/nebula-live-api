<?php

namespace App\Domains\Club\Infrastructure\Persistence\Eloquent;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    protected $guarded = ['id'];

    public function homeMatches(): HasMany
    {
        return $this->hasMany(FootballMatch::class, 'home_club_id');
    }

    public function awayMatches(): HasMany
    {
        return $this->hasMany(FootballMatch::class, 'away_club_id');
    }
}
