#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────
#  Nuwesoft — Rollback verificado de despliegue (OPS-03, sin Docker)
#
#  Uso en el VPS:
#    ./scripts/rollback.sh [--dry-run] [--skip-db] [commit]
#
#  Comportamiento:
#  - Por defecto revierte al despliegue anterior registrado en
#    deployments.log. Con un argumento, revierte a ese commit.
#  - Restaura la base de datos desde el backup previo al despliegue
#    actual, hace checkout del commit objetivo, reinstala
#    dependencias, recompila assets, recarga servicios y verifica el
#    healthcheck local.
#  - --dry-run muestra el plan sin ejecutar nada destructivo.
#  - --skip-db omite la restauración de base de datos (solo si el
#    despliegue revertido no contenía migraciones destructivas).
#  - QUEUE_UNITS="" desactiva el reinicio de servicios: así se usa
#    desde el simulacro OPS-03, que corre con `php artisan serve`.
#  - Todo paso y su resultado se añaden a deployments.log.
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
QUEUE_UNITS="${QUEUE_UNITS:-nuwesoft-queue}"
REVERB_UNITS="${REVERB_UNITS:-nuwesoft-reverb}"
REVERB_ENABLED="${REVERB_ENABLED:-false}"
FPM_SERVICE="${FPM_SERVICE:-auto}"
SKIP_DB=0
DRY_RUN=0
TARGET=""

for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY_RUN=1 ;;
    --skip-db) SKIP_DB=1 ;;
    -h|--help) sed -n '2,22p' "$0"; exit 0 ;;
    *) TARGET="$arg" ;;
  esac
done

log() { echo "[$(date -u +%Y-%m-%dT%H:%M:%SZ)] $*" | tee -a "$LOG_FILE"; }
die() { log "ERROR: $*"; exit 1; }
artisan() { ( cd "$APP_DIR" && "$PHP_BIN" artisan "$@" ); }

# ── Cargar el historial de despliegues ──────────────────────────
# Formato de línea: <timestamp>|DEPLOY|<sha>|<backup>
#                   <timestamp>|ROLLBACK_OK|<sha>|<backup>
if [ ! -f "$LOG_FILE" ]; then
  die "No existe $LOG_FILE: no hay historial de despliegues para revertir."
fi

last_deploy_line=$(grep -E "\|DEPLOY\|" "$LOG_FILE" | tail -1 || true)
[ -n "$last_deploy_line" ] || die "deployments.log no contiene despliegues registrados."

current_sha=$(echo "$last_deploy_line" | cut -d'|' -f3)
last_backup=$(echo "$last_deploy_line" | cut -d'|' -f4)

# El objetivo es el último commit desplegado distinto del actual.
if [ -z "$TARGET" ]; then
  TARGET=$(grep -E "\|DEPLOY\|" "$LOG_FILE" | awk -F'|' '$3 != "'"${current_sha}"'" {sha=$3} END {print sha}')
  [ -n "$TARGET" ] || die "No hay un despliegue anterior en el historial; indica un commit explícito."
fi

echo "====================================================="
echo " Despliegue actual : ${current_sha:0:9}"
echo " Commit objetivo   : ${TARGET:0:9}"
echo " Backup previo     : ${last_backup:-<ninguno>}"
echo " Base de datos     : $([ "$SKIP_DB" = 1 ] && echo 'SIN restaurar (--skip-db)' || echo 'se restaurará')"
echo " Modo              : $([ "$DRY_RUN" = 1 ] && echo 'DRY-RUN' || echo 'APLICAR')"
echo " Servicios         : ${QUEUE_UNITS:-<ninguno: modo simulacro>}"
echo "====================================================="

if [ "$DRY_RUN" = 1 ]; then
  echo "Plan:"
  echo " 1. git -C '$APP_DIR' fetch origin && git checkout '$TARGET'"
  echo " 2. composer install --no-dev && bun install && bun run build"
  echo " 3. $([ "$SKIP_DB" = 1 ] && echo '(omitido)' || echo "php artisan backup:restore '$last_backup' --force")"
  echo " 4. php artisan optimize:clear && config:cache && route:cache && view:cache"
  echo " 5. Reiniciar servicios ($([ -n "$QUEUE_UNITS" ] && echo "$QUEUE_UNITS" || echo 'ninguno')) y recargar php-fpm"
  echo " 6. Healthcheck en $HEALTH_URL (hasta $HEALTH_RETRIES intentos)"
  echo " 7. Registrar ROLLBACK_OK en $LOG_FILE"
  exit 0
