<?php

use App\Jobs\SendMeetingReminder24h;
use App\Jobs\SendMeetingReminder1h;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Planifier les rappels de réunion
Schedule::job(new SendMeetingReminder24h())
    ->everyMinute()
    ->name('send-meeting-reminder-24h')
    ->withoutOverlapping();

Schedule::job(new SendMeetingReminder1h())
    ->everyMinute()
    ->name('send-meeting-reminder-1h')
    ->withoutOverlapping();
