# Bondok Tekrar - Development Makefile
# =====================================
# Quick start: make setup
# Help: make help

.DEFAULT_GOAL := help
.PHONY: help

# Colors for output
BLUE := \033[36m
GREEN := \033[32m
YELLOW := \033[33m
RED := \033[31m
RESET := \033[0m

# Laravel Sail configuration
SAIL := ./vendor/bin/sail

# Always use Sail commands for this project
PHP := $(SAIL) php
COMPOSER := $(SAIL) composer
ARTISAN := $(SAIL) artisan
EXEC := $(SAIL)

help: ## Show this help message
	@echo "$(BLUE)Bondok Tekrar - Available Commands$(RESET)"
	@echo "$(BLUE)====================================$(RESET)"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "$(GREEN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "$(YELLOW)Quick Start:$(RESET)"
	@echo "  1. Clone the repository"
	@echo "  2. Run: $(GREEN)make setup$(RESET)"
	@echo "  3. Access: http://localhost:9898"
	@echo ""

# ============================================
# 🚀 Setup & Installation
# ============================================

setup: ## 🚀 Complete local setup (one command to rule them all!)
	@echo "$(BLUE)╔════════════════════════════════════════╗$(RESET)"
	@echo "$(BLUE)║  Bondok Tekrar - Local Setup          ║$(RESET)"
	@echo "$(BLUE)╚════════════════════════════════════════╝$(RESET)"
	@echo ""
	@$(MAKE) --no-print-directory check-requirements
	@$(MAKE) --no-print-directory setup-env
	@$(MAKE) --no-print-directory docker-up
	@$(MAKE) --no-print-directory install-deps
	@$(MAKE) --no-print-directory setup-app
	@echo ""
	@echo "$(GREEN)✓ Setup complete!$(RESET)"
	@echo ""
	@echo "$(YELLOW)Next steps:$(RESET)"
	@echo "  • Backend API: $(BLUE)http://localhost:9898$(RESET)"
	@echo "  • Frontend App: $(BLUE)http://localhost:3010$(RESET)"
	@echo "  • Admin Panel: $(BLUE)http://localhost:3020$(RESET)"
	@echo "  • API Docs: $(BLUE)http://localhost:9898/docs/api$(RESET)"
	@echo ""
	@echo "$(YELLOW)Useful commands:$(RESET)"
	@echo "  • Run tests: $(GREEN)make test$(RESET)"
	@echo "  • View logs: $(GREEN)make logs$(RESET)"
	@echo "  • Reset DB: $(GREEN)make db-fresh$(RESET)"
	@echo ""

check-requirements: ## Check if required tools are installed
	@echo "$(YELLOW)→ Checking requirements...$(RESET)"
	@command -v docker >/dev/null 2>&1 || { echo "$(RED)✗ Docker is not installed$(RESET)"; exit 1; }
	@command -v docker-compose >/dev/null 2>&1 || { echo "$(RED)✗ Docker Compose is not installed$(RESET)"; exit 1; }
	@if [ ! -d ../frontend ]; then \
		echo "$(RED)✗ ../frontend directory not found$(RESET)"; \
		echo "$(YELLOW)  Frontend is required for app and admin services$(RESET)"; \
		exit 1; \
	fi
	@if [ ! -f ../all_databases_backup.sql ]; then \
		echo "$(RED)✗ ../all_databases_backup.sql not found$(RESET)"; \
		echo "$(YELLOW)  Database dump is required for setup$(RESET)"; \
		exit 1; \
	fi
	@echo "$(GREEN)✓ All requirements met$(RESET)"

setup-env: ## Setup .env file
	@echo "$(YELLOW)→ Setting up environment file...$(RESET)"
	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		sed -i '' 's/\r$$//' .env 2>/dev/null || sed -i 's/\r$$//' .env 2>/dev/null || true; \
		echo "$(GREEN)✓ Created .env from .env.example$(RESET)"; \
	else \
		echo "$(YELLOW)⚠ .env already exists, skipping$(RESET)"; \
	fi
	@sed -i '' 's/\r$$//' vendor/bin/sail 2>/dev/null || sed -i 's/\r$$//' vendor/bin/sail 2>/dev/null || true

docker-up: ## Start Docker containers
	@echo "$(YELLOW)→ Starting Docker containers...$(RESET)"
	@$(SAIL) up -d
	@echo "$(YELLOW)→ Waiting for services to be ready...$(RESET)"
	@sleep 5
	@echo "$(GREEN)✓ Docker containers started$(RESET)"

install-deps: ## Install PHP dependencies
	@echo "$(YELLOW)→ Installing PHP dependencies...$(RESET)"
	@$(COMPOSER) install
	@echo "$(YELLOW)→ Setting up GrumPHP hooks for Docker...$(RESET)"
	@$(SAIL) exec laravel.test vendor/bin/grumphp git:init
	@echo "$(GREEN)✓ Dependencies installed$(RESET)"

setup-app: ## Setup Laravel application
	@echo "$(YELLOW)→ Generating application key...$(RESET)"
	@$(ARTISAN) key:generate --ansi
	@echo "$(YELLOW)→ Importing database dump...$(RESET)"
	@$(MAKE) --no-print-directory db-import
	@echo "$(YELLOW)→ Running migrations to update schema...$(RESET)"
	@$(ARTISAN) migrate --force || true
	@echo "$(YELLOW)→ Creating storage link...$(RESET)"
	@$(ARTISAN) storage:link || true
	@echo "$(GREEN)✓ Application setup complete$(RESET)"

install: install-deps ## Alias for install-deps

# ============================================
# 🐳 Docker Management
# ============================================

up: docker-up ## Start all Docker services

down: ## Stop all Docker services
	@echo "$(YELLOW)→ Stopping Docker containers...$(RESET)"
	@$(SAIL) down
	@echo "$(GREEN)✓ Containers stopped$(RESET)"

restart: ## Restart all Docker services
	@$(MAKE) --no-print-directory down
	@$(MAKE) --no-print-directory up

logs: ## Show Docker logs (follow mode)
	@$(SAIL) logs -f

logs-app: ## Show Laravel app logs only
	@$(SAIL) logs -f laravel.test

ps: ## Show running containers
	@$(SAIL) ps

shell: ## Open shell in Laravel container
	@$(SAIL) shell

root-shell: ## Open root shell in Laravel container
	@$(SAIL) root-shell

# ============================================
# 🧪 Testing
# ============================================

test: ## Run all tests
	@echo "$(YELLOW)→ Running tests...$(RESET)"
	@$(ARTISAN) test

test-filter: ## Run filtered tests (usage: make test-filter FILTER=TestName)
	@echo "$(YELLOW)→ Running filtered tests...$(RESET)"
	@$(ARTISAN) test --filter=$(FILTER)

test-coverage: ## Run tests with coverage report
	@echo "$(YELLOW)→ Running tests with coverage...$(RESET)"
	@$(ARTISAN) test --coverage

test-parallel: ## Run tests in parallel
	@echo "$(YELLOW)→ Running tests in parallel...$(RESET)"
	@$(ARTISAN) test --parallel

# ============================================
# 🗄️  Database Management
# ============================================

migrate: ## Run database migrations
	@echo "$(YELLOW)→ Running migrations...$(RESET)"
	@$(ARTISAN) migrate
	@echo "$(GREEN)✓ Migrations complete$(RESET)"

migrate-fresh: ## Fresh migration (WARNING: destroys data)
	@echo "$(RED)⚠ WARNING: This will destroy all data!$(RESET)"
	@read -p "Are you sure? [y/N] " -n 1 -r; \
	echo; \
	if [[ $$REPLY =~ ^[Yy]$$ ]]; then \
		$(ARTISAN) migrate:fresh; \
		echo "$(GREEN)✓ Fresh migration complete$(RESET)"; \
	else \
		echo "$(YELLOW)Cancelled$(RESET)"; \
	fi

db-fresh: ## Fresh migration with seeding (WARNING: destroys data)
	@echo "$(RED)⚠ WARNING: This will destroy all data!$(RESET)"
	@read -p "Are you sure? [y/N] " -n 1 -r; \
	echo; \
	if [[ $$REPLY =~ ^[Yy]$$ ]]; then \
		$(ARTISAN) migrate:fresh --seed; \
		echo "$(GREEN)✓ Database reset with seed data$(RESET)"; \
	else \
		echo "$(YELLOW)Cancelled$(RESET)"; \
	fi

db-seed: ## Run database seeders
	@echo "$(YELLOW)→ Seeding database...$(RESET)"
	@$(ARTISAN) db:seed
	@echo "$(GREEN)✓ Seeding complete$(RESET)"

db-reset: ## Reset database (migrate:fresh + seed)
	@$(MAKE) --no-print-directory db-fresh

db-import: ## Import leader_board_ob from ../all_databases_backup.sql
	@echo "$(YELLOW)→ Importing database dump...$(RESET)"
	@if [ ! -f ../all_databases_backup.sql ]; then \
		echo "$(RED)✗ ../all_databases_backup.sql not found$(RESET)"; \
		exit 1; \
	fi
	@echo "$(YELLOW)→ Extracting leader_board_ob database...$(RESET)"
	@sed -n '/^USE `leader_board_ob`/,/^USE `/p' ../all_databases_backup.sql | sed '$$d' | sed 's/leader_board_ob/laravel/g' > /tmp/leader_board_ob_only.sql
	@echo "SET NAMES utf8mb4;" > /tmp/leader_board_ob_import.sql
	@echo "SET CHARACTER SET utf8mb4;" >> /tmp/leader_board_ob_import.sql
	@echo "SET FOREIGN_KEY_CHECKS=0;" >> /tmp/leader_board_ob_import.sql
	@cat /tmp/leader_board_ob_only.sql >> /tmp/leader_board_ob_import.sql
	@echo "SET FOREIGN_KEY_CHECKS=1;" >> /tmp/leader_board_ob_import.sql
	@echo "$(YELLOW)→ Creating laravel database...$(RESET)"
	@$(SAIL) exec -T mysql mysql -uroot -ppassword -e "DROP DATABASE IF EXISTS laravel; CREATE DATABASE laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>&1 | grep -v "Using a password" || true
	@echo "$(YELLOW)→ Importing into laravel database...$(RESET)"
	@$(SAIL) exec -T mysql mysql -uroot -ppassword --default-character-set=utf8mb4 laravel < /tmp/leader_board_ob_import.sql 2>&1 | grep -v "Using a password" || true
	@rm /tmp/leader_board_ob_only.sql /tmp/leader_board_ob_import.sql
	@echo "$(GREEN)✓ Database imported (leader_board_ob → laravel)$(RESET)"

db-backup: ## Backup database
	@echo "$(YELLOW)→ Creating database backup...$(RESET)"
	@$(ARTISAN) db:backup
	@echo "$(GREEN)✓ Backup complete$(RESET)"

# ============================================
# 🎨 Code Quality
# ============================================

lint: ## Run linter (check only)
	@echo "$(YELLOW)→ Running linter...$(RESET)"
	@$(COMPOSER) lint

lint-fix: ## Fix linting issues automatically
	@echo "$(YELLOW)→ Fixing linting issues...$(RESET)"
	@$(COMPOSER) lint:fix
	@echo "$(GREEN)✓ Linting complete$(RESET)"

stan: ## Run static analysis (PHPStan)
	@echo "$(YELLOW)→ Running static analysis...$(RESET)"
	@$(COMPOSER) stan

stan-baseline: ## Generate PHPStan baseline
	@echo "$(YELLOW)→ Generating PHPStan baseline...$(RESET)"
	@$(COMPOSER) stan:baseline

stan-clear: ## Clear PHPStan cache
	@$(COMPOSER) stan:clear

rector: ## Run Rector (check only)
	@echo "$(YELLOW)→ Running Rector...$(RESET)"
	@$(SAIL) php vendor/bin/rector --dry-run

rector-fix: ## Run Rector and apply changes
	@echo "$(YELLOW)→ Running Rector with fixes...$(RESET)"
	@$(SAIL) php vendor/bin/rector
	@echo "$(GREEN)✓ Rector complete$(RESET)"

quality: lint-fix stan ## Run all quality checks (lint + stan)
	@echo "$(GREEN)✓ All quality checks passed$(RESET)"

pre-commit: ## Run pre-commit checks (used by GrumPHP)
	@echo "$(YELLOW)→ Running pre-commit checks...$(RESET)"
	@$(COMPOSER) pre-commit
	@echo "$(GREEN)✓ Pre-commit checks passed$(RESET)"

grumphp-init: ## Initialize GrumPHP git hooks to run inside Docker container
	@echo "$(YELLOW)→ Initializing GrumPHP hooks for Docker...$(RESET)"
	@$(SAIL) exec laravel.test vendor/bin/grumphp git:init
	@echo "$(GREEN)✓ GrumPHP hooks initialized$(RESET)"

# ============================================
# 🧹 Cleanup & Cache
# ============================================

clear: ## Clear all Laravel caches
	@echo "$(YELLOW)→ Clearing caches...$(RESET)"
	@$(ARTISAN) cache:clear
	@$(ARTISAN) config:clear
	@$(ARTISAN) route:clear
	@$(ARTISAN) view:clear
	@echo "$(GREEN)✓ Caches cleared$(RESET)"

clear-all: clear ## Clear all caches including compiled files
	@echo "$(YELLOW)→ Clearing compiled files...$(RESET)"
	@rm -rf bootstrap/cache/*.php
	@$(COMPOSER) dump-autoload
	@echo "$(GREEN)✓ All caches and compiled files cleared$(RESET)"

optimize: ## Optimize for production
	@echo "$(YELLOW)→ Optimizing application...$(RESET)"
	@$(ARTISAN) config:cache
	@$(ARTISAN) route:cache
	@$(ARTISAN) view:cache
	@$(ARTISAN) optimize
	@$(COMPOSER) install --optimize-autoloader --no-dev
	@echo "$(GREEN)✓ Optimization complete$(RESET)"

# ============================================
# 📚 Documentation
# ============================================

docs: ## Generate API documentation (Scramble)
	@echo "$(YELLOW)→ Generating API documentation...$(RESET)"
	@$(ARTISAN) scramble:generate
	@echo "$(GREEN)✓ Documentation generated$(RESET)"
	@echo "$(BLUE)→ View at: http://localhost:9898/docs/api$(RESET)"

ide-helper: ## Generate IDE helper files
	@echo "$(YELLOW)→ Generating IDE helper files...$(RESET)"
	@$(ARTISAN) ide-helper:generate || echo "$(YELLOW)ide-helper not installed$(RESET)"
	@$(ARTISAN) ide-helper:models --nowrite || echo "$(YELLOW)ide-helper not installed$(RESET)"
	@echo "$(GREEN)✓ IDE helper files generated$(RESET)"

# ============================================
# 🔧 Utilities
# ============================================

tinker: ## Open Laravel Tinker REPL
	@$(ARTISAN) tinker

queue-work: ## Start queue worker
	@echo "$(YELLOW)→ Starting queue worker...$(RESET)"
	@$(ARTISAN) queue:work

queue-listen: ## Listen to queue
	@$(ARTISAN) queue:listen

telescope-prune: ## Prune old Telescope entries
	@$(ARTISAN) telescope:prune --hours=336

routes: ## Show all registered routes
	@$(ARTISAN) route:list

routes-api: ## Show API routes only
	@$(ARTISAN) route:list --path=api

# ============================================
# 🚀 Deployment (CI/CD)
# ============================================

deploy-prepare: ## Prepare for deployment (install deps, optimize)
	@echo "$(YELLOW)→ Preparing for deployment...$(RESET)"
	@$(COMPOSER) install --no-dev --optimize-autoloader --no-interaction
	@$(ARTISAN) config:cache
	@$(ARTISAN) route:cache
	@$(ARTISAN) view:cache
	@echo "$(GREEN)✓ Deployment preparation complete$(RESET)"

deploy-migrate: ## Run production migrations
	@echo "$(YELLOW)→ Running production migrations...$(RESET)"
	@$(ARTISAN) migrate --force
	@echo "$(GREEN)✓ Migrations complete$(RESET)"

deploy-optimize: ## Optimize for production
	@echo "$(YELLOW)→ Optimizing for production...$(RESET)"
	@$(ARTISAN) optimize
	@$(ARTISAN) scramble:generate
	@echo "$(GREEN)✓ Optimization complete$(RESET)"

deploy: deploy-prepare deploy-migrate deploy-optimize ## Full deployment process
	@echo "$(GREEN)✓ Deployment complete$(RESET)"
