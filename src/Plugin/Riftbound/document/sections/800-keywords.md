> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `800` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 800. Keywords

801. A **Keyword** is a specific term that appears on **Cards** that acts as a shorthand for a specific game effect, or     **ability** of any variety.

801.1. A **Keyword** can be an ability.

801.2. **Keywords** can be identified by having a **colored highlight** behind them.

801.2.a. The color of the highlight has no effect on gameplay.

801.3. **Keywords** can be referenced or specified by other **Game Effects.**


801.3.a. Other effects may grant **Keywords.**

801.3.a.1. The definition and rules of the specific **Keyword** will determine the behavior if a **Keyword** is granted while it is already present.

801.3.a.2. The effect that granted the **Keyword** will specify the duration for which it is granted.

801.3.a.3. If an effect that grants a **Keyword** does not specify a duration, the duration is as long as that **Game Object** remains on **the Board** or in its current **Non-Board Zone.**

801.3.b. Other effects may remove **Keywords.**

801.3.b.1. The effect that removed the **Keyword** will specify the duration it is removed.

801.3.b.2. If an effect that removes a **Keyword** does not specify a duration, the duration is as long as that **Game Object** remains on **the Board** or in its current **Non-Board Zone.**

802. A card can have any number of **Keywords.**

803. Similar to other rules text, execute any effects of **Keywords** in the order listed when reading the card from top     to bottom of the rules text.

804. Keyword Glossary

805. **Accelerate**

805.1. **Accelerate** is an **Optional Additional Cost** keyword.

805.1.a. **Accelerate** is present on **Units.**

805.1.b. **Accelerate** is functionally short for "As you play me, you may pay [1][C] as an additional cost. If you do, I enter ready."

805.1.b.1. If the unit has one or more domains, the Power portion of the **Accelerate** cost can be paid only with a Power that matches one of the domains of the unit.

805.1.b.2. If the unit has no domain, the Power portion of the **Accelerate** cost can be paid with [A] (a Power of any domain).

805.2. **Accelerate** is an **Optional Additional Cost** to be paid as a player plays the unit with the ability.

805.2.a. **Accelerate** costs cannot be paid while the unit is on the board, only as part of the steps of playing a card.

805.2.b. Paying the cost generates a **Delayed Replacement Effect.** Even if the unit loses the **Accelerate** keyword during the finalization process, as long as the cost was paid, that unit will still enter ready.

805.3. **Accelerate** has no function while on the board.

805.4. Multiple instances of **Accelerate** are redundant.

805.5. **Accelerate,** and whether or not a unit has **Accelerate,** is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

805.6. **Accelerate** generates a delayed replacement effect that replaces a unit entering the board exhausted with it entering ready. It does not enter exhausted and then become ready.

805.6.a. **Accelerate** will not interact with, or trigger, abilities that are affected by units becoming ready.

806. **Action**


806.1. **Action** is a **Permissive** keyword.

806.1.a. It is present on **Cards, Rune Abilities, Legend Abilities** or **Permanent Abilities.**

806.1.b. **Action** grants the corresponding card or effect permission to be played or activated during **Showdowns,** even when it is not the Controlling player's turn.

806.1.c. **Action** is functionally short for the following:

806.1.c.1. On Cards: "This can be played during showdowns on any player's turn."

806.1.c.2. On Activated Abilities: "This can be activated during showdowns on any player's turn."

806.1.d. **Action** is formatted as “[Action]” on spells, or “[Action][>]” on abilities.

806.2. The card or effect with this keyword is not restricted to showdowns. This permission is inclusive of all other timings and options available to the ability as written or by default.

806.3. **Action** does not alter the function of any instruction of the corresponding card or effect it is on. It is _only_ permission. _Example:_ Playing a Unit with Action still has the inherent restrictions of playing Units without Action. It can only be played to the controlling player's base or a battlefield they control.

806.4. Some passive abilities may grant a card or ability **Action** under certain conditions. The card or ability does not have the **Action** keyword unless and until those circumstances are true.

806.4.a. Those conditions might only be fulfilled while the card or ability is on the chain. In such a case, it can still be played or activated at the appropriate timing as long as doing so _could_ fulfill the conditions.

806.4.b. If the chain item does not fulfill the conditions by the time step 5: check legality has been reached, the actions taken while playing it are undone and it is returned to the zone it was played from if it is a card.

806.5. Action is a referenceable characteristic.

806.5.a. Whether or not a **Game Object** has **Action** is a characteristic of that **Game Object** and may be checked or referenced by other **Game Effects.**

806.5.b. Whether or not a **Spell** has **Action** is a characteristic of that **Spell** and may be checked or referenced by other **Game Effects.**

806.5.c. Whether or not an **Ability** has **Action** is a characteristic of that **Ability** and may be checked or referenced by other **Game Effects.**

807. **Assault**

807.1. **Assault** is a **Passive Ability** keyword.

807.1.a. It is present on **Units.**

807.1.b. **Assault** is formatted as "Assault [X]".

807.1.b.1. The X is referenced in the functional text of the ability.

807.1.b.2. The X is referred to as the **Assault Value.**

807.1.b.3. If X is omitted, it is presumed to be 1.

807.1.c. It is functionally short for "While I am an attacker, I have +X [M]."


807.1.d. Being an attacker means the **Unit** has gained the **Attacker** designation during **Combat.** _See_ **_rule 461. Combat_** _for more information._

