<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// BEGIN NOCTURNE_V7_REBUILD_SCHEDULE
// Scheduler opsional. Aktifkan dari .env hanya setelah queue worker disiapkan.
if (config('nocturne.schedule_rebuild', false)) {
    \Illuminate\Support\Facades\Schedule::command('anime:queue-rebuild')
        ->dailyAt('03:00')
        ->timezone(config('nocturne.schedule_timezone', 'Asia/Jakarta'))
        ->withoutOverlapping(30);
}
// END NOCTURNE_V7_REBUILD_SCHEDULE
