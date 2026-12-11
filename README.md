# SeAT PI Management

Corporation/alliance Planetary Industry overview for SeAT 5. This is an installable
Laravel package scaffold with working persistence, scheduled ESI synchronization,
market-price refresh, Discord webhook alerts, role-gated pages and tests.

## Important EVE Online API limitations

* ESI's `GET /characters/{character_id}/planets/` and
  `GET /characters/{character_id}/planets/{planet_id}/` require an OAuth token
  belonging to that character with the `esi-planets.manage_planets.v1` scope.
* A corporation director cannot use one token to read every member's private
  colony layouts. Each participating character must authorize SeAT separately.
* ESI planet data is not a live extractor telemetry feed. Colony layout/expiry
  values can be stale until the character views the colony in-game.
* ESI has no endpoint exposing private planetary launchpad/storage inventories
  or a complete PI production ledger. This package therefore stores the colony
  layout and supports manually entered stock/production adjustments. It does
  not claim to infer inventory that ESI does not provide.
* Corporation/alliance membership is derived from the character affiliation
  endpoint. Alliance reporting aggregates corporations/characters that have
  opted in and authorized their characters; it cannot enumerate every alliance
  member's private PI automatically.

## Requirements

* SeAT 5 installation (Laravel/PHP versions must match your SeAT 5 release)
* PHP 8.2+
* MySQL/MariaDB supported by your SeAT installation
* EVE ESI application credentials are already configured by SeAT
* Optional Discord webhook URL
* Optional market-price source (default ESI market prices endpoint)

## SeAT 5.0.107 Docker local development install

See [`docker/README.md`](docker/README.md) and copy
[`docker/override.json`](docker/override.json) into the Docker repository's
`packages/` directory. The official SeAT 5.x developer workflow uses the `front`
container and the `packages/override.json` mechanism.

SeAT's own default SSO scope list already includes `esi-planets.manage_planets.v1`
in the current web package source; verify this scope is enabled in your own
5.0.107 instance and have pilots re-authorize if it was not enabled at token issue.

## Install

1. Place this package in a private/public Git repository, then require it from
   your SeAT deployment's Composer project:

   ```bash
   composer config repositories.seat-pi vcs https://github.com/YOURORG/seat-pi-management
   composer require eve-scout/seat-pi-management:^0.1
   php artisan migrate
   php artisan seat:pi:sync
   ```

2. Ensure the provider is discovered (the package declares Laravel package
   discovery). If your SeAT deployment disables discovery, register
   `EveScout\\SeatPi\\SeatPiServiceProvider` in the supported provider mechanism
   for that SeAT release.

3. Add `esi-planets.manage_planets.v1` to the SeAT EVE SSO application scopes.
   Users must re-authorize their characters after adding the scope.

4. Configure:
   * `SEAT_PI_DISCORD_WEBHOOK_URL` (optional)
   * `SEAT_PI_ALERT_EXTRACTOR_HOURS` (default 12)
   * `SEAT_PI_MARKET_REGION_ID` (default 10000002, The Forge)
   * `SEAT_PI_MARKET_REFRESH_MINUTES` (default 60)

5. Run the scheduler and queue workers as required by SeAT.

## Access and roles

The UI routes use SeAT's `auth` middleware and package permissions:
`seat-pi.view`, `seat-pi.manage`, `seat-pi.finance`.
Map these permissions to SeAT roles using your installation's role UI. The
package intentionally does not grant corporation-wide access to ordinary users.

## Features

* Dashboard totals across opted-in, authorized characters in corporations and
  alliances represented in the local SeAT database.
* Character/planet list and stored colony layouts.
* Planetary pin/link schematic JSON preserved from ESI.
* PI type catalogue (P0-P4), manual stock ledger and production adjustments.
* Configurable ISK prices, periodic ESI market price refresh.
* Extractor-expiry warnings when ESI returns an expiry timestamp.
* Discord webhook notifications.
* CSV stock export.

## Current implementation status

This archive is a functional package foundation, not a production-certified release.
Two host-specific pieces deliberately fail closed / require integration before live use:

1. `SeatTokenResolver` must be bound to the exact SeAT 5 minor release's supported
   token service. It currently throws rather than guessing at internal SeAT model
   names or exposing credentials unsafely.
2. Character enrollment must populate `seat_pi_characters` from the host SeAT
   character/refresh-token store after the user has authorized the PI scope. This
   package does not fabricate a SeAT character model integration.

The Discord webhook sender and ESI price importer are provided as services/commands;
alert scheduling/threshold dispatch and full market valuation reports are the next
integration layer. The current stock ledger is manually maintained because ESI
does not expose PI inventory.

Before production, add the host adapter and test against a real SeAT 5 staging
instance. Do not treat the dashboard totals as full alliance coverage until every
participating pilot has opted in and authorized their character.

## Development / verification

```bash
composer install
vendor/bin/phpunit
php artisan migrate
```

The package is a first implementation. Validate provider discovery, SeAT character
model integration, permission mapping and the installed SeAT 5 minor release in a
staging environment before production deployment.