807.1.d.1. **Assault** remains in effect as long as the **Unit** maintains the **Attacker** designation.

807.2. If a Unit has **Assault** or has been granted **Assault** and is granted **Assault** by an additional source, the **Assault Value** of all granted **Assault** keywords is summed. _Example:_ Petty Officer has Assault. It is chosen as the target of Cleave, which says "Give a unit [Assault 3] this turn." After Cleave resolves, Petty Officer has Assault 4 this turn.

807.3. **Assault,** and whether or not a unit has **Assault,** is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

808. **Deathknell**

808.1. **Deathknell** is a **Triggered Ability** keyword.

808.1.a. It is present on **Permanents.**

808.1.b. It is formatted as "[Deathknell][>] [Effect]".

808.1.b.1. [Effect] is the rules text for the specific instance of **Deathknell.** This is referred to as the **Deathknell** effect.

808.1.c. It is functionally short for "When I die, [Effect]."

808.1.c.1. [Effect] is the rules text of the **Deathknell** effect.

808.1.c.2. [Effect] may be written in the past tense. In doing so, it refers to the moment the **Deathknell** trigger was added to the chain, not any previous moment.

808.1.d. The Trigger for this and similar effects that trigger on their source’s death is the Permanent being **Killed** and sent to the **Trash.**

808.1.d.1. If the Permanent with the effect is not sent to the **Trash** , for example because its "killed" event was replaced with a recall, the triggered ability will be removed from the chain. _Example:_ Draven, Audacious is killed in combat. Draven reads in part “When I die in combat, choose an opponent. They gain 1 point.” Draven’s controller has a Zhonya’s Hourglass in base. Draven’s death is replaced by him being healed, recalled, and exhausted. Draven’s triggered ability will be removed from the chain.

808.1.d.2. The trigger will be added to the chain as a **Pending Item** before the card with an ability that triggers on its own death is moved to the trash due to a **Kill** instruction or a **Cleanup.**

808.1.d.3. Before the card is moved to the **Trash** , note its location, its attributes, and any other details related to the effect of its triggered ability to process the trigger after it has been **Finalized**.

808.2. Each instance of **Deathknell** a Permanent may have will trigger separately.

808.2.a. The controller will choose the order to add these **Triggers** to the chain.

808.3. **Deathknell,** and whether or not a permanent has **Deathknell,** is a characteristic of the permanent and may be checked or referenced by other **Game Effects.**

809. **Deflect**

809.1. **Deflect** is a **Passive Ability** keyword.


809.1.a. It is normally present on Permanents.

809.1.b. It is formatted as "Deflect [X]".

809.1.b.1. The X is referenced in the functional text of the ability.

809.1.b.2. The X is referred to as the **Deflect Value.**

809.1.b.3. If X is omitted, it is presumed to be 1.

809.1.c. It is functionally short for "Spells and abilities an opponent controls that target [me/this] cost an amount of Power equal to [Deflect Value] more to play as an additional cost for each time they choose [me/this]."

809.1.c.1. The Power used to pay this cost may always be of any Domain. _Example:_ A Fury spell targets an Order unit with Deflect. The Power used to pay the Deflect cost can be any Domain; it does not need to match the Domain of the spell or the target.

809.1.d. It is an effect that imposes a **Mandatory Additional Cost** on Spells and Abilities that choose the **Game Object** that has this ability. _See_ **_rule 349. Playing Cards_** _for more information._

809.2. If a **Game Object** has **Deflect,** or has been granted **Deflect,** and is granted **Deflect** by an additional source, the **Deflect Value** of all granted **Deflect** keywords is summed.

809.3. **Deflect,** and whether or not a **Game Object** has **Deflect,** is a characteristic of the permanent and may be checked or referenced by other **Game Effects.**

810. **Ganking**

810.1. **Ganking** is a **Passive Ability** keyword.

810.1.a. It is present on Units.

810.1.b. It is functionally short for "I may move to a battlefield from another battlefield with a standard move."

810.1.c. It is a passive ability that adds permissions to the Unit's Standard Move.

810.1.c.1. It does not restrict or remove options from the Unit's Standard Move.

810.1.c.2. It does not have an activation cost.

810.1.c.3. It does not give additional abilities or activations of Movement, only new options for the Standard Move.

810.2. Multiple instances of **Ganking** are redundant.

810.3. **Ganking,** and whether or not a unit has **Ganking,** is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

811. **Hidden**

811.1. **Hidden** is a keyword that acts as a prerequisite to perform the **Hide** Discretionary Action.

811.1.a. It is present on Spells, Units, and Gear.

811.1.b. It is functionally short for "While this card is in your hand or in your Champion Zone on your turn during an Open State, you may pay [A] to hide this facedown at a battlefield you control that doesn't already have a facedown card hidden there for as long as you control that battlefield. Beginning on the next turn, this gains [Reaction] and you may play this, ignoring its base cost."


811.1.c. It allows the player to take the Discretionary Action **Hide**.

811.1.c.1. Hide is not a subset of **Play**.

811.1.c.2. Hiding a card does not open a chain.

811.1.c.3. Playing a card from facedown (or "from Hidden") does open a chain.

811.1.d. Some choices made while playing a card from facedown are restricted to the battlefield where it was hidden. A card cannot be played from facedown if it is a spell with no valid targets under these restrictions. _See_ **_rule 355.6. Targeting_** _for more information._

811.1.d.1. A hidden permanent must be played to that battlefield.

