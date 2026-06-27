<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hər 30 dəqiqədən bir bütün mənbələrdən vakansiyaları çək
Schedule::command('bot:fetch')->everyThirtyMinutes();

// Hər fetch-dən 5 dəq sonra abunəçilərə göndər (:05 və :35)
Schedule::command('bot:send')->cron('5,35 * * * *');
