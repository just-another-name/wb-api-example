#!/bin/bash

set -euo pipefail

if [ ! -d "/app/vendor" ]; then
  composer install --no-interaction --prefer-dist
else
  composer install --no-interaction --prefer-dist
fi

if [ ! -f "/app/.env" ] && [ -f "/app/.env.example" ]; then
  cp /app/.env.example /app/.env
fi

php artisan key:generate --force >/dev/null 2>&1 || true

php artisan octane:start --server="swoole" --host="0.0.0.0" --workers=${SWOOLE_WORKERS} --task-workers=${SWOOLE_TASK_WORKERS} --max-requests=${SWOOLE_MAX_REQUESTS} --watch ;
