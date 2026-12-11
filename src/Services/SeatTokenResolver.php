<?php

namespace EveScout\SeatPi\Services;

use RuntimeException;
use Seat\Eveapi\Models\RefreshToken;

class SeatTokenResolver
{
    /**
     * Resolve only an existing SeAT authorization that contains the PI scope.
     * Actual access-token refresh is delegated to SeAT's EsiClient.
     */
    public function forCharacter(int $characterId): RefreshToken
    {
        $token = RefreshToken::query()
            ->where('character_id', $characterId)
            ->first();

        if ($token === null) {
            throw new RuntimeException("No SeAT authorization exists for character {$characterId}.");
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
