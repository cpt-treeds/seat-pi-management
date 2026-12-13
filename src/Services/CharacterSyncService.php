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
                } catch (\Throwable $e) {
                    $systemNames[$solarSystemId] = null;
                }
            }

            $existingPlanet = Planet::query()
                ->where('character_id', $character->character_id)
                ->where('planet_id', $planetId)
                ->first();

            $previousContents = $this->normalizedContents($existingPlanet?->layout ?? []);
            $currentContents = $this->normalizedContents($layout);
            $contentsChangedAt = $existingPlanet?->contents_updated_at;

            if ($previousContents !== $currentContents || $contentsChangedAt === null) {
                $contentsChangedAt = now();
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
                    'contents_updated_at' => $contentsChangedAt,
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

    /**
     * Canonicalize ESI pin contents so pin/item ordering does not look like a stock change.
     */
    private function normalizedContents(array $layout): array
    {
        $contents = [];

        foreach ((array) data_get($layout, 'pins', []) as $pin) {
            $pinId = (int) data_get($pin, 'pin_id', 0);
            foreach ((array) data_get($pin, 'contents', []) as $item) {
                $typeId = (int) data_get($item, 'type_id', 0);
                $amount = (int) data_get($item, 'amount', data_get($item, 'quantity', 0));
                if ($typeId > 0) {
                    $contents[] = ['pin_id' => $pinId, 'type_id' => $typeId, 'amount' => $amount];
                }
            }
        }

        usort($contents, fn ($a, $b) => [$a['pin_id'], $a['type_id'], $a['amount']] <=> [$b['pin_id'], $b['type_id'], $b['amount']]);

        return $contents;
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
