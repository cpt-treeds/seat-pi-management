<?php

namespace EveScout\SeatPi\Console;

use EveScout\SeatPi\Models\MarketPrice;
use EveScout\SeatPi\Services\EsiPiClient;
use EveScout\SeatPi\Services\JanicePriceProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RefreshPricesCommand extends Command
{
    protected $signature = 'seat:pi:prices';
    protected $description = 'Refresh PI prices from Janice Amarr/Jita and ESI';

    public function handle(EsiPiClient $esi, JanicePriceProvider $janice): int
    {
        foreach ($esi->marketPrices() as $row) {
            MarketPrice::updateOrCreate(
                ['type_id' => $row['type_id']],
                [
                    'adjusted_price' => $row['adjusted_price'] ?? null,
                    'average_price' => $row['average_price'] ?? null,
                    'price_updated_at' => now(),
                ]
            );
        }

        $typeIds = MarketPrice::query()->pluck('type_id')->map(fn ($id) => (int) $id)->all();
        $typeIds = array_merge($typeIds, DB::table('seat_pi_types')->pluck('type_id')->map(fn ($id) => (int) $id)->all());
        $typeIds = array_values(array_unique(array_filter($typeIds)));
        $markets = (array) config('seat-pi.janice_markets', ['amarr' => 115, 'jita' => 2]);

        foreach (['amarr', 'jita'] as $marketName) {
            $marketId = (int) ($markets[$marketName] ?? 0);
            if ($marketId <= 0) {
                $this->warn("Janice {$marketName} market ID is not configured.");
                continue;
            }

            try {
                $prices = $janice->prices($typeIds, $marketId);
                foreach (['buy', 'sell'] as $side) {
                    $column = 'janice_' . $marketName . ($side === 'buy' ? '_buy_price' : '_price');
                    foreach ($prices[$side] as $typeId => $price) {
                        MarketPrice::updateOrCreate(['type_id' => $typeId], [
                            $column => $price,
                            'price_updated_at' => now(),
                        ]);
                    }
                    $this->info(sprintf('Janice %s %s: refreshed %d prices.', ucfirst($marketName), $side, count($prices[$side])));
                }
            } catch (Throwable $exception) {
                $this->warn("Janice {$marketName} refresh failed; existing prices were kept. " . $exception->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
