# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A generic multi-TCG compiler/engine framework (PHP 8.4 in the container — `Dockerfile` pins `php:8.4.26`, `composer.json` asks `>=8.2` — / Symfony 7.4), currently focused
entirely on one plugin: **Riftbound**. It is personal R&D, local/non-commercial — no
scalability or multi-tenant concerns. Priority is architectural clarity and
explainability, not raw performance.

The core idea: card rules text is never interpreted at runtime. It's compiled once,
offline, through a pipeline into structured JSON knowledge (`CardAst`), which will later
feed a deterministic AI (explicitly **not** an LLM at runtime) via `CardKnowledge` →
`DeckKnowledge` → `GamePlan` → a depth-1 decision chain (guideline §7). See `README.md` for
the full architecture diagram and `docs/PROJECT_GUIDELINES.md` for the non-negotiable
design principles (determinism, closed vocabularies, rule-grounded schema changes,
offline/runtime separation, indexing over exhaustive comparison).

**`docs/CARDAST.md` is the entry point for any CardAst/parser work.** Read it first. It
does not carry the pipeline's state — three commands produce that on demand
(`make ast-report`) — it carries what to run, what each report can and cannot see, and the
debugging discipline, every rule of which was paid for at least once.
`docs/CLAUDE_CODE_HANDOFF.md` is now a **historical annex**: the per-fix reasoning behind
much of the grammar, and the known gaps left deliberately open.

The other built offline layer is the hypergeometric deck KPI, and its documentation is split
along the same Core/plugin line the code follows:

- `docs/DECK_ANALYSE.md` — the **generic** layer: the `DeckAnalyseInterface` contract, the
  `DeckAnalyse` entity, `Hypergeometric`, and how to add a game. No rune, no rule number.
- `src/Plugin/Riftbound/document/deck-analyse/` — everything **Riftbound**, sitting next to
  the rulebook it cites (`RiftboundCoreRules_en_EN.md`): the game model, the 27 KPI split by
  family (`kpi-draw`, `kpi-resources`, `kpi-supply`, `kpi-combo`, `kpi-board`, `kpi-permission`), the usage
  bound (`usage-bound.md`), the open questions (`limits.md`) and how it is verified
  (`verification.md`).

Read the relevant one before touching anything under `src/Core/Deck/`, `src/Core/Math/` or
`src/Plugin/Riftbound/Kpi/`. Cross-references between them use **named anchors**
(`usage-bound.md#flow`), not section numbers — numbers have drifted twice.

