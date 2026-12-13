#!/bin/sh
set -eu

DB_URL="${DB_URL:-${DATABASE_URL:-}}"
DB_DIRECT_HOST="${DB_DIRECT_HOST:-${PGHOST_UNPOOLED:-}}"
export DB_URL DB_DIRECT_HOST
# Migrations and the demo seed take a session-level lock. Use the direct
# Neon connection here when the runtime uses the integration's pooled URL.
DB_URL="${BSCAN_MIGRATION_DB_URL:-${DATABASE_URL_UNPOOLED:-$DB_URL}}" DB_POOLED=false php /app/deploy/ethiodeploy/prepare.php

exec frankenphp run --config /etc/frankenphp/Caddyfile
