<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Release copies held by pickup windows that have passed. (On hosts without
// a scheduler daemon such as Render Free, listings also expire lazily.)
Schedule::command('reservations:expire')->daily();
