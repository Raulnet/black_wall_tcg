# RuleAnalyzer Pipeline

## Overview

The RuleAnalyzer is responsible for transforming official game rules into structured knowledge usable by the TCG Engine.

The rulebook is considered the **source code** of the game.

The generated JSON files are considered **compiled knowledge artifacts**.

The pipeline follows a compiler-like architecture:

```

Official Rules
|
v
RuleAnalyzer
|
v
Knowledge Files
|
v
Card Analyzer
|
v
Card AST
|
v
Game Engine / AI

```

The objective is not to summarize the rules.

The objective is to extract machine-readable knowledge.

---

# Analysis Pipeline

The analysis is divided into independent passes.

Each pass has:

- one dedicated prompt;
- one JSON schema;
- one generated knowledge file.

The passes must be executed in order.

---

# 01 - GameStructure

## Prompt

```

structure.md

```

## Output

```

Knowledge/GameStructure.json

```

## Purpose

Defines the fundamental structure of the game.

This is the equivalent of defining the runtime environment.

It describes:

- players;
- deck rules;
- resources;
- zones;
- card types;
- turns;
- phases;
- victory conditions.

Example:

```

The game has:

* 2 players
* a deck
* a hand zone
* a resource system

```

This file answers:

> "What exists in this game?"

---

# 02 - Lexicon

## Prompt

```

lexicon.md

```

## Output

```

Knowledge/Lexicon.json

```

## Purpose

Defines the vocabulary recognized by the parser.

This is the lexical analysis phase.

It transforms text:

```

Force Rune

```

into:

```

RESOURCE_TOKEN

```

It contains:

- keywords;
- actions;
- events;
- resources;
- objects;
- zones;
- aliases.

This file answers:

> "Which words exist?"

---

# 03 - EventDictionary

## Prompt

```

events.md

```

## Output

```

Knowledge/EventDictionary.json

```

## Purpose

Defines events that can happen during a game.

Events are used by triggers and conditions.

Example:

Card text:

```

When I attack...

```

Creates:

```

Event:
Attack

```

This file answers:

> "What can trigger something?"

---

# 04 - KeywordDictionary

## Prompt

```

keywords.md

```

## Output

```

Knowledge/KeywordDictionary.json

```

## Purpose

Defines official game keywords.

A keyword is a named mechanic with a specific rules meaning.

Example:

```

Assault 2

```

is interpreted as:

```

Keyword:
Assault

Parameter:
2

```

This file answers:

> "What does this named mechanic represent?"

---

# 05 - EffectDictionary

## Prompt

```

effects.md

```

## Output

```

Knowledge/EffectDictionary.json

```

## Purpose

Defines operations that modify the game state.

Examples:

```

Draw card

Deal damage

Move object

Grant keyword

```

Effects are executed by the game engine.

This file answers:

> "How can the game state change?"

---

# 06 - GrammarDefinition

## Prompt

```

grammar.md

```

## Output

```

Knowledge/GrammarDefinition.json

```

## Purpose

Defines how sentences are constructed.

This is the syntax analysis phase.

Example:

Input:

```

When <EVENT>, <EFFECT>

```

Output:

```

TriggerNode
|
+ EventNode
  |
+ EffectNode

```

This file answers:

> "How do words become structures?"

---

# Why multiple prompts?

A single prompt asking:

"Understand the rules and analyze the cards"

would create an unstable result.

The RuleAnalyzer separates responsibilities like a compiler.

## Lexical analysis

```

Text
|
v
Tokens

Lexicon

```

## Syntax analysis

```

Tokens
|
v
AST

GrammarDefinition

```

## Semantic analysis

```

AST
|
v
Meaning

Events
Keywords
Effects

```

Each phase has a clear responsibility.

---

# Final Knowledge Model

After analysis:

```

Knowledge/

├── GameStructure.json

├── Lexicon.json

├── EventDictionary.json

├── KeywordDictionary.json

├── EffectDictionary.json

└── GrammarDefinition.json

```

These files are consumed by:

```

CardAnalyzer
DeckAnalyzer
AI Engine
Simulation Engine

```

---

# Important Design Rules

## Never put strategy here

The RuleAnalyzer does not answer:

- Is this card strong?
- Is this card playable?
- Is this card good in a deck?

Those questions belong to:

```

CardAnalyzer
DeckAnalyzer
AI Analysis

```

---

## Never mix games

Each plugin has its own knowledge.

Example:

```

Plugin/

├── Riftbound/

│   └── Resources/

│       └── Knowledge/

├── Magic/

│   └── Resources/

│       └── Knowledge/

```

The Core engine only consumes standardized structures.

---

# Goal

The final objective is:

```

Card Text
|
v
AST
|
v
Semantic Card Model
|
v
Deck Strategy
|
v
AI Decision Making

```

The RuleAnalyzer is the first compilation stage of the TCG Engine.
