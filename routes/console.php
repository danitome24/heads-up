<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Start maintenances at their scheduled start; a start missed while the scheduler was down is caught up.
Schedule::command('app:start-due-maintenances')->everyMinute()->withoutOverlapping();
