# SeAT PI Management

SeAT 5 package for opt-in Planetary Industry colony management and reporting.

## Credits

SeAT PI Management is created and maintained by **Cpt Treeds**.

- GitHub: [@cpt-treeds](https://github.com/cpt-treeds)
- Project: [cpt-treeds/seat-pi-management](https://github.com/cpt-treeds/seat-pi-management)

## Target platform

- SeAT 5.0.107 (Laravel 10)
- PHP 8.2+
- MySQL/MariaDB provided by SeAT
- SeAT EVE SSO scope: \`esi-planets.manage_planets.v1\`

Every pilot must authorize each character whose private PI data should be included.
The plugin associates each enrolled character with the SeAT account that owns its
\`RefreshToken.user_id\`. Web dashboards, colony lists, and manual stock updates are
scoped to the currently authenticated SeAT user. Characters belonging to another
SeAT user are not included in that user's views.

Corporation/alliance reporting is limited to the opted-in characters owned by the
current SeAT account. ESI does not provide a complete PI inventory or production
ledger, so manually recorded stock remains separate from the ESI colony layout.

## Standalone Docker Compose

A separate, self-contained SeAT 5 stack is included for testing or running this plugin without an existing SeAT installation. It starts the official SeAT application, MariaDB and Redis, and mounts this repository as a local SeAT package.

See [docker/README.md](docker/README.md) for requirements, setup, EVE SSO configuration, migrations, commands, backups and troubleshooting.

Quick start from the repository root:

```bash
chmod +x docker/install.sh
./docker/install.sh
```

This creates a local `.env` with generated secrets and starts the stack. The default web binding is `127.0.0.1:8080`. This stack has its own persistent database and storage volumes and does not connect to an existing SeAT deployment.

## Docker development

For local development in the official SeAT Docker repository, follow
[src/docker/README.md](src/docker/README.md). It documents local package mounting
and the developer \`packages/override.json\` workflow.

For a published package, add \`cpt-treeds/seat-pi-management\` to
\`SEAT_PLUGINS\` in \`/opt/seat-docker/.env\`, preserving any existing entries,
then rebuild the stack using the compose variant that matches your setup.
See the official [SeAT community package guide](https://eveseat.github.io/docs/community_packages/)
and [SeAT Docker guide](https://eveseat.github.io/docs/installation/docker_installation/).

## Installation and upgrade

After updating the package code, run the package migrations and enroll characters
again so existing PI character records receive their SeAT account owner ID:

\`\`\`bash
php artisan migrate
php artisan seat:pi:enroll
php artisan seat:pi:sync
php artisan seat:pi:prices
\`\`\`

Enable \`esi-planets.manage_planets.v1\` in SeAT's EVE SSO scope configuration.
Pilots must authorize/re-authorize the characters they want included.

For Docker installations, run the same Artisan commands inside the SeAT front
container, for example:

\`\`\`bash
docker exec seat-docker-front-1 php artisan migrate
docker exec seat-docker-front-1 php artisan seat:pi:enroll
docker exec seat-docker-front-1 php artisan seat:pi:sync
\`\`\`

## SeAT integration

This package follows the official SeAT package development conventions:

- Service provider extends \`Seat\\Services\\AbstractSeatPlugin\`.
- Uses \`registerPermissions()\` for \`seat-pi.view\`, \`seat-pi.manage\` and \`seat-pi.finance\`.
- Registers its sidebar through \`package.sidebar\`.
- Registers recurring commands through \`registerDatabaseSeeders()\` and \`AbstractScheduleSeeder\`.
- Uses SeAT's \`RefreshToken\` model and \`Seat\\Services\\Contracts\\EsiClient\`
  for authenticated ESI calls, access-token refresh, datasource, cache and logging.

## Access and data isolation

Assign the \`seat-pi.view\`, \`seat-pi.manage\` and \`seat-pi.finance\` permissions
to the relevant SeAT roles. Routes are protected by SeAT authentication and
the corresponding permission gates.

The character table stores the owning SeAT \`user_id\`. Enrollment reads this from
the SeAT refresh token. The dashboard, planet listing, stock summary, and manual
stock adjustment endpoint all filter by the authenticated user's ID. Existing
installations must run \`php artisan migrate\` followed by \`php artisan seat:pi:enroll\`
to backfill ownership from current SeAT refresh tokens. Records without a resolvable
owner remain hidden until they can be enrolled.

## Production and extractor information

The planet view lists all synchronized colonies for the current SeAT account and
shows extractor product type IDs and expiry timestamps when those fields are
present in the ESI planet layout. Expiring extractors within
\`SEAT_PI_ALERT_EXTRACTOR_HOURS\` (default 12) are marked for restart; expired
extractors are marked as expired. The plugin does not fabricate a countdown when
ESI does not return an expiry timestamp.

PI inventory and a full production ledger are not exposed by ESI. Stock counts
and production/transfer movements must therefore be entered manually. The current
extractor view reports product type IDs rather than localized product names.

## Configuration

- \`SEAT_PI_DISCORD_WEBHOOK_URL\` (optional)
- \`SEAT_PI_ALERT_EXTRACTOR_HOURS\` (default 12)

## Current validation status

A complete live test still requires installation in a real SeAT 5.0.107 Docker
stack, including EVE SSO authorization and ESI requests.
