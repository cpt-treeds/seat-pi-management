# SeAT Docker 5.0.107 — local plugin loading

The official SeAT 5 Docker developer workflow loads local packages from the
`packages/` directory through `packages/override.json`.

1. Back up your SeAT database and Docker `.env`.
2. Unpack this project into the Docker repository as:
   `packages/evescout/seat-pi/`
3. Copy `docker/override.json` to `packages/override.json` (merge with any
   existing override; do not overwrite existing entries).
4. Restart the SeAT containers so the local package autoload/provider is loaded.
5. Run the migration in the SeAT app container:
   `docker exec front php artisan migrate`
6. Check that the provider loaded:
   `docker exec front php artisan package:discover`
7. Check the command registration:
   `docker exec front php artisan list | grep seat:pi`

Do not run the sync command against live characters yet. `SeatTokenResolver` is
intentionally a fail-closed adapter and must be wired to the exact SeAT 5.0.107
token service before any private ESI calls can work.

The official docs identify `front` as the SeAT 5.x app container and document
the local `packages/override.json` loader. See:
https://eveseat.github.io/docs/developer_guides/developer_installation/

For permanent Docker installation after publishing this package to Packagist,
use `SEAT_PLUGINS` in `/opt/seat-docker/.env`, then rebuild using the compose
variant that matches your deployment (Traefik or reverse proxy). Do not use
`SEAT_PLUGINS` until this package has a Composer repository/package release.
