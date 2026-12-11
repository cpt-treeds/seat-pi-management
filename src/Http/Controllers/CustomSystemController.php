<?php

namespace EveScout\SeatPi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class CustomSystemController extends Controller
{
    public function index()
    {
        $systems = DB::table('seat_pi_custom_systems')
            ->orderBy('system_name')
            ->get();

        $planets = DB::table('seat_pi_custom_planets')
            ->orderBy('planet_number')
            ->orderBy('planet_name')
            ->get()
            ->groupBy('system_id');

        return view('seat-pi::systems', compact('systems', 'planets'));
    }

    public function storeSystem(Request $request)
    {
        $data = $request->validate([
            'system_name' => ['required', 'string', 'max:255'],
            'solar_system_id' => ['nullable', 'integer', 'min:1'],
            'region_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::table('seat_pi_custom_systems')->insert([
            'system_name' => $data['system_name'],
            'solar_system_id' => $data['solar_system_id'] ?? null,
            'region_name' => $data['region_name'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('seatpi::systems')->with('success', 'Sterrensysteem toegevoegd.');
    }

    public function storePlanet(Request $request)
    {
        $data = $request->validate([
            'system_id' => ['required', 'integer', 'exists:seat_pi_custom_systems,id'],
            'planet_name' => ['required', 'string', 'max:255'],
            'planet_type' => ['nullable', 'string', 'max:100'],
            'planet_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::table('seat_pi_custom_planets')->insert([
            'system_id' => $data['system_id'],
            'planet_name' => $data['planet_name'],
            'planet_type' => $data['planet_type'] ?? null,
            'planet_number' => $data['planet_number'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('seatpi::systems')->with('success', 'Planeet toegevoegd.');
    }

    public function destroySystem(int $system)
    {
        DB::table('seat_pi_custom_systems')->where('id', $system)->delete();

        return redirect()->route('seatpi::systems')->with('success', 'Sterrensysteem en bijbehorende planeten verwijderd.');
    }

    public function destroyPlanet(int $planet)
    {
        DB::table('seat_pi_custom_planets')->where('id', $planet)->delete();

        return redirect()->route('seatpi::systems')->with('success', 'Planeet verwijderd.');
    }
}
