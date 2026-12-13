<?php

namespace App\Providers;

use App\Domains\Match\Domain\Contracts\MatchRepository;
use App\Domains\Match\Infrastructure\Repositories\EloquentMatchRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MatchRepository::class, EloquentMatchRepository::class);
    }

    public function boot(): void
    {
        // Application-wide bootstrapping belongs here.
    }
}