fi

cd "$APP_DIR"

reload_runtime() {
  if [ -z "$QUEUE_UNITS" ]; then
    log "AVISO: QUEUE_UNITS vacío; no se reinicia ningún servicio (modo simulacro)"
    return 0
  fi
  for unit in $QUEUE_UNITS; do
    systemctl restart "$unit" || log "AVISO: no se pudo reiniciar $unit"
  done
  if [ "$REVERB_ENABLED" = "true" ]; then
    systemctl restart "$REVERB_UNITS" || log "AVISO: no se pudo reiniciar $REVERB_UNITS"
  fi
  if [ "$FPM_SERVICE" = "auto" ]; then
    FPM_SERVICE=""
    for candidate in php8.5-fpm php8.4-fpm php8.3-fpm php8.2-fpm php-fpm; do
      if systemctl cat "$candidate" >/dev/null 2>&1; then FPM_SERVICE="$candidate"; break; fi
    done
  fi
  if [ -n "$FPM_SERVICE" ]; then
    systemctl reload "$FPM_SERVICE" || log "AVISO: no se pudo recargar $FPM_SERVICE"
  fi
}

healthcheck() {
  local retries="$HEALTH_RETRIES"
  until [ "$retries" -eq 0 ] || curl -sf --max-time 10 "$HEALTH_URL" >/dev/null 2>&1; do
    retries=$((retries - 1))
    echo "Esperando healthcheck... ($retries intentos restantes)"
    sleep "$HEALTH_SLEEP"
  done
  [ "$retries" -gt 0 ]
}

# 0. Verify the target commit is reachable.
git fetch origin --quiet || die "git fetch falló"
git cat-file -e "$TARGET^{commit}" 2>/dev/null || die "El commit $TARGET no existe en el repositorio."

# 1. Checkout del commit objetivo.
log "ROLLBACK inicio: ${current_sha:0:9} → ${TARGET:0:9} (backup: ${last_backup:-ninguno})"
git checkout "$TARGET" --quiet || die "git checkout $TARGET falló"
[ "$(git rev-parse HEAD)" = "$TARGET" ] || die "HEAD no coincide con el commit objetivo $TARGET"

# 2. Restaurar base de datos desde el backup previo al despliegue revertido.
if [ "$SKIP_DB" = 1 ]; then
  log "AVISO: --skip-db: la base de datos NO se restaura; el esquema puede no coincidir con el código."
elif [ -n "$last_backup" ] && [ "$last_backup" != "-" ]; then
  artisan backup:restore "$last_backup" --force \
    || die "La restauración de la base de datos falló; el código ya está revertido pero los datos no. Revisar manualmente."
else
  die "No hay backup registrado para el despliegue actual; usa --skip-db solo si es seguro."
fi

# 3. Reinstalar dependencias y recompilar assets con el código objetivo.
log "Reinstalando dependencias y compilando assets..."
( "$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader ) \
  || die "composer install falló tras el checkout"
( "$BUN_BIN" install --frozen-lockfile ) || die "bun install falló tras el checkout"
( "$BUN_BIN" run build ) || die "bun run build falló tras el checkout"
if [ "$(id -u)" = "0" ]; then
  chown -R "$WEB_USER:$WEB_USER" storage bootstrap/cache public/build 2>/dev/null || true
fi

# 4. Reconstruir cachés.
artisan optimize:clear >/dev/null 2>&1 || true
artisan config:cache >/dev/null 2>&1 || true
artisan route:cache >/dev/null 2>&1 || true
artisan view:cache >/dev/null 2>&1 || true

# 5. Recargar servicios y healthcheck.
reload_runtime
if ! healthcheck; then
  log "ROLLBACK_FALLO: healthcheck sin respuesta tras revertir a ${TARGET:0:9}. Intervención manual."
  exit 1
fi

# 6. Éxito verificado.
log "ROLLBACK_OK|${TARGET}|${last_backup:--}"
echo "====================================================="
echo " ✅ Rollback verificado: aplicación sana en ${TARGET:0:9}"
echo " Historial: $LOG_FILE"
echo "====================================================="
