<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Auto-end inactive study sessions heatbeat
// Schedule::command('sessions:auto-end')
//     ->everyFiveMinutes()
//     ->withoutOverlapping(10)
//     ->runInBackground();