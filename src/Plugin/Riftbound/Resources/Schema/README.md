# Schema Validation

## Overview

The Schema directory contains the JSON Schema definitions used to validate generated knowledge files.

These schemas are not game data.

They are technical contracts between:

- LLM generated knowledge;
- the TCG Engine;
- the Plugin implementation.

The purpose is to guarantee that generated data remains:

- structured;
- deterministic;
- compatible with the engine.

---

# Architecture

The validation pipeline is:

```

Official Rules
|
v
RuleAnalyzer
|
v
Knowledge JSON
|
v
JSON Schema Validation
|
v
Validated Knowledge
|
v
Card Analyzer
|
v
Game Engine

````

---

# Why JSON Schema?

Large Language Models can produce valid JSON but still generate invalid structures.

Example:

Expected:

```json
{
  "name": "Assault",
  "parameters": [
    {
      "name": "value",
      "type": "number"
    }
  ]
}
````

Invalid:

```json
{
  "name": "Assault",
  "parameters": "value"
}
```

Both are valid JSON.

Only the schema can detect that the structure is incorrect.

---

# Schema Files

Each Knowledge file has its own validation schema.

```
Schema/

├── GameStructure.schema.json

├── Lexicon.schema.json

├── EventDictionary.schema.json

├── KeywordDictionary.schema.json

├── EffectDictionary.schema.json

└── GrammarDefinition.schema.json
```

---

# Schema Responsibilities

## GameStructure.schema.json

Validates the fundamental game definition.

Checks:

* players;
* deck rules;
* resources;
* zones;
* card types;
* turn structure.

Input:

```
Knowledge/GameStructure.json
```

---

## Lexicon.schema.json

Validates the game vocabulary.

Checks:

* tokens;
* aliases;
* categories;
* references.

Input:

```
Knowledge/Lexicon.json
```

---

## EventDictionary.schema.json

Validates possible game events.

Checks:

* event identifiers;
* triggers;
* event categories;
* parameters.

Input:

```
Knowledge/EventDictionary.json
```

---

## KeywordDictionary.schema.json

Validates game-specific keywords.

Checks:

* keyword names;
* parameters;
* categories;
* restrictions;
* duration.

Input:

```
Knowledge/KeywordDictionary.json
```

---

## EffectDictionary.schema.json

Validates game effects.

Checks:

* effect identifiers;
* effect types;
* parameters;
* targets;
* durations.

Input:

```
Knowledge/EffectDictionary.json
```

---

## GrammarDefinition.schema.json

Validates the parser grammar.

Checks:

* grammar rules;
* syntax patterns;
* AST nodes;
* components.

Input:

```
Knowledge/GrammarDefinition.json
```

---

# Relationship With Prompts

The generation chain is:

```
Prompt
  |
  v
LLM
  |
  v
Knowledge JSON
  |
  v
Schema Validation
```

Example:

```
Prompt/RuleAnalyzer/keywords.md

        |
        v

Knowledge/KeywordDictionary.json

        |
        v

Schema/KeywordDictionary.schema.json
```

The prompt defines:

> How to extract information.

The schema defines:

> What a valid result looks like.

---

# Relationship With Core Engine

The Core engine should never directly trust LLM output.

The correct flow is:

```
LLM Output

      |
      v

Schema Validator

      |
      +---- Invalid
      |
      v

Validated Knowledge

      |
      v

Plugin Services
```

---

# Versioning

Schemas must evolve with the game.

Example:

```
Schema/

├── v1/

│   └── KeywordDictionary.schema.json


└── v2/

    └── KeywordDictionary.schema.json
```

A change in the rules may require:

* new fields;
* removed fields;
* new structures.

Never silently modify a schema used in production.

---

# Design Rules

## Schemas contain no game logic

Wrong:

```json
{
  "keyword": "Assault"
}
```

The schema should not know Riftbound mechanics.

Correct:

```json
{
  "keyword": {
    "type": "string"
  }
}
```

---

## Schemas must remain deterministic

Avoid:

* free-form objects;
* unknown fields;
* ambiguous types.

Prefer:

* explicit properties;
* required fields;
* controlled structures.

---

# Future Usage

Schemas will also validate:

* CardKnowledge.json;
* DeckKnowledge.json;
* AI analysis results;
* Simulation snapshots.

Example future pipeline:

```
Card Text

    |
    v

CardAnalyzer

    |
    v

CardKnowledge.json

    |
    v

CardKnowledge.schema.json

    |
    v

AI / Deck Analysis
```

---

# Goal

The Schema layer is the safety boundary between probabilistic AI generation and deterministic game software.

The LLM can interpret.

The schema guarantees.

The engine executes.

