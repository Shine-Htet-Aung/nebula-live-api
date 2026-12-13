<?php

namespace App\Console\Commands;

use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\Standing\Infrastructure\Persistence\Eloquent\Standing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncSportScoreStandings extends Command
{
    protected $signature = 'sportscore:sync-standings';

    protected $description = 'Synchronize competition standings from SportScore';

    public function handle(SportScoreClient $client): int
    {
        $competitions = Competition::query()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->get();

        $this->info("Found {$competitions->count()} competitions.");

        $synced = 0;
        $failed = 0;
        $totalRows = 0;

        foreach ($competitions as $competition) {
            try {
                $data = $client->getStandings($competition->slug);
                $tables = $data['tables'] ?? [];

                if (!is_array($tables) || empty($tables)) {
                    $this->warn("No standings: {$competition->name}");
                    continue;
                }

                $competitionRows = 0;

                foreach ($tables as $table) {
                    $season = $table['group'] ?? 'Overall';
                    $rows = $table['rows'] ?? [];

                    if (!is_array($rows) || empty($rows)) {
                        continue;
                    }

                    $standings = [];

                    foreach ($rows as $row) {
                        if (empty($row['team'])) {
                            continue;
                        }

                        $standings[] = [
                            'competition_id' => $competition->id,
                            'season' => $season,
                            'position' => (int) ($row['pos'] ?? 0),
                            'team_name' => $row['team'],
                            'team_slug' => $row['team_slug'] ?? null,
                            'team_logo_url' => $row['team_logo'] ?? null,
                            'played' => (int) ($row['p'] ?? 0),
                            'won' => (int) ($row['w'] ?? 0),
                            'drawn' => (int) ($row['d'] ?? 0),
                            'lost' => (int) ($row['l'] ?? 0),
                            'goals_for' => (int) ($row['gf'] ?? 0),
                            'goals_against' => (int) ($row['ga'] ?? 0),
                            'goal_difference' => (int) ($row['gd'] ?? 0),
                            'points' => (int) ($row['pts'] ?? 0),
                            'promotion_name' => $row['promo_name'] ?? null,
                            'promotion_color' => $row['promo_color'] ?? null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (empty($standings)) {
                        continue;
                    }

                    DB::transaction(function () use ($competition, $season, $standings) {
                        Standing::query()
                            ->where('competition_id', $competition->id)
                            ->where('season', $season)
                            ->delete();

                        Standing::query()->insert($standings);
                    });

                    $competitionRows += count($standings);
                }

                if ($competitionRows > 0) {
                    $synced++;
                    $totalRows += $competitionRows;
                    $this->info("Synced {$competition->name}: {$competitionRows} rows.");
                } else {
                    $this->warn("No usable rows: {$competition->name}");
                }
            } catch (\Throwable $exception) {
                $failed++;
                $this->error("Failed {$competition->name}: {$exception->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("Standings sync completed.");
        $this->info("Competitions synced: {$synced}");
        $this->info("Rows stored: {$totalRows}");
        $this->info("Failed competitions: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
