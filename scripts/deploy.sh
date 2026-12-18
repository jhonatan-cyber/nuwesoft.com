#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────
#  Nuwesoft — despliegue de producción (sin Docker)
#
#  Uso en el VPS:
#    ./scripts/deploy.sh <commit-sha>
#
#  Requisitos en el host: php (8.4), composer, bun, nginx + php-fpm
#  con los archivos de deploy/ instalados, y systemd con
#  nuwesoft-queue (y nuwesoft-reverb si se usa broadcasting).
#
#  Secuencia:
#   1. Backup de base de datos verificado (gzip -t) ANTES del checkout.
#   2. Checkout del SHA exacto aprobado por CI y comprobación de HEAD.
#   3. composer install --no-dev, bun install + bun run build.
#   4. migrate --force, reconstrucción de cachés y recarga de servicios.
#   5. Healthcheck local; ante cualquier fallo, rollback automático
#      (restaura el backup, vuelve al commit anterior y reverifica).
#
#  Todo queda en deployments.log con el formato
#  <timestamp>|DEPLOY|<sha>|<backup> y ROLLBACK_OK / ROLLBACK_FALLO.
# ──────────────────────────────────────────────────────────────
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/nuwesoft.com}"
LOG_FILE="${LOG_FILE:-$APP_DIR/deployments.log}"
APP_PORT="${APP_PORT:-8080}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1:${APP_PORT}/health}"
HEALTH_RETRIES="${HEALTH_RETRIES:-12}"
HEALTH_SLEEP="${HEALTH_SLEEP:-5}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
BUN_BIN="${BUN_BIN:-bun}"
WEB_USER="${WEB_USER:-www-data}"
# Servicios a reiniciar tras el deploy. Vacío = no tocar systemd
# (lo usan los simulacros que corren con `php artisan serve`).
QUEUE_UNITS="${QUEUE_UNITS:-nuwesoft-queue}"
REVERB_UNITS="${REVERB_UNITS:-nuwesoft-reverb}"
REVERB_ENABLED="${REVERB_ENABLED:-false}"
RUST_UNIT="${RUST_UNIT:-nuwesoft-rust}"
FPM_SERVICE="${FPM_SERVICE:-auto}"
TARGET="${1:-}"

log() {
  local line
  line="[$(date -u +%Y-%m-%dT%H:%M:%SZ)] $*"
  if [ -d "$(dirname "$LOG_FILE")" ] && [ -w "$(dirname "$LOG_FILE")" ]; then
    echo "$line" | tee -a "$LOG_FILE"
  else
    # Antes de validar APP_DIR no hay dónde registrar todavía.
    echo "$line" >&2
  fi
}
die() { log "ERROR: $*"; exit 1; }
artisan() { ( cd "$APP_DIR" && "$PHP_BIN" artisan "$@" ); }

[ -n "$TARGET" ] || die "Uso: $0 <commit-sha>"
[ -d "$APP_DIR/.git" ] || die "$APP_DIR no es un repositorio git"
[ -f "$APP_DIR/.env" ] || die "Falta $APP_DIR/.env con credenciales y APP_KEY"
grep -q '^APP_KEY=base64:' "$APP_DIR/.env" || die "APP_KEY vacía en $APP_DIR/.env"

resolve_fpm() {
  [ "$FPM_SERVICE" = "auto" ] || return 0
  FPM_SERVICE=""
  for candidate in php8.5-fpm php8.4-fpm php8.3-fpm php8.2-fpm php-fpm; do
    if systemctl cat "$candidate" >/dev/null 2>&1; then FPM_SERVICE="$candidate"; return 0; fi
  done
  return 0
}

reload_runtime() {
  resolve_fpm
  for unit in $QUEUE_UNITS; do
    systemctl restart "$unit" || log "AVISO: no se pudo reiniciar $unit"
  done
  if [ "$REVERB_ENABLED" = "true" ]; then
    systemctl restart "$REVERB_UNITS" || log "AVISO: no se pudo reiniciar $REVERB_UNITS"
  fi
  if systemctl cat "$RUST_UNIT" >/dev/null 2>&1; then
    systemctl restart "$RUST_UNIT" || log "AVISO: no se pudo reiniciar $RUST_UNIT"
  fi
  if [ -n "$FPM_SERVICE" ]; then
    # reload re-ejecuta los workers: recoge opcache sin cortar peticiones.
    systemctl reload "$FPM_SERVICE" || log "AVISO: no se pudo recargar $FPM_SERVICE"
  else
    log "AVISO: no se encontró un servicio php-fpm; recarga manual necesaria"
  fi
}

