<?php

namespace EveScout\SeatPi\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class JanicePriceProvider
{
    private const API_URL = 'https://janice.e-351.com/api/rest/v2/pricer';

    /**
     * Fetch Janice five-day median buy and sell prices keyed by EVE type ID.
     *
     * @return array{buy: array<int, float>, sell: array<int, float>}
     */
    public function prices(array $typeIds, ?int $marketId = null): array
    {
        $apiKey = (string) config('seat-pi.janice_api_key', '');
        $storedKey = DB::table('seat_pi_settings')->where('key', 'janice_api_key')->value('value');
        if ($storedKey) {
            try {
                $apiKey = Crypt::decryptString($storedKey);
            } catch (\Throwable $exception) {
                throw new RuntimeException('The saved Janice API key could not be decrypted. Check the application key.');
            }
        }

        if ($apiKey === '') {
            throw new RuntimeException('Janice API key is not configured.');
        }

        $marketId = $marketId ?? (int) config('seat-pi.janice_markets.jita', 2);
        $prices = ['buy' => [], 'sell' => []];

        foreach (array_chunk(array_values(array_unique(array_filter(array_map('intval', $typeIds)))), 500) as $batch) {
            if ($batch === []) {
                continue;
            }

            $response = Http::acceptJson()
                ->withHeaders(['X-ApiKey' => $apiKey, 'Content-Type' => 'text/plain'])
                ->timeout(30)
                ->withBody(implode("\n", $batch), 'text/plain')
                ->post(self::API_URL . '?market=' . $marketId);

            if (!$response->successful()) {
                throw new RuntimeException('Janice price request failed with HTTP ' . $response->status() . '.');
            }

            $items = $response->json();
            if (!is_array($items)) {
                throw new RuntimeException('Janice returned an unexpected response.');
            }

            foreach ($items as $item) {
                $typeId = (int) data_get($item, 'itemType.eid', 0);
                foreach (['buy' => 'buyPrice5DayMedian', 'sell' => 'sellPrice5DayMedian'] as $side => $field) {
                    $price = data_get($item, 'immediatePrices.' . $field);
                    if ($typeId > 0 && is_numeric($price) && (float) $price > 0) {
                        $prices[$side][$typeId] = (float) $price;
                    }
                }
            }
        }

        return $prices;
    }
}
