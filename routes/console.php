<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| Run by `php artisan schedule:work` under Supervisor (deploy/supervisor/scheduler.conf),
| or a cron entry calling `php artisan schedule:run` every minute. onOneServer() keeps each
| task to a single server when several run the scheduler (needs a shared cache, e.g. Redis).
|
*/

// Queue metrics for the Horizon dashboard graphs. Horizon only runs on the Redis queue.
Schedule::command('horizon:snapshot')
    ->everyFiveMinutes()
    ->when(fn (): bool => config('queue.default') === 'redis')
    ->onOneServer();

// Keep failed jobs for a week to investigate, then drop them.
Schedule::command('queue:prune-failed', ['--hours' => 168])
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();

// Finished and cancelled job batches.
Schedule::command('queue:prune-batches', ['--hours' => 48, '--unfinished' => 168])
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();

// Sanctum tokens that expired more than a day ago.
Schedule::command('sanctum:prune-expired', ['--hours' => 24])
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();
