<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\PiCharacter;
use EveScout\SeatPi\Models\Planet;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->user()->getAuthIdentifier();
        $ownedCharacters = PiCharacter::query()->where('user_id', $userId)->where('opted_in', true);

        $characters = (clone $ownedCharacters)->count();
        $characterIds = (clone $ownedCharacters)->select('character_id');
        $planets = Planet::query()->where('is_present', true)
            ->whereIn('character_id', $characterIds)->count();
        $corporations = (clone $ownedCharacters)->distinct('corporation_id')->count('corporation_id');
        $alliances = (clone $ownedCharacters)->whereNotNull('alliance_id')
            ->distinct('alliance_id')->count('alliance_id');

        $byTier = DB::table('seat_pi_stock_ledger')
            ->join('seat_pi_characters', 'seat_pi_characters.character_id', '=', 'seat_pi_stock_ledger.character_id')
            ->join('seat_pi_types', 'seat_pi_types.type_id', '=', 'seat_pi_stock_ledger.type_id')
            ->where('seat_pi_characters.user_id', $userId)
            ->select('seat_pi_types.tier', DB::raw('SUM(seat_pi_stock_ledger.quantity_delta) as quantity'))
            ->groupBy('seat_pi_types.tier')->get();

        return view('seat-pi::dashboard', compact(
            'characters', 'planets', 'corporations', 'alliances', 'byTier'
        ));
    }
}
