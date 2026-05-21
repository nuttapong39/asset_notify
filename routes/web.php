<?php

use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Monitor
Route::prefix('monitor')->name('monitor.')->group(function () {
    Route::get('/',                  [MonitorController::class, 'index'])->name('index');
    Route::post('/resend/{orderId}', [MonitorController::class, 'resend'])->name('resend');
});

// Notification Logs
Route::prefix('logs')->name('logs.')->group(function () {
    Route::get('/', [LogController::class, 'index'])->name('index');
});

// Broadcast
Route::prefix('broadcast')->name('broadcast.')->group(function () {
    Route::get('/',     [BroadcastController::class, 'index'])->name('index');
    Route::post('/send', [BroadcastController::class, 'send'])->name('send');
});

// Settings
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/',             [SettingsController::class, 'index'])->name('index');
    Route::post('/unlock',      [SettingsController::class, 'unlock'])->name('unlock');
    Route::delete('/lock',      [SettingsController::class, 'lock'])->name('lock');
    Route::put('/',             [SettingsController::class, 'update'])->name('update');
    Route::post('/test',        [SettingsController::class, 'testConnection'])->name('test');
    Route::post('/test-moph',   [SettingsController::class, 'testMophAlert'])->name('test-moph');
    Route::post('/test-text',   [SettingsController::class, 'testTextOnly'])->name('test-text');
    Route::post('/test-flex',   [SettingsController::class, 'testFlexOnly'])->name('test-flex');
    Route::post('/test-payload',[SettingsController::class, 'testPayload'])->name('test-payload');
});
