#!/usr/bin/env bash
set -euo pipefail
umask 077
if [[ ! -f .env ]]; then
  printf 'WP_DB_PASSWORD=%s\nWP_DB_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 32)" "$(openssl rand -hex 32)" > .env
fi
docker compose up -d --build
for attempt in $(seq 1 60); do
  if curl --silent --fail --max-time 3 http://127.0.0.1:8080/wp-admin/install.php >/dev/null; then
    break
  fi
  if [[ "$attempt" == 60 ]]; then
    echo 'WordPress failed to become ready' >&2
    exit 1
  fi
  sleep 2
done
printf 'Open http://127.0.0.1:8080/wp-admin/install.php and complete WordPress setup.\n'
printf 'Activate Assessment User Directory from Plugins or run docker compose run --rm cli plugin activate assessment-directory.\n'
