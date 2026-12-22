<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Example built-in command
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('trips:update-scheduled-status')->everyMinute();

Schedule::command('sugar-market-prices:sync')
    ->everyMinute()
    ->onOneServer()
    ->withoutOverlapping();