<?php

use App\Providers\AppServiceProvider;
use App\Domains\DataProvider\Infrastructure\Providers\SportScore\SportScoreServiceProvider;

return [
    AppServiceProvider::class,
    SportScoreServiceProvider::class,
];
