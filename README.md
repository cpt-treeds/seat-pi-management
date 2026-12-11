# SeAT PI Management

SeAT 5 package for opt-in Planetary Industry colony management and reporting.

## Target platform

- SeAT 5.0.107 (Laravel 10)
- PHP 8.2+
- MySQL/MariaDB provided by SeAT
- SeAT EVE SSO scope: `esi-planets.manage_planets.v1`

Every pilot must authorize each character whose private PI data should be included. Corporation/alliance reporting can include only opted-in characters. ESI does not provide a complete PI inventory or production ledger, so manually recorded stock remains separate from the ESI colony layout.

## Docker development

For local development in the official SeAT Docker repository, follow
[src/docker/README.md](src/docker/README.md). It documents local package mounting
and the developer `packages/override.json` workflow.

For a published package, add `cpt-treeds/seat-pi-management` to
`SEAT_PLUGINS` in `/opt/seat-docker/.env`, preserving any existing entries,
then rebuild the stack using the compose variant that matches your setup.
See the official [SeAT community package guide](https://eveseat.github.io/docs/community_packages/)
and [SeAT Docker guide](https://eveseat.github.io/docs/installation/docker_installation/).

## Installation

In an existing SeAT 5 application, install the package from its Composer repository.
For this branch during development:

```bash
composer config repositories.seat-pi vcs https://github.com/cpt-treeds/seat-pi-management
composer require cpt-treeds/seat-pi-management:dev-work/seat-5.0.107-docker
php artisan migrate
```

Enable `esi-planets.manage_planets.v1` in SeAT's EVE SSO scope configuration. Pilots
must authorize/re-authorize the characters they want included. Then enroll
authorized characters and run an initial synchronization:

```bash
php artisan seat:pi:enroll
php artisan seat:pi:sync
php artisan seat:pi:prices
```

The SeAT package scheduler seeds recurring character enrollment, PI synchronization
and market-price refresh jobs using `AbstractScheduleSeeder`.

## SeAT integration

This package follows the official SeAT package development conventions:

- Service provider extends `Seat\Services\AbstractSeatPlugin`.
- Uses `registerPermissions()` for `seat-pi.view`, `seat-pi.manage` and
  `seat-pi.finance`.
- Registers its sidebar through `package.sidebar`.
- Registers recurring commands through `registerDatabaseSeeders()` and
  `AbstractScheduleSeeder`.
- Uses SeAT's `RefreshToken` model and `Seat\Services\Contracts\EsiClient`
  for authenticated ESI calls, access-token refresh, datasource, cache and logging.

## Access

Assign the `seat-pi.view`, `seat-pi.manage` and `seat-pi.finance` permissions
to the relevant SeAT roles. Routes are protected by SeAT authentication and
the corresponding permission gates.

## Configuration

- `SEAT_PI_DISCORD_WEBHOOK_URL` (optional)
- `SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12)
- `SEAT_PI_MARKET_REGION_ID` (default 10000002)
- `SEAT_PI_MARKET_REFRESH_MINUTES` (default 60)

## Current validation status

The package/provider, permission, menu, scheduler and ESI integrations have been
adapted to SeAT's documented package APIs. Static PHP/Composer metadata checks
run in GitHub Actions. A complete live test still requires installation in a
real SeAT 5.0.107 Docker stack, including EVE SSO authorization and ESI requests.

PI inventory and a full production ledger are not exposed by ESI. Stock counts
and production/transfer movements must therefore be entered manually. Extractor
expiry information is shown only when ESI returns an actual expiry timestamp.