811.1.d.1.a. This includes hidden gear, and overrides the normal restriction that gear have in only being allowed to be played to base.

811.1.d.2. If a hidden spell chooses any targets, those targets must be chosen from among options at the battlefield it was played from, unless it explicitly restricts targeting in such a way that makes this impossible. _Example:_ Emperor’s Divide is a spell with hidden that reads in part “Move any number of friendly units at a battlefield to their base.” When this spell is played from facedown, all units chosen for the spell must be located at the same battlefield it was played from.

811.1.d.3. If a play effect of a hidden permanent chooses any targets, those targets must be chosen from among options at the battlefield it was played to, unless the ability explicitly restricts targeting in a way that makes this impossible. _Example:_ Blastcone Fae is a unit with Hidden and “When you play me, give a unit -2 [M] this turn, to a minimum of 1 [M].” Because this is a play effect, its target must be chosen from among units at the battlefield it was played to if Blastcone Fae was played from facedown. Example: Tideturner is a unit with Hidden and “When you play me, you may choose a unit you control at another location. Move me to its location and it to my original location.” Because its play effect has a targeting restriction that can never be fulfilled by a unit at its battlefield, its target may be chosen freely from among the available options. Example: A spell reads in part “The next unit you play this turn can be played to any battlefield.” After playing that spell, a player plays Blastcone Fae from facedown to a battlefield other than the one where it was hidden. Blastcone Fae’s play effect must choose targets from among units at the battlefield Blastcone Fae was played to, not the one it was played from.

811.1.d.3.a. A play effect of a permanent played from facedown references information from its source when determining what battlefield it was played from and what targets are legal. _Example:_ A unit reads in part “When you play me, kill another friendly unit.” If it is played from the facedown zone, the play effect must choose a friendly unit at the battlefield the unit was played from. If the unit is no longer on the board when the play effect attempts to finalize, it will not be able to choose a legal target. If the unit is no longer on the board when the play effect attempts to resolve, the play effect will not be able to reference the information of where the unit was played from, and it will mistarget.

811.1.d.4. Each target is treated separately and individually when processing this rule. Example: Smoke and Mirrors is a spell that reads in part “Choose a unit you control and another unit you control at a different location.” If Smoke and Mirrors is played from facedown, the first unit chosen can be chosen at the battlefield Smoke and Mirrors was played from, so it must be. The second unit chosen explicitly restricts targeting in a way that makes this impossible, so it can be chosen from any location.

811.1.d.5. If a hidden spell or a play effect of a hidden permanent causes you to play a unit, you must choose to play that unit at that battlefield.

811.2. Abilities and instructions of hidden cards other than the choices listed above function as normal. _Example:_ Stand United is a spell that has Hidden and says “Buff a friendly unit. Buffs give an additional +1 might to friendly units this turn.” If it’s played from facedown, the first part of its ability must choose a friendly unit at the same battlefield, but the second part of its ability affects all friendly units with buffs, no matter where they are.

811.3. Instead of being hidden, a card with **Hidden** may be played for its cost as normal, at its normal timing with no restrictions on targeting.

811.4. Multiple instances of Hidden are redundant.

811.5. **Hidden,** and whether or not a card has **Hidden,** is a characteristic of the card and may be checked or referenced by other **Game Effects.**

811.5.a. This is true as long as the card is not facedown. A facedown card is not a card with **Hidden.**

811.6. A card that is **Hidden** gains **Reaction** the turn after it is hidden while facedown or played from facedown, and may be played any time a card with **Reaction** may be played as a result.

811.6.a. The property is granted to the card in its facedown state, and is not publicly known.

812. **Legion**

812.1. **Legion** is a **Dependent Keyword.**

812.1.a. It is formatted as "[Legion][>] [Text]".

812.1.b. Starting from the Keyword to the end of the clause, the entire statement is the **Legion Ability**.

812.1.b.1. **Legion** is functionally short for “If you have played another card this turn, this card gains [Text].”

812.1.b.2. The [Text] is the **Dependent Ability.**

812.1.c. As long as a card different than the one with the **Legion** ability has been **Finalized** by you on the same turn then the **Dependent Ability** is **Active** on the card with **Legion.**

812.2. All instances of **Legion** on cards a player controls are satisfied by that player playing a single card. _Example:_ One card has three different Legion Abilities. The Legion Text of all three abilities will be active as long as one card has been finalized by the card's controller earlier in the same turn.

812.3. **Legion** , and whether or not a card has **Legion** , is a characteristic of the card and may be checked or referenced by other **Game Effects.**

813. **Reaction**

813.1. **Reaction** is a **Permissive** keyword.

813.1.a. It can be present on **Cards, Rune Abilities, Legend Abilities** and **Permanent Abilities.**


813.1.b. **Reaction** grants the corresponding card or effect all abilities and permissions of **Action.**

813.1.c. **Reaction** , additionally, is functionally short for the following:

813.1.c.1. On Cards: "This can be played during **Closed States** on any player's turn."

813.1.c.2. On Activated Abilities: "This can be activated during **Closed States** on any player's turn."

813.1.d. **Reaction** is formatted as “[Reaction]” on cards, or “[Reaction][>]” on abilities.

813.2. The corresponding card or effect with this keyword is not restricted to **Closed States** or **Showdowns**. This permission is inclusive of all other timings and options available to the ability as written, Action's permissions, or by default.

