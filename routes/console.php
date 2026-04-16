<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule error logs cleanup daily at 2 AM
Schedule::command('error-logs:cleanup --days=30')
    ->dailyAt('02:00')
    ->description('Cleanup old error logs from database');
