<?php

namespace EveScout\\SeatPi\\Services;

use RuntimeException;
use Seat\\Eveapi\\Models\\RefreshToken;
use Seat\\Services\\Contracts\\EsiClient;

class SeatTokenResolver
{
    public function __construct(private EsiClient $esi)
    {
    }

    /**
     * Return a valid SeAT-managed access token for a character.
     *
     * RefreshToken and EsiClient are SeAT 5 services. EsiClient refreshes
     * expired credentials using SeAT's stored refresh token; this adapter
     * never reads or stores credentials outside SeAT's own token model.
     */
    public function accessTokenForCharacter(int $characterId): string
    {
        $token = RefreshToken::query()
            ->where('character_id', $characterId)
            ->first();

        if ($token === null) {
            throw new RuntimeException("No active SeAT authorization exists for character {$characterId}.");
        }

        $scope = (string) config('seat-pi.pi_scope', 'esi-planets.manage_planets.v1');
        if (! $token->hasScope($scope)) {
            throw new RuntimeException("Character {$characterId} has not authorized the required ESI scope: {$scope}.");
        }

        $this->esi->setAuthentication($token);
        $accessToken = $this->esi->getValidAccessToken();

        if ($accessToken === '') {
            throw new RuntimeException("SeAT did not return a valid access token for character {$characterId}.");
        }

        // Persist refreshed access/refresh token metadata using SeAT's model.
        $authentication = $this->esi->getAuthentication();
        $token->forceFill([
            'token' => $accessToken,
            'refresh_token' => $authentication->getRefreshToken(),
            'expires_on' => $authentication->getExpiresOn(),
        ])->save();

        return $accessToken;
    }
}
