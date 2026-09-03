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
(`src/Core`) is intentionally minimal/generic — game logic must never leak into it. Its
contracts are `DeckAnalyseInterface`, `JsonSchemaValidatorInterface` and the stateless
`Hypergeometric`.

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
| Cyberpunk TCG | `document/CyberpunkTCG_CoreRules_EN.md` (835 l.) | — | — |

Les deux derniers n'ont **ni index ni guide de recherche** : personne ne travaille encore
contre eux. Ils sont en base (`make db`) et se consultent par `/rules` ou
`/api/rules/{jeu}/{numéro}`, ce qui est le bon accès tant qu'il n'y a pas de code à écrire
contre. Le jour où l'un devient un chantier, il lui faut ses trois fichiers comme Riftbound,
pas une extension de cette section. Attention pour Cyberpunk : son règlement est une
restitution **non officielle** du Gameplay Guide, et les règles qu'il a dû extrapoler portent
`**[E]**` dans leur propre texte — ne jamais citer une règle `[E]` comme si elle faisait
autorité.

Two consequences worth stating, because both have been got wrong before:

- **No rulebook is auto-loaded.** Only the twelve `.agent/*.md` below are. A 2 484-line
  rulebook is consulted by `grep`, never read whole — its index exists to make that one jump
  instead of an exploratory search. **By number and never by line**: an index anchored on line
  numbers goes stale in silence the day the document gains a line, and slicing by line is what
  every plugin's index stopped doing on 2026-08-26. `make rules-index` regenerates one,
  `make rules-check` fails when it no longer matches its source.

  **Since 2026-08-29 the "never read whole" is BOUNDED BY STRUCTURE and not only by this
  sentence**: Riftbound's rulebook is also derived into one file per section
  (`document/sections/`, 45 files), so a `Read` that skips the index costs ~760 tokens at the
  median instead of the ~87 000 the whole document costs. It is a derived COPY — verbatim, the
  single file stays the parser's source — and `grep` by number stays the first access.
- **This file must not cite a rule number.** The moment the root explains what some numbered
  rule does, a second game inherits a claim that is false for it. Rule numbers belong in the
  plugin that owns them, or in code docblocks under that plugin — and this bullet deliberately
  names none.

  **⚠️ AND THIS FILE BREAKS ITS OWN RULE, measured on 2026-08-27 (task-47).** The check used to
  be "a grep" that nobody ran; it is now `docs/rules-citations.md`, which counts and lists every
  one of them with its line — **all of them in the `## Commands` block**, where the comments on
  `effects:coverage` and `game:measure` grew into a running log of engine work. It is published
  as its own section of that report and **not corrected here**: rewriting those comments is an
  editorial pass on the block, not a by-product of a census. What the measurement changes is that
  the gap can no longer grow unseen.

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

Note : `.agent/mesures.md` existe depuis le 2026-09-02 et n'est **PAS** importé ici — c'est la
moitié mesurée de `.agent/moteur.md` (les remesures datées, `#duree-cpu-NN` et `#…-remesure`), qui
se consulte **à la demande** par `grep` sur son ancre plutôt que d'être chargée à chaque session.

Note : `.agent/lua.md` décrit une couche runtime pas encore implémentée (exécution de la
logique des effets de cartes), distincte du pipeline CardAst ci-dessous qui, lui, sert au
calcul des coups par l'IA (offline).

## Commands

```bash
# Run the full CardAst generation pipeline (parses card rules text -> AST JSON per card)
php bin/console riftbound:ast:generate --show-diagnostics
php bin/console riftbound:ast:generate --card-id ogn-XXX-298 --show-diagnostics

# The three CardAst health reports — run all of them before/after any grammar change, and
# measure the whole corpus, not just the card you touched.
#   report-unresolved: nodes the grammar could not build at all. ZERO on the Rules Text, and it
#                      MUST stay there. It is no longer zero corpus-wide since 2026-08-17: the
#                      Effect Text (rule 136) became its own artifact section that day, and **6
#                      diagnostics on 5 cards** live in it — every one carries `section:
#                      effect_text`, which is exactly what that field is for. A diagnostic that
#                      appears with `section: rules_text` is a regression; one in the other
#                      section is a text the grammar does not found yet, listed by name in the
#                      task-20 report and awaiting a decision, never a silent guess.
#   report-unparsed:   nodes it did build while dropping part of their text into
#                      `_unparsedContext`. Also ZERO since 2026-08-06 — it went 21.4% ->
#                      15.2% -> 8.2% -> 0 (docs/CARDAST.md). It is therefore a SECOND
#                      regression guard now, not a progress metric: it must stay silent
#                      too, and it can no longer tell you whether a change helped.
#   ALL THREE AT ZERO IS NOT "THE CORPUS IS CORRECT". A structurally valid artifact can be
#   semantically wrong, and nothing here looks for a schema field left `null` that should be
#   filled. The cost-reduction grammar was instrumented on 2026-08-07 for exactly that:
#   the two cards read by hand (`Battering Ram`, `Shadowblade Lurker`) turned out to be
#   **11**, the nine others found only by the site nobody had asked for. Fixed the same day
#   (12 artifacts), leaving one card whose condition nothing can represent. report-gaps
#   therefore sits at SIX SILENT_DISCARD sites and NOT at zero, on purpose: it is what a
#   priced, named loss looks like, and the CARD counts must go DOWN, never up. Adding a
#   site is how a loss stops being invisible — never delete one to get the report green.
#   The third site (TriggerClauseParser::subjectRestriction, 93 cards, 2026-08-13) is the
#   biggest ever priced, and it proved the warning above the hard way: the trigger-subject
#   grammar found ~300 trigger restrictions being dropped with ALL THREE reports silent —
#   the parser put the rest of the clause in `_unparsedContext`, and the assembler never
#   wrote that field into the artifact report-unparsed reads.
#   A FOURTH site since 2026-08-25 (task-27): ModifierGrantParser::trailingClause, 13 cards,
#   the second most expensive. It prices whatever follows an arithmetic grant's amount and
#   that nothing reads. It was posted for ONE card — `En Garde`, whose "then an additional
#   +1 [M] this turn if …" vanished whole — and instrumenting it found FOURTEEN, across TEN
#   unrelated idioms; the card it was posted for was one line in fourteen, and is repaired in
#   the same commit (hence 13). Two things it teaches, both new: a site can price losses that
#   point in OPPOSITE directions — `En Garde` applied LESS than its card, while five others
#   ("Other friendly units have +1 Might HERE") apply MORE, the unsafe way — and three cards
#   were deliberately EXCLUDED from the tariff ("(including me)", whose meaning the model
#   already carries), because a site that over-reports by three is exactly the kind of wrong
#   number this journal exists to prevent.
#   IT IS DOWN TO **8 CARDS** SINCE 2026-08-29 (task-43, slice 1), and the five that left are
#   exactly the ones that were losing in the UNSAFE direction — "Other friendly units have
#   +1 Might HERE" (`Darius, Executioner` x4, `Garen, Commander`), whose artifact wrote a
#   GLOBAL bonus where the card bounds it to a Location. The word is now handed back to the
#   TARGET, under a predicate the corpus already carries on 102 artifacts and the engine
#   already reads. A SITE GOES DOWN BECAUSE A LOSS WAS REPAIRED, never because it stopped
#   being counted: the three other sites are untouched, tete pour tete, and the eight that
#   remain are eight other idioms — the site was never one loss, it was ten.
#   NOTHING ELSE MOVED, and that is the measurement rather than a hope: exactly 5 artifacts
#   differ corpus-wide (one line each, purely additive), and `effects:coverage --format=json`
#   is identical TO THE BYTE — 19 / 123 / 1 038. A grammar that says MORE does not make the
#   engine play more: these five stay refused under `unsupported_ability: static`, which is
#   what slices 2 to 4 of that task are for.
#   See document/deck-analyse/roadmap.md#etape-11-onze.
#   report-gaps:       everything the pipeline skipped, dropped, collapsed or left
#                      unresolved, WITH the cards. Half of it is read from the run journal
#                      `riftbound:ast:generate` writes on EVERY run (var/cardast-run.json):
#                      a card the generator gave up on and why, an id the corpus lists
#                      twice, and every clause a parser consumes ON PURPOSE without
#                      representing it (SILENT_DISCARD — instrumenting it priced the bare
#                      `here` skip at 77 cards and got it fixed). The other half is a scan — orphan
#                      artifacts, and a pronoun whose antecedent was never resolved.
php bin/console app:riftbound:cards:report-unresolved --limit=20
php bin/console app:riftbound:cards:report-unparsed --limit=20 --effect=channel
php bin/console app:riftbound:cards:report-gaps --category=DANGLING_REFERENCE
make ast-report                # all three at once, inside the container
make ast-gaps                  # full gap report written to var/cardast-gaps.md
# all support: --format --output=FILE --fail-on-find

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
php bin/console cyberpunk:rules:import                            # and `--locale=fr_FR`, aligned
make rules-import GAME=riftbound
make rules-import-all                                             # magic + cyberpunk (en + fr)

# The rule INDEX of a game — derived from its rulebook, never hand-edited, and anchored on rule
# NUMBERS rather than line numbers (task-45). `tools/rules/*.py` is standard Python 3 and runs on
# the HOST: a rulebook is a file, not application data. The one exception is named below —
# `rules-convert`, because reading a PDF is the one thing standard Python cannot do.
#   rules-index  regenerates the THREE derived artifacts of the rulebook:
#                `document/RULES_INDEX.md` (header included), `document/sections/` — the rulebook
#                split one file per section (task-45, ⚖️ n°1 reopened 2026-08-29) — and
#                `docs/rules-citations.md`, the citation census (task-47)
#   rules-check  five guards in one go, the free aggregate of this domain: the index still
#                matches its source (`--check`), the sections still match it too, the census
#                still matches the repository, the document is still one rule per line, and the
#                tools still behave (99 unittest tests, ~4 s)
# THE SECTIONS ARE A COPY, NEVER A SECOND SOURCE. The tracked rulebook does not move by one
# character and stays the single file the PHP parser reads; the split is a derived directory whose
# bodies are the document VERBATIM, so a `grep` anchored on a rule number is as true in one as in
# the other. It exists to BOUND AN ACCIDENT: reading the whole document costs an agent ~87 000
# tokens, one section file ~760 at the median — a structural bound where a guideline would only be
# a request. `grep` by number stays the first access; a section `Read` is what answers "I know the
# chapter, not the number". Two counterparts, both measured: the split REFUSES when a numbered line
# would fall outside every section (it would be a rule lost in silence — which is why the tournament
# rulebook, whose rules hang straight under a part, is refused), and the census EXCLUDES the
# directory by prefix — counting it would take the census from 1 152 to 2 234 cited rules, half of
# them rules citing themselves.
# It joins no other aggregate on purpose — `make js` is the JavaScript one and `make ast-report`
# says of itself "this is a report, not a gate"; the reasoning sits on the target.
#   rules-diff   compares two rulebooks BY RULE NUMBER (task-46) and names the one thing a text
#                diff cannot: a block of rules whose text moved to `number + k`. That is what a
#                new Set does, and it turns every citation of those numbers false without a single
#                line failing. `--format=json` feeds the impact pass; `--format=md` is pasteable.
#   rules-impact crosses that diff with the census and says what the revision TOUCHES, by nature
#                (task-47): a `sed` PROPOSED for prose citations, a task line for the ones the
#                code depends on, a dated note for closed tasks. `DATE=` is required and never
#                implicit — the report is meant to be tracked. **Nothing is imported into the
#                database until that report is TREATED**: every line ticked, renumbered or opened
#                as a task. The whole runbook is in the plugin's own `CLAUDE.md`.
#   rules-convert  the PDF, converted (task-46). The ONE target of this domain that enters a
#                container — reading a PDF is what standard Python cannot do — and it runs the
#                very library that produced the tracked `.md`, pinned by `tools/rules/package-lock.json`.
#                It chains convert -> normalize -> a preview index, refuses to write into
#                `document/` (the diff needs BOTH documents), and every mark it removes is COUNTED.
#                Measured on the current 43 MB PDF: 14 s, and 0 added / 0 removed / 0 shifted
#                against the tracked document — the seven remaining differences are defects of the
#                TRACKED file, confirmed by a second converter. `tools/rules/README.md`.
make rules-index
make rules-check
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
# on a player, whose only legal action is rule 305. `.agent/moteur.md` names what each position
# does NOT do yet, and why.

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
# probabilité d'assemblage. 26 decks sur 36 ont un playbook ; les 10 autres n'ont aucune chaîne et
# n'en obtiennent pas — un aveu, pas un plan par défaut. Un ex æquo sur les DEUX mesures reste un
# refus bruyant (aucun deck n'y tombe). `--candidates` publie la comparaison sans classer de colonne.
# Quatre motifs écartent une chaîne, tous mesurés : une nature qui n'est pas un déclenchement, un
# lien que l'étape 14.1 démontre INERTE (tous ses couples nominaux — les deux bouts partagent un
# événement sans jamais se déclencher ; les liens indéterminés, eux, restent éligibles : un trou de
# grammaire ne décide pas d'un plan), une extrémité qu'aucune main ne peut tirer (le critère
# mulliganerait à l'infini après elle), et deux extrémités qui sont la même carte (le KPI refuse de
# la chiffrer).
# IL RETIRE AUSSI CE QU'IL NE DÉRIVE PLUS : un playbook qui survit à sa dérivation se lit comme un
# plan courant, et le loader ne saurait pas faire la différence.
php bin/console riftbound:playbook:derive
php bin/console riftbound:playbook:derive --candidates          # de quoi trancher, jamais le verdict
php bin/console riftbound:playbook:derive --deck="Zed Lex 1" --dry-run

# Les PERSONNALITÉS d'IA et leurs poids — `ai_profiles` et `heuristic_weights`, les deux tables que
# `.agent/database.md` listait depuis le premier jour et qui n'existaient PAS avant la task-31
# (ni entité, ni table, ni migration). Entièrement DÉRIVÉES, la discipline de `game_rules` : la
# source est un fichier de code, la commande est idempotente, elle RETIRE ce qui n'est plus déclaré,
# et rien ne s'y saisit à la main. Câblée dans `make db`, `make db-test` et `make db-e2e` APRÈS
# `game:create`, parce qu'une ligne porte un `game_id`.
# CINQ profils, DEUX natures, et il ne faut jamais les confondre : `uniform` est NEUTRE (les HUIT
# lectures à 1, c'est-à-dire l'ABSENCE de choix — le seul profil comparable), les quatre de
# `.agent/ai.md` sont de CONCEPTION et ne pondèrent que DEUX des huit lectures, parce que ce tableau
# ne publie que deux NOMBRES par profil (`preferred_phase` n'en est pas un). Les six autres
# lectures leur sont absentes, et l'absence est la réponse.
# `heuristic_weights.provenance` est la colonne qui compte, et elle n'a d'équivalent nulle part
# ailleurs dans ce schéma : ce dépôt interdit le seuil choisi, donc il doit pouvoir COMPTER ceux
# qu'il porte quand même. Sur une base fraîche : 8 poids `neutral`, 8 `design`, ZÉRO `measured`.
# LE COMPTE `neutral` EST PASSÉ DE 7 À 8 LE 2026-08-30 (task-44, ⚖️ n°1) et c'est la SECONDE fois
# après `on_board` : `might_bonus` (137) entre dans le vocabulaire fermé, et `uniform` est exhaustif
# par CONSTRUCTION — un poids de plus n'y est pas une opinion de plus, c'est toujours l'absence de
# choix, sur une lecture de plus. Les quatre profils de conception, eux, ne bougent pas d'une ligne :
# ce tableau ne publie toujours que deux nombres.
# CE ZÉRO NE SE LIT PLUS COMME AVANT depuis la task-36 : il disait « cette colonne n'a pas de
# producteur », il dit maintenant « aucun run n'a été gardé dans cette base » — `make db` ne rejoue
# aucun run, parce qu'un run est une MESURE et qu'une mesure ne se reconstruit pas. Ce qu'un test
# garde depuis est l'autre bord, et il vaut autant : l'IMPORT ne peut jamais forger un `measured`.
php bin/console riftbound:ai:profiles:import
make ai-profiles-import                                       # GAME=riftbound par défaut

