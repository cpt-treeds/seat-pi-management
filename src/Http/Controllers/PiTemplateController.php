<?php

namespace EveScout\SeatPi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PiTemplateController extends Controller
{
    public function index(Request $request)
    {
        $templates = DB::table('seat_pi_templates')
            ->orderBy('name')
            ->get();

        $editingTemplate = null;
        if ($request->filled('edit')) {
            $editingTemplate = DB::table('seat_pi_templates')->where('id', $request->integer('edit'))->first();
            abort_unless($editingTemplate, 404);
            $editingTemplate->layout = json_decode($editingTemplate->layout, true) ?: [];
        }

        return view('seat-pi::templates', compact('templates', 'editingTemplate'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedTemplate($request);
        DB::table('seat_pi_templates')->insert([
            'name' => $data['name'],
            'planet_type' => $data['planet_type'] ?: null,
            'description' => $data['description'] ?: null,
            'layout' => json_encode($data['layout'], JSON_THROW_ON_ERROR),
            'created_by' => $request->user()->getAuthIdentifier(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('seatpi::templates')->with('success', 'PI template saved to the shared library.');
    }

    public function update(Request $request, int $template)
    {
        abort_unless(DB::table('seat_pi_templates')->where('id', $template)->exists(), 404);
        $data = $this->validatedTemplate($request);
        DB::table('seat_pi_templates')->where('id', $template)->update([
            'name' => $data['name'],
            'planet_type' => $data['planet_type'] ?: null,
            'description' => $data['description'] ?: null,
            'layout' => json_encode($data['layout'], JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);

        return redirect()->route('seatpi::templates')->with('success', 'PI template updated.');
    }

    public function destroy(int $template)
    {
        $deleted = DB::table('seat_pi_templates')->where('id', $template)->delete();
        abort_unless($deleted, 404);

        return redirect()->route('seatpi::templates')->with('success', 'PI template deleted.');
    }

    private function validatedTemplate(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'planet_type' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'layout_json' => ['required', 'string', 'max:50000'],
        ]);

        try {
            $layout = json_decode($validated['layout_json'], true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw ValidationException::withMessages(['layout_json' => 'The template layout must be valid JSON.']);
        }

        if (!is_array($layout)) {
            throw ValidationException::withMessages(['layout_json' => 'The template layout must be a JSON object or array.']);
        }

        return [
            'name' => $validated['name'],
            'planet_type' => $validated['planet_type'] ?? null,
            'description' => $validated['description'] ?? null,
            'layout' => $layout,
        ];
    }
}
