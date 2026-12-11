<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\Planet;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PlanetController extends Controller
{
    public function index(Request $request)
    {
        $query = Planet::with('stock')->where('is_present', true);
        if ($request->filled('corporation_id')) $query->where('corporation_id', $request->integer('corporation_id'));
        if ($request->filled('alliance_id')) $query->where('alliance_id', $request->integer('alliance_id'));
        if ($request->filled('character_id')) $query->where('character_id', $request->integer('character_id'));

        return view('seat-pi::planets', ['planets' => $query->paginate(50)]);
    }
}
