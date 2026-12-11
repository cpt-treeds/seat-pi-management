# SeAT PI Management

A SeAT 5 plugin for opt-in Planetary Industry (PI) colony reporting.

## Target platform

- SeAT **5.0.107**
- PHP 8.2 / Laravel 10 (SeAT 5 dependency line)
- MySQL or MariaDB as configured by SeAT
- EVE Online ESI authorization with `esi-planets.manage_planets.v1`

Each pilot must authorize each character whose private PI data should be included. A director token cannot read other pilots' private colony layouts. ESI also does not expose a complete PI inventory or production ledger; stock values therefore remain manually maintained.

## Docker

**Local development:** follow [the SeAT Docker development instructions](src/docker/README.md). SeAT 5's developer image supports local packages mounted in `packages/` and configured through `packages/override.json`.

**Published installation:** after this package is published to Packagist (or another Composer repository configured in the SeAT image), add it to `SEAT_PLUGINS` in `/opt/seat-docker/.env`:

```dotenv
SEAT_PLUGINS=cpt-treeds/seat-pi-management
```

Append to any existing comma-separated plugin list. Then rebuild using the compose files that match your deployment:

```bash
# Traefik
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d

# Or reverse proxy
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.proxy.yml up -d
```

See the official [SeAT community package guide](https://eveseat.github.io/docs/community_packages/) and [SeAT 5 Docker guide](https://eveseat.github.io/docs/installation/docker_installation/).

## Composer installation

After the package has been merged/released, require it from the SeAT application project:

```bash
composer require cpt-treeds/seat-pi-management
php artisan migrate
php artisan seat:pi:enroll
php artisan seat:pi:sync
```

To test this development branch before a release:

```bash
composer config repositories.seat-pi vcs https://github.com/cpt-treeds/seat-pi-management
composer require cpt-treeds/seat-pi-management:dev-work/seat-5.0.107-docker
```

## EVE SSO and permissions

Enable `esi-planets.manage_planets.v1` in the SeAT EVE SSO scope configuration. Pilots must re-authorize their characters after the scope is enabled. The `seat:pi:enroll` command imports only characters whose SeAT refresh-token record contains this scope.

Routes are protected by SeAT authentication and the package abilities `seat-pi.view` and `seat-pi.manage`. Assign these abilities to the appropriate SeAT roles before exposing the pages to users.

## Commands

- `php artisan seat:pi:enroll` — register characters authorized for the PI scope.
- `php artisan seat:pi:sync` — retrieve the authorized characters' colony layouts.
- `php artisan seat:pi:prices` — refresh ESI market prices.

## Configuration

- `SEAT_PI_DISCORD_WEBHOOK_URL` (optional)
- `SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12)
- `SEAT_PI_MARKET_REGION_ID` (default 10000002)
- `SEAT_PI_MARKET_REFRESH_MINUTES` (default 60)

## Implementation limits and validation

The SeAT token adapter uses SeAT's `RefreshToken` model and `EsiClient` contract to verify `esi-planets.manage_planets.v1` and refresh access tokens through SeAT. Each pilot must authorize each character individually.

The package is not yet certified for production: Composer resolution, package discovery, migrations, EVE SSO enrollment and live ESI synchronization still need end-to-end verification in a real SeAT 5.0.107 staging instance.

PI inventory/production data is not available from ESI; those figures must be entered into the manual stock ledger. Alliance coverage includes only pilots who authorize their own characters.

Run local checks with:

```bash
composer validate --strict
composer install
vendor/bin/phpunit
```
