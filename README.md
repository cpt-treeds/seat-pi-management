# SeAT PI Management

A SeAT 5 plugin for opt-in Planetary Industry (PI) colony reporting.

## Target platform

- SeAT **5.0.107** (and compatible SeAT 5 releases)
- PHP 8.2 / Laravel 11
- MySQL or MariaDB as configured by SeAT
- EVE Online ESI authorization with `esi-planets.manage_planets.v1`

Each pilot must authorize each character whose private PI data should be included. A director token cannot read other pilots' private colony layouts. ESI also does not expose a complete PI inventory or production ledger; stock values therefore remain manually maintained.

## Docker (SeAT 5.x)

The supported SeAT Docker plugin mechanism is `SEAT_PLUGINS` in `/opt/seat-docker/.env`; SeAT Docker installs package names and rebuilds the affected containers. The package must first be available through Packagist (or another Composer repository configured in the SeAT image).

After publishing this Composer package:

1. Back up the SeAT database and `/opt/seat-docker/.env`.
2. Add the package name to `SEAT_PLUGINS` in `/opt/seat-docker/.env`:

   ```dotenv
   SEAT_PLUGINS=cpt-treeds/seat-pi-management
   ```

   If `SEAT_PLUGINS` already contains plugins, append this package separated by a comma; do not replace the existing list.
3. From `/opt/seat-docker`, rebuild using the compose files that match your deployment:

   ```bash
   # Traefik
   docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d

   # Or an existing reverse proxy
   docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.proxy.yml up -d
   ```
4. Check the frontend logs and run the SeAT migrations in the `front` container:

   ```bash
   docker compose exec front php artisan package:discover
   docker compose exec front php artisan migrate
   docker compose exec front php artisan list | grep seat:pi
   ```

See the official [SeAT Docker plugin installation guide](https://eveseat.github.io/docs/community_packages/) and [SeAT 5 Docker guide](https://eveseat.github.io/docs/installation/docker_installation/).

For development before publishing, use a Composer VCS/path repository in a development SeAT checkout or build a custom SeAT image that includes this repository. Do not copy an `override.json` into the Docker repository: that is not the documented SeAT 5 community-plugin installation mechanism.

## Composer installation (non-Docker)

In the SeAT application project, configure the Git repository and require the package:

```bash
composer config repositories.seat-pi vcs https://github.com/cpt-treeds/seat-pi-management
composer require cpt-treeds/seat-pi-management
php artisan migrate
php artisan seat:pi:enroll
php artisan seat:pi:sync
```

## EVE SSO and permissions

Enable `esi-planets.manage_planets.v1` in the SeAT EVE SSO scope configuration. Pilots must re-authorize their characters after the scope is enabled. Access is opt-in and per character.

Routes are protected by SeAT authentication and the package abilities `seat-pi.view` and `seat-pi.manage`. Assign these abilities to the appropriate SeAT roles before exposing the pages to users.

## Configuration

- `SEAT_PI_DISCORD_WEBHOOK_URL` (optional)
- `SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12)
- `SEAT_PI_MARKET_REGION_ID` (default 10000002)
- `SEAT_PI_MARKET_REFRESH_MINUTES` (default 60)

## Current implementation limits

The package is not yet certified for production. The SeAT 5 token adapter now uses SeAT's `RefreshToken` model and `EsiClient` contract to verify `esi-planets.manage_planets.v1` and refresh access tokens through SeAT. Run `php artisan seat:pi:enroll` to register authorized characters, then `php artisan seat:pi:sync` to retrieve their colonies. These integrations still need end-to-end verification against a real SeAT 5.0.107 staging instance before production use.

PI inventory/production data is not available from ESI; those figures must be entered into the manual stock ledger. Alliance coverage includes only pilots who opt in and authorize their own characters.

Run local checks with:

```bash
composer validate --strict
composer install
vendor/bin/phpunit
```
