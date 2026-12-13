<?php

namespace App\Domains\Standing\Infrastructure\Persistence\Eloquent;

use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Standing extends Model
{
    protected $fillable = [
        'competition_id',
        'season',
        'position',
        'team_name',
        'team_slug',
        'team_logo_url',
        'played',
        'won',
        'drawn',
        'lost',
        'goals_for',
        'goals_against',
        'goal_difference',
        'points',
        'promotion_name',
        'promotion_color',
    ];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }
}
