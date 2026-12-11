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
        $ownedCharacterIds = PiCharacter::query()
            ->where('user_id', $userId)
            ->where('opted_in', true)
            ->select('character_id');

        $query = Planet::query()
            ->with('character')
            ->where('is_present', true)
            ->whereIn('character_id', $ownedCharacterIds);

        if ($request->filled('corporation_id')) {
            $query->where('corporation_id', $request->integer('corporation_id'));
        }

        if ($request->filled('alliance_id')) {
            $query->where('alliance_id', $request->integer('alliance_id'));
        }

        if ($request->filled('character_id')) {
            $query->where('character_id', $request->integer('character_id'));
        }

        return view('seat-pi::planets', [
            'planets' => $query->orderBy('character_id')->orderBy('planet_id')->paginate(50),
        ]);
    }
}