# LE SIMULATEUR SANS BASE — la MÊME partie que `riftbound:game:measure`, sans écrire une ligne
# (task-36, ⚖️ n°1 tranché par Raulnet : les deux existent). Il traverse le MÊME
# `RiftboundAdvanceSession::advance()` que `POST /api/sessions/{id}/advance` : `services.yaml`
# déclare un SECOND service de cette classe dont DEUX collaborateurs sur dix sont remplacés (un
# writer en mémoire, un journal jeté), donc les politiques, le moteur de tour, le compilateur
# d'effets et le Process of Play sont les mêmes INSTANCES DE CODE.
# MESURÉ : 1,51 partie/s contre 0,284 pour `game:measure` (19,9 s contre 105,6 s pour les mêmes 30
# graines, soit 5,3×), et la MÊME partie — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite identique
# GRAINE PAR GRAINE. L'aller-retour de sérialisation est CONSERVÉ : ce qui est économisé est la
# base et rien d'autre.
# CE QU'IL NE REMPLACE PAS, et c'est ce qui justifie les deux : aucun snapshot, aucun journal, donc
# aucune des colonnes que `game:measure` en tire (cartes, taps, cibles, résolutions par effet, Burn
# Out). Une partie simulée n'a pas d'histoire. Il n'a besoin d'AUCUNE base jetable.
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

# And the exit guard, its counterpart: which of those mechanics any KPI payload ever mentions.
# 115 entries across the three vocabularies, 86 set aside today. Setting one aside is allowed;
# setting it aside in silence is not — see document/deck-analyse/limits.md#mecaniques-ecartees.
# EVERY run also writes `var/kpi-coverage-run.json` — counts and set-aside ids, nothing else —
# and that journal is what the home console displays. Same contract as `var/cardast-run.json`:
# the screen reads a measurement, it never recomputes one (this command analyses all 36 decks
# and scans all 1 180 artifacts). `--output` stays yours and writes elsewhere; the two paths
# are distinct on purpose, since `--output=var/kpi-coverage.json` is a documented line above.
php bin/console riftbound:kpi:coverage
make kpi-coverage

