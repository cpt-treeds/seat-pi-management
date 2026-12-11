# Standalone Docker Compose

This directory contains a self-contained SeAT 5 test/deployment stack for PI Management. It runs the official SeAT application image together with MariaDB and Redis, and mounts this repository into SeAT as a local development package. You do not need an existing `/opt/seat-docker` checkout.

> This is a standalone SeAT installation. It has its own database and storage volumes; it does not connect to or modify another SeAT instance.

## Requirements

- Docker Engine
- Docker Compose v2 (`docker compose`)
- A Linux host or another Docker-compatible environment
- An EVE Online developer application for EVE SSO

## Quick start

From the repository root:

```bash
chmod +x docker/install.sh
./docker/install.sh
```

The helper creates a local `.env` from `docker/.env.example`, generates a unique Laravel application key and database password, validates the Compose configuration, and starts the stack.

The web service binds to `127.0.0.1:8080` by default. Open [http://localhost:8080](http://localhost:8080) on the Docker host. To expose the service on your network, change `SEAT_BIND_ADDRESS` in `.env` to `0.0.0.0` and configure your firewall appropriately.

## Configure EVE SSO

1. Create an application in the [EVE Developers portal](https://developers.eveonline.com/).
2. Add the callback URL shown by `APP_URL` plus `/auth/eve/callback`. For the default local URL this is `http://localhost:8080/auth/eve/callback`.
3. Put the application's client ID and secret in `.env` as `EVE_CLIENT_ID` and `EVE_CLIENT_SECRET`.
4. Restart the stack: `docker compose up -d`.
5. In SeAT, ensure the EVE SSO scopes include `esi-planets.manage_planets.v1`. Each pilot must authorize the PI characters they want to include.

If you change `APP_URL`, update `EVE_CALLBACK_URL` to match it exactly and update the callback URL in the EVE Developers portal.

## Initialize and use PI Management

Wait until the SeAT front container has completed its first startup. Then run:

```bash
docker compose exec front php artisan package:discover
docker compose exec front php artisan migrate --force
```

The plugin source and its SeAT service provider are mounted into the front, worker and scheduler containers through `docker-compose.yml` and `docker/override.json`.

After signing in and authorizing the relevant characters, run the PI commands:

```bash
docker compose exec front php artisan seat:pi:enroll
docker compose exec front php artisan seat:pi:sync
docker compose exec front php artisan seat:pi:prices
```

The optional Janice API key, market ID, Discord webhook and extractor alert threshold can be configured in `.env`. Never commit `.env` or API keys to Git.

## Operations

```bash
# Status and logs
docker compose ps
docker compose logs -f
docker compose logs -f front

# Restart or stop
docker compose restart
docker compose down

# Update the SeAT image and recreate containers
docker compose pull
docker compose up -d

# Back up the database
docker compose exec -T mariadb sh -c 'exec mariadb-dump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > seat-backup.sql
```

The named volumes `mariadb-data` and `seat-storage` persist data across container recreation. `docker compose down -v` deletes those volumes and permanently removes this stack's database and storage; do not use it unless you intend to reset the installation.

## Troubleshooting

```bash
docker compose logs --tail=200 front
docker compose logs --tail=200 worker
docker compose exec front php artisan migrate:status
docker compose exec front php artisan list | grep seat:pi
```

If the browser shows an HTTP 500 error, inspect the Laravel log in the front container:

```bash
docker compose exec front sh -lc 'tail -n 100 /var/www/seat/storage/logs/laravel-*.log'
```

For SeAT-specific configuration and operational guidance, see the [official SeAT Docker installation guide](https://eveseat.github.io/docs/installation/docker_installation/) and [community package guide](https://eveseat.github.io/docs/community_packages/).
