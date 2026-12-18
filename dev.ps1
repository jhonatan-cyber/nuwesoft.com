# ──────────────────────────────────────────────────
#  Nuwesoft.com — PowerShell Dev Commands (sin Docker)
#  Uso: .\dev.ps1 <command>
#  Requiere PHP 8.4, Composer, Bun y PostgreSQL/Redis locales.
# ──────────────────────────────────────────────────
param(
    [Parameter(Position=0)]
    [string]$Command = "help"
)

$PHP = "php"
$BUN = "bun"
$COMPOSER = "composer"
$ARTISAN = "$PHP artisan"
$PORT = if ($env:APP_PORT) { $env:APP_PORT } else { "8080" }

function Show-Help {
    Write-Host @"

  Nuwesoft.com — comandos locales (sin Docker)
  -------------------------------------------

  Setup:
    setup           Instala, migra, siembra y compila
    fresh-setup     Base limpia + migraciones + seed + build

  Servidores:
    dev             serve + queue + vite (composer dev)
    serve           Solo Laravel en 127.0.0.1:$PORT
    vite            Solo Vite/HMR
    queue           Worker de colas
    rust            Servicio Rust en 127.0.0.1:8091

  Base de datos:
    migrate         Migraciones pendientes
    seed            Seeders
    fresh           migrate:fresh + seed
    rollback        Revierte la última migración
    tinker          Consola interactiva

  Dependencias:
    install         composer install + bun install
    composer        composer install
    node            bun install

  Calidad:
    test            PHPUnit
    test-env        PHPUnit con .env.testing
    test-front      Vitest
    test-e2e        Playwright
    lint            Pint + PHPStan
    lint-front      ESLint
    pint-fix        Corrige estilo

  Frontend:
    build           Build de producción (Vite)

  Depuración:
    logs            Tail de storage/logs/laravel.log
    queue-failed    Jobs fallidos
    cache-clear     Limpia todas las cachés
    cache-optimize  Optimiza todas las cachés
    verify          Estado de BD y healthcheck

"@ -ForegroundColor Cyan
}

switch ($Command) {
    "help"           { Show-Help }
    "setup"          { Invoke-Expression "$COMPOSER install"; Invoke-Expression "$BUN install"; Invoke-Expression "$ARTISAN key:generate --force"; Invoke-Expression "$ARTISAN migrate --force"; Invoke-Expression "$ARTISAN db:seed --force"; Invoke-Expression "$BUN run build"; Write-Host "`n✅ Setup completo → http://localhost:$PORT" -ForegroundColor Green }
    "fresh-setup"    { Invoke-Expression "$COMPOSER install"; Invoke-Expression "$BUN install"; Invoke-Expression "$ARTISAN key:generate --force"; Invoke-Expression "$ARTISAN migrate:fresh --force"; Invoke-Expression "$ARTISAN db:seed --force"; Invoke-Expression "$BUN run build"; Write-Host "`n✅ Setup limpio completo" -ForegroundColor Green }
    "dev"            { Invoke-Expression "$COMPOSER dev" }
    "serve"          { Invoke-Expression "$ARTISAN serve --host=127.0.0.1 --port=$PORT" }
    "vite"           { Invoke-Expression "$BUN run dev" }
    "queue"          { Invoke-Expression "$ARTISAN queue:work --queue=default --tries=3 --sleep=1" }
    "rust"           { Invoke-Expression "cargo run --manifest-path rust-service/Cargo.toml" }
    "migrate"        { Invoke-Expression "$ARTISAN migrate --force" }
    "seed"           { Invoke-Expression "$ARTISAN db:seed --force" }
    "fresh"          { Invoke-Expression "$ARTISAN migrate:fresh --force"; Invoke-Expression "$ARTISAN db:seed --force"; Write-Host "`n✅ Base de datos recreada y sembrada" -ForegroundColor Green }
    "rollback"       { Invoke-Expression "$ARTISAN migrate:rollback --force" }
    "tinker"         { Invoke-Expression "$ARTISAN tinker" }
    "install"        { Invoke-Expression "$COMPOSER install"; Invoke-Expression "$BUN install" }
    "composer"       { Invoke-Expression "$COMPOSER install" }
    "node"           { Invoke-Expression "$BUN install" }
    "test"           { Invoke-Expression "$ARTISAN test" }
    "test-env"       { Invoke-Expression "$ARTISAN test --env=testing" }
    "test-front"     { Invoke-Expression "$BUN run test" }
    "test-e2e"       { Invoke-Expression "$BUN run test:e2e" }
    "lint"           { Invoke-Expression "$PHP vendor/bin/pint --test"; Invoke-Expression "$PHP vendor/bin/phpstan analyse --no-progress --memory-limit=512M"; Write-Host "`n✅ Calidad PHP verificada" -ForegroundColor Green }
    "lint-front"     { Invoke-Expression "$BUN run lint" }
    "pint-fix"       { Invoke-Expression "$PHP vendor/bin/pint" }
    "build"          { Invoke-Expression "$BUN run build" }
    "logs"           { Get-Content storage/logs/laravel.log -Wait -Tail 50 }
    "queue-failed"   { Invoke-Expression "$ARTISAN queue:failed" }
    "cache-clear"    { Invoke-Expression "$ARTISAN cache:clear"; Invoke-Expression "$ARTISAN config:clear"; Invoke-Expression "$ARTISAN route:clear"; Invoke-Expression "$ARTISAN view:clear"; Write-Host "`n✅ Cachés limpiadas" -ForegroundColor Green }
    "cache-optimize" { Invoke-Expression "$ARTISAN config:cache"; Invoke-Expression "$ARTISAN route:cache"; Invoke-Expression "$ARTISAN view:cache"; Write-Host "`n✅ Cachés optimizadas" -ForegroundColor Green }
    "verify"         { Write-Host "`n── Base de datos ──"; Invoke-Expression "$ARTISAN migrate:status"; Write-Host "`n── HTTP ──"; Invoke-Expression "curl.exe -s -o NUL -w '  localhost:$PORT -> HTTP %{http_code}' http://127.0.0.1:$PORT/health"; Write-Host "" }
    default          { Write-Host "Unknown command: $Command" -ForegroundColor Red; Show-Help }
}
