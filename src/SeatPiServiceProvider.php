<?php

namespace EveScout\\SeatPi;

use EveScout\\SeatPi\\Console\\EnrollPiCharactersCommand;
use EveScout\\SeatPi\\Console\\RefreshPricesCommand;
use EveScout\\SeatPi\\Console\\SyncPiCommand;
use EveScout\\SeatPi\\Services\\DiscordNotifier;
use EveScout\\SeatPi\\Services\\EsiPiClient;
use EveScout\\SeatPi\\Services\\SeatTokenResolver;
use Illuminate\\Support\\ServiceProvider;

class SeatPiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/seat-pi.php', 'seat-pi');

        $this->app->singleton(EsiPiClient::class);
        $this->app->singleton(DiscordNotifier::class);
        $this->app->singleton(SeatTokenResolver::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'seat-pi');

        $this->publishes([
            __DIR__ . '/config/seat-pi.php' => config_path('seat-pi.php'),
        ], 'seat-pi-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                EnrollPiCharactersCommand::class,
                SyncPiCommand::class,
                RefreshPricesCommand::class,
            ]);
        }
    }
}
