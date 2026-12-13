<?php

use App\Domains\Club\Presentation\Http\Controllers\ClubController;

use App\Domains\Competition\Presentation\Http\Controllers\CompetitionController;

use App\Domains\Match\Presentation\Http\Controllers\ListLiveMatchesController;
use App\Domains\Match\Presentation\Http\Controllers\ListTodayMatchesController;
use App\Domains\Match\Presentation\Http\Controllers\ListUpcomingMatchesController;
use App\Domains\Match\Presentation\Http\Controllers\ShowMatchController;
use App\Domains\Match\Presentation\Http\Controllers\ShowMatchTimelineController;
use App\Domains\Match\Presentation\Http\Controllers\ShowMatchCenterController;
use App\Shared\Presentation\Http\Controllers\HealthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Domains\Standing\Presentation\Http\Controllers\ListStandingsController;
use App\Domains\Match\Presentation\Http\Controllers\ListResultsController;
use App\Domains\Match\Presentation\Http\Controllers\SearchMatchesController;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');

    Route::prefix('matches')->name('matches.')->group(function (): void {
        Route::get('/live', ListLiveMatchesController::class)->name('live');
        Route::get('/results', ListResultsController::class)->name('results');
        Route::get('/search', SearchMatchesController::class)->name('search');
        Route::get('/upcoming', ListUpcomingMatchesController::class)->name('upcoming');
        Route::get('/{match}/center', ShowMatchCenterController::class)
            ->whereNumber('match')
            ->name('center');

        Route::get('/{match}/timeline', ShowMatchTimelineController::class)
            ->whereNumber('match')
            ->name('timeline');

        Route::get('/{match}', ShowMatchController::class)
            ->whereNumber('match')
            ->name('show');
    });


    Route::prefix('competitions')->name('competitions.')->group(function (): void {
        Route::get('/', [CompetitionController::class, 'index'])->name('index');
        Route::get('/{competition}', [CompetitionController::class, 'show'])
            ->whereNumber('competition')->name('show');
        Route::get('/{competition}/standings', ListStandingsController::class)->name('standings');
        Route::get('/{competition}/top-scorers', [CompetitionController::class, 'topScorers'])
            ->whereNumber('competition')->name('top-scorers');
        Route::get('/{competition}/top-assists', [CompetitionController::class, 'topAssists'])
            ->whereNumber('competition')->name('top-assists');
    });


    Route::prefix('clubs')->name('clubs.')->group(function (): void {
        Route::get('/', [ClubController::class, 'index'])->name('index');
        Route::get('/{club}', [ClubController::class, 'show'])
            ->whereNumber('club')->name('show');
        Route::get('/{club}/matches', [ClubController::class, 'matches'])
            ->whereNumber('club')->name('matches');
    });

    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    })->name('user');
});
