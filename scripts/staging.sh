#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────
#  Nuwesoft — staging por PR (sin Docker)
#
#  Uso en el VPS:
#    ./scripts/staging.sh up <PR>     # clona/actualiza y levanta staging
#    ./scripts/staging.sh down <PR>   # apaga y borra el staging del PR
#    ./scripts/staging.sh port <PR>   # imprime el puerto asignado
#    ./scripts/staging.sh url <PR>    # imprime la URL pública
#
#  Cada PR tiene su propio directorio (/var/www/staging/pr-<n>), su
#  base SQLite y su puerto (8100 + PR % 500), servido por la unidad
#  systemd nuwesoft-staging@<n>. Nada de contenedores ni volúmenes.
# ──────────────────────────────────────────────────────────────
set -euo pipefail

STAGING_BASE_DIR="${STAGING_BASE_DIR:-/var/www/staging}"
STAGING_BIND="${STAGING_BIND:-0.0.0.0}"
STAGING_HOST="${STAGING_HOST:-}"
APP_DIR="${APP_DIR:-/var/www/nuwesoft.com}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
BUN_BIN="${BUN_BIN:-bun}"
WEB_USER="${WEB_USER:-www-data}"
UNIT_PREFIX="${UNIT_PREFIX:-nuwesoft-staging@}"
HEALTH_RETRIES="${HEALTH_RETRIES:-18}"
HEALTH_SLEEP="${HEALTH_SLEEP:-5}"

ACTION="${1:-}"
PR="${2:-}"

usage() { sed -n '2,18p' "$0"; exit 1; }
log() { echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] $*"; }
die() { log "ERROR: $*"; exit 1; }

[ -n "$ACTION" ] && [ -n "$PR" ] || usage
[[ "$PR" =~ ^[0-9]+$ ]] || die "El número de PR debe ser numérico (recibido: $PR)"

STAGING_DIR="$STAGING_BASE_DIR/pr-$PR"
port_for_pr() { echo $(( 8100 + (PR % 500) )); }
STAGING_PORT="$(port_for_pr)"
STAGING_URL="http://${STAGING_HOST:-127.0.0.1}:${STAGING_PORT}"

# Repositorio origen: el remote del checkout de producción.
repo_url() {
  if [ -n "${REPO:-}" ]; then echo "$REPO"; return 0; fi
  git -C "$APP_DIR" remote get-url origin 2>/dev/null || die "No se pudo determinar el remoto de git"
}

up() {
  local repo; repo="$(repo_url)"

  mkdir -p "$STAGING_DIR"
  cd "$STAGING_DIR"

  if [ -d .git ]; then
    git fetch origin --quiet
    git fetch origin "refs/pull/${PR}/head:pr-${PR}" --quiet || true
  else
    git init --quiet
    git remote add origin "$repo"
    git fetch --depth 1 origin "refs/pull/${PR}/head:pr-${PR}" --quiet \
      || git fetch --depth 1 origin "refs/pull/${PR}/head" --quiet
  fi
  git checkout -f "pr-${PR}" --quiet 2>/dev/null || git checkout -f FETCH_HEAD --quiet

  # .env aislado: SQLite propia, sin colas ni servicios externos.
  cat > .env <<EOF
APP_NAME="Nuwesoft Staging"
APP_ENV=staging
APP_KEY=
APP_DEBUG=true
APP_URL=${STAGING_URL}
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug
DB_CONNECTION=sqlite
DB_DATABASE=${STAGING_DIR}/database/staging.sqlite
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log
MAIL_MAILER=log
FILESYSTEM_DISK=local
VITE_APP_NAME="Nuwesoft Staging"
EOF

  [ -f database/staging.sqlite ] || : > database/staging.sqlite
  mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache

  "$PHP_BIN" artisan key:generate --force --no-interaction >/dev/null
  "$COMPOSER_BIN" install --no-interaction --prefer-dist --optimize-autoloader >/dev/null
  "$BUN_BIN" install --frozen-lockfile >/dev/null
  "$BUN_BIN" run build >/dev/null
  "$PHP_BIN" artisan migrate --force --no-interaction >/dev/null
  "$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true

  cat > .staging-env <<EOF
STAGING_PORT=${STAGING_PORT}
STAGING_BIND=${STAGING_BIND}
EOF

  if [ "$(id -u)" = "0" ]; then
    chown -R "$WEB_USER:$WEB_USER" "$STAGING_DIR"
  fi

  systemctl daemon-reload
  systemctl enable --now "${UNIT_PREFIX}${PR}" >/dev/null
  systemctl restart "${UNIT_PREFIX}${PR}" >/dev/null

  local retries="$HEALTH_RETRIES"
  until [ "$retries" -eq 0 ] || curl -sf --max-time 5 "${STAGING_URL}/up" >/dev/null 2>&1; do
    retries=$((retries - 1))
    log "Esperando staging en ${STAGING_URL}/up... ($retries intentos restantes)"
    sleep "$HEALTH_SLEEP"
  done
  [ "$retries" -gt 0 ] || {
    systemctl status "${UNIT_PREFIX}${PR}" --no-pager --lines=30 || true
    die "El staging del PR #${PR} no respondió"
  }

  log "Staging PR #${PR} listo en ${STAGING_URL}"
  echo "$STAGING_URL"
}

down() {
  systemctl disable --now "${UNIT_PREFIX}${PR}" >/dev/null 2>&1 || true
  if [ -d "$STAGING_DIR" ]; then
    rm -rf "$STAGING_DIR"
    log "Staging PR #${PR} eliminado ($STAGING_DIR)"
  else
    log "El staging del PR #${PR} no existía"
  fi
}

case "$ACTION" in
  up) up ;;
  down) down ;;
  port) echo "$STAGING_PORT" ;;
  url) echo "$STAGING_URL" ;;
  *) usage ;;
esac
