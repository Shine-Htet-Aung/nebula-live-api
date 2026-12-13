<?php

namespace App\Console\Commands;

use App\Domains\DataProvider\Infrastructure\Persistence\Eloquent\ProviderEntity;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\MatchIncidentImporter;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use App\Domains\Match\Infrastructure\Persistence\Eloquent\FootballMatch;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class SyncSportScoreLiveDetails extends Command
{
    protected $signature = 'sportscore:sync-live-details {--limit=0 : Maximum matches to process (0 = all)}';

    protected $description = 'Synchronize live match details and incidents from SportScore';

    public function handle(
        SportScoreClient $client,
        MatchIncidentImporter $incidentImporter
    ): int {
        $limit = max((int) $this->option('limit'), 0);

        $matches = FootballMatch::query()
            ->whereIn('status', ['live', 'halftime', 'extra_time', 'penalties'])
            ->orderByRaw('last_synced_at IS NOT NULL')
            ->orderBy('last_synced_at')
            ->when($limit > 0, fn ($query) => $query->limit($limit))
            ->get();

        if ($matches->isEmpty()) {
            $this->info('No live matches found.');
            return self::SUCCESS;
        }

        $stats = [
            'processed' => 0,
            'updated' => 0,
            'incidents' => 0,
            'failed' => 0,
        ];

        foreach ($matches as $localMatch) {
            $stats['processed']++;

            try {
                $mapping = ProviderEntity::query()
                    ->where('provider', 'sportscore')
                    ->where('entity_type', 'match')
                    ->where('entity_id', $localMatch->id)
                    ->first();

                if (! $mapping) {
                    $this->warn("Match {$localMatch->id}: no provider mapping.");
                    $stats['failed']++;
                    continue;
                }

                $response = $client->getMatch($mapping->external_id);
                $providerMatch = $response['match'] ?? null;

                if (! is_array($providerMatch)) {
                    throw new \RuntimeException('Invalid provider match response.');
                }

                $updates = [];

                $homeScore = $providerMatch['home_score'] ?? null;
                $awayScore = $providerMatch['away_score'] ?? null;

                if (is_numeric($homeScore)) {
                    $updates['home_score'] = max(0, (int) $homeScore);
                }

                if (is_numeric($awayScore)) {
                    $updates['away_score'] = max(0, (int) $awayScore);
                }

                $rawStatus = $providerMatch['status'] ?? null;

                if (is_string($rawStatus) && trim($rawStatus) !== '') {
                    $updates['status'] = $this->normalizeStatus($rawStatus);
                }

                $minute = $providerMatch['live_minute']
                    ?? $providerMatch['minute']
                    ?? null;

                if (is_numeric($minute) || (
                    is_string($minute) &&
                    preg_match('/\\d+/', $minute, $minuteParts)
                )) {
                    $updates['elapsed_minute'] = max(
                        0,
                        (int) (is_numeric($minute) ? $minute : $minuteParts[0])
                    );
                }

                $period = $providerMatch['period']
                    ?? $providerMatch['status_text']
                    ?? null;

                if (is_string($period) && trim($period) !== '') {
                    $updates['period'] = Str::limit(trim($period), 30, '');
                }

                $updatedAt = $response['updated'] ?? null;

                if (is_string($updatedAt) && $updatedAt !== '') {
                    try {
                        $updates['provider_updated_at'] =
                            CarbonImmutable::parse($updatedAt)->utc();
                    } catch (Throwable) {
                        // Ignore an invalid provider timestamp.
                    }
                }

                $updates['last_synced_at'] = now();

                $localMatch->fill($updates)->save();

                $providerIncidents = $providerMatch['incidents'] ?? [];

                if (is_array($providerIncidents)) {
                    $stats['incidents'] += $incidentImporter->sync(
                        $localMatch,
                        $providerIncidents
                    );
                }

                $stats['updated']++;

                $score = ($localMatch->home_score ?? '-') . '-' .
                    ($localMatch->away_score ?? '-');

                $this->line(
                    "Match {$localMatch->id}: updated ({$score}), " .
                    count(is_array($providerIncidents) ? $providerIncidents : []) .
                    ' provider incidents.'
                );
            } catch (Throwable $exception) {
                report($exception);
                $stats['failed']++;

                $this->error(
                    "Match {$localMatch->id}: {$exception->getMessage()}"
                );
            }
        }

        $this->newLine();
        $this->info('Live detail sync completed.');
        $this->table(
            ['Processed', 'Updated', 'Incidents processed', 'Failed'],
            [[
                $stats['processed'],
                $stats['updated'],
                $stats['incidents'],
                $stats['failed'],
            ]]
        );

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function normalizeStatus(string $status): string
    {
        return match (Str::lower(trim($status))) {
            'live', 'in_progress', 'in-progress', 'playing',
            '1h', '2h', 'first_half', 'second_half' => 'live',

            'halftime', 'half_time', 'ht', 'break' => 'halftime',

            'extra_time', 'extra-time', 'et' => 'extra_time',

            'penalties', 'penalty_shootout', 'pens' => 'penalties',

            'finished', 'full_time', 'ft', 'ended' => 'finished',

            'postponed' => 'postponed',
            'cancelled', 'canceled' => 'cancelled',
            'suspended' => 'suspended',
            'abandoned' => 'abandoned',

            default => 'scheduled',
        };
    }
}