# Le MÊME garde, une couche plus bas : quelles cartes du corpus le moteur de partie sait
# réellement JOUER. `ast-gaps` surveille ce que la grammaire perd en ENTRANT dans les artefacts,
# celui-ci ce que le moteur perd en SORTANT — un artefact peut être parfait et le moteur ne rien
# savoir en faire. Chaque carte passe par le compilateur que `RiftboundPlayableCards` interroge
# avant d'offrir une carte, donc une carte comptée jouable ici est une carte que le moteur jouera.
# UNE CARTE SORT SANS QU'AUCUN MOTEUR NE BOUGE, et c'est la TROISIÈME façon de déplacer ces
# chiffres après l'émetteur et l'applicateur — un ARTEFACT réparé (task-27, 2026-08-25).
# `En Garde` (ogn-046-298) était jouable depuis la tranche 2 de la task-23 avec un artefact
# INCOMPLET : son « then an additional +1 [M] this turn if it is the only unit you control there »
# n'était nulle part, avec zéro diagnostic. La grammaire porte désormais les deux instructions (une
# `sequence` dont le second pas est un `conditional`, sans qu'aucun champ de schéma monte), et le
# compilateur refuse tout `conditional` — donc la carte RETOURNE au refus : 18 → 17 jouables,
# 1 103 → 1 104 refusées, `unsupported_node: conditional` 26 → 27, liste jouable avec une unité
# 33 → 32 (plateau vide inchangé à 26). `RiftboundEffectCompiler` n'a pas bougé d'une ligne, et
# c'est le résultat correct : le moteur cessait de jouer une carte à moitié. Détail :
# .agent/mesures.md#en-garde-repare.
# UN APPLICATEUR DE PLUS, et c'est le second du dépôt : la tranche 1 de la task-28 (2026-08-25) fait
# APPLIQUER Ganking (810) par `StandardMove`, donc le compilateur cesse de refuser une carte qui le
# porte ou l'accorde — `unsupported_keyword` 200 → 182, 18 jouables / 61 exécutables / 1 101
# refusées. TROIS cartes seulement quittent le refus sur les 26 qui l'impriment et les 29 qui
# l'accordent : les quinze autres sont refusées PLUS PROFOND, chacune par sa propre capacité. Un
# mot-clef qui refusait une carte n'était pas son seul obstacle, c'était le premier rencontré —
# détail carte par carte : .agent/mesures.md#ganking-remesure.
# LA MÊME TRANCHE A TROUVÉ UN DÉFAUT PLUS VIEUX QU'ELLE, et c'est ce qui déplace les parties :
# `ReadyAll` n'appliquait la 415.3.a qu'aux zones du joueur et JAMAIS à sa garnison, donc depuis la
# task-06 une unité qui atteignait un Battlefield restait épuisée pour le reste de la partie et ne
# pouvait plus jamais bouger. Personne ne l'avait vu parce que rien n'avait besoin qu'une unité bouge
# DEUX fois — Ganking est le premier mécanisme qui rende un second Move utile. Corrigé dans la même
# tranche (sans lui la permission serait écrite et inatteignable), mesuré à part :
# .agent/mesures.md#duree-cpu-28-1.
# LA TRANCHE 2 DE LA MÊME TASK REFAIT LE MÊME MOUVEMENT, à la carte près : Ambush (822) est appliqué
# par `AmbushPermission`, donc `unsupported_keyword` 182 → 161 (`ambush` ×21 disparaît en entier),
# 18 jouables / 63 exécutables / 1 099 refusées. DEUX cartes entrent sur les 21 que le mot-clef
# retenait — `Inferna` (unl-002-219, `[Ambush]` ET `[Assault 2]`) et `Soulspinner` (ven-123-166,
# `[Ambush]` nu) — et 19 sont refusées plus profond. Détail : .agent/mesures.md#ambush-remesure.
# UN COÛT DE BASE fait entrer des cartes sans qu'aucun handler ne naisse, et c'est la task-39
# (2026-08-26) : la 383.3.b fait du coût écrit en TÊTE d'une capacité déclenchée le coût de la
# CAPACITÉ, payé pour la finaliser (383.3.b.1) et non exécuté à la résolution. `Traveling Merchant`
# (« when I move, discard 1, then draw 1 ») entre par là, avec `Undercover Agent`,
# `Evershade Stalker` et `Doran's Ring` — 85 → 89 exécutables, 1 077 → 1 073 refusées. Le rôle
# NICHÉ du déclencheur tombe dans la même tranche (`role:none` 43 → 15, 179 déclenchements du
# corpus portaient cette forme), et `unsupported_node` MONTE de 182 à 190 parce que 28 cartes se
# font refuser plus profond — le comportement voulu. Les « you may » de la 383.3.a restent HORS
# PÉRIMÈTRE sous `cost_gated:optional` (71 nœuds sur 80, ⚖️ n°1 option B). Ça a demandé de toucher
# la GRAMMAIRE : le parseur consommait le « you may » et le jetait, donc `Grand Duelist` et le
# marchand produisaient le MÊME nœud — CardAst 2.152 ajoute `CostGatedEffectNode.optional`, requis.
# Détail : .agent/mesures.md#cout-de-base-remesure.
# UNE CLASSIFICATION NE DÉPLACE AUCUNE COLONNE ET DOUBLE LA LISTE JOUABLE, ce qui n'était jamais
# arrivé : la task-38 (2026-08-26) fait classer le `gear` par `RiftboundPlayableCards::kindOf()`
# (337.2 le met dans la même phrase que l'unité, 359.2.d dit où il arrive), donc les 115 Gear du
# corpus cessent d'être injouables depuis une main — et la couverture reste à 18 / 89 / 1 073 AU
# CHIFFRE PRÈS. C'est exact et non étonnant : cette commande compte des COMPILATIONS, qui ne
# dépendent d'aucun plateau, et les 27 Gear qui compilent y étaient déjà (25 entrés avec le handler
# `attach` de la task-30, deux avec la 39). Ce qui bouge est ce que `RiftboundPlayableCardsTest`
# mesure — les deux listes de bout de plateau passent de 24 / 30 à **48 / 54**, la plus grosse
# entrée jamais mesurée là-bas, et leur ÉCART reste 6 (un `[Equip]` est une capacité ACTIVÉE, donc
# aucune entrante ne cible à la pose). Vingt-quatre Gear sur les 27 : les trois absents demandent un
# Power d'un domaine que les runes Mind du balayage ne produisent pas. Détail :
# .agent/moteur.md#le-gear-entre.
# UN PRÉDICAT DE PLATEAU déplace la PREMIÈRE colonne, et c'est la CINQUIÈME façon de bouger ces
# chiffres après l'émetteur, l'applicateur, l'artefact réparé et la classification : la task-35
# (2026-08-26) fait ÉVALUER le « if » d'une carte au rang de son instruction (359.3.d), quand le
# règlement NOMME la condition — ici « alone », que la 740.2.a définit comme terme de carte. Rien
# n'est assoupli : le nœud `conditional` reste refusé, sa condition ne l'est plus. UNE SEULE carte
# entre — `En Garde` (ogn-046-298), 18 → 19 et 1 073 → 1 072 — et c'est la MÊME que la task-27 avait
# fait sortir en réparant son artefact : elle exécute enfin ce que son texte imprime, `modifier`
# puis `conditional:alone`. Le mouvement qui compte est ailleurs : `unsupported_node: conditional`
# comptait 32 cartes sans jamais dire quel travail les rouvrirait, et il compte ZÉRO — huit lignes
# nommées le remplacent (`conditional:existence` 18, `:replaces_previous` 6, `:comparison` 2,
# `:event_occurred:*` 2, `:logical` 1, `:within_range` 1, `:named:is_mighty` 1), exactement ce que
# la task-29 avait fait pour `unsupported_ability: activated`. LA TRANCHE 2 N'OUVRE AUCUNE CARTE et
# rend les trois colonnes au chiffre près : les trois formes que son cadrage désignait sont bloquées
# CHACUNE POUR UNE RAISON DIFFÉRENTE — « is Mighty » (708) n'a qu'une carte au corpus et c'est un
# Deathknell, donc sa source est déjà au Trash quand la capacité résout (un LOOK-BACK, refusé par le
# ⚖️ n°1) ; « controls » (190) n'a aucune forme propre, les seize `existence` restantes demandant un
# compte, un tag, un type ou un état nommé ; et `event_occurred` sur `scoredThisTurn` n'a AUCUN
# producteur, les quatre du corpus nommant `reveal`, `card_played` et `permanent_killed`. Ce qui
# bouge est la lisibilité une seconde fois — `conditional:existence` comptait 18 cartes sous un mot
# et en compte zéro, remplacé par quatre lignes plus `conditional:look_back` ×4 — et UN seul refus
# se déplace, vers plus profond : `Hallowed Tomb` passe à `unsupported_node: optional`, parce que sa
# condition compile enfin (`ChampionZoneIsEmpty`, 108.3, la seule autre `existence` qu'un plateau
# sache honorer). Détail : .agent/mesures.md#conditional-tranche-2 et #le-look-back-est-reel.
# La vraie dépendance n'était pas le
# `conditional` mais la LIAISON de la 359.3.e.14 — « it » désigne la cible déjà choisie d'un pas
# antérieur, ce que `requirement()` refusait sous `targeting_effect: …:reference` et que son propre
# docblock réclamait depuis la task-16. Détail carte par carte, et les deux ⚖️ dont l'un n'avait
# aucun producteur à trancher : .agent/mesures.md#conditional-remesure et #la-liaison-manquait.
# DEUX ÉMETTEURS DE PLUS ne font entrer AUCUNE des cartes qu'ils visaient, et c'est le résultat de
# la tranche 1 de la task-40 (2026-08-26) : `Cleanup::assignCombatDesignations()` crie
# `gains_attacker_designation` et `gains_defender_designation` (464.2.c.3) sur la TRANSITION du
# marqueur — gagner un marqueur qu'on n'avait pas EST « la première fois » de la 383.4.e, donc zéro
# schéma et aucune mémoire —, et les 65 capacités du corpus qui les écoutent (56 Attacker, 26
# Defender, dont 17 les deux) sont TOUTES refusées. C'est le QUATRIÈME émetteur du dépôt livré sans
# auditeur, après `became_mighty`, `buff_spent` et `move_completed`. `unemitted_event` 102 → 80
# (`gains_*` 32 → ZÉRO, `conquered` 32 → 38), et les 50 « When I attack » butent désormais sur leur
# CIBLE (`targeting_effect: deal_damage:filter:namedConditions` 0 → 7), le « here » de la 355.9.b
# que la tranche 3 ouvrira.
# LA CARTE QUI ENTRE VIENT DE L'AUTRE MOITIÉ DE LA TRANCHE — un `trigger.logic: or` accepté QUAND
# IL NE PORTE QUE SUR DES ÉVÉNEMENTS (383.2.a) : « attaquer OU défendre » n'est pas une logique,
# c'est une liste, et `TriggerListener::listensTo()` la lisait déjà. Mesuré avant d'accepter — les
# 38 nœuds `logic` du corpus portent TOUS « or », tous sans filtre et sans condition, donc aucune
# carte hors forme ; `and` reste refusé par son NOM, parce qu'il dirait « les deux faits se sont
# produits » et qu'une liste répondrait vrai au premier. `unsupported_trigger: logic` 24 → ZÉRO, et
# `Scrapheap` (ogn-182-298, « when this is played, discarded, or killed, draw 1 ») devient la
# TREIZIÈME écoutante réelle du corpus : 89 → 90 exécutables, listes de corpus 48/54 → 49/56.
# Détail : .agent/mesures.md#designations-remesure, #designations-sans-auditeur et
# #le-logic-or-fait-entrer-une-carte.
# DEUX ÉMETTEURS DE PLUS FONT ENTRER QUATRE CARTES, et c'est la tranche 2 de la task-40
# (2026-08-26) : `conquered` (469.1) et `combat_won` (466.3) — les douzième et treizième de
# `GameEvent`, et les PREMIERS de cette task à avoir des AUDITEURS. `conquered` était le plus écouté
# de tous les événements muets : 86 capacités aux artefacts, 38 cartes au motif de refus, et un fait
# qui se produisait depuis la task-06 (30 parties sur 30 finies par les points). Il aura attendu son
# cri quatorze tasks. 19 jouables / 90 → **94** exécutables / 1 071 → **1 067** refusées,
# `unemitted_event` 80 → **34**.
# LES QUATRE ENTRANTES COUVRENT LES TROIS FORMES DE SUJET, ce qui valide le ⚖️ n°1 par la MESURE :
# `Zaun Warrens` dit « when you conquer HERE » (la source est le Battlefield), `Nidalee, Cat Form`
# dit « when I win a combat » (les PARTICIPANTS), et les deux `Glorious Executioner` disent « when
# YOU win a combat » (le siège seul). Un seul `sourceInstanceId` en servirait UNE : les deux autres
# seraient muettes ou doublées. D'où `EmittedEvent::$participantInstanceIds` — la source reste la
# LOCALITÉ (466.3.c : ce sont les objets qui HÉRITENT du fait), les participants sont ceux à qui il
# arrive. La file n'étant jamais sérialisée, ZÉRO schéma.
# ⚠️ ET LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 49 / 56 au chiffre près, avec quatre entrantes,
# ce qui n'était jamais arrivé : elles sont dehors pour QUATRE raisons différentes (deux Legends,
# un Battlefield, et une unité dont le Power Body n'est pas payable par les runes Mind du balayage).
# ⚠️ UN CONQUER REFUSÉ AU FINAL POINT CRIE QUAND MÊME, tranché à la règle : la 470 refuse un
# Battlefield « they did not yet SCORE this turn » — dans la DÉFINITION du Conquer, donc rien n'a
# lieu — là où la 471.1.b refuse seulement de « GAIN A POINT through a Conquer ». Sans quoi « when I
# conquer, draw 1 » piocherait selon le score de son contrôleur.
# ⚠️ ET UN DÉFAUT PLUS VIEUX QUE LA TASK EST TOMBÉ AVEC : `RiftboundAdvanceSession::combatStep()` ne
# DRAINAIT PAS la file d'événements, depuis la task-06. Un `[Deathknell]` sur une unité tuée EN
# COMBAT ne partait donc jamais, en silence — et aucun test ne faisait mourir `Watchful Sentry`
# pendant un Combat. Il n'était pas trouvable avant : ce pas n'avait rien à drainer tant que le
# Combat n'émettait rien de son cru. Détail : .agent/mesures.md#conquered-remesure,
# #le-final-point-conquiert-quand-meme et #un-combat-ne-drainait-rien.
# LA TRANCHE 2b NE DÉPLACE AUCUNE COLONNE et ferme le contrat d'état : `AwaitingKind::OrderTriggers`
# (383.3.d) a son producteur, donc LES NEUF attentes de `docs/getdesign.md` §12.12 en ont un — ce
# qui n'était jamais arrivé. Ce qu'il a fallu n'est pas un TRI mais un INSTANT : `detect()`
# détectait et plaçait dans le même geste, donc il n'existait aucun moment où une capacité soit
# PARTIE sans être SUR LA CHAIN. Schéma 1.24 (`Boardgame::$pendingTriggers`), identifiant
# `order:{rangs}` sur le modèle de `declared:0,2` — une PERMUTATION et pas une désignation, la
# 808.2.a décrivant deux Deathknell d'un MÊME permanent. Politique CPU `offer_order`, l'aveu le plus
# vérifiable des huit : il reprend l'ordre que le moteur prenait seul, et la remesure le MESURE.
# Aucune ligne de JS. Détail : .agent/mesures.md#duree-cpu-40-2 et .agent/routing.md.
# LA TRANCHE 3 DÉPLACE LA SECONDE COLONNE DE NEUF, et ce n'est ni un émetteur ni un applicateur :
# c'est un MOMENT que le Process of Play ne savait pas offrir. La 355.5.b fait désigner la cible
# d'une capacité DÉCLENCHÉE quand la 383.3 pose son item — l'item reste Pending, son contrôleur
# répond, et c'est la SECONDE SOURCE de l'attente `target` (la première étant un sort, tranche 7a
# de la task-19). Le client n'a RIEN à distinguer : même genre, même règle, même forme de `detail`,
# même identifiant composé — donc ZÉRO ligne de JS, le mouvement que la task-39 avait fait pour
# `choice`. `assertNoTarget()` disparaît de ses TROIS sites et le refus reste quand même, posé plus
# tôt et plus précisément par `requirement()` : `targeting_effect` 63 → 47, les cinq lignes
# `triggered:*` à ZÉRO. 19 jouables / 94 → 103 exécutables / 1 058 refusées, listes de corpus
# 49/56 → 54/61. NEUF cartes entrent et UNE SEULE est un Attack Trigger (`Crackshot Corsair`) : le
# cadrage en annonçait trois, et sept des neuf entrent sans rapport avec « here ». Le « here »
# (`is_at_my_battlefield`, 92 nœuds sur 90 cartes) devient une restriction de cible RELATIVE À LA
# SOURCE — et il lit une LOCATION (141.1.a.1, « a Battlefield OR THEIR BASE ») là où le nom de
# l'artefact dit « battlefield », la règle gagnant comme pour le « there » d'`En Garde`. Schéma
# 1.25 (`SuspensionStage::Target`). ⚠️ ET LA 346 A DÛ ÊTRE ÉCRITE : la Chain qui se vide pendant un
# Showdown ne rendait la parole à personne, donc 10 PARTIES SUR 30 GELAIENT sans qu'une ligne ne
# plante — la règle était nommée comme non écrite depuis la task-06 avec sa condition de levée, que
# cette tranche remplit. Détail : .agent/mesures.md#cible-declenchee-remesure, #duree-cpu-40-3 et
# #cible-capacite-datee.
# UN QUATORZIÈME ÉMETTEUR NE DÉPLACE AUCUNE COLONNE, et il est le premier SANS AUDITEUR à en
# avoir : la task-41 (2026-08-27) écrit le statut Empowered, sa Game Action, son handler d'effet et
# son cri `became_empowered` — 19 / 103 / 1 058 au chiffre près, déclencheurs neutralisés 6, listes
# de corpus 54 / 61. ⚠️ LE CADRAGE ANNONÇAIT « `unsupported_effect: empower` 68 → 0 » ET CE MOTIF
# VALAIT DÉJÀ ZÉRO : les 67 cartes qui portent l'effet sont refusées PLUS TÔT, 54 d'entre elles par
# la restriction d'usage de leur capacité activée (`activated:use_restriction`, ce que la tranche 2
# lira), les 13 autres par un mot-clef, un déclencheur ou un nœud. Un refus se pose sur la PREMIÈRE
# chose qui bloque, jamais sur la plus profonde. C'est le quatrième « écrit et inatteignable » du
# dossier après `discard`, `buff` et `spend_buff` — et le premier dont le cri ait des OREILLES : dix
# cartes écoutent `became_empowered`, et aucune n'entre parce qu'aucune n'a le déclenchement pour
# seul obstacle. Ce qui bouge est DEUX lignes du rapport : le vocabulaire passe `empower` de « sans
# handler » à « écrit, inatteignable », et QUATRE cartes changent de motif sans changer de camp —
# vers un refus plus TÔT et non plus profond, leur déclencheur cessant d'être inerte. Schéma 1.26.
# Détail : .agent/mesures.md#empower-remesure et #quatre-changent-de-parole.
# LA TRANCHE 2 NE DÉPLACE AUCUNE COLONNE NON PLUS, et c'est la QUATRIÈME fois qu'un refus opaque
# devient des lignes NOMMÉES sans qu'une carte n'entre (2026-08-27) : le mot-clef `[Empower]` est une
# capacité ACTIVÉE dont la condition d'usage se lit enfin, donc `activated:use_restriction` passe de
# 56 cartes à ZÉRO — remplacé par trois lignes (`:purposes` 6, `:once_per_turn` 2, `:event_occurred`
# 2) et par 46 cartes qui tombent sur un motif PLUS PROFOND (`static` 147 → 170,
# `activated_cost:power_without_domain` 3 → 9, `:discard` 2 → 6, `activated:cost_modifier` 4 → 7,
# `optional` 27 → 30, et six lignes de un à deux). 19 / 103 / 1 058 au chiffre près, listes de corpus
# 54 / 61 inchangées.
# ⚠️ LE CADRAGE DISAIT « LA DEPENDENT ABILITY RETIENT LA PLUPART » ET ELLE RETIENT TOUT : sur les 50
# capacités du corpus, 35 deviennent OFFRABLES (32 à coût de ressources, 3 en `exhaust:self`) et
# AUCUNE carte n'entre — les 15 autres sont refusées CHACUNE par son coût, ce qui garantit que la
# tranche ne cache aucun refus derrière celui qu'elle vient de lever.
# ⚠️ ET CE QUI IDENTIFIE LA RESTRICTION EST SA FORME, JAMAIS UN NOM DE MOT-CLEF : le champ qu'on
# aurait lu n'est posé que sur les 40 `[Equip]` du corpus, donc la grammaire déplie la restriction en
# une négation logique dont le SUJET est vérifié AVEC elle — l'accepter sans lui ferait honorer « si
# CETTE AUTRE unité n'est pas Empowered » comme une condition sur soi. Le verdict est servi GRISÉ
# dans `gestures`, et seulement quand la restriction est le SEUL obstacle : une capacité impayable ET
# restreinte n'a aucune entrée, parce que la griser nommerait le second obstacle en taisant le
# premier. Détail : .agent/mesures.md#use-restriction-remesure et #la-dependent-ability-retient-tout.
# LA TRANCHE 3 DÉPLACE ENFIN UNE COLONNE, et c'est la SIXIÈME façon de bouger ces chiffres après
# l'émetteur, l'applicateur, l'artefact réparé, la classification et le prédicat de plateau : une
# capacité CONTINUE (2026-08-27). Le mot-clef `[Empowered]` dénote une Dependent Ability — « tant
# que je porte le statut, cette carte gagne [Texte] » —, et c'est la PREMIÈRE passive que ce moteur
# applique. 19 / 103 / 1 058 → 19 / 110 / 1 051, listes de corpus 54/61 → 60/67, déclencheurs
# neutralisés 6. DIX-NEUF cartes quittent `unsupported_ability: static` (170 → 151) et la somme se
# referme au chiffre près : SEPT entrent, SIX tombent sous une ligne NOMMÉE
# (`static:empowered:target:each` 3, `:replacement` 2, `:cost_modifier` 1), SIX sur un motif plus
# profond. Aucune ne sort.
# LE RÉSOLVEUR DE COUCHES GAGNE SA CINQUIÈME SOURCE, et c'est la première à traverser les DEUX
# couches à la fois — un même chevron accorde « +1 Might » ET « [Ganking] », que le TYPE sépare.
# ZÉRO SCHÉMA NE MONTE : un accord continu se RELIT à chaque calcul, jamais posé — le régime du
# Might Bonus, et la première vérification de ce que la task-43 annonce pour toutes les passives.
# ⚠️ ET LA FORME QUE LE CADRAGE DEMANDAIT D'OUVRIR N'EXISTE PAS AU CORPUS : « quand je deviens
# Empowered » sous un chevron a ZÉRO occurrence — les dix écoutantes du cri de la tranche 1 portent
# leur déclenchement à la RACINE, donc leur capacité est active en permanence et il n'y avait rien à
# excepter. Ce qui existe est neuf déclenchements nichés qui écoutent AUTRE CHOSE, et pour eux
# l'oreille est CONDITIONNELLE : un écouteur qui n'existe que sous le statut, décidé dans le
# détecteur comme l'attache l'est déjà. ⚠️ TROIS des sept entrantes ont un artefact INCOMPLET
# (« +3 Might ET ne peut pas subir de dégâts hors combat » n'en porte que la moitié, zéro
# diagnostic) : le moteur applique MOINS que la carte, ce qui est le côté sûr, et le correctif est
# un travail de pipeline. Détail : .agent/mesures.md#empowered-ability-remesure,
# #la-cinquieme-source, #la-828-1-d-na-aucun-producteur et #trois-artefacts-incomplets.
# UN COÛT DÉPLACE LA SECONDE COLONNE, et c'est la SEPTIÈME façon de bouger ces chiffres — la
# première qui ne porte pas sur ce qu'une carte FAIT mais sur ce qu'elle COÛTE (task-42, tranche 1,
# 2026-08-27). `[Accelerate]` est un coût additionnel OPTIONNEL déclaré à l'annonce : « vous pouvez
# payer 1 Energy et 1 Power de plus, et si vous le faites j'entre PRÊTE ». 19 / 110 / 1 051 →
# 19 / 116 / 1 045, `unsupported_keyword` 164 → 128 dont `accelerate` ×39 → ZÉRO, listes de corpus
# 60/67 → 66/73 (l'ÉCART reste 7 pour la neuvième fois), déclencheurs neutralisés 6.
# SIX cartes entrent sur les 39 que le mot-clef retenait — `Blazing Scorcher`, `Legion Rearguard`,
# les trois `Kai'Sa, Survivor` et `Sharkling` — et TRENTE-TROIS sont refusées PLUS PROFOND, dont
# TROIS par un AUTRE mot-clef de leur propre texte : c'est le mouvement de Ganking et d'Ambush pour
# la troisième fois. LE COMPILATEUR N'EST PAS ASSOUPLI : le mot-clef n'entre pas dans la liste des
# purement permissifs — il n'est pas permissif, il COÛTE —, il entre parce qu'un LECTEUR existe,
# exactement comme un mot-clef de Might est entré le jour où le résolveur a su l'appliquer.
# LE TOTAL COST EXISTE ENFIN DANS LE MOTEUR : c'est l'imprimé PLUS ce qui a été déclaré,
# calculé UNE fois pour trois lecteurs (le paiement, le reste-à-payer servi par l'attente, et le
# scoreur). ZÉRO SCHÉMA NE MONTE — la déclaration est une clef de la table de CHOIX que l'item de
# Chain porte déjà, et un plateau ancien se lit « aucun coût additionnel déclaré », ce qui est exact.
# ⚠️ LES DEUX FORMES QUE CE MOTEUR NE SAIT PAS PAYER N'ONT AUCUN OCCUPANT, mesuré : les 39 cartes
# sont TOUTES des unités à exactement un domaine, donc ni le Power universel ni un « l'un ou
# l'autre » n'existe — les deux tombent sur des gardes antérieures sans qu'une branche soit écrite.
# ⚠️ ET UN SIÈGE CPU NE DÉCLARE JAMAIS : l'offre range la forme nue en tête et la politique prend la
# première, donc aucune unité n'entre prête dans une mesure. Détail :
# .agent/mesures.md#accelerate-remesure, #un-cout-nest-pas-un-effet, #les-deux-formes-inexprimables
# et #duree-cpu-42-1.
# UN SECOND COÛT déplace la même colonne, et il ne se lit ni sur la carte jouée ni sur ce que son
# contrôleur a déclaré : sur la CIBLE (task-42, tranche 2, 2026-08-29). Le surcoût de Deflect est un
# coût additionnel OBLIGATOIRE dont le montant naît à l'étape 2 du Process of Play, quand la cible
# est désignée, alors que le total est l'étape 3 et le paiement l'étape 4 — donc payer d'abord
# l'aurait rendu inexprimable pour toujours, ce que le contrat d'état annonçait depuis la task-16.
# 19 / 116 / 1 045 → 19 / 123 / 1 038, `unsupported_keyword` 128 → 92 dont `deflect` ×39 → ZÉRO,
# listes de corpus 66/73 → 70/77 (l'ÉCART reste 7 pour la dixième fois), déclencheurs neutralisés 6.
# SEPT cartes entrent sur les 39 que le mot-clef retenait — `Pouty Poro` ×2, `Navori Scout`,
# `Rengar, Unseen` ×2, `Steel Paws` et le token `Bird` — et TRENTE-DEUX sont refusées PLUS PROFOND,
# dont TROIS par un autre mot-clef de leur propre texte : le mouvement de Ganking, d'Ambush et
# d'Accelerate pour la QUATRIÈME fois. Le compilateur n'est pas assoupli : le mot-clef n'entre pas
# dans la liste des purement permissifs, il entre parce qu'un LECTEUR existe — la Deflect Value est
# une CARACTÉRISTIQUE (809.3), lue comme un mot-clef de Might l'est depuis la task-23, à un mot
# près : un Assault change ce que sa carte FAIT, un Deflect change ce qu'une AUTRE carte coûte.
# UN COÛT PAYABLE PAR TOUTE COULEUR entre dans le moteur avec lui, et c'est une quatrième composante
# de coût plutôt qu'une clef de plus dans la part par domaine : les clefs de celle-ci sont un
# vocabulaire fermé, et « n'importe lequel » n'en est pas un — l'y écrire ferait aussi basculer en
# « illisible » un sort bi-domaine à coût nul que rien ne taxait la veille. L'attente de paiement
# gagne donc une QUATRIÈME clef, absente quand rien ne taxe, et AUCUNE ligne de front ne bouge.
# ⚠️ UNE CIBLE TROP CHÈRE N'EST PAS OFFERTE, et le budget est celui des SOURCES et non du pool :
# l'offre reste vraie des deux côtés — une cible qu'aucune combinaison ne paie n'est pas énumérée,
# une cible qu'un TAP rendrait payable reste offerte, parce que la règle laisse taper au moment de
# payer. Et il regarde plus loin qu'une cible : une carte qui cible plusieurs fois verrait sinon sa
# première désignation manger le budget des suivantes, ce qui GÈLE une partie au lieu de la refuser.
# ⚠️ ET UN INVARIANT DU MOTEUR EST TOMBÉ AVEC — trouvé par la MESURE et non par une lecture : un
# siège CPU tape ses runes AVANT de poser, donc il ne peut pas prévoir un surcoût qui naît après
# l'annonce, et il laissait un item Pending derrière lui. Il achève désormais son paiement comme un
# humain, avec la même politique et les mêmes gestes — le genre d'attente `pay` retrouve un
# producteur CPU pour la première fois depuis le 2026-08-17, sans que le rang retiré alors revienne.
# ⚠️ ET LA SECONDE PAIRE DE MESURE A D'ABORD ÉTÉ MAL CHOISIE : le deck le plus dense en Deflect du
# corpus rend ZÉRO écart, parce qu'il ne pose qu'une seule carte de toute la mesure — une densité de
# LISTE n'est pas une densité de PLATEAU, et sur les 41 cartes qui impriment le mot-clef, SEPT
# seulement sont exécutables. Détail : .agent/mesures.md#deflect-remesure, #un-cout-lu-sur-la-cible,
# #anypower-nest-pas-un-domaine, #duree-cpu-42-2 et #la-densite-de-liste-nest-pas-une-densite-de-plateau.
# LA TRANCHE 3 NE DÉPLACE AUCUNE COLONNE et c'est la CINQUIÈME fois qu'un refus opaque devient des
# lignes NOMMÉES sans qu'une carte n'entre (2026-08-29) : les passives « as an additional cost »
# étaient comptées sous un seul mot, 54 cartes, et elles en portent SEIZE dont la somme est 54 au
# chiffre près — 19/123/1038 inchangé, listes de corpus 70/77, déclencheurs neutralisés 6, et le
# rapport --format=json identique partout ailleurs. Le namer est UN pour les DEUX sites qui lisent
# ce nœud (une capacité à part, 47 cartes ; le champ d'un sort, 8 autres) : deux littéraux auraient
# fini par diverger.
# ⚠️ LA FAMILLE ENTIÈRE VAUT SEIZE CARTES, mesuré par une SONDE JETABLE avant d'écrire une ligne —
# le compilateur patché pour IGNORER tout coût additionnel, la couverture relue carte par carte, la
# sonde retirée. Six sont un mot-clef de RÉPÉTITION dont cinq CIBLENT (la règle donne à l'exécution
# supplémentaire sa PROPRE salve de choix, donc un second jeu de rangs de cible), huit ont un coût
# qui POSE UNE QUESTION à l'étape 2 (tuer, dépenser un compteur, défausser — un coût non standard
# sur une CARTE, que ce moteur n'a écrit que pour une capacité payant avec elle-même), une est une
# passive qui taxe les AUTRES cartes, et UNE SEULE a un coût en ressources et rien d'autre.
# ⚠️ CETTE DERNIÈRE EST CELLE QUE LA RÈGLE PREND EN EXEMPLE, et c'est la mesure qui compte : il lui
# manque exactement les deux moitiés que la tranche n'écrit pas — son MONTANT est écrit sur la CARTE
# et non par la règle, et sa CONSÉQUENCE doit s'exécuter à la résolution. C'est ce qui sépare
# `[Accelerate]` de tout le reste : son montant est dans le règlement, donc l'addition peut vivre
# sous `Game/`, qui ne lit pas le corpus ; les 54 autres devraient recevoir leur surcoût en ARGUMENT
# comme celui de Deflect. La voie est nommée plutôt qu'ouverte — un cas de plus sans lecteur de
# montant produirait un coût offert et impayable, la machinerie sans entrée que la task-04 a écrite
# puis retirée.
# ⚠️ ET LE CADRAGE SE TROMPAIT SUR QUATRE POINTS : le mot-clef de répétition compte 20 nœuds et non
# 15 (et sa règle en fait bien un coût optionnel, donc la condition posée est remplie) ; la carte
# donnée comme l'exemple d'un coût OBLIGATOIRE est en fait OPTIONNELLE, les quatre obligatoires
# étant tous un « kill » qui CIBLE ; la famille compte 55 nœuds sur 55 cartes et non 47 ; et le
# motif valait 54 cartes et non 53. Détail : .agent/mesures.md#la-356-2-na-aucun-occupant,
# #clockwork-keeper-est-la-plus-proche et #qui-ecrit-le-montant.
# UNE PASSIVE AMIE déplace la SECONDE colonne d'un cran, et c'est la SIXIÈME façon de bouger ces
# chiffres après l'émetteur, l'applicateur, l'artefact réparé, la classification, le prédicat de
# plateau et le coût : une capacité CONTINUE dont la cause vit sur une AUTRE carte (task-43,
# tranche 2, 2026-08-30). Le résolveur de couches gagne sa SIXIÈME source — ce que chaque objet ami
# du Board accorde aux autres, relu à chaque calcul et jamais posé, donc ZÉRO schéma ne monte.
# 19 / 123 / 1 038 → 19 / 124 / 1 037, listes de corpus 70/77 inchangées, déclencheurs neutralisés 6.
# UNE SEULE carte entre — `Garen, Commander` (ogs-013-024, « Other friendly units have +1 Might
# here ») — et aucune ne sort ; elle entre dans la SECONDE colonne, une passive n'exécutant rien.
# CE QUI BOUGE VRAIMENT EST LA LISIBILITÉ, pour la SIXIÈME fois : `unsupported_ability: static`
# comptait 167 cartes sous un seul mot et en compte ZÉRO, remplacé par 42 lignes nommées dont la
# somme est 166 — l'addition se referme au chiffre près avec l'entrante. Les quatre têtes disent le
# travail : `cost_modifier` 26, `operation:grant_keyword` 21 (la tranche 3),
# `operation:restrict_permission` 18, `condition:comparison` 8. Et les 18 déclenchements que la
# grammaire range sous un `static` sont NOMMÉS et non contournés (`static:triggered` 8 cartes) —
# c'est l'ORDRE des contrôles qui le permet, la sorte du nœud passant avant la condition.
# ⚠️ LA PORTÉE `self` N'EST PAS OUVERTE, et le motif est MESURÉ : sur les 15 passives de cette forme
# à condition nulle, QUATORZE portent un montant dérivé que la dépendance refuserait de toute façon,
# et la quinzième (`Crimson Pigeons`) a PERDU son « while » au site que la tranche 1 tarife —
# l'appliquer donnerait un bonus PERMANENT là où la carte le conditionne, c'est-à-dire PLUS que la
# carte, le sens non sûr que la tranche 1 existait pour éviter. Un test tient ce refus DATÉ.
# ⚠️ ET LES TROIS PRÉDICATS QUE LE ⚖️ AUTORISAIT N'ONT AUCUN OCCUPANT, mesuré avant d'écrire une
# ligne : les vingt conditions non nulles de cette famille sont des comparaisons, des existences,
# des logiques et cinq conditions nommées dont aucune n'est celle-là. Les écrire aurait été la
# machinerie sans entrée que la task-04 a payée une fois.
# ⚠️ ET UNE COLLISION D'IDENTIFIANTS EST TOMBÉE AVEC, trouvée par la MESURE et plus vieille que la
# task : le compteur de copies du montage repartait de zéro à chaque section d'une liste, donc une
# carte rangée à la fois en Champion Zone et au Main Deck recevait DEUX FOIS le même identifiant
# d'instance — onze listes du corpus sur 36. Il était inatteignable parce qu'aucune de ces onze
# cartes ne compilait ; cette tranche en rend une exécutable, et la collision est devenue une partie
# qui PLANTE. Le correctif est un compteur par (siège, carte) et il NE DÉPLACE AUCUNE PARTIE,
# mesuré seul sur main — donc l'attribution de la remesure est propre.
# LA PAIRE DE RÉFÉRENCE BOUGE pour la seconde fois du dossier : 31,4 → 27,1 demi-tours, 18-12 →
# 16-14, 27 → 36 choix de cible. Et la seconde paire change d'ADVERSAIRE plutôt que de porteur — la
# carte n'est que dans UNE liste sur 36 —, où l'écart-type s'effondre de σ5,5 à σ1,8. Détail :
# .agent/mesures.md#static-arithmetic-remesure, #pas-la-portee-self, #la-collision-didentifiants et
# #duree-cpu-43-2.
# LA COUCHE ABILITY D'UNE PASSIVE AMIE ne déplace la SECONDE colonne que d'UNE carte, et c'est la
# MÊME sixième source qui gagne la moitié qu'elle n'avait pas encore (task-43, tranche 3,
# 2026-08-30) : un `assertIsArithmetic()` refusait tout pas `grant_keyword` AVANT de regarder sa
# cible, et c'est ce garde de FORME qui tombe — pas un nouveau lecteur, `LayersResolver::
# abilityLayer()` sommait déjà les accords continus de cette couche depuis la task-41 (l'Empowered
# Ability). 19 / 124 / 1 037 → 19 / 125 / 1 036, listes de corpus 70/77 inchangées, déclencheurs
# neutralisés 6.
# ⚠️ LE CADRAGE ANNONÇAIT HUIT ENTRANTES, LE COMPILATEUR RÉEL EN RETIENT UNE — `Captain Farron`
# (ogn-015-298, « Other friendly units here have [Assault] »). Une sonde posée EN ISOLATION avait
# laissé croire à huit cartes ; le compte qui compte est celui du MÊME `RiftboundEffectCompiler::
# compile()` qu'appelle cette commande. Sur les 52 capacités à `operation: grant_keyword`, 14 sont
# des Dependent Abilities de la 828 (routées ailleurs), 12 des 38 restantes ont une condition non
# nulle, et sur les 26 à condition nulle SEULES DEUX compilent en isolation — Captain Farron et
# `Taric, Protector`, qui n'entre PAS : il imprime `[Tank]` sur une AUTRE de ses capacités,
# rencontrée avant dans la liste, donc `unsupported_keyword: tank` reste son motif réel — le
# mouvement de Ganking, d'Ambush, d'Accelerate et de Deflect RELU À L'ENVERS.
# `unsupported_ability: static:operation:grant_keyword` (21 cartes) DISPARAÎT EN ENTIER, remplacé
# par six cartes sous `static:target:filter:tags` (un champ que le ⚖️ n°1 ne couvrait pas), cinq
# sous `static:target:each:any`/`:self`, et NEUF sous `unsupported_keyword` pour un mot-clef que
# `GrantableKeywords` ne connaît pas (`deflect`, `vision`, `accelerate`, `quick_draw`,
# `weaponmaster` — trois autres cartes MASQUÉES par un obstacle plus ancien de la même carte).
# L'addition se referme au chiffre près : 21 = 6 + 2 + 3 + 9 + 1 (l'entrante).
# LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 70/77, l'écart restant à 7 pour la DOUZIÈME fois :
# `Captain Farron` coûte 4 Energy + 1 Power FURY, que les runes Mind du balayage ne produisent pas.
# ET LA REMESURE CPU VS CPU NE BOUGE RIEN, ET LE MOTIF EST STRUCTUREL : `Captain Farron` n'est dans
# AUCUNE des 36 listes du corpus — le cas de `Fae Dragon`/`buff_spent` et de `combat_won` pour la
# troisième fois. Détail : .agent/mesures.md#static-ability-remesure et #duree-cpu-43-3.
# LA PROJECTION SERT DÉJÀ LA MIGHT COURANTE POUR CETTE SOURCE, ET UN TEST LE CONSTATE PLUTÔT QUE DE
# LE SUPPOSER (task-43, tranche 4, le même jour) : `tests/Api/GameSessionFriendlyPassiveTest.php`,
# quatre tests, exerce la Might servie par la projection pour un objet sous une passive de couche
# ABILITY — au Battlefield SANS la désignation Attaquant (Might imprimée, le mot-clef accordé
# existe déjà dans `abilityLayer()` mais `keywordIncreases()` ne le somme que si l'objet porte la
# marque, 807.1.d.1), au Battlefield AVEC elle (+1, 807.1.b.3), et à la BASE (Might imprimée
# toujours, aucune unité de Base ne portant jamais l'attacker designation, un fait de Combat). Ce
# n'est PAS un doublon de `GameSessionBattlefieldsTest` (la couche Arithmetic de `Garen, Commander`,
# livrée à la tranche 2) : l'Ability ne pèse sur la Might que SI l'objet porte la désignation, une
# question que l'Arithmetic ne pose pas. Les deux listes de corpus ne bougent pas (motif du
# paiement, douzième fois), donc RIEN à écrire côté JS/CSS/gabarit — à vérifier au merge.
# LE HANDLER `add_resource` (429) NE DÉPLACE AUCUNE COLONNE et c'est la HUITIÈME façon de bouger
# ces chiffres — la première qui ne le fait qu'à moitié (task-51, tranche 1, 2026-08-31).
# `unsupported_effect: add_resource` disparaît en entier (25 → 0) au profit de trois lignes
# NOMMÉES — `:power_without_domain` 4, `:spend_restriction` 4, `:amount:chosen` 0 (mesuré, les deux
# nœuds à montant choisi du corpus sont refusés PLUS TÔT par un autre obstacle) — et DIX-SEPT
# cartes deviennent exécutables : 19 / 142 / 1 019, déclencheurs neutralisés 6.
# LA 429.2 EST LA VOIE, ET C'EST LE MOUVEMENT DE LA 337.2 UNE TROISIÈME FOIS : une capacité activée
# ou déclenchée dont l'effet compile et qui ADD des ressources résout DÈS SA FINALISATION, sans
# jamais ouvrir la fenêtre de la 338.1.a ni celle de la 347.1 — le mouvement que la task-29 tranche
# 3 avait ouvert pour les capacités qui ciblent, et que cette famille-ci n'a JAMAIS emprunté.
# `ChainProcess::finalize()` porte un booléen d'appel et non un champ de schéma (le seul lecteur du
# corpus est `RiftboundActivateAction::immediateEffectOf()`, via `CompiledEffect::
# onlyAddsResources()`), donc ZÉRO SCHÉMA NE MONTE.
# ⚠️ ET LES DIX-SEPT CARTES NE CIBLENT PAS ET N'ATTEIGNENT AUCUNE DES DEUX FENÊTRES DE LA TASK-29 :
# le refus opaque `unsupported_effect: add_resource` que `#activees-fenetres` posait comme
# « où chercher ensuite » se referme SANS QU'UNE SEULE de ses cartes n'ouvre `338.1.a` ou `347.1` —
# `RiftboundActivationWindowsTest` le garde daté (`#tranche-3-sans-carte`), 56 porteuses de
# permission inchangées, 17 désormais exécutables et ZÉRO qui atteigne la fenêtre qu'elles portent.
# ⚠️ ET LES LISTES DE CORPUS BOUGENT LÀ OÙ LE CADRAGE ANNONÇAIT LE CONTRAIRE : `compile()` refuse la
# carte ENTIÈRE dès qu'UNE de ses capacités échoue à compiler, donc `unsupported_effect:
# add_resource` sur l'ACTIVATION bloquait aussi le simple fait d'ENTRER sur le plateau — quatre
# cartes (deux Seal Gear sur leurs deux tirages) rejoignent les deux listes de bout de plateau,
# 70 → 74 et 77 → 81, l'ÉCART restant à 7 pour la ONZIÈME fois : une capacité `[Add]` ne cible rien.
# LA REMESURE CPU VS CPU LE CONFIRME SANS QU'UN SIÈGE N'ACTIVE JAMAIS : sur un deck qui joue trois
# `Seal of Focus` + trois `Seal of Insight`, 98 cartes de plus sont posées et ZÉRO résolution
# d'`add_resource` n'a lieu — `FirstPlayThenFirstMovePolicy` n'active jamais, la task-38 des Gear
# pour la quatrième fois. Détail : .agent/moteur.md#add-resource-ouvre-sans-ouvrir et
# #duree-cpu-51.
# LE « you may » DE LA 383.3.a A SON PRODUCTEUR (task-52, tranche 1, 2026-08-31), et c'est la
# SIXIÈME fois qu'un refus opaque devient des lignes NOMMÉES — la première où le mouvement
# s'accompagne d'ENTRANTES : `unsupported_node: cost_gated:optional` passe de 22 cartes à ZÉRO, et
# la somme se referme au chiffre près — 14 refusées PAR LEUR NOM (`:kill` 5, `:exhaust` 3,
# `:composite` 2, `:burn` 1, `:discard` 1, `:disempower` 1, `:spend_buff` 1), SIX refusées PLUS
# PROFOND (`unsupported_effect:play` +2, `:move` +1, `unsupported_node:create_token` +1,
# `targeting_effect:grant_keyword:determiner:self` +1, `:ready:determiner:each` +1) et DEUX
# entrantes : 19 / 142 / 1 019 → 19 / 144 / 1 017, déclencheurs neutralisés 6, listes de corpus
# 74/81 → 76/83 (l'ÉCART reste 7 pour la TREIZIÈME fois — ni l'une ni l'autre ne cible depuis une
# MAIN, leur cible étant celle d'une capacité choisie une fois la carte posée).
# AUCUN DIXIÈME `AwaitingKind`, et c'est le ⚖️ n°1 : la question est servie par l'attente `pay`
# — même genre, même `detail` {energy, power}, mêmes `add:` de la 444.2.c — plus DEUX actions dans
# la même offre, `basecost:pay:{instance}` (383.3.a, offerte SEULEMENT si le pool couvre) et
# `basecost:decline:{instance}` (383.3.a.2, TOUJOURS offerte). C'est le mouvement de la task-39
# pour `choice` et de la task-40 pour `target` : une SECONDE SOURCE d'une attente existante.
# UN OPTIONNEL NE S'AUTO-RÉPOND JAMAIS (⚖️ n°3) : l'attente se pose MÊME quand le pool couvre, à
# l'inverse de la 444 — payer sans demander déciderait « oui » à la place du contrôleur. Et la
# sortie « non » n'est PAS un `unplay:` : la 444.2.a défait un ACTE DE JEU (358.5), or personne n'a
# joué cette capacité — la 383.3.a.2 la retire de la Chain et la déclare « to have not triggered ».
# LE SCHÉMA MONTE À 1.27 sans une clef de plus : `suspended.stage` gagne une QUATRIÈME valeur
# (`optional_cost`), parce que les quatre arrêts écrivent le MÊME objet et que « lequel est ouvert »
# n'est lisible nulle part ailleurs — une partie reprise ici finaliserait GRATUITEMENT une capacité
# dont personne n'a dit s'il la payait. Un payload 1.26 se lit « tout arrêt de ce plateau est une
# résolution, un coût de base ou une cible », ce qui est EXACT et non un défaut.
# ⚠️ ET UNE DES DEUX ENTRANTES N'ATTEINT JAMAIS CE CHEMIN, mesuré : `Mask Mother` (ven-094-166)
# écoute sa PROPRE défausse, donc sa capacité devrait partir depuis le Trash — or
# `GameEvent::looksBack()` ne concède le look-back qu'à `permanent_killed` (808.1.d.3). Elle
# compile, elle est jouable, et son « you may » est inatteignable : le cas de `Fae Dragon` /
# `buff_spent` sous une autre forme. `Icevale Archer` (unl-065-219) est le SEUL occupant réel.
# ⚠️ ET LES DEUX ACTIONS NE PORTENT PAS D'`instanceId`, ce qui est un écart au cadrage NOMMÉ : la
# clef dit « ce geste se fait SUR cette carte », vrai des neuf verbes du menu contextuel et FAUX
# ici — ce qu'on décide porte sur la CAPACITÉ, que la 383.3.a.2 retire sans que la carte bouge
# (377.3.a.1). Le navigateur compose depuis `chain.items[]`, là où `unplay:` est déjà composé ;
# cette ligne de front n'est PAS écrite, et l'écart est daté comme celui de `target` avant la 7a.
# LA REMESURE CPU VS CPU NE BOUGE RIEN ET AUCUNE SECONDE PAIRE N'EST MESURABLE : ni `Icevale
# Archer` ni `Mask Mother` n'est dans AUCUNE des 36 listes du corpus — le cas de `Fae Dragon`, de
# `combat_won` et de `Captain Farron` pour la QUATRIÈME fois. Et même avec une liste qui la
# porterait, `declines_optional_costs` décline toujours (⚖️ n°2). Détail :
# .agent/moteur.md#le-cout-optionnel, #le-cout-optionnel-remesure et #duree-cpu-52.
# ET LE « you may » NU SE SCINDE SANS QU'UNE CARTE N'ENTRE (task-52, tranche 2, le même jour),
# ce qui est la SEPTIÈME fois qu'un refus opaque devient des lignes NOMMÉES : `unsupported_node:
# optional` passe de 32 cartes à ZÉRO, remplacé par ONZE lignes dont la somme est 32 au chiffre
# près — `optional:play` 7, `:move` 6, `:return` 5, `:kill` 3, `:discard` 3, `:deal_damage` 2,
# `:reveal` 2, `:channel` 1, `:ready` 1, `:sequence` 1, `:choose` 1. Les trois colonnes ne bougent
# pas (19 / 144 / 1 017), les listes de corpus non plus (76 / 83).
# LE NOM EST CELUI DE L'EFFET INTERNE ET PAS CELUI DE L'ENVELOPPE, et c'est MESURÉ par une SONDE
# JETABLE — l'`optional` rendu transparent, la couverture relue, la sonde retirée (le motif de la
# task-37 et de la task-42 tranche 3) : TRENTE des 32 tomberaient de toute façon plus profond une
# fois l'enveloppe ouverte, leur `play`, `move`, `return` ou `reveal` n'ayant aucun handler.
# ⚠️ ET LA PISTE QUE LE CADRAGE DONNAIT À INSTRUIRE EST RÉFUTÉE PAR LA RÈGLE : répondre à un
# « you may » qui CIBLE par l'attente `target` avec une porte « aucune » ferait du MISTARGETING
# (359.3.e.9) le vocabulaire d'une DÉCISION — la 359.3.e ne connaît qu'une instruction IGNORÉE
# faute de cible, et la 383.3.a.1 dit que la décision porte sur la CAPACITÉ et jamais sur une
# cible. Les deux cartes que l'enveloppe ouverte ferait entrer le confirment : l'une est un 383.3.a
# NU (donc sans reste-à-payer — `pay` servirait {0, []}, une réponse fausse), l'autre est un SORT
# dont le « you may » se décide à la résolution (359.3.d).
# LE DIXIÈME `AwaitingKind` EST DONC UNE REMONTÉE AU DESIGN, rédigée et NON implémentée — forme
# proposée, les cinq raisons pour lesquelles aucune des neuf ne sert la question, et le chiffre
# qu'elle vaut (DEUX cartes sur 1 180) : docs/tasks/task-52-les-you-may.md#remontee-dixieme-kind.
# Détail : .agent/mesures.md#loptionnel-se-scinde et #la-piste-target-est-refutee.
# `return` (124.1) ET LE `move` D'EFFET (449) DÉPLACENT LA PREMIÈRE COLONNE, ce qui n'était plus
# arrivé depuis la task-35 : 19 / 144 / 1 017 → 21 / 144 / 1 015 (task-53, 2026-08-31), déclencheurs
# neutralisés 6 → 5, listes de corpus 76 / 83 INCHANGÉES. `unsupported_effect` 111 → 91 —
# `return` ×21 et `move` ×13 disparaissent en entier — et les DEUX sommes se referment au chiffre
# près : `return` 21 = 5 refusées par leur FORME (`:from:trash` 4, `:to:hand:owner:foreign_binding`
# 1) + 14 plus profond + 2 entrantes ; `move` 13 = 9 par leur forme (`:to:none` 5,
# `:from:battlefield` 2, `:to:battlefield` 1, `:to:base:owner:controller` 1) + 3 plus profond + 1.
# TROIS cartes entrent — `Factory Recall` et `Rebuke` (jouables, un bounce), `Sinister Poro`
# (exécutable, le `move`) — et UNE revient au refus : l'émetteur `returned` naît AVEC son handler
# (le précédent `buff`/`unit_buffed` mot pour mot), donc `Ripper's Bay` cesse d'être inerte et
# retombe sous `unsupported_trigger: role:none`. Le vocabulaire du rapport passe `move` et `return`
# de « sans handler » à « écrit, inatteignable (355.8) », avec leurs règles 420 et 124.1.
# ⚠️ ET `return` N'A AUCUNE GAME ACTION : la 454-458 ne couvre que le Recall (toujours vers la Base,
# et la 456 dit qu'un Recall n'est PAS un Move), donc le handler cite le FAIT — la 124.1, le
# changement de zone qui efface dégâts, compteur, statuts et attaches. Le test qui exige une Game
# Action de chaque handler gagne une exception NOMMÉE plutôt qu'un motif relâché.
# LE `move` D'EFFET PASSE PAR `StandardMove` ET N'EN ÉCRIT PAS UN SECOND : Contested (450),
# Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed`
# sont GRATUITS ; ce qui diffère est nommé par sa règle — la 144.1 (le moment), la 144.2/420.3.a
# (l'épuisement) et la 144.4 (les destinations) bornent un geste DISCRÉTIONNAIRE, pas une
# instruction. ZÉRO SCHÉMA NE MONTE : les deux destinations ouvertes sont des fonctions de l'objet
# déplacé (la main de son PROPRIÉTAIRE, 108.7 ; la Base de son contrôleur), donc rien à stocker — un
# `battlefield` à Location LIÉE reste refusé par son nom, sa destination étant un binding à
# résoudre. AUCUNE PAIRE NE MESURE LES TROIS ENTRANTES : aucune n'est dans les 36 listes du corpus,
# le cas de `Fae Dragon` pour la CINQUIÈME fois — la seconde paire mesure donc la SORTANTE et rend
# zéro écart graine par graine. Détail : .agent/mesures.md#return-et-move-remesure,
# #returned-remesure, #return-na-aucune-game-action et #duree-cpu-53.
# `[Tank]` (815) CHANGE L'ASSIGNATION DES DÉGÂTS (465.2.c) ET NON LE MIGHT, la QUATRIÈME famille de
# `GrantableKeyword` après Might, Move et Play (task-54, 2026-08-31) — l'imprimé et l'accord
# continu (couche Ability) lisent les SIX sources déjà écrites du résolveur, rien de neuf. L'ordre
# d'assignation reste AUTOMATIQUE (⚖️ n°2) : `CombatProcess::assign()` trie les cibles à Tank en
# tête par une partition STABLE, sans ouvrir d'attente — le choix humain de l'ordre est HORS
# PÉRIMÈTRE, une task à part. 21 / 144 / 1 015 → 21 / 155 / 1 003, `unsupported_keyword` perd
# EXACTEMENT ses 24 occurrences de `tank` (21 imprimés, 3 `grant_keyword:tank`) — 24 = 12 cartes
# qui QUITTENT le refus (1 jouable, 11 exécutables) + 12 refusées PLUS PROFOND (6
# `unsupported_ability`, 2 `unsupported_trigger`, 1 chacune de `unsupported_node`,
# `unsupported_effect`, `unsupported_field`, `trigger_subject_unknown`). Détail carte par carte :
# .agent/mesures.md#duree-cpu-54.
# ⚠️ ET L'ÉCART ENTRE LES DEUX LISTES DE CORPUS BOUGE POUR LA PREMIÈRE FOIS EN QUATORZE MESURES —
# 76/83 → 81/89, écart 7 → 8 : `Block` (grant_keyword ciblant une unité) n'entre que dans la
# SECONDE, les cinq autres entrantes (des unités/gear qui ne ciblent rien) dans les DEUX. C'est le
# second mouvement de cet écart après celui d'`En Garde` (task-35, 6 → 7), pour la MÊME raison —
# une entrante qui CIBLE grandit la seconde liste sans grandir la première.
# `create_token` (180-187) FAIT NAÎTRE UN OBJET QUI N'A PAS DE CARTE, la HUITIÈME façon de bouger
# ces chiffres et la première qui ne porte ni sur ce qu'une carte fait, ni sur ce qu'elle coûte, ni
# sur ce qu'elle vaut (task-55, 2026-08-31) : 22 / 155 / 1 003 → 23 / 165 / 992, `inert` 7
# INCHANGÉ, et le motif opaque `unsupported_node: create_token` passe de 29 cartes à ZÉRO. La somme
# se referme au chiffre près — 29 = 12 refusées PAR LEUR NOM (`:battlefield` 3,
# `:destination:choice` 3, `:destination:battlefield` 2, `:no_corpus_card:Sand Soldier` 2,
# `:no_corpus_card:Shadow Clone` 2) + 6 refusées PLUS PROFOND + 11 ENTRANTES, dont une seule dans
# la première colonne. Le vocabulaire du rapport bouge d'une ligne : `create_object` passe de
# « sans handler » à « EXÉCUTABLE », règle 439.
# LE MOT-CLEF DE LA GRAMMAIRE N'EST PAS UN MOT DU MOTEUR : `create_token` compile vers l'effet
# `create_object` qui existait DÉJÀ, donc aucun mot n'entre dans le dictionnaire, aucune exception
# n'est ajoutée à `ExecutableEffectTest`, et il n'y a pas de troisième `CompiledInstruction` — la
# 439.2.b dit qu'un objet créé « is not played », donc ni Chain ni Process of Play. AUCUN événement
# `token_created` n'est écrit, mesuré : ZÉRO capacité du corpus l'écoute, et `EventProducer`
# `#vacuite` demande de re-mesurer cette vacuité au prochain chantier plutôt que de la tenir pour
# acquise.
# ⚠️ ET L'ÉTAT D'ENTRÉE NE SE DÉRIVE PAS DU TYPE — le cadrage disait « `entersReady` : zéro occupant,
# pas de branche » et la mesure dit l'inverse : 30 des 32 nœuds Gold viennent d'une carte qui
# imprime « play a Gold gear token EXHAUSTED », c'est-à-dire une 184.1 en toutes lettres. Dériver de
# la 359.2.d (un gear entre PRÊT) aurait rendu ce Gold tapable le tour même, donc PLUS que la carte.
# Le descripteur est LU, et le refus `create_token:enters_ready` n'existe pas — les 13 `true` du
# corpus butent tous plus tôt. L'APPARIEMENT descripteur ↔ carte token est `type + nom + Might`
# (la Might pour les seules unités, `null` n'étant JAMAIS un joker), déterministe par le premier
# identifiant trié — le corpus porte QUATORZE cartes token et non dix, les tirages multiples de
# `Recruit` et de `Sprite` rendant l'appariement ambigu par construction. Schéma 1.28
# (`CardInstance::$isToken`, `Boardgame::$tokensCreated`), et la 186.1 (« un token hors du Board
# CESSE d'exister ») vit UNE fois, au point de passage unique de la 124.1 que `Kill`, `Discard`,
# `ReturnToHand` et `Recycle` adoptent. Détail : .agent/mesures.md#create-token-remesure,
# #le-descripteur-ecrit-letat, #la-186-1-a-un-point-de-passage et #duree-cpu-55.
# LES DETERMINERS `self` ET `each` (355.10.d) AGISSENT SANS DÉSIGNER, et c'est la NEUVIÈME façon
# de bouger ces chiffres — la PREMIÈRE qui n'ajoute AUCUN handler (task-56, 2026-09-02) : les huit
# précédentes écrivaient un émetteur, un applicateur, un artefact réparé, une classification, un
# prédicat de plateau, un coût, une passive ou un objet sans carte ; celle-ci apprend seulement au
# compilateur à DÉSIGNER L'OBJET AUTREMENT. 23 / 165 / 992 → 29 / 177 / 974, déclencheurs
# neutralisés SEPT inchangé, listes de corpus 86 / 95 → 91 / 100 (l'ÉCART reste 9), et le
# vocabulaire du rapport ne bouge d'AUCUNE ligne — la clef `effects` du --format=json est
# identique au byte. LA SOMME SE REFERME AU CHIFFRE PRÈS : 35 = 18 ENTRANTES (six jouables —
# `Thermo Beam`, `Grand Strategem`, `Decisive Strike`, `Downwell`, `On the Hunt`, `The Ruination` —
# et douze exécutables) + 3 refusées PAR LEUR NOM (`deal_damage:each:zone:battlefield`) + 14 PLUS
# PROFOND, dont huit qui changent de catégorie et six qui restent sous `targeting_effect` sur leur
# FILTRE. `targeting_effect` perd EXACTEMENT 26 cartes (69 → 43) = 18 entrantes + 8 déplacées.
# `self` COMPILE EN PAS `onSource` — la forme de la task-41 réutilisée telle quelle, donc aucune
# `requirement`, aucune attente, aucun mistargeting : « me » n'est pas une cible. ⚠️ Et la règle
# citée n'est PAS celle du cadrage : la 827.1.b.1 le dit pour `[Empower]`, la règle GÉNÉRALE est la
# 355.10.d (« programmatically selected … rather than chosen »). Le resserrement `namesItsSource()`
# de la task-53 n'est pas défait — un `self` accompagné d'une `reference` qui n'est ni nulle ni
# `role: self` reste refusé (359.3.e.14). ⚠️ Et DEUX effets entrent là où le cadrage en nommait un :
# `ready` (55 nœuds) et `buff` (18) portent la même forme que le `modifier` ; `deal_damage` (2),
# `kill` (10) et `heal` (0) butent PLUS TÔT et n'ont donc aucune branche.
# `each` SE LIT À LA RÉSOLUTION PAR LE MÊME ÉVALUATEUR QUE LES CANDIDATES — `AffectedObjects`, une
# interface de `Game/` dont l'unique implémentation de production est `RiftboundTargetView`, celle
# qui énumère déjà les candidates de la 355.8. C'est `#jamais-deux-listes` appliqué à un ENSEMBLE
# plutôt qu'à une offre, et la SEULE différence est une règle : le budget de `[Deflect]` n'est pas
# appliqué, la 809.1.c ne taxant qu'un CIBLAGE. `EffectStep` gagne sa CINQUIÈME façon de porter
# l'objet affecté, comptée dans la somme d'exclusivité. Un ensemble VIDE n'est ni un refus ni une
# instruction ignorée (la 359.3.e ne connaît que des CIBLES devenues invalides) : l'instruction
# fait ce que le texte dit, c'est-à-dire rien, sans erreur.
# ⚠️ `each:zone:battlefield` EST REFUSÉ PAR SON NOM, et le motif est une AMBIGUÏTÉ DE L'ARTEFACT :
# la 355.10.b fait de « all units at A battlefield » un ciblage DU battlefield, la 355.10.d dit que
# « all units at battlefields » ne cible rien — et la grammaire écrit la MÊME forme dans les deux
# cas. Trois cartes, deux au pluriel et deux au singulier ; ce qui l'ouvrira est une GRAMMAIRE.
# `all` reste refusé par son nom pour une raison MESURÉE : 3 nœuds contre 161 `each`.
# ⚠️ ET LA PORTÉE `self` DES PASSIVES N'EST PAS ROUVERTE — `static:target:self` compte 4 cartes et
# `static:target:each:any` 5, tête pour tête : le refus daté de la task-43 tient, et le périmètre
# est l'instruction EXÉCUTÉE. Ce qui reste refusé est nommé et mesuré : `up_to` 7 (355.13),
# `any` 6, `exactly` 1, les `filter:*` non lus 25, et 15 `grant_keyword:{mot}` qu'aucune famille de
# `GrantableKeywords` ne connaît. ⚠️ Et les AUDITEURS DE DÉSIGNATION passent de quatre à HUIT, ce
# que le cadrage n'avait pas prévu. ⚠️ ET UN PLATEAU PRÉ-MONTÉ A DÛ ÊTRE RE-DÉRIVÉ (le précédent
# de la task-23 tranche 1) : les deux listes de la paire de référence portent une entrante, donc la
# partie CPU dont `attaque-cible` était dérivé n'existe plus — graine 14 → 15, 462 pas → 158, et
# HUIT décisions du relevé CPU ne sont pas rejouables par un humain parce que le SMART PASS les
# accomplit pour lui. Détail : .agent/mesures.md#determiners-remesure, #self-nest-pas-une-cible,
# #le-meme-evaluateur, #each-zone-battlefield, #les-refus-nommes-tiennent et #duree-cpu-56.
# `[Temporary]` (816) EST UNE CAPACITÉ QUE LE RÈGLEMENT ÉCRIT ET QU'AUCUN ARTEFACT NE PORTE, la
# CINQUIÈME famille de `GrantableKeyword` et la première nommée par sa NATURE (task-57, 2026-09-03) :
# la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie RIEN — ni la Might (807/814),
# ni une permission de Move (810) ou de Play (822), ni l'assignation des dégâts (815) — il fait
# PARTIR une capacité (383). 29 / 177 / 974 → 31 / 180 / 969, `inert` SEPT INCHANGÉ, listes de
# corpus 91 / 100 → 92 / 101 (l'ÉCART reste 9, dix-septième mesure), `GameEvent` 16 → 17.
# LES DEUX SOMMES SE REFERMENT AU CHIFFRE PRÈS : le mot-clef vaut 11 = 4 ENTRANTES (`ogn-180-298`
# Fading Memories et `unl-070-219` Turn to Dust jouables ; `ogn-274-298` Sprite et `unl-t07`
# exécutables, deux cartes TOKEN qu'aucune main ne tient) + 7 refusées PLUS PROFOND, dont UNE
# (`sfd-104-221`) par un AUTRE mot-clef de son propre texte (`grant_keyword:deflect`) — le mouvement
# de Ganking, d'Ambush, d'Accelerate, de Deflect et de Tank pour la SIXIÈME fois ; et l'événement
# vaut 9 = 1 entrante (`unl-084-219` Sprite Queen, exécutable) + 8 plus profond.
# LA TÂCHE `BeginningEffects` CESSE D'ÊTRE VIDE, et c'est la première des deux tâches nommées et
# vides du tour à recevoir un producteur depuis la task-04 : `beginning_phase_started` (315.2.a.1)
# est le QUINZIÈME émetteur du dépôt et le PREMIER QUI NE NOMME AUCUN OBJET — une phase n'est pas un
# Game Object, donc `sourceInstanceId` vaut `null`, ce que les neuf écoutantes du corpus autorisent
# toutes (`subject.object: any`, mesuré). Il ne reste qu'UNE tâche vide (317.1.a) ; les quatre autres
# émetteurs de phase sont hors périmètre nommé (task-60).
# ⚠️ AUCUNE CARTE NE RETOURNE AU REFUS, ce qui n'était jamais arrivé avec un émetteur : les neuf
# écoutantes n'étaient pas comptées INERTES mais refusées sous `unemitted_event`, donc leur cri les
# fait ENTRER au lieu de les rendre — `inert` ne bouge pas d'un cran, là où `became_mighty` (task-25)
# et `returned` (task-53) faisaient remonter la troisième colonne.
# LE SCHÉMA MONTE À 1.29 et c'est la capacité SYNTHÉTISÉE qui l'impose : sur les 15 porteuses,
# SEPT impriment le mot-clef (dont deux tokens) et HUIT l'accordent par un `grant_keyword` en couche
# Ability, donc plus de la MOITIÉ des Temporary d'une partie n'ont aucune capacité à lire.
# `ChainItem::$sourceKeyword` et `PendingTrigger::$keyword` portent « c'est le MOT-CLEF qui écrit
# cette capacité », et `abilityIndex` devient NULLABLE — il n'existe AUCUNE liste où compter un rang.
# Un TROISIÈME `AbilitySection` aurait été le geste évident et il est FAUX : l'artefact n'en porte
# que deux, et lui en inventer une troisième affirmerait qu'il contient cette capacité.
# ⚠️ ET DEUX DÉFAUTS PLUS VIEUX QUE LA TASK SONT TOMBÉS AVEC, tous deux inatteignables avant elle :
# `ChainItem::awaitsItsController()` lisait `sourceAbilityIndex === null` pour dire « c'est une
# carte » — ce que `RiftboundChainView` `#source` contredisait depuis la task-19 — donc une capacité
# synthétisée GELAIT la partie sous une attente `pay` à `detail: null` ; et `EffectExecutor::kill()`
# passait par `onBoard()`, qui IGNORE `onSource`, donc la résolution rendait `steps: ["kill"]` sans
# que rien ne meure. Le second était latent depuis la task-56 : `Kill` n'avait le droit de nommer sa
# source que depuis cette task, et son premier occupant est LE RÈGLEMENT (816.1.b) plutôt qu'un nœud
# du corpus — les dix `kill:determiner:self` du corpus butent tous plus tôt.
# ⚠️ ET LE NOMBRE DE KILL PAR TEMPORARY EN PARTIE CPU EST ZÉRO, publié AVEC sa cause mesurée : sur
# 34 sessions portant un Sprite, 22 le montrent mort avec une désignation de Combat et `damage: 4`
# sur `might: 3`, et 33 le voient disparaître en phase MAIN — jamais à une Beginning Phase.
# `first_play_then_first_move` mène le token au Battlefield le tour même et le Combat le tue (323.5)
# avant que sa Beginning Phase n'arrive. Ce qui borne la mesure est la POLITIQUE et non le corpus,
# pour la neuvième fois. Les lots `order_triggers` valent zéro pour la même raison — deux Temporary
# vivants ensemble n'existent qu'au chemin HTTP. Détail : .agent/mesures.md#temporary-remesure,
# #le-sprite-meurt-avant-son-tour et #duree-cpu-57.
# LES CHOIX DE L'ÉTAPE 2 (355) sont écrits depuis le 2026-09-04 (task-58) : la 355.5 compile en
# DÉSIGNATION PURE — quatrième nature de `CompiledInstruction`, elle désigne et n'exécute pas, et sa
# cible passe par le MÊME `requirement()` qu'une action — et la 355.3 (les modes à puces) est la
# TROISIÈME source de l'attente `choice`, à laquelle on répond par `mode:{stepIndex}:{rank}`.
# Détail, sommes closes et écarts : docs/tasks/task-58-les-choix-de-letape-2.md.
# Aujourd'hui : 32 cartes sur 1 180 COMPILENT un effet, 180 sont exécutables sans rien exécuter,
# et 968 sont refusées, groupées par motif. (Le « 21 » que ce bloc publiait au titre de la task-54
# était PÉRIMÉ D'UNE CARTE : la mesure d'entrée de la task-55, rejouée, rend 22 / 155 / 1 003 — et
# c'est le dossier de la task-54 qui avait raison, pas cette ligne.) Les déclencheurs neutralisés
# valent SEPT, et le détail est publié plutôt que résumé : `unit_stunned` ×6,
# `card_seen_while_looking` ×1. Le nombre de refus doit DESCENDRE, et un motif ne se
# supprime jamais pour rendre le rapport vert — sauf quand un ÉMETTEUR naît, ce qui est le cas de
# la ligne suivante et s'est produit pour la première fois le 2026-08-24 (tranche 7b de la
# task-19 : le handler `discard` et son émetteur `card_discarded`, quatre cartes retournées au
# refus, 61 → 57 et 1 107 → 1 111).
# UN APPLICATEUR fait le mouvement inverse, et c'est la seconde façon de déplacer ces chiffres :
# la tranche 1 de la task-23 (2026-08-25) fait APPLIQUER `[Assault X]` (807) et `[Shield X]` (814)
# par le `LayersResolver`, donc le compilateur cesse de refuser une carte qui les imprime — HUIT
# cartes entrent (57 → 65, 1 111 → 1 103), `unsupported_keyword` descend de 224 à 195, et vingt et
# une autres se font refuser plus PROFOND, ce qui est le comportement voulu. Aucune n'entre dans
# les douze : un mot-clef de Might n'exécute rien, il modifie une caractéristique. Détail carte par
# carte : .agent/mesures.md#assault-shield-remesure.
# UN HANDLER DE PLUS déplace la PREMIÈRE colonne, ce qui n'était plus arrivé depuis la task-16 :
# la tranche 2 de la task-23 (2026-08-25) compile le nœud `modifier` arithmétique à durée
# (« Give a unit +2 [M] this turn », 477.3), donc CINQ sorts entrent (12 → 17, 1 103 → 1 098) —
# `En Garde`, `Discipline`, `Primal Strength`, `Punch First` et `Moonlight Affliction`, la première
# BAISSE de Might de ce moteur. `unsupported_node` descend de 186 à 169 (`modifier` ×34 quitte la
# tête du rapport) et DOUZE cartes se font refuser plus profond, dix d'entre elles sous
# `targeting_effect` — leur `modifier` compile, c'est leur cible qui les retient. Détail carte par
# carte, et l'artefact incomplet d'`En Garde` : .agent/mesures.md#modifier-remesure.
# UN ÉMETTEUR DE PLUS déplace la TROISIÈME colonne dans l'autre sens, et c'est la seconde fois :
# la tranche 3 de la task-23 (2026-08-25) écrit le handler `buff` (426) et son émetteur
# `unit_buffed` dans le même commit, donc les DEUX capacités qui l'écoutaient cessent d'être inertes
# et leurs cartes retournent au refus (65 → 63, 1 098 → 1 100, déclencheurs neutralisés 22 → 20).
# AUCUNE carte n'entre en échange : le handler est écrit et inatteignable depuis le corpus, comme
# `discard` l'a été entre la 7b et la tranche 1. Les HUIT porteuses d'un `buff` changent de motif
# vers un refus plus précis (`unsupported_effect` 77 → 69, `targeting_effect` 33 → 42) — leur
# instruction compile, c'est la FORME de leur cible qui les retient. Détail carte par carte :
# .agent/mesures.md#buff-sans-carte, et la remesure .agent/mesures.md#buff-remesure.
# UN TROISIÈME TABLEAU depuis le 2026-08-16, et il ne se lit pas comme les deux autres : « les
# déclencheurs neutralisés ». Un refus se pose désormais sur la plus petite action qui mentirait et
# non sur la carte entière (.agent/moteur.md#grain-action), donc une capacité qui ne peut PAS
# partir ici — rien ne stunne, rien ne change une Might — cesse de bloquer sa carte. 26 cartes
# sont entrées par là, et 20 y restent depuis que « rien ne défausse » puis « rien ne buffe » ont
# cessé d'être vrais. Ce
# compte-là n'a pas à descendre, il a à être RELU : un émetteur ou un handler de plus fait REVENIR
# ces cartes au refus, et c'est le seul chiffre du dépôt dont une remontée soit une bonne nouvelle.
# La couverture ne dit PAS tout ce que le moteur sait faire : depuis les Triggered Abilities,
# cinq cartes ÉCOUTENT, dont deux (un battlefield, une Legend) ne sont jamais jouables — elles
# arrivent en jeu par le montage. « Jouable » et « exécutable » ne sont plus le même compte.
# ET DEPUIS LA 355.8, « JOUABLE » DÉPEND DU PLATEAU. Un sort qui cible est injouable quand rien
# n'est visable (`RiftboundPlayableCards` ne l'offre pas) et jouable dès qu'une unité arrive :
# cette commande compte donc les COMPILATIONS, qui ne dépendent d'aucune partie, là où
# `RiftboundPlayableCardsTest` mesure les deux listes de bout de plateau (**92 et 102**, ÉCART **10**
# depuis le 2026-09-04 — `ven-052-166` (Mesmerize) entre dans la SECONDE seule : ses deux modes
# ciblent, donc elle est refusée sur un plateau vide et admise dès qu'une unité s'y trouve
# (docs/tasks/task-58-les-choix-de-letape-2.md) ; elles valaient 92 et 101 depuis le 2026-09-03 — la task-57 fait entrer UNE carte de chaque côté sans toucher à l'écart, ce
# qui est la dix-septième mesure et la douzième fois qu'il survit : `unl-070-219` (Turn to Dust) est
# un sort qui ne CIBLE pas, donc il entre des DEUX côtés. Les trois autres entrantes de la task sont
# dehors pour deux motifs — `ogn-274-298` et `unl-t07` sont des cartes TOKEN, qu'aucune main ne
# tient (179), et `ogn-180-298` demande un Power d'un domaine que les runes Mind du balayage ne
# produisent pas, pour la DIX-SEPTIÈME fois ; elles valaient 91 et 100 depuis que
# la task-56 fait entrer CINQ cartes de chaque côté sans toucher à l'écart,
# ce qui est la seizième mesure et la onzième fois qu'il survit : les cinq (`ogn-197-298`/`a` Teemo
# Scout, `ogs-006-024` Lux Illuminated, `sfd-020-221`/`a` Draven Vanquisher) ne CIBLENT pas depuis
# une main — leur `self` désigne leur propre source, donc elles entrent des DEUX côtés. Les treize
# autres entrantes de la task sont dehors pour le PAIEMENT (un Power Fury, Order, Body, Chaos ou
# Calm que les runes Mind du balayage ne produisent pas) pour la SEIZIÈME fois, sauf
# `sfd-210-221` (Hall of Legends), qui est un BATTLEFIELD et qu'aucune main ne tient ; elles
# valaient 86 et 95 depuis que la task-55 fait `create_token` (180-187) le TROISIÈME mouvement de cet
# écart en quinze mesures : CINQ entrantes de chaque côté (des unités qui posent un Gold ou un Bird
# et ne visent rien), plus `Wages of Pain` (sfd-070-221) dans la SECONDE seule — elle CIBLE
# (« Deal 3 to a unit at a battlefield »), ce qui la fait aussi entrer dans `TARGETED_SPELLS` 8 → 9
# et dans `AT_A_BATTLEFIELD_SPELLS` 2 → 3 (355.10.b). Les cinq autres entrantes de la task ne sont
# dans aucune des deux listes : deux Battlefields, une Legend et deux tirages qu'un Power d'un autre
# domaine retient. C'est la MÊME raison que les deux mouvements précédents — une entrante qui CIBLE
# grandit la seconde liste sans grandir la première ; elles valaient 81 et 89 depuis que
# la task-54 fait `[Tank]` (815) le PREMIER mouvement de cet écart en
# quatorze mesures : cinq entrantes de chaque côté, plus `Block` (un `grant_keyword` CIBLANT une
# unité) dans la SECONDE seule, ce qui fait passer l'écart de 7 à 8 — la même raison que le
# passage de 6 à 7 d'`En Garde` (task-35) ; elles valaient 76 et 83 depuis que
# la task-53 les laisse INTACTES le 2026-08-31 alors qu'elle fait entrer trois cartes, et les motifs
# sont DEUX : `Rebuke` et `Sinister Poro` demandent un Power CHAOS que les runes Mind du balayage ne
# produisent pas (le paiement, pour la quatorzième fois), et `Factory Recall` — 1 Energy et rien
# d'autre — vise un GEAR (355.8) quand les deux plateaux du balayage ne portent qu'une UNITÉ. C'est
# la première fois qu'une carte manque à ces listes parce que le plateau qu'elles montent ne porte
# pas le bon TYPE d'objet ; elles valaient déjà 76 et 83 depuis que
# la tranche 1 de la task-52 fait compiler le « you may » de la 383.3.a le 2026-08-31 — DEUX
# entrantes de chaque côté, l'ÉCART restant à 7 pour la TREIZIÈME fois : aucune des deux ne cible
# depuis une MAIN ; elles valaient 74 et 81 depuis que la tranche 1 de la task-51 fait résoudre un
# `add_resource` (429.2) le même jour — QUATRE entrantes de chaque côté, l'ÉCART restant à 7 pour
# la DOUZIÈME fois, et c'est `compile()` qui refuse la carte ENTIÈRE dès qu'UNE de ses capacités
# échoue, donc un refus sur l'ACTIVATION bloquait aussi le simple fait d'ENTRER sur le plateau ;
# elles valaient 70 et 77 depuis que
# la tranche 2 de la task-42 cesse de refuser `[Deflect]` le 2026-08-29 — QUATRE entrantes de chaque
# côté sur les SEPT que la tranche ouvre, l'ÉCART restant à 7 pour la DIXIÈME fois : les trois
# absentes sont deux tirages d'une unité à Power Chaos que les runes Mind du balayage ne produisent
# pas, et un TOKEN, qu'aucune main ne tient ; l'écart survit parce que porter le mot-clef ne fait
# pas CIBLER, ça fait coûter à qui cible ; elles valaient 66 et 73 depuis que
# la tranche 1 de la task-42 cesse de refuser `[Accelerate]` le 2026-08-27 — SIX entrantes de chaque
# côté, l'ÉCART restant à 7 pour la NEUVIÈME fois ; la mesure de fin de la task se trompait sur le
# motif, un coût imprimé en Energy seule se payant très bien avec des runes Mind, et le Power du
# surcoût ne décidant que de l'existence de la SECONDE forme ; elles valaient 60 et 67 quand
# la tranche 3 de la task-41 fait appliquer l'Empowered Ability le même jour — SIX entrantes de
# chaque côté, l'ÉCART restant à 7 pour la huitième fois parce que ni une capacité activée ni une
# passive ne cible à la pose ; elles valaient 54 et 61 quand
# la tranche 3 de la task-40 fait désigner la cible d'une capacité DÉCLENCHÉE le même jour —
# CINQ entrantes de chaque côté, l'ÉCART restant à 7 parce que ce qui cible est la CAPACITÉ et
# non la carte ; elles valaient 49 et 56 quand la même task a fait entrer `Scrapheap` par un
# `logic: or` le 2026-08-26 — sa tranche 2 en faisait entrer QUATRE de plus sans les bouger d'un
# cran, mesuré ; elles valaient 48 et 55 quand la task-35 a rendu son second `+1` à
# `En Garde` le même jour, l'ÉCART passant alors de 6 à 7 parce que
# cette carte-là cible ; 48 et 54 après les 24 Gear de la task-38, et 29 et 35 — la SECONDE a
# perdu `En Garde` le 2026-08-25 avec la task-27, son artefact réparé la faisant refuser ; les DEUX ont
# perdu deux cartes le 2026-08-25 au soir, les `Fiora, Worthy` que l'émetteur `became_mighty`
# rend au refus ; la seconde a
# gagné trois sorts le 2026-08-25 au soir, les `modifier` de la tranche 2, tous à cible, puis un
# quatrième avec la couche Ability de la tranche 4 ; la tranche 3 ne les bouge NI l'une NI l'autre).
# UNE COUCHE DE PLUS déplace la PREMIÈRE colonne d'un cran, et c'est la dernière tranche de la
# task-23 (2026-08-25) : le nœud `modifier` de la couche **Ability** (477.2, « Give a unit
# [Assault 3] this turn ») compile, donc `modifier:layer:ability` quitte le rapport
# (`unsupported_node` 169 → 163) et les mots-clefs qu'aucun lecteur n'applique le rejoignent sous
# leur propre nom (`unsupported_keyword` 195 → 200, `grant_keyword:ganking`, `:tank`, `:temporary`).
# UNE SEULE carte entre — `Cleave` (ogn-004-298), 17 → 18 et 1 100 → 1 099 — et c'est le plus petit
# mouvement du chantier : les neuf cartes que la couche retenait sont refusées plus profond pour
# huit d'entre elles. Elle apporte pourtant une PREMIÈRE que personne n'avait prévue — c'est la
# première carte exécutable du corpus à porter `[Action]` seul (806.1), donc la première qu'un
# Showdown puisse offrir. Détail carte par carte : .agent/mesures.md#grant-keyword-remesure, et la
# conséquence sur le Smart Pass : .agent/mesures.md#une-action-enfin.
# UN TROISIÈME ÉMETTEUR fait remonter la TROISIÈME colonne, et c'est le seul du dépôt livré SEUL —
# sans handler, sans carte qui entre : la task-25 (2026-08-25) écrit `became_mighty` (709), le
# premier détecteur de TRANSITION du moteur. Il ne suit aucun geste : le Cleanup compare la Might
# courante de chaque unité du Board à celle qu'il avait lue la fois d'avant (schéma 1.19,
# `CardInstance::$lastObservedMight`) et crie au franchissement de 5 vers le haut. Les QUATRE
# capacités qui l'écoutaient — `Fiora, Worthy` ×2, `Grand Duelist` ×2 — cessent d'être inertes et
# leurs cartes RETOURNENT au refus (63 → 59, 1 099 → 1 103, déclencheurs neutralisés 20 → 16,
# `no_producer` 12 → 8). Le refus avait été reconduit TROIS fois avec le même motif — un cri écrit
# dans un seul des quatre producteurs se tairait pour les trois autres — et sa condition de levée
# (« il arrive avec les quatre producteurs ») était écrite avec lui. Le motif de refus mesuré n'est
# PAS celui que le cadrage annonçait (`unsupported_trigger: role:none` et non `cost_gated`, `role:none`
# 20 → 24) : détail carte par carte, .agent/mesures.md#became-mighty-remesure et #pas-cost-gated.
# UN QUATRIÈME ÉMETTEUR NE DÉPLACE RIEN DU TOUT, et c'est le premier du dépôt dont on puisse le
# dire : la task-26 (2026-08-25) écrit `Buff::spend()` (702.2.b) et son cri `buff_spent`, donc
# l'événement quitte `UnemittedEvent` pour `GameEvent` (6 émetteurs → 7, 28 verdicts → 27) — et les
# TROIS colonnes restent à 18 / 59 / 1 103, les déclencheurs neutralisés à 16, chaque motif de refus
# tête pour tête. Le rapport `--format=json` est identique au byte près. La cause est mesurée :
# `Fae Dragon` (sfd-101-221) est la SEULE écoutante de `buff_spent` au corpus, et elle était déjà
# refusée sous `targeting_effect: buff:determiner:up_to` — par son AUTRE capacité, celle qui pose un
# compteur. Le cas 1 de `#grain-action` ne rend jouable qu'une carte dont le déclencheur inerte est
# le SEUL obstacle ; celle-ci en a deux. Le handler `spend_buff` n'existe d'ailleurs pas et ne peut
# pas exister aujourd'hui — sa règle n'est pas une Game Action 4xx et la 704.1 lui refuse une cible,
# donc son premier appelant sera le COÛT de la 357.2 (task-29). Détail :
# .agent/mesures.md#spend-buff-remesure et #fae-dragon-ne-bouge-pas.
# UN PROCESSUS DE PLUS ne déplace AUCUNE colonne et rend pourtant 172 refus lisibles, ce qui est un
# quatrième mouvement possible : la tranche 1 de la task-29 (2026-08-25) écrit le Process of Play
# d'une capacité ACTIVÉE (399, 401-406), et les trois colonnes restent à 18 / 63 / 1 099. Le refus
# opaque `unsupported_ability: activated` (×172) disparaît en entier au profit de DIX familles
# nommées — `activated_cost:exhaust` ×58, `activated:use_restriction` ×56, puis `disempower` ×6,
# `recycle` ×5, `kill` ×4, `cost_modifier` ×4, `power_without_domain` ×3, `discard` ×2,
# `spend_buff` ×1, `xp` ×1 — et 32 cartes tombent sur un motif PLUS PROFOND
# (`unsupported_ability` 410 → 378, `unsupported_effect` 69 → 97, `targeting_effect` 45 → 49).
# AUCUNE carte n'entre, et c'était MESURÉ AVANT d'écrire : sur les 242 capacités activées du corpus,
# 97 ont un coût standard et deux seulement portent un effet compilable — celles de `Renata Glasc,
# Mastermind`, que sa troisième capacité `static` refuse. C'est le troisième « écrit et
# inatteignable » du dépôt après `discard` et `buff`, et la tranche 2 l'ouvrira : `exhaust:self` est
# le coût de 105 des 106 coûts non standard et rend SEPT cartes exécutables. Détail :
# .agent/mesures.md#activees-remesure et #tranche-1-sans-carte.
# LES COÛTS NON STANDARD (357.2) déplacent la SECONDE colonne, et la tranche 2 de la task-29
# (2026-08-25) en ouvre HUIT : `exhaust:self` (105 des 106 coûts `exhaust` du corpus), `kill:self` et
# `spend_buff:self` sont payés par la SOURCE, donc sans rien demander à personne — 18 / 71 / 1 091,
# `activated_cost:exhaust` ×58 disparaît en entier, `unsupported_ability` 378 → 318.
# ⚠️ LES DEUX LISTES DE CORPUS NE BOUGENT PAS pour autant, et ce n'est pas une contradiction : les
# huit entrantes sont deux LEGENDS et deux GEAR (plus leurs tirages), donc aucune n'arrive par une
# main — un Legend est posé par le montage (107.4.d), un Gear n'est pas encore classé jouable (351.1).
# C'est la distinction que ce bloc énonce depuis la task-16, vérifiée par une tranche qui la rend
# spectaculaire. ET C'EST CETTE MESURE QUI A TROUVÉ UNE ZONE MANQUANTE : la Legend Zone est sur le
# BOARD (107.4), donc la 380 la vise — l'offre de la tranche 1 ne cherchait qu'à la Base et aux
# Battlefields, et les capacités d'un Legend auraient été inatteignables POUR TOUJOURS plutôt que
# tard. Détail : .agent/mesures.md#activees-couts-remesure et #la-legend-zone-est-sur-le-board.
# LES DEUX FENÊTRES (338.1.a, 347.1) ouvrent la tranche 3 de la même task et NE DÉPLACENT AUCUNE
# COLONNE — 18 / 71 / 1 091, chaque motif tête pour tête, les deux listes de corpus à 29 et 35. Ce
# n'est ni un échec ni une surprise : la tranche ne touche ni au compilateur ni à la liste jouable,
# elle ouvre une OFFRE. Ce qu'elle offre n'a d'ailleurs aucun occupant, et c'est mesuré avant
# d'écrire — 55 capacités activées portent une permission ([Reaction] 34, [Action] 18, +3 avec
# [Legion]) sur 56 cartes, et AUCUNE de ces cartes n'est exécutable. La plus grosse famille dit où
# chercher ensuite : 23 sont refusées sous `unsupported_effect: add_resource`, c'est-à-dire la
# famille de la 164.2 généralisée, que le moteur joue déjà par un autre chemin (429.2). Détail :
# .agent/moteur.md#activees-fenetres.
# L'ATTACHE (434) DÉPLACE LA SECONDE COLONNE DE VINGT-DEUX, le plus gros mouvement depuis Assault
# et Shield : la tranche 2 de la task-30 (2026-08-25) écrit le handler `attach` ET son émetteur
# `attached` dans le même commit, donc 18 / 93 / 1 069. VINGT-CINQ Equipment entrent — celles dont
# le `[Equip]` était le seul obstacle — et TROIS cartes reviennent au refus, les `Aphelios, Exalted`
# dont le déclencheur sur `attach` cesse d'être inerte (déclencheurs neutralisés 17 → 14). C'est la
# première fois qu'un même commit déplace les deux colonnes dans les deux sens.
# ⚠️ AUCUNE n'entre dans la PREMIÈRE colonne, et c'est exact : un `[Equip]` est une capacité
# ACTIVÉE (818.1) et non un effet de Play. Et `[Equip]` n'a demandé AUCUNE ligne au chemin
# d'activation de la task-29 — `fromKeywordId` n'est lu nulle part dans `src/`, donc ces quarante
# capacités étaient déjà offertes et seul leur effet les refusait. La 818.1.c.2 le dit :
# « Equip is functionally short for "[Cost]: Attach this gear to a unit you control" » — un
# raccourci d'écriture, pas un mécanisme. Détail carte par carte : .agent/mesures.md#attach-remesure.
# L'EFFECT TEXT (136) DEVIENT ACTIF SOUS ATTACHEMENT et ne déplace AUCUNE colonne — tranche 3 de la
# task-30 (2026-08-25), 18 / 93 / 1 069 inchangé. Ce qui bouge est une OFFRE que ces colonnes ne
# comptent pas : la tranche 2 avait transformé un silence EXACT (136.2.b rend la section inactive,
# donc l'ignorer n'était pas une perte) en perte silencieuse, puisque l'attache la RÉVEILLE. Le
# refus se pose donc sur `[Equip]` et pas sur la carte — cas 2 de `#grain-action` : « la carte est
# jouable et son Move est refusé » devient « la carte est jouable et son `[Equip]` est refusé ».
# Mesuré : 11 Equipment sur 40 gardent leur `[Equip]` (les dix à section vide plus `Sacred Shears`),
# 29 le perdent ; sur les 25 exécutables, trois restent équipables. ⚠️ ET UNE SEULE CARTE DU CORPUS
# ÉCOUTE par sa section 136 — `Sacred Shears`, `permanent_killed` → `draw` ; les quatorze autres
# sont bloquées par leur événement, par leur effet, ou par les deux. Détail :
# .agent/mesures.md#effect-text-actif et #une-seule-ecoute.
# UN ÉMETTEUR DE PLUS ferme un CAS ENTIER, ce qui n'était jamais arrivé : la task-37 (2026-08-25)
# écrit `move_completed` (453) dans `StandardMove`, donc 18 / 85 / 1 077 — la seconde colonne perd
# HUIT cartes et la troisième les gagne. Elles écoutaient leur PROPRE Move et étaient jouables
# *parce que* ce Move leur était refusé : c'est le CAS 2 de `#grain-action`, dont `move_completed`
# était l'unique porteur, et il disparaît avec lui — `EventProducer::OwnStandardMove`,
# `RefusalCode::ListenerEventUnemitted` et `RiftboundMoveAction::assertMovable()` sont retirés dans
# le même commit. `Traveling Merchant` (ogn-185-298), la carte qui a fait naître la doctrine du grain
# en partie 95, BOUGE — et cesse d'être jouable depuis une main. Déclencheurs neutralisés 14 → 6
# (`own_standard_move` 8 → 0), `unsupported_trigger` 93 → 112 (`role:none` 24 → 43),
# `unemitted_event` 113 → 102, les deux listes de corpus 29 → 21 et 35 → 27 (leur ÉCART reste 6),
# Chosen Champions exécutables 3/3 → 2/2.
# ⚠️ AUCUNE des 44 écoutantes ne compile : c'est un émetteur écrit et SANS AUDITEUR, comme
# `became_mighty` depuis la task-25. 41 sont refusées sur `role:none` — le compilateur lit
# `trigger.reference.role` là où l'artefact niche souvent `trigger.reference.reference.role`
# (179 déclenchements du corpus, forme UNIFORME) —, 2 sur `role:opponent`, et une seule passe le
# rôle pour se faire refuser par son effet. Le cadrage annonçait 47 écoutantes et prévoyait que les
# huit deviennent « jouables ET mobiles » : les deux moitiés sont fausses, mesurées.
# Détail carte par carte, la forme nichée et sa sonde chiffrée :
# .agent/mesures.md#move-completed-remesure, #le-role-est-niche, #le-marchand-a-deux-murs.
# `--refusal=targeting_effect` sortait les 31 cartes qu'un producteur de cibles ouvrirait ; elles
# sont 42 depuis que le `modifier` puis le `buff` compilent — le compte a REMONTÉ parce que dix cartes y sont
# ARRIVÉES d'un refus plus grossier (`unsupported_node: modifier`), et chacune est désormais refusée
# par sa FORME de cible et non par son effet (`determiner:each` de la 355.10.d, `determiner:self`,
# `filter:statComparisons`, `reference` de la 355.15…), donc chaque ligne dit son travail.
# ET LA HOMEPAGE LIT CE JOURNAL DEPUIS LES TASKS 49 / 50 (2026-08-30) — le tableau des neuf motifs
# et la ligne « 19 / 125 / 1 036 », datés, lus dans `var/effects-coverage-run.json` et jamais
# recalculés ; il était écrit à chaque passage et personne ne l'ouvrait.
php bin/console riftbound:effects:coverage
php bin/console riftbound:effects:coverage --refusal=targeting_effect
make effects-coverage