813.3. **Reaction** does not alter the function of any instruction of the Card, Rune, or Effect it is on. It is _only_ Permission.

813.3.a. Playing **Units** with **Reaction** still has the inherent restrictions of playing **Units** without **Reaction.** It can only be played to the controlling player's base or a battlefield they control.

813.4. Some passive abilities may grant a card or ability **Reaction** under certain conditions. The card or ability does not have the **Reaction** keyword unless and until those circumstances are true.

813.4.a. Those conditions might only be fulfilled while the card or ability is on the chain. In such a case, it can still be played or activated at the appropriate timing as long as doing so _could_ fulfill the conditions.

813.4.b. If the chain item does not fulfill the conditions by the time step 5: check legality has been reached, the actions taken while playing it are undone and it is returned to the zone it was played from if it is a card.

813.5. **Reaction** is a referencable characteristic.

813.5.a. Whether or not a **Game Object** has **Reaction** is a characteristic of that **Game Object** and may be checked or referenced by other **Game Effects.**

813.5.b. Whether or not a **Spell** has **Reaction** is a characteristic of that **Spell** and may be checked or referenced by other **Game Effects.**

813.5.c. Whether or not an **Ability** has **Reaction** is a characteristic of that **Ability** and may be checked or referenced by other **Game Effects.**

814. **Shield**

814.1. **Shield** is a **Passive Ability** keyword.

814.1.a. It is present on Units.

814.1.b. **Shield** is formatted as "Shield [X]".

814.1.b.1. The X is referenced in the functional text of the ability.

814.1.b.2. The X is referred to as the **Shield Value.**

814.1.b.3. If X is omitted, it is presumed to be 1.

814.1.c. It is functionally short for "While I am a defender, I have +X [M]."

814.1.d. Being a defender means the **Unit** has gained the **Defender** designation during **Combat.** _See_ **_rule 461. Combat_** _for more information._

814.1.d.1. **Shield** remains in effect as long as the **Unit** maintains the **Defender** designation.


814.2. If a **Unit** has **Shield,** or has been granted **Shield,** and is granted **Shield** by an additional source, the **Shield Value** of all granted **Shield** keywords is summed. _Example:_ Stalwart Poro has Shield. It is chosen as the target of Block, which says "Give a unit [Shield 3] and [Tank] this turn." After Block resolves, Stalwart Poro has Shield 4 this turn.

814.3. **Shield,** and whether or not a unit has **Shield,** is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

815. **Tank**

815.1. **Tank** is a **Passive Ability** keyword.

815.1.a. It is present on Units.

815.1.b. It is functionally short for "I must be assigned lethal damage before any other unit with the same controller as me that does not have [Tank] during the Combat Damage step."

815.1.c. It alters how players can elect to assign combat damage during combat.

815.1.c.1. Players must still assign lethal damage to a unit before moving to the next when assigning their damage.

815.1.c.2. If more than one unit with **Tank** is present with the same controller in Combat, damage may be assigned to any of them. Units without **Tank** are invalid assignments until all units with **Tank** have lethal damage assigned to them.

815.2. Multiple instances of **Tank** are redundant.

815.3. **Tank,** and whether or not a unit has **Tank,** is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

816. **Temporary**

816.1. **Temporary** is a **Triggered Ability** keyword.

816.1.a. It is present on Permanents.

816.1.b. It is functionally short for "At the start of this permanent's controller's Beginning Phase, before scoring, kill this."

816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.

816.2. Multiple instances of **Temporary** are redundant.

816.2.a. Regardless of how many instances there are, the ability will only trigger once.

816.3. **Temporary,** and whether or not a permanent has **Temporary,** is a characteristic of the permanent and may be checked or referenced by other **Game Effects.**

817. **Vision**

817.1. **Vision** is a **Triggered Ability** keyword.

817.1.a. It is present on Permanents.

817.1.b. It is functionally short for "When this is played, [Predict].”

817.1.c. The trigger is the permanent entering the Board.

817.2. Multiple instances of **Vision** trigger separately.

817.2.a. The player may choose to recycle or not recycle for each instance of **Vision** separately.


817.2.b. If the player does not recycle the top card and nothing else happens in between the triggers resolving, each instance of **Vision** will see the same card.

817.3. **Vision,** and whether or not a permanent has **Vision,** is a characteristic of the permanent and may be checked or referenced by other **Game Effects.**

818. **Equip**

818.1. **Equip** is an **Activated Ability** keyword.

818.1.a. **Equip** is present on **Gear** with the tag **Equipment.**

818.1.b. **Equip** has a cost to activate and **Attaches** the card with **Equip** to a chosen **Unit** when the cost is paid.

818.1.b.1. **Equip’s** choice is a **Target.**

818.1.b.2. The chosen **Unit** will become the **Top-Most Card** for the **Attach** action.

818.1.c. **Equip** is formatted as “ **Equip** [Cost]”

818.1.c.1. If paying costs or making choices for this ability causes triggered abilities to trigger, they will be placed on the chain above this ability in a **Pending** state. _See_ **_rule 376. Activated Abilities_** _for more information._

818.1.c.2. **Equip** is functionally short for “[Cost]: **Attach** this gear to a unit you control.”

818.1.c.3. **Equip** costs may include both resource costs and non-resource costs.

818.1.c.4. **Equip** abilities may also include text that alters the **Equip** cost. Such text is taken into account when determining a card’s **Equip** cost when paying for the ability.

