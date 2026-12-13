<?php

namespace App\Domains\Match\Infrastructure\Persistence\Eloquent;

use App\Domains\Club\Infrastructure\Persistence\Eloquent\Club;
use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FootballMatch extends Model
{
    protected $table = 'matches';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kickoff_at' => 'immutable_datetime',
            'provider_updated_at' => 'immutable_datetime',
            'last_synced_at' => 'immutable_datetime',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function homeClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'home_club_id');
    }

    public function awayClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'away_club_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(MatchIncident::class, 'match_id');
    }
}
