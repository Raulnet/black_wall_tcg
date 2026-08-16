.DEFAULT_GOAL := help

.PHONY: help start stop db db-reset db-diff db-update docker-logs game-create card-thumbnails rules-import rules-import-all decks-import test db-test vendor-install load-fixtures ast-report ast-gaps ast-generate deck-remeasure deck-baseline deck-position kpi-coverage effects-coverage keywords-discover js js-install js-check js-test js-e2e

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
	$(MAKE) card-thumbnails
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

## card-thumbnails: Generate the catalogue-sized WebP of every mirrored Riftbound card image
# Requires `game-create` first: it is what puts the source PNGs on disk. Idempotent and
# cheap to re-run (existing files are skipped) — a full backfill is ~24 s for 1181 cards.
# The deck builder catalogue depends on it: sixty printed-size PNGs would be 28 MB a page,
# the same page in thumbnails is under 1 MB. A missing thumbnail is not fatal, the
# catalogue just falls back to the full image.
card-thumbnails: ## Generate the Riftbound card thumbnails used by the deck builder catalogue
	docker compose exec php php bin/console riftbound:cards:thumbnails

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

## deck-remeasure: Re-measure the deck-analysis values published in the documentation
# Needs the corpus in the database (`make db`) and the CardAst artifacts on disk
# (`make ast-generate`): it reads today's corpus, not the last stored analysis. `--fail-on-drift`
# is what makes it a guard rather than a report — see document/deck-analyse/verification.md.
deck-remeasure: ## Re-measure the deck-analysis values published in the documentation
	docker compose exec php php bin/console riftbound:deck-analyse:remeasure --fail-on-drift $(ARGS)

## keywords-discover: Every bracketed term of the corpus, and the ones no dictionary knows
# La garde d'entrée du vocabulaire : une extension apporte des mots-clés, et rien ne les
# annonçait — `Empower` et `Empowered` sont arrivés avec Vendetta et ont été ajoutés à la main.
# Sans --write la commande ne fait que rapporter. Avec, elle AJOUTE les inconnus en
# `defined: false` / `category: UNRESOLVED` et ne réécrit jamais une entrée existante.
keywords-discover: ## Report the corpus' bracketed terms (ARGS=--write to append the unknown ones)
	docker compose exec php php bin/console riftbound:keywords:discover $(ARGS)

## kpi-coverage: Which closed-vocabulary mechanics no KPI payload ever mentions
# The seam between the CardAst and the KPI, which had no guard: an artifact can represent a
# mechanic perfectly and no KPI ever read it. `Empower` spent an edition there. Reads the
# THREE mechanic vocabularies (Keyword, Effect, Event = 114 entries) — reading only the first
# was this guard's own bug, and it reported a quarter of the truth as the whole of it.
# Setting a mechanic aside is allowed; setting it aside in silence is not — every family
# reported here must have a line in document/deck-analyse/limits.md#mecaniques-ecartees.
kpi-coverage: ## List the mechanics of the 3 closed vocabularies the KPI never surface
	docker compose exec php php bin/console riftbound:kpi:coverage $(ARGS)

## effects-coverage: Which corpus cards the game engine can actually PLAY, and why not the rest
# The runtime counterpart of `ast-gaps`: those three reports watch what the grammar loses going
# INTO the artifacts, this one watches what the engine loses coming OUT. An artifact can be
# perfect and the engine still know nothing to do with it. Every card is compiled by the same
# service `RiftboundPlayableCards` asks before offering a card, so a card counted playable here
# is a card the engine will play. Refusals are grouped by reason and the number must go DOWN —
# never delete a reason to make the report green. ARGS=--refusal=targeting_effect lists one group.
effects-coverage: ## Measure which cards the engine can play, with every refusal named and counted
	docker compose exec php php bin/console riftbound:effects:coverage $(ARGS)

## deck-baseline: Regenerate the corpus baseline — the distribution of every KPI field
# Writes the tracked file `resources/deck-baseline/$(GAME).json`. Review its diff: a
# distribution that moved without a deck being added means a KPI answer moved.
# See src/Plugin/Riftbound/document/deck-analyse/corpus-baseline.md.
deck-baseline: ## Regenerate the corpus baseline of a game (GAME=riftbound)
	docker compose exec php php bin/console app:deck:baseline --game=$(GAME) $(ARGS)

## deck-position: Situate one deck in the corpus, field by field
# DECK is an id or an exact deck name. A rank, never a grade.
deck-position: ## Situate a deck against the corpus baseline (DECK="Zed Champion Deck")
	docker compose exec php php bin/console app:deck:position --deck="$(DECK)" $(ARGS)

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

