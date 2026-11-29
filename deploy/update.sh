#!/usr/bin/env bash
#
# Pull the latest code and restart both copies of Grant Tracker.
# Usage (as root):  bash /opt/grant-tracker/deploy/update.sh

set -euo pipefail

APP_DIR=/opt/grant-tracker
ENV_DIR=/etc/grant-tracker

[[ $EUID -eq 0 ]] || { echo "Please run as root." >&2; exit 1; }

compose() {
    local project=$1; shift
    docker compose --project-directory "$APP_DIR" -p "gt-$project" --env-file "$ENV_DIR/$project.env" "$@"
}

git -C "$APP_DIR" pull --ff-only

echo "==> Rebuilding and restarting the private copy"
compose private up -d --build --wait

echo "==> Restarting the demo"
compose demo up -d --wait

docker image prune -f >/dev/null
echo "==> Done"
