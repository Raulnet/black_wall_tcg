> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `188` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 188. Control

189. **Control** is the concept of a player having influence of a **Game Object** and applies differently to different card     types.

190. **Battlefields**

190.1. **Control** is established over **Battlefields** through the course of play.

190.2. **Control** is a binary state for **Battlefields** and an **Identifier** for players.

190.2.a. A **Battlefield** is **Controlled** or **Uncontrolled.**

190.2.b. A **Battlefield** is **Controlled** by a specific player or **Controlled** by no one.

190.3. **Control** can be **Contested** through the course of play.

190.3.a. **Contested** is a temporary status applied to a **Battlefield** when a **Unit** controlled by a **Player** who does not currently **Control** that **Battlefield Moves** or otherwise becomes present there.

190.3.a.1. **Units** moving to or being played to a battlefield apply **Contested** status if that **Battlefield** is not already **Contested** and that **Unit** ’s controller does not already control that battlefield.

190.3.a.2. A **Unit** changing controller while located at a **Battlefield** will also apply **Contested** status to that **Battlefield** if it isn’t **Contested** and if the new controller doesn’t control that **Battlefield.**

190.3.b. Once a **Showdown** or **Combat** begins at a **Battlefield,** it remains **Contested** until **Control** is established or re-established.

190.3.b.1. If a player who applied **Contested** status to a **Battlefield** controls no **Units** there and there is no ongoing Showdown or Combat at that Battlefield, then Contested status is removed in the following Cleanup.

190.3.c. The state of a **Battlefield** being **Contested** is used to determine when **Combat** should occur and when a **Non-Combat Showdown** should occur.

190.3.d. At this time **Game Effects** cannot reference this status.

190.4. **Control** is established by having **Units** at a **Battlefield** at the end of a Showdown or Combat after applying the contested status.

190.4.a. If a player controls **Units** at a **Battlefield,** outside of **Combat,** they maintain **Control** of that **Battlefield** for as long as they have **Units** at that **Battlefield.**

190.4.b. While a **Combat** or **Showdown** is ongoing at a **Battlefield** , **Control** of that **Battlefield** cannot change until instructed by steps of the **Combat** or **Showdown**.

190.4.c. If a player has no **Units** at a **Battlefield** and the turn is in an **Open** state, they lose **Control** of that **Battlefield** in the following cleanup unless there is a **Combat** or **Showdown** ongoing there.

190.5. **Control** is a constant state.

190.6. **Control** of a **Battlefield** determines **Control** of its **Abilities.**

190.6.a. While a **Battlefield** is **Controlled** , its **Controller** controls its **Abilities** unless that ability indicates another player does. The controlling player takes responsibility for adding them to the **Chain** if applicable, and makes all choices required by them unless otherwise specified.

190.6.b. While a **Battlefield** is **Uncontrolled** , its **Abilities** are also **Uncontrolled** unless that ability indicates a player controls it. If there is no such indication, the **Turn Player** takes responsibility for adding them to the **Chain** if applicable, makes all choices required by them unless otherwise specified, and is treated as their **Controller** if any game rule or effect requires one. _Example:_ The Arena’s Greatest is a battlefield that reads “At the start of each player's first Beginning Phase, that player gains 1 point.” This ability will usually trigger while the battlefield has no controller. If it does, the Turn Player goes through the steps of adding the ability to the chain and receives priority after doing so, exactly as if they controlled the ability.

190.6.c. If an **Ability** of a **Battlefield** indicates that a specific player makes a choice, that player is the Ability’s controller. They take responsibility for adding it to the chain if applicable and make all choices required by the ability. They and only they control the ability, regardless of who controls the **Battlefield.** _Example:_ Abandoned Hall is a battlefield that reads “When a player plays a spell, they may give a unit they control here +1 might this turn.” The ability indicates that the player who played the spell makes the choice, so that player takes responsibility for putting the ability on the chain and makes all choices. They control the triggered ability.

190.6.d. “You” in a battlefield’s abilities refers to the battlefield’s **Controller** , as does the implied “you” in instructions that don’t specify a player like “draw 1.” If the battlefield has no **Controller** , “you” refers to no one, and all such instructions are ignored.

191. **Everything Else**

191.1. Players control their own **Champion Legend.**

191.2. When a player **Plays, Hides,** or **Creates** a **Card** or other **Game Object** , they are established as that **Game Object's Controller.**

191.3. For **Spells** , they are the **Spell's Controller.**


191.3.a. That player chooses targets.

191.3.b. That player chooses modes.

191.3.c. That player pays costs.

191.4. For **Permanents** and **Runes** , when they **Enter the Board** , that player is assigned as that **Game Object's Controller.**

191.4.a. That player may make decisions about the **Game Object's Inherent Abilities.**

191.4.b. That player may make decisions about the **Game Object's Unique Abilities.**

191.4.c. That player may make decisions about any game effects or decisions necessary while the card is being played.

191.4.d. That player may make decisions about any game effects created from "When you play me" effects of **Permanents.**

191.5. For **Abilities** , they are the **Ability’s Controller.**

191.5.a. By default, the **Controller** of an **Ability’s Source** is the **Controller** of that **Ability.**

191.5.a.1. If an **Ability’s Source** is located in a **non-Board Zone** , the **Ability’s Controller** is the **Owner** of the **Source.**

191.5.a.2. If an **Ability** allows players other than the **Controller** or **Owner** of its **Source** to play it, the player that plays the **Ability Controls** the **Ability.**

191.5.b. Changes to **Control** of an **Ability’s Source** do not change **Control** of that **Ability.**

191.5.c. That player chooses targets.

191.5.d. That player chooses modes.

191.5.e. That player pays costs.

192. When a game effect or rules text refers to the **Controller** of a specific object, it can be referring to either     context interchangeably.

192.1. The method of assignment of control is different, but the status of **Control** is the same across all **Game Objects.**
