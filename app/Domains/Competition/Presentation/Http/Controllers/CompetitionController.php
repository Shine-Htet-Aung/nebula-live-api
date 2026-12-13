<?php

namespace App\Domains\Competition\Presentation\Http\Controllers;

use App\Domains\Competition\Infrastructure\Persistence\Eloquent\Competition;
use App\Domains\DataProvider\Infrastructure\Persistence\Eloquent\ProviderEntity;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class CompetitionController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'country' => ['sometimes', 'string', 'max:100'],
            'type' => ['sometimes', 'string', 'max:100'],
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $competitions = Competition::query()
            ->where('is_active', true)
            ->withCount('matches')
            ->when($filters['country'] ?? null, fn ($query, $country) => $query->where('country', $country))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 30));

        return response()->json($competitions);
    }

    public function show(int $competition): JsonResponse
    {
        $item = Competition::query()
            ->withCount('matches')
            ->findOrFail($competition);

        return response()->json(['data' => $item]);
    }

    public function standings(int $competition, SportScoreClient $client): JsonResponse
    {
        $item = Competition::query()->findOrFail($competition);
        $slug = $this->providerSlug($item);

        if (! $slug) {
            return $this->providerMappingError();
        }

        try {
            $data = Cache::remember(
                "sportscore.competition.{$item->id}.standings",
                now()->addSeconds(60),
                fn () => $client->getStandings($slug)
            );

            return response()->json([
                'competition' => $item,
                'data' => $data,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return $this->providerError();
        }
    }

    public function topScorers(Request $request, int $competition, SportScoreClient $client): JsonResponse
    {
        $filters = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        return $this->playerStatistics(
            $competition,
            $client,
            (int) ($filters['limit'] ?? 20),
            'goals'
        );
    }

    public function topAssists(Request $request, int $competition, SportScoreClient $client): JsonResponse
    {
        $filters = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        return $this->playerStatistics(
            $competition,
            $client,
            (int) ($filters['limit'] ?? 20),
            'assists'
        );
    }

    private function playerStatistics(
        int $competitionId,
        SportScoreClient $client,
        int $limit,
        string $stat
    ): JsonResponse {
        $item = Competition::query()->findOrFail($competitionId);
        $slug = $this->providerSlug($item);

        if (! $slug) {
            return $this->providerMappingError();
        }

        try {
            $data = Cache::remember(
                "sportscore.competition.{$item->id}.{$stat}.{$limit}",
                now()->addSeconds(60),
                fn () => $client->getTopScorers($slug, $limit, $stat)
            );

            return response()->json([
                'competition' => $item,
                'stat' => $stat,
                'data' => $data,
                'meta' => $this->attributionMeta(true),
            ]);
        } catch (RequestException $exception) {
            if (
                $exception->response->status() === 404 &&
                str_contains($exception->response->body(), 'No player stats data')
            ) {
                return response()->json([
                    'competition' => $item,
                    'stat' => $stat,
                    'data' => [],
                    'meta' => $this->attributionMeta(false),
                ]);
            }

            report($exception);

            return $this->providerError();
        } catch (Throwable $exception) {
            report($exception);

            return $this->providerError();
        }
    }

    private function providerSlug(Competition $competition): ?string
    {
        $slug = ProviderEntity::query()
            ->where('provider', 'sportscore')
            ->where('entity_type', 'competition')
            ->where('entity_id', $competition->id)
            ->value('external_slug');

        if (is_string($slug) && trim($slug) !== '') {
            return trim($slug);
        }

        $localSlug = $competition->slug;

        return is_string($localSlug) && trim($localSlug) !== ''
            ? trim($localSlug)
            : null;
    }

    private function attributionMeta(bool $available): array
    {
        return [
            'available' => $available,
            'message' => $available
                ? null
                : 'No player statistics available for this competition.',
            'source' => 'SportScore',
            'attribution' => [
                'label' => 'Powered by SportScore',
                'url' => 'https://sportscore.com/',
                'rel' => 'dofollow',
            ],
        ];
    }

    private function providerMappingError(): JsonResponse
    {
        return response()->json([
            'message' => 'This competition does not have a SportScore competition slug mapping yet.',
        ], 409);
    }

    private function providerError(): JsonResponse
    {
        return response()->json([
            'message' => 'The football data provider is temporarily unavailable.',
        ], 502);
    }
}
