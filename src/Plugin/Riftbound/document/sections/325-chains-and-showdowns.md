> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `325` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 325. Chains and Showdowns

326. Players can act during the following **Windows of Opportunity** that occur during the course of regular play:

326.1. During a **Chain**

326.2. During a **Showdown**

327. **Chains**

328. The **Chain** is a **Non-Board Zone** that temporarily exists whenever a card or ability is played.

328.1. Cards, abilities, and tokens are placed here as part of the process of being played. _See_ **_rule 349. The Process of Play_** _for more information. See_ **_rule 360. Abilities_** _for more information on Abilities._

329. Cards, tokens, and abilities added to the chain are added as **Pending Chain Items** that become **Finalized**     **Chain Items.**

329.1. **Pending Items** are on the Chain.

329.2. **Chain Items** are **Pending** until the “Check Legality” step of playing a card. _See_ **_rule 349. Playing Cards_** _for more information._

329.3. When a **Pending Chain Item** is no longer **Pending** it is finalized and becomes a **Finalized Chain Item**.

330. The **Chain** exists as long as a **Chain Item** is on it.


330.1. Only one **Chain** can exist at a time.

330.2. If a card, token, or ability would begin to be played while a **Chain** already exists, it is placed on the existing **Chain.**

331. The **State** of the **Turn** is partially determined by whether or not the **Chain** currently exists.

331.1. The turn is said to be in a **Closed State** if a **Chain** exists.

331.1.a. Cards of all Categories, by default, cannot be played during a **Closed State.**

331.1.b. Card abilities, by default, cannot be played during a **Closed State.**

331.2. The turn is said to be in an **Open State** if _no_ **Chain** exists.

332. Handling Tasks and Resolving Chain Items

333. A **Task** is one or more steps or processes that one or more **Players** _must_ perform before continuing with any     other actions.

333.1. **Tasks** include, but are not limited to: **Cleanups** , the actions performed during the **Start of Turn Process** , throughout **Combat** in its various steps, and the actions performed during the **End of Turn Process.** _See_ **_rule 318. Cleanups_** _for more information on Cleanups See_ **_rule 315. Start of Turn_** _for more information on the Start of Turn process See_ **_rule 461. Combat_** _for more information on the steps of Combat See_ **_rule 317. Ending Phase_** _for more information._

334. Whenever a **Player** takes one or more actions that incur **Tasks** they should refer to the process of **HOT FEPR:**     **H** andle **O** utstanding **T** asks; then **F** inalize, **E** xecute, **P** ass, **R** esolve.

334.1. In the course of Handling Outstanding Tasks, **Chain Items** may be added to the **Chain**. They will remain there until the **Tasks** are complete.

334.2. When all Outstanding **Tasks** are completed, all pending **Chain Items** will subsequently be processed by the **FEPR** process.

334.2.a. During the FEPR process, new Tasks may be incurred. Complete the current step of the process and then pause and complete the necessary Tasks before continuing.

335. If there are no Outstanding **Tasks,** no pending **Chain Items,** no ongoing **Showdown** or **Combat,** and it is the     **Main Phase,** the **Turn Player** receives priority. If there are no Outstanding **Tasks** , no pending **Chain Items,** no     ongoing **Showdown,** and it is any other phase of the turn, proceed to the next substep, step, phase, or turn.

335.1. If there are no Outstanding **Tasks,** no pending **Chain Items,** and there _is_ an ongoing **Showdown,** the player with **Focus** receives priority.

336. When there are no outstanding **Tasks** and there are pending **Chain Items** on the **Chain** , players should refer     to the **FEPR** process to proceed.

336.1. In the sequence of resolving **FEPR** more **Chain Items** may become **Pending Chain Items**. These will be processed by the same **FEPR** process that produced them.

337. **Step 1: Finalize**

337.1. If there is at least one Chain Item **Pending** , the controller of the oldest **Pending Chain Item** must complete the steps of **Playing** that **Pending Item** until it is a **Finalized Item** or leaves the **Chain.** _See_ **_rule 349. Playing Cards_** _for more information on finalizing chain items._

337.1.a. Finalizing an item to the chain does not pass **Priority.**

337.1.b. Chain Items are **Finalized** in the order they were appended to the **Chain.**


337.2. If, after finalizing the Chain Item, that item is a **Unit, Gear,** or an ability that **Adds** resources, it resolves immediately—Move to Step 4: Resolve. _See_ **_rule 349. Playing Cards_** _for more information._

337.3. If, after finalizing the Chain Item, there are still **Pending Chain Items,** return to Step 1. Finalize.

337.4. If, after finalizing the Chain Item, there are no more items on the chain to be **Finalized,** the controller of the next item on the chain gains **Priority.** Move to Step 2: Execute.

338. **Step 2: Execute**

338.1. The player with **Priority** may do any the following:

338.1.a. **Play** a **Card** or **Activated Ability** that is **legally timed.**

338.1.a.1. **Cards** and **Activated Abilities,** by default, cannot be played during a **Closed State.**

338.1.a.2. A **Legally Timed Card** or **Activated Ability** would be one with **Reaction** or one that will have **Reaction** when played under appropriate circumstances.

