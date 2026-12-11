#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if ! command -v openssl >/dev/null 2>&1; then
  echo "OpenSSL is required to generate local secrets." >&2
  exit 1
fi
if ! command -v docker >/dev/null 2>&1; then
  echo "Docker is required. Install Docker Engine and the Compose plugin first." >&2
  exit 1
fi
if ! docker compose version >/dev/null 2>&1; then
  echo "Docker Compose v2 is required (docker compose)." >&2
  exit 1
fi

if [[ ! -f .env ]]; then
  cp docker/.env.example .env
  APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
  DB_PASSWORD="$(openssl rand -hex 24)"
  if [[ "$OSTYPE" == "darwin"* ]]; then
    sed -i '' "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    sed -i '' "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASSWORD|" .env
  else
    sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASSWORD|" .env
  fi
  echo "Created .env with a generated application key and database password."
else
  echo "Keeping existing .env; no secrets were changed."
fi

if grep -q '^EVE_CLIENT_ID=$' .env || grep -q '^EVE_CLIENT_SECRET=$' .env; then
  echo "NOTE: Configure EVE_CLIENT_ID and EVE_CLIENT_SECRET in .env before completing EVE SSO setup."
fi

docker compose config --quiet
docker compose up -d

echo
echo "SeAT containers are starting."
echo "Open the URL configured by APP_URL after startup."
echo "When the front container is ready, run:"
echo "  docker compose exec front php artisan migrate --force"
echo "  docker compose exec front php artisan package:discover"
echo
echo "View startup logs with: docker compose logs -f front"
