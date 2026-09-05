.DEFAULT_GOAL := help

.PHONY: help start stop db db-reset db-diff db-update docker-logs game-create card-thumbnails rules-import rules-import-all rules-index rules-check rules-diff rules-impact rules-convert decks-import test test-suites-check db-test db-e2e e2e-stage vendor-install load-fixtures ast-report ast-gaps ast-generate deck-remeasure deck-baseline deck-position kpi-coverage effects-coverage mechanics-backlog game-measure game-simulate ai-optimize keywords-discover keywords-long-forms js js-install js-check js-test js-e2e js-e2e-full e2e-server e2e-server-stop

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
# Magic is a rulebook-only plugin: no `{game}:game:create`, so its import creates the `game`
# row itself. Cyberpunk WAS the second one until 2026-09-03: its two Core Rules documents (an
# unofficial restatement, EN + FR, index-for-index identical) were replaced by the official
# Comprehensive Rules, whose numbering (`1.4.1`, `## 01 GAME OVERVIEW`) the numbered-markdown
# parser does not read — measured: `cyberpunk:rules:import --dry-run` creates 0 rules and
# removes 560. The plugin is documentation only (`.agent/plugin.md`, « Règlement seul »), so
# it is NOT imported here (decision Raulnet, 2026-09-04); the command stays, unwired.
rules-import-all: ## Import the Magic rulebook (the one rulebook-only plugin still imported)
	docker compose exec php php bin/console magic:rules:import

## rules-index: Regenerate the derived files of the rulebook (index + sections + citation census)
#
# ---- Les deux cibles du RÈGLEMENT tournent sur l'HÔTE, et c'est le seul endroit du Makefile
#      qui le fasse ------------------------------------------------------------------------
#
# `tools/rules/*.py` est du Python 3 de la bibliothèque standard : aucune dépendance, aucune
# base, aucun corpus. Le conteneur `php` n'a pas d'interpréteur Python et n'a aucune raison
# d'en avoir un — le règlement est un FICHIER, pas une donnée d'application. Ces deux cibles
# sont donc les seules à ne pas passer par `docker compose exec` ; tout ce qui touche à `src/`
# continue de tourner dans le conteneur, pour la raison écrite sur `make test`.
#
# L'index est DÉRIVÉ : il se régénère, il ne se corrige pas à la main. Son en-tête le dit et
# recopie la commande qui l'a produit, `--title` compris — une commande imprimée qui ne
# reproduirait pas le fichier ferait rougir `--check` chez qui la recopie.
RULEBOOK ?= src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md
RULES_INDEX ?= src/Plugin/Riftbound/document/RULES_INDEX.md
RULES_INDEX_TITLE ?= Index du règlement Riftbound
#
# ---- ELLE ÉCRIT TROIS DÉRIVÉS, et les deux autres ne sont pas des index -----------------
#
# `docs/rules-citations.md` est le RECENSEMENT (task-47) : quel numéro de règle ce dépôt
# cite, où, et de quelle nature. Il est suivi dans git pour la raison de
# `resources/deck-baseline/` — ce qui compte n'est pas son contenu mais qu'il BOUGE : une
# citation vers un numéro inexistant rougit au commit, pas au prochain Set.
#
# `document/sections/` est le règlement DÉCOUPÉ, une section par fichier (task-45, ⚖️ n°1
# rouvert le 2026-08-29). Il ne remplace pas le `grep` par numéro, qui reste le premier accès :
# il BORNE l'accident. Un `Read` du document entier coûte ~35 k tokens à un agent, un fichier de
# section ~700 — et il ouvre la lecture directe quand on connaît le chapitre sans le numéro.
# Le document d'origine ne bouge pas d'un caractère : le parseur PHP continue de lire le fichier
# unique.
#
# Les trois sont sous la même cible parce qu'ils dérivent du MÊME document et se périment
# ensemble : un règlement installé sans régénérer l'un des trois laisse un fichier suivi
# décrire une révision qui n'existe plus.
RULES_CITATIONS ?= docs/rules-citations.md
RULES_SECTIONS ?= src/Plugin/Riftbound/document/sections