818.1.c.5. **Equip** abilities may include text that alters the timing or targeting of the **Equip** ability.

818.2. When the **Attach** action completes from this keyword, the **Unit** that was chosen is considered to have been **Equipped** by the **Gear** with this ability.

818.2.a. This is an event other **Game Effects** and **Triggered Abilities** can reference.

818.3. **Equipped** is the state of a **Top-Most Card** being **Attached** by one or more cards that are **Equipment.**

818.3.a. The state of being **Equipped** is synchronous with that of the **Attached** state of the **Equipment.**

818.3.b. A **Top-Most Card** is **Equipped** as long as one or more of its **Attached** cards are **Equipment.**

818.3.c. The state of being **Equipped** corresponds to a **Top-Most card** having a card with **Equip** that is **Attached** to it.

818.4. Multiple instances of **Equip** are equivalent to multiple **Activated Abilities** and can each be activated separately by paying the corresponding costs.

818.5. **Equip,** and whether or not a **Gear** has **Equip,** is a characteristic of the Gear and may be checked or referenced by other **Game Effects.**

818.5.a. Whether or not a **Gear** has **Equip** may be referenced even if the **Rules Text** of the **Gear** is **Inactive.** _See_ **_rule 716. Attachment_** _for more information._

819. **Quick-Draw**

819.1. Quick-Draw is a Triggered Ability keyword. It is also a Permissive keyword.


819.1.a. **Quick-Draw** is present on **Gear** with **Equip** abilities.

819.1.b. Cards with **Quick-Draw** have **Reaction** inherently.

819.1.c. **Quick-Draw** allows cards to be played and **Attached** using **Reaction** timing.

819.1.d. **Quick-Draw** is functionally short for “ **[Reaction]** ” and “When you play this, **attach** it to a **Unit** you control.” _See_ **_rule 716. Attachment_** _for more information._

819.2. Multiple instances of **Quick-Draw** do not trigger separately and have no effect beyond the first.

819.3. **Quick-Draw** , and whether or not a gear has **Quick-Draw** , is a characteristic of the Gear and may be checked or referenced by other **Game Effects.**

820. **Repeat**

820.1. **Repeat** is an **Optional Additional Cost** keyword.

820.1.a. **Repeat** is present on **Spells** and **Abilities.**

820.1.b. **Repeat** is an optional cost that a player may pay to execute the effect of their spells and abilities a second time.

820.1.c. **Repeat** is formatted as “ **Repeat** [Cost]”

820.1.c.1. The Cost is an **Additional Cost** to be paid during the steps of playing the spell or ability.

820.1.c.2. If a spell or ability has more than one instance of **Repeat** , each Cost may be paid or not paid individually.

820.1.c.3. Each **Repeat Cost** can be paid only a single time.

820.1.d. **Repeat** is functionally short for “You may pay **[Cost]** as an additional cost as you play this. If you do, execute the instructions of this chain item one additional time during resolution.”

820.1.d.1. When the additional cost is paid, the effect of the spell or ability, upon resolution, will be performed an additional time. _Example: Desert’s Call is a spell with [Repeat] [2] and “Play a 2 [M] Sand Soldier unit token.” If its controller pays its Repeat cost as they play it, the card’s instruction to play a Sand Soldier is executed twice, as though the card says “Play a 2 [M] Sand Soldier unit token. Play a 2 [M] Sand Soldier unit token.”_ Example: A unit reads in part “When I attack or defend, you may deal damage equal to my Might to an enemy unit here,” and “My abilities have [Repeat] — Discard 1.” When its ability triggers, if its controller pays the Repeat cost as they play it, the ability’s instruction to deal damage equal to the unit’s Might is executed twice, as though the ability says “Deal damage equal to my Might to an enemy unit here. Deal damage equal to my Might to an enemy unit here.”

820.1.d.2. Any instructions not performed on resolution of the spell or ability are ignored.

820.2. When a spell or ability’s effect is performed an additional time with **Repeat** , choices must be made at the usual time during the **Make Relevant Choices** step of **Playing a Card.** _See rule_ **_349. Playing Cards_** _for more information._

820.2.a. Choices made for the additional execution do not have to be the same as the choices made for the initial execution. _Example:_ Rocket Barrage is a spell with [Repeat] [4][C] and “Choose one — Deal 4 to a unit in a base. [or] Kill a gear.” If Rocket Barrage’s controller pays its Repeat cost as they play it, they may choose the same mode or a different one, and if they choose the same mode, may choose the same target or a different one. If they choose “Kill a gear” twice and choose two different gear, they must specify which gear is the first target and which is the second. As the spell resolves, those two gear will be killed in the chosen order.

820.3. Multiple instances of **Repeat** can be paid for separately. The spell or ability’s instructions will be executed an additional time on resolution for each instance of **Repeat** that is paid for.

820.3.a. Regardless of the number of times a spell or ability's instructions are executed with this keyword, it is only **Played** once.

820.4. **Repeat** , and whether or not a spell or ability has **Repeat** , is a characteristic of the spell or ability and may be checked or referenced by other **Game Effects.**

821. **Weaponmaster**

821.1. **Weaponmaster** is a **Triggered Ability** keyword.

821.1.a. **Weaponmaster** is present on **Units.**

821.1.b. **Weaponmaster** is a **Play Effect** that chooses an **Equipment** you control and allows you to pay its **Equip** cost at a discount, regardless of the usual timing of the **Equip** ability, to **Attach** that **Equipment** to the unit with **Weaponmaster.**

