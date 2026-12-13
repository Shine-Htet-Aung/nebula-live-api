<?php

namespace App\Domains\DataProvider\Infrastructure\Providers\SportScore;

use Illuminate\Support\ServiceProvider;

class SportScoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SportScoreClient::class);
        $this->app->singleton(SportScoreMatchImporter::class);
    }
}