context-size: ## Measure tokens per file @-imported by CLAUDE.md (task-62) — a measure, never a threshold
	@python3 tools/docs/context_size.py

check-anchors: ## Verify every chemin.md#ancre reference in the repo resolves (task-62)
	@python3 tools/docs/check_anchors.py

adr-index: ## Regenerate docs/adr/README.md from the ADR files (task-62, never hand-edited)
	@python3 tools/docs/adr_index.py

measures-index: ## Regenerate .agent/mesures.md as an index (task-62, never hand-edited)
	@python3 tools/docs/measures_index.py

rules-index: ## Regenerate the rule index, the sections and the citation census
	@python3 tools/rules/index-rulebook.py $(RULEBOOK) --output $(RULES_INDEX) \
		--title "$(RULES_INDEX_TITLE)" --write
	@python3 tools/rules/split-rulebook.py $(RULEBOOK) --output $(RULES_SECTIONS) --write
	@python3 tools/rules/cite-rulebook.py --rulebook $(RULEBOOK) \
		--output $(RULES_CITATIONS) --write

## rules-check: The five guards — index, sections, census, document shape, and the tests
#
# Cinq questions, et aucune n'est celle des quatre autres :
#   index-rulebook --check     -> l'index correspond-il ENCORE au règlement ? C'est le contrôle
#                                 que l'index d'avant la task-45 n'avait pas : il indexait par
#                                 numéro de LIGNE, donc il se périmait sans aucun signal.
#   split-rulebook --check     -> le découpage par section correspond-il encore ? Il pose DEUX
#                                 questions que les autres ne posent pas : un fichier périmé, et
#                                 un fichier EN TROP — une section retirée du règlement laisse
#                                 derrière elle un fichier qui se lit comme une section courante.
#   normalize-rulebook --check -> le document est-il UNE RÈGLE = UNE LIGNE ? Un règlement coupé
#                                 au saut de page rend des règles tronquées à `grep` comme au
#                                 parseur PHP, et c'est ce que l'index promet qu'un numéro
#                                 ramène en entier.
#   cite-rulebook --check      -> le RECENSEMENT correspond-il encore au dépôt ? C'est le
#                                 seul des cinq qui porte sur ce que le dépôt ÉCRIT et non sur
#                                 `document/` : une citation ajoutée, retirée ou déplacée
#                                 change le fichier suivi, et un numéro cité qui n'existe
#                                 pas s'y publie avec son fichier et sa ligne.
#   unittest                   -> le générateur indexe-t-il toujours les mêmes entrées, et le
#                                 diff voit-il toujours un décalage ? La fixture de l'index est
#                                 une COPIE de l'index d'avant, pas une relecture de celui-ci ;
#                                 celles du diff sont deux règlements SYNTHÉTIQUES, parce qu'une
#                                 renumérotation n'existe pas dans le corpus suivi et qu'il faut
#                                 donc la fabriquer pour l'éprouver.
#
# ⚠️ ELLE NE REJOINT AUCUN AGRÉGAT, et c'est nommé plutôt que subi : ce Makefile n'a que DEUX
# cibles d'agrégat, et aucune ne convient. `make js` enchaîne `js-check` et `js-test`, donc les
# deux étages gratuits du JAVASCRIPT — y ajouter le règlement rendrait son propre nom faux.
# `make ast-report` écrit en toutes lettres « *this is a report, not a gate* » et n'échoue sur
# rien ; y poser un contrôle qui SORT en erreur changerait le contrat de la cible pour tous ses
# autres appelants. `rules-check` est donc au règlement ce que `make js` est au JavaScript :
# l'agrégat gratuit d'un domaine, à lancer avant un merge qui touche `document/` — ou, depuis
# la task-47, avant un merge qui ajoute une citation de règle, c'est-à-dire presque tous.
rules-check: ## Check the index, the sections, the census, the shape, and the tools' tests
	@python3 tools/rules/index-rulebook.py $(RULEBOOK) --output $(RULES_INDEX) \
		--title "$(RULES_INDEX_TITLE)" --check
	@python3 tools/rules/split-rulebook.py $(RULEBOOK) --output $(RULES_SECTIONS) --check
	@python3 tools/rules/normalize-rulebook.py $(RULEBOOK) --check
	@python3 tools/rules/cite-rulebook.py --rulebook $(RULEBOOK) \
		--output $(RULES_CITATIONS) --check
	@python3 -m unittest discover -s tools/rules -p 'test_*.py'

