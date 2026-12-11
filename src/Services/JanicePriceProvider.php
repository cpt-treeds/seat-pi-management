<?php

namespace EveScout\SeatPi\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class JanicePriceProvider
{
    private const API_URL = 'https://janice.e-351.com/api/rest/v2/pricer';

    /**
     * Fetch Janice's five-day median sell prices for EVE type IDs.
     *
     * @return array<int, float> Prices keyed by EVE type ID.
     */
    public function prices(array $typeIds, ?int $marketId = null): array
    {
        $apiKey = (string) config('seat-pi.janice_api_key', '');
        if ($apiKey === '') {
            throw new RuntimeException('Janice API key is not configured.');
        }

        $marketId = $marketId ?? (int) config('seat-pi.janice_markets.amarr', 115);
        $prices = [];

        foreach (array_chunk(array_values(array_unique(array_filter(array_map('intval', $typeIds)))), 500) as $batch) {
            if ($batch === []) {
                continue;
            }

            $response = Http::acceptJson()
                ->withHeaders([
                    'X-ApiKey' => $apiKey,
                    'Content-Type' => 'text/plain',
                ])
                ->timeout(30)
                ->withBody(implode("\n", $batch), 'text/plain')
                ->post(self::API_URL . '?market=' . $marketId);

            if (! $response->successful()) {
                throw new RuntimeException('Janice price request failed with HTTP ' . $response->status() . '.');
            }

            $items = $response->json();
            if (! is_array($items)) {
                throw new RuntimeException('Janice returned an unexpected response.');
            }

            foreach ($items as $item) {
                $typeId = (int) data_get($item, 'itemType.eid', 0);
                $price = data_get($item, 'immediatePrices.sellPrice5DayMedian');

                if ($typeId > 0 && is_numeric($price) && (float) $price > 0) {
                    $prices[$typeId] = (float) $price;
                }
            }
        }

        return $prices;
    }
}
