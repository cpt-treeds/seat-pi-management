<?php

namespace EveScout\SeatPi\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class EsiPiClient
{
    private Client $http;

    public function __construct()
    {
        $this->http = new Client([
            'base_uri' => rtrim(config('seat-pi.esi_base_url'), '/') . '/',
            'timeout' => 25,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => config('seat-pi.esi_user_agent'),
            ],
        ]);
    }

    /**
     * Caller must pass a SeAT-managed, valid access token for this character.
     * Token refresh and credential storage remain SeAT's responsibility.
     */
    public function get(string $path, ?string $accessToken = null): array
    {
        $headers = ['X-Compatibility-Date' => '2025-11-04'];
        if ($accessToken) {
            $headers['Authorization'] = 'Bearer ' . $accessToken;
        }

        try {
            $response = $this->http->get(ltrim($path, '/'), [
                'headers' => $headers,
                'query' => ['datasource' => config('seat-pi.esi_datasource')],
            ]);
            $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : [];
        } catch (GuzzleException|\JsonException $e) {
            Log::warning('SeAT PI ESI request failed', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException('ESI request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function planets(int $characterId, string $token): array
    {
        return $this->get("characters/{$characterId}/planets/", $token);
    }

    public function planet(int $characterId, int $planetId, string $token): array
    {
        return $this->get("characters/{$characterId}/planets/{$planetId}/", $token);
    }

    public function characterAffiliation(int $characterId): array
    {
        $client = new Client(['base_uri' => 'https://esi.evetech.net/latest/', 'timeout' => 15]);
        $response = $client->post('characters/affiliation/', [
            'json' => [$characterId],
            'query' => ['datasource' => config('seat-pi.esi_datasource')],
            'headers' => ['Accept' => 'application/json', 'User-Agent' => config('seat-pi.esi_user_agent')],
        ]);
        $data = json_decode((string) $response->getBody(), true);
        return $data[0] ?? [];
    }

    public function marketPrices(): array
    {
        return $this->get('markets/prices/');
    }
}
