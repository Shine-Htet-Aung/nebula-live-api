<?php

namespace App\Console\Commands;

use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreMatchImporter;
use Illuminate\Console\Command;
use Throwable;

class SyncSportScoreFixtures extends Command
{
    protected $signature = 'sportscore:sync-fixtures
        {--date= : Fixture date in YYYY-MM-DD format (UTC)}
        {--limit=50 : Maximum fixtures per status}';

    protected $description = 'Sync live and upcoming football fixtures from SportScore';

    public function handle(
        SportScoreClient $client,
        SportScoreMatchImporter $importer,
    ): int {
        $date = $this->option('date') ?: now('UTC')->toDateString();
        $limit = min(max((int) $this->option('limit'), 1), 100);

        foreach (['live', 'upcoming'] as $status) {
            try {
                $payload = $client->getFixtures($date, $status, $limit, true);
                $stats = $importer->import($payload);

                $this->info(sprintf(
                    '%s: received %d, created %d, updated %d, skipped %d',
                    ucfirst($status),
                    $stats['received'],
                    $stats['created'],
                    $stats['updated'],
                    $stats['skipped'],
                ));
            } catch (Throwable $exception) {
                report($exception);
                $this->error(ucfirst($status) . ' fixtures failed: ' . $exception->getMessage());
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
