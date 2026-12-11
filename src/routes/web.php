<?php

use EveScout\SeatPi\Http\Controllers\DashboardController;
use EveScout\SeatPi\Http\Controllers\PlanetController;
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

        Route::post('/stock', [StockController::class, 'store'])
            ->middleware('can:seat-pi.manage')
            ->name('stock.store');
    });
