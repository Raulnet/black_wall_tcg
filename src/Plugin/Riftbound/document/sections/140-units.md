> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `140` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 140. Units

141. **Unit is** :

141.1. A **Game Object**

141.1.a. While on **the Board** :

141.1.a.1. **Units** are at one of several **Locations** while on **the Board** : a **Battlefield** or their **Base.**

141.1.a.2. **Units** and their details are Public Information while on **the Board.**

141.1.a.3. **Units** can be chosen, affected, or manipulated by spells, affects, or game actions that specify **Units.**

141.1.a.4. **Units** can be **Killed.** _See_ **_rule 429. Kill_** _for more information._

141.1.b. While in the **Trash:**

141.1.b.1. **Units** are treated as **Cards** , similar to when in the **Hand.**

141.1.b.2. They retain the properties of being a **Unit** , but are not on **the Board** and thus cannot take actions or be affected by spells, abilities, or game actions that target **Units** on **the Board.**

141.1.b.3. Units can be affected by spells and game effects that target **Units** in the **Trash.**

141.2. A Card Type

141.2.a. This is a unique identifier that some spells or abilities will use to restrict what they can choose or affect.

141.2.b. The card type is relevant in all zones.

142. **Damage** is a marked value that is applied to **Units.**

142.1. **Damage** is not a **Game Object.**

142.2. **Damage** is a value tracked per-Unit.

142.3. **Damage** is marked on Units by players.

142.3.a. The player responsible for the **Deal** action that caused the **Damage** to be marked is the player who marked that **Damage.**

142.3.b. **Game Effects** may refer to that player’s **Damage.** This means the **Damage** marked by that player. Example: A unit reads in part “Your damage can’t be prevented.” This refers to the damage marked by that player.

142.4. **Damage** tracks how close a **Unit** is to being **Killed.** _See_ **_rule 429. Kill_** _for more information._

142.4.a. **Lethal Damage** is the amount of marked **Damage** that will cause a unit to die in a cleanup.

142.4.b. **Lethal Damage** for a Unit is a non-zero amount greater than or equal to that Unit’s **Might.** _Example:_ A unit has 5 [M] and 3 damage marked on it. Frigid Touch is played targeting that unit. When it resolves, the unit’s Might becomes 3, and it will have lethal damage marked on it. Example: A unit has 0 [M]. In order to have lethal damage marked on it, it must have at least 1 damage marked on it.

142.4.c. Some effects may alter this amount. These effects will refer to the amount of damage needed to kill a unit. _Example:_ Elder Dragon’s passive ability reads “Any amount of your damage is enough to kill enemy units.” This alters the **Lethal Damage** value for enemy units that have damage marked by you.

142.5. **Damage** can be **Healed.** _See_ **_rule 419. Heal_** _for more information_.

143. **Units** have multiple **Intrinsic Properties** unique to them:

143.1. **Tag:** A **Unit** has zero or more **Tags** representing one or more champions, regions, factions, or species it belongs to.

143.1.a. These have no intrinsic rules or behaviors by themselves.

143.1.b. Spells, abilities, and game actions can reference these types as part of their execution.

143.2. **Might** : The combat statistic of a **Unit**. Used to determine a **Unit's** contribution to **Combat** , as well as when it is **Killed** by damaging effects.

143.2.a. A **Unit’s Might** can be referenced by cards and effects in one of three forms: A **Unit** has a **Printed Might** , that is the value in the top right corner of the unit card/token; a **Base Might,** that is a trait that is alterable by effects in the Trait-Altering layer; and an **Effective Might,** that is the value calculated in the arithmetic layer including all **Might** altering **Game Effects.** _See_ **_rule 475. Layers_** _for more information._

143.2.a.1. Card text may refer to the latter two of these three forms. When cards or these rules refer to a **Unit’s Effective Might,** they will do so by simply referring to that unit’s “Might.” _Example:_ A card reads in part “Choose a unit. Its base Might becomes 5 this turn.” This applies an effect in the trait-altering layer. Example: A card reads in part “Choose a unit. Increase its Might to 5 this turn.” This applies an effect in the arithmetic layer.

