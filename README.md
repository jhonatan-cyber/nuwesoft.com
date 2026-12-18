# Nuwesoft

Sitio público y panel administrativo de Nuwesoft, construido con Laravel, Inertia, Vue y PostgreSQL. Las imágenes se almacenan en Cloudinary y las capturas automáticas utilizan Chromium.

Todo el stack corre **de forma nativa, sin Docker**: PHP-FPM detrás de Nginx en el servidor, servicios de systemd para colas, WebSockets y scheduler, y PostgreSQL/Redis instalados en el host.

## Servicio Rust opcional

El proyecto incluye `rust-service/`, un servicio interno escrito en Rust para:

- capturar páginas con Chromium;
- rellenar formularios básicos de autenticación;
- optimizar imágenes antes de subirlas a Cloudinary.

Laravel usa el servicio cuando `RUST_SERVICE_URL` está disponible y conserva el ejecutable Node/Playwright como fallback si Rust no responde.

```powershell
make rust
# o
composer dev
```

El servicio escucha por defecto en `127.0.0.1:8091`:

```text
GET  /health
POST /v1/capture
POST /v1/images/optimize
```

## Requisitos

- PHP 8.4 CLI con las extensiones `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `gd`, `intl`, `zip`, `bcmath`, `curl`, `openssl`.
- Composer 2.
- Bun (único lockfile: `bun.lock`); Node 20+ para herramientas que lo requieran.
- PostgreSQL 18 local. Redis es opcional: sin Redis, usa los drivers `file` y `database` (ver abajo).
- Git y, en Windows, PowerShell 7 o Git Bash.

Nunca confirmes `.env`, `.env.tunnel`, claves SSH ni credenciales de Cloudinary en Git.

## Desarrollo local

1. Copia `.env.example` como `.env` y ajusta las credenciales (si no hay `.env.example`, crea las claves necesarias a partir de `.env` de referencia):

    ```powershell
    Copy-Item .env.example .env
    php artisan key:generate
    ```

2. Instala dependencias:

    ```powershell
    composer install
    bun install
    ```

3. Prepara la base de datos:

    ```powershell
    php artisan migrate
    php artisan db:seed   # opcional
    ```

4. Levanta todo con un comando:

    ```powershell
    composer dev     # equivale a: make dev  o  .\dev.ps1 dev
    ```

    Ese script arranca `php artisan serve` en `127.0.0.1:8080`, el worker de colas y Vite con HMR en `5173`, con nombres y colores por proceso.

    Alternativa por terminales (equivalente):

    ```powershell
    php artisan serve --host=127.0.0.1 --port=8080
    php artisan queue:work --queue=default --tries=3 --sleep=1
    bun run dev
    ```

5. Comprueba el estado público:

    ```powershell
    Invoke-RestMethod http://localhost:8080/health
    ```

El endpoint público solo muestra `status` y `timestamp`. Las métricas internas requieren una sesión administrativa.

Comandos habituales (`make help` lista todos):

```powershell
php artisan optimize:clear
php artisan queue:failed
php artisan test --env=testing
bun run test
bun run lint
bun run build
```

### Sin Redis

Si no hay Redis en la máquina, el sistema funciona con drivers nativos. En `.env`:

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=database
```

La cola `database` usa las tablas `jobs`/`failed_jobs` (ya migradas) y necesita un worker activo (`php artisan queue:work`). `SESSION_DRIVER=database` también es válido y usa la tabla `sessions`.

## Base remota mediante túnel SSH

Usa la base remota únicamente cuando el trabajo lo requiera. Para pruebas automatizadas utiliza siempre una base aislada.

1. Crea `.env.tunnel`:

    ```dotenv
    DEV_SSH_HOST=servidor
    DEV_SSH_USER=usuario
    DEV_SSH_PORT=22
    DEV_SSH_KEY=C:\ruta\a\clave_privada
    ```

2. Inicia y verifica el túnel:

    ```powershell
    .\scripts\db-tunnel.ps1 start
    .\scripts\db-tunnel.ps1 status
    .\scripts\db-tunnel.ps1 test
    ```

3. Configura la aplicación con `DB_HOST=127.0.0.1` y `DB_PORT=15432`: el túnel reenvía ese puerto local al PostgreSQL nativo del VPS (`127.0.0.1:5432`).
4. Cierra el túnel al terminar:

    ```powershell
    .\scripts\db-tunnel.ps1 stop
    ```

## Pruebas y análisis

