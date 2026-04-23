.PHONY: help build up down restart logs install migrate seed sync shell-php shell-node test

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

build: ## Build all Docker containers
	docker compose build

up: ## Start all containers
	docker compose up -d

down: ## Stop all containers
	docker compose down

restart: ## Restart all containers
	docker compose down && docker compose up -d

logs: ## View container logs
	docker compose logs -f

logs-php: ## View PHP container logs
	docker compose logs -f php

install: ## Install backend dependencies
	docker compose exec php composer install

migrate: ## Run database migrations
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

seed: ## Seed database with default currencies and settings
	docker compose exec php php bin/console app:db:seed

sync: ## Fetch and sync exchange rates from CBR
	docker compose exec php php bin/console app:rates:sync

sync-yesterday: ## Sync exchange rates for yesterday (for diff comparison)
	docker compose exec php php bin/console app:rates:sync --date=$$(date -v-1d +%Y-%m-%d 2>/dev/null || date -d "yesterday" +%Y-%m-%d)

setup: build up install migrate seed sync-yesterday sync ## Full setup: build, start, install, migrate, seed, and sync rates

shell-php: ## Open shell in PHP container
	docker compose exec php bash

shell-node: ## Open shell in Node container
	docker compose exec frontend sh

test: ## Run PHP unit tests
	docker compose exec php php bin/phpunit

cache-clear: ## Clear Symfony cache
	docker compose exec php php bin/console cache:clear

status: ## Show container status
	docker compose ps
