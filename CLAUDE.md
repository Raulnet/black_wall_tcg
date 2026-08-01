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

**`docs/CLAUDE_CODE_HANDOFF.md` is the living, session-by-session operational log for the
CardAst pipeline work** (current resolution %, schema version history, debugging methodology,
known gaps, next card to fix). Read it before starting any CardAst/parser work — it is
updated at the end of every session on that pipeline and is more current than this file
for that specific area.

The other built offline layer is the hypergeometric deck KPI, and its documentation is split
along the same Core/plugin line the code follows:

- `docs/DECK_ANALYSE.md` — the **generic** layer: the `DeckAnalyseInterface` contract, the
  `DeckAnalyse` entity, `Hypergeometric`, and how to add a game. No rune, no rule number.
- `src/Plugin/Riftbound/document/deck-analyse/` — everything **Riftbound**, sitting next to
  the rulebook it cites (`RiftboundCoreRules_en_EN.md`): the game model, the 12 KPI split by
  family (`kpi-draw`, `kpi-resources`, `kpi-combo`), the usage bound (`usage-bound.md`), the
  open questions (`limits.md`) and how it is verified (`verification.md`).

Read the relevant one before touching anything under `src/Core/Deck/`, `src/Core/Math/` or
`src/Plugin/Riftbound/Kpi/`. Cross-references between them use **named anchors**
(`usage-bound.md#flow`), not section numbers — numbers have drifted twice.

Only the Riftbound plugin has real content; `src/Plugin/CyberpunkTCG` is an empty
placeholder for a future second game, and the "Core" (`src/Core`) is intentionally
minimal/generic (LLM client interface, JSON schema validator interface) — game logic must
never leak into it.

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

Note : `.agent/lua.md` décrit une couche runtime pas encore implémentée (exécution de la
logique des effets de cartes), distincte du pipeline CardAst ci-dessous qui, lui, sert au
calcul des coups par l'IA (offline).

## Commands

```bash
# Run the full CardAst generation pipeline (parses card rules text -> AST JSON per card)
php bin/console riftbound:ast:generate --show-diagnostics
php bin/console riftbound:ast:generate --card-id ogn-XXX-298 --show-diagnostics

# List cards whose generated AST still has unresolved nodes (the regression-check tool
# to run before/after any grammar change — measure the whole corpus, not just the card
# you touched)
php bin/console app:riftbound:cards:report-unresolved --limit=20
# also supports: --format=json|csv --output=FILE --fail-on-find

# Normalize raw cards.json into cards.normalized.json (does not overwrite cards.json)
php bin/console app:riftbound:cards:normalize

# Parse/validate CardAst artifacts from normalized cards (older/alternate entrypoint)
php bin/console app:riftbound:cards:parse

# Discover/catalog symbols used in card text
php bin/console app:riftbound:symbols:discover

# Tests
php bin/phpunit
php bin/phpunit tests/Plugin/Riftbound/Command/RiftboundParseCardsCommandTest.php

# Local dev stack (Postgres via Doctrine bundle)
docker compose up
```

There is no separate lint/static-analysis tool configured (no PHPStan/Psalm config,
no PHP-CS-Fixer config present) — rely on `php bin/phpunit` and the diagnostics/
report-unresolved commands above as the correctness signal for pipeline changes.

## CardAst pipeline architecture (the active area of work)

Riftbound-specific — see `src/Plugin/Riftbound/CLAUDE.md` (loaded automatically when
working in that directory).

## Broader engine layers (designed, not yet built)

Per `docs/PROJECT_GUIDELINES.md`, the intended stack above CardAst is: `CardKnowledge`
(offline per-card metrics + synergy graph) → deck/game-plan analysis → a runtime decision
engine (`LayersResolver`, `EffectExecutor`, `FeatureExtractor`, Maxn/Expectiminimax +
PIMC search) → matchup/self-play → snapshot/replay. None of `CardKnowledge`,
`LayersResolver`, `EffectExecutor`, `SearchEngine`, or `SnapshotStore` exist in code yet;
`src/Plugin/Riftbound/Game/` (`Boardgame`, `Player`, `Zone`, `Battlefield`, `CardInstance`)
is the current MVP game-state model, scoped deliberately to 2-player 1v1 Duel only (no
Bo3 Match mode, no Team mode).

## Plugin structure convention

Each game plugin under `src/Plugin/{GameName}/` is meant to be self-contained (rules,
cards, prompts, schemas, analyzers, generated knowledge) so the Core never needs
game-specific knowledge. `.junie/agent.riftbound.json` documents the Riftbound plugin's
rulebook sources (`document/RiftboundCoreRules_en_EN.md` is authoritative; the `fr_FR`
version is translation-only) and analysis policies (closed vocabulary, deterministic
output, missing-data → ask rather than guess).