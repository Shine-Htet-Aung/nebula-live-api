<?php

namespace App\Domains\DataProvider\Infrastructure\Providers\SportScore;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** HTTP client for SportScore's documented public widget API. */
class SportScoreClient
{
    private function request(): PendingRequest
    {
        $configuredBaseUrl = trim((string) config('services.sportscore.base_url'));

        if ($configuredBaseUrl === '') {
            throw new RuntimeException('SPORT_SCORE_URL is not configured.');
        }

        $baseUrl = rtrim($configuredBaseUrl, '/').'/';

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withUserAgent('NebulaLive/1.0 (+https://github.com/Shine-Htet-Aung/nebula-live-api)')
            ->connectTimeout((int) config('services.sportscore.connect_timeout', 5))
            ->timeout((int) config('services.sportscore.timeout', 15))
            ->retry(2, 400, throw: false);
    }

    /** Fetch live and recent football matches. Set $fresh to bypass local cache. */
    public function getMatches(?int $limit = null, bool $fresh = false): array
    {
        $limit = min(max($limit ?? (int) config('services.sportscore.limit', 50), 1), 50);
        $fetch = function () use ($limit): array {
            $response = $this->request()->get('matches/', [
                'sport' => 'football',
                'limit' => $limit,
                'src' => config('services.sportscore.source', 'nebula-live'),
            ]);

            $response->throw();
            $payload = $response->json();

            if (! is_array($payload) || ! isset($payload['matches']) || ! is_array($payload['matches'])) {
                throw new RuntimeException('SportScore matches response did not contain a matches array.');
            }

            return $payload;
        };

        if ($fresh) {
            return $fetch();
        }

        return Cache::remember(
            "sportscore.football.matches.{$limit}",
            now()->addSeconds(max(1, (int) config('services.sportscore.cache_seconds', 60))),
            $fetch,
        );
    }


    /** Fetch football fixtures for a UTC date and status. */
    public function getFixtures(
        string $date,
        string $status,
        ?int $limit = null,
        bool $fresh = false,
    ): array {
        if (! in_array($status, ['live', 'upcoming', 'finished'], true)) {
            throw new \InvalidArgumentException('Invalid SportScore fixture status.');
        }

        $limit = min(max($limit ?? 50, 1), 100);

        $fetch = function () use ($date, $status, $limit): array {
            $baseUrl = rtrim(
                (string) config('services.sportscore.fixtures_base_url'),
                '/'
            ) . '/';

            if ($baseUrl === '/') {
                throw new RuntimeException('SportScore fixtures base URL is not configured.');
            }

            $response = Http::baseUrl($baseUrl)
                ->acceptJson()
                ->withUserAgent('NebulaLive/1.0 (+https://github.com/Shine-Htet-Aung/nebula-live-api)')
                ->connectTimeout((int) config('services.sportscore.connect_timeout', 5))
                ->timeout((int) config('services.sportscore.timeout', 15))
                ->retry(2, 400, throw: false)
                ->get('fixtures/', [
                    'sport' => 'football',
                    'date' => $date,
                    'status' => $status,
                    'limit' => $limit,
                ]);

            $response->throw();
            $payload = $response->json();

            if (! is_array($payload) || ! isset($payload['matches']) || ! is_array($payload['matches'])) {
                throw new RuntimeException('SportScore fixtures response did not contain a matches array.');
            }

            return $payload;
        };

        if ($fresh) {
            return $fetch();
        }

        return Cache::remember(
            "sportscore.football.fixtures.{$date}.{$status}.{$limit}",
            now()->addSeconds(max(1, (int) config('services.sportscore.cache_seconds', 60))),
            $fetch,
        );
    }

    public function getMatch(string $id): array
    {
        return $this->getJson('match/', ['sport' => 'football', 'id' => $id]);
    }

    public function getStandings(string $competitionSlug): array
    {
        return $this->getJson('standings/', ['sport' => 'football', 'slug' => $competitionSlug]);
    }

    public function getTopScorers(string $competitionSlug, int $limit = 20, string $stat = 'goals'): array
    {
        return $this->getJson('topscorers/', [
            'sport' => 'football',
            'slug' => $competitionSlug,
            'limit' => min(max($limit, 1), 50),
            'stat' => in_array($stat, ['goals', 'assists'], true) ? $stat : 'goals',
        ]);
    }

    private function getJson(string $path, array $query): array
    {
        $response = $this->request()->get($path, $query + [
            'src' => config('services.sportscore.source', 'nebula-live'),
        ]);
        $response->throw();
        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException("SportScore returned invalid JSON for {$path}.");
        }

        return $payload;
    }
}
