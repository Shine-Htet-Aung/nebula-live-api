<?php

namespace App\Domains\Match\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchIncident extends Model
{
    protected $table = 'match_incidents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_goal' => 'boolean',
            'payload' => 'array',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(FootballMatch::class, 'match_id');
    }
}
