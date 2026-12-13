<?php

namespace App\Domains\Competition\Infrastructure\Persistence\Eloquent;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function matches(): HasMany
    {
        return $this->hasMany(FootballMatch::class);
    }
}
