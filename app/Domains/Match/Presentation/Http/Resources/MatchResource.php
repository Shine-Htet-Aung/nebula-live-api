<?php

namespace App\Domains\Match\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kickoff_at' => $this->kickoff_at?->toIso8601String(),
            'status' => $this->status,
            'elapsed_minute' => $this->elapsed_minute,
            'period' => $this->period,
            'score' => ['home' => $this->home_score, 'away' => $this->away_score],
            'venue' => $this->venue,
            'competition' => $this->whenLoaded('competition', fn () => [
                'id' => $this->competition?->id,
                'name' => $this->competition?->name,
                'logo_url' => $this->competition?->logo_url,
            ]),
            'home_club' => $this->whenLoaded('homeClub', fn () => [
                'id' => $this->homeClub?->id,
                'name' => $this->homeClub?->name,
                'logo_url' => $this->homeClub?->logo_url,
            ]),
            'away_club' => $this->whenLoaded('awayClub', fn () => [
                'id' => $this->awayClub?->id,
                'name' => $this->awayClub?->name,
                'logo_url' => $this->awayClub?->logo_url,
            ]),
        ];
    }
}
