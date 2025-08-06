# Variables
DOCKER_COMPOSE = docker compose
APP = $(DOCKER_COMPOSE) exec app
ARTISAN = $(APP) php artisan
COMPOSER = $(APP) composer

# Default target
.DEFAULT_GOAL := help

# --- Help ---
.PHONY: help
help: ## Show this help message
	@echo "Laravel RESTful API Development Commands"
	@echo "======================================="
	@echo ""
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)
	@echo ""
	@echo "Quick start: make setup"

# --- Docker Commands ---
.PHONY: build up down restart ps

build: ## Build Docker images
	@echo ">>> Building development environment images..."
	@$(DOCKER_COMPOSE) build

up: ## Start all services in background
	@echo ">>> Starting all services in background..."
	@$(DOCKER_COMPOSE) up -d

down: ## Stop all services
	@echo ">>> Stopping all services..."
	@$(DOCKER_COMPOSE) down --remove-orphans

restart: down up ## Restart all services

ps: ## Show running containers
	@$(DOCKER_COMPOSE) ps

# --- Development Workflow ---
.PHONY: dev install setup

install: ## Install Composer dependencies
	@echo ">>> Installing Composer dependencies..."
	@$(COMPOSER) install

permissions:
	@echo ">>> Give permissions to bootstrap/cache..."
	$(APP) chown -R www-data:www-data storage bootstrap/cache
	$(APP) chmod -R 775 storage bootstrap/cache

setup: build up ## Complete development environment setup
	@echo ">>> Setting up Laravel RESTful API environment..."
	@$(DOCKER_COMPOSE) exec -T app cp .env.example .env
	@$(MAKE) permissions
	@$(MAKE) install
	@$(MAKE) key
	@$(MAKE) migrate
	@echo ">>> Setup complete!"
	@echo ">>> API available at: http://localhost:8000"

# --- Artisan and Tooling Commands ---
.PHONY: key migrate fresh seed test

key: ## Generate application key
	@echo ">>> Generating application key..."
	@$(ARTISAN) key:generate

migrate: ## Run database migrations
	@echo ">>> Running database migrations..."
	@$(ARTISAN) migrate

fresh: ## Refresh database (drop and recreate)
	@echo ">>> Refreshing database..."
	@$(ARTISAN) migrate:fresh

seed: ## Seed database with sample data
	@echo ">>> Seeding database..."
	@$(ARTISAN) db:seed

test: ## Run test suite
	@echo ">>> Running tests..."
	@$(ARTISAN) test

# --- Additional Development Commands ---
.PHONY: shell logs clean cache tinker routes worker

routes: ## List API routes
	@echo ">>> Listing API routes..."
	@$(ARTISAN) route:list --path=api

shell: ## Open bash shell in app container
	@$(DOCKER_COMPOSE) exec app bash

tinker: ## Open Laravel Tinker REPL
	@$(ARTISAN) tinker

cache: ## Clear all application caches
	@echo ">>> Clearing application cache..."
	@$(ARTISAN) cache:clear
	@$(ARTISAN) config:clear
	@$(ARTISAN) route:clear
	@$(ARTISAN) view:clear

clean: down ## Clean up containers, networks, and volumes
	@echo ">>> Cleaning up containers, networks, and volumes..."
	@$(DOCKER_COMPOSE) down -v --remove-orphans
	@docker system prune -f

logs: ## Show logs for all services
	@$(DOCKER_COMPOSE) logs -f

logs-app: ## Show logs for app container
	@$(DOCKER_COMPOSE) logs -f app

logs-nginx: ## Show logs for nginx container
	@$(DOCKER_COMPOSE) logs -f nginx

worker: ## Start queue worker manually
	@echo ">>> Starting queue worker..."
	@$(ARTISAN) queue:work --verbose --tries=3 --timeout=90
