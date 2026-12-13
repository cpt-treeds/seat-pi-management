# SeAT PI Management

SeAT 5 package for opt-in Planetary Industry colony management and reporting.

## Target platform

- SeAT 5.0.107 (Laravel 10)
- PHP 8.2+
- MySQL/MariaDB provided by SeAT
- SeAT EVE SSO scope: `esi-planets.manage_planets.v1`

Every pilot must authorize each character whose private PI data should be included.
The plugin associates each enrolled character with the SeAT account that owns its
`RefreshToken.user_id`. Web dashboards, colony lists, and manual stock updates are
scoped to the currently authenticated SeAT user. Characters belonging to another
SeAT user are not included in that user's views.

Corporation/alliance reporting is limited to the opted-in characters owned by the
current SeAT account. ESI does not provide a complete PI inventory or production
ledger, so manually recorded stock remains separate from the ESI colony layout.

## Docker development

For local development in the official SeAT Docker repository, follow
[src/docker/README.md](src/docker/README.md). It documents local package mounting
and the developer `packages/override.json` workflow.

For a published package, add `cpt-treeds/seat-pi-management` to
`SEAT_PLUGINS` in `/opt/seat-docker/.env`, preserving any existing entries,
then rebuild the stack using the compose variant that matches your setup.
See the official [SeAT community package guide](https://eveseat.github.io/docs/community_packages/)
and [SeAT Docker guide](https://eveseat.github.io/docs/installation/docker_installation/).

## Installation and upgrade

After updating the package code, run the package migrations and enroll characters
again so existing PI character records receive their SeAT account owner ID:

```bash
php artisan migrate
php artisan seat:pi:enroll
php artisan seat:pi:sync
php artisan seat:pi:prices
```

Enable `esi-planets.manage_planets.v1` in SeAT's EVE SSO scope configuration.
Pilots must authorize/re-authorize the characters they want included.

For Docker installations, run the same Artisan commands inside the SeAT front
container, for example:

```bash
docker exec seat-docker-front-1 php artisan migrate
docker exec seat-docker-front-1 php artisan seat:pi:enroll
docker exec seat-docker-front-1 php artisan seat:pi:sync
```

## SeAT integration

This package follows the official SeAT package development conventions:

- Service provider extends `Seat\\Services\\AbstractSeatPlugin`.
- Uses `registerPermissions()` for `seat-pi.view`, `seat-pi.manage` and `seat-pi.finance`.
- Registers its sidebar through `package.sidebar`.
- Registers recurring commands through `registerDatabaseSeeders()` and `AbstractScheduleSeeder`.
- Uses SeAT's `RefreshToken` model and `Seat\\Services\\Contracts\\EsiClient`
  for authenticated ESI calls, access-token refresh, datasource, cache and logging.

## Access and data isolation

Assign the `seat-pi.view`, `seat-pi.manage` and `seat-pi.finance` permissions
to the relevant SeAT roles. Routes are protected by SeAT authentication and
the corresponding permission gates.

The character table stores the owning SeAT `user_id`. Enrollment reads this from
the SeAT refresh token. The dashboard, planet listing, stock summary, and manual
stock adjustment endpoint all filter by the authenticated user's ID. Existing
installations must run `php artisan migrate` followed by `php artisan seat:pi:enroll`
to backfill ownership from current SeAT refresh tokens. Records without a resolvable
owner remain hidden until they can be enrolled.

## Automatic synchronization schedule

SeAT's database-backed plugin scheduler runs PI character enrollment
(`seat:pi:enroll`) and colony synchronization (`seat:pi:sync`) every 10 minutes
(`*/10 * * * *`). PI market prices (`seat:pi:prices`) refresh once per hour
(`0 * * * *`). All scheduled tasks disable overlapping runs. The SeAT scheduler/
cron service must be running for these scheduled commands to execute. The EVE SSO
scope itself is not renewed by the scheduler; each character must authorize the
`esi-planets.manage_planets.v1` scope in SeAT.

## Production and extractor information

The planet view lists all synchronized colonies for the current SeAT account and
shows extractor product type IDs and expiry timestamps when those fields are
present in the ESI planet layout. Expiring extractors within
`SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12) are marked for restart; expired
extractors are marked as expired. The plugin does not fabricate a countdown when
ESI does not return an expiry timestamp.

PI inventory and a full production ledger are not exposed by ESI. The planet
layout can include stored `contents`, but ESI only recalculates PI data after the
colony is viewed in the EVE client and caches the endpoint for up to 600 seconds.
The plugin polls every 10 minutes, records when it last checked the layout and
when it last observed a quantity change, and displays both timestamps. Polling
cannot force EVE/ESI to generate fresher inventory data. Stock counts and
production/transfer movements not returned by ESI must therefore be entered
manually. The current extractor view reports product type IDs rather than
localized product names.

## Configuration

- `SEAT_PI_DISCORD_WEBHOOK_URL` (optional)
- `SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12)

## Publishing and installing from GitHub

The repository is structured as a Composer `seat-plugin` package and declares
its Laravel service provider for package discovery. To make it installable by
other SeAT Docker users, the maintainer must first submit this repository once
to [Packagist](https://packagist.org/packages/submit) and enable the Packagist
GitHub hook for automatic updates. A GitHub release/tag should be created only
after the clean-install test below succeeds.

Once Packagist has indexed the package and a version has been tagged, add
`cpt-treeds/seat-pi-management` to the comma-separated `SEAT_PLUGINS` value in
`/opt/seat-docker/.env`, preserving other plugins, and rebuild the SeAT Docker
stack using the compose files for that installation. Then run the migration
and schedule seed commands documented above. Do not use the local development
`packages/override.json` workflow for production installs.

## Release validation

GitHub Actions checks Composer metadata and PHP syntax on each push and pull
request. A complete release test still requires a clean SeAT 5.0.107 Docker
installation, including Composer package discovery, migrations, EVE SSO
authorization and real ESI requests. This repository has not yet been verified
against a clean external installation.

## Credits

SeAT PI Management is created and maintained by [Cpt Treeds](https://github.com/cpt-treeds).
