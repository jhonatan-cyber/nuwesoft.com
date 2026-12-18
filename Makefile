# ──────────────────────────────────────────────────
#  Nuwesoft.com — Local Development Makefile (nativo, sin Docker)
#  Requiere: PHP 8.4, Composer, Bun y PostgreSQL/Redis locales
#  (o los drivers file/database si no hay Redis).
#  Uso: make <target>
# ──────────────────────────────────────────────────

PHP      ?= php
BUN      ?= bun
COMPOSER ?= composer
PORT     ?= 8080
VITE_PORT ?= 5173

ARTISAN = $(PHP) artisan

# ─── First-time Setup ────────────────────────────

.PHONY: setup
setup: install artisan-key migrate seed build
	@echo "✅ Setup completo → http://localhost:$(PORT)"

.PHONY: fresh-setup
fresh-setup: install artisan-key migrate-fresh seed build
	@echo "✅ Setup limpio completo → http://localhost:$(PORT)"

# ─── Dependencies ────────────────────────────────

.PHONY: install
install: composer-install node-install

.PHONY: composer-install
composer-install:
	@$(COMPOSER) install

.PHONY: composer-update
composer-update:
	@$(COMPOSER) update

.PHONY: node-install
node-install:
	@$(BUN) install

.PHONY: node-update
node-update:
	@$(BUN) update

# ─── Servers ─────────────────────────────────────

.PHONY: dev
dev:
	@$(COMPOSER) dev

.PHONY: serve
serve:
	@$(ARTISAN) serve --host=127.0.0.1 --port=$(PORT)

.PHONY: vite
vite:
	@$(BUN) run dev --port=$(VITE_PORT)

.PHONY: queue
queue:
	@$(ARTISAN) queue:work --queue=default --tries=3 --sleep=1

.PHONY: rust
rust:
	cargo run --manifest-path rust-service/Cargo.toml

.PHONY: rust-check
rust-check:
	cd rust-service && cargo fmt --check && cargo check

# ─── Artisan Shortcuts ───────────────────────────

.PHONY: artisan-key
artisan-key:
	@$(ARTISAN) key:generate --force

.PHONY: migrate
migrate:
	@$(ARTISAN) migrate --force

.PHONY: migrate-fresh
migrate-fresh:
	@$(ARTISAN) migrate:fresh --force

.PHONY: migrate-rollback
migrate-rollback:
	@$(ARTISAN) migrate:rollback --force

.PHONY: seed
seed:
	@$(ARTISAN) db:seed --force

.PHONY: fresh
fresh: migrate-fresh seed
	@echo "✅ Base de datos recreada y sembrada"

.PHONY: tinker
tinker:
	@$(ARTISAN) tinker

# ─── Caching ─────────────────────────────────────

.PHONY: cache-clear
cache-clear:
	@$(ARTISAN) cache:clear
	@$(ARTISAN) config:clear
	@$(ARTISAN) route:clear
	@$(ARTISAN) view:clear
	@$(ARTISAN) event:clear
	@echo "✅ Cachés limpiadas"

.PHONY: cache-optimize
cache-optimize:
	@$(ARTISAN) config:cache
	@$(ARTISAN) route:cache
	@$(ARTISAN) view:cache
	@$(ARTISAN) event:cache
	@echo "✅ Cachés optimizadas"

# ─── Testing & Quality ───────────────────────────

.PHONY: test
test:
	@$(ARTISAN) test

.PHONY: test-env
test-env:
	@$(ARTISAN) test --env=testing

.PHONY: test-e2e
test-e2e:
	@$(BUN) run test:e2e

.PHONY: test-front
test-front:
	@$(BUN) run test

.PHONY: pint
pint:
	@$(PHP) vendor/bin/pint --test

.PHONY: pint-fix
pint-fix:
	@$(PHP) vendor/bin/pint

.PHONY: stan
stan:
	@$(PHP) vendor/bin/phpstan analyse --no-progress --memory-limit=512M

.PHONY: lint
lint: pint stan
	@echo "✅ Calidad PHP verificada"

.PHONY: lint-front
lint-front:
	@$(BUN) run lint

# ─── Frontend ────────────────────────────────────

.PHONY: build
build:
	@$(BUN) run build

# ─── Debugging ───────────────────────────────────

.PHONY: logs
logs:
	@tail -f storage/logs/laravel.log

.PHONY: queue-failed
queue-failed:
	@$(ARTISAN) queue:failed

# ─── Production-like (sin debug) ─────────────────

.PHONY: production
production:
	@$(ARTISAN) config:cache
	@$(ARTISAN) route:cache
	@$(ARTISAN) view:cache
	@$(ARTISAN) event:cache
	@$(BUN) run build
	@echo "✅ Assets compilados y cachés optimizadas"

# ─── Utility ─────────────────────────────────────

.PHONY: verify
verify:
	@echo "── Base de datos ──"
	@$(ARTISAN) migrate:status 2>/dev/null | tail -5
	@echo ""
	@echo "── HTTP ──"
	@curl -s -o /dev/null -w "  localhost:$(PORT) → HTTP %{http_code}\n" http://127.0.0.1:$(PORT)/health

.PHONY: help
help:
	@echo "Nuwesoft.com — comandos locales (sin Docker)"
	@echo "============================================"
	@echo ""
	@echo "  Primera vez:"
	@echo "    make setup          Instala, migra, siembra y compila"
	@echo "    make fresh-setup    Base limpia + migraciones + seed + build"
	@echo ""
	@echo "  Servidores:"
	@echo "    make dev            serve + queue + vite (composer dev)"
	@echo "    make serve          Solo Laravel en 127.0.0.1:$(PORT)"
	@echo "    make vite           Solo Vite/HMR en :$(VITE_PORT)"
	@echo "    make queue          Worker de colas en primer plano"
	@echo "    make rust           Servicio Rust en 127.0.0.1:8091"
	@echo ""
	@echo "  Base de datos:"
	@echo "    make migrate        Migraciones pendientes"
	@echo "    make seed           Seeders"
	@echo "    make fresh          migrate:fresh + seed"
	@echo "    make migrate-rollback  Revierte la última migración"
	@echo "    make tinker         Consola interactiva"
	@echo ""
	@echo "  Dependencias:"
	@echo "    make install        composer install + bun install"
	@echo ""
	@echo "  Calidad:"
	@echo "    make test           PHPUnit (env actual)"
	@echo "    make test-env       PHPUnit con .env.testing"
	@echo "    make test-front     Vitest"
	@echo "    make test-e2e       Playwright"
	@echo "    make lint           Pint + PHPStan"
	@echo "    make lint-front     ESLint"
	@echo "    make pint-fix       Corrige estilo"
	@echo ""
	@echo "  Frontend:"
	@echo "    make build          Build de producción (Vite)"
	@echo ""
	@echo "  Depuración:"
	@echo "    make logs           Tail de storage/logs/laravel.log"
	@echo "    make queue-failed   Jobs fallidos"
	@echo "    make cache-clear    Limpia todas las cachés"
	@echo "    make cache-optimize Optimiza todas las cachés"
	@echo "    make verify         Estado de BD y healthcheck"
