#!/bin/sh
set -eu

# Controlled reset helper for the isolated lab containers.
# Labs are not publicly exposed, so reset runs inside each lab container.

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
PROJECT_DIR=$(CDPATH= cd -- "$SCRIPT_DIR/.." && pwd)

cd "$PROJECT_DIR"

docker compose --profile labs exec -T lab_vulnerable php /var/www/html/reset.php --confirm-reset
docker compose --profile labs exec -T lab_secure php /var/www/html/reset.php --confirm-reset

echo "Both isolated lab databases have been reset to dummy seed data."
