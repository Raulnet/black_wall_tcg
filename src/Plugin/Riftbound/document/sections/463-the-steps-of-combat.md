> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-07-16`.
> Section `463` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

#### 463. The Steps of Combat

464. **Step 1: The Combat Showdown Step**
464.1. **Combat** will open in one of two ways: when a **Combat** and **Showdown** are staged at the same **Battlefield** and the turn player initiates the **Showdown** ; or when the turn is in a **Showdown Open** **State** and a **Combat** is staged at the **Battlefield** where the current **Showdown** is ongoing. _See_ **_rule 318. Cleanups_** _for more information.
464.2. When Combat opens, it either opens with a Combat Showdown, or the current Showdown becomes_ _a Combat Showdown._
464.2.a. The following **Tasks** become **Outstanding** , in the order described:
464.2.b. 1. Start of combat or showdown effects happen now.
464.2.c. 2. Establish who is **Attacker** and who is **Defender.**
464.2.c.1. The **Attacker** is the player whose unit(s) applied the **Contested** status to the **Battlefield.**
464.2.c.1.a. If a showdown opens as part of combat, this player gains Focus as the showdown begins.
464.2.c.1.b. If a showdown was already ongoing when the combat opens, the player who has Focus maintains their Focus.
464.2.c.2. The **Defender** is the player who did not apply the **Contested** status to the **Battlefield.**
464.2.c.3. The attacker and defender gain the **Attacker** or **Defender designation** now, as appropriate. Units at the **Contested Battlefield** controlled by the **Attacker** or **Defender** gain the **Attacker** or **Defender** designation now, as appropriate.
464.2.c.3.a. If a **Unit** controlled by the **Attacker** or **Defender** becomes present at this **Battlefield** after this moment, it will gain the **Attacker** or **Defender** designation during the **Cleanup** phase following the action that caused it to become present, as appropriate for its controller.
464.2.d. 3. The **Attacker** gains **Focus.**
464.2.e. 4. Add items to the **Combat Chain** if establishing **Attacker** and **Defender** has caused **Triggered Abilities** to become **Pending.**
464.2.e.1. The **Attacking** player, who has **Focus** , places **Triggered Abilities** on the Chain first, followed by all non- **Defender** players in **Turn Order** , followed by the **Defending Player.**
464.2.f. The **State Closes** if a **Combat Chain** was created.
464.2.f.1. Otherwise the **Combat Showdown** continues, with the **State Open** as normal.
464.2.g. Players proceed with any play on the **Chain** as normal.
465. **Step 2: The Combat Damage Step**
465.1. If both **Attacking** and **Defending** units remain at this battlefield, the following **Tasks** become **Outstanding** , in the specified order:
465.2. 1. When the **Showdown** closes, **Attackers** and **Defenders** resolve **Combat Damage** at the **Battlefield** that was attacked, using their current **Might.**
465.2.a. Sum the **Might** of all **Attacking Units.**
465.2.b. Sum the **Might** of all **Defending Units.**
465.2.c. Starting with the **Attacker** , each player assigns an amount of damage equal to their summed **Might** among the other's **Units.**
465.2.c.1. Assigning **Damage** is not **Dealing Damage.**
465.2.c.1.a. When all **Damage** is assigned, it will be **Dealt** simultaneously. These actions are not synonymous.
465.2.c.2. Abilities or effects may influence the order in which damage is assigned. **Reminder:** **Lethal Damage is non-zero damage equaling or exceeding the Might of a Unit.**
465.2.c.3. **Units** must have lethal damage assigned to them in full before damage is assigned to a different **Unit.** _Example:_ If a player has 5 damage to distribute among four 3 Might units, they may _not_ choose to assign 2 damage to one of the units and 1 damage to each of the remaining 3. They must assign at least 3 damage to one, and the remaining 2 to another.
465.2.c.4. **Units** cannot have more damage assigned to them than the minimum required to constitute lethal damage unless no further units remain to have damage assigned to them. _Example:_ If a player has 5 damage to distribute among four 3 Might units and those units each have 1 damage already marked on them, that player may not assign more than 2 damage to any of those units.
465.2.c.4.a. If the damage assigned to a **Unit** is modified to or replaced by an amount of damage larger than the initial value, the assigning player must choose the minimum applied value such that the unit would take lethal damage. _Example:_ A unit with 3 [M] is being assigned damage in the combat damage step. There are other units without damage assigned to them with the same controller. The unit has a delayed replacement effect applied to it that reads “Double all damage that would be dealt to it this turn.” When assigning damage, the assigning player can only choose to assign 1 or 2 damage to this unit—when doing so, the assigned damage is doubled to 2 or 4 damage respectively. The minimum applied value such that the unit would take lethal damage in this way is 4 damage.
465.2.c.5. When assigning damage in this way, replacement effects that would apply to the resulting damage are considered to apply to the assignment instead. _Example:_ A unit with 2 [M] is being assigned damage in the combat damage step. The unit has “prevent the first 3 damage I would take each combat.” The unit would need to be assigned 5 damage in order to have lethal damage assigned to it. _Example:_ The attacking player is assigning their 3 [M] worth of damage to two defending units with 2 [M] each. One of the units has a delayed replacement effect applied to it that reads “Double all damage that would be dealt to it this turn.” The attacking player assigns two damage to the other defending unit, then when assigning damage to the unit with the delayed replacement effect they assign 2 damage to it; 1 damage that doubles to 2 damage as it is assigned to the unit. When that damage is dealt, it doesn’t get doubled again—the doubling is considered to have already happened during damage assignment. _Example:_ The attacking player is assigning their 3 [M] worth of damage to a 2 [M] unit. That unit has a prevent value of two being applied to it, as well as the effect of Lotus Trap, doubling the damage dealt to them. Both of these replacement effects apply to the assignment of damage, in the order of the controller of the 2 [M] unit’s choice. If they choose to order the replacement effects so that the prevent value is applied first, the unit will prevent 2 of the assigned damage, then the last 1 point of damage will be doubled to 2. The unit will have 4 damage assigned to it. When damage is dealt, the unit will take 2 damage. If they choose the other order, the unit will have 6 damage assigned to it, 2 of which will be prevented. When damage is dealt, the unit will take 4 damage.
465.2.c.6. A player must obey all requirements and restrictions on damage assignment if able. _Example:_ A player is assigning damage to the following units: a unit with Tank ("I must be assigned combat damage first."); a unit with Backline ("I must be assigned combat damage last."); and another unit without any abilities. That player must assign combat damage first to the unit with Tank, then to the unit with no abilities, then to the unit with Backline.
465.2.c.7. If multiple **Units** have abilities or effects that require a player to assign them damage with the same priority, that player may assign damage to those units in any order. _Example:_ A player is assigning damage to the following units: two units with Tank ("I must be assigned combat damage first.") and one unit with no abilities. That player chooses one of the units with Tank and assigns combat damage to it. Then they must assign any remaining damage first to the other unit with Tank, then to the unit with no abilities.
465.2.c.8. If a **Unit** has one or more **Abilities** or effects applying to it that demand it be assigned damage in a specific way that is exclusionary, then the assigning player chooses only one of those abilities to apply when assigning damage. _Example:_ Caitlyn, Patrolling with the Backline ability ("I must be assigned combat damage last.") has been given the Tank ability ("I must be assigned combat damage first."). A player is assigning damage to this Caitlyn with Tank and two units with no abilities. That player can’t fulfill both of Caitlyn’s damage requirements, so they may choose to assign damage to Caitlyn first, fulfilling the Tank requirement, or last, fulfilling the Backline requirement. They can’t choose to apply damage to Caitlyn in between the other two units, because that wouldn’t fulfill either requirement.
465.2.c.9. If there is more than one unit in which this situation applies to, each unit is dealt with individually. The assigning player chooses which ability or effect applies, and then resolves the assignment. If this creates a situation where now more than one unit must be assigned with the same priority, those units may be assigned damage in any order as normal within that priority. _Example:_ Two copies of Caitlyn, Patrolling with the Backline ability ("I must be assigned combat damage last.") have been given the Tank ability ("I must be assigned combat damage first."). A player assigning damage to these two Caitlyns and one unit with no abilities could choose to fulfill both Caitlyns’ Tank requirements by assigning them both damage before the other unit.
465.2.c.10. If a unit cannot be dealt damage, then no amount of damage can be considered lethal. Such a unit is exempt from any considerations of mandatory assignment. _Example:_ Kayn, Unleashed says “If I have moved twice this turn, I don't take damage.” While Kayn can’t take damage, it is ignored for the purposes of assigning lethal damage in combat. _Example:_ Counter Strike says “Choose a unit. The next time that unit would be dealt damage this turn, prevent it.” The unit in question has a replacement effect applied to it, but it still can be dealt damage. Thus, it is not exempt from considerations of mandatory assignment.
465.2.d. Deal **Damage** to each unit equal to the amount assigned to it.
465.3. 2. Skip the **FEPR** process and cancel any outstanding tasks. Proceed to the **Resolution Step.**
466. **Step 3: The Resolution Step**
466.1. 1. Perform a **Combat Cleanup.**
466.1.a. Invoke a **Combat Special Cleanup.**
466.1.a.1. Insert “3c. **Heal** all **Units.** ”
466.1.a.2. Insert “3d. Recall **Attackers** present at the **Battlefield** if **Defenders** are still present.” _See_ **_rule 454. Recalls_** _for more information._
466.2. The following **Task** becomes **Outstanding:** _Reminder:_ Resolve any items on the chain from dealing combat damage and the Combat Cleanup and associated FEPR before performing this step.
466.3. 1. Determine Combat Result
466.3.a. A **Player** has won a combat if they received either the attacker or defender designation and are the only **Player** that has units remaining at this battlefield during this step.
466.3.b. A **Player** has lost a combat if they received either the attacker or defender designation and are the only **Player** that does not have any units remaining at this battlefield during this step.
466.3.c. **Units** at this battlefield inherit the same combat result as their controllers
466.3.d. There is “No Result” if units were recalled during step 3d of the Combat Cleanup, if both **Players** have **units** present during this task, or if neither player has **units** present during this task.
466.3.d.1. If “No Result” was reached, and both players have **units** remaining, stage a **Showdown** and a **Combat** at this battlefield.
466.4. The following **Task** becomes **Outstanding:** _Reminder:_ Resolve any items on the chain from determining combat result and associated FEPR before performing this step.
466.5. 1. If no Showdown or Combat is staged at this location, the player with **Units** remaining here **Establishes Control** if they didn’t already control this Battlefield**.**
466.5.a. Clear the **Contested Status**.
466.5.b. If there are no **Units** remaining here controlled by any player, the **Battlefield** becomes **Uncontrolled.**
466.5.c. Remove all **Hidden** cards from this **Battlefield** that do not share a controller with the **Battlefield**.
466.5.d. **Establishing Control** results in a **Conquer** if that player has not yet scored this **Battlefield** this turn. _See_ **_rule 188. Control_** _for more information on_ **_Control._** _See_ **_rule 469.1._** _for more information on_ **_Conquering._**
466.5.e. This does not have to be the player that applied **Contested** to the **Battlefield.**
466.6. The following **Task** becomes **Outstanding** : _Reminder: Resolve any items on the chain from establishing control and associated FEPR before performing this step._
466.7. 1. Combat ends.
466.7.a. Remove Attacker and Defender Designation from all **Units** and **Players**.
466.7.b. At the end of Combat or Combat ends effects take place.
466.7.c. All “this combat” effects expire simultaneously.
