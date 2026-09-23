# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A generic multi-TCG compiler/engine framework (PHP 8.2 / Symfony 7.4), currently focused
entirely on one plugin: **Riftbound**. It is personal R&D, local/non-commercial — no
scalability or multi-tenant concerns. Priority is architectural clarity and
explainability, not raw performance.

The core idea: card rules text is never interpreted at runtime. It's compiled once,
offline, through a pipeline into structured JSON knowledge (`CardAst`), which will later
feed a deterministic AI (explicitly **not** an LLM at runtime) via `CardKnowledge` →
`DeckKnowledge` → `GamePlan` → a Maxn/Expectiminimax search engine. See `README.md` for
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

Riftbound is the only plugin with real code. Two others exist as **rulebooks only** —
`src/Plugin/Magic/` and `src/Plugin/CyberpunkTCG/` hold a `document/` folder and a thirty-line
import command, nothing else: no card entity, no corpus, none of the four plugin interfaces.
That is enough to give them a `game` row and a navigable rulebook, and it is deliberately the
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
| Riftbound | `document/RiftboundCoreRules_en_EN.md` (2 484 l.) | `document/RULES_INDEX.md` + `document/sections/` (45 f.) | `src/Plugin/Riftbound/CLAUDE.md` |
| Magic | `document/magic_comp_rules_2020260619.txt` (9 367 l.) | — | — |
| Cyberpunk TCG | `document/RULE_Cyberpunk_TCG_EN_2026.md` (1 005 l., Comprehensive Rules officielles, « SEP 1, 2026 ») | `document/RULES_INDEX.md` + `document/sections/` (11 f.) | `src/Plugin/CyberpunkTCG/CLAUDE.md` |

**Seul Magic n'a ni index ni guide de recherche** : personne ne travaille encore contre lui, il
est en base (`make db`) et se consulte par `/rules` ou `/api/rules/{jeu}/{numéro}` — le bon accès
tant qu'il n'y a pas de code à écrire contre.

