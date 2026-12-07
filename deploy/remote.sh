#!/usr/bin/env bash
# Draait op de TransIP-server na het uploaden. Verwacht APP_PATH en PHP_BIN als omgevingsvariabelen.
set -euo pipefail
cd "$APP_PATH"

if [ ! -f .env ]; then
  echo "::error::Geen .env gevonden in $APP_PATH. Maak die eerst aan (zie deploy/env.production.example)."
  exit 1
fi

# Mappen die niet in git staan maar die Laravel nodig heeft
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache database
[ -f database/database.sqlite ] || touch database/database.sqlite

# Eenmalig: app-sleutel aanmaken als die nog leeg is
grep -q '^APP_KEY=base64:' .env || "$PHP_BIN" artisan key:generate --force

"$PHP_BIN" artisan migrate --force
[ -e public/storage ] || "$PHP_BIN" artisan storage:link
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo "Deploy klaar: $APP_PATH"
