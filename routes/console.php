<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled RITME in-app reminders (deduplicated per user & date/month)
Schedule::command('ritme:send-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('ritme:send-reminders')->dailyAt('18:00')->withoutOverlapping();