**Cyberpunk a ses trois fichiers depuis le 2026-09-13 et n'est toujours PAS en base** (décision
Raulnet, 2026-09-04) : son document officiel a remplacé le 2026-09-03 une restitution non
officielle que le parseur numéroté savait lire, et sa numérotation à lui ne l'est pas —
`cyberpunk:rules:import` est débranché de `make db` et le dit dans son docblock. Cela reste de la
**documentation seule**, aucune règle n'est implémentée et aucun test PHP ne la lit ; ce qui a
changé est qu'elle se **cherche** — un index dérivé, onze chapitres découpés, et un guide qui dit
le piège de son format. Son outillage vit dans `tools/rules/cyberpunk/` et **n'importe rien de
celui de Riftbound** ([ADR 0064](docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) :
ce qui se partage entre deux jeux est le contrat `make rules-index GAME=…`, jamais une fonction.

Le jour où Magic devient un chantier, il lui faut ses trois fichiers de la même façon — sous son
nom, avec son propre `tools/rules/magic/` —, pas une extension de cette section.

Two consequences worth stating, because both have been got wrong before:

- **No rulebook is auto-loaded.** Only the twelve `.agent/*.md` below are. A 2 484-line
  rulebook is consulted by `grep`, never read whole — its index exists to make that one jump
  instead of an exploratory search. **By number and never by line**: an index anchored on line
  numbers goes stale in silence the day the document gains a line, and slicing by line is what
  every plugin's index stopped doing on 2026-08-26. `make rules-index GAME=…` regenerates one,
  `make rules-check` fails when it no longer matches its source — **and without `GAME` it checks
  every plugin that has a rulebook tooling**, which is the pre-merge gate.

  **The "never read whole" is BOUNDED BY STRUCTURE and not only by this sentence**: Riftbound's
  rulebook is also derived into one file per section (`document/sections/`, 45 files), so a `Read`
  that skips the index costs ~760 tokens at the median instead of the ~87 000 the whole document
  costs. It is a derived COPY — verbatim, the single file stays the parser's source — and `grep`
  by number stays the first access.
- **This file must not cite a rule number.** The moment the root explains what some numbered
  rule does, a second game inherits a claim that is false for it. Rule numbers belong in the
  plugin that owns them, or in code docblocks under that plugin — and this bullet deliberately
  names none.

  **⚠️ AND THIS FILE STILL BREAKS ITS OWN RULE, though far less.** The check is
  `docs/rules-citations.md`, which counts and lists every citation with its line — **14 today**,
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
@.agent/routing.md
@.agent/frontend.md
@.agent/database.md
@.agent/ai.md
@.agent/lua.md
@.agent/roadmap.md
@.agent/moteur.md
@.agent/plan-de-deck.md
@.agent/plateau.md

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

# Load a game's rulebook into the database — one row per numbered entry, so that every rule
# the project cites by number is something the UI and the API can link to.
# Wired into `make db` after `riftbound:game:create`. Idempotent.
# `--dry-run` parses and reports without writing: how many rules, how many cross-references
# resolved and dangling, and the REVISION the document declares — which the import now stores on
# the game (`rules_version`) and `/rules` and `GET /api/rules/{game}` both serve, so that a screen
# says which document its rules came from. Written by the reference locale only: a translation
# reports its own revision without establishing it.
php bin/console riftbound:rules:import
php bin/console riftbound:rules:import --dry-run
php bin/console riftbound:rules:import --locale=fr_FR --dry-run   # translation only, not wired in
php bin/console magic:rules:import                                # 3 153 rules, its own parser
php bin/console cyberpunk:rules:import --dry-run                  # UNWIRED: 0 rules on the official document, see its docblock
make rules-import GAME=riftbound
make rules-import-all                                             # magic only since 2026-09-04

# The rule INDEX of a game — voir docs/tasks/task-45-index-par-numero-de-regle.md
# Resolved by GAME=: each plugin carries its own recipe (tools/rules/{plugin}/rules.mk) and shares
# nothing with another's (ADR 0064). Without GAME, rules-check verifies EVERY plugin.
make rules-index GAME=riftbound
make rules-index GAME=cyberpunk
make rules-check
# The next three are RIFTBOUND's own and take no GAME=: comparing two revisions, crossing a diff
# with a citation census and reading a PDF are written for its format and its corpus.
make rules-diff NEW=candidate.md            # OLD= defaults to the tracked rulebook
make rules-impact NEW=candidate.md DATE=2026-09-15 SET="Nom du Set"
make rules-convert PDF=document/New.pdf     # OUT= defaults to var/rules-convert/candidate.md

# Re-measure the deck-analysis numbers the documentation publishes, against the corpus as it
# stands now. The unit tests run on fixtures on purpose, so nothing else checks those numbers:
# a CardAst grammar fix has already moved a published value with no test going red. Needs the
# corpus in the database and the CardAst artifacts on disk.
php bin/console riftbound:deck-analyse:remeasure
php bin/console riftbound:deck-analyse:remeasure --coverage   # what no tag measures
make deck-remeasure                                           # the same, with --fail-on-drift

# The corpus baseline — the only kind of threshold this project allows, because it is
# measured rather than chosen. `app:deck:baseline` distributes every comparable KPI field
# across a game's whole deck corpus into a TRACKED file (`resources/deck-baseline/{slug}.json`),
# and `app:deck:position` situates one deck in it. The file is tracked on purpose: a
# distribution that moves without a deck being added means a KPI answer moved, and the diff
# is the only thing that says so. Both commands are generic — no game is named in either.
# A position is a rank and its denominator, never a grade: there is no `severity`, no colour
# and no score anywhere in the payload, and a test asserts that absence.
php bin/console app:deck:baseline --game=riftbound
php bin/console app:deck:position --deck="Zed Champion Deck" --extremes
make deck-baseline                                            # GAME=riftbound by default
make deck-position DECK="Zed Champion Deck"

# The Setup Process run on two imported deck lists, stored as snapshot 0 of a new
# `GameSession`. The first thing in this project to produce a *game* rather than an analysis,
# and the first caller `src/Plugin/Riftbound/Game/` ever had.
# A SESSION ALWAYS STOPS AT RULE 116, whatever its seats hold. The Mulligan is a player decision
# and a session that took it for a human seat would not be that player's game, so rule 117 is a
# STEP of the match, applied seat by seat on a Boardgame reread from a snapshot. Rule 118 stays
# out, and `SessionStatus::Setup` is a finished state for what it claims to be.
# `--seat1/2` say WHO plays: `human` (the default) waits to be asked, `cpu:BEHAVIOUR` names the
# strategy that will answer for it — a policy name or hand positions, resolved at creation so a
# typo fails while you are still reading the command line. Bare `cpu` takes the plugin's default
# (`deck_plan`), same as the creation screen, which no longer asks: a mulligan policy is an engine
# decision, not a player preference. The `cpu:NAME` form stays because THIS command measures, and
# a measurement names the strategy it compares.
# The one-shot 110 → 117 path is untouched and is `RiftboundGameSetup`'s own: both seats or
# neither, no session, 7 000 matches/s — what `riftbound:mulligan:measure` calls.
# Not idempotent, unlike every other command here: two runs of one seed are two matches that
# start alike, not one match imported twice.
# Determinism is per named operation, not per game: `Boardgame::randomizerFor('shuffle:…')`
# derives its own stream from the seed, so a snapshot resumes without anyone counting how
# much randomness a shuffle consumed — which is exactly what the previous mechanism could
# not do, and why no snapshot written before it would have been replayable. Rule 416.5's random
# recycle order is one of those streams, so a two-card mulligan shifts nothing else.
php bin/console riftbound:game:init --deck1="Lux Proving Grounds" --deck2="Zed Champion Deck"
php bin/console riftbound:game:init --deck1=… --deck2=… --seed=42 --dry-run --output=state.json
php bin/console riftbound:game:init --deck1=… --deck2=… --seat1=human --seat2=cpu   # défaut du plugin
php bin/console riftbound:game:init --deck1=… --deck2=… --seat1=human --seat2=cpu:unplayable_first_turn
php bin/console riftbound:game:init --deck1=… --deck2=… --seat2=cpu:0,2   # declared positions

# The same thing over HTTP: `POST /api/sessions` with {seats: [{deck, controller?, behaviour?,
# name?}, …], seed?, matchId?} — decks by id there, by name on the command line. `seats` is
# ORDERED: a seat's index in the array is its position in the game state. Neither one mounts the round
# itself: both call `RiftboundStartGameSession`, which is the whole point. The project's strategy
# (analysis → simulation → real games) only holds if the three paths cross the SAME service, so a
# second way to start a match would make them incomparable. `--dry-run` is the one path that skips
# it, calling `RiftboundGameSetup` alone — the game rule with no session, which is exactly what the
# simulator calls.
#
# WHAT COMES AFTER 118 IS ASKED FOR ONE STEP AT A TIME. `POST /api/sessions/{id}/advance` performs
# exactly ONE thing that happens without anyone being asked — a CPU seat's decision, or a task the
# rules make Outstanding (ready, score, channel, draw, expire) — and returns it with the state it
# produced. The client calls again while a step comes back, which gives the browser the RHYTHM
# without giving it the DECISION. Neither creation nor `POST /action` advances anything any more:
# one way to play a step, or a `201` would return a state that is neither the setup's nor the
# game's. Every step writes its own snapshot, so the sequence of states IS the stream a replay will
# play back — which is why there is no `events[]` beside it (`docs/getdesign.md` §12.12 forbids the
# two structures). The turn engine itself (`Game/Turn/`) is a pure function of a `Boardgame`: eight
# positions derived from `Phase::cases()`, seven carrying a task and one — the Main Phase — waiting
# on a player, whose only legal action is rule 305. What each position does NOT do yet, and why, is
# in the plugin: `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#structure-du-tour`.

# What a Mulligan policy actually does over N matches, against the closed form — a SIMULATED
# value, on its own axis, never written into a KPI field. KPI 3 and KPI 11 answer `after[0..2]`,
# three probabilities under a mulligan IMPOSED from outside and exact given that; a player
# decides m by looking at their hand, so this reports one number plus **the distribution of m**,
# which no hypergeometric produces. Every match is a real `RiftboundGameSetup` run, ~7000/s.
# It prints its own throughput so the next `--runs` is an argument rather than a guess.
# FOUR blocks: two seats x two sides of the turn order. The side keys a measurement rather than
# being averaged inside one, because 485.7 gives the seat going second an extra rune and the
# policy READS that number — so the same deck faces two different decisions. Measured: one rune
# is worth +0.25 keepable on one corpus deck, and the same list mulligans 1.44 cards instead of
# 1.83 when it has it. `onThePlay` therefore cannot be true for both seats of one match; the
# whole finding is in `document/deck-analyse/limits.md#on-the-play-deux-decks`.
php bin/console riftbound:mulligan:measure --deck1=… --deck2=… --mulligan1=unplayable_first_turn --mulligan2=keep
php bin/console riftbound:mulligan:measure --deck1=… --deck2=… --mulligan1=keep --mulligan2=keep --runs=20000

# Replays EVERY mulligan a hand allowed on the same shuffled deck — eleven branches, since
# setting one card aside means choosing which and two means choosing which two — and reports how
# far a policy fell short of the best of them. The oracle picks by looking at the deck: it is a
# CEILING, never a strategy, and the command warns so on every run. Only the gap means anything.
# Measured: `keep` costs +0.1404 turn-1 playability on one corpus deck, while
# `unplayable_first_turn` is optimal in hindsight on 100% of hands — and the criterion saturates
# by turn 2, which is the strongest argument for roadmap étape 10 (a criterion per deck plan).
php bin/console riftbound:mulligan:oracle --deck1=… --deck2=… --mulligan1=keep --mulligan2=keep --runs=600 --turns=1,2

# Le plan d'un deck, DÉRIVÉ de son étude puis confronté (`.agent/plan-de-deck.md`, « Le cycle du plan »).
# Produit `Resources/Decks/{slug}.playbook.json` — la chaîne nommée par l'inventaire de chaînes, le
# critère au point `d0` de sa courbe, et un bloc `derivedFrom` qui cite la mesure de CHAQUE valeur.
# Fichiers SUIVIS dans git, même raisonnement que `resources/deck-baseline/` : ce qui compte est
# qu'ils bougent quand l'étude bouge. Deux passages ne produisent aucun diff — `derivedAt` date le
# CONTENU et non le passage, sans quoi un fichier suivi bougerait tous les jours pour rien.
# QUELLE chaîne un deck joue est MESURÉ, jamais choisi : les candidates sont bornées à la nature
# `trigger_enabling` (ce que l'étude appelle une chaîne — les clefs de zone/ressource sont des
# appariements de COÛT), la retenue est celle au plus haut plafond, et l'égalité se départage par la
# probabilité d'assemblage. 25 decks sur 37 ont un playbook ; les 12 autres n'ont aucune chaîne
# retenue et n'en obtiennent pas — un aveu, pas un plan par défaut. Un ex æquo sur les DEUX mesures
# reste un refus bruyant (aucun deck n'y tombe). `--candidates` publie la comparaison sans classer
# de colonne.
# Cinq motifs écartent une chaîne, tous mesurés : une nature qui n'est pas un déclenchement, un
# lien que l'étape 14.1 démontre INERTE (tous ses couples nominaux — les deux bouts partagent un
# événement sans jamais se déclencher ; les liens indéterminés, eux, restent éligibles : un trou de
# grammaire ne décide pas d'un plan), un lien qui vit par des cartes qu'AUCUNE MAIN ne tire (toutes
# les cartes comptées d'une extrémité sont nominales, ses seuls couples vivants étant au sideboard),
# une extrémité qu'aucune main ne peut tirer (le critère mulliganerait à l'infini après elle), et
# deux extrémités qui sont la même carte (le KPI refuse de la chiffrer).
# IL RETIRE AUSSI CE QU'IL NE DÉRIVE PLUS : un playbook qui survit à sa dérivation se lit comme un
# plan courant, et le loader ne saurait pas faire la différence.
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

# L'OPTIMISEUR GÉNÉTIQUE (phase 5) — le premier écrivain de `provenance: measured` du dépôt.
# N individus (un vecteur de poids chacun), G générations, sélection par TAUX DE VICTOIRE SEUL
# (⚖️ n°3 — la longueur est mesurée et publiée à côté, jamais pesée), croisement uniforme, mutation
# gaussienne signée. SYNCHRONE (⚖️ n°2) : un run par défaut coûte 576 parties, ~3,5 min.
# DÉTERMINISTE : tout le hasard vient d'un `Randomizer` dérivé de la graine du run par opération
# NOMMÉE, donc deux runs de même graine sont le même run — sans quoi un poids `measured` serait un
# nombre que personne ne sait refaire. Un test le tient dans les deux sens.
# IL ÉCRIT `optimizer_runs`, `heuristic_snapshots` (la courbe, une ligne par génération) et un
# `AiProfile` jouable dans la foulée par `--behaviour1=best_score:{nom}`, chez `game:measure` comme
# sur `POST /api/sessions`. Un nom inconnu reste refusé en `422` à la création.
# LES CINQ RÉGLAGES SONT EXPOSÉS et étiquetés `design` : ce ne sont ni des rangs dans une
# distribution ni des affirmations sur le jeu, mais les réglages d'un algorithme de RECHERCHE — ils
# ne décident d'aucun coup. Le coût est publié AVANT le run, ce qui permet de dire non.
# ⚠️ `--mutation` DÉCIDE DE CE QUE LA RECHERCHE PEUT ATTEINDRE, et le premier run réel l'a montré :
# la population part d'`uniform` (poids à +1), donc à σ 0,35 un poids NÉGATIF — le seul qui exprime
# « poser avant bouger » — n'est atteint qu'à ~3σ. Huit générations à 0,35 rendent `uniform`
# inchangé, courbe plate ; à σ 1,2 la courbe monte de 0,25 à 0,875. Ce n'était pas un manque de
# générations mais un PAS TROP COURT.
# LE RÉSULTAT MESURÉ EST PUBLIÉ TEL QUEL : .agent/mesures.md#duree-cpu-36.
php bin/console riftbound:ai:optimize --name=lux-v2 --seed=7 --mutation=1.2 --seeds=8
php bin/console riftbound:ai:optimize --dry-run --population=4 --generations=2 --seeds=2 --elites=2
make ai-optimize NAME=lux-v2

# Normalize raw cards.json into cards.normalized.json (does not overwrite cards.json)
php bin/console app:riftbound:cards:normalize

# Discover/catalog symbols used in card text
php bin/console app:riftbound:symbols:discover

# The vocabulary's entry guard: every `[Term]` the corpus prints, and the ones no dictionary
# declares. A set arrives with new keywords and nothing announces them — `Empower` and
# `Empowered` came with Vendetta and were added by hand. Consults ALL THREE mechanic
# dictionaries (Keyword/Effect/Event), because `[Burn 1]` is a game action (rule 440) and
# reporting it as a missing keyword would create a duplicate under the wrong category.
# `--write` APPENDS the unknown ones as `defined: false` / `category: UNRESOLVED` and never
# rewrites an existing entry — a generated pass may add, never erase a human decision.
php bin/console riftbound:keywords:discover
php bin/console riftbound:keywords:discover --write
make keywords-discover

# ITS TWIN, and the symmetrical blind spot: a set arrives with a keyword that RENAMES a long form
# already printed. Three sets preceded the keyword the fourth introduced, and their cards spell out
# in full what the keyword's reminder says in brackets — the grammar read them as two different
# things, and everything downstream (the engine, the coverage, the backlog, the interaction index,
# the KPI) saw them as different. This one takes every printed reminder, looks for it sentence by
# sentence in the rules text of the cards that do NOT carry the keyword, and publishes
# {keyword, rule, card, phrase}. THREE GUARDS, each citing a rule, take a bare search from 500+
# pairs to six — see docs/CARDAST.md#les-gardes-dentree for what each one refuses and why.
# NO --write, and that is the difference with its twin: the term is already in the dictionary; what
# is missing is that the GRAMMAR read the long form as the keyword, and a grammar is not written
# from a command. It also publishes the 27 named game actions the corpus never prints in brackets,
# as OUT OF ITS REACH — so that a "0" reads "nobody looked" rather than "there is none".
php bin/console riftbound:keywords:long-forms
php bin/console riftbound:keywords:long-forms --format=json
make keywords-long-forms

# And the exit guard, its counterpart: which of those mechanics any KPI payload ever mentions.
# 115 entries across the three vocabularies, 86 set aside today. Setting one aside is allowed;
# setting it aside in silence is not — see document/deck-analyse/limits.md#mecaniques-ecartees.
# EVERY run also writes `var/kpi-coverage-run.json` — counts and set-aside ids, nothing else —
# and that journal is what the home console displays. Same contract as `var/cardast-run.json`:
# the screen reads a measurement, it never recomputes one (this command analyses all 37 decks
# and scans all 1 180 artifacts). `--output` stays yours and writes elsewhere; the two paths
# are distinct on purpose, since `--output=var/kpi-coverage.json` is a documented line above.
php bin/console riftbound:kpi:coverage
make kpi-coverage

# Le MÊME garde, une couche plus bas : — voir docs/tasks/task-27-en-garde-then-an-additional.md
php bin/console riftbound:effects:coverage
php bin/console riftbound:effects:coverage --refusal=targeting_effect
make effects-coverage

# Et le MÊME corpus au grain de la CAPACITÉ : ce que le moteur ne sait pas faire, ordonné par ce
# que chaque chantier débloquerait — voir docs/tasks/task-77-le-backlog-des-mecaniques.md
# La couverture compte le PREMIER refus de chaque carte, donc une carte à trois obstacles n'y
# figure que sous le premier : écrire une mécanique fait entrer moins de cartes que son compte, et
# le reste tombe sur la colonne suivante. Cette commande compte un verdict par CAPACITÉ, ce qui
# permet de dire « cette mécanique est le seul obstacle de ces N cartes ».
# ⚠️ CE NOMBRE EST UN PLAFOND, et le rapport le dit à chaque passage : un compilateur s'arrête au
# premier refus de chaque capacité, donc une seconde forme peut attendre derrière la première. Il
# ORDONNE des chantiers, il ne promet aucun compte — la stance de `mulligan:oracle`. Seule la
# colonne « première » est comparable ligne à ligne avec `effects-coverage`, les deux traversant
# le même service d'énumération.
# Générique comme `app:deck:baseline` : aucun jeu n'est nommé dans la commande, et un jeu sans
# implémentation sort en code NON NUL avec son message plutôt qu'avec un rapport vide — « ce jeu
# ne dérive rien » et « ce jeu n'a rien à dériver » sont deux réponses opposées.
# Trois sources en un tableau, qui se RECOUVRENT volontairement (trois lectures d'un même corpus,
# jamais trois populations à sommer) : les familles x détails de refus, les effets du dictionnaire
# sans handler avec leurs nœuds au corpus, et les événements sans émetteur avec leur règle.
# Il écrit toujours `var/mechanics-backlog-{slug}.md` (le rapport, cartes comprises) et
# `var/mechanics-backlog-{slug}-run.json` (des comptes seuls, le contrat de
# `var/effects-coverage-run.json`). Régénérés, jamais suivis : c'est une mesure.
php bin/console app:mechanics:backlog --game=riftbound
php bin/console app:mechanics:backlog --game=riftbound --format=json
make mechanics-backlog GAME=riftbound

# La REMESURE CPU contre CPU, reproductible (`. — voir docs/tasks/task-23-layers-resolver-la-might-derivee.md
php bin/console riftbound:game:measure
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php bin/console riftbound:game:measure --behaviour1=best_score:uniform --behaviour2=deck_plan
php bin/console riftbound:game:measure --deck1=… --deck2=… --seed=17   # UNE graine — celle qu'un gel nomme (task-147)
make game-measure

# Tests — always through `make`, which runs them INSIDE the php container.
# The host PHP has no `pdo_pgsql`: `php bin/phpunit` from here reports
# `596 tests, 19089 assertions, 38 errors` — every one of them a `could not find driver`
# that reads exactly like a real failure. In the container: `596 tests, 19350 assertions, OK`.
# Those 261 assertions are the DB-backed tests, and on the host they never run at all, so a
# host run is not a weaker signal — it is a permanent red that would hide a real one.
# `make test` also passes APP_ENV=test explicitly; see the comment on the target for why
# the container's own APP_ENV=dev otherwise wins and kills every functional test.
#
# `SUITE=` ne lance QU'UN DOMAINE — quatre suites découpées par répertoire dans
# `phpunit.dist.xml` : `engine` (le moteur de partie, les sessions, `/api/sessions`),
# `cardast` (la grammaire, l'import de cartes, les commandes), `deck` (KPI, analyse,
# playbooks, légalité), `core` (cartes, règlement, Twig, Magic). Mesuré : `core` 0,9 s,
# `cardast` 2,0 s, `deck` 6,4 s, `engine` 54,9 s, contre 44,5 s pour tout (63 s à 1 824 tests).
# `make test` seul lance TOUTES les suites et reste le signal avant tout merge — `SUITE=`
# ne sert qu'à reboucler pendant une tranche. Le piège du découpage est un fichier rangé
# dans zéro suite (il ne rougit plus qu'au passage complet) ou dans deux (le total ment) :
# `make test-suites-check` compare la somme des suites au total et échoue dans les deux cas.
make test
make test ARGS=tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php
make test SUITE=engine         # un seul domaine : engine | cardast | deck | core
make test-suites-check         # chaque test dans exactement une suite (2 091 = 1274+217+499+101)
make db-test                   # rebuild the test database (schema + fixtures + cards)

# Les tests JAVASCRIPT — voir docs/tasks/task-17-conteneur-js-playwright.md
make js-install                # une fois, puis après chaque mise à jour du lock
make js-check
make js-test
make db-e2e                    # une fois : la base que l'e2e joue (jamais celle de dev)
make js-e2e                    # le geste de BOUCLE : tout SAUF @long (la partie complète) — 2026-08-21
make js-e2e-full               # la suite ENTIÈRE, @long compris — le signal d'avant-merge, seul à
make js-e2e ARGS=e2e/deck-graph.spec.js                             # un seul fichier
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

**`phpstan-baseline.neon` is tracked on purpose**, the same reasoning as
`resources/deck-baseline/`: what matters is not its contents but that it moves. A baseline that
**grows** in a diff is a defect being introduced; one that shrinks is debt repaid. It froze 772
pre-existing findings at level 8 so that new code could be held to that level from day one —
and the code written since passes level 8 with nothing frozen.

**PHP-CS-Fixer deliberately does not use `@Symfony`.** That ruleset was measured first: it
rewrites 226 of the 286 PHP files, mostly opinion (`yoda_style` 165 files, `concat_space` 70),
and three of its rules actively damage this repository — `no_superfluous_phpdoc_tags` deletes
the array-shape annotations that are the only written record of a payload's shape, and
`phpdoc_to_comment` demotes docblocks to comments. In a project whose design reasoning lives in
docblocks, a formatter must not edit documentation. The retained set is whitespace, imports and
dead-annotation removal — 42 files, no docblock rule. `.php-cs-fixer.dist.php` carries this
reasoning next to the config, including why `php_unit_method_casing` stays off.

## CardAst pipeline architecture (the active area of work)

Riftbound-specific — see `src/Plugin/Riftbound/CLAUDE.md` (loaded automatically when
working in that directory).

## Broader engine layers (designed, not yet built)

Per `docs/PROJECT_GUIDELINES.md`, the intended stack above CardAst is: `CardKnowledge`
(offline per-card metrics + synergy graph) → deck/game-plan analysis → a runtime decision
engine (`LayersResolver`, `EffectExecutor`, `FeatureExtractor`, Maxn/Expectiminimax +
PIMC search) → matchup/self-play → snapshot/replay. **Two of those five now exist**:
`EffectExecutor` (task-04, rule 340.1 — it resolves a Chain Item's instructions and, since
task-19's slice 7b, can stop mid-resolution to ask) and `LayersResolver` (task-23, rules
473-480 — an object's current Might, recomputed on every read from printed characteristics,
designations, Buff counters and the stored active effects). `CardKnowledge`, `SearchEngine`
and `SnapshotStore` do not; `src/Plugin/Riftbound/Game/` (`Boardgame`, `Player`, `Zone`,
`Battlefield`, `CardInstance`) is the current MVP game-state model, scoped deliberately to
2-player 1v1 Duel only (no Bo3 Match mode, no Team mode).

What `LayersResolver` deliberately does NOT do is named where the code is, never here:
dependency (478-479) has no producer and no branch — the Trait layer (477.1) is written since
task-149 (schema 1.59, ADR 0082) — see its `#snapshotting` docblock, and `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` for what each would
cost. Snapshotting (477.3.b) is written since task-92 and moves no schema: what the rule remembers
is an amount, and `ActiveEffect::$amount` already carries it.

## Plugin structure convention

Each game plugin under `src/Plugin/{GameName}/` is meant to be self-contained (rules,
cards, prompts, schemas, analyzers, generated knowledge) so the Core never needs
game-specific knowledge. `.junie/agent.riftbound.json` documents the Riftbound plugin's
rulebook sources (`document/RiftboundCoreRules_en_EN.md` is authoritative; the `fr_FR`
version is translation-only) and analysis policies (closed vocabulary, deterministic
output, missing-data → ask rather than guess).