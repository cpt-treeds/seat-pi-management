<?php

namespace EveScout\SeatPi\Console;

use EveScout\SeatPi\Models\PiCharacter;
use Illuminate\Console\Command;
use Seat\Eveapi\Models\RefreshToken;

class EnrollPiCharactersCommand extends Command
{
    protected $signature = 'seat:pi:enroll';
    protected $description = 'Enroll SeAT characters that authorized the Planetary Industry ESI scope';

    public function handle(): int
    {
        $scope = (string) config('seat-pi.pi_scope', 'esi-planets.manage_planets.v1');
        $enrolled = 0;
        $skipped = 0;

        RefreshToken::query()
            ->with(['character', 'affiliation.corporation', 'affiliation.alliance'])
            ->whereJsonContains('scopes', $scope)
            ->chunkById(100, function ($tokens) use (&$enrolled, &$skipped) {
                foreach ($tokens as $token) {
                    $affiliation = $token->affiliation;

                    if (! $token->character || ! $token->character->name || ! $affiliation || ! $affiliation->corporation_id) {
                        $skipped++;
                        continue;
                    }

                    $character = PiCharacter::firstOrNew([
                        'character_id' => (int) $token->character_id,
                    ]);

                    $isNew = ! $character->exists;

                    $character->fill([
                        'character_name' => $token->character->name,
                        'corporation_id' => (int) $affiliation->corporation_id,
                        'corporation_name' => $affiliation->corporation->name ?? null,
                        'alliance_id' => $affiliation->alliance_id ?: null,
                        'alliance_name' => $affiliation->alliance_id
                            ? ($affiliation->alliance->name ?? null)
                            : null,
                    ]);

                    // A character is opted in by authorizing the dedicated PI scope.
                    // Preserve any later opt-out when this enrollment command runs again.
                    if ($isNew) {
                        $character->opted_in = true;
                    }

                    $character->save();
                    $enrolled++;
                }
            }, 'character_id', 'character_id');

        $this->info("PI enrollment complete: {$enrolled} characters processed; {$skipped} skipped.");

        return self::SUCCESS;
    }
}
