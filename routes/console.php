<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hər 2 saatda vakansiyaları çək və abunəçilərə göndər
// Hər 2 saatda vakansiyaları çək
Schedule::command('bot:fetch')->everyTwoHours();

// Fetch-dən 5 dəq sonra abunəçilərə göndər
Schedule::command('bot:send')->cron('5 */2 * * *');
