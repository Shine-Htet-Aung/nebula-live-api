<?php

namespace App\Console\Commands;

use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreMatchImporter;
use Illuminate\Console\Command;
use Throwable;

class SyncSportScoreMatches extends Command
{
    protected $signature = 'sportscore:sync-matches
                            {--limit= : Number of matches to retrieve (1-50)}';

    protected $description = 'Synchronize football matches from SportScore into Nebula Live';

    public function handle(
        SportScoreClient $client,
        SportScoreMatchImporter $importer
    ): int {
        $limit = $this->option('limit');

        if ($limit !== null) {
            if (! is_numeric($limit) || (int) $limit < 1 || (int) $limit > 50) {
                $this->error('The limit must be between 1 and 50.');

                return self::FAILURE;
            }

            $limit = (int) $limit;
        }

        $this->info('Starting SportScore synchronization...');

        try {
            $envelope = $client->getMatches($limit, true);
            $stats = $importer->import($envelope);

            $this->newLine();
            $this->info('SportScore synchronization completed.');

            $this->table(
                ['Metric', 'Count'],
                [
                    ['Received', $stats['received']],
                    ['Created', $stats['created']],
                    ['Updated', $stats['updated']],
                    ['Skipped', $stats['skipped']],
                ]
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Synchronization failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
