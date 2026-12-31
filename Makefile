.DEFAULT_GOAL := help

.PHONY: help start stop db db-reset db-diff db-update docker-logs docker-clean log-clean game-create card-thumbnails onepiece-game-create onepiece-cards-import onepiece-decks-import cyberpunk-game-create cyberpunk-decks-import cyberpunk-decks-fetch cyberpunk-game-init cyberpunk-game-measure cyberpunk-game-measure-check cyberpunk-rust-build native-config cyberpunk-rust-test cyberpunk-rust-lint cyberpunk-rust-profile cyberpunk-budget-play cyberpunk-budget-replay cyberpunk-budget-tables engine-bench engine-restart cyberpunk-campaign-launch cyberpunk-campaign-list cyberpunk-campaign-start cyberpunk-campaign-game cyberpunk-combos-index cyberpunk-study-play cyberpunk-study-replay cyberpunk-study-tables cyberpunk-values-study-play cyberpunk-values-study-replay cyberpunk-values-study-tables cyberpunk-search-study-play cyberpunk-search-study-replay cyberpunk-search-study-tables cyberpunk-playbook-series cyberpunk-playbook-derive cyberpunk-playbook-derive-check cyberpunk-playbook-show cyberpunk-playbook-hand cyberpunk-playbook-mulligan cyberpunk-playbook-tables cyberpunk-playbook-tables-check cyberpunk-cards-fetch cyberpunk-cards-import cyberpunk-ast-census cyberpunk-keywords-discover cyberpunk-ast-generate cyberpunk-ast-report cyberpunk-ast-coverage cyberpunk-ast-coverage-check cyberpunk-values-cards cyberpunk-values-cards-check cyberpunk-engine-coverage cyberpunk-engine-coverage-check rules-import rules-import-all rules-index rules-check docs-check tasks-index tasks-check checklist context-size context-check check-anchors rules-diff rules-impact rules-convert moteur-index moteur-check decks-import test test-memory test-suites-check db-test db-e2e e2e-stage vendor-install load-fixtures ast-report ast-gaps ast-generate deck-remeasure deck-index deck-index-check deck-analyse deck-baseline deck-position kpi-coverage scenario-agreement effects-coverage mechanics-backlog game-measure game-simulate ai-optimize keywords-discover onepiece-keywords-discover onepiece-keywords-long-forms onepiece-ast-census onepiece-ast-generate onepiece-ast-report onepiece-ast-coverage onepiece-ast-coverage-check onepiece-ast-ledger onepiece-ast-verify onepiece-index-build onepiece-interactions-report onepiece-faq-fetch onepiece-faq onepiece-game-draft onepiece-game-skipped onepiece-draft-measure onepiece-engine-coverage onepiece-step-closure keywords-long-forms js js-install js-check js-test js-e2e js-e2e-full js-e2e-onepiece js-e2e-cyberpunk cyberpunk-board-delay e2e-server e2e-server-stop e2e-campaign-worker e2e-campaign-worker-stop onepiece-human-closure cyberpunk-state-export cyberpunk-rust-state-check cyberpunk-cards-native cyberpunk-cards-native-check cyberpunk-rust-fact-check cyberpunk-rust-offer-check cyberpunk-rust-pay-check cyberpunk-rust-scenarios cyberpunk-rust-scenarios-check cyberpunk-rust-invariant-check cyberpunk-rust-search-check cyberpunk-rust-world-check cyberpunk-rust-decision-check cyberpunk-rust-coverage cyberpunk-rust-coverage-check

GAME ?= riftbound
# Les quatre domaines de `phpunit.dist.xml`, listés ici parce que `test-suites-check` les
# parcourt : une suite ajoutée là-bas et oubliée ici ferait échouer le garde, ce qui est la
# bonne façon de s'en apercevoir.
TEST_SUITES := engine cardast deck core
# Rows listed by `make ast-report`; the aggregates above them are never truncated.
LIMIT ?= 10

## help: Display this help message listing all available targets
# Le motif accepte les CHIFFRES depuis le 2026-08-16, et c'est un correctif plutôt qu'une
# extension : `[a-zA-Z_-]+` écartait silencieusement `js-e2e`, qui existait depuis la task-17 et
# n'a jamais figuré dans une liste qui s'annonce comme celle de « tous » les targets. La cible à
# taper une fois (`db-e2e`) aurait disparu de la même façon.
help:
	@echo "Card Labs - Available make targets:"
	@echo ""
	@awk 'BEGIN {FS = ":.*##"; printf "Usage: make <target>\n\nTargets:\n"} /^[a-zA-Z0-9_-]+:.*?##/ { printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)
	@echo ""
	@echo "Host at: http://localhost:8000/"
	@echo ""

## start: Build and start all Docker containers in detached mode
start: native-config ## Build and start all Docker containers in detached mode
	docker compose up -d --build
	@echo "The project should be run at: http://localhost:8000/"
	@echo ""

## stop: Stop and remove all Docker containers
stop: ## Stop and remove all Docker containers
	docker compose down

## db: Drop, recreate the database, run all Doctrine migrations and load fixtures
# One Piece : les artefacts CardAst et l'index des effets se régénèrent avant son analyse, sans base ni réseau
# (one-piece E3/2.8, ADR 0323) ; sans eux, les quatre KPI qui lisent l'effet compilé sont « non mesurés ».
#
# Le service `worker` s'arrête d'abord : il tient une connexion à cette base, que Postgres refuse alors de supprimer (cyberpunk
# E14/4.2). Il repart dès que les migrations ont recréé ses tables. `db-test` et `db-e2e` ont leur base, qu'il ne lit pas.
db: ## Drop, recreate the database, run all Doctrine migrations and load fixtures
	docker compose stop worker
	docker compose exec php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose up -d --no-deps --no-recreate worker
	$(MAKE) load-fixtures
	$(MAKE) game-create GAME=$(GAME)
	$(MAKE) card-thumbnails
	$(MAKE) rules-import GAME=$(GAME)
	$(MAKE) onepiece-game-create
	$(MAKE) onepiece-decks-import
	$(MAKE) onepiece-ast-generate
	$(MAKE) onepiece-index-build
	$(MAKE) deck-analyse GAME=one_piece
	$(MAKE) rules-import GAME=onepiece
	$(MAKE) cyberpunk-game-create
	$(MAKE) cyberpunk-decks-import
	$(MAKE) cyberpunk-ast-generate
	$(MAKE) deck-analyse GAME=cyberpunk_tcg
	$(MAKE) rules-import GAME=cyberpunk
	$(MAKE) rules-import-all
	$(MAKE) decks-import GAME=$(GAME)
	$(MAKE) deck-analyse GAME=$(GAME)
	$(MAKE) ai-profiles-import GAME=$(GAME)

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

## docker-clean: Remove stopped containers and dangling images (orphans)
# Ne touche ni aux conteneurs en cours, ni aux volumes : les données des bases
# de vieux projets sont préservées. Les conteneurs arrêtés ne consomment plus de
# RAM, mais ils occupent du disque ; les images dangling s'accumulent à chaque build.
docker-clean: ## Remove stopped containers and dangling images (orphans)
	docker container prune -f
	docker image prune -f

## log-clean: Truncate project log files (var/log/*.log)
# Le handler dev est en rotating_file (max_files: 5) depuis la config Monolog,
# mais un log peut grossir entre deux rotations ou dans un worktree : cette cible
# les vide sans les supprimer.
log-clean: ## Truncate project log files (var/log/*.log)
	@find var/log -name '*.log' -type f -exec truncate -s 0 {} \; -print 2>/dev/null
	@echo "Logs truncated."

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

## onepiece-game-create: Create (or find) the One Piece Card Game and import its card corpus
# Wired into `db`, before `rules-import GAME=onepiece`, which then finds the row: both name it
# from `OnePieceGame`. A target of its own and not `game-create GAME=onepiece`: `db` keeps
# `GAME ?= riftbound` for every other target. It downloads the images missing on disk, under a
# progress bar, because a browser cannot show the official site's images on another page
# (ADR 0190, ADR 0881): the first `make db` downloads the corpus into the gitignored
# `public/images/game/one_piece/cards/` (≈ 39 min), every later one finds them on disk.
# ARGS="--refresh" overwrites them, ARGS="--no-images" sends no request (what `db-e2e` runs).
onepiece-game-create: ## Create the One Piece game, import its cards and missing images (ARGS="--refresh --no-images --dry-run")
	docker compose exec php php bin/console onepiece:game:create $(ARGS)

## onepiece-cards-import: Import the One Piece Card Game corpus and mirror its card images (ARGS="--set=OP-16 …")
# A target of its own and not a `cards-import GAME=…`: no target of that name resolves by GAME
# today (Riftbound's cards enter through `game-create`). NOT wired into `db`, which runs
# `onepiece-game-create`: both mirror the missing images the same way (ADR 0881), this one adds
# `--set`, `--card` and `--delay`. The `game` row must exist — `onepiece-game-create` creates it.
# One request per missing image, in series, one second apart, under a progress bar: the whole
# corpus is a long run, `ARGS="--limit-images=200"` advances by pieces.
onepiece-cards-import: ## Import the One Piece cards, texts, characteristics and images (ARGS="--set=OP-16 --refresh --no-images")
	docker compose exec php php bin/console onepiece:cards:import $(ARGS)

## onepiece-decks-import: Import the One Piece deck lists of Resources/Decks as imported decks (ARGS="--dry-run --file=…")
# Wired into `db` right after `onepiece-game-create`: a deck line resolves into a card row, so the
# corpus must be there. A target of its own and not `decks-import GAME=onepiece`: `db` runs that one
# with `GAME ?= riftbound`. Idempotent; a refused list is reported, the others are imported, and the
# exit code is non-zero. `db-test` and `db-e2e` do not import them.
onepiece-decks-import: ## Import the One Piece deck lists as imported decks (ARGS="--dry-run --file=…")
	docker compose exec php php bin/console onepiece:decks:import $(ARGS)

## cyberpunk-game-create: Create (or find) Cyberpunk TCG and import its tracked corpus (cyberpunk E1/1.1)
# Wired into `db`, and into `db-test` and `db-e2e` with `--no-images` (no request). The images the gitignored
# `public/images/game/cyberpunk_tcg/cards/` does not hold are asked from the source under a progress bar, and nothing
# is asked when none is missing; ARGS="--refresh" redoes the harvest and overwrites them (ADR 0881).
cyberpunk-game-create: ## Create the Cyberpunk TCG game, import its cards and missing images (ARGS="--refresh --no-images --dry-run")
	docker compose exec php php bin/console cyberpunk:game:create $(ARGS)

## cyberpunk-decks-import: Import the Cyberpunk deck lists of Resources/Decks with their checklist (cyberpunk E4/4.1)
# Wired into `db`, `db-test` and `db-e2e` right after `cyberpunk-game-create`: a line resolves into a card row, so the
# corpus must be there; no request. Idempotent; a refused list is reported, the others are imported, and the exit code
# is non-zero. Each deck's checklist (format `standard`) is printed line by line, an illegal deck being imported as is.
cyberpunk-decks-import: ## Import the Cyberpunk deck lists as imported decks, with their checklist (ARGS="--dry-run --file=…")
	docker compose exec php php bin/console cyberpunk:decks:import $(ARGS)

## cyberpunk-decks-fetch: The community decks of the source → one list each under Resources/Decks/community/
# Cache first (gitignored `var/cyberpunk/community-decks-cache/`), one request at a time, a pause between two. It imports
# nothing in base and `make db` never reads that folder: `make cyberpunk-decks-import ARGS=--community` does.
cyberpunk-decks-fetch: ## The Cyberpunk community decks as lists (ARGS="--limit=24 --sort=recent --refresh --deck=UUID --from=DIR --dry-run")
	docker compose exec php php bin/console cyberpunk:decks:fetch $(ARGS)

## cyberpunk-game-init: Start a Cyberpunk TCG game on two imported decks by the service of POST /api/sessions (E8/4.4)
cyberpunk-game-init: ## Start a Cyberpunk game, snapshot 0 stored (ARGS="--deck1=… --deck2=… --seed=7 --dry-run")
	docker compose exec php php bin/console cyberpunk:game:init $(ARGS)

## cyberpunk-game-measure: La mise en place Cyberpunk mesurée CPU contre CPU sur toutes les paires de listes (E8/5.1)
# Le service `engine` joue, ni base ni Internet ; sort non nul si une mise en place ou une partie ne se rejoue pas à l'octet.
# `ARGS=--write` réécrit le rapport suivi `src/Plugin/CyberpunkTCG/document/engine/measure.md`, la référence du moteur.
cyberpunk-game-measure: ## Measure the Cyberpunk setup on every ordered pair of lists (ARGS="--format=markdown --write")
	docker compose exec php php bin/console cyberpunk:game:measure $(ARGS)

## cyberpunk-game-measure-check: le garde — échoue quand le moteur ne donne plus le rapport suivi (E8/5.1)
# Les mises en place et les parties entières jouées par le service `engine`, `measure.md` comparé en entier, à l'octet. Un
# service démarré est d'abord reconstruit sur `native/` tel qu'il est, pour ne jamais juger une vieille image ; un service
# arrêté n'est PAS démarré : la commande échoue en le disant.
cyberpunk-game-measure-check: ## Fail when the tracked Cyberpunk measure no longer matches the engine
	test -z "$$(docker compose ps --status running -q engine)" || docker compose up -d --build engine
	docker compose exec php php bin/console cyberpunk:game:measure --check

## cyberpunk-rust-build: L'image du moteur Rust (`native/`, cyberpunk E11/1.1) : compile l'exécutable `engine`
# Le service `engine` de compose.yaml, construit par `native/Dockerfile` (compilation puis l'exécutable seul) ; la
# première fois télécharge l'image de Rust et les paquets de crates.io (ADR 0872), ensuite rien. `make start` le
# construit aussi ; `docker compose up -d engine` le (re)démarre.
cyberpunk-rust-build: ## Build the Rust engine image (native/), the `engine` service
	docker compose build engine
	@$(MAKE) --no-print-directory native-config

## native-config: Écrit les réglages du service pour cette machine, s'ils n'existent pas (cyberpunk E14/1.3, ADR 0900)
# Les défauts viennent de l'exécutable lui-même (`engine --default-config`). Un fichier présent n'est ni lu ni touché ; un
# échec n'en laisse aucun. Appelé par `make start` et `make cyberpunk-rust-build`. Le revenir aux défauts : le supprimer.
NATIVE_CONFIG := native/config/native_config.json
native-config: ## Write the engine settings of this machine with their defaults, only when the file is missing
	@test -e $(NATIVE_CONFIG) || { \
		docker compose build engine \
		&& docker compose run --rm -T --no-deps engine engine --default-config > $(NATIVE_CONFIG).tmp \
		&& mv $(NATIVE_CONFIG).tmp $(NATIVE_CONFIG) \
		&& echo "$(NATIVE_CONFIG) écrit avec ses valeurs par défaut"; \
	} || { rm -f $(NATIVE_CONFIG).tmp; exit 1; }

# Cargo ne tourne que dans le conteneur `cargo` (profil `rust`, jamais démarré par `make start`), à l'uid de l'hôte.
# `--locked` : `Cargo.lock` est suivi, et une compilation qui voudrait le réécrire échoue au lieu de le changer.
RUST_RUN := HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T cargo