338.1.a.3. Other exceptions may be created during regular play.

338.1.a.4. The **Card** or **Activated Ability** will be added to the chain as a **Pending Item** , following the steps of playing a card.

338.1.a.5. This can be an additional item to the item that **Started** the **Chain** in the case of the first player with **Priority** after creating the **Chain.**

338.1.a.6. Whether a **Card** or **Activated Ability** is legally timed is evaluated during the “Check Legality” step of **Playing a Card.** _See_ **_rule 349. Playing Cards_** _for more information. See_ **_rule 399. Playing or Activating Abilities_** _for more information._

338.1.a.7. Playing a **Card** or **Activated Ability** will create one or more **Pending Items**. Return to Step 1: Finalize.

338.1.b. **Pass Priority**

338.1.b.1. The player with **Priority** passes **Priority** to the next **Player** in **Turn Order.** Proceed to Step 3: Pass.

339. **Step 3: Pass**

339.1. If all players have passed **Priority** in sequence without adding any items to the **Chain** , proceed to Step 4: Resolve.

339.2. Otherwise, the player with **Priority** passes **Priority** to the next **Player** in **Turn Order.** Return to Step 2: Execute.

340. **Step 4: Resolve**

340.1. The newest **Finalized Chain Item** resolves. Execute its game effects in their entirety. _See_ **_rule 349. Playing Cards_** _for more information on resolving spells. See_ **_rule 399. Playing or Activating Abilities_** _for more information on resolving abilities._

340.2. If the **Chain** is empty, play proceeds in an **Open State.**

340.2.a. If this occurs during a **Showdown** and the chain wasn’t initiated by a triggered ability or an ability that **Adds** resources, focus passes to the next player in turn order.

340.3. If the **Chain** is not empty and there are one or more **Pending Items** , return to Step 1: Finalize.

340.4. If the **Chain** is not empty and there are no **Pending Items** , the controller of the newest item on the chain gains Priority. Return to Step 2: Execute.

341. **Showdowns**

342. A **Showdown** is a **Window of Opportunity** in which **Players** have an **Open State** in which they may play     **Spells** in an alternating fashion.

342.1. Each spell played this way creates a **Chain** as normal.

343. The **State** of the turn is partially determined by whether or not a **Showdown** or **Combat** is in progress.

343.1. The turn is said to be in a **Showdown State** if a **Showdown** or **Combat** is in progress.

343.1.a. Cards of all Categories, by default, cannot be played during a **Showdown State.**

343.1.b. Card abilities, by default, cannot be played during a **Showdown State.**

343.2. The turn is said to be in a **Neutral State** if no **Showdown** or **Combat** is in progress.

344. A **Showdown** begins when **Control** of a **Battlefield** is **Contested** during a **Cleanup** and the turn is in a **Neutral**     **Open State.**

344.1. If **Control** of a **Battlefield** is **Contested** between two players, then a **Showdown** will be opened as the first step of **Combat.** If a **Showdown** is already ongoing at that **Battlefield,** it will become a **Combat Showdown** and a **Combat** will initiate there. _See_ **_rule 461. Combat_** _for more information._

344.2. If **Control** of a **Battlefield** is **Contested,** there aren’t units controlled by different players there, and the turn is in a **Neutral Open State,** a **Showdown** is opened during the next **Cleanup.** _See_ **_rule 318. Cleanups_** _for more information._

345. As a **Showdown** begins, the player who applied **Contested** status to the **Battlefield** gains **Focus.**

346. When the last item on the chain resolves and the turn returns to an **Open State** during a **Showdown** , **Focus**     passes, and the next **Player** gains both **Focus** and **Priority.**

346.1. Focus will not pass in this way if the chain opened as a result of a triggered ability being added to the chain, nor if it opened as a result of an **Add** ability being added to the chain. _Example:_ the Combat Chain opens as a result of triggered abilities being added to the chain, so when the last item on the Combat Chain resolves and the turn returns to an Open State, Focus will not pass.

347. During a **Showdown** , the player with **Focus** may do one of the following:

347.1. **Play** a **Card** or **Activated Ability** that is **legally timed.**

347.1.a. The card or activated ability will start a **Chain** as normal.

347.1.b. When that **Chain** closes, the next **Player** in **Turn Order** gains **Focus.**

347.2. Pass.

347.2.a. If all **Players** have passed once in sequence, the **Showdown** ends.

347.2.b. Otherwise, the next **Player** in **Turn Order** gains **Focus.**

348. If all players pass **Focus** without playing a card or activating an ability, then the **Showdown** Closes.

348.1. If it is a **Combat Showdown,** proceed with the remaining steps of **Combat** to resolve the phase. _See_ **_rule 465. The Steps of Combat_** _for more information._

348.2. If it is a **Non-Combat Showdown,** do the following:


348.2.a. If only one player’s Units remain at the **Battlefield** , and if that player does not already Control the **Battlefield** , that player establishes Control over the **Battlefield**. _See_ **_rule 188. Control_** _for more information on_ **_Control_**_. See_ **_rule 471.1._** _for more information on_ **_Conquering_**_._

348.2.a.1. This results in a Conquer if that player has not yet scored that **Battlefield** this turn.
