# nuwesoft.com

nuwesoft official website.

## Convenciones del proyecto

- [docs/ids.md](docs/ids.md) — Estrategia de IDs (ULID): formato, ordenación temporal y regla de oro (los IDs son strings opacas, nunca aritmética sobre ellos).
- [docs/radix-as-child.md](docs/radix-as-child.md) — Patrón seguro de `as-child` en componentes radix-vue (evitar `as-child` anidados en Tooltip/Dropdown, usar `as="span"` + `v-model:open` cuando hace falta).

## Scripts útiles

- `npm run check:a11y` — Detecta botones/enlaces icon-only sin aria-label ni sr-only en los templates .vue (98 archivos).
- `php artisan test` — Suite de tests PHP (ULIDs, CRUD, contacto, auth). En este entorno corre con `env -u DB_CONNECTION -u DB_USERNAME` por el `DB_CONNECTION=pgsql` exportado en el shell.
- `npm test` / `npm run build` — Tests y build del frontend (Vue + Inertia).
- `composer backup` (o `bash scripts/backup-db.sh`) — Backup de la base de datos con rotación.
- `node scripts/audit-t-object.cjs` — Auditor de i18n: detecta llamadas a `t()` que resuelven a objetos/arrays intermedios (patrón que rompe en este vue-i18n; las claves deben ser hojas). Exit 1 si hay hallazgos.

## Backup de la base de datos

`scripts/backup-db.sh` hace un volcado de la BD a `storage/backups/` (ignorado por git) y conserva los **14 backups más recientes** (configurable con `KEEP_BACKUPS`).

```bash
composer backup                # o: bash scripts/backup-db.sh
KEEP_BACKUPS=30 composer backup  # retención custom
```

| BD | Formato | Requiere |
|---|---|---|
| PostgreSQL (`DB_CONNECTION=pgsql`) | `pg_dump -Fc` → `nuwesoft-<fecha>.dump` | `pg_dump` instalado |
| SQLite | copia del archivo → `nuwesoft-<fecha>.sqlite` | nada |

Las credenciales se leen de `.env` (o de variables de entorno exportadas, útiles en CI). Restaurar:

```bash
# PostgreSQL (custom format):
pg_restore --clean --if-exists -h <host> -U <user> -d <db> storage/backups/nuwesoft-<fecha>.dump
# SQLite: reemplazar el archivo de la BD con el backup.
```

> ⚠️ Antes de cualquier migración destructiva en producción, haz un backup (ver [docs/ids.md](docs/ids.md), Camino B).

## Despliegue

Requisitos: **PHP 8.3+**, **Composer**, **Node 22+**, **PostgreSQL** (o SQLite para desarrollo). El CI ([.github/workflows/ci.yml](.github/workflows/ci.yml)) valida tests PHP, tests JS, build y a11y en cada push.

### 1. Backup previo (obligatorio antes de migrar)

```bash
composer backup
```

### 2. Código y dependencias

```bash
git pull
composer install --no-dev --optimize-autoloader --no-interaction
npm install && npm run build        # assets compilados a public/build
```

> El repo trackea `bun.lock` (sin `package-lock.json`): usa `npm install` como el CI, o `bun install` si prefieres bun. Para instalaciones npm deterministas (`npm ci`), genera y commitea `package-lock.json`.

### 3. Migraciones y caché

```bash
php artisan migrate --force                          # aplica migraciones pendientes
php artisan optimize                                  # config:cache + route:cache + view:cache
```

### 4. Cola de trabajos

El email de contacto se encola (`QUEUE_CONNECTION=database`). En producción, un worker debe correr de forma persistente (supervisor/systemd):

```ini
; /etc/supervisor/conf.d/nuwesoft-queue.conf
[program:nuwesoft-queue]
command=php /var/www/nuwesoft/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
```

Tras cada despliegue, reinicia los workers para que carguen el código nuevo:

```bash
php artisan queue:restart
```

Los fallos definitivos quedan en `failed_jobs` (el badge del dashboard los muestra) — revisa con `php artisan queue:failed` y reencola con `php artisan queue:retry all`.

### 5. Verificación

- `php artisan about` — entorno, versión y estado.
- `GET /up` (health check) y `GET /sitemap.xml`.
- Probar el envío del formulario de contacto y confirmar que el job se procesa (`php artisan queue:monitor` o el badge del dashboard).
