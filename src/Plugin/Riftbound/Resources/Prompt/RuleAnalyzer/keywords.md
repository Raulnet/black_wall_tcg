# TASK

Analyze the attached official rulebook.

Your objective is to extract the keyword dictionary required by a generic Trading Card Game engine.

Keywords represent named game abilities or mechanics that have a specific meaning defined by the rules.

The result will be consumed by:

- Card AST generation
- Semantic analysis
- Game AI evaluation
- Lua execution mapping

---

# IMPORTANT

A keyword is a named mechanic with a defined rules meaning.

Examples:

- Assault
- Shield
- Flying
- Tough

Do NOT extract:

- normal verbs
- generic actions
- costs
- resources
- zones
- events
- effects

Examples:

"Draw a card"

is NOT a keyword.

"Assault 2"

IS a keyword.

---

# SCOPE

Analyze ONLY:

- official keyword abilities
- keyword parameters
- keyword categories
- keyword restrictions
- keyword duration
- keyword rules references

---

# DO NOT ANALYZE

Do NOT include:

- card balance
- strategic value
- deck usage
- combos
- synergies
- power level

A keyword definition must be mechanical only.

---

# SOURCE RULES

Use ONLY information explicitly defined in the rulebook.

Never invent keywords.

Never infer keywords from other games.

Preserve official terminology.

If a keyword is mentioned but not defined, include it with:

"defined": false

---

# KEYWORD EXTRACTION RULES

Extract a keyword only if it is presented as an official named mechanic or ability.
If a word is capitalized or formatted like a keyword but has no explicit rules meaning, keep it only if the rulebook treats it as a defined mechanic.
If mentioned but not defined, include it with `defined: false` and leave undefined fields null or empty.

---

# FIELD NORMALIZATION

`category` must use the closest mechanical function, not thematic flavor.
`restrictions` must contain only explicit mechanical limitations.
`modifies` must contain normalized engine-facing property names from this controlled list when applicable:

- might
- attack
- defense
- damage
- bonus_damage
- movement
- targeting
- cost
- resource_gain
- resource_spend
- card_draw
- survivability
- trigger_window
- buff
- score
- ready_state

If no controlled property clearly applies, use an empty array.

---

# OUTPUT

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json.

Use exactly this schema:

{
"version": "1.0",

"keywords": [

    {
      "id": "",

      "name": "",

      "defined": true,

      "category": "",

      "rawCategory": null,

      "aliases": [],

      "parameters": [

        {
          "name": "",
          "type": "",
          "required": false
        }

      ],

      "duration": null,

      "restrictions": [],

      "modifies": [],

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

assault

shield

---

# REFERENTIAL INTEGRITY

Every keyword name and its aliases should correspond to lexical tokens (type KEYWORD) already produced in the Lexicon pass.
Do not introduce keywords that are not present in the rulebook.
Identifiers produced here (`id`) may later be referenced by the Grammar pass via `KEYWORD_REF`; keep them stable and deterministic.


## name

Official keyword name.

Example:

Assault


## defined

Indicates whether the rulebook provides an official definition.


## category

Keyword classification.

Allowed values:

- COMBAT
- DEFENSE
- MOVEMENT
- RESOURCE
- CARD_ADVANTAGE
- CONTROL
- TRIGGER
- STATUS
- SCORING
- OTHER

When no controlled value applies, use `OTHER` and additionally set a free-text `rawCategory` describing the mechanical function. For all other values, `rawCategory` must be null.


## aliases

Alternative forms.

Example:

[
"Assault X"
]


## parameters

Values provided with the keyword.

Example:

Assault 2

becomes:

[
{
"name": "value",
"type": "number",
"required": true
}
]


## duration

Temporary duration if the keyword is not permanent.

Examples:

"this turn"

"until end of turn"

If permanent:

null


## restrictions

Rules limitations.

Examples:

"Only during combat"

"Only units"


## modifies

Game properties affected.

Examples:

[
"combat_power",
"damage"
]


## description

Technical definition in one or two short sentences maximum.

Do not include strategic interpretation.
