<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('football:sportscore:fetch --limit=50')
    ->everyMinute()
    ->withoutOverlapping();


// Nebula Live: synchronize football matches every minute.
Schedule::command('sportscore:sync-matches')
    ->everyMinute()
    ->withoutOverlapping();

// Discover today's live and upcoming fixtures every minute.
Schedule::command('sportscore:sync-fixtures --limit=50')
    ->everyMinute()
    ->withoutOverlapping();

// Synchronize live match details and incidents every minute.
Schedule::command('sportscore:sync-live-details')
    ->everyMinute()
    ->withoutOverlapping();

// Synchronize competition standings from SportScore.
Schedule::command('sportscore:sync-standings')
    ->everySixHours()
    ->withoutOverlapping();
