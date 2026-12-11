# SeAT 5.0.107 Docker development

The official SeAT Docker development image supports local packages from the
host checkout's mounted `packages/` directory. It reads
`packages/override.json` and merges its autoload/provider declarations into
SeAT. This is a development workflow; it does not install Composer dependencies.

1. Start a SeAT 5 Docker stack using the official installation guide.
2. In the Docker checkout on the host, place this repository at:

   ```text
   packages/cpt-treeds/seat-pi-management/
   ```

3. Copy this repository's `src/docker/override.json` to
   `packages/override.json`. If that file already exists, merge the
   `autoload` mapping and provider entry rather than replacing other packages.
4. Restart the containers so the override is loaded:

   ```bash
   docker compose up -d
   ```

5. Check that the provider and commands are loaded, then run migrations:

   ```bash
   docker exec front php artisan package:discover
   docker exec front php artisan migrate
   docker exec front php artisan list | grep seat:pi
   ```

6. Confirm the EVE SSO authorization profile includes
   `esi-planets.manage_planets.v1`. Each pilot must authorize (or re-authorize)
   the PI character(s) they want to contribute. Then run:

   ```bash
   docker exec front php artisan seat:pi:enroll
   docker exec front php artisan seat:pi:sync
   docker exec front php artisan seat:pi:prices
   ```

7. Seed SeAT's package schedules if they are not yet present:

   ```bash
   docker exec front php artisan db:seed --class="Seat\\Services\\Database\\Seeders\\PluginDatabaseSeeder"
   ```

The override loads the plugin source but does not install Composer dependencies.
This package relies on SeAT 5 core packages (`eveseat/services`,
`eveseat/eveapi` and `eveseat/web`) that are already present in the SeAT
application. Do not add a dependency that is not available in the running SeAT
image without also adding it through a proper Composer-based installation.

## Published/production Docker installation

For a published release, use SeAT Docker's `SEAT_PLUGINS` setting in
`/opt/seat-docker/.env` instead of the local source override:

```dotenv
SEAT_PLUGINS=cpt-treeds/seat-pi-management
```

Append to any existing comma-separated plugin list. Then rebuild with the
compose files matching your deployment. The package must first be published to
Packagist or another Composer repository reachable by the SeAT image.

See the official [SeAT developer installation guide](https://eveseat.github.io/docs/developer_guides/developer_installation/)
and [community package guide](https://eveseat.github.io/docs/community_packages/).


## Janice market price provider

The PI price refresh command keeps ESI average/adjusted prices as a fallback and,
when a Janice API key is configured, overrides available item prices with
Janice's five-day median sell price. The default Janice market is Amarr
(market ID 115); change it if you want another Janice market.

Add these values to the SeAT application's environment file (for the Docker
installation above, normally `/opt/seat-docker/.env`):

```dotenv
SEAT_PI_JANICE_API_KEY=your_new_janice_api_key
SEAT_PI_JANICE_MARKET=115
```

Never commit the API key to Git. After changing environment values, recreate or
restart the SeAT application container and refresh Laravel's cached config:

```bash
docker exec seat-docker-front-1 php artisan config:clear
docker exec seat-docker-front-1 php artisan seat:pi:prices
```
