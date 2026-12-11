<?php

namespace EveScout\SeatPi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    private const PROVIDERS = ['janice' => 'Janice', 'esi' => 'EVE ESI'];
    private const HUBS = ['jita' => 'Jita (The Forge)', 'amarr' => 'Amarr'];
    private const METHODS = ['sell' => 'Sell price (5-day median)', 'buy' => 'Buy price (5-day median)', 'average' => 'ESI Average Price', 'adjusted' => 'ESI Adjusted Price'];
    private const FALLBACKS = ['none' => 'No fallback', 'esi_average' => 'ESI Average Price', 'esi_adjusted' => 'ESI Adjusted Price', 'janice' => 'Janice'];

    private function setting(string $key, string $default): string
    {
        return (string) (DB::table('seat_pi_settings')->where('key', $key)->value('value') ?: $default);
    }

    public function index()
    {
        $encryptedKey = DB::table('seat_pi_settings')->where('key', 'janice_api_key')->value('value');
        $hasStoredKey = false;
        if ($encryptedKey) {
            try {
                $hasStoredKey = Crypt::decryptString($encryptedKey) !== '';
            } catch (\Throwable $exception) {
                $hasStoredKey = false;
            }
        }

        return view('seat-pi::settings', [
            'providers' => self::PROVIDERS,
            'hubs' => self::HUBS,
            'methods' => self::METHODS,
            'fallbacks' => self::FALLBACKS,
            'provider' => $this->setting('price_provider', 'janice'),
            'marketHub' => $this->setting('market_hub', 'jita'),
            'priceMethod' => $this->setting('price_method', 'sell'),
            'fallbackProvider' => $this->setting('fallback_provider', 'esi_average'),
            'hasStoredKey' => $hasStoredKey,
            'hasEnvKey' => (string) config('seat-pi.janice_api_key', '') !== '',
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'price_provider' => ['required', Rule::in(array_keys(self::PROVIDERS))],
            'market_hub' => ['required', Rule::in(array_keys(self::HUBS))],
            'price_method' => ['required', Rule::in(array_keys(self::METHODS))],
            'fallback_provider' => ['required', Rule::in(array_keys(self::FALLBACKS))],
            'janice_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedMethods = $data['price_provider'] === 'janice' ? ['buy', 'sell'] : ['average', 'adjusted'];
        if (!in_array($data['price_method'], $allowedMethods, true)) {
            return back()->withErrors([
                'price_method' => $data['price_provider'] === 'janice'
                    ? 'Choose a Janice buy or sell median method.'
                    : 'Choose an ESI average or adjusted price method.',
            ])->withInput($request->except('janice_api_key'));
        }

        foreach (['price_provider', 'market_hub', 'price_method', 'fallback_provider'] as $key) {
            DB::table('seat_pi_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $data[$key], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        if (!empty($data['janice_api_key'])) {
            DB::table('seat_pi_settings')->updateOrInsert(
                ['key' => 'janice_api_key'],
                ['value' => Crypt::encryptString($data['janice_api_key']), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return redirect()->route('seatpi::settings')->with('success', 'PI price provider settings saved.');
    }
}
