<?php

namespace EveScout\SeatPi;

use EveScout\SeatPi\Console\EnrollPiCharactersCommand;
use EveScout\SeatPi\Console\RefreshPricesCommand;
use EveScout\SeatPi\Console\SyncPiCommand;
use EveScout\SeatPi\Database\Seeders\PiScheduleSeeder;
use EveScout\SeatPi\Services\DiscordNotifier;
use EveScout\SeatPi\Services\EsiPiClient;
use EveScout\SeatPi\Services\JanicePriceProvider;
use EveScout\SeatPi\Services\SeatTokenResolver;
use Seat\Services\AbstractSeatPlugin;
use Illuminate\Console\Scheduling\Schedule;

class SeatPiServiceProvider extends AbstractSeatPlugin
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/seat-pi.php', 'seat-pi');
        $this->mergeConfigFrom(__DIR__ . '/Config/package.sidebar.php', 'package.sidebar');

        $this->registerPermissions(__DIR__ . '/Config/Permissions/seat-pi.php', 'seat-pi');
        $this->registerDatabaseSeeders(PiScheduleSeeder::class);

        $this->app->bind(EsiPiClient::class);
        $this->app->bind(SeatTokenResolver::class);
        $this->app->singleton(JanicePriceProvider::class);
        $this->app->singleton(DiscordNotifier::class);
    }

    public function boot(): void
    {
        // Refresh opted-in colony layouts and their ESI production recipes twice per hour.
        // Laravel's scheduler must be invoked by the host every minute (schedule:run).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('seat:pi:sync')
                ->everyThirtyMinutes()
                ->withoutOverlapping();
        });

        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'seat-pi');
        $this->loadTranslationsFrom(__DIR__ . '/resources/lang', 'seat-pi');

        $this->publishes([
            __DIR__ . '/config/seat-pi.php' => config_path('seat-pi.php'),
        ], ['seat-pi-config', 'config', 'seat']);

        if ($this->app->runningInConsole()) {
            $this->commands([
                EnrollPiCharactersCommand::class,
                SyncPiCommand::class,
                RefreshPricesCommand::class,
            ]);
        }
    }

    public function getName(): string
    {
        return 'SeAT PI Management';
    }

    public function getDescription(): ?string
    {
        return 'Planetary Industry management for opted-in SeAT characters.';
    }

    public function getPackageRepositoryUrl(): string
    {
        return 'https://github.com/cpt-treeds/seat-pi-management';
    }

    public function getPackagistPackageName(): string
    {
        return 'seat-pi-management';
    }

    public function getPackagistVendorName(): string
    {
        return 'cpt-treeds';
    }
}
