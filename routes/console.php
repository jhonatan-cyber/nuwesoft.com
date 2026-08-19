<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-publish scheduled posts every minute
Schedule::command('posts:publish-scheduled')->everyMinute();

// Process queued jobs (emails, notifications)
// In production, run `php artisan queue:work` as a separate process or supervisor
Schedule::command('queue:work --once --max-time=55')->everyMinute()->withoutOverlapping();