```powershell
php artisan test --env=testing      # suite completa contra .env.testing
php artisan test                    # atajo: usa los <env> de phpunit.xml
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --no-progress --memory-limit=512M
bun run test                        # Vitest
bun run lint                        # ESLint
bun run test:e2e                    # Playwright
bun run build
bun audit
```

`.env.testing` no se versiona (está en `.gitignore`) y se crea a partir de `.env`:

```powershell
Copy-Item .env .env.testing
# APP_ENV=testing, DB_CONNECTION=sqlite, DB_DATABASE=:memory:,
# CACHE_STORE=array, SESSION_DRIVER=array, QUEUE_CONNECTION=sync,
# BROADCAST_CONNECTION=null, MAIL_MAILER=array, BCRYPT_ROUNDS=4
php artisan key:generate --env=testing
```

Es necesario `.env.testing` porque Laravel carga `.env` en el proceso de `artisan test` y sus variables ganarían a los `<env>` de `phpunit.xml`.

`bun.lock` es el único lockfile de JavaScript: CI y `Makefile` usan Bun, y `package-lock.json` está excluido del repositorio. Las versiones parcheadas de dependencias transitivas se fijan en `overrides` dentro de `package.json`.

Estado de `bun audit`: una única excepción conocida, `stream-json@1.9.1` (dependencia de `@crawlee/core`, sin versión 1.x corregida y con la 3.x incompatible con su ruta de importación). No es alcanzable desde el navegador y solo se usa para leer JSON de almacenamiento local generado por el propio crawlee.

Las pruebas E2E están en `tests/e2e`. El flujo CI crea una base vacía, un administrador temporal y ejecuta Playwright sin conectarse a producción.

## Content Security Policy

Toda respuesta emite una CSP con un nonce generado por petición en `app/Http/Middleware/SecurityHeaders.php`, registrado en el **stack global** de middleware (`bootstrap/app.php`):

```php
$middleware->prepend(SecurityHeaders::class);
```

Debe ser global, no del grupo `web`: las peticiones que no casan con ninguna ruta (404) nunca alcanzan ese grupo, y sin el nonce compartido la vista raíz falla al renderizar la página de error.

- `script-src` y `style-src` exigen `'self'` y `'nonce-…'`: `'unsafe-inline'` ya no está permitido.
- `style-src-attr` mantiene `'unsafe-inline'` porque Vue aplica los atributos `style="…"` escritos en las plantillas.
- `script-src` solo admite `https://static.cloudflareinsights.com` (beacon de Web Analytics de Cloudflare) y `https://us-assets.i.posthog.com` / `https://eu-assets.i.posthog.com` (config y extensiones diferidas de PostHog). Cualquier otro host externo queda fuera: `cdn.jsdelivr.net` se eliminó porque solo servía imágenes.
- `'unsafe-eval'` y los hosts de `localhost` aparecen únicamente en el entorno `local`, donde el compilador de vue-i18n necesita eval.
- `frame-src 'none'`, `object-src 'none'`, `base-uri 'self'` y `form-action 'self'` restringen marcos, objetos, bases y envíos de formulario.
- `report-uri /csp-report` reenvía las violaciones a `CspReportController` (exento de CSRF en `bootstrap/app.php` y limitado a 30 informes/minuto por IP); cada informe se registra como `Log::warning` estructurado y responde 204.

Al añadir un script inline nuevo hay que pasarle el nonce: Blade y Vite lo reciben solos, el JSON-LD de Vue usa el composable `useCspNonce()` y cualquier `<style>` inline debe llevar el nonce (o compilarse desde un SFC). Si rompes esta regla, lo detectan las pruebas de abajo.

### Pruebas de la CSP

| Archivo                                             | Cobertura                                                                                                                                                                                                                                     | Cómo ejecutarla                                 |
| --------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| `tests/Feature/SecurityHeadersTest.php` (9 pruebas) | Nonce presente, `unsafe-inline` ausente, scripts de la respuesta con el mismo nonce, allowlist exacta de hosts de `script-src` y reporting: `report-uri` en la cabecera, endpoint a 204 con log estructurado, exclusión de CSRF y rate limit. | `php artisan test --filter=SecurityHeadersTest` |
| `tests/e2e/csp.spec.ts` (17 pruebas)                | 7 páginas públicas y 10 rutas del dashboard autenticado: cabecera con nonce, Vue montado en `#app`, `script[nonce]` presente y cero violaciones.                                                                                              | `bun run test:e2e`                              |

