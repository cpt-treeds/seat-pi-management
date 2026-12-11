<?php

namespace EveScout\SeatPi\Services;

use RuntimeException;

/**
 * SeAT integration adapter.
 *
 * SeAT's token/character model APIs are version-sensitive. Bind this contract
 * to the exact SeAT 5 minor release in your host application. The safe default
 * intentionally fails closed rather than querying private character data
 * without a properly authorized token.
 */
class SeatTokenResolver
{
    public function accessTokenForCharacter(int $characterId): string
    {
        throw new RuntimeException(
            "SeatTokenResolver is not bound to this SeAT 5 installation. " .
            "Implement the adapter using SeAT's supported token service and " .
            "verify scope esi-planets.manage_planets.v1."
        );
    }
}
