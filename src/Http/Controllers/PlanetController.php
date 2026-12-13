<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\PiCharacter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        // Planetary recipes are static SDE data, not part of the ESI schematic response.
        // Load the bundled catalog so product and input quantities are available offline.
        $schematicCatalog = Cache::remember(
            'seat-pi.schematic-catalog.v1',
            now()->addDays(30),
            function () {
                $path = dirname(__DIR__, 2) . '/data/planet_schematics.json';
                if (! is_file($path)) {
                    return [];
                }

                $payload = json_decode((string) file_get_contents($path), true);
                return is_array($payload['schematics'] ?? null) ? $payload['schematics'] : [];
            }
        );

        $schematicRows = [];
        foreach ($schematicCatalog as $schematicRow) {
            $id = (int) ($schematicRow['schematicID'] ?? 0);
            if ($id > 0) {
                $schematicRows[$id] = $schematicRow;
            }
        }

        $schematics = [];
        foreach (array_values(array_unique($schematicIds)) as $schematicId) {
            $source = $schematicRows[$schematicId] ?? null;
            if (! is_array($source)) {
                $schematics[$schematicId] = null;
                continue;
            }

            $types = [];
            foreach ((array) ($source['types'] ?? []) as $recipeType) {
                $recipeTypeId = (int) ($recipeType['typeID'] ?? 0);
                $quantity = (int) ($recipeType['quantity'] ?? 0);
                if ($recipeTypeId <= 0 || $quantity <= 0) {
                    continue;
                }

                $types[] = [
                    'type_id' => $recipeTypeId,
                    'is_input' => (bool) ($recipeType['isInput'] ?? false),
                    'quantity' => $quantity,
                ];
                $typeIds[] = $recipeTypeId;
            }

            $schematics[$schematicId] = [
                'schematic_id' => $schematicId,
                'schematic_name' => $source['name'] ?? null,
                'cycle_time' => (int) ($source['cycleTime'] ?? 0),
                'types' => $types,
            ];
        }

        $typeNames = [];
        $typeVolumes = [];
        foreach (array_values(array_unique($typeIds)) as $typeId) {
            $typeInfo = Cache::remember(
                'seat-pi.type-info.' . $typeId,
                now()->addDays(30),
                function () use ($typeId) {
                    try {
                        $response = Http::acceptJson()->timeout(4)
                            ->get("https://sde.evetech.net/tranquility/latest/types/{$typeId}.json");

                        if (! $response->successful()) {
                            return ['name' => null, 'volume' => null];
                        }

                        $payload = $response->json();
                        return [
                            'name' => data_get($payload, 'name.en'),
                            'volume' => is_numeric(data_get($payload, 'volume'))
                                ? (float) data_get($payload, 'volume')
                                : null,
                        ];
                    } catch (\\Throwable $exception) {
                        return ['name' => null, 'volume' => null];
                    }
                }
            );
            $typeNames[$typeId] = $typeInfo['name'] ?? null;
            $typeVolumes[$typeId] = $typeInfo['volume'] ?? null;
        }

        $marketPrices = \EveScout\SeatPi\Models\MarketPrice::query()
            ->whereIn('type_id', array_values(array_unique($typeIds)))
            ->get(['type_id', 'average_price', 'adjusted_price', 'price_updated_at'])
            ->keyBy('type_id');

        $launchpadNotes = DB::table('seat_pi_launchpad_notes')
            ->where('user_id', $userId)
            ->whereIn('character_id', $ownedCharacterIds)
            ->get()
            ->keyBy(fn ($note) => $note->character_id . ':' . $note->planet_id . ':' . $note->pin_id);

        return view('seat-pi::planets', [
            'planets' => $paginatedPlanets,
            'characters' => $characters,
            'selectedCharacterId' => $selectedCharacterId,
            'marketPrices' => $marketPrices,
            'schematics' => $schematics,
            'typeNames' => $typeNames,
            'typeVolumes' => $typeVolumes,
            'launchpadNotes' => $launchpadNotes,
        ]);
    }
    public function saveLaunchpadNote(Request $request, int $planetId, int $pinId)
    {
        $data = $request->validate([
            'character_id' => ['required', 'integer'],
            'label' => ['nullable', 'string', 'max:100'],
            'role' => ['required', 'in:unassigned,input,output,storage'],
            'materials' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $userId = $request->user()->getAuthIdentifier();
        $ownsCharacter = PiCharacter::query()
            ->where('user_id', $userId)
            ->where('character_id', $data['character_id'])
            ->where('opted_in', true)
            ->exists();
        abort_unless($ownsCharacter, 404);

        $planet = Planet::query()
            ->where('character_id', $data['character_id'])
            ->where('planet_id', $planetId)
            ->where('is_present', true)
            ->firstOrFail();
        $launchpadTypeIds = [2542, 2543, 2544, 2545, 2552, 2555, 2556, 2557];
        $pinExists = collect((array) data_get($planet->layout, 'pins', []))->contains(fn ($pin) =>
            (int) data_get($pin, 'pin_id', 0) === $pinId
            && in_array((int) data_get($pin, 'type_id', 0), $launchpadTypeIds, true)
        );
        abort_unless($pinExists, 404, 'Launchpad not found on this planet.');

        DB::table('seat_pi_launchpad_notes')->updateOrInsert([
            'user_id' => $userId, 'character_id' => $data['character_id'],
            'planet_id' => $planetId, 'pin_id' => $pinId,
        ], [
            'label' => $data['label'] ?? null, 'role' => $data['role'],
            'materials' => $data['materials'] ?? null, 'description' => $data['description'] ?? null,
            'updated_at' => now(), 'created_at' => now(),
        ]);

        return back()->with('success', 'Launchpad description saved.');
    }
}
