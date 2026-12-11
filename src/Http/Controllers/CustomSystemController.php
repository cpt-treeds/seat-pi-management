<?php

namespace EveScout\SeatPi\Http\Controllers;

use EveScout\SeatPi\Services\EsiPiClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Throwable;

class CustomSystemController extends Controller
{
    public function __construct(private EsiPiClient $esi)
    {
    }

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

        $systemData = null;
        $solarSystemId = null;

        try {
            if (! empty($data['solar_system_id'])) {
                $solarSystemId = (int) $data['solar_system_id'];
            } else {
                $match = $this->esi->findSolarSystem($data['system_name']);

                if ($match === null) {
                    return back()->withInput()->withErrors([
                        'system_name' => 'Dit zonnestelsel is niet gevonden in ESI. Controleer de naam of vul handmatig de Solar System ID in.',
                    ]);
                }

                $solarSystemId = (int) $match['id'];
            }

            $systemData = $this->esi->solarSystem($solarSystemId);
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors([
                'system_name' => 'ESI kon dit zonnestelsel niet ophalen: ' . $exception->getMessage(),
            ]);
        }

        $systemId = DB::table('seat_pi_custom_systems')->insertGetId([
            'system_name' => $systemData['name'] ?? $data['system_name'],
            'solar_system_id' => $solarSystemId,
            'region_name' => $data['region_name'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $imported = 0;
        if ($systemData !== null) {
            $imported = $this->syncSystemPlanets($systemId, $systemData);
        }

        return redirect()->route('seatpi::systems')->with(
            'success',
            $systemData === null
                ? 'Sterrensysteem toegevoegd.'
                : "Sterrensysteem toegevoegd; {$imported} planeten uit ESI geïmporteerd."
        );
    }

    public function syncPlanets(int $system)
    {
        $record = DB::table('seat_pi_custom_systems')->where('id', $system)->first();
        abort_unless($record, 404);

        if (! $record->solar_system_id) {
            return redirect()->route('seatpi::systems')->withErrors([
                'solar_system_id' => 'Dit systeem heeft geen Solar System ID. Voeg eerst een ID toe.',
            ]);
        }

        try {
            $systemData = $this->esi->solarSystem((int) $record->solar_system_id);
            $imported = $this->syncSystemPlanets($system, $systemData);
        } catch (Throwable $exception) {
            return redirect()->route('seatpi::systems')->withErrors([
                'esi' => 'ESI synchronisatie mislukt: ' . $exception->getMessage(),
            ]);
        }

        return redirect()->route('seatpi::systems')->with(
            'success',
            "{$imported} planeten vanuit ESI gesynchroniseerd."
        );
    }

    private function syncSystemPlanets(int $systemId, array $systemData): int
    {
        $imported = 0;

        foreach ($systemData['planets'] ?? [] as $planetReference) {
            $planetId = (int) ($planetReference['planet_id'] ?? 0);
            if ($planetId < 1) {
                continue;
            }

            $planetData = $this->esi->universePlanet($planetId);
            $planetType = null;

            if (! empty($planetData['type_id'])) {
                $typeData = $this->esi->universeType((int) $planetData['type_id']);
                $planetType = $typeData['name'] ?? null;
            }

            DB::table('seat_pi_custom_planets')->updateOrInsert(
                ['system_id' => $systemId, 'esi_planet_id' => $planetId],
                [
                    'planet_name' => $planetData['name'] ?? "Planet {$planetId}",
                    'planet_type' => $planetType,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $imported++;
        }

        return $imported;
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
