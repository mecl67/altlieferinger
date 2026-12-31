#!/usr/bin/env bash
# Laeuft auf dem Server: activate.sh <wurzel> <release> <php>
set -euo pipefail
ROOT=$1; RELEASE=$2; PHP=${3:-php}; SHARED=$ROOT/shared

for file in backend.env frontend.env; do
    [ -f "$SHARED/$file" ] || { echo "Es fehlt: $SHARED/$file"; exit 1; }
done
[ -d "$SHARED/images" ] || { echo "Es fehlt: $SHARED/images"; exit 1; }
mkdir -p "$SHARED"/storage/{app/private,logs,framework/{cache/data,sessions,views}}

ln -sfn "$SHARED/backend.env" "$RELEASE/backend/.env"
ln -sfn "$SHARED/storage" "$RELEASE/backend/storage"
ln -sfn "$SHARED/frontend.env" "$RELEASE/frontend/.env"
ln -sfn "$SHARED/images" "$RELEASE/frontend/public/images"
if [ -d "$SHARED/pdfs" ]; then ln -sfn "$SHARED/pdfs" "$RELEASE/frontend/public/pdfs"; fi

cd "$RELEASE/backend"
"$PHP" artisan migrate --force
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache

ln -sfn "$RELEASE" "$ROOT/current"
echo "Aktiv: $RELEASE"
# Die letzten fuenf Versionen behalten.
ls -1dt "$ROOT"/releases/*/ | tail -n +6 | xargs -r rm -rf --