## rules-diff: Compare two numbered rulebooks by rule NUMBER (usage: make rules-diff OLD=… NEW=…)
#
# La question qu'aucun autre outil ne pose : **quels numéros ont changé de sens ?** Ce dépôt cite
# des centaines de numéros de règles dans les docblocks du plugin, les `.agent/*.md` et les
# dossiers de task ; une révision qui insère une règle et décale `432 → 433` rend chaque citation
# fausse **sans qu'une ligne ne plante** — `grep -nE "^432\."` rend toujours du texte.
#
# Sur l'HÔTE comme `rules-index` et `rules-check`, et pour la même raison : un règlement est un
# FICHIER, pas une donnée d'application.
#
#   --format=md    un tableau à coller dans la task qui accompagnera le Set (le défaut)
#   --format=json  la même chose pour un consommateur — la task-47 y lira les numéros touchés
#
# `OLD` par défaut est le règlement suivi, donc `make rules-diff NEW=candidat.md` répond à la
# seule question qui compte à l'arrivée d'un PDF : qu'est-ce qui a bougé depuis ce qu'on cite ?
RULES_DIFF_OLD ?= $(RULEBOOK)
rules-diff: ## Diff two rulebooks by rule number (usage: make rules-diff NEW=candidat.md [OLD=…])
	@test -n "$(NEW)" || { echo "ECHEC : make rules-diff NEW=chemin.md [OLD=chemin.md]"; exit 2; }
	@python3 tools/rules/diff-rulebook.py $(if $(OLD),$(OLD),$(RULES_DIFF_OLD)) $(NEW) \
		$(if $(FORMAT),--format=$(FORMAT)) $(if $(OUTPUT),--output=$(OUTPUT))

## rules-impact: Cross a rulebook diff with the citation census (usage: make rules-impact NEW=… DATE=…)
#
# L'étape 5 du runbook (`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement »), et la
# seule qui réponde à « qu'est-ce qu'il faut relire AVANT d'importer ». `rules-diff` dit ce qui a
# changé dans le règlement, `docs/rules-citations.md` dit qui cite quoi ; ce croisement dit ce que
# la révision touche, par NATURE — un `sed` proposé pour le documentaire, une ligne de task pour le
# structurel, une note datée pour l'historique.
#
# **`DATE` est obligatoire et jamais implicite** : le rapport s'appelle
# `docs/rules-impact-AAAA-MM-JJ.md` et il est destiné à être suivi. Un `date.today()` ferait qu'un
# même rejeu produise deux fichiers à deux jours d'écart — la discipline de `derivedAt` dans les
# `.playbook.json`, appliquée à un rapport.
#
# Sur l'HÔTE comme les trois autres cibles du règlement, et pour la même raison.
rules-impact: ## Cross a rulebook diff with the citation census (NEW=… DATE=… [SET=…] [OLD=…])
	@test -n "$(NEW)" || { echo "ECHEC : make rules-impact NEW=chemin.md DATE=AAAA-MM-JJ"; exit 2; }
	@test -n "$(DATE)" || { echo "ECHEC : DATE=AAAA-MM-JJ est obligatoire (jamais implicite)"; exit 2; }
	@python3 tools/rules/impact-rulebook.py $(if $(OLD),$(OLD),$(RULES_DIFF_OLD)) $(NEW) \
		--date $(DATE) --set "$(if $(SET),$(SET),sans nom)" \
		--output $(if $(OUTPUT),$(OUTPUT),docs/rules-impact-$(DATE).md)