# La REMESURE CPU contre CPU, reproductible (`.agent/mesures.md#duree-cpu-16`) — N parties montées
# et déroulées par le VRAI chemin (`RiftboundStartGameSession` puis `advance()` en boucle, un
# snapshot par pas), graines 1..N, et un tableau de ce qui s'y est produit : demi-tours, victoires,
# cartes jouées, taps, cibles, choix, résolutions par effet, Burn Out, et la suite des longueurs
# GRAINE PAR GRAINE — c'est elle, et pas la moyenne, qui dit si deux relevés décrivent la même
# partie. Chaque tranche de la task-23 la rejoue et publie l'écart : une issue qui bouge est le
# résultat, pas un défaut.
# ELLE ÉCRIT ~24 000 SNAPSHOTS POUR 30 PARTIES, donc jamais dans une base qu'on garde : on lui
# passe une base jetable par `DATABASE_URL`, montée comme `db-test` PLUS `riftbound:decks:import`
# (la mesure résout ses decks par leur NOM). Les six lignes qui la montent sont dans le docblock de
# la commande. Ni la commande ni la cible ne la SUPPRIMENT — geste explicite, comme `db-test`.
# Elle a remplacé le `scripts/measure-cpu-vs-cpu.php` de la tranche 0 (task-23, tranche 1) : une
# commande passe par `make stan`/`make cs`, et elle échappe au piège du conteneur compilé qu'un
# script bootant le kernel à la main a payé une fois (task-19, 5.1.1).
# ELLE OPPOSE DEUX PROFILS depuis le 2026-08-25 (task-31) : `--behaviour1/--behaviour2` donnent à
# chaque siège le sien, donc un relevé est enfin une COMPARAISON et non un constat. Le défaut reste
# le profil par défaut du plugin des deux côtés, donc une ligne sans ces options mesure exactement
# ce qu'elle mesurait avant — ce que les huit remesures déjà publiées exigent pour rester
# comparables. Un profil inconnu échoue AVANT la première partie, et avant même la résolution des
# decks : un profil se vérifie contre une liste fermée en mémoire, un deck demande deux requêtes.
# ⚠️ SON PREMIER RÉSULTAT EST QUE LE SCORE FAIT PIRE, et il est publié tel quel : sur la paire de
# référence, `best_score:uniform` fait passer le siège 0 de 20-10 à 13-17, et la cause se lit dans
# une seule colonne — 427 cartes jouées contre 290. `first_play_then_first_move` déclare un ORDRE
# de genres (jouer avant bouger) que le vecteur uniforme n'a pas, donc le siège qui note bouge au
# lieu de poser et développe moins. Ce n'est pas un défaut du scoreur : c'est ce qu'« aucun poids
# choisi » veut dire. Détail, contrôle de siège et les deux autres paires :
# .agent/mesures.md#duree-cpu-31 et #pourquoi-le-score-fait-pire.
# La base jetable prend une étape de plus depuis la task-31 — `riftbound:ai:profiles:import` —,
# sans quoi un `--behaviour` `best_score:…` échoue avant la première partie. Les sept lignes qui la
# montent sont dans le docblock de la commande.
php bin/console riftbound:game:measure
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php bin/console riftbound:game:measure --behaviour1=best_score:uniform --behaviour2=deck_plan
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

