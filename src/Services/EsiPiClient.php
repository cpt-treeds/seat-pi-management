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

    public function findSolarSystem(string $name): ?array
    {
        $result = $this->request(
            'post',
            '/universe/ids/',
            [],
            null,
            ['names' => [$name]]
        );

        foreach ($result['systems'] ?? [] as $system) {
            if (strcasecmp((string) ($system['name'] ?? ''), trim($name)) === 0) {
                return $system;
            }
        }

        return null;
    }

    public function solarSystem(int $solarSystemId): array
    {
        return $this->request(
            'get',
            '/universe/systems/{system_id}/',
            ['system_id' => $solarSystemId]
        );
    }

    public function universePlanet(int $planetId): array
    {
        return $this->request(
            'get',
            '/universe/planets/{planet_id}/',
            ['planet_id' => $planetId]
        );
    }

    public function universeType(int $typeId): array
    {
        return $this->request(
            'get',
            '/universe/types/{type_id}/',
            ['type_id' => $typeId]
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
        ?RefreshToken $token = null,
        array $body = []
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
            $client->getValidAccessToken();
        }

        if ($body !== []) {
            $client->setBody($body);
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

        if ($body instanceof \stdClass) {
            $body = get_object_vars($body);
        }

        if (! is_array($body)) {
            throw new RuntimeException('Unexpected ESI response body: expected an object or array.');
        }

        return $this->normalizeValue($body);
    }

    /**
     * Convert nested stdClass instances too. ESI list endpoints commonly return
     * an array whose individual entries are stdClass objects.
     */
    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->normalizeValue($item);
            }
        }

        return $value;
    }
}
