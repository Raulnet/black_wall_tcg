# TASK

Analyze the attached official rulebook.

Your objective is to extract the grammar rules used by the game to write card texts and rule statements.

The result will be consumed by a generic Trading Card Game parser to transform card text into an Abstract Syntax Tree (AST).

This analysis represents the syntax analysis phase of the rule compiler.

---

# IMPORTANT

You are extracting HOW sentences are structured.

You are NOT extracting:

- card power
- strategy
- balance
- deck interactions
- card evaluation

Do not explain what a card does strategically.

Only describe the grammar patterns used by the game.

---

# SOURCE RULES

Use only sentence structures explicitly present in the rulebook.

Never invent syntax from other games.

Preserve official wording patterns.

If a grammar pattern is not explicitly defined, do not create it.

---

# ANALYSIS OBJECTIVE

Identify recurring structures such as:

- Trigger abilities
- Conditional statements
- Cost payment statements
- Effect statements
- Target declarations
- Duration statements
- Choice statements
- Replacement statements
- Resolution statements

---

# PATTERN FORMAT

`pattern` must use abstract normalized templates, not raw copied rule sentences.
Use uppercase placeholders surrounded by angle brackets.

Examples:

- WHEN <EVENT>, <EFFECT>
- IF <CONDITION>, <EFFECT>
- PAY <COST>: <EFFECT>
- <EFFECT> UNTIL <DURATION>
- CHOOSE <TARGET>: <EFFECT>

---

# GRAMMAR EXTRACTION RULES

Extract recurring grammar templates, not isolated sentences.
If two sentences differ only by interchangeable component types, produce one generalized pattern.
Do not create one grammar rule per card text example.

---

# OUTPUT

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/GrammarDefinition.json.

Use exactly this schema:

{
"version": "1.0",

"grammarRules": [

    {
      "id": "",
      "name": "",
      "type": "",

      "pattern": "",

      "components": [

        {
          "name": "",
          "type": "",
          "required": false
        }

      ],

      "examples": [],

      "astNode": "",

      "description": ""
    }

]
}

---

# FIELD DEFINITIONS

## type

Allowed values:

- TRIGGER
- CONDITIONAL
- COST
- EFFECT
- TARGETING
- DURATION
- CHOICE
- REPLACEMENT
- RESOLUTION
- COMPOUND

## components.type

Allowed values:

- EVENT_REF
- EFFECT_REF
- CONDITION_REF
- TARGET_REF
- COST_REF
- DURATION_REF
- CHOICE_REF
- NUMBER
- KEYWORD_REF
- OBJECT_REF
- PLAYER_REF
- ZONE_REF
- LOCATION_REF
- RESOURCE_REF
- DOMAIN_REF
- CONNECTOR

## astNode

Use only normalized node names from this list:

- TriggerNode
- ConditionalNode
- CostNode
- EffectNode
- TargetNode
- DurationNode
- ChoiceNode
- ReplacementNode
- ResolutionNode
- CompoundNode

---

# REFERENTIAL INTEGRITY

The grammar pass runs after the GameStructure, Lexicon, Event, Keyword and Effect passes.

When a component references an entity produced by an upstream pass, it MUST match an identifier that actually exists in the already-generated knowledge files:

- `EVENT_REF` must reference an existing `id` in EventDictionary.json;
- `EFFECT_REF` must reference an existing `id` in EffectDictionary.json;
- `KEYWORD_REF` must reference an existing `id` in KeywordDictionary.json;
- `ZONE_REF` / `LOCATION_REF` must reference a zone/location name defined in GameStructure.json;
- `RESOURCE_REF` / `DOMAIN_REF` must reference a resource/domain defined in GameStructure.json or Lexicon.json;
- `OBJECT_REF` / `PLAYER_REF` must reference vocabulary present in Lexicon.json.

Do not reference identifiers that do not exist in the upstream files.
If a required referent does not exist upstream, do not emit the grammar rule.

Identifiers must be reproduced exactly (same deterministic snake_case as produced upstream).
