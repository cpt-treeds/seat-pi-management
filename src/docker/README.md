# SeAT 5.0.107 Docker development

This repository supports the official SeAT Docker local-package workflow. The
SeAT 5 developer image reads `packages/override.json` and merges its autoload
and provider entries into the SeAT application.

1. Start a working SeAT 5 Docker stack using the official instructions.
2. Place this repository in the Docker checkout's mounted `packages` directory:

   ```text
   packages/evescout/seat-pi/
   ```

3. Merge this repository's `src/docker/override.json` into
   `packages/override.json`. Preserve existing autoload/provider entries.
4. Rebuild/restart the stack using the compose variant already used by your
   installation:

   ```bash
   # Traefik
   docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d

   # Or reverse proxy
   docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.proxy.yml up -d
   ```

5. Check package discovery and run migrations:

   ```bash
   docker compose exec front php artisan package:discover
   docker compose exec front php artisan migrate
   docker compose exec front php artisan list | grep seat:pi
   ```

6. Enable the EVE SSO scope `esi-planets.manage_planets.v1` in SeAT and have
   each pilot re-authorize the character(s) they want included. Then enroll and
   synchronize authorized characters:

   ```bash
   docker compose exec front php artisan seat:pi:enroll
   docker compose exec front php artisan seat:pi:sync
   ```

7. Open the SeAT web UI and check the package routes after assigning the
   `seat-pi.view` and `seat-pi.manage` abilities to the intended roles.

## Important: private ESI authorization

The PI enrollment command imports only SeAT characters whose stored OAuth
authorization contains `esi-planets.manage_planets.v1`. The token adapter uses
SeAT's own `RefreshToken` model and `EsiClient` to refresh credentials.
Each pilot must authorize each character individually; a corporation director
cannot read other pilots' private colony layouts with their own token.

The code still needs end-to-end testing against a real SeAT 5.0.107 Docker
staging stack before production use.

## Published package installation

Once this package has a Composer release, production Docker installations can
install it via `SEAT_PLUGINS` in `/opt/seat-docker/.env`, for example:

```dotenv
SEAT_PLUGINS=cpt-treeds/seat-pi-management
```

Append to any existing comma-separated plugin list. Then rebuild with the
compose variant for the deployment. See the official [SeAT community package
guide](https://eveseat.github.io/docs/community_packages/) and [developer
installation guide](https://eveseat.github.io/docs/developer_guides/developer_installation/).
