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

Only the Riftbound plugin has real content; `src/Plugin/CyberpunkTCG` is an empty
placeholder for a future second game, and the "Core" (`src/Core`) is intentionally
minimal/generic (LLM client interface, JSON schema validator interface) — game logic must
never leak into it.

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

```
Resources/Cards/cards.json (raw)
        │  app:riftbound:cards:normalize
        ▼
Resources/Cards/cards.normalized.json
        │  riftbound:ast:generate
        ▼
Resources/Knowledge/CardAst/{cardId}.json   (validated against CardAst.schema.json)
```

Pipeline stages, in order, under `src/Plugin/Riftbound/Ast/`:

```
Lexing/        Lexer, LexicalToken, LexiconIndex, SymbolIndex
               → tokenizes card text against the closed Lexicon/Symbol dictionaries
Segmentation/  AbilitySegmenter, AbilityGrouper
               → splits card text into abilities/segments using JSON dictionaries
Grammar/       ~28 classes, one parser per ability "shape"
```

Key classes in `Ast/Grammar/`:
- `AbilityShapeClassifier` — decides Static/Triggered/Activated/Replacement/SpellEffect
- `AstAssembler` — final orchestrator; assembles the per-card AST and owns
  `SCHEMA_VERSION`, which **must** stay in sync with `Resources/Schema/CardAst.schema.json`'s
  `schemaVersion` (these have drifted before — always bump both together)
- `TargetPhraseParser` — the most-reused parser (subjects, targets, zone/type/controller
  filters); when a new text pattern fails to resolve, check here first
- `StaticAbilityParser`, `TriggerClauseParser`, `SequenceEffectParser`,
  `EffectWrapperParser`, `ActionEffectParser`, `CostClauseParser`,
  `PlayCostAbilityParser`, `InEffectConditionParser`, etc. — one parser per grammatical form

Entry points: `Command/GenerateCardAstCommand.php` wires all ~20 parser objects by hand
(no DI/service.yaml) so the pipeline is portable — deliberately not autowired.
`Command/RiftboundReportUnresolvedNodesCommand.php` is the diagnostic/regression tool.

`Resources/Schema/CardAst.schema.json` is the versioned output contract. Every node kind
change requires grepping for all PHP construction sites of that node (`'kind' => '...'`)
to keep them in sync, or existing outputs silently become schema-invalid.
`Resources/Knowledge/*.json` (`Lexicon`, `KeywordDictionary`, `TagDictionary`,
`EffectDictionary`, `EventDictionary`) are the closed vocabularies — a new game concept
must extend a dictionary, never be absorbed as a parser special-case.
`Resources/Knowledge/CardAst/*.json` is generated output, not hand-edited.

### Debugging discipline for this pipeline (see handoff doc §4-§5 for full detail)

- Never guess how a token canonicalizes — verify it (small scratch script instantiating
  `Lexer`+`LexiconIndex`+`SymbolIndex`, never hand-reasoned). Two different words can
  canonicalize to the *same* token, creating ambiguity the code must resolve explicitly.
- Always test against the exact card text from the real corpus JSON, never a retyped
  paraphrase, and always run the real PHP command — never predict parser behavior by
  reading code.
- A card resolving with zero diagnostics doesn't mean it's *correct* — a generic code
  path can produce a structurally valid but semantically wrong result (lost info in
  `_unparsedContext`, wrong default). Inspect the generated JSON itself.
- Measure the whole-corpus diff before/after any change (`--show-diagnostics` with no
  `--card-id`, plus `report-unresolved`), not just the targeted card — fixes touching a
  shared canonical token have caused silent regressions on unrelated cards more than once.
- `NoopJsonSchemaValidator` (`src/Core/Validation/`) means there is currently **no real
  JSON Schema validation wired into the pipeline** — the corpus-wide diagnostics diff is
  the only safety net.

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