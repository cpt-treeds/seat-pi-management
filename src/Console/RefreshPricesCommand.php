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

        $apiKey = (string) config('seat-pi.janice_api_key', '');
        if ($apiKey === '') {
            $this->warn('Janice API key is not configured; ESI prices remain available.');
            return self::SUCCESS;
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
                $column = $marketName === 'amarr' ? 'janice_amarr_price' : 'janice_jita_price';
                foreach ($prices as $typeId => $sellPrice) {
                    MarketPrice::updateOrCreate(['type_id' => $typeId], [
                        $column => $sellPrice,
                        'price_updated_at' => now(),
                    ]);
                }
                $this->info(sprintf('Janice %s: refreshed %d prices (market ID %d).', ucfirst($marketName), count($prices), $marketId));
            } catch (Throwable $exception) {
                $this->warn("Janice {$marketName} refresh failed; existing prices were kept. " . $exception->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
