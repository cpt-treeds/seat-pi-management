<?php

namespace EveScout\SeatPi\Services;

use EveScout\SeatPi\Models\Planet;
use Seat\Eveapi\Models\RefreshToken;
use EveScout\SeatPi\Models\PiCharacter;

class CharacterSyncService
{
    public function __construct(private EsiPiClient $esi) {}

    public function sync(PiCharacter $character, RefreshToken $token): int
    {
        $colonies = $this->esi->planets($character->character_id, $token);
        $seen = [];
        $systemNames = [];

        foreach ($colonies as $colony) {
            $planetId = (int) $colony['planet_id'];
            $seen[] = $planetId;
            $layout = $this->esi->planet($character->character_id, $planetId, $token);
            $solarSystemId = (int) ($colony['solar_system_id'] ?? 0);
            if ($solarSystemId && !array_key_exists($solarSystemId, $systemNames)) {
                try {
                    $systemNames[$solarSystemId] = $this->esi->solarSystem($solarSystemId)['name'] ?? null;
                } catch (\\Throwable $e) {
                    $systemNames[$solarSystemId] = null;
                }
            }

            Planet::updateOrCreate(
                ['character_id' => $character->character_id, 'planet_id' => $planetId],
                [
                    'corporation_id' => $character->corporation_id,
                    'alliance_id' => $character->alliance_id,
                    'planet_type' => $colony['planet_type'] ?? null,
                    'solar_system_id' => $solarSystemId ?: null,
                    'solar_system_name' => $systemNames[$solarSystemId] ?? null,
                    'upgrade_level' => $colony['upgrade_level'] ?? null,
                    'num_pins' => $colony['num_pins'] ?? null,
                    'owner_id' => $colony['owner_id'] ?? $character->character_id,
                    'last_update' => now(),
                    'layout' => $layout,
                    'expires_at' => $this->extractExpiry($layout),
                ]
            );
        }

        Planet::where('character_id', $character->character_id)
            ->whereNotIn('planet_id', $seen)->update(['is_present' => false]);

        $character->forceFill(['last_synced_at' => now(), 'sync_error' => null])->save();

        return count($colonies);
    }

    private function extractExpiry(array $layout): mixed
    {
        // ESI planet layouts expose extractor heads/program details inconsistently;
        // keep the raw payload and only use an expiry when a real timestamp exists.
        $timestamps = [];
        array_walk_recursive($layout, function ($value, $key) use (&$timestamps) {
            if (in_array($key, ['expiry_time', 'expiryTime'], true) && is_string($value)) {
                try { $timestamps[] = \Illuminate\Support\Carbon::parse($value); } catch (\Throwable) {}
            }
        });
        return collect($timestamps)->min();
    }
}
