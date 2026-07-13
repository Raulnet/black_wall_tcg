# TASK

Analyze the attached official rulebook.

Your objective is to extract the effect dictionary required by a generic Trading Card Game engine.

Effects represent changes applied to the game state.

This analysis will be used after:

- GameStructure analysis
- Lexicon analysis
- Event analysis

and before:

- Card AST generation
- Lua execution mapping

---

# IMPORTANT

An effect describes WHAT changes in the game state.

Do NOT analyze:

- triggers
- events
- conditions
- strategy
- card value
- deck synergy
- balance

Examples:

"When I attack, draw a card."

Event:
Attack

Effect:
Draw Card

---

# SOURCE RULES

Use ONLY information explicitly defined in the rulebook.

Never invent effects.

Never infer effects from other TCGs.

Preserve official terminology.

If a concept is not explicitly supported by the rules, do not create it.

---

# EFFECT GRANULARITY RULES

Create one effect entry per reusable state-changing operation.
Do not create separate effects for tense or wording variants.
Merge wording variants into aliases when they produce the same state change.
Do not encode trigger or condition text inside the effect.

---

# OUTPUT

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json.

Use exactly this schema:

{
"version": "1.0",

"effects": [
{
"id": "",
"name": "",
"type": "",
"rawType": null,

      "aliases": [],

      "parameters": [
        {
          "name": "",
          "type": "",
          "required": false
        }
      ],

      "targeting": {
        "required": false,
        "targetTypes": []
      },

      "duration": null,

      "stackable": false,

      "description": ""
    }
]
}

---

# FIELD DEFINITIONS

## id

Machine identifier.

Use lowercase snake_case, derived deterministically from `name`:
- lowercase the official `name`;
- remove diacritics/accents;
- replace any run of non-alphanumeric characters with a single underscore;
- trim leading/trailing underscores.

The same `name` must always produce the same `id` across runs.

Examples:

draw_card

deal_damage

gain_keyword

move_zone

---

# REFERENTIAL INTEGRITY

Effect names and aliases should correspond to lexical tokens (typically ACTION) already produced in the Lexicon pass.
Do not invent state changes that are not explicitly supported by the rulebook.
Identifiers produced here (`id`) will later be referenced by the Grammar pass via `EFFECT_REF`; keep them stable and deterministic.


## name

Official effect name.

Example:

Draw


## type

Effect category.

Allowed values:

- DRAW
- DISCARD
- DAMAGE
- HEAL
- MOVE
- PLAY
- CREATE
- DESTROY
- RETURN
- REVEAL
- HIDE
- MODIFY_STAT
- GRANT_KEYWORD
- REMOVE_KEYWORD
- GAIN_RESOURCE
- PAY_RESOURCE
- CHANNEL
- READY
- EXHAUST
- BUFF
- SPEND_BUFF
- SCORE
- CONQUER
- LOOK
- CHOOSE
- COUNTER
- PREVENT
- REPLACE
- OTHER

When no controlled value applies, use `OTHER` and additionally set a free-text `rawType` describing the state change. For all other values, `rawType` must be null.


## aliases

Alternative wording.

Example:

[
"draw a card",
"draw cards"
]


## parameters

Values required by the effect.

Examples:

Draw:

[
{
"name": "amount",
"type": "number",
"required": true
}
]


Damage:

[
{
"name": "amount",
"type": "number",
"required": true
}
]


## targeting

Defines whether the effect requires targets.

Allowed `targetTypes` values:

- player
- unit
- card
- spell
- permanent
- resource
- rune
- zone
- location
- battlefield
- base
- buff
- object
- self
- opponent
- ally

Example:

Deal Damage:

{
"required": true,
"targetTypes": [
"unit",
"player"
]
}


## duration

Temporary duration.

Examples:

"this turn"

"until end of turn"


If no duration:

null


## stackable

True if multiple applications can coexist.

Example:

Damage:
false

Attack bonus:
true


## description

Short technical description.

Do not describe strategy.