build_app() {
  ( cd "$APP_DIR" && "$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader ) || return 1
  ( cd "$APP_DIR" && "$BUN_BIN" install --frozen-lockfile ) || return 1
  ( cd "$APP_DIR" && "$BUN_BIN" run build ) || return 1
  if [ -f "$APP_DIR/rust-service/Cargo.toml" ] && command -v cargo >/dev/null 2>&1; then
    ( cd "$APP_DIR/rust-service" && cargo build --release ) || return 1
  fi
  artisan storage:link >/dev/null 2>&1 || true
  if [ "$(id -u)" = "0" ]; then
    chown -R "$WEB_USER:$WEB_USER" \
      "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/public/build" 2>/dev/null || true
  fi
}

warm_caches() {
  artisan optimize:clear >/dev/null 2>&1 || true
  artisan config:cache >/dev/null 2>&1 || true
  artisan route:cache >/dev/null 2>&1 || true
  artisan view:cache >/dev/null 2>&1 || true
}

healthcheck() {
  local retries="$HEALTH_RETRIES"
  until [ "$retries" -eq 0 ] || curl -sf --max-time 10 "$HEALTH_URL" >/dev/null 2>&1; do
    retries=$((retries - 1))
    echo "Esperando healthcheck en $HEALTH_URL... ($retries intentos restantes)"
    sleep "$HEALTH_SLEEP"
  done
  [ "$retries" -gt 0 ]
}

rollback_deploy() {
  local prev_commit="$1" backup="$2" reason="$3"
  log "ROLLBACK en curso ($reason): backup ${backup:-<ninguno>} → commit ${prev_commit:0:9}"

  if [ -n "$backup" ] && [ "$backup" != "-" ]; then
    artisan backup:restore "$backup" --force \
      || { log "ROLLBACK_FALLO|${TARGET:0:9}|$backup"; return 1; }
  else
    log "AVISO: sin backup previo registrado; se revierte solo el código"
  fi

  ( cd "$APP_DIR" && git checkout "$prev_commit" --quiet ) \
    || { log "ROLLBACK_FALLO|${TARGET:0:9}|$backup"; return 1; }

  build_app || { log "ROLLBACK_FALLO|${TARGET:0:9}|$backup"; return 1; }
  warm_caches
  reload_runtime

  if ! healthcheck; then
    log "ROLLBACK_FALLO|${TARGET:0:9}|$backup"
    return 1
  fi

  log "ROLLBACK_OK|$prev_commit|${backup:--}"
  return 0
}

cd "$APP_DIR"

PREV_COMMIT=$(git rev-parse HEAD)
PREV_BACKUP=$(grep -E '\|DEPLOY\|' "$LOG_FILE" 2>/dev/null | tail -1 | cut -d'|' -f4 || true)
[ "$PREV_COMMIT" = "$TARGET" ] && log "AVISO: se vuelve a desplegar el commit actual ${TARGET:0:9}"

log "DEPLOY inicio: ${PREV_COMMIT:0:9} → ${TARGET:0:9} (backup previo: ${PREV_BACKUP:-none})"

# ── 1. Backup verificado antes de tocar el código ──
log "Creando backup de base de datos..."
artisan backup:database --compress || die "El backup falló; despliegue cancelado"
LATEST_BACKUP_ABS=$(ls -1t storage/app/backups/backup_*.sql.gz 2>/dev/null | head -1 || true)
[ -n "$LATEST_BACKUP_ABS" ] || die "No se generó ningún archivo de backup"
[ -s "$LATEST_BACKUP_ABS" ] || die "El backup está vacío; despliegue cancelado"
gzip -t "$LATEST_BACKUP_ABS" || die "El backup está corrupto (gzip -t falló); despliegue cancelado"
# Solo el nombre: `backup:restore` lo resuelve contra storage/app/backups y
# así el historial vale en cualquier CWD y en cualquier sistema operativo.
LATEST_BACKUP="$(basename "$LATEST_BACKUP_ABS")"
log "Backup verificado: $LATEST_BACKUP ($(du -h "$LATEST_BACKUP_ABS" | cut -f1))"

# ── 2. Checkout del SHA exacto aprobado por CI ──
log "Obteniendo el commit aprobado por CI..."
git fetch origin --quiet || die "git fetch falló"
git cat-file -e "$TARGET^{commit}" 2>/dev/null || die "El commit $TARGET no existe en el repositorio"
git checkout "$TARGET" --quiet || die "git checkout $TARGET falló"
HEAD_SHA=$(git rev-parse HEAD)
[ "$HEAD_SHA" = "$TARGET" ] || die "HEAD $HEAD_SHA no coincide con el commit aprobado $TARGET"

# ── 3. Dependencias y assets ──
log "Instalando dependencias y compilando assets..."
if ! build_app; then
  log "ERROR: la instalación o el build falló"
  rollback_deploy "$PREV_COMMIT" "$LATEST_BACKUP" "build falló" || exit 1
  exit 1
fi

# ── 4. Migraciones, cachés y recarga de servicios ──
log "Ejecutando migraciones..."
if ! artisan migrate --force; then
  log "ERROR: la migración falló"
  rollback_deploy "$PREV_COMMIT" "$LATEST_BACKUP" "migración falló" || exit 1
  exit 1
fi

log "Reconstruyendo cachés y recargando servicios..."
warm_caches
reload_runtime

# ── 5. Healthcheck ──
log "Verificando salud de la aplicación en $HEALTH_URL..."
if ! healthcheck; then
  log "ERROR: healthcheck sin respuesta tras el deploy"
  rollback_deploy "$PREV_COMMIT" "$LATEST_BACKUP" "healthcheck falló" || exit 1
  exit 1
fi

# ── 6. Limpieza y registro ──
find storage/app/backups -name '*.sql.gz' -mtime +30 -delete 2>/dev/null || true

log "DEPLOY|$HEAD_SHA|$LATEST_BACKUP"
tail -n 200 "$LOG_FILE" > "$LOG_FILE.tmp" && mv "$LOG_FILE.tmp" "$LOG_FILE"

echo "====================================================="
echo " ✅ Despliegue verificado: $HEAD_SHA"
echo " Historial: $LOG_FILE"
echo "====================================================="
