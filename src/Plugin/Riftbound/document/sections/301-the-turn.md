> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `301` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 301. The Turn

302. Play continues cyclically until one player wins.

303. The phases of a turn are rigid, but the actions taken during those steps can be done in any order, unless     otherwise specified.

303.1. **Game Actions** of any nature are performed one at a time and are executed completely.

303.2. **Game Actions** cannot be performed simultaneously for any reason.

303.2.a. If one or more game actions, game effects, or **Triggered Abilities** are activated simultaneously, then **Turn Order** is referenced to organize the sequence of actions, starting with the current **Turn Player.** _See_ **_rule 382. Triggered Abilities_** _for more information._

304. The **Turn Player** is the player taking the current turn.

305. When there are no items on the **Chain** and the **Turn Player** cannot or chooses not to perform any Discretionary Actions , the current phase or step of the turn ends and the next phase, step, or turn begins.

306. The **Turn Player** changes when the current **Turn Player** reaches the **End** of all of the **Phases** of their **Turn.**

307. States of the Turn

308. At any given time, the turn is in either a **Neutral State** or a **Showdown State.**

308.1. If a **Showdown** or **Combat** is in progress, the turn is in a **Showdown State.**

308.1.a. Only cards and abilities with the **Action** or **Reaction** keywords can be played or activated in a **Showdown State.**

308.2. If no **Showdown** or **Combat** is in progress, the turn is in a **Neutral State.**

309. At any given time, the turn is in either an **Open State** or a **Closed State.**

309.1. If a **Chain** exists, the turn is in a **Closed State.**

309.1.a. Only cards and abilities with the **Reaction** keyword can be played or activated in a **Closed State.**

309.2. If no **Chain** exists, the turn is in an **Open State.**

310. These descriptions can be combined, such that the turn is always in one of these four states:

310.1. **Neutral Open:** There is no **Showdown** or **Combat** in progress and no **Chain** exists.

310.1.a. By default, cards can be played and abilities activated only when a player has priority on their turn in a **Neutral Open** state.

310.2. **Neutral Closed:** There is no **Showdown** or **Combat** in progress and a **Chain** exists.

310.3. **Showdown Open:** A **Showdown** or **Combat** is in progress and no **Chain** exists.

310.4. **Showdown Closed:** A **Showdown** or **Combat** is in progress and a **Chain** exists.

311. Priority and Focus

312. At any given time, up to one player has **Priority.**

312.1. **Priority** is the singular exclusive right to take **Discretionary Actions.** _See_ **_rule 411.1. Discretionary Actions_** _for more information._

312.1.a. The player with **Priority** can take appropriately timed **Discretionary Actions.**

312.1.b. If no player has **Priority** , no player can take **Discretionary Actions.**

312.1.b.1. Players can always take and make choices for **Limited Actions** when instructed, regardless of **Priority.**

312.2. A player receives **Priority** at the following times:

312.2.a. When the turn is in a **Neutral Open State** during their **Main Phase.**

312.2.b. When the turn is in a **Showdown State** and they gain **Focus.**

312.2.c. When the turn is in a **Closed State,** all pending chain items finish being finalized, and they control the next item on the **Chain.**

312.2.d. When the turn is in a **Closed State** , they are the next **Player** in **Turn Order** , and the player with **Priority** passes.


312.3. When a player is granted **Priority,** it is either created if no player has it or taken from the player with **Priority.**

313. At any given time, up to one player has **Focus.**

313.1. **Focus** is the permission to take appropriately timed **Discretionary Actions** when the turn is in a **Showdown Open State.** _See_ **_rule 307. States of the Turn_** _for more information._

313.1.a. The player with **Focus** must obey any additional restrictions on which **Discretionary Actions** may be performed. _Example:_ A player with **Focus** may not play spells or activate abilities that don't have the **Action** or **Reaction** keywords.

313.2. A player who gains **Focus** also gains **Priority.**

313.3. A player who passes **Priority** retains **Focus.**

313.4. A player may not make discretionary actions with **Focus** unless they also possess **Priority.**

313.5. If the turn is in a **Neutderal State** , no player has **Focus.**

314. Phases of the Turn

315. **Start of Turn**

315.1. _Awaken Phase_

315.1.a. The following **Task** becomes **Outstanding** :

315.1.b. 1. The **Turn Player** readies all **Game Objects** they control that are able to be readied. _See_ **_rule 416. Ready_** _for more information._

315.2. _Beginning Phase_

315.2.a. Beginning Step

315.2.a.1. At the start of Beginning Phase game effects take place.

315.2.b. Scoring Step

315.2.b.1. The following **Task** becomes **Outstanding** :

315.2.b.2. 1. The **Turn Player Holds** all **Battlefields** they **Control**. _See_ **_rule 469. Scoring_** _for more information._

