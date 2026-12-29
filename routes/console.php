<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('bookings:complete')->dailyAt('00:10')->timezone(config('booking.timezone'));
Schedule::command('bookings:remind')->everyMinute()->withoutOverlapping();