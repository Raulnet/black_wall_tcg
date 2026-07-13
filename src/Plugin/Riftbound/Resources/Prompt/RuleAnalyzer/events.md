# TASK

Analyze the attached official rulebook.

Your objective is to extract the event dictionary required by a generic Trading Card Game engine.

Events represent things that happen during the game and can:

- trigger abilities
- modify game state
- be detected by cards
- be used as conditions

This analysis will be used after lexical analysis and before AST construction.

---

# IMPORTANT

Do NOT analyze:

- card balance
- strategy
- combos
- deck building
- keyword strength
- card text interpretation

Do NOT create effects.

An event describes something that happens.

An effect describes what happens because of it.

Example:

"Whenever you attack, draw a card."

Event:
- Attack

Effect:
- Draw card

Only extract the Event.

---

# SOURCE RULES

Use ONLY information explicitly defined in the rulebook.

Never invent events.

Never infer events from common TCG knowledge.

If an event is not explicitly defined, do not include it.

Preserve official terminology.

---

# EVENT GRANULARITY RULES

Create an event only if at least one of the following is true:

- the rulebook explicitly names it as something that happens;
- a rule or card timing statement can react to it;
- it is required to represent an official trigger structure.

Do not create invisible engine-internal events.
Do not split one official event into multiple events unless the rulebook clearly distinguishes them.
Merge tense variations into aliases.

---

# TYPE ASSIGNMENT RULES

Use `CARD` for playing, revealing, drawing, discarding, or otherwise handling cards as cards.
Use `COMBAT` for attack, block, or combat-resolution related events.
Use `RESOURCE` for gaining, spending, channeling, generating, or losing resources (including Runes).
Use `ZONE` for entering, leaving, hiding, or moving between zones.
Use `MOVEMENT` for movement of units between locations (Battlefields / Bases).
Use `TURN` for phase, step, or turn start/end events.
Use `PLAYER` for player-state changes.
Use `OBJECT` for state changes affecting a game object without being primarily a card-handling event.
Use `STATUS` for explicit status application or removal events (Ready, Exhaust, Hide, Reveal, Buff, becoming Mighty).
Use `SCORING` for scoring points, conquering, or reaching the Victory Score.
Use `SHOWDOWN` for events tied to the Showdown / Focus resolution model.
Use `CHAIN` for events tied to the Chain / Priority stack model.
Use `OTHER` only if none of the above applies. When using `OTHER`, additionally set a free-text `rawType` describing the observed category. For all other types, `rawType` must be null.

---

# OUTPUT

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json.

Use exactly this schema:

{
"version": "1.0",

"events": [
{
"id": "",
"name": "",
"type": "",
"rawType": null,
"aliases": [],

      "triggerable": false,

      "parameters": [
        {
          "name": "",
          "type": "",
          "required": false
        }
      ],

      "conditions": [],

      "description": ""
    }
]
}

---

# FIELD DEFINITIONS

## id

Machine identifier.

Use lowercase snake_case, derived deterministically from `name`:
- take the official `name`;
- lowercase it;
- remove diacritics/accents;
- replace any run of non-alphanumeric characters with a single underscore;
- trim leading/trailing underscores.

The same `name` must always produce the same `id` across runs.

Example:

attack

card_played

unit_defeated

---

# REFERENTIAL INTEGRITY

Every event term and its aliases should correspond to lexical tokens already produced in the Lexicon pass.
Do not introduce vocabulary that does not exist in the rulebook.
Identifiers produced here (`id`) will later be referenced by the Grammar pass via `EVENT_REF`; keep them stable and deterministic.


## name

Official game term.

Example:

Attack


## type

The category of the event.

Allowed values:

- COMBAT
- CARD
- RESOURCE
- MOVEMENT
- TURN
- ZONE
- PLAYER
- OBJECT
- STATUS
- SCORING
- SHOWDOWN
- CHAIN
- OTHER


## aliases

Alternative wording referring to the same event.

Example:

[
"attacks",
"attacking"
]


## triggerable

True if cards or abilities can react to this event.


## parameters

Dynamic values associated with the event.

Examples:

Attack:

[
{
"name": "attacker",
"type": "card",
"required": true
}
]


Card Played:

[
{
"name": "card",
"type": "card",
"required": true
}
]


## conditions

Restrictions required for the event.

Example:

Attack may require:

[
"attacking unit exists"
]


## description

Short machine-readable explanation.

Do not include strategy.
