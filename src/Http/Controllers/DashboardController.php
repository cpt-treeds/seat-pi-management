<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\MarketPrice;
use EveScout\SeatPi\Models\PiCharacter;
use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\PiType;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $provider = (string) DB::table('seat_pi_settings')->where('key', 'price_provider')->value('value') ?: 'janice';
        $marketHub = (string) DB::table('seat_pi_settings')->where('key', 'market_hub')->value('value') ?: 'jita';
        $priceMethod = (string) DB::table('seat_pi_settings')->where('key', 'price_method')->value('value') ?: 'sell';
        $fallbackProvider = (string) DB::table('seat_pi_settings')->where('key', 'fallback_provider')->value('value') ?: 'esi_average';

        $janiceColumn = 'janice_' . ($marketHub === 'amarr' ? 'amarr' : 'jita') . ($priceMethod === 'buy' ? '_buy_price' : '_price');
        $selectedPriceColumn = $provider === 'esi'
            ? ($priceMethod === 'adjusted' ? 'adjusted_price' : 'average_price')
            : $janiceColumn;
        $fallbackColumn = [
            'none' => null,
            'esi_average' => 'average_price',
            'esi_adjusted' => 'adjusted_price',
            'janice' => $janiceColumn,
        ][$fallbackProvider] ?? null;
        $selectedPriceSource = 'configured';
        $providerLabel = $provider === 'janice' ? 'Janice ' . ucfirst($marketHub) . ' (' . $priceMethod . ')' : 'EVE ESI ' . ($priceMethod === 'adjusted' ? 'Adjusted' : 'Average');
        $priceSources = ['configured' => $providerLabel];
        $priceFor = function ($row) use ($selectedPriceColumn, $fallbackColumn) {
            $primary = $row ? (float) ($row->{$selectedPriceColumn} ?? 0) : 0.0;
            if ($primary > 0) {
                return $primary;
            }
            return $fallbackColumn && $row ? (float) ($row->{$fallbackColumn} ?? 0) : 0.0;
        };
        $canViewFinance = $request->user()->can('seat-pi.finance');
        $userId = auth()->user()->getAuthIdentifier();
        $ownedCharacters = PiCharacter::query()
            ->where('user_id', $userId)
            ->where('opted_in', true);

        $characters = (clone $ownedCharacters)->count();
        $characterIds = (clone $ownedCharacters)->select('character_id');
        $corporations = (clone $ownedCharacters)->distinct('corporation_id')->count('corporation_id');
        $alliances = (clone $ownedCharacters)->whereNotNull('alliance_id')
            ->distinct('alliance_id')->count('alliance_id');

        $planetRows = Planet::query()
            ->with('character')
            ->where('is_present', true)
            ->whereIn('character_id', $characterIds)
            ->orderBy('character_id')
            ->orderBy('planet_id')
            ->get();

        $typeIds = [];
        $inventoryTypeIds = [];
        $displayTypeIds = [];
        foreach ($planetRows as $planet) {
            foreach ((array) data_get($planet->layout, 'pins', []) as $pin) {
                $productTypeId = (int) data_get($pin, 'extractor_details.product_type_id', 0);
                if ($productTypeId > 0) {
                    $typeIds[] = $productTypeId;
                    $displayTypeIds[] = $productTypeId;
                }

                foreach ((array) data_get($pin, 'contents', []) as $item) {
                    $typeId = (int) data_get($item, 'type_id', 0);
                    if ($typeId > 0) {
                        $typeIds[] = $typeId;
                        $inventoryTypeIds[] = $typeId;
                        $displayTypeIds[] = $typeId;
                    }
                }
            }
        }

        $marketPrices = MarketPrice::query()
            ->whereIn('type_id', array_values(array_unique($typeIds)))
            ->get(['type_id', 'average_price', 'adjusted_price', 'janice_amarr_price', 'janice_jita_price', 'janice_amarr_buy_price', 'janice_jita_buy_price', 'price_updated_at'])
            ->keyBy('type_id');

        // Cache official EVE SDE item volumes so stored PI can be converted to cargo m³.
        $typeVolumes = [];
        foreach (array_values(array_unique($displayTypeIds)) as $inventoryTypeId) {
            $typeVolumes[$inventoryTypeId] = Cache::remember(
                'seat-pi.type-data.' . $inventoryTypeId,
                now()->addDays(30),
                function () use ($inventoryTypeId) {
                    try {
                        $response = Http::acceptJson()
                            ->timeout(4)
                            ->get("https://sde.evetech.net/tranquility/latest/types/{$inventoryTypeId}.json");

                        if (!$response->successful()) {
                            return ['volume' => null, 'name' => null];
                        }

                        $volume = data_get($response->json(), 'volume');

                        return [
                            'volume' => is_numeric($volume) && (float) $volume >= 0 ? (float) $volume : null,
                            'name' => data_get($response->json(), 'name.en'),
                        ];
                    } catch (\Throwable $exception) {
                        return ['volume' => null, 'name' => null];
                    }
                }
            );
        }

        $now = now();
        $alertSeconds = (int) config('seat-pi.extractor_alert_hours', 12) * 3600;
        $extractorRows = [];
        $planetSummaries = [];
        $estimatedRemainingValue = 0.0;
        $estimatedDailyValue = 0.0;
        $storedInventoryValue = 0.0;
        $storedInventoryQuantity = 0;
        $storedInventoryVolume = 0.0;
        $inventoryByType = [];
        $launchpadTypeIds = [2542, 2543, 2544, 2545, 2552, 2555, 2556, 2557];
        $extractorCount = 0;
        $planetsNeedRestart = 0;
        $expiredExtractors = 0;
        $expiringSoon = 0;

        foreach ($planetRows as $planet) {
            $characterName = optional($planet->character)->character_name ?: ('Character ' . $planet->character_id);
            $summary = [
                'character_name' => $characterName,
                'planet_type' => $planet->planet_type ?: 'Planet',
                'solar_system_name' => $planet->solar_system_name ?: 'Unknown system',
                'planet_id' => $planet->planet_id,
                'extractors' => 0,
                'next_expiry' => null,
                'remaining_value' => 0.0,
                'daily_value' => 0.0,
                'inventory_value' => 0.0,
                'inventory_quantity' => 0,
                'inventory_volume' => 0.0,
                'needs_restart' => false,
            ];

            foreach ((array) data_get($planet->layout, 'pins', []) as $pin) {
                // Count ESI-reported contents from every pin, not only extractor pins.
                foreach ((array) data_get($pin, 'contents', []) as $item) {
                    $typeId = (int) data_get($item, 'type_id', 0);
                    $quantity = (int) data_get($item, 'amount', data_get($item, 'quantity', 0));
                    if ($typeId > 0 && $quantity > 0) {
                        if (!isset($inventoryByType[$typeId])) {
                            $inventoryByType[$typeId] = [
                                'type_id' => $typeId,
                                'quantity' => 0,
                                'launchpad_quantity' => 0,
                                'other_quantity' => 0,
                                'planet_ids' => [],
                            ];
                        }
                        $inventoryByType[$typeId]['quantity'] += $quantity;
                        if (in_array((int) data_get($pin, 'type_id', 0), $launchpadTypeIds, true)) {
                            $inventoryByType[$typeId]['launchpad_quantity'] += $quantity;
                        } else {
                            $inventoryByType[$typeId]['other_quantity'] += $quantity;
                        }
                        $inventoryByType[$typeId]['planet_ids'][$planet->planet_id] = true;

                        $summary['inventory_quantity'] += $quantity;
                        $storedInventoryQuantity += $quantity;

                        $unitVolume = $typeVolumes[$typeId]['volume'] ?? null;
                        if ($unitVolume !== null) {
                            $itemVolume = $quantity * $unitVolume;
                            $summary['inventory_volume'] += $itemVolume;
                            $storedInventoryVolume += $itemVolume;
                        }
                    }

                    $stockPrice = $marketPrices->get($typeId);
                    $stockUnitPrice = $priceFor($stockPrice);
                    if ($typeId > 0 && $quantity > 0 && $stockUnitPrice > 0) {
                        $summary['inventory_value'] += $quantity * $stockUnitPrice;
                        $storedInventoryValue += $quantity * $stockUnitPrice;
                    }
                }

                $details = data_get($pin, 'extractor_details', []);
                if (empty($details) || !is_array($details)) {
                    continue;
                }

                $extractorCount++;
                $summary['extractors']++;
                $expiryAt = null;
                $expiryValue = data_get($pin, 'expiry_time', data_get($details, 'expiry_time'));

                if ($expiryValue) {
                    try {
                        $parsedExpiry = Carbon::parse($expiryValue);
                        if ($parsedExpiry->year > 2000) {
                            $expiryAt = $parsedExpiry;
                        }
                    } catch (\Throwable $exception) {
                        $expiryAt = null;
                    }
                }

                $remainingSeconds = $expiryAt ? $now->diffInSeconds($expiryAt, false) : null;
                if ($remainingSeconds !== null && $remainingSeconds < 0) {
                    $expiredExtractors++;
                } elseif ($remainingSeconds !== null && $remainingSeconds <= $alertSeconds) {
                    $expiringSoon++;
                }
                if ($remainingSeconds !== null && $remainingSeconds <= $alertSeconds) {
                    $summary['needs_restart'] = true;
                }

                $cycleTime = (int) data_get($details, 'cycle_time', 0);
                $quantityPerCycle = (float) data_get($details, 'qty_per_cycle', 0);
                $productTypeId = (int) data_get($details, 'product_type_id', 0);
                $priceRow = $productTypeId > 0 ? $marketPrices->get($productTypeId) : null;
                $unitPrice = $priceFor($priceRow);

                $remainingQuantity = 0;
                $remainingValue = 0.0;
                $dailyValue = 0.0;

                if ($remainingSeconds !== null && $remainingSeconds > 0 && $cycleTime > 0 && $quantityPerCycle > 0) {
                    $remainingCycles = (int) floor($remainingSeconds / $cycleTime);
                    $remainingQuantity = (int) floor($remainingCycles * $quantityPerCycle);
                    if ($unitPrice > 0) {
                        $remainingValue = $remainingQuantity * $unitPrice;
                        $dailyValue = ($quantityPerCycle / $cycleTime) * 86400 * $unitPrice;
                    }
                }

                $summary['remaining_value'] += $remainingValue;
                $summary['daily_value'] += $dailyValue;
                $estimatedRemainingValue += $remainingValue;
                $estimatedDailyValue += $dailyValue;

                if ($expiryAt && (!$summary['next_expiry'] || $expiryAt->lt($summary['next_expiry']))) {
                    $summary['next_expiry'] = $expiryAt;
                }

                $extractorRows[] = [
                    'character_name' => $characterName,
                    'planet_type' => $summary['planet_type'],
                    'solar_system_name' => $summary['solar_system_name'],
                    'product_type_id' => $productTypeId,
                    'product_type_name' => $productTypeId > 0 ? (PiType::query()->where('type_id', $productTypeId)->value('type_name') ?: ($typeVolumes[$productTypeId]['name'] ?? null) ?: 'Unknown product') : 'Unknown product',
                    'expiry_at' => $expiryAt,
                    'remaining_seconds' => $remainingSeconds,
                    'remaining_label' => $expiryAt ? ($remainingSeconds < 0 ? 'Expired' : $expiryAt->diffForHumans($now)) : 'No expiry reported',
                    'remaining_quantity' => $remainingQuantity,
                    'remaining_value' => $remainingValue,
                    'daily_value' => $dailyValue,
                    'price_available' => $unitPrice > 0,
                ];

            }

            if ($summary['needs_restart']) {
                $planetsNeedRestart++;
            }
            $planetSummaries[] = $summary;
        }

        usort($extractorRows, function (array $a, array $b) {
            if ($a['remaining_seconds'] === null) return 1;
            if ($b['remaining_seconds'] === null) return -1;
            return $a['remaining_seconds'] <=> $b['remaining_seconds'];
        });

        usort($planetSummaries, function (array $a, array $b) {
            if ($a['next_expiry'] === null) return 1;
            if ($b['next_expiry'] === null) return -1;
            return $a['next_expiry']->getTimestamp() <=> $b['next_expiry']->getTimestamp();
        });

        $byTier = DB::table('seat_pi_stock_ledger')
            ->join('seat_pi_characters', 'seat_pi_characters.character_id', '=', 'seat_pi_stock_ledger.character_id')
            ->join('seat_pi_types', 'seat_pi_types.type_id', '=', 'seat_pi_stock_ledger.type_id')
            ->where('seat_pi_characters.user_id', $userId)
            ->select('seat_pi_types.tier', DB::raw('SUM(seat_pi_stock_ledger.quantity_delta) as quantity'))
            ->groupBy('seat_pi_types.tier')->get();

        foreach ($inventoryByType as &$inventoryItem) {
            $inventoryItem['planet_count'] = count($inventoryItem['planet_ids']);
            unset($inventoryItem['planet_ids']);
            $inventoryItem['value'] = $inventoryItem['quantity'] * $priceFor($marketPrices->get($inventoryItem['type_id']));
        }
        unset($inventoryItem);
        $inventoryTypeNames = PiType::query()
            ->whereIn('type_id', array_column($inventoryByType, 'type_id'))
            ->pluck('type_name', 'type_id');

        foreach ($inventoryByType as &$inventoryItem) {
            $typeId = $inventoryItem['type_id'];
            $inventoryItem['type_name'] = $inventoryTypeNames[$typeId]
                ?? ($typeVolumes[$typeId]['name'] ?? null)
                ?? ('Type ' . $typeId);
        }
        unset($inventoryItem);
        $inventoryByType = array_values($inventoryByType);
        usort($inventoryByType, function (array $a, array $b) {
            return $b['quantity'] <=> $a['quantity'];
        });

        $planets = $planetRows->count();
        $activeExtractors = max(0, $extractorCount - $expiredExtractors);
        $estimatedTotalValue = $estimatedRemainingValue + $storedInventoryValue;

        return view('seat-pi::dashboard', compact(
            'characters',
            'planets',
            'corporations',
            'alliances',
            'byTier',
            'extractorCount',
            'activeExtractors',
            'expiredExtractors',
            'expiringSoon',
            'planetsNeedRestart',
            'estimatedTotalValue',
            'estimatedRemainingValue',
            'estimatedDailyValue',
            'storedInventoryValue',
            'storedInventoryQuantity',
            'storedInventoryVolume',
            'inventoryByType',
            'extractorRows',
            'planetSummaries',
            'priceSources',
            'selectedPriceSource',
            'canViewFinance'
        ));
    }
}