## cyberpunk-cards-native: Réécrit les cartes SUIVIES que lit le moteur Rust (cyberpunk E11/1.4)
# `native/cyberpunk/data/cards.json` : les champs imprimés et le CardAst de chaque carte, compilé en mémoire depuis le
# corpus suivi ; ni base, ni réseau. Ensuite : cyberpunk-rust-coverage et cyberpunk-engine-coverage.
cyberpunk-cards-native: ## Write the tracked cards the Rust engine reads (CardAst and printed fields)
	docker compose exec php php bin/console cyberpunk:cards:native

## cyberpunk-cards-native-check: le garde des deux côtés — l'export est la compilation d'aujourd'hui, puis le Rust le
# lit en entier (`cargo run --example cards_census`) et imprime ses comptes (E11/1.4)
cyberpunk-cards-native-check: ## Fail when the tracked cards are stale, or when the Rust engine cannot read them
	docker compose exec php php bin/console cyberpunk:cards:native --check
	$(RUST_RUN) cargo run --quiet --locked -p engine-cyberpunk --example cards_census

## cyberpunk-rust-coverage: Le verdict de chaque ligne imprimée, calculé et réécrit par le Rust (cyberpunk E12/3.6)
# `native/cyberpunk/data/coverage.json` (SUIVI, lu par le moteur) : le CardAst de `data/cards.json` contre ce que les
# gestionnaires Rust déclarent exécuter. À relancer quand un gestionnaire ou l'export des cartes change ; ni PHP, ni base.
cyberpunk-rust-coverage: ## Compute and rewrite the verdict of every printed Cyberpunk line, from what the Rust handlers declare
	$(RUST_RUN) cargo run --quiet --locked -p engine-cyberpunk --bin coverage

## cyberpunk-rust-coverage-check: le garde — nomme chaque carte dont le verdict suivi n'est plus celui que le Rust calcule
cyberpunk-rust-coverage-check: ## Fail when the tracked verdicts are no longer what the Rust handlers declare
	$(RUST_RUN) cargo run --quiet --locked -p engine-cyberpunk --bin coverage -- --check

## cyberpunk-rust-test: Les tests du workspace Rust (core et moteurs), `cargo test` dans le conteneur
cyberpunk-rust-test: ## Run the Rust workspace tests (core and engines) in the cargo container
	$(RUST_RUN) cargo test --workspace --locked

## cyberpunk-rust-lint: Le formatage (`cargo fmt --check`) et l'analyse statique (`cargo clippy -D warnings`)
cyberpunk-rust-lint: ## Fail on unformatted Rust code or any clippy warning, in the cargo container
	$(RUST_RUN) cargo fmt --all --check
	$(RUST_RUN) cargo clippy --workspace --all-targets --locked -- -D warnings

## cyberpunk-rust-profile: Où va le temps du moteur Rust seul sur les parties de référence (cyberpunk E13/0.1)
# L'exemple `profile_games` du crate `service`, compilé en release avec ses symboles, les plugins montés en lecture ; il
# n'écrit rien. Sa première ligne dit l'allocateur mesuré : celui du service, sauf MODE=alloc, qui pose le sien pour
# compter (sa feature, d'où une compilation à lui ; ADR 0893).
# MODE=sample (la part de chaque famille), time (chaque appel de l'arbitre) ou alloc (allocations, copies de l'état).
# Il dit OÙ va le temps ; combien prend une partie est ce que rend `engine-bench`.
cyberpunk-rust-profile: ## Profile the Rust engine on the reference games (MODE=sample|time|alloc, PASSES=20)
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T -e CARGO_PROFILE_RELEASE_DEBUG=1 \
		-v $(CURDIR)/src/Plugin:/plugins:ro cargo \
		cargo run --release --quiet --locked -p engine-service \
		--features $(if $(filter alloc,$(MODE)),profile-alloc,profile) --example profile_games -- \
		/plugins $(or $(MODE),sample) $(or $(PASSES),20)

## cyberpunk-campaign-launch: Joue une campagne de simulations décrite en JSON, et la stocke avec sa synthèse (cyberpunk E14/3.3)
# ARGS= porte le chemin du fichier, vu du dépôt, et les options ; `--replay=ID` rejoue une campagne stockée et la compare à
# l'octet (`src/Plugin/CyberpunkTCG/document/engine/campaign.md#lancer`). Le service `engine` joue, sur les fils que la
# configuration demande : à un fil de service, aucun plateau ne répond avant la fin. `-v` montre sa progression.
cyberpunk-campaign-launch: ## Play a simulation campaign and store its synthesis (ARGS="campagne.json --seed=11 --dry-run -v", ARGS=--replay=3)
	docker compose exec php php bin/console cyberpunk:campaign:launch $(ARGS)

## cyberpunk-campaign-list: Les campagnes stockées, dans l'ordre de leurs id, celui que prend cyberpunk-campaign-start
# Lecture seule, sans interroger le moteur. ARGS=-v nomme tous les adversaires, ARGS="--format=json" rend tout.
cyberpunk-campaign-list: ## List the stored Cyberpunk simulation campaigns by id (ARGS=-v, ARGS="--format=json")
	@docker compose exec -T php php bin/console cyberpunk:campaign:list $(ARGS)

## cyberpunk-campaign-start: Lance une campagne stockée par son id, sans rien retaper
# Jamais lancée (`created`), elle se joue sur sa ligne ; sinon une NOUVELLE campagne prend sa configuration, sa graine et son
# scénario, et l'ancienne ne change pas. Sans PARAMS : `-v` et un jour d'attente, qui ne coûte rien, la commande rend la main
# dès que le moteur répond. Ce que PARAMS donne remplace son défaut, le reste le garde. Les guillemets sont obligatoires dès
# deux mots : sans eux, `make` prend `-t` pour son option à lui, et rien ne se lance.
cyberpunk-campaign-start: ## Launch a stored campaign by its id, or its copy if launched already (ID=3 PARAMS="-vvv -t 360", PARAMS="--seed=12")
	@test -n "$(ID)" || { echo "Usage : make cyberpunk-campaign-start ID=3 — les id : make cyberpunk-campaign-list"; exit 1; }
	docker compose exec php php bin/console cyberpunk:campaign:launch --from=$(ID) \
		$(if $(filter -v% --verbose% -q --quiet --silent,$(PARAMS)),,-v) \
		$(if $(filter -t% --timeout%,$(PARAMS)),,--timeout=86400) $(PARAMS)

## engine-restart: Redémarre le service `engine` : coupe la campagne qu'il joue et relit ses réglages
# Le seul geste qui arrête vraiment une campagne : `Ctrl-C` ne coupe que la commande, le moteur continue. La commande encore en
# attente reçoit l'erreur et marque sa campagne `failed` ; coupée avant, sa ligne reste `running`. Relit aussi
# `native/config/native_config.json`. Rien n'est gardé des parties déjà jouées.
engine-restart: ## Restart the engine service: cuts the campaign being played, rereads native_config.json
	docker compose restart engine
	docker compose exec -T php curl -s --retry 10 --retry-connrefused --retry-delay 1 http://engine:8080/health
	@echo

## cyberpunk-combos-index: L'index des combos, reconstruit depuis les synthèses stockées (cyberpunk E17/2.6)
# Une campagne le remplit en se stockant : à lancer une fois après la migration, ou quand `ARGS=--check` sort non nul. Ne joue rien,
# n'interroge pas le moteur. `make db` ne l'enchaîne pas : la base qu'il recrée n'a aucune campagne.
cyberpunk-combos-index: ## Rebuild the index of the Cyberpunk combos from the stored campaigns (ARGS="--dry-run", ARGS=--check)
	docker compose exec -T php php bin/console cyberpunk:combos:index $(ARGS)

## cyberpunk-study-play / -replay / -tables: La première étude, de neuf listes nommées par ses configurations (cyberpunk E14/5.2)
# Python de l'hôte (`tools/cyberpunk/campaign_study.py`), la pile démarrée et le jeu en base. `play` joue les 41 campagnes de
# l'étude que la base n'a pas encore, une passe d'une dizaine de secondes puis 60 s de repos (la machine chauffe) : 47 minutes, reprise où
# elle s'est arrêtée ; ARGS="--seed=11" n'en joue que neuf, une par liste, en onze minutes. `replay` en rejoue une par liste et la compare à l'octet. `tables` réécrit
# `document/study/tables.md` depuis les synthèses stockées ; ARGS=--check compare sans écrire. ARGS=-v montre laquelle se joue, et sa progression.
cyberpunk-study-play: ## Play the campaigns of the first Cyberpunk study missing from the database (ARGS="--seed=11 --pause=60 --limit=5")
	@python3 tools/cyberpunk/campaign_study.py play $(ARGS)

cyberpunk-study-replay: ## Replay one campaign of the study per list, compared to the byte (ARGS="--pause=60")
	@python3 tools/cyberpunk/campaign_study.py replay $(ARGS)

cyberpunk-study-tables: ## Rewrite document/study/tables.md from the stored campaigns (ARGS=--check)
	@python3 tools/cyberpunk/campaign_study.py tables $(ARGS)

## cyberpunk-values-study-play / -replay / -tables: L'étude des values des mêmes neuf listes (cyberpunk E16/5.2)
# Les neuf campagnes de `document/study/values/campaigns/`, graine 11, 194 400 parties : le même outil que l'étude ci-dessus, dix
# minutes dont une minute de repos entre deux passes, rangées sous le scénario `nine-lists-values` (E16/5.3). `tables` lit leurs courbes en PHP et réécrit `document/study/values/*.md` ;
# ARGS=--check compare sans écrire. `replay` les rejoue toutes sans ARGS="--limit=1".
cyberpunk-values-study-play: ## Play the nine campaigns of the Cyberpunk study of the values missing from the database (ARGS="--pause=60 --limit=5")
	@python3 tools/cyberpunk/campaign_study.py play --values $(ARGS)

cyberpunk-values-study-replay: ## Replay the campaigns of the study of the values, compared to the byte (ARGS="--limit=1")
	@python3 tools/cyberpunk/campaign_study.py replay --values $(ARGS)

cyberpunk-values-study-tables: ## Rewrite document/study/values/*.md from the stored campaigns (ARGS=--check)
	docker compose exec -T php php bin/console cyberpunk:values:study $(ARGS)

## cyberpunk-search-study-play / -replay / -tables: L'étude de la recherche, trois scénarios (cyberpunk E15/5.1, ADR 0922)
# `mcts` contre `mcts`, `baseline` contre `mcts` et `mcts` contre `baseline`, sur les dix listes : 30 campagnes au volume de
# `native_config.json` (`searchStudy.gamesPerPair`, 32 parties par paire ; `docker compose restart engine` après l'avoir changé).
# `play` joue celles que la base n'a pas, une minute de repos entre deux : HUIT À DIX HEURES en tout, reprises à la campagne
# interrompue ; ARGS=--dry-run les nomme sans rien jouer. `replay` en rejoue UNE à l'octet, aussi longue qu'à l'aller. `tables`
# réécrit `document/study/search/*.md` ; ARGS=--check compare. Une synthèse de 11 Mo en demande 313 à PHP : 1 Go ici, 512 d'ordinaire.
# ARGS=-v montre laquelle se joue, sur combien, et sa progression, donc sur le terminal : sans `-T`.
SEARCH_STUDY = docker compose exec $(if $(filter -v%,$(ARGS)),,-T) php php -d memory_limit=1G bin/console cyberpunk:search:study
cyberpunk-search-study-play: ## Play the campaigns of the Cyberpunk study of the search missing from the database, hours (ARGS="--dry-run", "--limit=3", "--deck=yyr --opponent=ola_rrg")
	$(SEARCH_STUDY) play $(ARGS)

cyberpunk-search-study-replay: ## Replay one campaign of the study of the search, compared to the byte (ARGS="--deck=yyr --limit=3")
	$(SEARCH_STUDY) replay $(or $(ARGS),--limit=1)

cyberpunk-search-study-tables: ## Rewrite document/study/search/*.md from the stored campaigns (ARGS=--check)
	$(SEARCH_STUDY) tables $(ARGS)

## cyberpunk-playbook-series: Les campagnes dont sort le playbook, dix listes contre dix, `mcts` des deux côtés (cyberpunk E17/4.3)
# Une campagne par liste, une minute de repos entre deux ; relancée, la commande joue ce que la base n'a pas encore. `--seeds=` est
# obligatoire : le volume se choisit, son coût est dans `document/study/playbook/README.md#cout` (une heure et demie environ à une
# graine par matchup). ARGS="--seeds=1 --dry-run" les nomme sans rien jouer, `--seed=32` joue une autre série, qui s'ajoute ;
# `--pass=weighing` nomme les plays du livre, une fois `make cyberpunk-playbook-derive` passé. `-v` montre la progression, donc sans `-T`.
cyberpunk-playbook-series: ## Play the campaigns the Cyberpunk playbook is made of, those missing from the database (ARGS="--seeds=1 --dry-run", "--seeds=1 --limit=2 -v")
	docker compose exec $(if $(filter -v%,$(ARGS)),,-T) php php -d memory_limit=1G bin/console cyberpunk:playbook:series $(ARGS)

## cyberpunk-playbook-derive: Le livre, bibliothèque et playbooks, dérivé des campagnes stockées (cyberpunk E17/4.1)
# Écrit `Resources/Plays/library.json`, `index.json` à côté et `Resources/Decks/{liste}.playbook.json`, suivis par git, depuis les campagnes finies du
# scénario de la série ci-dessus. Ne joue rien, n'interroge pas le moteur ; il faut l'index des combos à jour. la cible `-check` compare sans
# écrire : elle demande les campagnes en base, donc il n'est pas dans `rules-check`. `--deck=` redérive la bibliothèque aussi.
# `--index` n'écrit que l'index des plays, de la bibliothèque écrite, sans base (cyberpunk E18/2.4).
cyberpunk-playbook-derive: ## Derive the Cyberpunk library of plays and the playbooks from the stored campaigns (ARGS=--dry-run, ARGS=--index, ARGS="--deck=yyr", ARGS="--scenario=…")
	docker compose exec -T php php -d memory_limit=1G bin/console cyberpunk:playbook:derive $(ARGS)

cyberpunk-playbook-derive-check: ## Fail when the tracked library or a playbook is not what the stored campaigns give (writes nothing)
	@$(MAKE) --no-print-directory cyberpunk-playbook-derive ARGS="--check $(ARGS)"

## cyberpunk-playbook-show: Le playbook d'une liste en tables, lu des fichiers écrits ci-dessus, sans base (cyberpunk E17/4.1)
cyberpunk-playbook-show: ## Show the playbook of a Cyberpunk list by matchup (DECK=yyr_river ARGS="--opponent=bbg --position=first")
	@docker compose exec -T php php bin/console cyberpunk:playbook:show $(DECK) $(ARGS)

## cyberpunk-playbook-hand: Garder ou changer une main de départ, ce qu'elle ouvre et ce qu'elle approche, lu des fichiers du livre, sans base (cyberpunk E18/4.1)
cyberpunk-playbook-hand: ## Keep or change an opening hand (DECK=yyr_river ARGS="--position=first --opponent=bbg CARD CARD CARD CARD CARD CARD")
	@docker compose exec -T php php -d memory_limit=1G bin/console cyberpunk:playbook:hand $(DECK) $(ARGS)

## cyberpunk-playbook-mulligan: La réponse au mulligan des playbooks, confrontée aux campagnes en base ; n'écrit rien (cyberpunk E18/3.3)
# Sans DECK, les comptes de chaque liste qui a ses mains ; avec, ses mains aussi, une par une.
cyberpunk-playbook-mulligan: ## Confront the mulligan answers of the Cyberpunk playbooks with the stored campaigns (DECK=yyr_river ARGS="--opponent=bbg")
	@docker compose exec -T php php -d memory_limit=1G bin/console cyberpunk:playbook:mulligan $(DECK) $(ARGS)