El E2E instala una trampa de `securitypolicyviolation` y de consola antes de que se ejecute ningún script de la página; si un script inline se bloquea, el test falla indicando el directivo y el recurso afectados. En CI corre en el job `Playwright E2E` contra `php artisan serve --env=testing`.

## Capturas y Cloudinary

- El servidor instala Chromium y define `CHROME_PATH=/usr/bin/chromium` (Windows: ruta al `chrome.exe` de Playwright o de Chrome).
- Cada petición del capturador bloquea redes privadas, protocolos inseguros y cambios de origen.
- Las subidas usan cola con tres intentos y backoff; hacen falta workers activos.
- El dashboard muestra `pending`, `processing`, `completed` o `failed` para cada proyecto.
- Revisa fallos con `php artisan queue:failed` y reintenta con `php artisan queue:retry <id>`.

## Backups

Los respaldos viven en `storage/app/backups` del propio proyecto (directorio persistente del host, fuera del ciclo de vida de ningún contenedor).

Crear un respaldo comprimido:

```bash
php artisan backup:database --compress
```

Verifica siempre que el archivo tenga contenido y que `gzip -t` finalice correctamente.

Restaurar reemplaza por completo el esquema actual. Hazlo primero en staging y utiliza solamente archivos dentro de `storage/app/backups`:

```bash
php artisan backup:restore backup_FECHA.sql.gz --force
```

No ejecutes una restauración manual en producción mientras la aplicación acepte escrituras. El scheduler (`nuwesoft-scheduler.timer`) crea un backup diario a las 03:00.

## Despliegue sin Docker

### Arquitectura en el VPS

| Pieza                | Cómo corre                                                                                    |
| -------------------- | --------------------------------------------------------------------------------------------- |
| Web                  | Nginx (`deploy/nginx/nuwesoft.conf`) → socket `nuwesoft-fpm` (`deploy/php-fpm/nuwesoft.conf`) |
| Colas                | `nuwesoft-queue.service` (y `nuwesoft-queue@N.service` para más workers)                      |
| WebSockets           | `nuwesoft-reverb.service` (solo si `BROADCAST_CONNECTION=reverb`)                             |
| Scheduler            | `nuwesoft-scheduler.timer` cada minuto                                                        |
| Base de datos        | PostgreSQL nativo del VPS (base y usuario propios)                                            |
| Caché/sesiones/colas | Redis nativo o drivers `file`/`database`                                                      |
| Capturas             | Chromium del host (`CHROME_PATH`)                                                             |

### Instalación inicial del host (una vez)

```bash
sudo apt install nginx php8.4-fpm php8.4-cli php8.4-{pgsql,sqlite3,mbstring,gd,intl,zip,bcmath,curl} postgresql redis-server chromium composer

sudo cp deploy/nginx/nuwesoft.conf   /etc/nginx/sites-available/nuwesoft
sudo ln -sf /etc/nginx/sites-available/nuwesoft /etc/nginx/sites-enabled/nuwesoft
sudo cp deploy/php-fpm/nuwesoft.conf /etc/php/8.4/fpm/pool.d/nuwesoft.conf
sudo cp deploy/systemd/nuwesoft-*.service deploy/systemd/nuwesoft-*.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now nuwesoft-queue nuwesoft-scheduler.timer
sudo systemctl reload php8.4-fpm && sudo nginx -t && sudo systemctl reload nginx

# Base de datos y usuario de la aplicación
sudo -u postgres psql -c "CREATE ROLE nuwesoft LOGIN PASSWORD '…';"
sudo -u postgres psql -c "CREATE DATABASE \"nuwesoft.com\" OWNER nuwesoft;"

# Código y entorno
sudo -u www-data git clone <repo> /var/www/nuwesoft.com
sudo -u www-data cp /var/www/nuwesoft.com/.env.example /var/www/nuwesoft.com/.env
# edita .env: APP_ENV=production, APP_KEY, DB_*, CLOUDINARY_*, MAIL_*, CHROME_PATH, BROADCAST_CONNECTION
```

Con el `.env` en su sitio, el primer despliegue lo completa todo (`composer install`, `bun install`, `bun run build`, migraciones y cachés).

### Despliegue (`scripts/deploy.sh`)

El workflow `CI` ejecuta PHPUnit, Pint, PHPStan, ESLint, Vitest, build y Playwright. `Deploy to VPS` solo se inicia cuando CI termina correctamente en `main`, y en el VPS corre:

