> **Généré — ne pas éditer à la main.** Source : `RULE_Cyberpunk_TCG_EN_2026.md`, révision `NOV 17, 2026`.
> Chapitre `10` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/cyberpunk/split-rulebook.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --output src/Plugin/CyberpunkTCG/document/sections --write`. Vérifier : la même commande avec `--check`.

## 10 EFFECTS

10.1 An effect is card text that affects the game. Card text is the source of effects.
10.1.1 If a card’s effect text is unclear based on the official rules, refer to the FAQ on its official card database page.
10.1.2 Within card text, a line break indicates the end of the effect text.
10.1.3 Each separate paragraph on a card is considered a single effect.
10.1.4 When an effect refers to “this card,” “this Unit,” “this Legend,” “this Gear,” or another similar phrase, it refers to the source of that effect unless another rule or effect says otherwise.
10.1.5 If an effect refers to multiple potential targets, you can assume any restrictions and stipulations apply to all of them unless the effect delineates them separately.

EXAMPLE: The reminder text on a Gear reads “Equip to a friendly Unit or face-up Legend.” The restriction “friendly” applies to both the Unit and the face-up Legend.

10.1.6 If you control the source of an effect, it is considered “your” effect. You are the one who resolves it.
10.2 To “resolve” an effect, follow the instructions of that effect in the order they appear.
10.2.1 Always resolve as much of an effect as possible. See 2 GOLDEN RULES > Resolve as Much as Possible.
10.2.2 If an effect instructs both players to act at the same time, the turn player performs their actions first, followed by their Rival.
10.2.3 Once an effect starts resolving, you cannot play cards, activate effects, or resolve other pending effects until the current effect finishes resolving.
10.2.4 Effects cannot interrupt the activation or resolution of other effects. If an effect triggers in the middle of an activation or resolution, it becomes “pending resolution.” See Pending Resolution.
10.2.5 After an effect resolves, perform any required rule processing before resolving a new one or taking any actions.
10.3 An effect may include conditions. A “condition” is a requirement that must be true for an effect to apply. (Conditions are often “if” or “when” clauses.)
10.3.1 If a condition is false, do not apply its corresponding effect.
10.3.2 A condition is not a cost unless it is specifically within a cost. See 11.1 Cost.
10.3.3 A condition within an effect’s resolution is checked when that part of the effect resolves.
10.4 There are four types of effects: triggered effects, activated effects, persistent effects, and replacement effects.
10.4.1 A “triggered effect” becomes pending when its trigger condition is met.
10.4.2 You may use an “activated effect” at your discretion during your Main Phase.
10.4.3 A “persistent effect” continuously applies while its conditions (if any) are met.
10.4.4 A “replacement effect” replaces one game action or process with another.

##### VALID AND INVALID EFFECTS

10.5 An effect is “valid” if it can apply according to its text, the game rules, and the current game state.
10.6 An effect is “invalid” if it cannot apply according to its text, the game rules, or the current game state.
10.6.1 If all of an effect is invalid, ignore that effect.
10.6.2 If part of an effect is invalid, ignore the invalid part and resolve as much of the remaining effect as possible.
10.6.3 Even if an effect is invalid, it is still considered an effect on the card.
10.7 If an effect requires a target or choice with no legal options, the effect is invalid and the controlling player does not make a choice.
10.8 If an activated effect requires a target or choice as part of activation cost but no legal target or choice exists, the effect is invalid and you cannot activate it.
10.9 If an activated effect has additional activation conditions that are invalid, you cannot activate the effect.
10.10 If an effect becomes invalid after it activates or becomes pending, still resolve as much of the effect as possible.
10.10.1 If resolving a pending effect requires information about a game piece that is no longer valid, use the information from when the piece was last valid.

##### PENDING RESOLUTION

10.11 A “pending” effect is an effect that is waiting to resolve.
10.11.1 You cannot take any game actions until all pending effects are resolved.
10.11.2 Once an effect becomes pending, it remains pending until it resolves or a rule or effect removes it from pending.
10.11.3 After a pending effect resolves, it stops being pending.
10.12 If you have multiple pending effects, you may resolve them in any order.
10.13 If both players control pending effects at the same time, the turn player resolves all their pending effects before their Rival resolves all of theirs.
10.14 If a new effect triggers while resolving one, the new effect enters pending too. Finish resolving the current pending effect before resolving any new pending effects.
10.14.1 If both players have a new effect become pending while resolving an effect, the player currently resolving pending effects finishes resolving all of their pending effects (including the new ones) before their Rival resolves their new ones.
10.15 Once an effect is pending, later changes to the game state do not stop that effect from resolving (unless the effect includes a condition that must be true during resolution).
10.15.1 If a pending effect includes a condition that must be true during resolution, that condition must still be true when the effect resolves.

##### TRIGGERED EFFECTS

10.16 A triggered effect has a trigger condition.
10.16.1 A triggered effect becomes pending when (and only if) its trigger condition is met.
10.16.1.1 If a trigger effect has conditions beyond the trigger, those conditions do not need to be true when it triggers, only when you resolve it.

EXAMPLE: A friendly Unit with power 3 has an effect reads "{ATTACK} If this Unit has power 5+, draw 1." It has a Gear with the effect "When this Unit or Legend is spent, give it +2 power this turn." You declare an attack with the first friendly Unit; it only has power 3 when the {ATTACK} trigger enters pending, then gains the +2 power, making it power 5 at resolution. So, you draw a card.

10.16.2 If multiple triggered effects trigger at the same time, they all become pending.
10.16.3 If the same trigger condition is met multiple times, the triggered effect becomes pending once for each time that condition is met.

EXAMPLE: A friendly Unit’s effect text reads "When this Unit steals a Gig, increase it by up to 5.” In this example, the trigger is “When this Unit steals a Gig.” If the Unit steals 2 Gigs at the same time, then the effect “increase it by up to 5” becomes pending twice.

10.17 Triggered effects may use timing labels such as {ATTACK}, {CALL}, {PLAY}, or {DEFEATED}, or timing text such as “when,” “at the start of,” “at the end of,” and variations thereof. See 11 TERMS > Trigger Keywords.
10.17.1 When there are multiple trigger keywords before an effect, the effect activates when either trigger is met.

EXAMPLE: A Unit's effect reads "{PLAY} {ATTACK} Adjust a Gig by up to 1." The effect triggers when you play the Unit, and also triggers each time the Unit attacks.

##### ACTIVATED EFFECTS

10.18 You may activate “activated effects” as an action during your Main Phase. See 8.14 Activate an Effect.
10.18.1 You cannot activate an activated effect while resolving another action or effect, nor while any effects are pending resolution.
10.19 When an activated effect has a colon, the bolded text preceding the colon is the activation cost, and the text following the colon is the effect that resolves after you pay the activation cost. See 11.1 Cost.

EXAMPLE: A friendly Unit’s effect text reads "{Spend Icon} Swap a friendly Gig with a rival Gig.” This is an activated effect. During your Main Phase, you may spend the Unit as an activation cost; if you do, you gain the effect “Swap a friendly Gig with a rival Gig.”

10.19.1 Choices and costs before the colon are made or paid while activating the effect. Choices after the colon are made while resolving the effect.
10.19.2 You must pay all activation costs for an effect. If you can’t pay all required costs, you cannot activate the effect.
10.19.3 If an effect has multiple activation costs, pay them in the order that they appear.
10.20 Activate an activated effect by completing these steps in order.
10.20.1 Choose a valid friendly effect to activate. See 10 EFFECTS > Valid and Invalid Effects.
10.20.2 If the activated effect is on a card in a hidden area (like your hand), reveal it.
10.20.3 If the effect requires a choice or valid target, choose them.
10.20.4 Pay all activation costs in the order they appear. When you do, any effects triggered by the activation become pending.
10.20.5 Communicate the effect and any choices/targets to your Rival.
10.20.6 Resolve the effect. When you do, any effects triggered by the resolution become pending.
10.20.7 Resolve any pending effects.
10.21 Once an activated effect is activated, it resolves even if its source leaves the area it was in.

##### PERSISTENT EFFECTS

10.22 A persistent effect continuously applies while it is active.
10.22.1 A persistent effect is not activated.
10.22.2 A persistent effect never becomes pending.
10.22.3 A persistent effect applies only while its source is in the area where that effect is active.
10.23 If a persistent effect has a duration, it applies only for that duration.

EXAMPLE: A Unit's effect text reads "Other friendly Units have +2 power while attacking.” The Unit only gains +2 from the moment the Unit attacks until the attack ends.

10.23.1 When a persistent effect’s duration ends, that effect stops applying immediately once there are no other pending effects.

##### REPLACEMENT EFFECTS

10.24 A replacement effect replaces one action or process with another. (They often use “would” and “instead.”)

EXAMPLE: A friendly Unit inherits the effect text from a Gear that reads "If this Unit would be defeated, defeat its "DEADMAN TRANSMITTER" instead.” The effect “defeat [this Unit’s] "DEADMAN TRANSMITTER"” replaces the game process of defeating the Unit.

10.25 A replacement effect applies before (and instead of) the action or process it replaces. The replaced action or process does not occur at all.
10.26 If a replacement effect is optional, the player who controls that replacement effect may choose not to apply it.
10.27 If it’s not possible to perform the replacement, that replacement effect cannot be applied.
10.28 If one or more replacement effects could apply to the same action or process, apply mandatory replacement effects before optional replacement effects.
10.28.1 If multiple mandatory replacement effects could apply to the same action or process, the affected player (or the controller of the affected card) chooses which one to apply.
10.28.2 If multiple optional replacement effects are chosen to apply to the same action or process, the affected player (or the controller of the affected card) chooses which one to apply.
10.29 After a replacement effect is applied, check whether any other replacement effects can still apply to the new action or process.
10.29.1 Once a replacement effect has been applied to an action or process, that same replacement effect cannot apply to that same action or process again.
10.30 A replacement effect from a game mechanic supersedes mandatory replacement effects.

##### EFFECT CHOICES

10.31 If an effect instructs a player to choose, select, or otherwise make a choice, that choice is made when the effect instructs the player to make that choice.
10.31.1 If an effect requires a choice and no legal choice can be made, that choice is not made.
10.31.2 If an effect requires you to choose a specific number of targets, you must choose that number of targets. If you can’t, choose as many valid targets as possible up to that number instead.
10.31.3 If an effect requires a player to choose a number, that player must choose a non-negative whole number.
10.32 If multiple choices are required while resolving an effect, make those choices in the order written.
10.33 If an effect instructs multiple players to make choices at the same time, the turn player makes their choices first, followed by their Rival.