315.2.b.3. _Reminder:_ In **Modes of Play** with **Teams** , **Battlefields** controlled by a Teammate of the **Turn Player** during this step are **disqualified** from being scored this turn by that team.

315.3. _Channel Phase_

315.3.a. The following **Task** becomes **Outstanding** :

315.3.b. 1. The **Turn Player** channels 2 runes from their **Rune Deck.** _See_ **_rule 431. Channel_** _for more information._

315.3.b.1. If there are fewer than 2 runes in the **Rune Deck,** they channel as many as possible.

315.4. _Draw Phase_

315.4.a. The following **Task** becomes **Outstanding** :


315.4.b. 1. The **Turn Player** draws 1.

315.4.b.1. If there are no cards remaining in their **Main Deck** to draw, the **Turn Player** has been **Burned Out**. _See_ **_rule 432. Burn Out_** _for more information._

315.4.b.2. After completing the **Burn Out** the **Turn Player** still **Draws 1.**

316. **Main Phase**

316.1. When all steps of the **Start of Turn** have been completed, the **Main Phase** begins.

316.2. The following **Tasks** become **Outstanding** in the specified order:

316.3. 1. Each player's **Rune Pool** empties. Any unspent **Energy** and **Power** are lost. _See_ **_rule 165. Rune Pools_** _for more information._

316.4. 2. At the start of Main Phase game effects take place.

316.5. The **Main Phase** has no defined structure.

316.5.a. A player may take any number of **Discretionary Actions** they are able to perform during this phase. _See_ **_rule 411.1. Discretionary Actions_** _for more information._

316.5.b. This is denoted as a **Neutral Open State** , and only the **Turn Player** has the ability to play spells or activate abilities. _See_ **_rule 307. States of the Turn_** _for more information._

316.5.b.1. In **Modes of Play** with teammates, the **Turn Player's** teammates may play spells and activate abilities, including ones without **Action** or **Reaction.** They can only do so when the **Turn Player** invites them to do so with their own **Priority.**

316.6. As a result of a player taking **Discretionary Actions** , one or more structured phases may occur.

316.7. **Combat**

316.7.a. A **Combat** occurs as a result of **Units** controlled by opposing players being present at the same **Battlefield**.

316.7.b. This could be the result of a **Standard Move** Intrinsic Ability, a **Spell** , or other **Game Effect.**

316.7.c. The source effect does not change the structure or flow of **Combat** once initiated.

316.7.d. A **Combat** can only occur between two players. _See_ **_rule 461. Combat_** _for more information._

316.7.e. Play proceeds following the steps of combat. _See_ **_rule 465. The Steps of Combat_** _for more information._

316.7.f. Combat will also include a **Showdown.**

316.8. **Showdowns**

316.8.a. A **Showdown** occurs when a **Combat** occurs.

316.8.a.1. Showdowns that occur as a result of Combat are a **Sub-Phase** of **Combat.**

316.8.b. A **Showdown** is marked as **Staged** at a **Battlefield** in the cleanup after the **Contested** status is applied to that **Battlefield.**


316.8.b.1. Showdowns that occur as a result of a player moving to an empty **Battlefield** are a stand-alone **Phase** and do not create a **Combat.**

316.8.b.1.a. These **Showdowns** are called **Non-Combat Showdowns**. During the proceedings of a **Non-Combat Showdown** , units controlled by a different player may become present at the Battlefield where the **Showdown** is ongoing. This will cause the **Showdown** to become a **Combat Showdown** in the following cleanup.

316.8.c. A **Showdown** is a structured **Window of Opportunity** where **Players** may play cards and activate abilities with **Action** or **Reaction.** _See_ **_rule 341. Showdowns_** _for more information._

316.9. When a player has no more **Discretionary Actions** they wish to execute, they must indicate they are ending their turn.

316.9.a. This ends the **Main Phase.**

316.9.b. Play proceeds to the **Ending Phase.**

317. **Ending Phase**

317.1. Ending Step

317.1.a. At the end of this turn and at the end of turn **Game Effects** take place.

317.1.b. Specific game effects and abilities will reference this timing and phase as necessary.

317.2. Expiration Step

317.2.a. Invoke an Ending **Special Cleanup.** _See_ **_rule 318. Cleanups_** _for more information._

317.2.b. Insert “3c. **Heal** all **Units** .”

317.2.c. Insert “3d. All ‘this turn’ effects expire simultaneously.”

317.2.d. Insert “3e. Each player’s **Rune Pool** empties. Any unspent **Energy** and **Power** are lost.”

317.2.e. The following **Task** becomes **Outstanding** :

317.2.f. 1. If any items underwent the FEPR process, return to the start of the Expiration Step

317.3. The next player with their **Turn** queued becomes the **Turn Player.**
