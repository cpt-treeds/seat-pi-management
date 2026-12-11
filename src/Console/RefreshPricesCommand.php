<?php

namespace EveScout\SeatPi\Console;

use EveScout\SeatPi\Models\MarketPrice;
use EveScout\SeatPi\Services\EsiPiClient;
use Illuminate\Console\Command;

class RefreshPricesCommand extends Command
{
    protected $signature = 'seat:pi:prices';
    protected $description = 'Refresh ESI adjusted and average market prices';

    public function handle(EsiPiClient $esi): int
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
        $this->info('Market prices refreshed.');
        return self::SUCCESS;
    }
}