## cyberpunk-playbook-tables: La page des tables du livre publié, écrite de ses seuls fichiers, sans base ni moteur (cyberpunk E17/5.1)
# Réécrit `document/playbook/book.md` : à lancer après chaque `cyberpunk-playbook-derive`. Sa garde est aussi un test PHPUnit
# (`CyberpunkPlaybookTablesCommandTest`), rouge tant qu'un livre redérivé n'a pas sa page.
cyberpunk-playbook-tables: ## Rewrite document/playbook/book.md from the tracked files of the Cyberpunk book (ARGS=--check)
	docker compose exec -T php php bin/console cyberpunk:playbook:tables $(ARGS)

cyberpunk-playbook-tables-check: ## Fail when document/playbook/book.md is not what the tracked book gives (no database)
	@$(MAKE) --no-print-directory cyberpunk-playbook-tables ARGS=--check

## cyberpunk-campaign-game: Rejoue SEULE une partie d'une campagne, depuis la graine de la campagne et son rang (cyberpunk E14/3.1)
# REQUEST= est un fichier JSON, le corps de `POST /cyberpunk_tcg/campaign` ; RANK= le rang de la partie, compté de 0
# (`document/engine/campaign.md#le-rang`). TRACE=1 : sa trace entière. Écrit la partie en JSON ; ni service, ni base.
cyberpunk-campaign-game: ## Replay one game of a campaign alone (REQUEST=file.json RANK=12, TRACE=1)
	@$(RUST_RUN) cargo run --release --quiet --locked -p engine-cyberpunk --bin campaign-game -- \
		$(RANK) $(if $(TRACE),--trace) < $(REQUEST)

## engine-bench: Le banc de vitesse du core : les parties de référence d'un moteur Rust, sans HTTP (cyberpunk E13/1.1)
# GAME= est le slug d'un moteur enregistré (`native/service/src/lib.rs`) : la cible n'est celle d'aucun jeu, un second
# moteur la reçoit sans la changer. PASSES passages, le temps par partie et le débit de chacun ; sort non nul, sans un
# temps, si une partie ne finit pas comme attendu. THREADS=N : sur N fils à la fois, chaque passage jouant les parties N
# fois (cyberpunk E13/3.1) ; un seul par défaut. COUNT=1 : les comptes d'une simulation tenus pendant chaque partie (cyberpunk
# E14/2.2). `src/Plugin` est monté en lecture : chaque moteur y lit ses parties.
engine-bench: ## Time a Rust engine alone on its reference games (GAME=cyberpunk_tcg, PASSES=10, THREADS=1, COUNT=1)
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/src/Plugin:/plugins:ro cargo \
		cargo run --release --quiet --locked -p engine-service --bin bench -- $(GAME) /plugins $(or $(PASSES),10) $(or $(THREADS),1) \
		$(if $(COUNT),count)

## cyberpunk-budget-play / -replay / -tables: Ce que coûte et ce que gagne `mcts` à chaque budget (cyberpunk E15/4.1, ADR 0920)
# `search-budget` (crate `service`, en release dans le conteneur `cargo`), sans base ni service. `play` joue les sept séries aux
# volumes de `native_config.json` (`budgetMeasure`), une ligne par partie dans `var/cyberpunk/search-budget/games.jsonl` (ignoré par
# git) : par passes de 900 s et 60 s de repos, reprises où elles se sont arrêtées ; les 18 premières parties de chaque budget sur un
# fil, le reste sur huit. `replay` en rejoue et échoue si une partie change ; `tables` écrit les tables du rapport suivi,
# `document/engine/search-budget.md`, sans y toucher. ARGS= : --threads, --pass, --pause, --limit (parties par série), --budget (le plus grand).
BUDGET_RUN = mkdir -p $(CURDIR)/var/cyberpunk/search-budget && HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
	-v $(CURDIR)/src/Plugin:/plugins:ro -v $(CURDIR)/var/cyberpunk/search-budget:/measure cargo \
	cargo run --release --quiet --locked -p engine-service --bin search-budget --
BUDGET_FILES := /plugins /native/config/native_config.json /measure/games.jsonl
cyberpunk-budget-play: ## Measure what `mcts` costs and wins at each budget (ARGS="--limit=18 --budget=200 --threads=8")
	@$(BUDGET_RUN) play $(BUDGET_FILES) $(ARGS)

cyberpunk-budget-replay: ## Replay games of the budget measure, non-zero when one differs (ARGS="--limit=2 --budget=200")
	@$(BUDGET_RUN) replay $(BUDGET_FILES) $(or $(ARGS),--limit=2 --budget=200)

cyberpunk-budget-tables: ## Print the tables of the budget measure from the games played
	@$(BUDGET_RUN) tables $(BUDGET_FILES)

## cyberpunk-state-export: Chaque état des 100 parties mesurées et des parties de fixture, en JSON (E11/1.2)
# Écrit `var/cyberpunk/state-corpus/` (ignoré par git) par `state-export` (crate `engine-cyberpunk`) : un état par ligne, les
# faits, les offres, les paiements et `invariants.txt` à côté ; sort non nul si une partie n'est pas celle du rapport suivi.
# Compilé à l'uid de l'hôte, lancé en root. Écrit et relu par le même moteur : les cinq contrôles
# `cyberpunk-rust-{state,fact,offer,pay,invariant}-check` prouvent ses formes, `measure.md` et les vecteurs ses règles.
cyberpunk-state-export: ## Export every state of the measured Cyberpunk games and fixtures (var/cyberpunk/state-corpus)
	$(RUST_RUN) cargo build --release --locked -q -p engine-cyberpunk --bin state-export
	docker compose run --rm -T --user 0 -v $(CURDIR)/var/cyberpunk/state-corpus:/corpus -v $(CURDIR)/src/Plugin:/plugins:ro \
		-v $(CURDIR)/tests/js/e2e/fixtures:/fixtures:ro cargo /target/release/state-export /corpus /plugins /fixtures

## cyberpunk-rust-state-check: Le contrat d'état prouvé : chaque état exporté relu et réécrit à l'octet par le Rust
# L'export puis `state-corpus` (crate `engine-cyberpunk`, compilé en release dans le conteneur `cargo`, le corpus monté
# en lecture seule) ; publie le nombre d'états relus et identiques à l'octet, sort non nul au premier écart.
cyberpunk-rust-state-check: cyberpunk-state-export ## Prove the Rust state contract: every exported state rewritten to the byte
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro cargo cargo run --release --locked -q -p engine-cyberpunk --bin state-corpus -- /corpus

## cyberpunk-rust-fact-check: La forme d'un fait prouvée : chaque journal de faits exporté relu et réécrit à l'octet
# L'export (le même que celui du contrat d'état, qui écrit `facts/` et `facts.json` à côté) puis `fact-corpus` (crate
# `engine-cyberpunk`, en release dans le conteneur `cargo`, le corpus en lecture seule) : publie les genres de fait,
# égaux à ceux de l'export, les faits relus et identiques à l'octet, les genres jamais exercés ; sort non nul au premier
# écart (E11/2.1).
cyberpunk-rust-fact-check: cyberpunk-state-export ## Prove the Rust fact form: every exported fact log rewritten to the byte
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro cargo cargo run --release --locked -q -p engine-cyberpunk --bin fact-corpus -- /corpus

## cyberpunk-rust-offer-check: La forme d'une demande, d'une offre et d'un verdict prouvée (cyberpunk E11/2.3)
# L'export (le même, qui écrit `offers/` et `offers.json` à côté des états et des faits) puis `offer-corpus` (crate
# `engine-cyberpunk`, en release dans le conteneur `cargo`, le corpus en lecture seule) : chaque demande ouverte des
# états et chaque offre au repos relues et réécrites à l'octet, chaque identifiant jugé par l'export jugé de même, les
# verdicts que la lecture des règles d'une offre décide comptés à part ; sort non nul au premier écart.
cyberpunk-rust-offer-check: cyberpunk-state-export ## Prove the Rust request form: every open request and offer rewritten to the byte, every verdict judged again
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro cargo cargo run --release --locked -q -p engine-cyberpunk --bin offer-corpus -- /corpus

## cyberpunk-rust-pay-check: Le paiement prouvé en Rust (cyberpunk E11/2.4)
# L'export (le même, qui écrit `payments/` et `payments.json` à côté des états, des faits et des offres) puis
# `pay-corpus` (crate `engine-cyberpunk`, en release dans le conteneur `cargo`, le corpus en lecture seule) : chaque
# paiement des parties rejoué et réécrit à l'octet — le siège après, les
# cartes dépensées, les €$ payables, le refus d'un €$ de plus et son message ; sort non nul au premier écart.
cyberpunk-rust-pay-check: cyberpunk-state-export ## Prove the Rust payment: every payment of the games replayed and rewritten to the byte
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro cargo cargo run --release --locked -q -p engine-cyberpunk --bin pay-corpus -- /corpus

## cyberpunk-rust-scenarios: Les cas figés rejoués par le moteur, leur registre réécrit (E12/3.2)
# Chaque cas de `native/cyberpunk/tests/scenarios/`, avec son livre de cartes, joué par les routes du moteur dans ses
# tests et comparé à l'octet ; `native/cyberpunk/tests/scenarios-replay.json` (SUIVI) dit, cas par cas, rejoué, non
# rejouable avec sa cause, ou en écart avec le premier endroit qui diffère. Ni base, ni service.
SCENARIOS_TEST := cargo test --quiet --locked -p engine-cyberpunk --lib scenarios:: -- --nocapture

cyberpunk-rust-scenarios: ## Replay the frozen scenarios on the Rust engine and rewrite their tracked register
	$(RUST_RUN) env SCENARIOS_WRITE=1 $(SCENARIOS_TEST)

## cyberpunk-rust-scenarios-check: le garde — échoue quand un cas ne rend plus ce que le registre suivi en dit (E12/3.2)
cyberpunk-rust-scenarios-check: ## Fail when a scenario no longer replays on the Rust engine as the tracked register says
	$(RUST_RUN) $(SCENARIOS_TEST)

## cyberpunk-rust-invariant-check: Les invariants de l'état prouvés en Rust (cyberpunk E11/2.2)
# Sur l'export, `invariant-corpus` (en release dans le conteneur `cargo`, le corpus en lecture seule) : chaque état vérifié et
# comparé à l'origine de sa partie, ses lignes égales à celles de `invariants.txt`, les états qui rompent un invariant et ceux
# qu'aucun état n'approche publiés ; sort non nul au premier écart. Le vecteur figé est rejoué par `make cyberpunk-rust-test`.
cyberpunk-rust-invariant-check: cyberpunk-state-export ## Check the state invariants on every exported state
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro cargo cargo run --release --locked -q -p engine-cyberpunk --bin invariant-corpus -- /corpus

## cyberpunk-rust-search-check: Ce que la recherche lit, prouvé sans rien de caché (cyberpunk E15/1.1)
# Sur l'export, `search-corpus` (en release dans le conteneur `cargo`, le corpus et les plugins, pour leurs listes, en lecture
# seule) : chaque état lu par chaque siège, puis relu deux fois, ce qui lui est caché battu autrement ; sort non nul quand son
# entrée change d'un octet, ou quand les cartes qu'elle dit non vues ne sont pas celles que l'état cache.
cyberpunk-rust-search-check: cyberpunk-state-export ## Prove what a search reads: the same input to the byte whatever is hidden from its seat
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro -v $(CURDIR)/src/Plugin:/plugins:ro \
		cargo cargo run --release --locked -q -p engine-cyberpunk --bin search-corpus -- /corpus /plugins

## cyberpunk-rust-world-check: Les mondes que la recherche tire, prouvés compatibles avec ce que le siège voit (cyberpunk E15/2.1)
# Sur l'export, `world-corpus` (comme `search-corpus`) : de chaque état lu par chaque siège, un monde tiré garde les cartes des
# listes, tient les invariants, ne diffère que par ce qui est caché, redonne la même entrée et la même offre, et se joue
# jusqu'au bout ; publie les demandes de l'autre siège qu'un monde ne tient pas. Sort non nul au premier écart.
cyberpunk-rust-world-check: cyberpunk-state-export ## Prove the worlds a search draws: only what is hidden from its seat differs, and each one plays to its end
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro -v $(CURDIR)/src/Plugin:/plugins:ro \
		cargo cargo run --release --locked -q -p engine-cyberpunk --bin world-corpus -- /corpus /plugins

## cyberpunk-rust-decision-check: Les décisions de la recherche, prouvées et chronométrées (cyberpunk E15/2.2)
# Sur l'export, `decision-corpus` (comme `search-corpus`, mais sur un seul fil) : par partie et par genre de demande, celle du milieu
# décidée à 50 tirages, rejouée, puis reprise dans deux états où ce qui est caché au siège est battu autrement — les mêmes comptes, ou
# sort non nul. Publie le temps d'une décision à 50 et à 200 tirages, huit minutes en tout ; il dépend de la machine et n'est comparé à rien.
cyberpunk-rust-decision-check: cyberpunk-state-export ## Prove the decisions of a search: the same counts for the same seed whatever is hidden from its seat; and time them
	HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
		-v $(CURDIR)/var/cyberpunk/state-corpus:/corpus:ro -v $(CURDIR)/src/Plugin:/plugins:ro \
		cargo cargo run --release --locked -q -p engine-cyberpunk --bin decision-corpus -- /corpus /plugins

## cyberpunk-cards-fetch: The Cyberpunk TCG card list → the tracked corpus, through the API cache (cyberpunk E1/1.1)
# Cache first (ADR 0506): the gitignored `var/cyberpunk/cardlist-cache/*.json` answers, no request, same corpus byte
# for byte. ARGS="--refresh" asks the third-party source and overwrites the cache, one request at a time, a pause
# between two, and downloads every image again over the one on disk — they are signed for five minutes (ADR 0881).
cyberpunk-cards-fetch: ## The Cyberpunk corpus from the API cache; ARGS="--refresh" asks the source (images too)
	docker compose exec php php bin/console cyberpunk:cards:fetch $(ARGS)

## cyberpunk-cards-import: Import the tracked Cyberpunk TCG corpus into the game `cyberpunk-game-create` made
cyberpunk-cards-import: ## Import the Cyberpunk printings and their missing images (ARGS="--dry-run", "--refresh", "--no-images")
	docker compose exec php php bin/console cyberpunk:cards:import $(ARGS)

## rules-import: Import a game's rulebook as GameRule/GameRuleText rows (usage: make rules-import GAME=riftbound)
# Requires `game-create` first: the rules hang off a game. Runs before `decks-import` only
# because the deck import is the long one — neither depends on the other.
# Idempotent, and English only: `--locale=fr_FR` imports the French document as a
# translation, but it trails the English one by 346 numbers, so wiring it here would ship a
# rules browser silently mixing two revisions of the game.
rules-import: ## Import a game's rulebook as GameRule/GameRuleText rows (usage: make rules-import GAME=riftbound)
	docker compose exec php php bin/console $(GAME):rules:import

