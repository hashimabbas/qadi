<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * An unpaid bank transfer holds stock. Hourly is often enough: the
 * window is measured in days, and a cancelled order that lingers an
 * extra few minutes costs nobody anything.
 */
Schedule::command('qadi:expire-orders')->hourly();