## rules-convert: Convert a rulebook PDF to the Markdown shape this repo reads (usage: make rules-convert PDF=…)
#
# ---- LA SEULE CIBLE DU RÈGLEMENT QUI ENTRE DANS UN CONTENEUR, et le motif est nommé --------
#
# `rules-index`, `rules-check` et `rules-diff` tournent sur l'HÔTE parce qu'un règlement est un
# FICHIER et que Python 3 standard suffit à le lire. Lire un **PDF** ne s'en déduit pas : la
# bibliothèque standard n'a aucun lecteur, et l'hôte n'a pas de quoi en installer un sans qu'on
# le lui demande. La conversion passe donc par le conteneur `node`, celui de `make js-*` — et
# elle est la seule étape de ce domaine à le faire, les quatre suivantes revenant sur l'hôte.
#
# `@opendocsg/pdf2md` est le fork npm de `jzillmann/pdf-to-markdown`, c'est-à-dire la
# bibliothèque QUI A PRODUIT le `.md` suivi (par son site https://pdf2md.morethan.io/) — le
# choix n'est donc pas un pari : c'est le même outil, rendu scriptable. Ce qu'il rend est mesuré
# dans `tools/rules/README.md`, artefact par artefact.
#
# `npm ci` À CHAQUE PASSAGE, et c'est délibéré : cette commande tourne deux fois par an, le lock
# est SUIVI (5 paquets), et une installation systématique est ce qui garantit que deux
# conversions à six mois d'écart emploient la même version. `tools/rules/package.json` est un
# SECOND point npm et non une ligne de plus dans `tests/js/` : ce dernier se décrit lui-même
# comme « Playwright et rien d'autre », et un lecteur de PDF n'a rien à faire dans l'installation
# de l'outillage de test.
#
# LES CINQ ÉTAPES, dans l'ordre, et chacune peut refuser :
#   1. pdf2md               le PDF -> markdown brut (`$(OUT).raw.md`, gardé pour être relu)
#   2. convert-rulebook     les marques du convertisseur retirées, chacune COMPTÉE
#   3. normalize --write    une règle = une ligne (les coupures de page recollées)
#   4. normalize --check    le point fixe : le document est-il DÉJÀ en forme ? (rouge = on s'arrête)
#   5. index-rulebook       l'index de PRÉVISUALISATION, `--strict` : 0 ligne de forme inattendue
#
# ⚠️ ELLE REFUSE D'ÉCRIRE DANS `document/`, et c'est le runbook tenu par la commande plutôt que
# par une phrase : le diff de l'étape suivante a besoin des DEUX documents, donc un candidat qui
# écraserait le `.md` suivi détruirait la moitié « avant » de la seule mesure qui compte.
#
# `=` et non `:=` : `JS_UID`/`JS_GID` sont déclarés plus bas dans ce fichier, avec le reste de
# l'outillage JS, et une affectation immédiate les lirait vides.
RULES_CONVERT_OUT ?= var/rules-convert/candidate.md
RULES_CONVERT_RUN = HOST_UID=$(JS_UID) HOST_GID=$(JS_GID) docker compose run --rm \
	-e HOME=/tmp -w /app/tools/rules node
