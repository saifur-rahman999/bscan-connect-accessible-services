#!/bin/sh
set -eu

# Migrations and the demo seed take a session-level lock. Use the direct
# Neon connection here if requests use the pooled connection.
DB_URL="${BSCAN_MIGRATION_DB_URL:-${DB_URL:-}}" php /app/deploy/ethiodeploy/prepare.php

exec frankenphp run --config /etc/frankenphp/Caddyfile
