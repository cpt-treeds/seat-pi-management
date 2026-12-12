<?php

use EveScout\SeatPi\Http\Controllers\CustomSystemController;
use EveScout\SeatPi\Http\Controllers\DashboardController;
use EveScout\SeatPi\Http\Controllers\PlanetController;
use EveScout\SeatPi\Http\Controllers\PiTemplateController;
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

        Route::post('/planets/{planetId}/launchpads/{pinId}', [PlanetController::class, 'saveLaunchpadNote'])
            ->middleware('can:seat-pi.view')
            ->name('planets.launchpads.save');

        Route::get('/templates', [PiTemplateController::class, 'index'])
            ->middleware('can:seat-pi.view')
            ->name('templates');

        Route::post('/templates', [PiTemplateController::class, 'store'])
            ->middleware('can:seat-pi.manage')
            ->name('templates.store');

        Route::post('/templates/{template}/update', [PiTemplateController::class, 'update'])
            ->middleware('can:seat-pi.manage')
            ->name('templates.update');

        Route::post('/templates/{template}/delete', [PiTemplateController::class, 'destroy'])
            ->middleware('can:seat-pi.manage')
            ->name('templates.destroy');

        Route::get('/systems', [CustomSystemController::class, 'index'])
            ->middleware('can:seat-pi.view')
            ->name('systems');

        Route::post('/systems', [CustomSystemController::class, 'storeSystem'])
            ->middleware('can:seat-pi.manage')
            ->name('systems.store');

        Route::post('/systems/{system}/sync', [CustomSystemController::class, 'syncPlanets'])
            ->middleware('can:seat-pi.manage')
            ->name('systems.sync');

        Route::post('/systems/{system}/delete', [CustomSystemController::class, 'destroySystem'])
            ->middleware('can:seat-pi.manage')
            ->name('systems.destroy');

        Route::post('/systems/planets', [CustomSystemController::class, 'storePlanet'])
            ->middleware('can:seat-pi.manage')
            ->name('systems.planets.store');

        Route::post('/systems/planets/{planet}/delete', [CustomSystemController::class, 'destroyPlanet'])
            ->middleware('can:seat-pi.manage')
            ->name('systems.planets.destroy');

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
