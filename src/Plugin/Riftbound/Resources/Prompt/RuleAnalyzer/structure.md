# TASK

Analyze the attached official rulebook.

Your objective is to extract the structural definition of the game.

The result will be consumed by a generic Trading Card Game engine.

This analysis represents the first compilation pass of the rulebook.

Extract only the fundamental structures required to represent the game.

---

# SCOPE

Analyze ONLY:

- Player structure
- Deck construction
- Card categories
- Game zones (distinguish Zones vs Locations when the rulebook does)
- Resources (Runes / Domains / Domain Identity when applicable)
- Turn structure
- Phases
- Steps
- Scoring / Points / Victory Score system
- Win conditions
- Loss conditions
- Fundamental game objects

---

# DO NOT ANALYZE

Do NOT extract:

- Keywords
- Abilities
- Card text syntax
- Events
- Effects
- Triggers
- Targeting rules
- Strategic concepts
- Card evaluation

These elements will be analyzed by later passes.

---

# EXTRACTION RULES

Use only information explicitly defined in the rulebook.

Never infer missing information.

If a value is not defined:

- use null for single values
- use [] for collections

Preserve official terminology.

Do not rename game concepts.

---

# CLARIFICATION

`cardTypes` contains official categories of cards.
`zones` contains places where cards or objects can exist.
`resources` contains resource systems or spendable resource objects.
`gameObjects` contains only fundamental non-zone, non-resource, non-card-type entities explicitly defined by the rules and required by the engine model.

Do NOT model a "life" or "life points" system unless the rulebook explicitly defines one.
If the game uses a scoring / points system to win (e.g. a Victory Score reached by scoring Points), model it in `scoring` and `victoryConditions`, not as life.
`zones[].isLocation` must be `true` only when the rulebook explicitly designates the zone as a Location, `false` when it is explicitly not a Location, and `null` when the rulebook does not specify.

Do not place the same concept in multiple sections unless the rulebook explicitly defines it in multiple roles.

---

# GRANULARITY RULES

Do not create a `gameObjects` entry for every noun in the rulebook.
Only include persistent structural objects required to model the game.

---

# OUTPUT

Return ONLY the JSON content (no Markdown, no code fences, no explanation).
The pipeline will write it to src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json.

Use exactly this schema:

{
"version": "1.0",

"game": {
"name": "",
"version": "",
"description": ""
},

"players": {
"minimum": null,
"maximum": null,
"startingHandSize": null,
"maximumHandSize": null
},

"scoring": {
"hasScoreSystem": false,
"victoryScore": null,
"scoreName": null,
"scoringMethods": [],
"description": ""
},

"deck": {
"minimumCards": null,
"maximumCards": null,
"sideboardSize": null,
"constructionRules": []
},

"resources": [
{
"name": "",
"type": "",
"description": ""
}
],

"zones": [
{
"name": "",
"visibility": "",
"ordered": false,
"isLocation": null,
"description": ""
}
],

"cardTypes": [
{
"name": "",
"description": ""
}
],

"gameObjects": [
{
"name": "",
"description": ""
}
],

"turnStructure": [
{
"phase": "",
"steps": [
""
]
}
],

"victoryConditions": [
{
"condition": "",
"description": ""
}
],

"lossConditions": [
{
"condition": "",
"description": ""
}
]
}