## rules-import-all: Import the rulebooks of the games that have one but no card corpus
# One rulebook-only plugin is imported here, Magic: it has no `{game}:game:create`, so its
# import creates its own `game` row. One Piece and Cyberpunk have a card corpus: each rulebook is
# imported by `db` right after its `{game}-game-create` (`rules-import GAME=onepiece`,
# `rules-import GAME=cyberpunk`, by its own parser — ADR 0513).
rules-import-all: ## Import the rulebooks of the rulebook-only plugins (Magic)
	docker compose exec php php bin/console magic:rules:import


context-size: ## Measure the auto-loaded context, at the root and per working directory (task-62/153) — no verdict
	@python3 tools/docs/context_size.py

# CONTEXT_LIMIT is NOT a threshold chosen here: it is the harness's own limit, the number its
# warning prints ("over the 150.0k-char total limit") — the stance of `--fail-on-drift` on
# `deck-remeasure`. The guard sums the whole CLAUDE.md chain of each directory (the worst case,
# see the script's docblock). Task-153.
CONTEXT_LIMIT ?= 150000

context-check: ## Fail if a working directory's CLAUDE.md chain + @-imports exceeds the harness limit (task-153)
	@python3 tools/docs/context_size.py --limit $(CONTEXT_LIMIT)

check-anchors: ## Verify every chemin.md#ancre reference in the repo resolves (task-62)
	@python3 tools/docs/check_anchors.py

adr-index: ## Regenerate docs/adr/README.md from the ADR files (task-62, never hand-edited)
	@python3 tools/docs/adr_index.py

measures-index: ## Regenerate .agent/mesures.md as an index (task-62, never hand-edited)
	@python3 tools/docs/measures_index.py

tasks-index: ## Regenerate docs/tasks/INDEX.md and each docs/tasks/{chantier}/INDEX.md from task headers and step READMEs (task-235, ADR 0899, never hand-edited)
	@python3 tools/docs/tasks_index.py

tasks-check: ## Fail if the general index or a chantier's is stale, missing or misplaced, or a header is malformed (task-235, ADR 0899)
	@python3 tools/docs/tasks_index.py --check

# The validation sheets are ticked by hand, in the browser: a local server on 127.0.0.1 that rewrites only the ticked
# line. Host Python, stdlib only, like the rest of tools/docs/. Task-235 (copied from Galactic Citizen, ADR 0160).
CHECKLIST_PORT ?= 8765
CHECKLIST_OPEN ?=

checklist: ## Serve docs/tasks/*/VALIDATION.md on http://127.0.0.1:8765/ to tick them by hand (CHECKLIST_OPEN=1 opens it)
	@python3 tools/docs/checklist.py --port $(CHECKLIST_PORT) --root docs/tasks $(if $(CHECKLIST_OPEN),--open,)

docs-check: ## The documentation gate: context-check + check-anchors + tasks-check (task-153/235), called by rules-check
	@$(MAKE) --no-print-directory context-check
	@$(MAKE) --no-print-directory check-anchors
	@$(MAKE) --no-print-directory tasks-check

