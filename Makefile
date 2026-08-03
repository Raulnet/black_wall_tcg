.DEFAULT_GOAL := help

.PHONY: help start stop db db-reset db-diff db-update docker-logs game-create rules-import rules-import-all decks-import vendor-install load-fixtures ast-report ast-gaps ast-generate

GAME ?= riftbound
# Rows listed by `make ast-report`; the aggregates above them are never truncated.
LIMIT ?= 10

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
	$(MAKE) game-create GAME=$(GAME)
	$(MAKE) rules-import GAME=$(GAME)
	$(MAKE) rules-import-all
	$(MAKE) decks-import GAME=$(GAME)

## db-reset: Reset the database (schema + fixtures + cards + decks)
# Everything is already chained by `db`: fixtures, then `game-create` for the cards, then
# `decks-import` for the preconstructed deck lists.
db-reset: db ## Reset the database (schema + fixtures + cards + decks)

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

## rules-import: Import a game's rulebook as GameRule/GameRuleText rows (usage: make rules-import GAME=riftbound)
# Requires `game-create` first: the rules hang off a game. Runs before `decks-import` only
# because the deck import is the long one — neither depends on the other.
# Idempotent, and English only: `--locale=fr_FR` imports the French document as a
# translation, but it trails the English one by 346 numbers, so wiring it here would ship a
# rules browser silently mixing two revisions of the game.
rules-import: ## Import a game's rulebook as GameRule/GameRuleText rows (usage: make rules-import GAME=riftbound)
	docker compose exec php php bin/console $(GAME):rules:import

## rules-import-all: Import the rulebooks of the games that have one but no card corpus
# Magic and Cyberpunk are rulebook-only plugins: no `{game}:game:create`, so their import
# creates the `game` row itself. Cyberpunk is the one game whose two languages are both
# loaded — its English and French documents are index-for-index identical, where Riftbound's
# French trails its English by 346 numbers and therefore stays out.
rules-import-all: ## Import the Magic and Cyberpunk rulebooks (rulebook-only plugins)
	docker compose exec php php bin/console magic:rules:import
	docker compose exec php php bin/console cyberpunk:rules:import
	docker compose exec php php bin/console cyberpunk:rules:import --locale=fr_FR

## decks-import: Import a game's deck lists as Deck/DeckCard rows (usage: make decks-import GAME=riftbound)
# Requires `game-create` first: deck lines are matched against the imported cards by name.
# Idempotent — re-running updates the existing decks instead of duplicating them.
decks-import: ## Import a game's deck lists as Deck/DeckCard rows (usage: make decks-import GAME=riftbound)
	docker compose exec php php bin/console $(GAME):decks:import

### card-import: Import cards into the database via the card:dump command
#card-import: ## Import cards into the database via the card:dump command
#	docker compose exec php php bin/console card:dump

## vendor-install: Install PHP dependencies via Composer inside the php container
vendor-install: ## Install PHP dependencies via Composer inside the php container
	docker compose exec php composer install --no-interaction

## load-fixtures: Load Hautelook fixtures into the database
load-fixtures: ## Load Hautelook fixtures into the database
	docker compose exec php php bin/console hautelook:fixtures:load --no-interaction

## ast-generate: Regenerate every CardAst artifact from the normalized cards
ast-generate: ## Regenerate every CardAst artifact from the normalized cards
	docker compose exec php php bin/console riftbound:ast:generate --show-diagnostics

## ast-report: Both CardAst health reports at once — unresolved nodes and unparsed context
# The two answer different questions and neither is enough on its own:
#   report-unresolved -> nodes the grammar could not build at all. Corpus is at 0, so this
#                        one is a regression guard: it must stay silent.
#   report-unparsed   -> nodes it did build while dropping part of their text. This is the
#                        rate that still moves, and the one to watch before/after a grammar
#                        change.
# Neither uses --fail-on-find: this is a report, not a gate. Add it by hand in a CI job.
ast-report: ## Run the three CardAst reports (unresolved + unparsed + gaps) in one go
	@echo "=== Unresolved nodes (expected: none) ==="
	@docker compose exec php php bin/console app:riftbound:cards:report-unresolved --limit=$(LIMIT)
	@echo "=== Unparsed context (the rate to watch) ==="
	@docker compose exec php php bin/console app:riftbound:cards:report-unparsed --limit=$(LIMIT)
	@echo "=== Gaps (skipped / dropped / unresolved, incl. what leaves no trace) ==="
	@docker compose exec php php bin/console app:riftbound:cards:report-gaps --limit=$(LIMIT)

## ast-gaps: Write the full CardAst gap report to a file (default var/cardast-gaps.md)
# The one report meant to be READ rather than watched: it lists every card behind every
# category, so it is written to a file rather than printed. `var/` is gitignored, so the
# file is a working artefact, never committed.
GAPS_FILE ?= var/cardast-gaps.md
ast-gaps: ## Write the full CardAst gap report to GAPS_FILE (default var/cardast-gaps.md)
	@docker compose exec php php bin/console app:riftbound:cards:report-gaps --limit=1000 --output=$(GAPS_FILE)

php-sh:
	docker compose exec php bash

db-test:
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose exec -e APP_ENV=test php php bin/console hautelook:fixtures:load --no-interaction

test:
	docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit

