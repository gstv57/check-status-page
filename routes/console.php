<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('monitors:dispatch-due')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('monitoring:prune-history')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->when(fn (): bool => config('monitoring.history_retention_days') > 0);
