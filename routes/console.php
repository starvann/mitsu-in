<?php

use App\Services\Academic\AttendanceSettingsService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:sync-holidays --next')
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping();

Schedule::command('app:auto-alpha')
    ->everyMinute()
    ->when(fn (): bool => app(AttendanceSettingsService::class)->autoAlphaDueNow(now()))
    ->withoutOverlapping()
    ->onOneServer();
