<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule token cleanup daily at 2 AM
Schedule::command('tokens:cleanup')->dailyAt('02:00');

// Schedule token expiry warnings daily at 10 AM
Schedule::command('tokens:send-expiry-warnings')->dailyAt('10:00');

// Schedule OCR retry for failed jobs every 4 hours
Schedule::command('ocr:retry-failed')->everyFourHours();

// Schedule statistics aggregation daily at 1 AM
Schedule::command('statistics:aggregate')->dailyAt('01:00');

// Schedule backup daily at 3 AM
Schedule::command('backup:run')->dailyAt('03:00');
