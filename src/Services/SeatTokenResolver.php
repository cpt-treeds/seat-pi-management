<?php

namespace EveScout\SeatPi\Services;

use EveScout\SeatPi\Models\PiCharacter;
use RuntimeException;
use Seat\Eveapi\Models\RefreshToken;

class SeatTokenResolver
{
    /**
     * Resolve the SeAT authorization belonging to the enrolled character owner.
     */
    public function forCharacter(int $characterId): RefreshToken
    {
        $character = PiCharacter::query()
            ->where('character_id', $characterId)
            ->first();

        if ($character === null || ! $character->user_id) {
            throw new RuntimeException("Character {$characterId} has no SeAT account owner. Run seat:pi:enroll again.");
        }

        $token = RefreshToken::query()
            ->where('character_id', $characterId)
            ->where('user_id', $character->user_id)
            ->first();

        if ($token === null) {
            throw new RuntimeException("No SeAT authorization exists for character {$characterId} and its owner.");
        }

        $scope = (string) config('seat-pi.pi_scope', 'esi-planets.manage_planets.v1');
        if (! $token->hasScope($scope)) {
            throw new RuntimeException(
                "Character {$characterId} has not authorized the required ESI scope: {$scope}."
            );
        }

        return $token;
    }
}
