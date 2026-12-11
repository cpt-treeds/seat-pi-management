<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Models\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class StockController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can(config('seat-pi.permissions.manage')), 403);

        $data = Validator::make($request->all(), [
            'character_id' => ['required', 'integer'],
            'planet_id' => ['required', 'integer'],
            'type_id' => ['required', 'integer'],
            'quantity_delta' => ['required', 'integer', 'not_in:0'],
            'reference' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $data['recorded_by'] = auth()->id();
        $data['source'] = 'manual';
        $data['recorded_at'] = now();
        StockLedger::create($data);

        return back()->with('success', 'PI stock adjustment recorded.');
    }
}
