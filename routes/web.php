<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SubscriberAdminController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\VacancyAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/vacancies', [VacancyAdminController::class, 'index'])->name('vacancies.index');
    Route::get('/vacancies/{vacancy}/open', [VacancyAdminController::class, 'open'])->name('vacancies.open');
    Route::patch('/vacancies/{vacancy}/applied', [VacancyAdminController::class, 'toggleApplied'])->name('vacancies.toggle-applied');
    Route::get('/subscribers', [SubscriberAdminController::class, 'index'])->name('subscribers.index');
});

Route::post('/webhook/telegram', [TelegramWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('telegram.webhook');