821.1.c. **Weaponmaster** is functionally short for: “When you play me, you may choose a **Card** you control with the **Equipment** tag. Necessary portions of its **Rules Text** are no longer Inactive if they are currently **Inactive.** Pay the cost of its **Equip** ability, reduced by [A], to attach it to this unit.” _See_ **_rule 716. Attachment_** _for more information._

821.1.c.1. **Weaponmaster** can choose an **Equipment** whether it has an **Equip** ability or not.

821.1.c.2. The cost of the **Equip** ability is determined as though that **Equip** ability was being activated choosing the unit with the **Weaponmaster** ability, as modulated by any abilities that alter **Equip** costs.

821.1.c.2.a. The **Equip** ability is not actually activated when its cost is determined in this way. An effect that grants an activated ability a cost reduction when it is played will not apply to the **Equip** cost calculated during the resolution of a **Weaponmaster** trigger, because the **Equip** ability is not actually played.

821.1.c.2.b. Effects that reduce the cost of **Equip** abilities without referring to those abilities being played, or the **Equip** ability being referenced in specific, will be included when calculating costs in this way.

821.1.c.3. If the chosen card’s **Equip** cost does not contain [A], it can still be paid, but will not be reduced.

821.1.c.4. If the chosen card doesn’t have an **Equip** cost, it can’t be paid.

821.1.c.5. If the chosen card’s **Equip** cost can’t be paid, if it can’t be detached from its current **Top-Most** card, or if it can’t be attached to the unit with the **Weaponmaster** ability, it stays in its current location, **Attached** to anything it was already **Attached** to.

821.1.c.6. The **Equip** ability is not activated this way, and the unit with the **Weaponmaster** ability is not chosen.


821.1.c.7. Multiple instances of **Weaponmaster** trigger separately, and can choose different targets.

821.1.d. If you choose the same target with multiple instances of **Weaponmaster** , each will resolve separately.

821.2. **Weaponmaster** has no function while on the board.

821.3. **Weaponmaster** , and whether or not a unit has **Weaponmaster** , is a characteristic of the **Unit** and may be checked or referenced by other **Game Effects.**

822. **Ambush**

822.1. **Ambush** is a **Passive Ability** keyword.

822.1.a. It is normally present on **Units**.

822.1.b. It is functionally short for "I may be played to a battlefield where you control **Units** " and “I have [ **Reaction** ] as long as I’m being played to a battlefield where you control **Units** .”

822.1.c. It is a passive ability that adds options to locations that are valid for a **Unit** to be played to during the Make Relevant Choices step of Playing a Card _See_ **_rule 349. Playing Cards_** _for more information_

822.1.d. **Ambush** can also appear as a verb on a card. In such a case, the verb is taken to mean “play with the permissions of the **Ambush** keyword.” _Example:_ Rengar, Trophy Hunter reads in part “I can [Ambush] to a battlefield where there are enemy units, even if you don't have units there.” This ability expands the normal permissions of the Ambush keyword to include battlefields where there are enemy units. Example: A card reads in part “Opponents can only [Ambush] at any time they could play cards with [Action].” This ability introduces a restriction to when opponents can play cards with Ambush.

822.2. Multiple instances of **Ambush** are redundant.

822.3. If there are no units at the location chosen before **Finalization** completes for any reason, then it is no longer a valid location by **Ambush** ’s reasoning and cannot be played there

822.3.a. Other effects and permissions may still enable this **Unit** to be able to be played to the selected location, but **Ambush’s** permission will not be valid

822.4. **Ambush** , and whether or not a unit has **Ambush** , is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

823. **Hunt**

823.1. **Hunt** is a **Triggered Ability** keyword.

823.1.a. **Hunt** is present on **Units.**

823.1.b. **Hunt** is both a **Conquer** and a **Hold** effect.

823.1.c. **Hunt** is formatted as “ **Hunt** X”

823.1.c.1. **Hunt** is functionally short for: “When I **Conquer** or **Hold** , my controller gains X XP.” _See_ **_rule 728. XP_** _for more information_

823.1.c.2. If X is omitted, it is presumed to be 1.

823.1.c.3. X is referred to as the **Hunt Value.**


823.2. If a Unit has **Hunt** , or has been granted **Hunt** , and is granted **Hunt** by an additional source, the **Hunt Value** of all granted **Hunt** keywords is summed.

823.3. **Hunt** , and whether or not a unit has **Hunt** , is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

824. **Level**

824.1. **Level** is a **Dependent Keyword.**

824.1.a. It is formatted as "[Level [N][>] [Text]".

824.1.b. Starting from the Keyword to the end of the clause, the entire statement is the **Level Ability**.

824.1.b.1. It is functionally short for “While you have [N] or more XP, this card gains ‘[Text]’.”

824.1.b.2. The [Text] here is the **Dependent Ability**

824.1.c. As long as the controlling player has [N] XP, then the **Dependent Ability** will be be **Active** on the card with **Level**

824.1.c.1. If the controller of the card with **Level** changes, then the **Dependent Ability** will be rendered **Active** or **Inactive** based on the new controller’s XP.

824.1.d. The **Dependent Ability** will be **Inactive** as soon as the controlling player has less than [N] XP.

824.2. **Level,** and whether or not a card has **Level** is a characteristic of the card and may be checked or referenced by other **Game Effects.**

825. **Unique**

