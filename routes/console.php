<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
*/

// Batch auto-release expired reservations every minute with gateway verification
Schedule::command('app:release-expired-reservations')->everyMinute()->withoutOverlapping();

Schedule::command('pakasir:expire-transactions')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('tripay:reconcile-transactions')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('seller:evaluate-badges')->daily()->withoutOverlapping();
Schedule::command('seller:enforce-telegram')->daily()->withoutOverlapping();
Schedule::command('laporan:check-sla')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('event:process-notifications')->everyFiveMinutes()->withoutOverlapping();