# Les tests JAVASCRIPT — trois étages dans le conteneur `node` (task-17, 2026-08-16), et AUCUN
# dans `make test`, qui n'est pas ralenti d'une seconde. `make js` enchaîne les deux gratuits.
#
# Ils existent parce que le coût de l'aveugle a été mesuré : six tranches JS livrées « validées par
# lecture » (l'idiome `file_get_contents(...public/js/...)`, né faute d'exécuteur JS), et le premier
# vrai passage navigateur a trouvé en dix minutes le bug du drag natif du 2026-08-16. Rien de tout
# ça n'est une chaîne d'assets : le conteneur ne compile rien, ne sert rien, et `public/js/` reste
# écrit à la main et chargé tel quel (`.agent/frontend.md`).
#
#   js-install  `npm ci` dans le conteneur. Le lock est SUIVI, donc l'installation est
#               reproductible. À faire une fois (et après toute mise à jour du lock).
#   js-check    la syntaxe de TOUS les `.js` de `public/js/`, `deckbuilder/` compris. Ne prouve QUE
#               ça — un module valide peut lire un champ que le serveur ne sert plus.
#               ATTENTION en le modifiant : `node --check fichier.js` rend **0 sur un module ES
#               cassé** (la détection de syntaxe de Node abandonne après l'échec CommonJS), donc la
#               cible passe par `--input-type=module` et l'entrée standard. La forme évidente
#               aurait été verte sur n'importe quoi.
#   js-test     225 tests `node:test` sur la logique PURE, en ~220 ms. Les DIX derniers sont ceux de
#               la mini-tranche de plateau de la task-40 (`session-order-triggers.test.js`) : la
#               composition d'`order:{rangs}` (382, 383.3.d), la seule du dossier qui soit une
#               PERMUTATION et non une désignation — donc rien n'y est trié ni dédoublonné, à
#               l'inverse de `declared:` (117.1). ⚠️ Et l'INVERSION de la 340.1 y est éprouvée dans
#               les deux sens : la liste montre l'ordre de RÉSOLUTION, l'identifiant porte l'ordre de
#               PLACEMENT, et un test vérifie que la relire rend l'ordre de départ.
#               AUCUN parcours Playwright ne l'accompagne, et c'est MESURÉ : 210 parties sur six
#               appariements, ZÉRO `order_triggers` — voir `.agent/plateau.md#ordonner-des-declenchements`.
#               ⚠️ ET UN WORKTREE FRAIS NE SAIT PAS REJOUER `js-e2e` : il ne porte que les fichiers
#               SUIVIS, donc il lui manque `var/e2e-stage.json` (le manifeste des plateaux
#               pré-montés) et les 611 Mo de `public/images/game/*/cards/`. Ce qui remplace la
#               vérification est un contrôle « avec et sans » — le même arbre, la même base, les
#               modifications remisées puis remises : mêmes échecs des deux côtés, +1 test. Les modules de `public/js/`
#               sont importés TELS QUELS — pas de bundler, pas de copie, donc on éprouve le fichier
#               servi. Ne touche AUCUN DOM : pas de jsdom ici, et il ne doit pas y en avoir.
#   js-e2e      67 tests Playwright (Chromium, `[setup]` compris), **~8,0 min** — `js-e2e-full` en compte
#               68 et coûte **~17 min** depuis le 2026-08-25, voir plus bas. La mini-tranche de
#               plateau de la task-40 n'en ajoute AUCUN, et le zéro est mesuré et non subi : aucun
#               deck du corpus n'amène deux déclenchements d'un même siège sur un même fait.
#               `app:e2e:stage` ne fabriquant aucun état, il n'y a pas de plateau à monter.
#               Les TROIS derniers sont ceux de la task-40 tranche 3 (`session-attack-target.spec.js`) :
#               une capacité DÉCLENCHÉE qui demande sa cible (355.5.b) — la même attente que la 7a,
#               posée pour la première fois PENDANT un Combat, le « here » qui borne les candidates à
#               la Location de la source (359.3.f.1), et le clic qui vise. Zéro ligne de JS : le module
#               de la 7a y répond tel quel, et c'est ce que ce parcours existe pour constater.
#               Les TROIS derniers sont ceux de la task-38 (`session-equip.spec.js`) : un Gear lâché
#               à la Base qui entre PRÊT (149.1, 359.2.d), son `[Equip]` dans le menu contextuel, et
#               l'attache qui fait MONTER la Might servie (137.3) — le premier plateau du dossier à
#               porter `data-attachments`, et le premier parcours à se servir de `F9` pour ATTEINDRE
#               un geste (la main recouvre la rangée de runes, `.agent/plateau.md#f9-sert-enfin-a-quelque-chose`).
#               Les TROIS d'avant sont ceux de la task-39 (`session-merchant.spec.js`) : le Move
#               d'une unité qui OUVRE une question (383.3.b, le premier de ce dossier), et les deux
#               portes qui y répondent — le glissé main → Trash et le menu contextuel.
#               Les SEPT derniers sont ceux de la task-32 : cinq pour le menu contextuel et
#               l'activation d'une capacité (`session-activate.spec.js`, le premier `activate:`
#               jamais envoyé depuis un navigateur), un pour la preuve que le glissé et le menu
#               écrivent la même ligne de journal, et le solde d'un parcours de runes réécrit. Demande `make start`, `make db-e2e`
#               UNE fois, et rien d'autre : il appelle `make e2e-server` lui-même.
#
# L'E2E N'ÉCRIT PLUS DANS LA BASE DE DEV (2026-08-16 au soir, décision Raulnet sur un coût mesuré —
# amendement au ⚖️ de la task-17). Il a sa base et son serveur :
#
#   db-e2e      reconstruit `black_wall_tcg_e2e` — même Postgres, même utilisateur, autre base.
#               Les cinq étapes de `db-test` PLUS `decks:import` : l'e2e monte ses parties depuis
#               des listes réelles résolues par leur NOM, et n'a aucun accès à la base pour s'en
#               fabriquer. **`APP_ENV=dev` et surtout pas `test`** — `when@test` met la session en
#               `mock_file` (`config/packages/framework.yaml`), donc un vrai navigateur perdrait sa
#               connexion à chaque requête. Mesuré : **7,6 s**. Geste EXPLICITE comme `db-test` :
#               `js-e2e` ne le rejoue pas, sans quoi `make js-e2e ARGS=un-fichier` effacerait.
#   e2e-server  un second `php -S` dans le conteneur `php` DÉJÀ LÀ, port **8001**, même code, un
#               `DATABASE_URL` surchargé. Non publié sur l'hôte : seul le réseau compose l'atteint.
#               Idempotente par le PORT (bash `/dev/tcp` — pas de `pgrep` ni de `nc` dans l'image),
#               donc `js-e2e` l'appelle sans réfléchir. Il meurt avec le conteneur ; `make stop`
#               puis `make start` le laissent éteint et le passage suivant le rallume.
#               `make e2e-server-stop` l'arrête sans toucher au serveur de dev.
#
# CE QUE ÇA COÛTAIT, MESURÉ : un passage complet écrit **11 parties, 628 snapshots, 119 décisions et
# 22 sièges**, dont une seule CPU contre CPU qui en porte ~460 à elle seule — et tout ça atterrissait
# dans la base de Raulnet. Chaque tranche de la task-19 en ajoute. Le ⚖️ de la task-17 disait « à
# reconsidérer sur un coût mesuré » ; il l'était.
#
# CE QUI NE CHANGE PAS : les parties restent **gardées et étiquetées** `e2e:`, aucun `DELETE`, aucun
# élagage — seul l'endroit où elles s'accumulent a changé.
#
# CE QUE COÛTENT CES ~9 MINUTES, ET POURQUOI ON LES PAIE : un seul parcours en consomme la totalité —
# une partie CPU contre CPU déroulée du montage à la victoire par le bouton « Tour suivant ».
# Mesuré : **45 relances, jusqu'à T46, en 421 s**, soit ~600 pas à ~0,7 s le pas, reproductible à la
# graine près. L'essentiel est le SERVEUR (`POST /advance` écrit un snapshot et fait tourner le
# moteur, `GET /state` relit tout), pas le navigateur : la boucle demande deux requêtes par pas, et
# c'est le prix de l'invariant « `GET /state` est le seul chemin par lequel un état atteint
# l'écran ». C'est aussi le seul parcours qui éprouve la boucle de bout en bout et le seul qui
# constate qu'une partie se TERMINE dans un navigateur. `ARGS="… -g 'siège humain'"` isole le
# parcours court (2 s) quand on ne veut pas le payer.
#
# ⚠️ CE CHIFFRE ÉTAIT FAUX, ET LA PHRASE JUSTE AU-DESSUS AUSSI (corrigé le 2026-08-24, sur un défaut
# trouvé en partie réelle par Raulnet — `.agent/moteur.md#long-etait-vert-sur-un-gel`). Les
# **45 relances jusqu'à T46** n'étaient pas la fin d'une partie mais son **point de gel** :
# `projection.advance` mentait sur un Showdown que les deux sièges venaient de passer, le bouton
# s'éteignait, et ce parcours — dont les trois assertions sont satisfaites par un gel autant que par
# une victoire — concluait « finie ». La session est en base `in_progress`, 474 snapshots, jamais
# conclue. Il ne « constatait » donc PAS qu'une partie se termine dans un navigateur ; il le
# constate depuis, parce qu'il demande `lifecycle === 'finished'`.
#
# LE CHIFFRE DU 2026-08-24, même graine 4212, correctif en place : **70 relances, jusqu'à T71, en
# 1 106 s**, 953 snapshots, `finished` / `winner_index = 0`. Le plafond du parcours suit (quinze →
# quarante minutes, le même ratio) et `make js-e2e-full` passait de ~15 min à ~27 min — tout l'écart
# est ce parcours, et `make js-e2e` n'est pas touché d'une seconde puisqu'il l'exclut. Les deux blocs
# qui suivent comparent des mesures prises AVANT le correctif : ils restent exacts sur ce qu'ils
# comparent (une base, une charge machine) et faux sur ce qu'ils croyaient mesurer (une partie
# entière).
#
# ET IL A REBAISSÉ LE 2026-08-25 — **45 relances, jusqu'à T46, en 559,5 s**, `finished`, pour un
# `js-e2e-full` de **16 min 50** (52 verts). La cause n'a rien à voir avec le défaut ci-dessus :
# la tranche 1 de la task-23 fait APPLIQUER `[Assault X]` et `[Shield X]`, donc le camp qui subissait
# joue enfin sept cartes de plus et les parties CPU vs CPU sont deux fois plus courtes
# (`.agent/mesures.md#duree-cpu-23`, 62,4 → 29,2 demi-tours sur 30 graines). Le « 45 / T46 » de ce
# jour-là RESSEMBLE au faux chiffre du 2026-08-16 et n'a rien de commun avec lui : celui-ci porte
# l'assertion `lifecycle === 'finished'`, et la partie est bien conclue. Le plafond du parcours n'a
# PAS été rabaissé — il garde ses quarante minutes, parce qu'un plafond protège d'un moteur qui
# tourne en rond et pas d'une partie qui dure.
#
# CE CHIFFRE A ÉTÉ REPRIS SUR 8001, ET LA COMPARAISON EST LE SEUL INTÉRÊT DE L'AVOIR NOTÉ : mêmes
# **45 relances jusqu'au même T46** — la partie est identique, ce qui est le contrôle qu'on
# attendait d'un changement de base — en **507,8 s** contre 421 s, pour un total de **11 min 53**
# (16 verts). Le surcoût n'est PAS imputable au second serveur : la mesure a été prise pendant que
# la même session interrogeait Postgres en boucle et lançait `js-check`, c'est-à-dire dans les
# conditions que l'avertissement ci-dessous décrit déjà. Le relever proprement demande une machine
# au repos, et c'est la seule façon honnête de le faire.
#
# LES CHIFFRES ONT BAISSÉ LE 2026-08-16 PUIS REMONTÉ LE MÊME JOUR, et les deux mouvements sont
# voulus. Le JS de la vue de partie a été supprimé en entier (décision Raulnet — « on supprime tout
# le JS du boardgame et on reprend étape par étape ») et les spécifications du plateau sont parties
# AVEC les modules qu'elles éprouvaient : `js-test` 40 → 15, `js-e2e` 18 → 5 (2 min 45 → 15 s),
# `make test` 1 446 → 1 442. Puis les tranches de la task-19 les font remonter avec ce qu'elles
# livrent : tranche 1 (le squelette) `js-test` 15 → 44, `js-e2e` 5 → 7, `make test` 1 442 → 1 444 ;
# tranche 2 (le Mulligan, 117) `js-test` 44 → **55**, `js-e2e` 7 → **9** (+13 s), `make test`
# 1 444 → **1 445, 33 266 assertions** ; puis un **dixième** parcours avec le retour de F10 et
# l'équilibre haut/bas du cadre (`js-e2e` 9 → **10**, +11 s), et un **onzième** avec le correctif du
# rendu de la main (`js-test` 55 → **64**, `js-e2e` 10 → **11**, +20 s) ; tranche 3 (finir son tour,
# 305) `js-test` 64 → **73**, `js-e2e` 11 → **13** (+51 s, mesurés parcours par parcours) ;
# tranche 4 (taper une rune, 164.2) `js-test` 73 → **90**, `js-e2e` 13 → **16** (deux parcours de
# runes, 28 s et 36 s, plus un d'aperçu à 18 s), `make test` **inchangé à 1 450 / 33 288** — aucune
# tranche avant la 5 ne touche `src/`. Le principe de la reprise se lit dans ces chiffres — un test
# revient avec le geste qu'il constate, jamais avant : le JS rend et envoie un geste, il ne décide
# rien.
#
# UN CHIFFRE DE CE BLOC N'EST PAS COMPARABLE AUX AUTRES, ET IL FAUT LE SAVOIR AVANT DE S'EN
# ALARMER : le TOTAL de `js-e2e` a été relevé à 9 min 50 pendant que deux passages Playwright
# partageaient la même base de dev, contre 8 min 15 seul. Le parcours long y a mis 461 s pour les
# mêmes 45 relances jusqu'au même T46, contre 423 s seul — même graine, même partie, deux fois plus
# de monde sur le serveur. Le coût d'une tranche se mesure donc parcours par parcours, jamais au
# total du fichier.
make js-install                # une fois, puis après chaque mise à jour du lock
make js-check
make js-test
make db-e2e                    # une fois : la base que l'e2e joue (jamais celle de dev)
make js-e2e                    # le geste de BOUCLE : tout SAUF @long (la partie complète) — 2026-08-21
make js-e2e-full               # la suite ENTIÈRE, @long compris — le signal d'avant-merge, seul à
                               # prouver qu'une partie se TERMINE dans un navigateur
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
snapshotting (477.3.b), dependency (478-479) and the Trait layer (477.1) have no producer and
no branch — see its `#snapshotting` docblock, and `.agent/moteur.md` for what each would cost.

## Plugin structure convention

Each game plugin under `src/Plugin/{GameName}/` is meant to be self-contained (rules,
cards, prompts, schemas, analyzers, generated knowledge) so the Core never needs
game-specific knowledge. `.junie/agent.riftbound.json` documents the Riftbound plugin's
rulebook sources (`document/RiftboundCoreRules_en_EN.md` is authoritative; the `fr_FR`
version is translation-only) and analysis policies (closed vocabulary, deterministic
output, missing-data → ask rather than guess).