825.1. **Unique** is a **Deck Constraint Permission.**

825.2. It is normally present on main deck cards.

825.3. **Unique** is not functionally short for any rules text, and instead provides a restriction to players during Deck Construction.

825.3.a. A deck can contain only one card of a given name if the card has **Unique**

825.3.b. If a card is a **Signature** card and is also **Unique** , then that deck can contain any combination of three **Signature** cards, but still only one of each named **Unique** card.

825.4. Cards with **Unique** have no additional effects during gameplay.

825.5. **Unique** , and whether or not a Card has **Unique** , is a characteristic of the Unit and may be checked or referenced by other **Game Effects.**

826. **Backline**

826.1. **Backline** is a **Passive Ability** keyword.

826.2. It is present on Units.

826.3. It is functionally short for “I must be assigned lethal damage after any other unit with the same controller as me that does not have [Backline] during the Combat Damage step.”

826.4. It alters how players can elect to assign combat damage during combat.

826.4.a. Players must still assign lethal damage to a unit before moving to the next when assigning their damage.


826.4.b. If more than one unit with Backline is present with the same controller in Combat, damage may be assigned to any of them. Units with Backline are invalid assignments until all units without Backline have lethal damage assigned to them.

826.5. Multiple Instances of Backline are redundant.

826.6. Backline, and whether or not a unit has Backline, is a characteristic of the Unit and may be checked or referenced by other Game Effects.

827. **Empower**

827.1. **Empower** is an **Activated Ability** keyword.

827.1.a. **Empower** is normally present on permanents and legends.

827.1.b. **Empower** has a cost to activate and **Empowers** the source of the ability when the cost is paid. _See_ **_rule 442. Empower (Game Action)_** _for more information._

827.1.b.1. The source game object is not a target of the **Empower** ability.

827.1.c. **Empower** is formatted as “ **Empower** [Cost]”

827.1.c.1. **Empower** is functionally short for “[Cost]: **Empower** this. Play only if not Empowered.”

827.1.c.2. **Empower** costs may include both resource costs and non-resource costs.

827.1.c.3. **Empower** abilities may also include text that alters the **Empower** cost. Such text is taken into account when determining a card’s **Empower** cost for any reason.

827.1.c.4. **Empower** abilities may include text that alters the timing of the **Empower** ability.

827.1.c.5. **Game Objects** with **Empower** abilities may have or gain permissions to be **Empowered** multiple times. Such **Game Objects** ignore the normal “Play only if not Empowered.” restriction on **Empower** abilities.

827.2. When the **Empower** action completes from this keyword, the source permanent or legend becomes **Empowered.**

827.2.a. This is an event other **Game Effects** and **Triggered Abilities** can reference.

827.3. Multiple instances of **Empower** are equivalent to multiple activated abilities and can each be activated separately by paying the corresponding costs.

827.4. **Empower** and whether a permanent or legend has **Empower** are a characteristic of those **Game Objects** and may be checked or referenced by other **Game Effects.**

828. **Empowered**

828.1. **Empowered** is a **Dependent Keyword.**

828.1.a. It is formatted as “[Empowered][>] [Text].”

828.1.b. Starting from the keyword to the end of the clause, the entire statement is the **Empowered Ability.**

828.1.b.1. It is functionally short for “While I have the **Empowered** status, this card gains ‘[Text]’.”

828.1.b.2. The [Text] here is the **Dependent Ability.**

828.1.c. As long as the **Game Object** has the **Empowered** status, then the **Dependent Ability** will be active.

828.1.d. If the **Dependent Ability** is a **Triggered Ability** whose condition is “When I become Empowered,” or a permutation thereof, it will be active and trigger when its source becomes **Empowered.**

828.2. **Empowered** and whether or not a card has an **Empowered Ability** is a characteristic of the card that may be checked or referenced by other **Game Effects.**

829. **Flow**

829.1. **Flow** is a **Passive Ability** keyword.

829.1.a. **Flow** is present on **Spells.**

829.1.b. It is functionally short for “You may play this from your trash for its flow cost. Then banish it.”

829.1.b.1. Banishing the spell in this way is a delayed replacement effect. If the spell would leave the chain after becoming a finalized chain item, and leaving the chain wasn’t instructed by its own execution, banish it instead. _See_ **_rule 367. Replacement Effects_** _for more information. See_ **_rule 390. Delayed Abilities_** _for more information._

829.1.b.2. Playing a spell for its **Flow** cost does not change the timing at which it can be played, nor any permissions for the spell aside from the zone from which it can be played.

829.1.c. **Flow** is formatted as “ **Flow** [Cost]”

829.1.c.1. The cost is an alternate cost that replaces the base cost of the spell to be paid during finalization.

829.1.c.2. **Flow** costs may include both resource costs and non-resource costs.

829.1.c.3. If a spell has multiple instances of the **Flow** keyword with different costs, its controller may choose which cost to apply as they play it.

829.2. **Flow** , and whether or not a spell has **Flow** , is a characteristic of the Spell and may be checked or referenced by other **Game Effects.**

830. **Deploy**

830.1. **Deploy** is a **Passive Ability** and a **Triggered Ability** keyword.

830.1.a. **Deploy** is present on Gear.

830.1.b. **Deploy** is short for “This may be played or created to any battlefield,” “Play or create this only to a battlefield,” “If this is not a unit, it is not recalled in cleanups,” and “When an opponent holds here, kill this.”

