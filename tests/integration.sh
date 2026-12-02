#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Fail closed if a managed or external DSN is present. Never use it as a fallback.
if [[ -n "${DATABASE_URL:-}" || -n "${DRIZZLE_DATABASE_URL:-}" ]]; then
  echo "Refusing integration test: an external/managed DSN is set." >&2
  exit 2
fi
unset DATABASE_URL DRIZZLE_DATABASE_URL

for command in mariadb-install-db mariadbd mariadb mariadb-admin php python3; do
  command -v "$command" >/dev/null || { echo "Missing required local test dependency: $command" >&2; exit 2; }
done

TMP="$(mktemp -d /tmp/lirandzu-integration.XXXXXX)"
RUN_ID="it_$(python3 -c 'import secrets; print(secrets.token_hex(8))')"
DB_PORT="$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1]); s.close()')"
WEB_PORT="$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1]); s.close()')"
DB_PID=""
WEB_PID=""
ATTACHMENT_NAME="${RUN_ID}_attachment.pdf"
DOCUMENT_NAME="${RUN_ID}_provider_document.pdf"
ATTACHMENT_PATH="$ROOT/storage/private/requests/$ATTACHMENT_NAME"
DOCUMENT_PATH="$ROOT/storage/private/providers/$DOCUMENT_NAME"

cleanup() {
  status=$?
  if [[ $status -ne 0 ]]; then
    echo "Integration runner failed; temporary local logs follow before cleanup." >&2
    [[ -f "$TMP/php-server.log" ]] && cat "$TMP/php-server.log" >&2
    [[ -f "$TMP/mariadb.log" ]] && tail -n 40 "$TMP/mariadb.log" >&2
  fi
  if [[ -n "$WEB_PID" ]]; then kill "$WEB_PID" 2>/dev/null || true; wait "$WEB_PID" 2>/dev/null || true; fi
  if [[ -n "$DB_PID" ]]; then kill "$DB_PID" 2>/dev/null || true; wait "$DB_PID" 2>/dev/null || true; fi
  rm -f "$ATTACHMENT_PATH" "$DOCUMENT_PATH"
  rmdir "$ROOT/storage/private/requests" 2>/dev/null || true
  rmdir "$ROOT/storage/private/providers" 2>/dev/null || true
  rm -rf "$TMP"
  if [[ $status -ne 0 ]]; then echo "Temporary database and private files were removed." >&2; fi
  exit "$status"
}
trap cleanup EXIT INT TERM

mariadb-install-db --no-defaults --auth-root-authentication-method=normal --skip-test-db --user="$(id -un)" --datadir="$TMP/mysql" >"$TMP/install.log" 2>&1
mariadbd --no-defaults --user="$(id -un)" --datadir="$TMP/mysql" --socket="$TMP/mysql.sock" --pid-file="$TMP/mysql.pid" --port="$DB_PORT" --bind-address=127.0.0.1 --skip-log-error --log-error="$TMP/mariadb.log" --innodb-use-native-aio=0 >"$TMP/mariadbd.stdout" 2>&1 &
DB_PID=$!

ready=0
for _ in $(seq 1 40); do
  if mariadb-admin --protocol=tcp --host=127.0.0.1 --port="$DB_PORT" --user=root ping >/dev/null 2>&1; then ready=1; break; fi
  if ! kill -0 "$DB_PID" 2>/dev/null; then cat "$TMP/mariadb.log" >&2; exit 1; fi
  sleep 0.25
done
if [[ $ready -ne 1 ]]; then cat "$TMP/mariadb.log" >&2; echo "Temporary MariaDB did not become ready." >&2; exit 1; fi

mariadb --protocol=tcp --host=127.0.0.1 --port="$DB_PORT" --user=root -e 'CREATE DATABASE lirandzu_it CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
export DB_HOST=127.0.0.1 DB_PORT DB_DATABASE=lirandzu_it DB_USERNAME=root DB_PASSWORD=''
export APP_KEY="$(python3 -c 'import secrets; print(secrets.token_hex(32))')"
export SESSION_SECURE=false

echo 'Applying migrations to the disposable local schema lirandzu_it.'
php bin/migrate.php
export TEST_ATTACHMENT_NAME="$ATTACHMENT_NAME" TEST_DOCUMENT_NAME="$DOCUMENT_NAME"
php tests/integration_fixtures.php >"$TMP/fixtures.json"

IT_WEB_PORT="$WEB_PORT"
php -S "127.0.0.1:$IT_WEB_PORT" -t public public/index.php >"$TMP/php-server.log" 2>&1 &
WEB_PID=$!
export IT_BASE_URL="http://127.0.0.1:$IT_WEB_PORT" IT_FIXTURE_JSON="$TMP/fixtures.json"
ready=0
for _ in $(seq 1 40); do
  if python3 - "$IT_BASE_URL/_health" <<'PY' >/dev/null 2>&1
import sys, urllib.request
with urllib.request.urlopen(sys.argv[1], timeout=1) as r:
    assert r.status == 200 and r.read() == b'ok'
PY
  then ready=1; break; fi
  if ! kill -0 "$WEB_PID" 2>/dev/null; then cat "$TMP/php-server.log" >&2; exit 1; fi
  sleep 0.25
done
if [[ $ready -ne 1 ]]; then cat "$TMP/php-server.log" >&2; echo "Temporary PHP server did not become ready." >&2; exit 1; fi

python3 tests/integration_http.py

echo 'Disposable schema remains isolated; temporary database, HTTP server, and private fixtures are removed by the exit trap.'
