.DEFAULT_GOAL := help

.PHONY: help start stop db db-reset db-diff db-update docker-logs game-create vendor-install load-fixtures

GAME ?= riftbound

## help: Display this help message listing all available targets
help:
	@echo "Card Labs - Available make targets:"
	@echo ""
	@awk 'BEGIN {FS = ":.*##"; printf "Usage: make <target>\n\nTargets:\n"} /^[a-zA-Z_-]+:.*?##/ { printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)
	@echo ""
	@echo "Host at: http://localhost:8000/"
	@echo ""

## start: Build and start all Docker containers in detached mode
start: ## Build and start all Docker containers in detached mode
	docker compose up -d --build
	@echo "The project should be run at: http://localhost:8000/"
	@echo ""

## stop: Stop and remove all Docker containers
stop: ## Stop and remove all Docker containers
	docker compose down

## db: Drop, recreate the database, run all Doctrine migrations and load fixtures
db: ## Drop, recreate the database, run all Doctrine migrations and load fixtures
	docker compose exec php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
	$(MAKE) load-fixtures
	$(MAKE) game-create GAME=riftbound

## db-reset: Reset the database (schema + fixtures + cards)
# Cards are imported by `game-create`, which `db` already runs — nothing to add here
# until the deck import comes back.
db-reset: db ## Reset the database (schema + fixtures + cards)

## db-diff: Generate a new Doctrine migration from entity changes
db-diff: ## Generate a new Doctrine migration from entity changes
	docker compose exec php php bin/console doctrine:migrations:diff --no-interaction --formatted

## db-update: Run pending Doctrine migrations on the local environment
db-update: ## Run pending Doctrine migrations on the local environment
	docker compose exec php php bin/console doctrine:migrations:migrate

## docker-logs: Follow logs of all running Docker containers
docker-logs: ## Follow logs of all running Docker containers
	docker compose logs -f

## game-create: Create a game, its CardSets and import its cards (usage: make game-create GAME=riftbound)
game-create: ## Create a game, its CardSets and import its cards (usage: make game-create GAME=riftbound)
	docker compose exec php php bin/console $(GAME):game:create

### card-import: Import cards into the database via the card:dump command
#card-import: ## Import cards into the database via the card:dump command
#	docker compose exec php php bin/console card:dump
#
### decks-import: Import decks into the database via the deck:import command
#decks-import: ## Import decks into the database via the deck:import command
#	docker compose exec php php bin/console deck:import
#
### decks-truncate: Truncate decks table by running deck:import --truncate
#decks-truncate: ## Truncate decks table by running deck:import --truncate
#	docker compose exec php php bin/console deck:import --truncate

## vendor-install: Install PHP dependencies via Composer inside the php container
vendor-install: ## Install PHP dependencies via Composer inside the php container
	docker compose exec php composer install --no-interaction

## load-fixtures: Load Hautelook fixtures into the database
load-fixtures: ## Load Hautelook fixtures into the database
	docker compose exec php php bin/console hautelook:fixtures:load --no-interaction

php-sh:
	docker compose exec php bash

db-test:
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose exec -e APP_ENV=test php php bin/console hautelook:fixtures:load --no-interaction

test:
	docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit

