<?php

namespace EveScout\SeatPi\Console;

use EveScout\SeatPi\Models\PiCharacter;
use EveScout\SeatPi\Services\CharacterSyncService;
use Illuminate\Console\Command;

class SyncPiCommand extends Command
{
    protected $signature = 'seat:pi:sync {--character= : Limit to one character ID}';
    protected $description = 'Synchronize authorized SeAT PI characters and colony layouts';

    public function handle(CharacterSyncService $sync): int
    {
        $query = PiCharacter::where('opted_in', true);
        if ($id = $this->option('character')) $query->where('character_id', $id);

        $count = 0;
        foreach ($query->cursor() as $character) {
            // Adapter boundary: implement against the token model/API shipped by
            // the installed SeAT 5 minor release. Never read raw tokens from CLI args.
            $token = app(\EveScout\SeatPi\Services\SeatTokenResolver::class)
                ->accessTokenForCharacter($character->character_id);

            try {
                $planets = $sync->sync($character, $token);
                $this->info("{$character->character_name}: {$planets} colonies synchronized");
                $count++;
            } catch (\Throwable $e) {
                $character->forceFill(['sync_error' => $e->getMessage()])->save();
                $this->error("{$character->character_name}: {$e->getMessage()}");
            }
        }

        $this->info("Completed: {$count} characters.");
        return self::SUCCESS;
    }
}
