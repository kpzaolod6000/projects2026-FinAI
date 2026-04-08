# FinAI-Basic — Makefile
# Requires: docker, docker compose, and the external PostgreSQL container running

COMPOSE = docker compose -f docker-compose.yml -f docker-compose.dev.yml
EXEC_APP = $(COMPOSE) exec app
EXEC_NODE = $(COMPOSE) exec node

# ─── Setup ────────────────────────────────────────────────────────────────────

.PHONY: setup
setup: ## First-time project setup (build, install, migrate, seed)
	@echo "▶ Starting PostgreSQL (external)..."
	docker start postgres
	@echo "▶ Building containers..."
	$(COMPOSE) build
	@echo "▶ Installing node dependencies..."
	$(COMPOSE) run --rm node npm install
	@echo "▶ Starting services..."
	$(COMPOSE) up -d
	@echo "▶ Running migrations..."
	$(EXEC_APP) php artisan migrate
	@echo "✔ Setup complete — http://localhost"

# ─── Dev ──────────────────────────────────────────────────────────────────────

.PHONY: up
up: ## Start all containers (app + node)
	docker start postgres
	$(COMPOSE) up -d

.PHONY: down
down: ## Stop all containers
	$(COMPOSE) down

.PHONY: restart
restart: down up ## Restart all containers

.PHONY: logs
logs: ## Tail logs from all containers
	$(COMPOSE) logs -f

.PHONY: logs-app
logs-app: ## Tail logs from app container
	$(COMPOSE) logs -f app

.PHONY: logs-node
logs-node: ## Tail logs from node container
	$(COMPOSE) logs -f node

.PHONY: shell
shell: ## Open a bash shell in the app container
	$(EXEC_APP) bash

.PHONY: tinker
tinker: ## Open Laravel Tinker REPL
	$(EXEC_APP) php artisan tinker

# ─── Database ─────────────────────────────────────────────────────────────────

.PHONY: migrate
migrate: ## Run database migrations
	$(EXEC_APP) php artisan migrate

.PHONY: migrate-fresh
migrate-fresh: ## Drop all tables and re-run migrations
	$(EXEC_APP) php artisan migrate:fresh

.PHONY: migrate-fresh-seed
migrate-fresh-seed: ## Drop all tables, re-run migrations, and seed
	$(EXEC_APP) php artisan migrate:fresh --seed

.PHONY: seed
seed: ## Run database seeders
	$(EXEC_APP) php artisan db:seed

.PHONY: rollback
rollback: ## Rollback last migration batch
	$(EXEC_APP) php artisan migrate:rollback

# ─── Testing ──────────────────────────────────────────────────────────────────

.PHONY: test
test: ## Run all tests
	$(EXEC_APP) php artisan test

.PHONY: test-unit
test-unit: ## Run unit tests only
	$(EXEC_APP) php artisan test --filter=Unit

.PHONY: test-feature
test-feature: ## Run feature tests only
	$(EXEC_APP) php artisan test --filter=Feature

.PHONY: test-parallel
test-parallel: ## Run tests in parallel
	$(EXEC_APP) php artisan test --parallel

.PHONY: test-filter
test-filter: ## Run a specific test (usage: make test-filter NAME=TestName)
	$(EXEC_APP) php artisan test --filter=$(NAME)

# ─── Code Quality ─────────────────────────────────────────────────────────────

.PHONY: pint
pint: ## Run Laravel Pint (code formatter)
	$(EXEC_APP) ./vendor/bin/pint

.PHONY: pint-check
pint-check: ## Check formatting without applying fixes
	$(EXEC_APP) ./vendor/bin/pint --test

# ─── Dependencies ─────────────────────────────────────────────────────────────

.PHONY: composer-install
composer-install: ## Install PHP dependencies
	$(EXEC_APP) composer install

.PHONY: composer-update
composer-update: ## Update PHP dependencies
	$(EXEC_APP) composer update

.PHONY: npm-install
npm-install: ## Install Node dependencies
	$(COMPOSE) run --rm node npm install

.PHONY: npm-build
npm-build: ## Build frontend assets for production
	$(COMPOSE) run --rm node npm run build

# ─── Artisan ──────────────────────────────────────────────────────────────────

.PHONY: artisan
artisan: ## Run any artisan command (usage: make artisan CMD="route:list")
	$(EXEC_APP) php artisan $(CMD)

.PHONY: routes
routes: ## List all registered routes
	$(EXEC_APP) php artisan route:list

.PHONY: cache-clear
cache-clear: ## Clear all caches
	$(EXEC_APP) php artisan config:clear
	$(EXEC_APP) php artisan cache:clear
	$(EXEC_APP) php artisan route:clear
	$(EXEC_APP) php artisan view:clear

.PHONY: optimize
optimize: ## Cache config, routes, and views
	$(EXEC_APP) php artisan optimize

# ─── Build ────────────────────────────────────────────────────────────────────

.PHONY: build
build: ## Rebuild Docker containers
	$(COMPOSE) build

.PHONY: build-no-cache
build-no-cache: ## Rebuild Docker containers without cache
	$(COMPOSE) build --no-cache

# ─── Help ─────────────────────────────────────────────────────────────────────

.PHONY: help
help: ## Show this help message
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

.DEFAULT_GOAL := help
