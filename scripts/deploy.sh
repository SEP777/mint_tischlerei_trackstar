#!/bin/sh
# Aktualisiert Trackstar auf dem Server. Wird von GitHub Actions per SSH aufgerufen,
# kann aber auch von Hand laufen: sh /opt/trackstar/scripts/deploy.sh
set -e
cd /opt/trackstar

git pull --ff-only
docker compose up -d --build     # Migrationen laufen beim Start des Containers automatisch
docker image prune -f            # alte Images aufräumen, sonst läuft die Platte voll

echo "Deploy fertig: $(git log -1 --format='%h %s')"