## rules-index / rules-check: the rulebook tooling, resolved by GAME — the root carries the CONTRACT
#
# ---- CES CIBLES TOURNENT SUR L'HÔTE, et c'est le seul endroit du Makefile qui le fasse -----
#
# `tools/rules/*/` est du Python 3 de la bibliothèque standard : aucune dépendance, aucune base,
# aucun corpus. Le conteneur `php` n'a pas d'interpréteur Python et n'a aucune raison d'en avoir
# un — le règlement est un FICHIER, pas une donnée d'application. Ces cibles sont donc les seules
# à ne pas passer par `docker compose exec` ; tout ce qui touche à `src/` continue de tourner dans
# le conteneur, pour la raison écrite sur `make test`.
#
# ---- UN PLUGIN NE PARTAGE AUCUN OUTIL AVEC UN AUTRE (ADR 0064, task-108) -------------------
#
# Ce que les jeux ont en commun est le CONTRAT `GAME=` — la forme de `game-create`,
# `rules-import` et `decks-import` — et rien d'autre. Chaque plugin porte sa propre recette
# (`tools/rules/$(GAME)/rules.mk`) parce que ce qu'une cible FAIT n'est pas le même pour deux
# formats de document : Riftbound écrit trois dérivés et pose cinq gardes, Cyberpunk en écrit
# deux et en pose trois (ni recensement — rien dans `src/` ne cite un numéro Cyberpunk —, ni
# normalisation — « une règle = une ligne » n'est pas la forme de son document).
#
# **Ce fichier n'énumère aucun jeu** : il boucle sur les dossiers qui portent une recette. Un
# `tools/rules/magic/rules.mk` déposé demain entre dans `make rules-check` sans une ligne ici.
RULES_TOOLS := tools/rules
RULES_PLUGINS := $(patsubst $(RULES_TOOLS)/%/rules.mk,%,$(wildcard $(RULES_TOOLS)/*/rules.mk))
RULES_RECIPE = $(RULES_TOOLS)/$(GAME)/rules.mk
# « GAME a-t-il été DONNÉ ? » — `GAME ?= riftbound` en tête de ce fichier fait que la variable
# est toujours définie, donc son origine est la seule chose qui distingue un défaut d'un choix.
RULES_GAME_GIVEN = $(filter command line environment,$(origin GAME))

rules-index: ## Regenerate a game's derived rulebook files (usage: make rules-index GAME=riftbound)
	@test -f $(RULES_RECIPE) || { echo "REFUS : $(RULES_RECIPE) n'existe pas — ce jeu n'a pas d'outillage de règlement."; exit 2; }
	@$(MAKE) --no-print-directory -f $(RULES_RECIPE) rules-index

## moteur-index / moteur-check: a plugin's ENGINE doctrine index, resolved by GAME (task-146, ADR 0076)
#
# Le même CONTRAT que `rules-index` : la racine résout `tools/rules/$(GAME)/rules.mk` et ne nomme
# aucun jeu. Un plugin sans doctrine de moteur découpée n'a pas la cible, et le refus le dit.
moteur-index: ## Regenerate a game's engine anchor index (usage: make moteur-index GAME=riftbound)
	@grep -qs '^moteur-index:' $(RULES_RECIPE) || { echo "REFUS : $(GAME) n'a pas de doctrine de moteur découpée ($(RULES_RECIPE) ne porte pas moteur-index)."; exit 2; }
	@$(MAKE) --no-print-directory -f $(RULES_RECIPE) moteur-index

moteur-check: ## Check a game's engine anchor index against its files (usage: make moteur-check GAME=riftbound)
	@grep -qs '^moteur-check:' $(RULES_RECIPE) || { echo "REFUS : $(GAME) n'a pas de doctrine de moteur découpée ($(RULES_RECIPE) ne porte pas moteur-check)."; exit 2; }
	@$(MAKE) --no-print-directory -f $(RULES_RECIPE) moteur-check

## rules-check: The guards of every plugin that has a rulebook tooling — the pre-merge gate
#
# **Sans `GAME`, elle vérifie TOUS les plugins** : c'est la garde d'avant-merge, et une garde par
# jeu à taper est une garde qu'on oublie. Avec `GAME=`, elle n'en vérifie qu'un — ce qu'on veut
# en rebouclant sur un seul document.
#
# **La FRONTIÈRE est vérifiée AVANT la boucle** (`tools/rules/test_boundary.py`) : aucun outil d'un
# plugin n'en importe un autre, dans les deux sens. Elle n'appartient à aucune recette — c'est la
# garde du CONTRAT —, donc un import fautif rougit même si chaque plugin est vert de son côté.
#
# ⚠️ ELLE NE REJOINT AUCUN AGRÉGAT, et c'est nommé plutôt que subi : ce Makefile n'a que DEUX
# cibles d'agrégat, et aucune ne convient. `make js` enchaîne `js-check` et `js-test`, donc les
# deux étages gratuits du JAVASCRIPT — y ajouter le règlement rendrait son propre nom faux.
# `make ast-report` écrit en toutes lettres « *this is a report, not a gate* » et n'échoue sur
# rien ; y poser un contrôle qui SORT en erreur changerait le contrat de la cible pour tous ses
# autres appelants. `rules-check` est donc au règlement ce que `make js` est au JavaScript :
# l'agrégat gratuit d'un domaine, à lancer avant un merge qui touche `document/` — ou, depuis
# la task-47, avant un merge qui ajoute une citation de règle, c'est-à-dire presque tous.
#
# Sans `GAME=`, elle finit par `deck-index-check` (task E2/5.1) : le garde d'avant-merge recompile aussi les index de
# deck suivis. Ce n'est pas un dérivé du règlement — c'est pourquoi l'appel est ici et non dans une recette de plugin —
# et c'est l'un des deux de ses gardes qui entrent dans le conteneur `php`. L'autre, `onepiece-ast-verify` (one-piece
# E4/4.3.2), recompile le corpus One Piece et vérifie ses deux fichiers de couverture suivis.
rules-check: ## Check every plugin's rulebook derivatives, or one (usage: make rules-check [GAME=…])
	@$(MAKE) --no-print-directory docs-check
	@python3 $(RULES_TOOLS)/test_boundary.py
	@for plugin in $(if $(RULES_GAME_GIVEN),$(GAME),$(RULES_PLUGINS)); do \
		echo "--- $$plugin"; \
		$(MAKE) --no-print-directory -f $(RULES_TOOLS)/$$plugin/rules.mk rules-check || exit 1; \
	done
	@$(if $(RULES_GAME_GIVEN),true,$(MAKE) --no-print-directory deck-index-check)
	@$(if $(RULES_GAME_GIVEN),true,$(MAKE) --no-print-directory onepiece-ast-verify)

## rules-diff / rules-impact / rules-convert: TROIS CIBLES DE RIFTBOUND, et elles le disent
#
# Elles ne prennent pas `GAME=` et ne le prendront pas : comparer deux révisions, croiser un diff
# avec le recensement des citations et lire un PDF sont des outils écrits pour le FORMAT de
# Riftbound et pour son corpus. Cyberpunk écrira les siens dans `tools/rules/cyberpunk/` le jour
# où une seconde révision ou une première citation les demandera (task-108, hors périmètre).
# Elles sont dispatchées vers la recette de Riftbound, qui porte leurs options et leurs refus.
rules-diff: ## Diff two Riftbound rulebooks by rule number (usage: make rules-diff NEW=candidat.md [OLD=…])
	@$(MAKE) --no-print-directory -f $(RULES_TOOLS)/riftbound/rules.mk rules-diff \
		NEW="$(NEW)" OLD="$(OLD)" FORMAT="$(FORMAT)" OUTPUT="$(OUTPUT)"

rules-impact: ## Cross a Riftbound rulebook diff with the citation census (NEW=… DATE=… [SET=…] [OLD=…])
	@$(MAKE) --no-print-directory -f $(RULES_TOOLS)/riftbound/rules.mk rules-impact \
		NEW="$(NEW)" OLD="$(OLD)" DATE="$(DATE)" SET="$(SET)" OUTPUT="$(OUTPUT)"

rules-convert: ## Convert a Riftbound rulebook PDF into this repo's Markdown shape (PDF=… [OUT=…])
	@$(MAKE) --no-print-directory -f $(RULES_TOOLS)/riftbound/rules.mk rules-convert \
		PDF="$(PDF)" OUT="$(OUT)"


## decks-import: Import a game's deck lists as Deck/DeckCard rows (usage: make decks-import GAME=riftbound)
# Requires `game-create` first: deck lines are matched against the imported cards by name.
# Idempotent — re-running updates the existing decks instead of duplicating them.
decks-import: ## Import a game's deck lists as Deck/DeckCard rows (usage: make decks-import GAME=riftbound)
	docker compose exec php php bin/console $(GAME):decks:import

## ai-profiles-import: Rebuild a game's AI profiles and their heuristic weights (usage: make ai-profiles-import GAME=riftbound)
# Requires `game-create` first: a profile hangs off a game, exactly like the rulebook and the
# deck lists. Idempotent, and it REMOVES what its source no longer declares — a weight that
# survived its declaration would read as a current weight, and `RiftboundSeatWeights` could not
# tell the difference (the defect `riftbound:playbook:derive` already paid for once).
# The four personalities are DESIGN values from `.agent/ai.md`, never measured, and every row
# says so in its `provenance` column — see `src/Core/AI/WeightProvenance.php`.
ai-profiles-import: ## Rebuild a game's AI profiles and their heuristic weights (usage: make ai-profiles-import GAME=riftbound)
	docker compose exec php php bin/console $(GAME):ai:profiles:import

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

## onepiece-keywords-discover: Le garde d'entrée du vocabulaire One Piece — chaque crochet qu'aucun dictionnaire ne déclare
# `keywords-discover` ne se résout pas par GAME= (sa recette nomme la commande Riftbound) : une cible propre, comme
# `onepiece-cards-import`. Sortie non nulle tant qu'il reste un inconnu. Pas de --write : le schéma du dictionnaire
# (1.0) n'admet aucune entrée `defined: false`.
onepiece-keywords-discover: ## The One Piece bracketed forms no dictionary declares; fails on an unknown (ARGS="--all --verb-forms")
	docker compose exec php php bin/console onepiece:keywords:discover $(ARGS)

## onepiece-keywords-long-forms: Les formes longues des mots-clefs One Piece, et les formes voisines non déclarées (E4/2.4.3)
# Le garde des formes longues (ADR 0221) : les cartes qui impriment une forme longue que `keywords.json` déclare, et à
# part celles qui impriment une forme VOISINE (même amorce, autre fin), parenthèses écartées. Un rapport, pas une porte :
# sortie nulle quoi qu'il trouve, sauf avec ARGS="--fail-on-neighbour". Ne réécrit rien. ARGS="--format=json".
onepiece-keywords-long-forms: ## The One Piece cards printing a declared keyword long form, and the neighbouring forms
	docker compose exec php php bin/console onepiece:keywords:long-forms $(ARGS)

## cyberpunk-ast-census: Le recensement des formes du texte anglais Cyberpunk TCG, famille par famille (cyberpunk E2/0.1)
# Une MESURE en lecture seule : le corpus suivi `Cards/cards.json` (une carte une fois) et le règlement pour le
# rapprochement, sans réseau ni base. Ce que publie `src/Plugin/CyberpunkTCG/document/ast/census.md` :
# ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md".
cyberpunk-ast-census: ## Count the printed forms of the English Cyberpunk card text (ARGS="--format=json --family=verbs")
	docker compose exec php php bin/console cyberpunk:ast:census $(ARGS)

## cyberpunk-keywords-discover: Le garde d'entrée du dictionnaire des mots-clefs Cyberpunk TCG (cyberpunk E2/1.1)
# Sort non nul quand le corpus suivi imprime un terme entre accolades que `Resources/Dictionary/keywords.json` ne
# déclare pas. N'écrit rien : une entrée cite sa règle, et un numéro ne se devine pas.
cyberpunk-keywords-discover: ## Fail when a Cyberpunk card prints an undeclared braced term (ARGS="--format=json")
	docker compose exec php php bin/console cyberpunk:keywords:discover $(ARGS)

## cyberpunk-ast-generate: Le compilateur du texte anglais Cyberpunk TCG, une carte → un CardAst (cyberpunk E2/2.1)
# Écrit un artefact par carte sous `src/Plugin/CyberpunkTCG/Resources/Knowledge/CardAst/` (ignoré par git), validé par
# son schéma ; sortie non nulle si le schéma en refuse un. Sans base ni réseau. ARGS="--set=… --card=… --dry-run".
cyberpunk-ast-generate: ## Compile the Cyberpunk CardAst artifacts (ARGS="--set=welcometonightcityretail --card=… --dry-run")
	docker compose exec php php bin/console cyberpunk:ast:generate $(ARGS)

## cyberpunk-ast-report: Les deux rapports du compilateur Cyberpunk, par Set — nœuds non lus, lignes non lues (E2/2.1)
# Recompilent le corpus en mémoire. Un rapport, pas un garde : sortie nulle quoi qu'ils trouvent, sauf ARGS="--fail-on-find"
# (qui ne vaut que pour report-gaps). ARGS="--set=welcometonightcityretail".
cyberpunk-ast-report: ## The two Cyberpunk compiler reports, per Set (ARGS="--set=welcometonightcityretail")
	docker compose exec php php bin/console cyberpunk:ast:report-unparsed $(filter --set=%,$(ARGS))
	docker compose exec php php bin/console cyberpunk:ast:report-gaps $(ARGS)

## cyberpunk-ast-coverage: Réécrit la couverture suivie du compilateur Cyberpunk, par Set, et son registre par carte
# `resources/ast-coverage/cyberpunk_tcg.json` et `cyberpunk_tcg.cards.json`, recompilés du corpus suivi.
cyberpunk-ast-coverage: ## Write the tracked Cyberpunk compiler coverage (resources/ast-coverage/cyberpunk_tcg*.json)
	docker compose exec php php bin/console cyberpunk:ast:coverage

## cyberpunk-ast-coverage-check: le garde — échoue quand la recompilation ne donne plus les fichiers suivis (E2/2.1)
# N'écrit rien ; sans conteneur, il ne vérifie rien et le dit.
cyberpunk-ast-coverage-check: ## Fail when the tracked Cyberpunk coverage no longer matches a fresh compilation
	docker compose exec php php bin/console cyberpunk:ast:coverage --check

## cyberpunk-values-cards: Réécrit les cartes qui modulent chaque défaut de règle et les conversions de chaque carte (E16/2.2)
# `resources/card-conversions/cyberpunk_tcg.json` et sa page `document/values/cards.md`, dérivés de l'export suivi du CardAst.
cyberpunk-values-cards: ## Write the tracked Cyberpunk card conversions (ARGS="--card=…" prints one card)
	docker compose exec php php bin/console cyberpunk:values:cards $(ARGS)

## cyberpunk-values-cards-check: le garde — échoue quand la dérivation ne donne plus les fichiers suivis (E16/2.2)
cyberpunk-values-cards-check: ## Fail when the tracked Cyberpunk card conversions no longer match a fresh derivation
	docker compose exec php php bin/console cyberpunk:values:cards --check

## cyberpunk-engine-coverage: Réécrit le registre SUIVI du moteur Cyberpunk, carte par carte et ligne par ligne (E8/1.6)
# `resources/engine-coverage/cyberpunk_tcg.json`, calculé par le Rust (E12/3.5) des cartes de `native/cyberpunk/data/
# cards.json` et de ce que ses gestionnaires déclarent exécuter ; ni PHP, ni base. ARGS="--set=…" borne l'affichage.
# Le conteneur `cargo` ne voit que `native/` : le dossier du registre lui est monté.
ENGINE_COVERAGE_RUN = HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm -T \
	-v $(CURDIR)/resources/engine-coverage:/engine-coverage cargo \
	cargo run --quiet --locked -p engine-cyberpunk --bin engine-coverage -- /engine-coverage/cyberpunk_tcg.json
cyberpunk-engine-coverage: ## Write the tracked Cyberpunk engine register (resources/engine-coverage/cyberpunk_tcg.json)
	$(ENGINE_COVERAGE_RUN) $(ARGS)

## cyberpunk-engine-coverage-check: le garde — nomme chaque carte dont le registre suivi n'est plus celui que le Rust
# calcule (E8/1.6)
cyberpunk-engine-coverage-check: ## Fail when the tracked Cyberpunk engine register no longer matches the Rust engine
	$(ENGINE_COVERAGE_RUN) --check $(ARGS)

## onepiece-ast-census: Le recensement des formes du texte anglais One Piece, famille par famille (one-piece E4/0.2)
# Une MESURE en lecture seule : la liste anglaise entière, relue de son cache (`var/onepiece/onepiece-cardlist-cache-en`,
# rempli par `onepiece:cards:fetch --fetch-en-all`), sans réseau ni base. Ce que publie
# `src/Plugin/OnePieceCardGame/document/ast/census.md` : ARGS="--format=markdown --limit=15 --output=var/onepiece-ast-census.md".
onepiece-ast-census: ## Count the printed forms of the English One Piece card text (ARGS="--format=markdown --family=verbs --card=OP01-003")
	docker compose exec php php bin/console onepiece:ast:census $(ARGS)

## onepiece-ast-generate: Compile le texte anglais de chaque numéro One Piece en un artefact CardAst validé (one-piece E4/4.1)
# Depuis le corpus suivi (`Cards/cards.normalized.json`), sans base ni réseau, vers
# `Resources/Knowledge/CardAst/` (ignoré par git) avec le journal `_run.json`. Sortie non nulle sur un refus du validateur.
onepiece-ast-generate: ## Compile the One Piece CardAst artifacts (ARGS="--set=OP-01 --card-number=OP01-001 --dry-run --show-diagnostics")
	docker compose exec php php bin/console onepiece:ast:generate $(ARGS)

## onepiece-ast-report: Les trois rapports du compilateur One Piece, par Set — non résolu, non parsé, écarts (one-piece E4/4.2)
# Lisent les artefacts que `onepiece-ast-generate` a laissés, rien d'autre. Un rapport, pas un garde : sortie nulle quoi
# qu'ils trouvent, sauf avec ARGS="--fail-on-find". LIMIT borne les lignes listées, jamais les comptes.
onepiece-ast-report: ## The three One Piece compiler reports, per Set (ARGS="--set=OP-01 --format=markdown --fail-on-find")
	docker compose exec php php bin/console onepiece:ast:report-unresolved --limit=$(LIMIT) $(ARGS)
	docker compose exec php php bin/console onepiece:ast:report-unparsed --limit=$(LIMIT) $(ARGS)
	docker compose exec php php bin/console onepiece:ast:report-gaps --limit=$(LIMIT) $(ARGS)

## onepiece-ast-coverage: Écrit la couverture SUIVIE du compilateur One Piece, par Set (one-piece E4/4.3)
# `resources/ast-coverage/one_piece.json`, depuis les artefacts d'un `onepiece-ast-generate` complet : relire son diff,
# un compte qui bouge est le résultat. Aucun seuil. Refuse d'écrire sans artefacts ou après un run partiel.
onepiece-ast-coverage: ## Write the tracked One Piece compiler coverage (resources/ast-coverage/one_piece.json)
	docker compose exec php php bin/console onepiece:ast:coverage $(ARGS)

## onepiece-ast-coverage-check: le garde — échoue quand le fichier suivi ne correspond plus aux artefacts (E4/4.3)
# N'écrit rien et nomme chaque compte qui a bougé. Les artefacts sont ignorés par git : sans eux (ou sans run complet,
# ou sans conteneur) il DIT « RIEN N'EST VÉRIFIÉ » et sort à 0. Câblé nulle part : ni `rules-check`, ni `make db`.
onepiece-ast-coverage-check: ## Fail when the tracked One Piece coverage no longer matches the artifacts
	@if ! docker compose ps --status running --services 2>/dev/null | grep -qx php; then \
		echo "onepiece-ast-coverage-check : RIEN N'EST VÉRIFIÉ — le conteneur php ne tourne pas (make start)."; \
	else \
		docker compose exec php php bin/console onepiece:ast:coverage --check $(ARGS); \
	fi

## onepiece-ast-ledger: Le registre SUIVI du compilateur One Piece, une ligne par numéro du corpus (one-piece E4/4.3.1)
# `resources/ast-coverage/one_piece.cards.json` : l'état de chaque carte et chacun de ses restes avec sa famille, lue
# dans `Resources/Coverage/attributions.json` ou `unnamed`. Sans ARGS il écrit ; ARGS="--check" est le garde (rouge sur
# une ligne qui a bougé ou une attribution périmée) ; ARGS="--set=OP-02 --unnamed", "--singletons", "--format=json"
# posent une question et n'écrivent rien. Aucun seuil ; câblé nulle part.
onepiece-ast-ledger: ## The tracked One Piece ledger, card by card (ARGS="--check", "--set=OP-01 --unnamed", "--singletons")
	docker compose exec php php bin/console onepiece:ast:ledger $(ARGS)

## onepiece-ast-verify: les DEUX gardes One Piece contre ce que le compilateur produit AUJOURD'HUI (one-piece E4/4.3.2)
# Recompile tout le corpus dans un dossier temporaire sous `var/` (retiré même en cas d'échec), en tire la couverture et
# le registre, les compare aux deux fichiers suivis et nomme chaque écart ; ne lit pas les artefacts du disque, donc vrai
# sur un clone neuf. Sans base ni réseau. C'est le garde d'avant-merge, appelé par `rules-check` sans `GAME=` ; sans le
# conteneur php il DIT « RIEN N'EST VÉRIFIÉ » et sort à 0. Le modèle de forme est `deck-index-check` (ADR 0064).
onepiece-ast-verify: ## Recompile the One Piece corpus and check the tracked coverage and ledger against it
	@if ! docker compose ps --status running --services 2>/dev/null | grep -qx php; then \
		echo "onepiece-ast-verify : RIEN N'EST VÉRIFIÉ — le conteneur php ne tourne pas (make start)."; \
	else \
		docker compose exec php php bin/console onepiece:ast:verify $(ARGS); \
	fi

## onepiece-index-build: L'index des effets One Piece par famille, depuis les artefacts (one-piece E4/5.2)
# `Resources/Knowledge/EffectIndex.json`, généré et ignoré par git comme les artefacts dont il dérive. Les familles sont
# la table fermée `Resources/Dictionary/effect-families.json` ; une carte dont un effet n'est pas résolu est listée à
# part. Refuse d'écrire sans artefacts ou après un run partiel. Aucun seuil.
onepiece-index-build: ## Build the One Piece effect index by family from the CardAst artifacts
	docker compose exec php php bin/console onepiece:index:build $(ARGS)

## onepiece-interactions-report: Les clefs d'interaction One Piece comptées sur le corpus et les listes (one-piece E8/2.2)
# Par forme et par famille, côté demande et côté fourniture, et ce que l'index ne lit pas ; depuis les artefacts CardAst
# et le corpus suivi, sans base ni réseau. Sans run complet d'artefacts, il le dit et sort en erreur. Ce que publie
# `src/Plugin/OnePieceCardGame/document/deck-analyse/interactions-counts.md` : ARGS="--format=markdown --output=…".
onepiece-interactions-report: ## Count the One Piece interaction keys (ARGS="--format=json", "--deck=robin_dalen_11_12_2026")
	docker compose exec php php bin/console onepiece:interactions:report $(ARGS)

## onepiece-faq-fetch: La FAQ officielle One Piece, un JSON par PDF dans Resources/Knowledge/Faq/ (one-piece E4/5.4)
# Lit https://en.onepiece-cardgame.com/rules/faq/ et ne télécharge que les PDF dont le JSON manque ou porte une autre
# révision ; aucun PDF n'est gardé, le dossier est ignoré par git, rien en base, jamais dans `db`. Réseau.
onepiece-faq-fetch: ## Fetch the official One Piece FAQ PDFs missing or revised (ARGS="--dry-run", "--force", "--pdf=qa_op06")
	docker compose exec php php bin/console onepiece:faq:fetch $(ARGS)

## onepiece-faq: Cherche dans la FAQ importée — par carte, par texte, par catégorie de règle (one-piece E4/5.4)
onepiece-faq: ## Find official One Piece FAQ answers (ARGS="--card=OP06-009", "--search='base power'", "--category=…")
	docker compose exec php php bin/console onepiece:faq:show $(ARGS)

## onepiece-game-draft: Une partie One Piece du moteur Draft, CPU contre CPU, sa trace dans var/onepiece/games/ (one-piece E5/4.1)
# En mémoire, sans base : deux listes de `Resources/Decks/`, une graine, une politique par siège (`random_legal`, un aveu
# nommé), une limite de tours qui arrête une partie sans fin en le disant. Même graine, mêmes octets.
onepiece-game-draft: ## Play One Piece Draft games CPU vs CPU (ARGS="--deck1=… --deck2=… --seed=7 --runs=10 --dry-run")
	docker compose exec php php bin/console onepiece:game:draft $(ARGS)

## onepiece-game-skipped: Ce que des parties One Piece du moteur Draft n'ont pas exécuté (one-piece E5/4.2)
# Joue ses parties en mémoire (les sept paires du protocole, graines 1 à 10, par défaut) et n'écrit rien : par cause
# (`ast`, `moteur`), par manque au grain de la capacité, par carte, les questions de règle en tête. Un rapport, aucun seuil.
onepiece-game-skipped: ## What One Piece Draft games did not execute (ARGS="--deck1=… --deck2=… --runs=10 --format=markdown")
	docker compose exec php php bin/console onepiece:game:skipped $(ARGS)

## onepiece-draft-measure: La mesure du moteur Draft One Piece sur les sept paires (one-piece E5/5.1)
# Rejoue en mémoire les parties du protocole et n'écrit rien : fins, tours, faits, rejeu et invariants après chaque
# fait, tailles, ce que le tampon de paiement garde hors des faits, taille des offres, fenêtres. Aucun taux de victoire.
onepiece-draft-measure: ## Measure the One Piece Draft engine on the seven pairs (ARGS="--runs=10 --format=markdown")
	docker compose exec php php bin/console onepiece:draft:measure $(ARGS)

## onepiece-engine-coverage: Le registre SUIVI du moteur One Piece, carte par carte, sans jouer (one-piece E5/4.2)
# `resources/engine-coverage/one_piece.json` : l'état de chaque carte des listes de `Resources/Decks/` et ses restes.
# Sans ARGS il écrit ; ARGS="--check" est le garde (rouge sur une carte qui a bougé) ; "--view=ast", "--view=singletons",
# "--card=…", "--corpus" posent une question et n'écrivent rien. Aucun seuil ; câblé nulle part.
onepiece-engine-coverage: ## The tracked One Piece engine ledger, card by card (ARGS="--check", "--view=ast", "--corpus")
	docker compose exec php php bin/console onepiece:engine:coverage $(ARGS)

## onepiece-step-closure: Le garde des pas One Piece servis sans `partial`, sur les soixante-dix parties (one-piece E5/5.2)
# Joue les sept paires du protocole, graines 1 à 10 (`SeventyGamesTest`), et lit chaque rang comme la session le sert :
# rouge si un genre de pas que `resources/engine-coverage/one_piece.steps.json` (suivi) liste redevient `partial`, n'est
# plus joué, ou si un genre servi en entier n'y est pas. WRITE=1 réécrit la liste. Écrit aussi la mesure de la fiche :
# `var/onepiece/closure-measure.json` (chaque rang `partial` nommé) et `closure-measure.md` (ses tables).
onepiece-step-closure: ## Guard the One Piece step genres served without `partial` (WRITE=1 rewrites the tracked list)
	docker compose exec -T -e APP_ENV=test -e ONEPIECE_CLOSURE_MEASURE=1 $(if $(WRITE),-e ONEPIECE_CLOSURE_WRITE=1) php \
		php ./vendor/bin/phpunit tests/Plugin/OnePieceCardGame/Service/GameSetup/Step/SeventyGamesTest.php

## onepiece-human-closure: La sonde des parties humain contre CPU, lue par la mesure de clôture (one-piece E5/5.5)
# Joue les 168 parties de `OnePieceHumanGames` (56 paires et graines, trois politiques du siège humain) par les services
# des routes, et lit chaque rang comme `onepiece-step-closure` : rouge si sa liste `human` de
# `resources/engine-coverage/one_piece.steps.json` ne tient plus (WRITE=1 la réécrit). Écrit `var/onepiece/human-closure-measure.json`
# (chaque rang `partial` nommé) et `.md`. `make test` n'en joue que la première partie de chaque politique.
onepiece-human-closure: ## Probe the One Piece games a human plays against the CPU, read by the closing measure
	docker compose exec -T -e APP_ENV=test -e ONEPIECE_HUMAN_GAMES=1 -e ONEPIECE_CLOSURE_MEASURE=1 \
		$(if $(WRITE),-e ONEPIECE_CLOSURE_WRITE=1) php php ./vendor/bin/phpunit tests/Api/GameSessionOnePieceHumanGamesTest.php

## keywords-long-forms: Les cartes qui écrivent la définition d'un mot-clef sans le porter
# Le JUMEAU du précédent, et le cas symétrique : un set arrive avec un mot-clef qui REBAPTISE
# une forme longue déjà imprimée, et rien ne l'annonçait non plus. Pas de --write — le terme est
# déjà au dictionnaire, c'est la GRAMMAIRE qui doit le lire, et elle ne s'écrit pas d'ici.
keywords-long-forms: ## Report the cards writing a keyword's definition without the keyword
	docker compose exec php php bin/console riftbound:keywords:long-forms $(ARGS)

## kpi-coverage: Which closed-vocabulary mechanics no KPI payload ever mentions
# The seam between the CardAst and the KPI, which had no guard: an artifact can represent a
# mechanic perfectly and no KPI ever read it. `Empower` spent an edition there. Reads the
# THREE mechanic vocabularies (Keyword, Effect, Event = 114 entries) — reading only the first
# was this guard's own bug, and it reported a quarter of the truth as the whole of it.
# Setting a mechanic aside is allowed; setting it aside in silence is not — every family
# reported here must have a line in document/deck-analyse/limits.md#mecaniques-ecartees.
kpi-coverage: ## List the mechanics of the 3 closed vocabularies the KPI never surface
	docker compose exec php php bin/console riftbound:kpi:coverage $(ARGS)

## scenario-agreement: The agreement report of the reference positions (two band readings, their gaps, a verdict)
# Reads every scenario of Resources/Scenarios, compares the positions carrying `reference_band`, counts the others
# unclassified. Exits 0 whatever the verdict: a report is not a guard, settling the scale is an ADR.
# Writes `var/scenario-agreement-run.json` on every run. ARGS=--format=markdown prints the table a task pastes.
scenario-agreement: ## Print the agreement report of the reference positions (always exits 0)
	docker compose exec php php bin/console riftbound:scenario:agreement $(ARGS)

## effects-coverage: Which corpus cards the game engine can actually PLAY, and why not the rest
# The runtime counterpart of `ast-gaps`: those three reports watch what the grammar loses going
# INTO the artifacts, this one watches what the engine loses coming OUT. An artifact can be
# perfect and the engine still know nothing to do with it. Every card is compiled by the same
# service `RiftboundPlayableCards` asks before offering a card, so a card counted playable here
# is a card the engine will play. Refusals are grouped by reason and the number must go DOWN —
# never delete a reason to make the report green. ARGS=--refusal=targeting_effect lists one group.
effects-coverage: ## Measure which cards the engine can play, with every refusal named and counted
	docker compose exec php php bin/console riftbound:effects:coverage $(ARGS)

## mechanics-backlog: what the engine cannot do yet, ordered by what each piece of work unblocks
# The counterpart of `effects-coverage`, one grain finer: coverage counts the FIRST refusal of each
# card, this one counts a verdict per ABILITY, so it can say "this mechanic is the only obstacle of
# these N cards". That number is a CEILING and the report says so on every run — an ability can hide
# a second refusal behind the first. Generic like `deck-baseline`: no game is named in the command,
# and a game with no implementation exits non-zero rather than writing an empty report.
# It always writes `var/mechanics-backlog-$(GAME).md` (the report, cards included) and
# `var/mechanics-backlog-$(GAME)-run.json` (counts only, the contract of effects-coverage-run.json).
# GAME est déjà déclaré en tête du fichier (défaut `riftbound`) — pas de second défaut ici.
mechanics-backlog: ## Write the mechanics backlog of GAME (default riftbound) into var/
	docker compose exec php php bin/console app:mechanics:backlog --game=$(GAME) $(ARGS)

## game-measure: N CPU vs CPU matches on the real path — the reproducible re-measure
# `.agent/moteur.md#duree-cpu-16`. It writes ~24 000 snapshots for 30 matches, so it must NEVER
# run against a database anyone keeps: pass a disposable one by DATABASE_URL, mounted like
# db-test PLUS `riftbound:decks:import` (the measure resolves its decks by NAME). The command's
# docblock carries the six lines that build it. Neither this target nor the command drops that
# database — an explicit gesture, same reasoning as db-test and db-e2e.
game-measure: ## Run N CPU vs CPU matches and report what happened in them (ARGS=--runs=30)
	docker compose exec php php bin/console riftbound:game:measure $(ARGS)

## game-simulate: the SAME matches, WITHOUT writing a single row — the optimizer's intake
# task-36, decision n°1 (option A): a second way to play a step is forbidden, a second way NOT to
# write is not, as long as the step is the same. It goes through the same
# `RiftboundAdvanceSession::advance()`, with two of its ten collaborators swapped by configuration.
# Measured: 1.51 match/s against 0.284, and the SAME match seed by seed.
# It needs NO disposable database, which is the whole point — nothing is written.
game-simulate: ## Run N CPU vs CPU matches without writing anything, and report the throughput
	docker compose exec php php bin/console riftbound:game:simulate $(ARGS)

## ai-optimize: tune a weight vector against the plugin's default profile (phase 5)
# The only writer of `provenance: measured` in this repository. It WRITES — `optimizer_runs`,
# `heuristic_snapshots` and one `AiProfile` — so it wants a database you KEEP, unlike game-measure:
# a run is what founds a measured weight, and losing it would keep the number without its measure.
# NAME is required (it names the `best_score:` profile the run produces); `ARGS` carries the rest.
ai-optimize: ## Tune a weight vector and write a `measured` profile (NAME=... ARGS=--seeds=8)
	@test -n "$(NAME)" || { echo "REFUS : NAME= est requis — c'est le nom du profil produit."; exit 1; }
	docker compose exec php php bin/console riftbound:ai:optimize --name=$(NAME) $(ARGS)

## deck-analyse: Analyse every deck of a game and store one analysis version per deck
# Derived like the rules and the AI profiles, so `db` replays it after each game's deck import (ADR 0162),
# Riftbound's, One Piece's and Cyberpunk's (`GAME=one_piece`, `GAME=cyberpunk_tcg`, the game's slug); `db-test` and
# `db-e2e` deliberately do not.
deck-analyse: ## Analyse every deck of a game, one stored version per deck (GAME=riftbound)
	docker compose exec php php bin/console app:deck:analyse --game=$(GAME) --no-debug

## deck-baseline: Regenerate the corpus baseline — the distribution of every KPI field
# Writes the tracked file `resources/deck-baseline/$(GAME).json`. Review its diff: a
# distribution that moved without a deck being added means a KPI answer moved.
# See src/Plugin/{Game}/document/deck-analyse/corpus-baseline.md (Riftbound, OnePieceCardGame, CyberpunkTCG).
deck-baseline: ## Regenerate the corpus baseline of a game (GAME=riftbound, GAME=one_piece, GAME=cyberpunk_tcg)
	docker compose exec php php bin/console app:deck:baseline --game=$(GAME) $(ARGS)

## deck-position: Situate one deck in the corpus, field by field
# DECK is an id or an exact deck name, of any game: the baseline read is that of the deck's game.
# A rank, never a grade.
deck-position: ## Situate a deck against the corpus baseline (DECK="Zed Champion Deck")
	docker compose exec php php bin/console app:deck:position --deck="$(DECK)" $(ARGS)

### card-import: Import cards into the database via the card:dump command
#card-import: ## Import cards into the database via the card:dump command
#	docker compose exec php php bin/console card:dump


## vendor-install: Install PHP dependencies via Composer inside the php container
vendor-install: ## Install PHP dependencies via Composer inside the php container
	docker compose exec php composer install --no-interaction

## deck-index: Derive every deck's playbook, then compile each one's index against the interaction index
# Two commands on purpose (ADR 0168, E2-9): rebuilding the interaction index must recompile every deck index
# without re-deriving a playbook. Needs `make db` and the interaction index 1.3 (`riftbound:index:build`).
# Not in `make db`: the output is a tracked file, not a table — a second pass must leave no diff.
deck-index: ## Derive the playbooks, then write Resources/Decks/{slug}.index.json (ARGS=--dry-run for the index only)
	docker compose exec php php bin/console riftbound:playbook:derive
	docker compose exec php php bin/console riftbound:deck-index:build $(ARGS)

## deck-index-check: the guard — recompile every deck index and fail on a diff with the tracked files (task E2/5.1)
# The form of `rules-check` applied to the deck index (ADR 0168, E2-9): `--check` compiles in memory, compares with
# `Resources/Decks/{slug}.index.json` EXCLUDING `compiledAt` (the date is not content), writes nothing, and exits 1
# naming the deck and what moved — the playbook fingerprint, the classification version, or the content alone.
# Riftbound's own (ADR 0064): it lives here next to `deck-index`, and `rules-check` calls it only without `GAME=`.
# It needs the php container, the interaction index 1.3 and the database; without them it SAYS that nothing was
# checked and exits 0 — those are untracked artefacts a fresh clone lacks, not a diff.
deck-index-check: ## Recompile every deck index and fail on a diff with the tracked files (compiledAt excluded)
	@if ! docker compose ps --status running --services 2>/dev/null | grep -qx php; then \
		echo "deck-index-check : RIEN N'EST VÉRIFIÉ — le conteneur php ne tourne pas (make start)."; \
	else \
		docker compose exec php php bin/console riftbound:deck-index:build --check $(ARGS); \
	fi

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
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):game:create --no-images
# Le règlement du jeu de travail, et lui seul — les deux autres jeux n'ont pas de code écrit
# contre eux, et leurs 3 654 règles n'ajouteraient que du temps de reconstruction. Il est ici
# parce qu'un écran affiche désormais ce compteur : sans règlement en base, la garde
# correspondante se saute au lieu de garder.
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):rules:import
# Les personnalités d'IA : un `behaviour` `best_score:{profil}` n'est offert que si la base porte
# ses poids, donc sans cette ligne les tests du profil qui NOTE se sauteraient au lieu de garder.
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):ai:profiles:import
# Le corpus Cyberpunk (cyberpunk E1/1.1) : sans requête, ses tests d'import le relisent en base.
	docker compose exec -e APP_ENV=test php php bin/console cyberpunk:game:create --no-images
# Ses listes de decks (cyberpunk E4/4.1), après les cartes qu'elles nomment : le deck de référence et sa checklist.
	docker compose exec -e APP_ENV=test php php bin/console cyberpunk:decks:import
# Ses CardAst (cyberpunk E8/1.6) : une partie lit les capacités d'une carte de son artefact, jamais recompilé en partie.
	docker compose exec -e APP_ENV=test php php bin/console cyberpunk:ast:generate
# Son règlement (cyberpunk E0/4.1), après le jeu auquel ses règles se rattachent.
	docker compose exec -e APP_ENV=test php php bin/console cyberpunk:rules:import

# ---- La base de l'e2e -------------------------------------------------------------------------
#
# Playwright a sa PROPRE base et son PROPRE serveur depuis le 2026-08-16 au soir, et le coût qui
# l'a décidé est mesuré : un passage complet de `make js-e2e` écrit **11 parties, 628 snapshots,
# 119 décisions et 22 sièges** — dont une seule CPU contre CPU qui en porte ~460 à elle seule — et
# tout ça atterrissait dans la base de DÉVELOPPEMENT, celle où Raulnet joue. Chaque tranche de la
# task-19 en ajoute. Le ⚖️ de la task-17 (« gardées, étiquetées, aucune seconde base ») disait
# « à reconsidérer sur un coût mesuré, jamais d'avance » : il l'est, et c'est l'amendement daté de
# `docs/tasks/task-17-conteneur-js-playwright.md`.
#
# Ni conteneur ni Postgres de plus : la MÊME instance, le MÊME utilisateur, une autre base — et un
# second `php -S` dans le conteneur `php` existant (`make e2e-server`). Tout le câblage tient dans
# ces deux variables, et un `DATABASE_URL` passé par `-e` à chaque commande.
E2E_DB ?= black_wall_tcg_e2e
E2E_PORT ?= 8001
# Le serveur à plusieurs processus de `js-e2e-onepiece` (task-241), même base, et son nombre de workers.
E2E_PARALLEL_PORT ?= 8002
WORKERS ?= 4
# Le budget de `mcts` au plateau sur les seuls serveurs Playwright (cyberpunk E15/4.2) : des recherches de quelques
# millisecondes, sans toucher à `native_config.json` ni au service. Vide, le budget du service (la mesure du délai).
E2E_SEARCH_PLAYOUTS ?= 12
E2E_ONEPIECE_FILES ?= session-onepiece- session-new-onepiece
E2E_CYBERPUNK_FILES ?= session-cyberpunk- session-new-cyberpunk
# Les guillemets sont OBLIGATOIRES partout où elle est passée : le `&` de la chaîne de connexion
# mettrait sinon la commande en arrière-plan du shell de `make`.
E2E_DATABASE_URL ?= postgresql://black_wall_tcg:black_wall_tcg@database:5432/$(E2E_DB)?serverVersion=16&charset=utf8

## db-e2e: Rebuild the database the Playwright suite plays against
# Les mêmes cinq premières étapes que `db-test`, pour les mêmes raisons (reconstruction complète
# plutôt qu'incrémentale, schéma par les migrations, comptes des fixtures, corpus, règlement), plus
# une SIXIÈME que `db-test` n'a pas : `decks:import`. C'est la seule différence de contenu entre
# les deux bases et elle est structurelle — les tests PHP créent les decks dont ils ont besoin,
# l'e2e monte ses parties depuis des listes RÉELLES résolues par leur nom (`tests/js/e2e/_game.js`,
# `Lux Proving Grounds` / `Zed Champion Deck`), et il n'y a pas de porte de service pour les
# fabriquer : ce dossier n'a aucun accès à la base, ce qui est le point.
#
# **`APP_ENV=dev` et surtout PAS `APP_ENV=test`**, et la raison décide plutôt qu'elle n'accompagne :
# `config/packages/framework.yaml` met le stockage de session en `session.storage.factory.mock_file`
# sous `when@test`, donc un vrai navigateur ne garderait pas sa connexion — `auth.setup.js` pose un
# cookie de session Symfony et tout le bloc « session » est derrière l'authentification depuis le
# 2026-08-16. Le serveur de l'e2e tourne en `dev` pour cette raison ; sa base est donc reconstruite
# dans le même environnement, sans quoi le suffixe `_test` de `doctrine.yaml` viserait une
# troisième base.
#
# Le `DATABASE_URL` de chaque ligne est ce qui rend la cible SÛRE : sans lui, ces commandes
# viseraient `black_wall_tcg`, la base de Raulnet. Il est répété plutôt que factorisé dans un
# `export` — une variable d'environnement de `make` qui fuirait vers une autre cible serait
# exactement le genre d'accident que ce fichier ne doit pas rendre possible.
#
# **La première ligne est un REFUS et pas une politesse** : c'est la seule cible du fichier qui
# `drop` une base sans que son nom soit écrit dans la commande, et `E2E_DB` est surchargeable
# (`?=`). Un `make db-e2e E2E_DB=black_wall_tcg`, ou la même chose héritée de l'environnement,
# détruirait la base de dev en une seconde et sans rien demander. Le garde coûte une ligne et
# retire le seul geste de ce dépôt qu'on ne pourrait pas défaire.
db-e2e: e2e-campaign-worker-stop ## Rebuild the e2e database (schema + fixtures + cards + rules + DECK LISTS)
	@test "$(E2E_DB)" != "black_wall_tcg" || { echo "REFUS : db-e2e viserait la base de DEV (E2E_DB=$(E2E_DB))."; exit 1; }
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console hautelook:fixtures:load --no-interaction
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):game:create --no-images
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):rules:import
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):decks:import
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):ai:profiles:import
# Le corpus One Piece, pour le parcours de son constructeur (`deck-build-onepiece.spec.js`, one-piece E2/5.2) :
# `onepiece:game:create --no-images` ne télécharge aucune image (le parcours n'en lit aucune). Mesuré : 2,8 s.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console onepiece:game:create --no-images
# Ses listes de decks, pour le parcours de création d'une partie One Piece (`session-new-onepiece.spec.js`, E6/4.1).
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console onepiece:decks:import
# Le corpus Cyberpunk (cyberpunk E1/1.1), sans requête : `/cards` le montre par le chemin commun.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console cyberpunk:game:create --no-images
# Ses listes de decks (cyberpunk E4/4.1), après les cartes qu'elles nomment.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console cyberpunk:decks:import
# Ses CardAst (cyberpunk E8/1.6), que ses parties et ses parties de fixture lisent : sans base, fichiers ignorés.
	docker compose exec -T php php bin/console cyberpunk:ast:generate
# Son règlement (cyberpunk E0/4.1) : `/rules` le sert par le chemin commun.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console cyberpunk:rules:import
# Une HUITIÈME étape, et la seule qui joue une partie : les plateaux pré-montés de la task-22.
# Elle est ici et pas dans `js-e2e` pour la raison qui met les listes de decks ici — les parcours
# la CONSOMMENT, ils ne la produisent pas. Chaque état est un snapshot que le moteur a écrit en
# jouant (`app:e2e:stage`), donc c'est bien une partie de plus dans cette base, jouée une fois pour
# que les parcours n'aient pas à la rejouer chacun. Mesuré : 0,6 s pour le scénario témoin, contre
# 28 à 36 s que chaque parcours de runes paie aujourd'hui pour atteindre le même endroit.
#
# **Elle demande les artefacts CardAst sur le disque**, et c'est une dépendance nouvelle de cette
# cible : un siège CPU joue le profil `deck_plan`, qui lit le playbook du deck PUIS vérifie que la
# liste porte réellement la chaîne nommée — ce qui traverse `InteractionIndex.json` et les artefacts,
# tous deux générés et non versionnés. Sur un clone frais il faut donc `make ast-generate` (et
# `riftbound:index:build`) avant. Ce n'est pas une exigence de la task-22 : c'est celle de tout
# siège CPU, que cette étape rend simplement visible à la reconstruction plutôt qu'au premier tour
# d'une partie.
#
# **`--no-debug`, et c'est une mesure de la task-172** : le mode debug garde chaque requête et chaque
# ligne de journal en mémoire (`riftbound:game:measure` `#memoire`), et onze scénarios — dont un de 316
# pas — ont épuisé les 512 Mo du conteneur au dixième. Sans debug, la même base se monte entière.
#
# **`memory_limit=1G`, et c'est une mesure de la task-173** : seize scénarios, même sans debug, ont
# épuisé les 512 Mo de PHP au quinzième — la mémoire croît avec le nombre de parties montées dans le
# même processus. La borne est celle du processus, jamais un scénario raccourci.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php -d memory_limit=1G bin/console app:e2e:stage --no-debug
# Les parties de fixture (task-242, ADR 0492, 0494, 0505) : chaque partie ENREGISTRÉE dans le dépôt est recopiée par la
# porte de son jeu, une copie par worker (`E2E_FIXTURE_COPIES`, `WORKERS` par défaut), et rien n'est joué ;
# `var/e2e-fixtures.json` dit quelle copie revient à quel worker.
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console app:e2e:fixture:load --copies=$(E2E_FIXTURE_COPIES)

## e2e-stage: Play the pre-staged boards again, without rebuilding the database
# Pour AJOUTER un scénario sans repayer les 7,6 s de `db-e2e` : la commande saute ceux qui sont
# déjà montés et ne monte que le nouveau. Elle ne sert pas à REJOUER un scénario modifié — une
# partie jouée ne se rejoue pas par-dessus, et le refus renvoie ici à `db-e2e`, qui est le geste
# explicite qui repart d'une base neuve.
#
# `ARGS=--scenario=main-phase-runes` pour n'en viser qu'un.
e2e-stage: ## Stage the e2e scenarios into the e2e database (skips those already played)
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php -d memory_limit=1G bin/console app:e2e:stage --no-debug $(ARGS)

## e2e-fixtures: Play the declared e2e fixture games again and rewrite their record (task-242)
# Les parties Cyberpunk s'y jouent sur le service `engine` (défaut de `.env`, E12/5.1) : `make start` d'abord.
# Une partie de fixture (`tests/js/e2e/fixtures/{slug}.json`) se CRÉE sous `APP_ENV=test` (ADR 0495, 0498), sur une
# base à elle — `black_wall_tcg_fixture` (le suffixe `_test` de `when@test` en fait `black_wall_tcg_fixture_test`) :
# celle des tests PHP n'a ni le corpus One Piece ni ses listes, et ses tests créent le jeu eux-mêmes. La base est
# reconstruite à chaque passage. `SLUG=` n'en rejoue qu'une ; un point qui ne tient plus arrête la commande.
E2E_FIXTURE_DATABASE_URL ?= postgresql://black_wall_tcg:black_wall_tcg@database:5432/black_wall_tcg_fixture?serverVersion=16&charset=utf8
E2E_FIXTURE_COPIES ?= $(WORKERS)
e2e-fixtures: ## Record the e2e fixture games (SLUG=one-slug), on their own test database
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console doctrine:database:create --no-interaction
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console doctrine:migrations:migrate --no-interaction -q
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console hautelook:fixtures:load --no-interaction -q
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console onepiece:game:create --no-images
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console onepiece:decks:import
# Le corpus et les listes de Cyberpunk (cyberpunk E8/4.5), sans requête : ses fixtures se jouent sur `gig control GGY`.
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console cyberpunk:game:create --no-images
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php bin/console cyberpunk:decks:import
	docker compose exec -T -e APP_ENV=test -e DATABASE_URL="$(E2E_FIXTURE_DATABASE_URL)" php php -d memory_limit=1G bin/console app:e2e:fixture:record --no-debug --revision=$(shell git rev-parse --short HEAD) $(if $(SLUG),--fixture=$(SLUG))

## test: Run the PHPUnit suite
# `APP_ENV=test` est passé explicitement et ce n'est pas redondant : le conteneur php
# exporte `APP_ENV=dev`, qui l'emporte sur le `force="true"` de `phpunit.dist.xml`. Sans
# lui, les tests fonctionnels meurent sur « framework.test is not set to true », une erreur
# qui ne nomme rien de tout cela. Les tests unitaires, eux, s'en moquent — d'où le fait que
# personne ne l'a vu avant le premier `WebTestCase`.
#
# `SUITE=` ne lance qu'un DOMAINE (`phpunit.dist.xml` en découpe quatre par répertoire) : de quoi
# reboucler en quelques secondes sur ce qu'une tranche touche, au lieu de payer les ~1 470 tests à
# chaque itération. Ça ne remplace jamais le passage complet — `make test` seul lance toutes les
# suites, et c'est lui qui fait foi avant tout merge. Le garde du découpage est
# `make test-suites-check` : un fichier dans zéro suite cesserait de tourner en silence.
#
# Le cache de test est RÉCHAUFFÉ avant PHPUnit, et c'est une mesure (2026-11-13) : sur un cache froid — le premier
# passage après un merge qui change le code — le conteneur se compile DANS le processus de la suite, et la mémoire
# qu'il y laisse fait tomber `ResponseAuditPlayedSessionTest` sur la limite de 512 Mo vers le 700e test de `engine`.
# Reproduit en vidant `var/cache/test` ; la relance, cache chaud, passait. Le réchauffage compile dans un processus
# à part, qui rend sa mémoire avant que la suite ne parte.
#
# SANS `SUITE=` ni `ARGS=`, les quatre suites de `TEST_SUITES` passent l'une après l'autre, UN PROCESSUS PHPUNIT
# CHACUNE (ADR 0833) : un seul processus pour les 11 982 tests épuisait 512 Mo au 708e par accumulation, aucun test
# ne dépassant seul (task-243). Une suite rouge n'arrête pas les suivantes ; chaque sortie est copiée dans
# `var/test/{suite}.log`, d'où se lit la ligne de bilan imprimée à la fin, et la sortie de la cible est non nulle si
# une suite l'est. Le statut de PHPUnit passe par un fichier parce que `sh` n'a pas `pipefail`. Le cache n'est
# réchauffé qu'une fois. `SUITE=` et `ARGS=` lancent un seul processus, comme avant.
test: ## Run the four PHPUnit suites, one process each (SUITE=engine|cardast|deck|core or ARGS= for one run)
	docker compose exec -T -e APP_ENV=test php php bin/console cache:warmup
ifeq ($(strip $(SUITE)$(ARGS)),)
	@mkdir -p var/test; status=0; \
	for s in $(TEST_SUITES); do \
		echo ""; echo "=== make test : suite $$s ==="; \
		{ docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit --testsuite $$s; \
			echo $$? > var/test/$$s.status; } | tee var/test/$$s.log; \
		[ "$$(cat var/test/$$s.status)" = 0 ] || status=1; \
	done; \
	echo ""; echo "=== make test : bilan par suite ==="; \
	for s in $(TEST_SUITES); do \
		rc=$$(cat var/test/$$s.status); \
		line=$$(sed 's/\x1b\[[0-9;]*m//g' var/test/$$s.log | tr -d '\r' | grep -E '^(OK \(|Tests: )' | tail -1); \
		[ -n "$$line" ] || line="interrompue avant son bilan : voir var/test/$$s.log"; \
		if [ "$$rc" = 0 ]; then verdict=vert; else verdict="ROUGE (sortie $$rc)"; fi; \
		printf '  %-8s %-18s %s\n' "$$s" "$$verdict" "$$line"; \
	done; \
	exit $$status
else
	docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit $(if $(SUITE),--testsuite $(SUITE)) $(ARGS)
endif

## test-memory: Run the PHPUnit suite with the memory recorder on, one CSV line per test class
# L'extension `tests/Support/PhpUnit/MemoryRecorderExtension.php` est inscrite dans `phpunit.dist.xml` et INERTE
# tant que `TEST_MEMORY_REPORT` n'est pas posée : c'est cette cible qui la pose, et `make test` ne la pose jamais.
# Le relevé est `var/test-memory/{suite}.csv` (`all` sans `SUITE=`) — task-240. `MEMORY_LIMIT=` relève la limite
# de CE passage seul (`-d memory_limit=…`), pour qu'un relevé aille au bout d'une suite qui la dépasse ;
# `docker/php/conf.d/memory-limit.ini` n'est pas touché (ADR 0459).
test-memory: ## Measure the memory each test class retains (SUITE=, MEMORY_LIMIT= for this pass only)
	docker compose exec -T -e APP_ENV=test php php bin/console cache:warmup
	docker compose exec -T -e APP_ENV=test -e TEST_MEMORY_REPORT=var/test-memory/$(or $(SUITE),all).csv php \
		php $(if $(MEMORY_LIMIT),-d memory_limit=$(MEMORY_LIMIT)) ./vendor/bin/phpunit \
		$(if $(SUITE),--testsuite $(SUITE)) $(ARGS)

# Le seul contrôle qui rende le découpage sûr, et il ne vérifie qu'une chose : la somme des tests
# des quatre suites est le total. Un fichier oublié par la carte fait une somme trop PETITE (il ne
# tourne plus qu'au passage complet, donc on ne le voit plus rougir en travaillant), un fichier
# ramassé deux fois une somme trop GRANDE. Aucune annotation à relire : on compte, on compare.
test-suites-check: ## Check every test file sits in exactly one testsuite
	@docker compose exec -T -e APP_ENV=test php sh -c '\
		total=$$(php ./vendor/bin/phpunit --list-tests | grep -c "^ - "); \
		if [ "$$total" -eq 0 ]; then \
			echo "ECHEC : PHPUnit a listé zéro test — configuration illisible ?"; \
			php ./vendor/bin/phpunit --list-tests | head -20; \
			exit 1; \
		fi; \
		sum=0; \
		for s in $(TEST_SUITES); do \
			n=$$(php ./vendor/bin/phpunit --list-tests --testsuite $$s | grep -c "^ - "); \
			printf "  %-10s %5d\n" "$$s" "$$n"; \
			sum=$$((sum + n)); \
		done; \
		printf "  %-10s %5d\n" "somme" "$$sum"; \
		printf "  %-10s %5d\n" "total" "$$total"; \
		if [ "$$sum" -ne "$$total" ]; then \
			echo "ECHEC : somme des suites ($$sum) != total ($$total)."; \
			echo "        somme < total : un fichier de test manque à TOUTES les suites."; \
			echo "        somme > total : un fichier de test est dans DEUX suites."; \
			echo "        Corriger la carte des <testsuite> de phpunit.dist.xml."; \
			exit 1; \
		fi; \
		echo "OK : chaque test est dans exactement une suite."'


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

## e2e-server: Start the second PHP server — the one the Playwright suite plays against
# Le MÊME conteneur `php`, le MÊME code, un autre port et une autre base. Pas de service de plus
# dans le compose : ce serait une seconde façon de servir ce projet (ce que l'« Écarté nommément »
# de la task-17 refusait déjà d'improviser), alors qu'un second `php -S` dans le conteneur qui
# tourne déjà n'est qu'un second processus.
#
# **Le port 8001 n'est PAS publié sur l'hôte**, et c'est voulu : seul le réseau compose l'atteint,
# donc `http://php:8001` depuis le conteneur `node` et rien depuis un navigateur. Il n'y a rien à y
# regarder à la main — c'est le serveur d'une suite de tests, pas un second site.
#
# `APP_ENV=dev` (hérité du conteneur, non surchargé) : `when@test` mettrait la session en
# `mock_file` et le navigateur perdrait sa connexion à chaque requête. La raison complète est sur
# `db-e2e`, qui reconstruit sa base dans le même environnement pour la même raison.
#
# **Idempotente par le PORT et non par un fichier de PID** : ce qu'on veut savoir est « quelque
# chose écoute-t-il ? », pas « ai-je noté un démarrage quelque part ». Un pidfile périmé répondrait
# oui sur un serveur mort. Le test est le `/dev/tcp` de bash — l'image n'a ni `pgrep` ni `nc`, et
# `curl` répondrait à une autre question (« sert-il une page ? »), qui demande un code de statut à
# interpréter là où l'ouverture de la socket suffit.
#
# Il meurt avec le conteneur : `make stop` puis `make start` le laissent éteint, et `make js-e2e`
# le rallume. `make e2e-server-stop` l'arrête sans toucher au serveur de dev.
e2e-server: ## Start (idempotently) the PHP server on port 8001, backed by the e2e database
	@docker compose exec -T php bash -c 'exec 3<>/dev/tcp/127.0.0.1/$(E2E_PORT)' >/dev/null 2>&1 \
		&& echo "e2e-server : déjà à l'écoute sur $(E2E_PORT), rien à relancer" \
		|| ( \
			docker compose exec -d -e DATABASE_URL="$(E2E_DATABASE_URL)" -e CYBERPUNK_E2E_PLAYOUTS=$(E2E_SEARCH_PLAYOUTS) \
				php php -S 0.0.0.0:$(E2E_PORT) -t public \
			&& docker compose exec -T php bash -c 'for i in $$(seq 1 60); do (exec 3<>/dev/tcp/127.0.0.1/$(E2E_PORT)) >/dev/null 2>&1 && exit 0; sleep 0.25; done; exit 1' \
			&& echo "e2e-server : démarré sur $(E2E_PORT), base $(E2E_DB)" \
		)

## e2e-server-stop: Stop the port-8001 server, leaving the dev server on 8000 alone
# Par un balayage de `/proc` et non par `pkill`, absent de l'image. Le motif porte le PORT, donc il
# ne peut pas atteindre le serveur de dev — c'est ce qui rend la cible sûre à taper sans réfléchir.
#
# **Le `continue` sur soi-même n'est pas une précaution, c'est un correctif** : le shell qui balaie
# porte le motif recherché DANS SA PROPRE ligne de commande, donc il se trouvait et se tuait —
# la cible faisait bien son travail puis sortait en 143 (SIGTERM), ce qui se lit comme un échec.
# Les autres processus nés pendant la boucle (`tr`, `grep`) ne sont pas concernés : le glob est
# développé une fois, avant qu'ils existent.
e2e-server-stop: ## Stop the e2e PHP server (port 8001) without touching the dev one
	@docker compose exec -T php bash -c 'n=0; me=$$$$; for p in /proc/[0-9]*/cmdline; do pid=$${p#/proc/}; pid=$${pid%/cmdline}; [ "$$pid" = "$$me" ] && continue; tr "\0" " " < "$$p" 2>/dev/null | grep -q "0.0.0.0:$(E2E_PORT)" && { kill "$$pid" 2>/dev/null; n=$$((n+1)); }; done; echo "e2e-server : $$n processus arrêtés"'

## e2e-campaign-worker: Start the process that plays the campaigns the e2e launches (cyberpunk E14/5.1)
# Le service `worker` ne lit que la base de dev : celle de l'e2e demande le sien, que le conteneur `node` ne peut pas
# démarrer lui-même. Il ne vit que le temps d'une suite, dans le conteneur `php` : relancé à chaque passage, pour jouer le
# code du moment, il s'arrête seul au bout de quatre heures : la suite entière en a pris près de deux, et les campagnes
# passent parmi les derniers fichiers. Le balayage est celui de `e2e-server-stop` ; il ne voit que les
# processus de ce conteneur, jamais ceux de `worker`.
e2e-campaign-worker: e2e-campaign-worker-stop ## Start the campaign worker of the e2e database, for four hours, replacing the previous one
	@docker compose exec -d -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console messenger:consume simulations --time-limit=14400
	@echo "e2e-campaign-worker : démarré pour quatre heures, base $(E2E_DB)"

## e2e-campaign-worker-stop: Stop that process, and wait up to ten seconds for it to be gone
# Il tient une connexion à la base e2e, que `db-e2e` ne peut pas supprimer tant qu'elle est ouverte. Il s'arrête aussitôt, une
# campagne en cours comprise : sans l'extension `pcntl`, PHP n'attend pas sa fin.
e2e-campaign-worker-stop: ## Stop the campaign worker of the e2e database
	@docker compose exec -T php bash -c 'me=$$$$; for p in /proc/[0-9]*/cmdline; do pid=$${p#/proc/}; pid=$${pid%/cmdline}; [ "$$pid" = "$$me" ] && continue; tr "\0" " " < "$$p" 2>/dev/null | grep -q "messenger:consume simulations --time-limit" || continue; kill "$$pid" 2>/dev/null; for i in $$(seq 1 40); do [ -d "/proc/$$pid" ] || break; sleep 0.25; done; done; true'

## js-e2e: Playwright, against the e2e server and the e2e database
# **Il ne touche plus la base de dev** (2026-08-16 au soir) : il vise `http://php:8001`
# (`E2E_BASE_URL` du service `node`), servi par `make e2e-server` contre `$(E2E_DB)`. Il demande
# donc le stack démarré (`make start`) **et `make db-e2e` une fois** — ses comptes
# (`fixtures/user.yaml`), son corpus, son règlement et ses listes de decks.
#
# **Il ne reconstruit PAS la base à chaque passage**, et c'est le même arbitrage que `db-test` :
# `db-e2e` mesure 7,6 s, dont l'essentiel est le corpus et les listes, contre une suite qui en met
# ~600 — mais surtout, une reconstruction automatique ferait de `make js-e2e ARGS=un-fichier` un
# geste qui efface. Aucune spécification ne dépend d'une base vide : chacune monte SA partie par
# `POST /api/sessions` et la relit par son identifiant, donc les parties accumulées ne sont vues
# par personne. Le jour où l'une en dépendrait, c'est elle qu'il faudrait corriger — un parcours qui
# lit une partie qu'il n'a pas créée lirait déjà la partie d'un autre PARCOURS.
#
# **Sauf une famille, nommée depuis la task-22** : les parties `e2e:stage:`, produites par `db-e2e`
# et FAITES pour être lues. C'est le pendant exact des listes de decks que `db-e2e` importe déjà
# pour que les parcours les résolvent par leur nom — une donnée que la reconstruction pose et que
# les parcours consomment, jamais une partie qu'un parcours voisin aurait laissée derrière lui. La
# différence tient en une phrase : celles-là ont un NOM (`var/e2e-stage.json`), et un parcours qui
# reprend un état nommé sait ce qu'il reprend.
#
# Le ⚖️ de la task-17 tient donc entier, dans une base où il ne coûte rien : les parties sont
# **gardées et étiquetées** `e2e:`, aucun `DELETE`, aucun élagage de snapshots. Ce qui a changé est
# OÙ elles s'accumulent, jamais qu'elles survivent.
#
# `ARGS=` est un passe-plat comme sur `make test` : `make js-e2e ARGS=e2e/deck-graph.spec.js`,
# ou `ARGS=--headed` si un navigateur est atteignable.
#
# **Il EXCLUT le parcours long depuis le 2026-08-21** (décision Raulnet, sur un coût constaté :
# 13,7 min la suite entière, dont 8,5 pour la seule partie complète — « on ne devrait pas avoir à
# lancer une partie complète à chaque modif »). C'est un amendement au ⚖️ n°1 de la task-22, daté
# comme l'amendement de la task-17 l'avait été, et le même découpage que `make test SUITE=` contre
# `make test` : cette cible est le geste de BOUCLE, `js-e2e-full` est le SIGNAL avant merge. Ce que
# ça coûte est dit : « js-e2e vert » ne prouve plus qu'une partie se TERMINE dans un navigateur —
# seul le `full` le prouve encore, et c'est lui qui fait foi à chaque recette de tranche. Le filtre
# lit le tag `@long` dans le TITRE du test (`session-skeleton.spec.js`), seul endroit que
# `--grep-invert` sache lire.
js-e2e: e2e-server e2e-campaign-worker ## Playwright without the full-game parcours — the everyday loop (needs `make start` + `make db-e2e`)
	$(JS_RUN) npx playwright test --grep-invert "@long" $(ARGS)

## js-e2e-full: The WHOLE Playwright suite, full-game parcours included — the pre-merge signal
# La seule cible qui prouve encore qu'une partie se termine dans un navigateur. `ARGS=` passe-plat.
js-e2e-full: e2e-server e2e-campaign-worker ## Run the whole Playwright suite, @long included (the pre-merge signal)
	$(JS_RUN) npx playwright test $(ARGS)

## js-e2e-onepiece: The One Piece board parcours, WORKERS at a time (4 by default) — task-241
# Les fichiers `session-onepiece-*.spec.js` et `session-new-onepiece.spec.js`, pris par MOTIF (un fichier
# ajouté y entre sans qu'on l'écrive ici), joués à `WORKERS` workers Playwright contre un `php -S` à autant
# de processus (`PHP_CLI_SERVER_WORKERS`) sur `E2E_PARALLEL_PORT`, devant la MÊME base e2e : un second
# processus du même serveur, pas une seconde façon de servir le projet. Chaque scénario One Piece monte sa
# partie neuve et ne relit qu'elle — vérifié fichier par fichier dans la task-241, qui dit aussi ce qui
# reste en série : Riftbound (ses plateaux pré-montés se reprennent par retour arrière), et
# `deck-build-onepiece.spec.js` (il suit le jeu mémorisé dans la session de connexion, que tous partagent).
# Un scénario qui part d'une partie de fixture (task-242) prend la copie de SON worker (`_fixture.js`) : `db-e2e`
# en écrit `E2E_FIXTURE_COPIES` (= `WORKERS`) ; un `WORKERS` plus grand demande un `db-e2e` refait au même nombre.
#
# Le serveur est REDÉMARRÉ à chaque passage, et non idempotent comme `e2e-server` : son nombre de
# processus se fixe au démarrage, donc un serveur resté d'un passage à 8 servirait un `WORKERS=4` à 8.
# `js-e2e` et `js-e2e-full` n'en sont pas touchés : ils restent en série sur `E2E_PORT`.
# Les traces et captures d'échec vont sous `var/e2e-parallel/`, pas dans `tests/js/test-results/`.
# Les fichiers se règlent par `E2E_ONEPIECE_FILES` (des motifs que Playwright joint par OU, donc un fichier passé
# dans `ARGS=` s'AJOUTERAIT au lot au lieu de le restreindre) ; `ARGS=` passe-plat pour le reste :
# `make js-e2e-onepiece E2E_ONEPIECE_FILES=session-onepiece-values WORKERS=1 ARGS=--headed`.
js-e2e-onepiece: ## Run the One Piece board parcours in parallel (WORKERS=4 by default; needs `make start` + `make db-e2e`)
	@$(MAKE) --no-print-directory e2e-server-stop E2E_PORT=$(E2E_PARALLEL_PORT)
	@docker compose exec -d -e DATABASE_URL="$(E2E_DATABASE_URL)" -e PHP_CLI_SERVER_WORKERS=$(WORKERS) \
		php php -S 0.0.0.0:$(E2E_PARALLEL_PORT) -t public
	@docker compose exec -T php bash -c 'for i in $$(seq 1 60); do (exec 3<>/dev/tcp/127.0.0.1/$(E2E_PARALLEL_PORT)) >/dev/null 2>&1 && exit 0; sleep 0.25; done; exit 1' \
		&& echo "e2e-server : démarré sur $(E2E_PARALLEL_PORT), $(WORKERS) processus, base $(E2E_DB)"
	HOST_UID=$(JS_UID) HOST_GID=$(JS_GID) docker compose run --rm -e E2E_BASE_URL=http://php:$(E2E_PARALLEL_PORT) node \
		npx playwright test --workers=$(WORKERS) --output=/app/var/e2e-parallel/test-results \
		$(E2E_ONEPIECE_FILES) $(ARGS)

## js-e2e-cyberpunk: The Cyberpunk board parcours, WORKERS at a time (4 by default) — cyberpunk E9/3.1, ADR 0665
# La forme de `js-e2e-onepiece` sans en partager une ligne (ADR 0064) : les fichiers `session-cyberpunk-*.spec.js` et
# l'écran de création `session-new-cyberpunk.spec.js` (E9/3.2), pris
# par MOTIF, joués à `WORKERS` workers contre un `php -S` à autant de processus sur `E2E_PARALLEL_PORT`, devant la MÊME
# base e2e. Chaque scénario part d'un point d'une partie de fixture, la copie de SON worker (`_cyberpunk-fixture.js`) :
# `db-e2e` en écrit `E2E_FIXTURE_COPIES` (= `WORKERS`). Le serveur est redémarré à chaque passage, comme pour One Piece.
# `make js-e2e-cyberpunk E2E_CYBERPUNK_FILES=session-cyberpunk-board WORKERS=1 ARGS=--headed`. Les captures des fiches
# ne s'écrivent dans `docs/` que sur demande : `make js-e2e-cyberpunk CP_CAPTURES=1` (E9/5.2).
# Les parties se jouent sur le service `engine`, qui doit tourner.
js-e2e-cyberpunk: ## Run the Cyberpunk board parcours in parallel (WORKERS=4 by default; needs `make start` + `make db-e2e`)
	@$(MAKE) --no-print-directory e2e-server-stop E2E_PORT=$(E2E_PARALLEL_PORT)
	@docker compose exec -d -e DATABASE_URL="$(E2E_DATABASE_URL)" -e PHP_CLI_SERVER_WORKERS=$(WORKERS) \
		-e CYBERPUNK_E2E_PLAYOUTS=$(E2E_SEARCH_PLAYOUTS) \
		php php -S 0.0.0.0:$(E2E_PARALLEL_PORT) -t public
	@docker compose exec -T php bash -c 'for i in $$(seq 1 60); do (exec 3<>/dev/tcp/127.0.0.1/$(E2E_PARALLEL_PORT)) >/dev/null 2>&1 && exit 0; sleep 0.25; done; exit 1' \
		&& echo "e2e-server : démarré sur $(E2E_PARALLEL_PORT), $(WORKERS) processus, base $(E2E_DB)"
	HOST_UID=$(JS_UID) HOST_GID=$(JS_GID) docker compose run --rm -e E2E_BASE_URL=http://php:$(E2E_PARALLEL_PORT) \
		$(if $(CP_CAPTURES),-e CP_CAPTURES=$(CP_CAPTURES)) $(if $(CP_RIVAL),-e CP_RIVAL=$(CP_RIVAL)) \
		$(if $(CP_SEED),-e CP_SEED=$(CP_SEED)) node \
		npx playwright test --workers=$(WORKERS) --output=/app/var/e2e-parallel/test-results \
		$(E2E_CYBERPUNK_FILES) $(ARGS)

## cyberpunk-board-delay: How long the player waits for each decision of `mcts`, over one whole game on the board (cyberpunk E15/4.2)
# La partie entière de `session-cyberpunk-full-game.spec.js`, jouée à l'écran contre `mcts` au budget du SERVICE (celui de
# `native_config.json`, rien n'est remplacé), une décision à la fois ; ses dernières lignes disent la médiane et la plus lente.
# `SEED=` change de partie. Environ cinq minutes à 1 000 tirages ; comme les parcours, `make db-e2e` et `engine` démarré.
cyberpunk-board-delay: ## Measure the delay of each `mcts` decision over a whole game played on the board (SEED=16)
	@$(MAKE) --no-print-directory js-e2e-cyberpunk WORKERS=1 E2E_SEARCH_PLAYOUTS= CP_RIVAL=mcts CP_SEED=$(or $(SEED),16) \
		E2E_CYBERPUNK_FILES=session-cyberpunk-full-game

## js: The two cheap JS stages — syntax then unit tests
js: js-check js-test ## Syntax-check and unit-test the JS, without a browser