143.2.b. If a **Unit** ever has nonzero damage marked on it equalling or exceeding its **Might** , it is **Killed.**

143.2.c. If a unit's **Might** is ever less than 0, it is treated as 0 when referenced by spells and abilities, and when summing **Might** to be assigned as damage in the **Combat Damage Step**. _See_ **_rule 467. The Combat Damage Step_** _for more information._

143.2.c.1. Although the unit’s Might is treated as 0, it is not 0. Effects that calculate Might increases and decreases use the actual value of the unit’s Might.


143.3. **Units** can have damage marked on them.

143.3.a. When spells, abilities, or other game effects deal damage, **Units** mark that damage on them temporarily. This can be tracked with coins, dice, or other markers, or by memory.

143.3.b. **Damage** is **Healed** from **Units** at two specific times:

143.3.b.1. At the end of each player's turn. _See_ **_rule 317.2. Ending Phase_** _for more information._

143.3.b.2. During a **Combat Cleanup.** _See_ **_rule 468.1._** _for more information about_ **_Combat Cleanups._**

143.4. **Units** enter **the Board exhausted.**

143.4.a. This can be altered by **Accelerate** or similar game effects. _See_ **_rule 805. Accelerate_** _for more information._

143.5. **Units** cannot be **Attached** to other permanents. _See_ **_rule 435. Attach_** _for more information on the attach game action. See_ **_rule 716. Attachment_** _for more information on attachment._

143.5.a. If a **Unit** would be **Attached** to a permanent, nothing happens.

143.5.b. If a non- **Unit Game Object** that is **Attached** becomes a **Unit** through any means, it detaches as it becomes a **Unit.**

144. **Units** have the **Inherent Ability** to perform a **Standard Move.**

144.1. This action is limited in when it can be performed.

144.1.a. This action can be done any time during a player's **Main Phase.**

144.1.b. This action cannot be performed during a **Closed State**.

144.1.c. This action cannot be performed during a **Showdown** or **Combat.**

144.2. **Exhausting** the **Unit** is the **Cost** for this action.

144.3. Players may perform multiple **Units'** standard move simultaneously. This is treated as one game action performed on multiple **Units.**

144.3.a. When a **Move** like this is declared by a player, the units' **Destination** must be the same.

144.3.b. When a **Move** like this is declared by a player, the **Origins** do not need to be the same.

144.3.c. The **Costs** of **Exhausting** the **Units** are also paid **Simultaneously.**

144.4. The Destinations where **Units** can **Move** to with their **Standard Move** are restricted:

144.4.a. **Units** may move from their **Base** to a **Battlefield.**

144.4.a.1. **Units** **_cannot_** **Move** to a **Battlefield** that already has units from 2 other players present, or where a **Combat** is ongoing that has 2 other players as participants. _See_ **_rule 449.2._** _For more information on valid destinations for movement._

144.4.b. **Units** may move from a **Battlefield** to their **Base.**

144.4.c. **Ganking** is a unique ability that affects a **Unit's Standard Move**

144.4.c.1. **Units** with **Ganking** may use their **Standard Move** to **Move** from **Battlefield** to **Battlefield.** _See_ **_rule 810. Ganking_** _for more information._


145. **Units** may have **Activated Abilities.**

145.1. **Activated Abilities** are **Game Effects** that are written as **Costs** followed by a ":", and then succeeded by an effect. _See_ **_rule 376. Activated Abilities_** _for more information._

145.2. The **Activated Ability** of **Units** may be executed at any time during the controlling player's **Main Phase** during an **Open State** , and not during a **Showdown.**

145.2.a. This follows the same process as playing a card. _See_ **_rule 349. Playing Cards_** _for more information._

145.2.a.1. This behaves, once activated, like a spell without an associated card.

146. **Units** have a **Location.**

146.1. A **Unit’s Location** is the **Base** or **Battlefield** it currently occupies. _See_ **_rule 197. Locations_** _for more information._
