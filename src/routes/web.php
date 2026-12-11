<?php

use EveScout\SeatPi\Http\Controllers\DashboardController;
use EveScout\SeatPi\Http\Controllers\PlanetController;
use EveScout\SeatPi\Http\Controllers\SettingsController;
use EveScout\SeatPi\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('seat-pi')
    ->name('seatpi::')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('can:seat-pi.view')
            ->name('dashboard');

        Route::get('/planets', [PlanetController::class, 'index'])
            ->middleware('can:seat-pi.view')
            ->name('planets');

        Route::get('/settings', [SettingsController::class, 'index'])
            ->middleware('can:seat-pi.settings')
            ->name('settings');

        Route::post('/settings', [SettingsController::class, 'update'])
            ->middleware('can:seat-pi.settings')
            ->name('settings.update');

        Route::post('/stock', [StockController::class, 'store'])
            ->middleware('can:seat-pi.manage')
            ->name('stock.store');
    });
