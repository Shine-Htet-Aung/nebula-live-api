<?php

namespace Tests\Feature;

use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SportScoreSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sportscore_feed_is_imported_and_live_matches_endpoint_returns_it(): void
    {
        Http::fake([
            'sportscore.com/api/widget/matches/*' => Http::response([
                'sport' => 'football',
                'count' => 1,
                'updated' => '2026-12-12T06:00:00Z',
                'matches' => [[
                    'id' => 'test-match-001',
                    'home' => 'Arsenal',
                    'away' => 'Chelsea',
                    'home_score' => 2,
                    'away_score' => 1,
                    'status' => 'live',
                    'competition' => 'Premier League',
                    'time' => '2026-12-12T05:30:00Z',
                ]],
            ], 200),
        ]);

        $this->artisan('football:sportscore:fetch --fresh')->assertExitCode(0);

        $this->assertDatabaseHas('clubs', ['name' => 'Arsenal']);
        $this->assertDatabaseHas('clubs', ['name' => 'Chelsea']);
        $this->assertDatabaseHas('competitions', ['name' => 'Premier League']);
        $this->assertDatabaseHas('provider_entities', [
            'provider' => 'sportscore', 'entity_type' => 'match', 'external_id' => 'test-match-001',
        ]);

        $match = FootballMatch::query()->firstOrFail();
        $this->assertSame('live', $match->status);
        $this->assertSame(2, $match->home_score);
        $this->assertSame(1, $match->away_score);

        $this->getJson('/api/v1/matches/live')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'live')
            ->assertJsonPath('data.0.score.home', 2)
            ->assertJsonPath('data.0.home_club.name', 'Arsenal')
            ->assertJsonPath('meta.source', 'SportScore');
    }

    public function test_sync_updates_existing_match_instead_of_creating_duplicate(): void
    {
        $feed = [
            'matches' => [[
                'id' => 'stable-match', 'home' => 'Liverpool', 'away' => 'Everton',
                'home_score' => 0, 'away_score' => 0, 'status' => 'live',
                'competition' => 'Premier League', 'time' => '2026-12-12T06:00:00Z',
            ]],
        ];

        $importer = app(\App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreMatchImporter::class);
        $importer->import($feed);
        $feed['matches'][0]['home_score'] = 1;
        $importer->import($feed);

        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseHas('matches', ['home_score' => 1]);
    }
}