830.1.b.1. **Deploy** grants permission for **Gear** to be played to any **Battlefield,** including enemy occupied and open battlefields.

830.1.b.2. **Gear** with **Deploy** can be **Moved** by appropriate effects.

830.1.b.3. **Non-Unit Gear** with **Deploy** are not recalled from **Battlefields** in step 5 of a **Cleanup.** _See_ **_rule 318. Cleanups_** _for more information._

830.2. Multiple instances of **Deploy** are redundant.

830.3. **Deploy,** and whether or not a card has **Deploy,** is a characteristic of the card and may be checked or referenced by other Game Effects.

831. **Disarm**

831.1. **Disarm** is a **Triggered Ability** keyword.

831.1.a. **Disarm** is present on **Units.**

831.1.b. **Disarm** is an **Attack Trigger.**

831.1.c. **Disarm** is formatted as “Disarm X.”

831.1.c.1. The X is referenced in the functional text of the ability.

831.1.c.2. The X is referred to as the **Disarm Value.**

831.1.c.3. If X is omitted, it is presumed to be 1.

831.1.d. **Disarm** is functionally short for “When I attack, give an enemy unit here -X [M] this turn.”

831.1.d.1. Regardless of how many instances of the **Disarm** keyword a unit has, it will only trigger once using the total **Disarm Value.**

831.2. If a **Unit** has **Disarm,** or has been granted **Disarm,** and is granted **Disarm** by an additional source, the **Disarm Value** of all granted **Disarm** keywords is summed. Example: Clanging Sentry reads “Your Mechs have [Disarm].” If you play a second Clanging Sentry, both of them will have Disarm 2.

831.3. **Disarm,** and whether or not a unit has **Disarm,** is a characteristic of the Unit and may be checked or referenced by other Game Effects.

832. **Show Off**

832.1. **Show Off** is a **Passive Ability** keyword.

832.1.a. **Show Off** is normally present on **Cards.**

832.1.b. **Show Off** is formatted as “[Show Off] [Object].”

832.1.b.1. The “[Object]” in this ability could be one object or multiple; object/s of a given type; or it could have further specifications on qualities of the object/s. The object in question could be **Game Objects** on the board or cards in hand. _Examples:_ A card reads “[Show Off] a unit.” A card reads “[Show Off] a card with Energy cost [7] or more.” A card reads “[Show Off] five units with different names.”

832.1.c. **Show Off** is functionally short for “As you play [me/this], you may reveal [Object] from your hand and/or pick [Object] from among friendly game objects on the board.”

832.1.c.1. **Showing Off** one or more **Cards** or **Game Objects** in this way can be referenced by linked abilities and instructions. _Example:_ A unit reads in part “[Show Off] five units with different names,” and “When you play me, kill all other units. If you showed off, the next unit you play this turn costs [1] less for each killed unit.”

832.1.c.2. The decision of whether or not to **Show Off** is made by the controller of the chain item with **Show Off** during the process of finalizing it. _See_ **_rule 355. Make Relevant Choices_** _for more information._

832.1.c.3. If [Object] is a set of **Cards** or **Game Objects,** that set can be composed of **Game Objects** on the board as well as **Cards** in hand, as long as the composed set satisfies the Show Off condition. Example: A unit reads in part “[Show Off] five units with different names.” When showing off as part of playing that unit, units may be revealed from hand or picked from among friendly units on the board, as long as the group of units picked and revealed satisfies the specified quality.

832.1.c.4. If some or all of the [Object] set leave the appropriate zones during the finalization process after being shown off, it will not prevent the source of the **Show Off** ability from becoming a **Finalized Chain Item.** _Example:_ A spell reads “[Show Off] a Mech” and “As an additional cost to play this, discard 1.” When finalizing the spell, the same Mech being shown off can be discarded to the mandatory additional cost without preventing the spell from being finalized.

832.1.d. Linked abilities and instructions can reference information about the shown off object/s. _Example:_ Primordial Roar is a spell that reads “[Show Off] a unit,” and “If you showed off a unit, deal damage equal to that unit's Might to a unit.”

832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off during finalization. Any later changes to the shown off objects will not be considered. _Example:_ Primordial Roar is played showing off a friendly unit with 4 [M] and an enemy unit with 3 [M]. In reaction to Primordial Roar, an opponent plays Frigid Touch, giving the friendly unit -2 [M] this turn. Because the information was checked when the friendly unit was shown off, the spell still deals 4 damage to the enemy unit, killing it.

832.2. Multiple instances of **Show Off** are treated separately.

832.2.a. If a linked effect or instruction refers to an instance of **Show Off,** it refers to the keyword granted by the same source unless specified otherwise or there is no keyword granted by the same source. If the linked effect or instruction specifies information about the shown off card, it is linked to only that instance of the **Show Off** keyword. If there is no linked keyword, an ability that references showing off is linked to all **Show Off** keywords on the appropriate card. _Example:_ A card reads in part “Spells you play have ‘[Show Off] a Mighty unit.’ and ‘If you showed off, this costs [A] less.” If a spell that reads in part “[Show Off] a spell with Energy cost [7] or more,” and “If you showed off, this can’t be countered.” is played by the same controller, showing off a Mighty unit will not be sufficient to satisfy both abilities that reference showing off because they refer to instances of the show off keyword granted by different sources.

832.3. **Show Off,** and whether or not a card has **Show Off,** is a characteristic of the card and may be checked or referenced by other **Game Effects.**
