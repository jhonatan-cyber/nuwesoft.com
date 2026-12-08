#!/usr/bin/env bash
# =============================================================================
# Backup de la base de datos a storage/backups con rotación (14 días).
#
# Soporta PostgreSQL (pg_dump -Fc) y SQLite (copia del archivo).
# Las credenciales se leen de .env — nunca se imprimen.
#
# Uso:
#   bash scripts/backup-db.sh            # backup manual
#   composer backup                      # alias en composer.json
#
# Restaurar (PostgreSQL):
#   pg_restore --clean --if-exists -h <host> -U <user> -d <db> storage/backups/nuwesoft-*.dump
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

BACKUP_DIR="storage/backups"
KEEP=${KEEP_BACKUPS:-14}

if [ ! -f .env ]; then
    echo "ERROR: no existe .env en $ROOT" >&2
    exit 1
fi

# Lee una variable: primero del entorno (si está exportada), luego de .env.
# Nunca se imprime.
env_value() {
    local v="${!1:-}"
    if [ -n "$v" ]; then
        echo "$v"
        return
    fi
    grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"' || true
}

DB_CONNECTION="$(env_value DB_CONNECTION)"
DB_DATABASE="$(env_value DB_DATABASE)"
DB_HOST="${DB_HOST:-$(env_value DB_HOST)}"
DB_PORT="${DB_PORT:-$(env_value DB_PORT)}"
DB_USERNAME="$(env_value DB_USERNAME)"
DB_PASSWORD="$(env_value DB_PASSWORD)"

STAMP="$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"

case "${DB_CONNECTION:-}" in
    pgsql)
        command -v pg_dump >/dev/null 2>&1 || { echo "ERROR: pg_dump no está instalado" >&2; exit 1; }
        DEST="$BACKUP_DIR/nuwesoft-${STAMP}.dump"
        PGPASSWORD="$DB_PASSWORD" pg_dump \
            --format=custom \
            --no-owner \
            --no-privileges \
            --host "${DB_HOST:-127.0.0.1}" \
            --port "${DB_PORT:-5432}" \
            --username "$DB_USERNAME" \
            --dbname "$DB_DATABASE" \
            --file "$DEST" 2>/dev/null || { echo "ERROR: pg_dump falló" >&2; exit 1; }
        ;;
    sqlite)
        SRC="${DB_DATABASE:-database/database.sqlite}"
        [ -f "$SRC" ] || { echo "ERROR: no existe la BD sqlite en $SRC" >&2; exit 1; }
        DEST="$BACKUP_DIR/nuwesoft-${STAMP}.sqlite"
        if command -v sqlite3 >/dev/null 2>&1; then
            sqlite3 "$SRC" ".backup '$DEST'"
        else
            cp "$SRC" "$DEST"
        fi
        ;;
    *)
        echo "ERROR: DB_CONNECTION '$DB_CONNECTION' no soportado (pgsql | sqlite)" >&2
        exit 1
        ;;
esac

if [ ! -s "$DEST" ]; then
    echo "ERROR: el backup quedó vacío" >&2
    rm -f "$DEST"
    exit 1
fi

# Rotación: conserva los $KEEP más recientes.
mapfile -t OLD < <(ls -1t "$BACKUP_DIR"/nuwesoft-* 2>/dev/null | tail -n +$((KEEP + 1)))
for f in "${OLD[@]}"; do
    rm -f "$f"
    echo "Rotado: $(basename "$f")"
done

echo "Backup OK: $(basename "$DEST") ($(du -h "$DEST" | cut -f1))"
echo "Directorio: $BACKUP_DIR/ (se conservan los últimos $KEEP)"
