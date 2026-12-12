<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\PiCharacter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PlanetController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->getAuthIdentifier();

        $characters = PiCharacter::query()
            ->where('user_id', $userId)
            ->where('opted_in', true)
            ->orderBy('character_name')
            ->get(['character_id', 'character_name', 'corporation_name']);

        $ownedCharacterIds = $characters->pluck('character_id');
        $selectedCharacterId = $request->filled('character_id')
            ? (int) $request->input('character_id')
            : null;

        // Ignore an invalid or foreign character ID rather than exposing its planets.
        if ($selectedCharacterId && !$ownedCharacterIds->contains($selectedCharacterId)) {
            abort(404);
        }

        $query = Planet::query()
            ->with('character')
            ->where('is_present', true)
            ->whereIn('character_id', $ownedCharacterIds);

        if ($selectedCharacterId) {
            $query->where('character_id', $selectedCharacterId);
        }

        if ($request->filled('corporation_id')) {
            $query->where('corporation_id', $request->integer('corporation_id'));
        }

        if ($request->filled('alliance_id')) {
            $query->where('alliance_id', $request->integer('alliance_id'));
        }

        $paginatedPlanets = $query->orderBy('character_id')->orderBy('planet_id')->paginate(50)->withQueryString();
        $typeIds = [];
        $schematicIds = [];
        foreach ($paginatedPlanets as $planet) {
            foreach ((array) data_get($planet->layout, 'pins', []) as $pin) {
                // Resolve structure and item type IDs to their EVE type names for display.
                $pinTypeId = (int) data_get($pin, 'type_id', 0);
                if ($pinTypeId > 0) $typeIds[] = $pinTypeId;

                foreach ((array) data_get($pin, 'contents', []) as $item) {
                    $typeId = (int) data_get($item, 'type_id', 0);
                    if ($typeId > 0) $typeIds[] = $typeId;
                }

                $schematicId = (int) data_get($pin, 'factory_details.schematic_id', data_get($pin, 'schematic_id', 0));
                if ($schematicId > 0) $schematicIds[] = $schematicId;
                $extractorProductId = (int) data_get($pin, 'extractor_details.product_type_id', 0);
                if ($extractorProductId > 0) $typeIds[] = $extractorProductId;
            }
        }

        $schematics = [];
        foreach (array_values(array_unique($schematicIds)) as $schematicId) {
            $schematics[$schematicId] = Cache::remember(
                'seat-pi.schematic.' . $schematicId,
                now()->addDays(30),
                function () use ($schematicId) {
                    try {
                        $response = Http::acceptJson()
                            ->timeout(5)
                            ->withHeaders(['X-Compatibility-Date' => '2025-07-20'])
                            ->get("https://esi.evetech.net/latest/universe/schematics/{$schematicId}/", [
                                'datasource' => 'tranquility',
                            ]);

                        return $response->successful() ? $response->json() : null;
                    } catch (\Throwable $exception) {
                        return null;
                    }
                }
            );

            // ESI schematic responses expose all recipe entries in "types".
            // is_input=true marks materials; false marks the produced item.
            foreach ((array) data_get($schematics[$schematicId], 'types', []) as $recipeType) {
                $recipeTypeId = (int) data_get($recipeType, 'type_id', 0);
                if ($recipeTypeId > 0) $typeIds[] = $recipeTypeId;
            }
        }

        $typeNames = [];
        foreach (array_values(array_unique($typeIds)) as $typeId) {
            $typeNames[$typeId] = Cache::remember(
                'seat-pi.type-name.' . $typeId,
                now()->addDays(30),
                function () use ($typeId) {
                    try {
                        $response = Http::acceptJson()->timeout(4)
                            ->get("https://sde.evetech.net/tranquility/latest/types/{$typeId}.json");

                        return $response->successful() ? data_get($response->json(), 'name.en') : null;
                    } catch (\Throwable $exception) {
                        return null;
                    }
                }
            );
        }

        $marketPrices = \EveScout\SeatPi\Models\MarketPrice::query()
            ->whereIn('type_id', array_values(array_unique($typeIds)))
            ->get(['type_id', 'average_price', 'adjusted_price', 'price_updated_at'])
            ->keyBy('type_id');

        return view('seat-pi::planets', [
            'planets' => $paginatedPlanets,
            'characters' => $characters,
            'selectedCharacterId' => $selectedCharacterId,
            'marketPrices' => $marketPrices,
            'schematics' => $schematics,
            'typeNames' => $typeNames,
        ]);
    }
}
