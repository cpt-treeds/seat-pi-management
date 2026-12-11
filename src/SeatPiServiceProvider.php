<?php

namespace EveScout\SeatPi;

use EveScout\SeatPi\Console\SyncPiCommand;
use EveScout\SeatPi\Console\RefreshPricesCommand;
use Illuminate\Support\ServiceProvider;

class SeatPiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/seat-pi.php', 'seat-pi');
        $this->app->singleton(Services\EsiPiClient::class);
        $this->app->singleton(Services\DiscordNotifier::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'seat-pi');
        $this->publishes([
            __DIR__ . '/../config/seat-pi.php' => config_path('seat-pi.php'),
        ], 'seat-pi-config');

        if ($this->app->runningInConsole()) {
            $this->commands([SyncPiCommand::class, RefreshPricesCommand::class]);
        }
    }
}
