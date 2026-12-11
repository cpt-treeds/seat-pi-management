<?php

namespace EveScout\\SeatPi\\Console;

use EveScout\\SeatPi\\Models\\PiCharacter;
use EveScout\\SeatPi\\Services\\CharacterSyncService;
use EveScout\\SeatPi\\Services\\SeatTokenResolver;
use Illuminate\\Console\\Command;
use Throwable;

class SyncPiCommand extends Command
{
    protected $signature = 'seat:pi:sync {--character= : Limit to one character ID}';
    protected $description = 'Synchronize authorized SeAT PI characters and colony layouts';

    public function handle(CharacterSyncService $sync, SeatTokenResolver $tokens): int
    {
        $query = PiCharacter::where('opted_in', true);

        if ($id = $this->option('character')) {
            $query->where('character_id', $id);
        }

        $count = 0;
        $failures = 0;

        foreach ($query->cursor() as $character) {
            try {
                // SeAT owns token storage and refresh. Never accept tokens as CLI arguments.
                $token = $tokens->accessTokenForCharacter((int) $character->character_id);
                $planets = $sync->sync($character, $token);

                $this->info("{$character->character_name}: {$planets} colonies synchronized");
                $count++;
            } catch (Throwable $e) {
                $character->forceFill(['sync_error' => $e->getMessage()])->save();
                $this->error("{$character->character_name}: {$e->getMessage()}");
                $failures++;
            }
        }

        $this->info("Completed: {$count} characters; failed: {$failures}.");
        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }
}
