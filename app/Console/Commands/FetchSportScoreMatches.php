<?php

namespace App\Console\Commands;

use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreMatchImporter;
use Illuminate\Console\Command;
use Throwable;

class FetchSportScoreMatches extends Command
{
    protected $signature = 'football:sportscore:fetch {--limit=50 : Maximum matches to fetch (1-50)} {--fresh : Bypass the local response cache}';


    protected $description = 'Synchronize real football matches from SportScore into Nebula Live';

    public function handle(SportScoreClient $client, SportScoreMatchImporter $importer): int
    {
        try {
            $limit = min(max((int) $this->option('limit'), 1), 50);
            $payload = $client->getMatches($limit, (bool) $this->option('fresh'));
            $stats = $importer->import($payload);

            $this->info('SportScore synchronization completed.');
            $this->table(['Received', 'Created', 'Updated', 'Skipped'], [[
                $stats['received'], $stats['created'], $stats['updated'], $stats['skipped'],
            ]]);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('SportScore synchronization failed: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