Three plugins have a game engine, each its own and none sharing a class with another (ADR 0064). Riftbound's
is the only one a decision chain plays. One Piece Card Game has its rulebook and its card corpus, both loaded by
`make db`, a deck analysis, an offline compiler of its English card text
([its entry point](src/Plugin/OnePieceCardGame/document/ast/README.md)) and a Draft engine played CPU against CPU
([its roadmap](docs/tasks/one-piece/ROADMAP.md)). Cyberpunk TCG has its rulebook, its card corpus, its compiler,
its deck lists with their legality checklist and their analysis, all loaded by `make db`, and an engine
written in Rust, `native/cyberpunk/`, that plays a game CPU against CPU from the setup to the win under the named policy
`baseline` ([its roadmap](docs/tasks/cyberpunk/ROADMAP.md), [its engine](src/Plugin/CyberpunkTCG/document/engine/README.md)).
**That Rust engine is the reference, and the only one**: the `engine` service serves it, the board, the sessions and the
measure play it, and PHP keeps the session, its snapshots and its texts. `native/` is the Rust workspace
([E11](docs/tasks/cyberpunk/E11-moteur-rust/README.md)): a core that routes a request to the engine of the named game, and one
crate per game. Its PHP engine was removed by [E12](docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md) (git tag
`cyberpunk-e12-gel-php` keeps it).
Magic exists as a **rulebook only** — `src/Plugin/Magic/` holds a `document/` folder and a thirty-line
import command, nothing else: no card entity, no corpus, none of the four plugin interfaces.
That is enough to give it a `game` row and a navigable rulebook, and it is deliberately the
first thing a new game ships (`.agent/plugin.md`). The "Core"
(`src/Core`) is intentionally minimal/generic — game logic must never leak into it. It holds
contracts (`DeckAnalyseInterface`, `JsonSchemaValidatorInterface`, `RulebookParserInterface`)
and the stateless `Hypergeometric`, never an implementation a second game would reuse — a
plugin shares no tool with another
([ADR 0064](docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

**There is no LLM anywhere in the running code** (removed 2026-08-02). `OpenAiClient`,
`LlmClientInterface`, `CardAstGenerator` and `CardAstConsistencyChecker` were the remains of
the era when card text was parsed by a model; the deterministic `Ast/` pipeline replaced them
and none had a caller left. Do not reintroduce that path — `PROJECT_GUIDELINES.md` makes the
runtime explicitly non-LLM, and CardAst generation is a pure function of the rules text plus
the closed dictionaries.

## A game's rulebook is loaded only inside that game

**Never read a rulebook from here.** Each plugin owns its own rules document, its own index,
and its own `CLAUDE.md` explaining how to search them — and a directory-scoped `CLAUDE.md` is
loaded **only when working inside that directory**. That is the whole mechanism: working on
Riftbound loads Riftbound's rules guidance; a second game would load its own instead, never
both.

| Plugin | Règlement | Index | Guide de recherche |
|---|---|---|---|
| Riftbound | `document/RiftboundCoreRules_en_EN.md` (5 075 l.) | `document/RULES_INDEX.md` + `document/sections/` (45 f.) | `src/Plugin/Riftbound/CLAUDE.md` |
| Magic | `document/magic_comp_rules_2020260619.txt` (9 367 l.) | — | — |
| Cyberpunk TCG | `document/RULE_Cyberpunk_TCG_EN_2026.md` (1 042 l., Comprehensive Rules officielles, « NOV 17, 2026 », converti du PDF suivi) ; la FAQ officielle `document/FAQ_Cyberpunk_TCG_EN.md` | `document/RULES_INDEX.md` + `document/sections/` (11 f.) ; `document/FAQ_INDEX.md` par carte | `src/Plugin/CyberpunkTCG/CLAUDE.md` |
| One Piece Card Game | `document/OnePiece_Regles_completes_fr_FR.md` (977 l., Règles complètes officielles, « 28/08/2026 », en français) | `document/RULES_INDEX.md` + `document/sections/` (11 f.) | `src/Plugin/OnePieceCardGame/CLAUDE.md` |

**Seul Magic n'a ni index ni guide de recherche** : personne ne travaille encore contre lui, il
est en base (`make db`) et se consulte par `/rules` ou `/api/rules/{jeu}/{numéro}` — le bon accès
tant qu'il n'y a pas de code à écrire contre.

**Cyberpunk a ses trois fichiers et son règlement est en base** : `cyberpunk:rules:import` le lit
par le parseur de son plugin, `make db` l'enchaîne après `cyberpunk:game:create`, et `/rules` le
sert ([ADR 0513](docs/adr/0513-le-reglement-cyberpunk-recoit-son-parseur-et-revient-en-base.md)) ;
ses règles sont implémentées par son moteur, sous `Game/`. Son outillage vit dans `tools/rules/cyberpunk/` et **n'importe rien de
celui de Riftbound** ([ADR 0064](docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) :
ce qui se partage entre deux jeux est le contrat `make rules-index GAME=…`, jamais une fonction.

Le jour où Magic devient un chantier, il lui faut ses trois fichiers de la même façon — sous son
nom, avec son propre `tools/rules/magic/` —, pas une extension de cette section.

Two consequences worth stating, because both have been got wrong before:

- **No rulebook is auto-loaded.** Only the four `.agent/*.md` imported below are, plus the ones a
  directory's own `CLAUDE.md` imports when you work there ([ADR 0092](docs/adr/0092-le-contexte-se-charge-par-domaine-de-travail.md)). A 5 075-line
  rulebook is consulted by `grep`, never read whole — its index exists to make that one jump
  instead of an exploratory search. **By number and never by line**: an index anchored on line
  numbers goes stale in silence the day the document gains a line, and slicing by line is what
  every plugin's index stopped doing on 2026-08-26. `make rules-index GAME=…` regenerates one,
  `make rules-check` fails when it no longer matches its source — **and without `GAME` it checks
  every plugin that has a rulebook tooling**, which is the pre-merge gate.

  **The "never read whole" is BOUNDED BY STRUCTURE and not only by this sentence**: Riftbound's
  rulebook is also derived into one file per section (`document/sections/`, 45 files), so a `Read`
  that skips the index costs ~800 tokens at the median instead of the ~98 500 the whole document
  costs. It is a derived COPY — verbatim, the single file stays the parser's source — and `grep`
  by number stays the first access.
- **This file must not cite a rule number.** The moment the root explains what some numbered
  rule does, a second game inherits a claim that is false for it. Rule numbers belong in the
  plugin that owns them, or in code docblocks under that plugin — and this bullet deliberately
  names none.

  **⚠️ AND THIS FILE STILL BREAKS ITS OWN RULE, though far less.** The check is
  `docs/rules-citations.md`, which counts and lists every citation with its line — **7 today**,
  down from 175 when the `## Commands` block still carried its running commentary. They are **not
  corrected here**: rewriting them is an editorial pass, not a by-product of a move. What the
  measurement gives is that the gap can no longer grow unseen.

Adding a game means adding the same three files under its own `src/Plugin/{Game}/`, not
extending this section.

## Documentation projet (.agent/)

Ces fichiers couvrent le projet dans son ensemble (pas uniquement Riftbound) et sont
importés ici pour être chargés à chaque session :

@.agent/architecture.md
@.agent/conventions.md
@.agent/plugin.md
@.agent/database.md

Les huit autres se chargent là où ils servent, par le `CLAUDE.md` de trois lignes du répertoire de travail ([ADR 0092](docs/adr/0092-le-contexte-se-charge-par-domaine-de-travail.md)) : `routing` (`src/Api/`, `src/Controller/`, `templates/`, `public/`, `src/Core/Session/`), `frontend` et `plateau` (`templates/`, `public/`), `ai` (`src/Core/AI/`, `src/Core/Optimizer/`, `src/Plugin/Riftbound/Game/Decision/`), `moteur` (`src/Plugin/Riftbound/Game/`, `src/Core/Session/`, `src/Api/`), `plan-de-deck` (`src/Core/Deck/`, `src/Plugin/Riftbound/Kpi/`, `src/Plugin/Riftbound/Resources/Decks/`), `roadmap` (`docs/tasks/`) — et `lua.md` nulle part tant que sa couche n'existe pas.

**Ces douze fichiers ne portent que la DOCTRINE COURANTE et des liens** — c'est la règle de
`.agent/conventions.md` § « Où va l'historique », et elle a trois destinations, jamais d'autre :

| Ce que c'est | Où ça vit | Comment on l'ouvre |
|---|---|---|
| une **DÉCISION** (un `⚖️` tranché, une « décision Raulnet », une doctrine adoptée à une date) | un **ADR** sous `docs/adr/NNNN-titre.md`, corps mot pour mot | l'index `docs/adr/README.md`, **généré** (`make adr-index`) |
| une **LIVRAISON** (ce qui a bougé, ce qu'une tranche a appris) | le dossier de la task qui l'a livrée, section `## Journal des .agent` | `docs/tasks/task-NN-*.md` |
| une **MESURE** (un avant/après, une remesure) | le dossier de la task qui l'a produite, section `## Mesures` | l'index `.agent/mesures.md`, **généré** (`make measures-index`), une ligne par ancre |

`.agent/mesures.md` n'est **PAS** importé ici et n'a plus aucun texte à charger : c'est un index.
`make context-size` mesure ce que ce bloc `@`-importé pèse — une **mesure**, jamais un seuil.

Note : `.agent/lua.md` décrit une couche runtime pas encore implémentée (exécution de la
logique des effets de cartes), distincte du pipeline CardAst ci-dessous qui, lui, sert au
calcul des coups par l'IA (offline).

## Pilotage et suivi

- `.claude/SUIVI.md` — l'état courant et le journal des sessions, tenus par Fable ; non importé.
- `.claude/DECOUPAGE.md` — comment une feature se découpe en étapes, tasks et tranches ([ADR 0160](docs/adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md)).
- `docs/tasks/INDEX.md` — l'avancement par chantier et par étape, généré (`make tasks-index`) ; non importé. Chaque chantier a le sien, `docs/tasks/{chantier}/INDEX.md` ([ADR 0899](docs/adr/0899-chaque-chantier-a-son-index-des-tasks-dans-son-dossier.md)).

## Commands

```bash
# Run the full CardAst generation pipeline (parses card rules text -> AST JSON per card)
php bin/console riftbound:ast:generate --show-diagnostics
php bin/console riftbound:ast:generate --card-id ogn-XXX-298 --show-diagnostics

# The three CardAst health reports — voir docs/tasks/task-20-effect-text-et-might-bonus.md
php bin/console app:riftbound:cards:report-unresolved --limit=20
php bin/console app:riftbound:cards:report-unparsed --limit=20 --effect=channel
php bin/console app:riftbound:cards:report-gaps --category=DANGLING_REFERENCE
make ast-report                # all three at once, inside the container
make ast-gaps                  # full gap report written to var/cardast-gaps.md

# Load a game's rulebook into the database, one row per numbered entry; idempotent, wired into `make db`,
# and the revision it declares is stored on the game — voir docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md
php bin/console riftbound:rules:import
php bin/console riftbound:rules:import --dry-run
php bin/console riftbound:rules:import --locale=fr_FR --dry-run   # translation only, not wired in
php bin/console magic:rules:import                                # 3 153 rules, its own parser
php bin/console cyberpunk:rules:import --dry-run                  # its own parser; `make db` runs it after its cards
# Cyberpunk TCG — its card corpus, from a third-party API whose answers are cached (gitignored `var/cyberpunk/`): the
# cache answers by default, `--refresh` asks the source, overwrites the cache and mirrors the images (signed five
# minutes) into the gitignored `public/images/game/cyberpunk_tcg/cards/`. One row per printing, every language kept,
# its Set and collection number in `originId` and the card's default printing marked (ADR 0509, ADR 0510);
# `make db` creates the game and imports from the tracked corpus. A card import of ANY game downloads the images the
# disk does not hold, under a progress bar, `--refresh` overwrites the ones it holds, `--no-images` asks none (ADR 0881)
php bin/console cyberpunk:cards:fetch                             # the cache → Cards/cards.json, no request
php bin/console cyberpunk:cards:fetch --refresh                   # network: pages and every image, a pause between two
php bin/console cyberpunk:game:create                             # what `make db` runs: network only for a missing image
php bin/console cyberpunk:game:create --no-images                 # no request (the test bases); --dry-run
php bin/console cyberpunk:cards:import --refresh                  # the harvest redone, images overwritten, then the import
php bin/console riftbound:game:create --refresh                   # the same rule: --no-images, --image-width
make cyberpunk-cards-fetch ARGS="--refresh"
make cyberpunk-cards-import
# Its deck lists (`Resources/Decks/*.txt`) as imported decks, after the cards in `make db`, `db-test` and `db-e2e`, each
# with its checklist (format `standard`); a refused list is reported with its lines and exits non-zero
php bin/console cyberpunk:decks:import --dry-run                  # --file=… for one list
make cyberpunk-decks-import
# The community decks of the same source as lists under `Resources/Decks/community/`, found again by UUID, no author kept,
# each named with the code of its domains (`yyr`, `bbb`), a deck identical to a list already there refused; cache first,
# and only `cyberpunk:decks:import --community` puts them in base, never `make db`
php bin/console cyberpunk:decks:fetch --limit=24 --refresh        # the most liked first, --sort=recent; --offset, --all, --deck=UUID, --from=DIR, --delay=1, --dry-run
make cyberpunk-decks-fetch ARGS="--limit=24"
make deck-analyse GAME=cyberpunk_tcg                              # their analysis, one version per deck; `make db` runs it
# Starts a game on two imported decks by the service of `POST /api/sessions`, without advancing it; a seat is `human`,
# `cpu` or `cpu:BEHAVIOUR` (default `cpu`, the plugin's behaviour)
php bin/console cyberpunk:game:init --deck1="gig control GGY" --deck2="Hanako Control BBG" --seed=7   # --seat1=human, --dry-run, --output=…
make cyberpunk-game-init ARGS="--deck1='gig control GGY' --deck2='Hanako Control BBG' --seed=7"
# Its Setup measured on the ten lists, every ordered pair, replayed to the byte: no database, no network; its tracked
# output is `src/Plugin/CyberpunkTCG/document/engine/measure.md`, then its 100 whole games; the `engine` service plays both
php bin/console cyberpunk:game:measure --format=table              # --write rewrites the report, --check is its guard, --seed=7: that whole game alone
make cyberpunk-game-measure ARGS="--format=table"
php bin/console cyberpunk:game:measure --speed=5                  # the speed: the engine alone, the service, seen from PHP; --no-fingerprint: as a simulation asks (ADR 0894); --parallel=8: eight games asked at once, a throughput, on a service started with as many threads
make cyberpunk-game-measure-check                                 # THE engine's guard: 900 setups and 100 whole games against that report, the only tracked reference, to the byte (ADR 0902)
make cyberpunk-engine-coverage    # its engine register, per card line and per Set (resources/engine-coverage/), written by the Rust engine (E12/3.5); ARGS="--set=…", -check
# Its Rust engine (E11), compiled by its own image (native/Dockerfile), never on the host: the `engine` service of
# compose.yaml answers on http://engine:8080 inside the network (GET /health), cargo runs in the `cargo` container
make cyberpunk-rust-build                                         # the engine image; `make start` builds it too, and both run the next line
make native-config                                                # writes the gitignored native/config/native_config.json (thread ceiling 12, per game) when missing, never over it; edit it, then `docker compose restart engine`
make cyberpunk-rust-test                                          # cargo test --workspace --locked
make cyberpunk-rust-lint                                          # cargo fmt --check, cargo clippy -D warnings
# How long a game takes on a Rust engine alone, pass by pass: the bench of `native/core` (E13/1.1, ADR 0892), no HTTP, no
# fingerprint, each game checked; it names no game, GAME is the slug of an engine registered in native/service/src/lib.rs
make engine-bench GAME=cyberpunk_tcg PASSES=10                     # THREADS=8: on eight threads at once; COUNT=1: a simulation's counts kept while each game is played
# What `mcts` costs and wins at 50, 200, 1 000 and 5 000 playouts (E15/4.1, src/Plugin/CyberpunkTCG/document/engine/search-budget.md): as many games as
# `budgetMeasure` of native_config.json says, played in short passes resumed where they stopped, no database, no service
make cyberpunk-budget-play ARGS="--limit=18 --budget=200"         # a slice; without ARGS, all; then cyberpunk-budget-tables prints its tables, cyberpunk-budget-replay plays some again
ENGINE_THREADS=16 docker compose up -d engine                     # FOR A SIMULATION ONLY: requests served at once, brought down to the `maxThreads` of native_config.json (12); unset, ONE, which everything else runs on; `docker compose up -d engine` goes back to it (ADR 0895); a campaign takes its own threads and needs none of this
make cyberpunk-rust-profile MODE=sample PASSES=20                 # WHERE that time goes (E13/0.1); also time, alloc
# The `worker` service of compose.yaml plays the simulation campaigns the API launched (`POST
# /api/{jeu}/simulation-campaigns/{id}/launch`, E14/4.1, 4.2), one after the other, any game; `make start` starts it, it rereads
# the code every five minutes, and `make db` stops it while it drops the database. Stopped, they wait, `running`
docker compose restart worker                                     # rereads the code now; cuts the campaign being played
# Its HTTP contract (E11/1.5): the form in native/core/CONTRACT.md, Cyberpunk's content in
# src/Plugin/CyberpunkTCG/document/engine/http.md; POST /cyberpunk_tcg/{origin,decide,view,step,journal,concede} are
# written there and served, as POST /cyberpunk_tcg/{advance,answer,legal-actions,play,campaign}: `200`, `422` when a rule refuses, `400`
# when the request or its state is wrong — `invalid_state` and `unserved_form` name the guard or the form —, never `501`
docker compose exec php curl -s http://engine:8080/health
# A simulation campaign described in JSON, played by the service and stored with its seed, the settings the service read and its
# synthesis (E14/3.3, src/Plugin/CyberpunkTCG/document/engine/campaign.md); at one thread the service answers no board until it ends
php bin/console cyberpunk:campaign:launch var/campagne.json --seed=11   # --dry-run plays it and writes nothing, --timeout=3600; --scenario=NAME stores it with the campaigns of that name; -v shows its progress, which the engine counts only then (ARGS="… -v", the studies too); it always ends on the peak memory of the engine and of PHP and on the time, stored nowhere (ADR 0934)
php bin/console cyberpunk:campaign:launch --replay=3              # the stored campaign played again: the same synthesis to the byte, or non-zero
make cyberpunk-campaign-launch ARGS="var/campagne.json --seed=11"
make cyberpunk-campaign-list                                      # the stored campaigns by id, read only, no engine (ARGS=-v, ARGS="--format=json")
make cyberpunk-campaign-start ID=3 PARAMS="-vvv -t 360"           # launches one of them: on its row if never launched, else a new campaign with its configuration, seed and scenario; without PARAMS, `-v --timeout=86400`, each kept unless PARAMS gives it (--seed, --scenario, --dry-run too)
make engine-restart                                               # stops the campaign the engine is playing (Ctrl-C only cuts the command) and rereads native_config.json
# `campaign` plays a whole simulation campaign and returns its synthesis alone (E14/3.1); one of its games, replayed alone
# from the body of that request and the game's rank (src/Plugin/CyberpunkTCG/document/engine/campaign.md)
make cyberpunk-campaign-game REQUEST=campaign.json RANK=12         # TRACE=1: its whole trace, and the links between its cards
# The first study, of the nine lists there were before `bbg_meta_2026` (E14/5.2, src/Plugin/CyberpunkTCG/document/study/README.md): its 41 campaigns, short passes with a
# minute of rest between two, 47 minutes, resumed where they stopped; then one replayed per list; then its tables rewritten
make cyberpunk-study-play ARGS="--seed=11"                        # nine campaigns only, 11 minutes; without ARGS, all; cyberpunk-study-replay, cyberpunk-study-tables (ARGS=--check)
# The study of the values of those nine (E16/5.2, src/Plugin/CyberpunkTCG/document/study/values/README.md): nine campaigns of its own, 194 400 games, ten
# minutes; its tables are written by PHP, `cyberpunk:values:study`
make cyberpunk-values-study-play                                  # then cyberpunk-values-study-tables (ARGS=--check); cyberpunk-values-study-replay ARGS="--limit=1"
# The study of the search (E15/5.1, src/Plugin/CyberpunkTCG/document/study/search/README.md): the ten lists in three scenarios, mcts and
# baseline on either side, 30 campaigns, `searchStudy.gamesPerPair` of native_config.json games per pair (32), NOT PLAYED YET: eight to ten hours
make cyberpunk-search-study-play ARGS=--dry-run                   # what is left to play; without ARGS, plays it and resumes where it stopped; --limit=3, --deck=, --opponent=
make cyberpunk-search-study-tables                                # its tables from the stored campaigns (ARGS=--check); cyberpunk-search-study-replay replays ONE, as long as it took
# The campaigns the playbook is made of (E17/4.3, src/Plugin/CyberpunkTCG/document/study/playbook/README.md): the ten lists, mcts on both sides, one
# campaign per list; one seed played, 800 games, a trial. --seeds= is required, the volume is chosen by who launches it: 1 is an hour; stopped, it resumes
make cyberpunk-playbook-series ARGS="--seeds=1 --dry-run"         # what is left to play; --limit=2, --deck=, -v; --seed=32: another series, which adds up; --pass=weighing names the plays of the library, once derived, counts the journeys, what follows each BREAK, what a chain brings in and the opening hand, one campaign per list; at 32 seeds, --timeout=28800
# The book, the library of the plays, its index by cards and one playbook per list, derived from those stored campaigns (E17/4.1, src/Plugin/CyberpunkTCG/document/playbook/README.md); a trial book is tracked
make cyberpunk-playbook-derive                                    # ARGS=--dry-run, ARGS="--deck=yyr", ARGS="--scenario=…"; ARGS=--index: the index alone, from the library, no database; make cyberpunk-playbook-derive-check is its guard, campaigns in the database
make cyberpunk-playbook-show DECK=yyr_river ARGS="--opponent=bbg"  # a playbook as tables, read from the files
make cyberpunk-playbook-hand DECK=yyr_river ARGS="--position=first CARD CARD CARD CARD CARD CARD"  # keep or change these six cards (slugs), the plans they open or approach, each number with its sample, from the files; --opponent=bbg, --board=, --face-up=, --all, --format=json
make cyberpunk-playbook-mulligan DECK=yyr_river                    # its mulligan answers confronted, hand by hand, with the stored campaigns it cites; writes nothing; without DECK, the counts of every list that has its hands; ARGS="--opponent=bbg"
make cyberpunk-playbook-tables                                    # the tables of the whole book, document/playbook/book.md, from its files alone: after each derivation; make cyberpunk-playbook-tables-check is its guard
# Every state of the 100 measured games and of the fixture points, with their facts, exported by the engine,
# one JSON per line into the gitignored `var/cyberpunk/state-corpus/`
make cyberpunk-state-export                                       # the six checks below run it first
make cyberpunk-rust-state-check                                   # each state read back and rewritten to the byte; non-zero on the first difference
make cyberpunk-rust-fact-check                                    # the same for every fact of those games (E11/2.1)
make cyberpunk-rust-offer-check                                   # and for every open request, offer and verdict (E11/2.3)
make cyberpunk-rust-pay-check                                     # every payment of those games replayed (E11/2.4)
make cyberpunk-rust-invariant-check                               # and every state held to the invariants (E11/2.2)
make cyberpunk-rust-search-check                                  # and what a search reads of it, the same whatever is hidden from its seat (E15/1.1)
make cyberpunk-rust-world-check                                   # and the worlds it draws of the hidden part, each legal and played to its end (E15/2.1)
make cyberpunk-rust-decision-check                                # and what a search decides of it, replayed and unchanged whatever is hidden, with its time on one thread (E15/2.2)
# Its 483 scenario cases, frozen data like the vectors beside them (native/cyberpunk/tests/), replayed: the tracked register
# native/cyberpunk/tests/scenarios-replay.json says, case by case, replayed to the byte, unplayable and why, or differing
make cyberpunk-rust-scenarios                                     # rewrites it; make cyberpunk-rust-scenarios-check is its guard
# The cards its Rust engine reads (E11/1.4): a tracked export of each card's CardAst and printed fields
# (native/cyberpunk/data/cards.json), written by the compiler; after it changed, run
# cyberpunk-rust-coverage and cyberpunk-engine-coverage
php bin/console cyberpunk:cards:native --check                    # without --check, rewrites the export
make cyberpunk-cards-native                                       # make cyberpunk-cards-native-check is its guard, then the Rust loads the export
# The verdict of each printed line, computed by Rust from those cards and from what its handlers declare (E12/3.6),
# into the tracked native/cyberpunk/data/coverage.json the engine reads
make cyberpunk-rust-coverage                                      # rewrites it; make cyberpunk-rust-coverage-check is its guard
# Its English card text, counted family by family (cyberpunk E2/0.1): the tracked corpus and the rulebook read, no
# database, no network; its output is `src/Plugin/CyberpunkTCG/document/ast/census.md`
php bin/console cyberpunk:ast:census --family=verbs --limit=0     # --format=table|json|markdown, --output, --top
make cyberpunk-ast-census ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md"
# Its keyword dictionary's entry guard: non-zero when a card prints a braced term `Resources/Dictionary/keywords.json`
# does not declare; it writes nothing
php bin/console cyberpunk:keywords:discover --format=json
make cyberpunk-keywords-discover
# Its English card text compiled, one CardAst per card (gitignored), its coverage per Set TRACKED
# (`resources/ast-coverage/cyberpunk_tcg*.json`) — see src/Plugin/CyberpunkTCG/document/ast/README.md
php bin/console cyberpunk:ast:generate --set=welcometonightcityretail --dry-run   # --card=SLUG
php bin/console cyberpunk:ast:report-unparsed --set=welcometonightcityretail      # also report-gaps --fail-on-find
make cyberpunk-ast-generate
make cyberpunk-ast-report
make cyberpunk-ast-coverage                                       # cyberpunk-ast-coverage-check is its guard
# The cards that modulate each rule default and what each card consumes and brings, derived from the tracked export of the
# CardAst into `resources/card-conversions/cyberpunk_tcg.json` and `src/Plugin/CyberpunkTCG/document/values/cards.md`, no database
php bin/console cyberpunk:values:cards --card=bootleg-black-sapphire-show         # one card printed, nothing written; --check
make cyberpunk-values-cards                                       # rewrites both; make cyberpunk-values-cards-check is its guard
# Its interaction keys counted on the tracked corpus and the ten lists, no database, no network; what the index does not read
php bin/console cyberpunk:interactions:report --format=markdown     # --graphs (each list's graph), --deck=gig_control_ggy
php bin/console onepiece:rules:import                             # French reference locale, its own parser
make rules-import GAME=riftbound
make rules-import-all                                             # magic only; `make db` imports onepiece's and cyberpunk's after their cards

# One Piece Card Game — the card corpus: fetched ONCE from the official French list, completed by the English one for
# the Sets the French does not serve (ADR 0199) and by the Asian English one for the numbers neither serves (ADR 0314),
# into the tracked `Cards/*.json`, then imported (card, rules text,
# characteristics, image). `make db` creates the game and imports these cards, downloading the images not yet in the
# gitignored `public/images/game/one_piece/cards/` from either list's host (ADR 0190)
php bin/console onepiece:game:create                              # what `make db` runs; --refresh, --no-images (no request)
php bin/console onepiece:cards:fetch --from-cache=var/onepiece/onepiece-cardlist-cache   # replay, no network
php bin/console onepiece:cards:fetch --from-cache=… --from-cache-en=var/onepiece/onepiece-cardlist-cache-en   # both, no network
php bin/console onepiece:cards:fetch --from-cache=… --fetch-en    # the English supplement only, resumed on its cache
php bin/console onepiece:cards:fetch --from-cache=… --fetch-en-all   # every English Set into that cache; the corpus still takes the supplement
php bin/console onepiece:cards:fetch --from-cache=… --from-cache-en=… --from-cache-asia-en=var/onepiece/onepiece-cardlist-cache-asia-en   # the three, no network
php bin/console onepiece:cards:fetch --from-cache=… --from-cache-en=… --fetch-asia-en   # the Asian English list into its cache; only the numbers no other list serves are kept
php bin/console onepiece:cards:import --no-images
php bin/console onepiece:cards:import --set=OP-16                 # with its images (1 request per card, paced)
make onepiece-cards-import ARGS="--limit-images=300"
# Its deck lists (`Resources/Decks/*.txt`) as imported decks, after the cards in `make db`; idempotent, a refused list
# is reported with its lines and exits non-zero
php bin/console onepiece:decks:import --dry-run                   # --file=… for one list
make onepiece-decks-import
make deck-analyse GAME=one_piece                                  # its decks' analysis, also run by `make db`
make onepiece-keywords-discover                                   # the vocabulary guard: non-zero when a printed `[…]` is unknown
make onepiece-keywords-long-forms                                 # the cards printing a declared keyword long form, and its neighbours
php bin/console onepiece:game:draft --deck1=… --deck2=… --seed=7 --runs=10 --dry-run   # Draft engine, CPU vs CPU, in memory
make onepiece-game-draft ARGS="--deck1=… --deck2=…"               # its trace in var/onepiece/games/, same seed same bytes
make onepiece-game-skipped ARGS="--format=markdown"              # what those games did not execute, by cause and capability
make onepiece-engine-coverage ARGS="--check"                     # the tracked engine ledger, card by card, no game
make onepiece-step-closure                                        # the guard: a step genre served without `partial` stays so
make onepiece-draft-measure ARGS="--format=markdown"             # the Draft measured on the seven pairs: replay, sizes, buffer, offers
make onepiece-ast-verify                                          # recompiles the corpus, checks both tracked coverage files
make onepiece-ast-census ARGS="--family=verbs"                   # the printed forms of the English text, from its cache
php bin/console onepiece:ast:generate --set=OP-01 --dry-run        # one CardAst artifact per number, from the tracked corpus
make onepiece-ast-generate
php bin/console onepiece:ast:report-gaps --set=OP-01 --fail-on-find   # also report-unresolved, report-unparsed: counted per Set
make onepiece-ast-report                                          # the three, on the artifacts generate left
php bin/console onepiece:ast:coverage --check                      # the tracked per-Set coverage (resources/ast-coverage/one_piece.json)
make onepiece-ast-coverage                                        # rewrites it; make onepiece-ast-coverage-check is its guard
php bin/console onepiece:ast:ledger --set=OP-02 --unnamed           # the tracked ledger, one line per number; --singletons, --check
make onepiece-ast-ledger                                          # rewrites resources/ast-coverage/one_piece.cards.json
php bin/console onepiece:index:build                              # the effect index by family (Resources/Knowledge/EffectIndex.json, gitignored)
make onepiece-index-build                                         # the same; the families are Resources/Dictionary/effect-families.json
php bin/console onepiece:interactions:report --format=markdown     # --deck=…, --output=…; the interaction keys counted, no database
make onepiece-interactions-report
# The official FAQ: one gitignored JSON per PDF of the English FAQ page, only the missing or revised PDFs fetched, none kept
php bin/console onepiece:faq:fetch --dry-run                       # --force, --pdf=qa_op06, --delay=1; network
make onepiece-faq-fetch
make onepiece-faq ARGS="--card=OP06-009"                          # onepiece:faq:show: --search, --category, --format

# The rule INDEX of a game — voir docs/tasks/task-45-index-par-numero-de-regle.md
# Resolved by GAME=: each plugin carries its own recipe (tools/rules/{plugin}/rules.mk) and shares
# nothing with another's (ADR 0064). Without GAME, rules-check verifies EVERY plugin.
make rules-index GAME=riftbound
make rules-index GAME=cyberpunk
make rules-index GAME=onepiece
make rules-check                            # Cyberpunk's also fails when a rule its values cite moved or changed
# The next three are RIFTBOUND's own and take no GAME=: comparing two revisions, crossing a diff
# with a citation census and reading a PDF are written for its format and its corpus.
make rules-diff NEW=candidate.md            # OLD= defaults to the tracked rulebook
make rules-impact NEW=candidate.md DATE=2026-09-15 SET="Nom du Set"
make rules-convert PDF=document/New.pdf     # OUT= defaults to var/rules-convert/candidate.md

# Re-measure the deck-analysis numbers the documentation publishes, against the corpus as it stands now.
# Needs the corpus in the database and the CardAst artifacts on disk.
php bin/console riftbound:deck-analyse:remeasure
php bin/console riftbound:deck-analyse:remeasure --coverage   # what no tag measures
make deck-remeasure                                           # the same, with --fail-on-drift

# The corpus baseline, measured and TRACKED (`resources/deck-baseline/{slug}.json`), and one deck situated in it:
# a position is a rank and its denominator, never a grade — voir docs/DECK_ANALYSE.md#ligne-de-base
php bin/console app:deck:baseline --game=riftbound
php bin/console app:deck:position --deck="Zed Champion Deck" --extremes
make deck-baseline                                            # GAME=riftbound by default
make deck-position DECK="Zed Champion Deck"

# The Setup Process on two imported deck lists, stored as snapshot 0 of a new `GameSession`; `--seat1/2` say who
# plays (`human`, `cpu`, `cpu:BEHAVIOUR`). Not idempotent — voir docs/tasks/task-07-decisions-et-orchestration.md
php bin/console riftbound:game:init --deck1="Lux Proving Grounds" --deck2="Zed Champion Deck"
php bin/console riftbound:game:init --deck1=… --deck2=… --seed=42 --dry-run --output=state.json
php bin/console riftbound:game:init --deck1=… --deck2=… --seat1=human --seat2=cpu   # défaut du plugin
php bin/console riftbound:game:init --deck1=… --deck2=… --seat1=human --seat2=cpu:unplayable_first_turn
php bin/console riftbound:game:init --deck1=… --deck2=… --seat2=cpu:0,2   # declared positions

# The same over HTTP: `POST /api/sessions`, then `POST /api/sessions/{id}/advance`, ONE step at a time — both
# cross the same service as the command (.agent/routing.md) — voir docs/tasks/task-07-decisions-et-orchestration.md

# What a Mulligan policy actually does over N matches — a SIMULATED value on its own axis, never written into a KPI
# field — voir src/Plugin/Riftbound/document/deck-analyse/limits.md#on-the-play-deux-decks
php bin/console riftbound:mulligan:measure --deck1=… --deck2=… --mulligan1=unplayable_first_turn --mulligan2=keep
php bin/console riftbound:mulligan:measure --deck1=… --deck2=… --mulligan1=keep --mulligan2=keep --runs=20000

# Replays every mulligan a hand allowed on the same shuffled deck: the oracle is a CEILING, never a strategy,
# and only the gap to it means anything.
php bin/console riftbound:mulligan:oracle --deck1=… --deck2=… --mulligan1=keep --mulligan2=keep --runs=600 --turns=1,2

# Le plan d'un deck, DÉRIVÉ de son étude puis confronté : écrit `Resources/Decks/{slug}.playbook.json` (suivi),
# et retire ce qu'il ne dérive plus — voir docs/tasks/task-14-deriveur-de-playbook-v1.md
php bin/console riftbound:playbook:derive
php bin/console riftbound:playbook:derive --candidates          # de quoi trancher, jamais le verdict
php bin/console riftbound:playbook:derive --deck="Zed Lex 1" --dry-run

# Les PERSONNALITÉS d'IA et leurs poids — voir docs/tasks/task-31-card-scorer.md
php bin/console riftbound:ai:profiles:import
make ai-profiles-import                                       # GAME=riftbound par défaut

# LE SIMULATEUR SANS BASE — voir docs/tasks/task-36-poids-mesures-optimiseur.md
php bin/console riftbound:game:simulate
php bin/console riftbound:game:simulate --runs=30 --behaviour1=best_score:uniform
make game-simulate

# L'OPTIMISEUR GÉNÉTIQUE (phase 5), déterministe par graine, écrit un `AiProfile` `measured` ; `--mutation` décide
# de ce que la recherche peut atteindre — voir docs/tasks/task-36-poids-mesures-optimiseur.md
php bin/console riftbound:ai:optimize --name=lux-v2 --seed=7 --mutation=1.2 --seeds=8
php bin/console riftbound:ai:optimize --dry-run --population=4 --generations=2 --seeds=2 --elites=2
make ai-optimize NAME=lux-v2

# Normalize raw cards.json into cards.normalized.json (does not overwrite cards.json)
php bin/console app:riftbound:cards:normalize

# Discover/catalog symbols used in card text
php bin/console app:riftbound:symbols:discover

# The vocabulary's entry guard: every `[Term]` the corpus prints that no dictionary declares. `--write` APPENDS
# them as `defined: false` and never rewrites an existing entry.
php bin/console riftbound:keywords:discover
php bin/console riftbound:keywords:discover --write
make keywords-discover

# Its twin: a printed keyword reminder found spelled out in full on cards that do NOT carry the keyword. No
# `--write` — voir docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md et docs/CARDAST.md#les-gardes-dentree
php bin/console riftbound:keywords:long-forms
php bin/console riftbound:keywords:long-forms --format=json
make keywords-long-forms

# The exit guard: which mechanics any KPI payload ever mentions — setting one aside is allowed, in silence is not
# (limits.md#mecaniques-ecartees). Every run writes `var/kpi-coverage-run.json`, which the home console reads.
php bin/console riftbound:kpi:coverage
make kpi-coverage

# Le rapport d'accord des positions de référence, sorti 0 quel que soit le verdict — voir docs/tasks/phase-3/E3-evaluateur/4.3-riftbound-scenario-agreement.md
php bin/console riftbound:scenario:agreement --format=markdown   # table | json | markdown ; écrit var/scenario-agreement-run.json
make scenario-agreement

# Le MÊME garde, une couche plus bas : — voir docs/tasks/task-27-en-garde-then-an-additional.md
php bin/console riftbound:effects:coverage
php bin/console riftbound:effects:coverage --refusal=targeting_effect
make effects-coverage

# Ce que le moteur ne sait pas faire, au grain de la CAPACITÉ, ordonné par ce que chaque chantier débloquerait —
# un PLAFOND, jamais un compte promis — voir docs/tasks/task-77-le-backlog-des-mecaniques.md
php bin/console app:mechanics:backlog --game=riftbound
php bin/console app:mechanics:backlog --game=riftbound --format=json
make mechanics-backlog GAME=riftbound

# La REMESURE CPU contre CPU, reproductible (`. — voir docs/tasks/task-23-layers-resolver-la-might-derivee.md
php bin/console riftbound:game:measure
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php bin/console riftbound:game:measure --behaviour1=best_score:uniform --behaviour2=deck_plan
php bin/console riftbound:game:measure --deck1=… --deck2=… --seed=17   # UNE graine — celle qu'un gel nomme (task-147)
make game-measure

# Tests — always through `make`, INSIDE the php container: the host PHP has no `pdo_pgsql`, so `php bin/phpunit`
# there is a permanent red. `SUITE=` loops on one domain; `make test` alone stays the pre-merge signal.
make test                      # les quatre suites, un processus chacune ; un bilan par suite, sortie non nulle si l'une est rouge (ADR 0833)
make test ARGS=tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php
make test SUITE=engine         # un seul domaine : engine | cardast | deck | core
make test-suites-check         # chaque test dans exactement une suite (11 527 = 5054+511+936+5026)
make db-test                   # rebuild the test database (schema + fixtures + cards)

# Les tests JAVASCRIPT — voir docs/tasks/task-17-conteneur-js-playwright.md
make js-install                # une fois, puis après chaque mise à jour du lock
make js-check
make js-test
make db-e2e                    # une fois : la base que l'e2e joue (jamais celle de dev)
make js-e2e                    # le geste de BOUCLE : tout SAUF @long (la partie complète) — 2026-08-21
make e2e-campaign-worker       # le processus qui joue les campagnes lancées par l'e2e, sur sa base ; `js-e2e` et `js-e2e-full` le démarrent
make js-e2e-full               # la suite ENTIÈRE, @long compris — le signal d'avant-merge, seul à
make js-e2e ARGS=e2e/deck-graph.spec.js                             # un seul fichier
make cyberpunk-board-delay     # une partie entière jouée au plateau contre `mcts`, au budget du service : le délai de chaque décision (SEED=16)
make js-e2e-onepiece           # le plateau One Piece à WORKERS=4 workers, Riftbound restant en série (task-241)
make js                        # js-check + js-test, les deux étages sans navigateur

# Local dev stack (Postgres via Doctrine bundle)
make start                     # build + start detached; `make stop` to tear down
```

Two static tools are configured, and neither replaces `make test` or the three `ast-report`
commands as the correctness signal for pipeline changes. Note in particular that
`report-unresolved` alone is **not** that signal any more: it has been at zero on the Rules Text
for a while, so a change that loses meaning without failing to parse is invisible to it. Its 6
remaining lines all sit in the Effect Text section (`section: effect_text`) and are a **named
backlog**, not a moving metric — read the `section` field before concluding anything from a count.

```bash
make stan          # PHPStan level 8, clean — anything it prints is something YOU introduced
make stan-baseline # regenerate the frozen debt; never hand-edit phpstan-baseline.neon
make cs            # PHP-CS-Fixer, in place
make cs-check      # the same, reporting a diff and touching nothing
```

**`phpstan-baseline.neon` is tracked on purpose**, the same reasoning as `resources/deck-baseline/`: what matters
is that it moves. A baseline that **grows** in a diff is a defect being introduced; one that shrinks is debt repaid.
Code written since it was frozen passes level 8 with nothing frozen.

**PHP-CS-Fixer deliberately does not use `@Symfony`**: measured first, it rewrites most of the repository for
opinion, and three of its rules damage it — `no_superfluous_phpdoc_tags` and `phpdoc_to_comment` edit the docblocks
that carry this project's design reasoning. `.php-cs-fixer.dist.php` carries the measurement and the retained set.

## CardAst pipeline architecture (the active area of work)

Riftbound-specific — see `src/Plugin/Riftbound/CLAUDE.md` (loaded automatically when
working in that directory).

## Broader engine layers (designed, not yet built)

Per `docs/PROJECT_GUIDELINES.md`, the intended stack above CardAst is: `CardKnowledge`
(offline per-card metrics + synergy graph) → deck/game-plan analysis → a runtime decision
engine (`LayersResolver`, `EffectExecutor`, `FeatureExtractor`, a depth-1 decision chain
(guideline §7)) → matchup/self-play → snapshot/replay. **Two of those five now exist**:
`EffectExecutor` (task-04, rule 340.1 — it resolves a Chain Item's instructions and, since
task-19's slice 7b, can stop mid-resolution to ask) and `LayersResolver` (task-23, rules
475-482 — an object's current Might, recomputed on every read from printed characteristics,
designations, Buff counters and the stored active effects). `CardKnowledge`, `SearchEngine`
and `SnapshotStore` do not; `src/Plugin/Riftbound/Game/` (`Boardgame`, `Player`, `Zone`,
`Battlefield`, `CardInstance`) is the current MVP game-state model, scoped deliberately to
2-player 1v1 Duel only (no Bo3 Match mode, no Team mode).

What `LayersResolver` deliberately does NOT do is named where the code is, never here:
dependency (480-481) has no producer and no branch — the Trait layer (479.2) is written since
task-149 (schema 1.59, ADR 0082) — see its `#snapshotting` docblock, and `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` for what each would
cost. Snapshotting (479.4.b) is written since task-92 and moves no schema: what the rule remembers
is an amount, and `ActiveEffect::$amount` already carries it.

## Plugin structure convention

Each game plugin under `src/Plugin/{GameName}/` is meant to be self-contained (rules,
cards, prompts, schemas, analyzers, generated knowledge) so the Core never needs
game-specific knowledge. `.junie/agent.riftbound.json` documents the Riftbound plugin's
rulebook sources (`document/RiftboundCoreRules_en_EN.md` is authoritative; the `fr_FR`
version is translation-only) and analysis policies (closed vocabulary, deterministic
output, missing-data → ask rather than guess).