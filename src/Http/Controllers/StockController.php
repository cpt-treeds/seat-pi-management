<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\PiCharacter;
use EveScout\SeatPi\Models\Planet;
use EveScout\SeatPi\Models\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class StockController extends Controller
{
    public function store(Request $request)
    {
        $data = Validator::make($request->all(), [
            'character_id' => ['required', 'integer'],
            'planet_id' => ['required', 'integer'],
            'type_id' => ['required', 'integer'],
            'quantity_delta' => ['required', 'integer', 'not_in:0'],
            'reference' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $ownsCharacter = PiCharacter::query()
            ->where('character_id', $data['character_id'])
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('opted_in', true)
            ->exists();

        abort_unless($ownsCharacter, 404, 'The selected colony was not found.');

        $planetExists = Planet::query()
            ->where('character_id', $data['character_id'])
            ->where('planet_id', $data['planet_id'])
            ->where('is_present', true)
            ->exists();

        abort_unless($planetExists, 404, 'The selected colony was not found.');

        $data['recorded_by'] = $request->user()->getAuthIdentifier();
        $data['source'] = 'manual';
        $data['recorded_at'] = now();

        StockLedger::create($data);

        return back()->with('success', 'PI stock adjustment recorded.');
    }
}
