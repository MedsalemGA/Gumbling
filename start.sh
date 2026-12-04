#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "=== Le Musée des Paris Temporels • 2046 ==="

for cmd in php composer node npm; do
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "Erreur : '$cmd' est requis mais introuvable dans le PATH." >&2
    exit 1
  fi
done

echo "[1/2] Préparation du backend Laravel (SQLite)..."
cd "$ROOT_DIR/backend"
if [ ! -d vendor ]; then
  composer install --no-interaction
fi
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate
fi
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
fi
php artisan migrate --seed --force

php artisan serve --host=127.0.0.1 --port=8000 &
BACKEND_PID=$!
trap 'kill "$BACKEND_PID" 2>/dev/null || true' EXIT INT TERM

echo "[2/2] Préparation du frontend Angular..."
cd "$ROOT_DIR/frontend"
if [ ! -d node_modules ]; then
  npm install
fi

echo "Backend API  : http://localhost:8000/api/inventions"
echo "Application  : http://localhost:4200"
npm start
