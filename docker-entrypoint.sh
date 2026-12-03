#!/bin/sh
# The app reads its database settings from a .env file (gitignored).
# On Railway, build that file from environment variables at startup.
set -e
if [ -n "$DB_HOST" ]; then
  cat > .env <<ENV
host=$DB_HOST
port=${DB_PORT:-5432}
database=$DB_NAME
user=$DB_USER
password="$DB_PASSWORD"
ENV
fi
mkdir -p storage/logs
exec php -S 0.0.0.0:${PORT:-8080} -t public