rules-convert: ## Convert a rulebook PDF into this repo's Markdown shape (PDF=… [OUT=…])
	@test -n "$(PDF)" || { echo "ECHEC : make rules-convert PDF=chemin.pdf [OUT=chemin.md]"; exit 2; }
	@case "$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))" in \
		*/document/*) echo "REFUS : OUT ne peut pas viser document/ — le diff a besoin des DEUX"; \
			echo "         documents, donc le candidat vit dans var/ jusqu'à l'étape 4."; exit 2;; \
	esac
	@mkdir -p $(dir $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)))
	$(RULES_CONVERT_RUN) sh -c 'npm ci --no-audit --no-fund --silent \
		&& node convert.mjs /app/$(PDF) /app/$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).raw.md'
	@python3 tools/rules/convert-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).raw.md \
		--output $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))
	@python3 tools/rules/normalize-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) --write
	@python3 tools/rules/normalize-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) --check
	@python3 tools/rules/index-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) \
		--output $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).index.md \
		--title "$(RULES_INDEX_TITLE)" --write --strict
	@echo ""
	@echo "Forme OK. Étape suivante — le DIFF, qui a besoin des deux documents :"
	@echo "  make rules-diff NEW=$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))"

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
# Les personnalités d'IA : un `behaviour` `best_score:{profil}` n'est offert que si la base porte
# ses poids, donc sans cette ligne les tests du profil qui NOTE se sauteraient au lieu de garder.
	docker compose exec -e APP_ENV=test php php bin/console $(GAME):ai:profiles:import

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
db-e2e: ## Rebuild the e2e database (schema + fixtures + cards + rules + DECK LISTS)
	@test "$(E2E_DB)" != "black_wall_tcg" || { echo "REFUS : db-e2e viserait la base de DEV (E2E_DB=$(E2E_DB))."; exit 1; }
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:database:drop --no-interaction --force --if-exists
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:database:create --no-interaction --if-not-exists
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console doctrine:migrations:migrate --no-interaction
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console hautelook:fixtures:load --no-interaction
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):game:create
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):rules:import
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):decks:import
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console $(GAME):ai:profiles:import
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
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console app:e2e:stage

## e2e-stage: Play the pre-staged boards again, without rebuilding the database
# Pour AJOUTER un scénario sans repayer les 7,6 s de `db-e2e` : la commande saute ceux qui sont
# déjà montés et ne monte que le nouveau. Elle ne sert pas à REJOUER un scénario modifié — une
# partie jouée ne se rejoue pas par-dessus, et le refus renvoie ici à `db-e2e`, qui est le geste
# explicite qui repart d'une base neuve.
#
# `ARGS=--scenario=main-phase-runes` pour n'en viser qu'un.
e2e-stage: ## Stage the e2e scenarios into the e2e database (skips those already played)
	docker compose exec -e DATABASE_URL="$(E2E_DATABASE_URL)" php php bin/console app:e2e:stage $(ARGS)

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
test: ## Run the PHPUnit suite (SUITE=engine|cardast|deck|core to run one domain only)
	docker compose exec -e APP_ENV=test php php ./vendor/bin/phpunit $(if $(SUITE),--testsuite $(SUITE)) $(ARGS)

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
			docker compose exec -d -e DATABASE_URL="$(E2E_DATABASE_URL)" php php -S 0.0.0.0:$(E2E_PORT) -t public \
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
js-e2e: e2e-server ## Playwright without the full-game parcours — the everyday loop (needs `make start` + `make db-e2e`)
	$(JS_RUN) npx playwright test --grep-invert "@long" $(ARGS)

## js-e2e-full: The WHOLE Playwright suite, full-game parcours included — the pre-merge signal
# La seule cible qui prouve encore qu'une partie se termine dans un navigateur. `ARGS=` passe-plat.
js-e2e-full: e2e-server ## Run the whole Playwright suite, @long included (the pre-merge signal)
	$(JS_RUN) npx playwright test $(ARGS)

## js: The two cheap JS stages — syntax then unit tests
js: js-check js-test ## Syntax-check and unit-test the JS, without a browser
