<?php

namespace App\Domains\Match\Presentation\Http\Controllers;

use App\Domains\Match\Application\Actions\GetLiveMatchesAction;
use App\Domains\Match\Presentation\Http\Resources\MatchResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListLiveMatchesController
{
    public function __invoke(GetLiveMatchesAction $action): AnonymousResourceCollection
    {
        return MatchResource::collection($action->execute())->additional([
            'meta' => [
                'source' => 'SportScore',
                'attribution' => [
                    'label' => 'Powered by SportScore',
                    'url' => 'https://sportscore.com/',
                    'rel' => 'dofollow',
                ],
            ],
        ]);
    }
}