```bash
cd /var/www/nuwesoft.com
./scripts/deploy.sh <commit-sha>
```

El script:

1. Genera y valida un backup persistente (`gzip -t`) antes de tocar el código.
2. Fija exactamente el SHA aprobado por CI (`DEPLOY_SHA`) y comprueba que HEAD coincide.
3. Instala dependencias (`composer install --no-dev`, `bun install --frozen-lockfile`), compila assets y enlaza el storage público.
4. Ejecuta migraciones, reconstruye cachés (`config`, `route`, `view`) y recarga `nuwesoft-queue` (y Reverb si está activo) además de `php-fpm`.
5. Verifica el healthcheck local (`http://127.0.0.1:8080/health`).
6. Ante cualquier fallo, restaura el backup, vuelve al commit anterior, recompila, recarga servicios y reverifica.

Cada despliegue y rollback queda registrado en `deployments.log` (en la raíz del proyecto en el VPS) con el formato `<timestamp>|DEPLOY|<sha>|<backup>`, `<timestamp>|ROLLBACK_OK|<sha>|<backup>` o `ROLLBACK_FALLO`. Ese historial es la entrada del rollback manual.

Variables útiles del script: `APP_DIR`, `APP_PORT`, `HEALTH_URL`, `HEALTH_RETRIES`, `HEALTH_SLEEP`, `QUEUE_UNITS`, `REVERB_ENABLED`, `FPM_SERVICE`, `PHP_BIN`, `COMPOSER_BIN`, `BUN_BIN`.

### Rollback manual (`scripts/rollback.sh`)

En el VPS, para revertir al despliegue anterior (o a un commit concreto):

```bash
./scripts/rollback.sh --dry-run          # muestra el plan sin tocar nada
./scripts/rollback.sh                    # revierte al despliegue anterior (BD incluida)
./scripts/rollback.sh <commit-sha>       # revierte a un commit concreto
./scripts/rollback.sh --skip-db <sha>    # solo código, sin restaurar BD
```

El script: restaura la base de datos desde el backup registrado para el despliegue actual, hace checkout del commit objetivo, reinstala dependencias y assets, reconstruye cachés, recarga servicios, verifica el healthcheck y solo entonces escribe `ROLLBACK_OK` en `deployments.log`. Si algún paso falla, detiene el proceso con `ROLLBACK_FALLO` e instrucciones de intervención manual.

### Staging por PR (`scripts/staging.sh`)

Cada PR tiene su propio directorio (`/var/www/staging/pr-<n>`), su propia base SQLite y su propio puerto (`8100 + PR % 500`), servido por `nuwesoft-staging@<n>`:

```bash
./scripts/staging.sh up 123     # clona/actualiza el PR, compila, migra y levanta
./scripts/staging.sh url 123    # URL pública del PR
STAGING_BASE_DIR=/var/www/staging ./scripts/staging.sh down 123
```

Los workflows `Staging Deploy` y `Staging Cleanup` hacen esto automáticamente al abrir/actualizar y al cerrar un PR. Para más de un staging simultáneo no hay conflicto de puertos.

### Simulacro destructivo programado

El workflow manual **OPS-03 Rollback Rehearsal** (`.github/workflows/ops-rehearsal.yml`) ensaya el rollback completo en un entorno efímero del VPS (`/var/www/ops-rehearsal`, puerto 8099, SQLite propia, `php artisan serve` en lugar de systemd): levanta el proyecto, registra un backup con su entrada en `deployments.log`, daña el esquema a propósito (drop de una columna), ejecuta `scripts/rollback.sh` con `QUEUE_UNITS=""` y verifica que la columna reaparece y la app queda sana. Ejecútalo desde la pestaña Actions antes de dar por cerrado cualquier cambio de rollback, y al menos una vez por ciclo.

Después de un rollback revisa GitHub Actions, `systemctl status nuwesoft-queue` / `nuwesoft-reverb`, los logs de Nginx/PHP-FPM y la tabla `failed_jobs`.

### Nota sobre CI

Los workflows de GitHub Actions usan los contenedores de servicio efímeros del propio runner (PostgreSQL/Redis) para las pruebas, porque son infraestructura gestionada por GitHub y no parte del sistema desplegado. Ni el desarrollo local ni el VPS requieren Docker.

## Seguimiento

El estado, criterios de aceptación y registro de cada mejora se mantienen en [docs/PLAN_MEJORAS_SISTEMA.md](docs/PLAN_MEJORAS_SISTEMA.md).
