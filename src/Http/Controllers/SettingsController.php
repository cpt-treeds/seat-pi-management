<?php

namespace EveScout\SeatPi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    private const PRICE_SOURCES = [
        'janice_amarr' => 'Janice Amarr',
        'janice_jita' => 'Janice Jita',
        'esi_average' => 'ESI Average Price',
        'esi_adjusted' => 'ESI Adjusted Price',
    ];

    public function index()
    {
        $selectedPriceSource = DB::table('seat_pi_settings')
            ->where('key', 'price_source')
            ->value('value') ?: 'janice_amarr';

        return view('seat-pi::settings', [
            'priceSources' => self::PRICE_SOURCES,
            'selectedPriceSource' => $selectedPriceSource,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'price_source' => ['required', 'string', Rule::in(array_keys(self::PRICE_SOURCES))],
        ]);

        DB::table('seat_pi_settings')->updateOrInsert(
            ['key' => 'price_source'],
            ['value' => $data['price_source'], 'updated_at' => now(), 'created_at' => now()]
        );

        return redirect()->route('seatpi::settings')->with('success', 'PI settings saved.');
    }
}