## db-test: Rebuild the separate test database used by the functional tests
# Doctrine dérive `black_wall_tcg_test` du suffixe `_test` de l'environnement de test : les
# tests fonctionnels ne touchent donc jamais aux données de développement. Elle n'existe pas
# sur un clone frais — c'est cette cible qui la crée.
#
# Les quatre étapes, dans cet ordre et chacune pour une raison :
#
#   drop     — reconstruction complète plutôt qu'incrémentale : une base de test qui garde
#              les lignes des exécutions précédentes finit par faire passer un test grâce à
#              une donnée que personne n'a écrite exprès ;
#   migrate  — le schéma vient des migrations, jamais d'un `schema:update`, sinon la base de
#              test cesse d'éprouver ce que la production exécutera ;
#   fixtures — les comptes locaux (`fixtures/user.yaml`), dont les tests de mutation ont
#              besoin puisqu'écrire un deck demande un propriétaire ;
#   game     — le corpus de cartes. Sans lui les tests qui le lisent se mettent en `skipped`,
#              et une exécution verte ne prouve alors plus rien de ce qu'ils gardent.
#
# Environ deux secondes : les images sont déjà sur disque, `game:create` n'écrit que des
# lignes. Les listes de decks ne sont **pas** importées — les tests créent les leurs, et un
# jeu de données que personne ne lit est un jeu de données que personne ne maintient.
db-test: ## Rebuild the test database (schema + fixtures + cards + rules)
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec -e APP_ENV=test php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose exec -e APP_ENV=test php php bin/console hautelook:fixtures:load --no-interaction
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):game:create
# Le règlement du jeu de travail, et lui seul — les deux autres jeux n'ont pas de code écrit
# contre eux, et leurs 3 654 règles n'ajouteraient que du temps de reconstruction. Il est ici
# parce qu'un écran affiche désormais ce compteur : sans règlement en base, la garde
# correspondante se saute au lieu de garder.
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):rules:import

## test: Run the PHPUnit suite
# `APP_ENV=test` est passé explicitement et ce n'est pas redondant : le conteneur php
# exporte `APP_ENV=dev`, qui l'emporte sur le `force="true"` de `phpunit.dist.xml`. Sans
# lui, les tests fonctionnels meurent sur « framework.test is not set to true », une erreur
# qui ne nomme rien de tout cela. Les tests unitaires, eux, s'en moquent — d'où le fait que
# personne ne l'a vu avant le premier `WebTestCase`.
test: ## Run the PHPUnit suite
	docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit $(ARGS)


## stan: PHPStan static analysis
# Les deux outils tournent DANS le conteneur, comme `make test`, et pour la même raison :
# le PHP de l'hôte n'a pas les extensions du projet. La limite mémoire est explicite —
# l'analyse du corpus de parseurs dépasse le défaut du conteneur.
stan: ## Run PHPStan (ARGS=--level=9 to try a stricter level)
	docker compose exec -T php php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress $(ARGS)

stan-baseline: ## Regenerate the PHPStan baseline (the tracked file whose growth is the signal)
	docker compose exec -T php php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress --generate-baseline

## cs: PHP-CS-Fixer
# PHP_CS_FIXER_IGNORE_ENV parce que le conteneur peut avancer sur une version de PHP que
# l'outil ne déclare pas encore supporter ; le jeu de règles retenu est purement mécanique
# (espaces, imports), donc rien n'y dépend de la version du langage.
cs: ## Fix code style in place
	docker compose exec -T -e PHP_CS_FIXER_IGNORE_ENV=1 php php vendor/bin/php-cs-fixer fix $(ARGS)

cs-check: ## Report style violations without touching anything
	docker compose exec -T -e PHP_CS_FIXER_IGNORE_ENV=1 php php vendor/bin/php-cs-fixer fix --dry-run --diff $(ARGS)


# ---- Le JavaScript ---------------------------------------------------------------------------
#
# Trois étages, trois cibles, et AUCUNE dans `make test` — c'est un critère de la task-17 : la
# suite PHP ne doit pas ralentir, et un e2e a besoin du stack démarré, ce qu'un test unitaire n'a
# jamais à exiger. `make js` enchaîne les deux étages gratuits pour qui veut une seule commande.
#
# Le conteneur `node` est sous `profiles: [test]`, donc `docker compose run` est le SEUL chemin :
# `make start` ne le démarre pas et il n'a rien à servir. Il ne compile rien et n'installe rien
# dont `public/` dépende — `.agent/frontend.md` reste entier, ces paquets sont de l'outillage de
# test au même titre que PHPUnit.
#
# `HOST_UID`/`HOST_GID` sont passés à chaque appel et pas seulement à l'installation : Playwright
# écrit `test-results/` et `playwright-report/` DANS l'arbre monté, et le conteneur tourne root par
# défaut — ces dossiers arriveraient root:root chez l'hôte. Le `pwuser` de l'image est en 1001 et ne
# collerait pas non plus, d'où l'uid réel de celui qui tape la commande.
JS_UID := $(shell id -u)
JS_GID := $(shell id -g)
JS_RUN := HOST_UID=$(JS_UID) HOST_GID=$(JS_GID) docker compose run --rm node

