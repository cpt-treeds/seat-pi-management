<?php

namespace EveScout\SeatPi\Services;

use RuntimeException;
use Seat\Eveapi\Models\RefreshToken;
use Seat\Services\Contracts\EsiClient;
use Seat\Services\Contracts\EsiResponse;
use Throwable;

class EsiPiClient
{
    private const COMPATIBILITY_DATE = '2025-07-20';

    public function planets(int $characterId, RefreshToken $token): array
    {
        return $this->request(
            'get',
            '/characters/{character_id}/planets/',
            ['character_id' => $characterId],
            $token
        );
    }

    public function planet(int $characterId, int $planetId, RefreshToken $token): array
    {
        return $this->request(
            'get',
            '/characters/{character_id}/planets/{planet_id}/',
            ['character_id' => $characterId, 'planet_id' => $planetId],
            $token
        );
    }

    public function marketPrices(): array
    {
        return $this->request('get', '/markets/prices/');
    }

    /**
     * Use the same ESI client, SSO credentials, cache, datasource, logging,
     * compatibility-date handling and token refresh service as SeAT core.
     *
     * @throws Throwable
     */
    private function request(
        string $method,
        string $uri,
        array $uriData = [],
        ?RefreshToken $token = null
    ): array {
        /** @var EsiClient $client */
        $client = app(EsiClient::class);
        $client->setCompatibilityDate(self::COMPATIBILITY_DATE);

        if ($token !== null) {
            $scope = (string) config('seat-pi.pi_scope', 'esi-planets.manage_planets.v1');
            if (! $token->hasScope($scope)) {
                throw new RuntimeException(
                    "Character {$token->character_id} has not authorized the required ESI scope: {$scope}."
                );
            }

            $client->setAuthentication($token);

            // This refreshes expired credentials through SeAT's SSO client.
            $client->getValidAccessToken();
        }

        $response = $client->invoke($method, $uri, $uriData);

        if ($token !== null) {
            $this->persistRefreshedToken($client, $token);
        }

        if ($response->isFailed()) {
            throw new RuntimeException(sprintf(
                'ESI request %s %s failed (HTTP %d): %s',
                strtoupper($method),
                $uri,
                $response->getStatusCode(),
                $response->error()
            ));
        }

        return $this->normalizeBody($response);
    }

    private function persistRefreshedToken(EsiClient $client, RefreshToken $token): void
    {
        $authentication = $client->getAuthentication();

        $token->setAccessToken($authentication->getAccessToken());
        $token->setRefreshToken($authentication->getRefreshToken());
        $token->setExpiresOn($authentication->getExpiresOn());
        $token->save();
    }

    private function normalizeBody(EsiResponse $response): array
    {
        $body = $response->getBody();

        if (is_array($body)) {
            return $body;
        }

        return json_decode(
            json_encode($body, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
