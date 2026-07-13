# TASK

Analyze the attached official rulebook.

Your objective is to build the lexical dictionary required by a generic Trading Card Game parser.

The output will be used by a lexer before any AST or semantic analysis.

The lexer only recognizes lexical elements.

Do NOT analyze:

- game mechanics
- strategy
- card balance
- interactions
- keywords behavior
- grammar
- semantic meaning

Only identify lexical tokens that may appear in:

- card texts
- game rules

Normalize every token.

Group all aliases under the same canonical token.

Do not duplicate entries.

---

# DISAMBIGUATION RULES

If a term is an official named mechanic, classify it as `KEYWORD`.
If a term refers to a place where objects exist, classify it as `ZONE`.
If a term refers to a participant or controller, classify it as `PLAYER`.
If a term refers to a game entity manipulated by rules text, classify it as `OBJECT`.
If a term only indicates selection, classify it as `TARGET`.

A token may appear in aliases of another token, but must have only one canonical token entry.

---

# TOKENIZATION RULES

Multi-word expressions must be extracted as a single token when they represent one official concept.
Do not split official fixed expressions into separate canonical tokens.

If a token is represented by a regular expression (numbers, variables, etc.), use the "pattern" property.

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json.

Use exactly the following schema.

{
"version": "1.0",

"tokens": [

    {
      "type": "",
      "canonical": "",
      "aliases": [],
      "caseSensitive": false,
      "multiWord": false,
      "pattern": null,
      "rawType": null,
      "description": ""
    }

]
}

The allowed token types are:

- ACTION
- CONDITION
- CONNECTOR
- DOMAIN
- DURATION
- EVENT
- KEYWORD
- LOCATION
- NUMBER
- OBJECT
- OPERATOR
- PHASE
- PLAYER
- RESOURCE
- STATUS
- TARGET
- ZONE
- VARIABLE
- OTHER

When no controlled type applies, use `OTHER` and additionally set a free-text `rawType` field describing the observed lexical role, so information is not lost. For all other types, `rawType` must be null.

Definitions:

ACTION
An executable verb.
Examples:
Play, Draw, Deal, Pay, Reveal

EVENT
Something that happens.
Examples:
Attack, Block, Cast, Defeat

CONDITION
Introduces a condition.
Examples:
If, Unless, While

CONNECTOR
Connects expressions.
Examples:
And, Or, Then

DURATION
Defines a duration.
Examples:
This turn, Until end of turn

KEYWORD
Official game keyword.
Examples:
Assault, Tough

OBJECT
A game object.
Examples:
Unit, Spell, Rune

PLAYER
Refers to players.
Examples:
You, Opponent, Ally

TARGET
Target designator.
Examples:
Target, Chosen

RESOURCE
Game resources.
Examples:
Rune, Force Rune, Energy

DOMAIN
A deckbuilding / identity domain used by Domain Identity.
Examples:
Fury, Calm, Mind, Body, Chaos, Order

STATUS
A state applied to an object.
Examples:
Ready, Exhausted, Hidden, Mighty, Buffed

ZONE
Game zones.
Examples:
Hand, Deck, Base, Trash, Chain, Legend Zone, Facedown Zone

LOCATION
A zone explicitly designated as a Location by the rulebook.
Examples:
Base, Battlefield

PHASE
Turn phases.
Examples:
Beginning Phase, Combat Phase

OPERATOR
Logical or comparison operator.
Examples:
Equal, At least

VARIABLE
Dynamic placeholders.
Examples:
X, N

NUMBER
Integer literal.
Use:

"pattern": "^[0-9]+$"

instead of aliases.
