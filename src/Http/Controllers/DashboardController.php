<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\PiCharacter;
use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\StockLedger;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $characters = PiCharacter::where('opted_in', true)->count();
        $planets = Planet::where('is_present', true)->count();
        $corporations = PiCharacter::where('opted_in', true)->distinct('corporation_id')->count('corporation_id');
        $alliances = PiCharacter::whereNotNull('alliance_id')->where('opted_in', true)
            ->distinct('alliance_id')->count('alliance_id');

        $byTier = DB::table('seat_pi_stock_ledger')
            ->join('seat_pi_types', 'seat_pi_types.type_id', '=', 'seat_pi_stock_ledger.type_id')
            ->select('seat_pi_types.tier', DB::raw('SUM(seat_pi_stock_ledger.quantity_delta) as quantity'))
            ->groupBy('seat_pi_types.tier')->get();

        return view('seat-pi::dashboard', compact(
            'characters', 'planets', 'corporations', 'alliances', 'byTier'
        ));
    }
}
