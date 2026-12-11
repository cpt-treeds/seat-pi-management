<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\PiCharacter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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
        foreach ($paginatedPlanets as $planet) {
            foreach ((array) data_get($planet->layout, 'pins', []) as $pin) {
                foreach ((array) data_get($pin, 'contents', []) as $item) {
                    $typeId = (int) data_get($item, 'type_id', 0);
                    if ($typeId > 0) $typeIds[] = $typeId;
                }
            }
        }
        $marketPrices = \EveScout\SeatPi\Models\MarketPrice::query()
            ->whereIn('type_id', array_values(array_unique($typeIds)))
            ->get(['type_id', 'average_price', 'adjusted_price', 'price_updated_at'])
            ->keyBy('type_id');

        return view('seat-pi::planets', [
            'canViewFinance' => $request->user()->can('seat-pi.finance'),
            'canViewStock' => $request->user()->can('seat-pi.stock'),
            'canViewExtractors' => $request->user()->can('seat-pi.extractors'),
            'planets' => $paginatedPlanets,
            'characters' => $characters,
            'selectedCharacterId' => $selectedCharacterId,
            'marketPrices' => $marketPrices,
        ]);
    }
}