## js-install: Install the JS test tooling (Playwright) inside the node container
# `npm ci` et non `npm install` : le lock est suivi dans git, donc l'installation est reproductible
# et un paquet ne change pas de version parce qu'on a relancé la commande.
#
# Le `chown` d'abord, et il est idempotent : le volume nommé naît root:root (Docker ne peut pas
# hériter d'un propriétaire d'un chemin qui n'existe pas dans l'image), donc l'utilisateur de
# l'hôte ne pourrait rien y écrire au premier passage. Une ligne payée une fois, relancée pour rien
# ensuite — plutôt qu'un message d'erreur que personne ne saurait relier au volume.
js-install: ## Install the JS test tooling (Playwright) in the node container
	docker compose run --rm --user root node chown $(JS_UID):$(JS_GID) /app/tests/js/node_modules
	$(JS_RUN) npm ci

## js-check: `node --check` on every file of public/js/ — syntax only, no dependency
# L'étage gratuit : il ne charge rien, n'exécute rien, et attrape la seule faute qui rendrait un
# module MUET dans le navigateur — une erreur de syntaxe, qui ne se voit qu'à la console. Récursif
# (`deckbuilder/` compris) et par `-print0`, parce qu'un chemin de ce dépôt peut contenir n'importe
# quoi et qu'un `for` sur une sortie non délimitée finirait par couper au mauvais endroit.
#
# **`--input-type=module` par l'ENTRÉE STANDARD, et ce n'est pas un détail de style** : mesuré le
# 2026-08-16, `node --check fichier.js` rend **0 sur un module ES cassé**. La détection de syntaxe
# de Node essaie CommonJS, échoue, en déduit « c'est sans doute un module » et rend la main sans
# revérifier. Tous les fichiers d'ici en sont (`<script type="module">`), donc la forme évidente de
# cette cible aurait été verte sur n'importe quoi — un garde qui ne garde rien, ce qui est pire que
# pas de garde. Le nom du fichier est réimprimé parce que l'entrée standard fait dire `[stdin]` à
# l'erreur, et une erreur de syntaxe sans son fichier ne sert à rien.
#
# Ce qu'il NE prouve PAS : rien d'autre. Un module syntaxiquement valide peut appeler une fonction
# qui n'existe pas, lire un champ que le serveur ne sert plus, ou poser une marque sur le mauvais
# nœud — c'est le travail des deux cibles suivantes.
js-check: ## Syntax-check every JS file served from public/js/
	@$(JS_RUN) sh -c 'find /app/public/js -name "*.js" -print0 \
		| xargs -0 -I@ sh -c "node --input-type=module --check < @ || { echo \"  ^ dans @\"; exit 1; }"' \
		&& echo "public/js : syntaxe OK"

## js-test: Unit tests of the PURE logic, with the native node:test runner
# Les modules de `public/js/` sont importés TELS QUELS depuis `tests/js/unit/` — aucun bundler,
# aucune transpilation, aucune copie. C'est ce qui garantit qu'on éprouve le fichier servi et pas
# une version compilée qui pourrait en différer.
#
# Ce qu'il NE touche PAS : le DOM. Il n'y a pas de jsdom ici et il ne doit pas y en avoir — un
# module dont la logique n'est pas séparable de son rendu se garde par l'e2e, qui a un vrai
# navigateur. Ce qui reste hors de portée est nommé dans `docs/tasks/task-17-…`, jamais oublié.
js-test: ## Run the node:test unit suite over the pure logic of public/js/
	$(JS_RUN) node --test "unit/**/*.test.js"

## js-e2e: Playwright, against the running dev server
# **Il demande le stack démarré** (`make start`) et une base de dev complète — ses comptes
# (`fixtures/user.yaml`), son corpus et ses listes de decks. Il joue des parties RÉELLES : chacune
# est créée par `POST /api/sessions`, étiquetée `e2e:` dans son `matchId` et dans le nom de ses
# sièges, et **elle reste en base** (⚖️ de la task-17 — supprimer des snapshots serait la première
# entorse à « ne rien élaguer »).
#
# `ARGS=` est un passe-plat comme sur `make test` : `make js-e2e ARGS=e2e/session-drag.spec.js`,
# ou `ARGS=--headed` si un navigateur est atteignable.
js-e2e: ## Run the Playwright suite against http://php:8000 (needs `make start`)
	$(JS_RUN) npx playwright test $(ARGS)

## js: The two cheap JS stages — syntax then unit tests
js: js-check js-test ## Syntax-check and unit-test the JS, without a browser
