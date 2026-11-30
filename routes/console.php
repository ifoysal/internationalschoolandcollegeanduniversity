<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('reports:run-scheduled')->daily();
\Illuminate\Support\Facades\Schedule::command('webhooks:dispatch')->everyMinute();
\Illuminate\Support\Facades\Schedule::command('payments:expire')->hourly();
