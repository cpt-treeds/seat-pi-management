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
    protected $description = 'Refresh PI prices from Janice, with ESI fallback';

    public function handle(EsiPiClient $esi, JanicePriceProvider $janice): int
    {
        // Always refresh ESI first so adjusted/average prices remain available as fallback.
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
            $this->warn('Janice API key is not configured; ESI prices remain active.');
            return self::SUCCESS;
        }

        $typeIds = MarketPrice::query()->pluck('type_id')->map(fn ($id) => (int) $id)->all();

        try {
            // Include PI types even if ESI has not returned a market-price row for them yet.
            $typeIds = array_merge(
                $typeIds,
                DB::table('seat_pi_types')->pluck('type_id')->map(fn ($id) => (int) $id)->all()
            );

            $janicePrices = $janice->prices($typeIds);
            foreach ($janicePrices as $typeId => $sellPrice) {
                MarketPrice::updateOrCreate(
                    ['type_id' => $typeId],
                    [
                        'average_price' => $sellPrice,
                        'price_updated_at' => now(),
                    ]
                );
            }

            $this->info(sprintf(
                'Prices refreshed: %d item IDs considered; %d Janice prices (market ID %d).',
                count(array_unique($typeIds)),
                count($janicePrices),
                (int) config('seat-pi.janice_market', 115)
            ));
        } catch (Throwable $exception) {
            // Keep the ESI values written above; never expose credentials in console output.
            $this->warn('Janice refresh failed; ESI prices remain active. ' . $exception->getMessage());
        }

        return self::SUCCESS;
    }
}
