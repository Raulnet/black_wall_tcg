> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `360` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 360. Abilities

361. An **Ability** is the structured rules and capabilities of **Game Objects** or **Spells.**

361.1. An **Ability** has multiple structures. **Passive Abilities Replacement Effects Activated Abilities Triggered Abilities Delayed Abilities**

362. A card can have more than one **Ability** and more than one type of **Ability.**

363. Passive Abilities

364. Conditions, rules, constraints, or statements that affect the course of regular play.

364.1. These abilities have a wide variety of formats to recognize. _Example:_ "I get +1 [M] while you have 2 or more cards in your hand." Example: "Friendly Yordles at my battlefield have [Shield]."

364.2. They can be recognized by being **statements of fact.**

364.3. **Passive Abilities** can be conditional.

364.3.a. **Conditional Passive Abilities** can be recognized by the occurrence of "if" or "while" as part of the statement of the ability. _Example:_ " **While** I'm attacking or defending alone, I have +2 [M]." Example: " If an opponent controls a battlefield, I enter ready."

365. Presence on **Permanents**

365.1. Passive Abilities of **Permanents** are typically only active while on **the Board.**


366. Presence on **Card outside of the Board**

366.1. **Passive Abilities** of cards in zones that are outside of **the Board** will self-describe their context. _Example:_ The passive ability "Play me only during an opponent's turn." applies in any zone from which that card can be played. Example: Undying Legion has a passive ability that reads “[Legion][>] You may play me from your trash for [3][C].” That passive ability only applies when Undying Legion is in the trash.

366.2. **Passive Abilities** can alter the costs of cards as they are played.

366.2.a. These apply at all times in any zone from which the card with the ability can be played.

367. Replacement Effects

368. An ability that alters the application of another game effect or game rule.

368.1. **Passive Abilities** can be **Replacement Effects.**

369. **Replacement Effects** intercede during the execution of a Game Effect and alter its execution.

369.1. A **Replacement Effect** can usually be identified by the presence of the terms “as,” “would,” or "instead." _Example:_ Zhonya's Hourglass reads "The next time a friendly unit would die, kill this instead. Heal that unit, exhaust it, and recall it." This is a replacement effect that alters the execution of any Game Effect that would kill a friendly unit. Example: Undertitan is a unit that reads in part “As I’m revealed from your deck, [Add] [2].” This is a replacement effect that alters the execution of any Game Effect that reveals Undertitan from your deck.

369.2. Some **Game Actions** are themselves **Replacement Effects.** _Example:_ Burning Out is a replacement effect. _Example:_ Preventing Damage is a replacement effect.

369.3. **Replacement Effects** that apply to a unit as it enters the Board can be identified by describing how the unit enters, or by describing a game action that occurs “as” a unit enters. _Example:_ Master Yi, Honed reads “I enter ready.” This applies a replacement effect to the way that units normally enter. The event of him entering exhausted is replaced by one where he enters ready. Example: Baron Nashor reads “As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there.” The last sentence of his ability is a replacement effect that replaces the event of him entering at his original play location with him entering at the Baron Pit if it was created.

370. A **Replacement Effect** can alter the typical flow of play, including other cards' executions.

370.1. **Replacement Effects** apply to any event or instruction that qualifies for their application. A **Replacement Effect** will specify the circumstances by which an event or instruction will qualify to be replaced.

370.1.a. An event is the singular moment that results from a **Game Action** being performed or from a **Game Object** changing state. _Example:_ The moment that results from a unit being killed is an event that can be referenced by game effects, or even skipped entirely. Example: The moment that results from a unit becoming Mighty is an event that can be referenced by game effects, or even skipped entirely.

370.1.a.1. Modifying or replacing an event is the same as modifying or replacing that **Game** Action or change in state that generated that event. Example: Zhonya’s Hourglass reads in part “If a friendly unit would die, kill this instead. Heal that unit, exhaust it, and recall it.” A unit’s death being replaced by Zhonya’s Hourglass is the same as the kill action that caused that death not occurring. Example: A card reads in part “The next time an enemy unit would become Mighty this turn, banish it instead. Its controller plays a 3 [M] Mech unit token to its location.” A unit becoming Mighty being replaced by this effect means the unit never became Mighty—no effects that trigger on units becoming Mighty will trigger.

370.1.a.2. An event can occur simultaneously with other events only when those events are all the result of the same **Game Action** or change in state occurring. _Example:_ A spell reads in part “Kill up to two units at battlefields.” When that spell resolves, the units targeted are killed simultaneously because their deaths result from the same game action. Example: A spell reads in part “Kill a friendly unit. If you do, kill an enemy unit with no more Might than it.” When that spell resolves, the units are not killed simultaneously. There are two kill game actions being performed in the instructions of the spell. The friendly unit is killed first, followed by the enemy unit.

370.1.b. When a **Replacement Effect** applies, it replaces the qualifying event with one or more **Game Actions** or events, or the qualifying instruction with another instruction.

370.1.b.1. In the case of **Replacement Effects** that describe a game action to occur “as” an event occurs, the described event is replaced by that same event plus the game action being performed. _Example:_ Undertitan is a unit that reads in part “As I’m revealed from your deck, [Add] [2].” The event of Undertitan being revealed from your deck is replaced by Undertitan being revealed from your deck and adding [2] Energy to your Rune Pool.

370.1.c. **Replacement Effects** are applied before any qualifying event has actually occurred.

370.1.c.1. If the **Replacement Effect** of a **Game Object** applies to an event that involves that same **Game Object** while it is in a secret zone, it applies to and replaces such an event simultaneously with that event occurring instead. The replacing event still occurs in the order specified by the instruction that generated it, and the original event does not occur if it is replaced. _Example:_ Nocturne, Horrifying reads in part “As you look at or reveal me from the top of your deck, you may banish me. If you do, you may play me for [A].” Because Nocturne’s replacement effect replaces an event that applies while he is in a secret zone, it applies to the event of him being looked at or revealed from the top of a player’s Main Deck simultaneously with that event occurring. Example: A card reads in part “If you would burn this, you may burn this and an additional card instead.” Because the replacement effect applies to the card while it is in a secret zone, it applies simultaneously with the event occurring. Another card reads “If a player would put a card into their trash from their Main Deck, banish it instead.” This replacement effect is active on the board, and thus applies before the qualifying event occurs. Because these replacement effects are applied at different timings, they are applied in order. The card will be banished first, and subsequently its replacement effect will have nothing to replace.

370.2. A **Replacement Effect** can only be applied once to an event, or to any **Game Actions** or events that replace that event. Example: A player plays a spell that reads “gear you control become 1 [M] gear units this turn.” They control two copies of Zhonya’s Hourglass when the spell resolves. If one of those copies is killed, both of their Replacement Effects will be applied. Whichever is applied first, that Replacement Effect can’t be applied again. When it is applied, it kills its source, which creates an event the other can apply its Replacement Effect to. Once they’ve both applied their Replacement Effect to the original death event and the event that replaced it, they cannot go any further. At that point, whichever Zhonya’s Hourglass applied its Replacement Effect last will die.

370.3. If a **Game Object** has a **Replacement Effect** that is active in a specific zone, it is evaluated and subsequently applied if it enters that zone before an event occurs that it could replace. _Example:_ A unit that reads “if a unit you control would die, you may banish me from your trash instead. If you do, heal that unit, exhaust it and recall it.” The first unit dies simultaneously with a 1 [M] Recruit token. It does not enter the trash before the Recruit dies, so it will not be able to replace its death.

370.4. A **Game Object** can apply its **Replacement Effects** to any qualifying events that occur simultaneously with it leaving the zone that its **Replacement Effect** is active in. _Example:_ Soraka, Wanderer has a Replacement Effect that reads, “If another unit you control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it.” Soraka’s replacement can be applied to any qualifying event that occurs simultaneously with her leaving the board, including to units that die simultaneously with her.

371. Some **Replacement Effects** will begin with “once each turn,” or “N times each turn.”

371.1. These **Replacement Effects** may only be applied to the specified number of events each turn. Once they have been applied to that many events, they cannot be applied to a later event in the same turn.

371.2. If the **Replacement Effect** says a player “may” apply the **Replacement Effect,** the player has the choice of whether or not to apply it.

371.2.a. When an event the **Replacement Effect** could apply to occurs, the player who controls the **Replacement Effect** may choose to apply it to the event.

371.2.b. If they do not, it has not been applied this turn. _Example:_ Zilean, Time mage reads “Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead.” When his controller plays a token, they can choose not to apply the replacement effect to that event. If they do, they can choose to apply it to a later event of a token being played.

372. If more than one **Replacement Effect** applies to the same event being executed, then the controller of the     object being acted on determines the order the **Replacement Effects** will apply.

372.1. If it is a player being acted on, that player decides the order the **Replacement Effects** will apply.

372.2. If the affected object is an **Uncontrolled Battlefield** then the **Current Turn Player** decides the order the **Replacement Effects** will apply.

373. If more than one event occurs simultaneously that **Replacement Effects** could apply to, each event is treated     separately and individually for the purposes of **Replacement Effects,** and **Replacement Effects** with the     same controller are applied in the order of their controller’s choosing.        _Example:_ Two units controlled by the same player die in the same cleanup. That player also controls        Zhonya’s Hourglass. They must decide which event to apply Zhonya’s Hourglass to first.

373.1. Although these events are simultaneous, the applied **Replacement Effects** are ordered. If multiple applied **Replacement Effects** with different controllers would execute simultaneously, they execute in turn order.

373.1.a. When executing **Replacement Effects,** the Game Actions that comprise their instructions are performed before any simultaneous unmodified events. Example: Two units die simultaneously. One of those units has their death replaced by being healed, exhausted, and recalled. The healing, exhausting, and recalling of that unit will be performed before the other dies.

373.2. When applying Replacement Effects to events that occur simultaneously, each Replacement Effect may only be applied in one sequence, to any number of events that are qualified to be replaced. Example: Soraka, Wanderer reads “If another unit you control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it.” Soraka dies simultaneously with two 1 [M] Recruit tokens at the same battlefield and two 1 [M] Recruit tokens in base. Soraka has a Guardian Angel attached to her when she dies, which appends “If I would die, kill Guardian Angel instead. Heal me, exhaust me, and recall me” to Soraka’s rules text. There are several possible ways to order the Replacement Effects being applied to the various events: If Soraka’s Replacement Effect is applied first, it saves the Recruits at the same battlefield as her but not the Recruits in base. If the Replacement Effect appended by Guardian Angel then saves Soraka, she cannot apply her Replacement Effect to the Recruits in base as her Replacement Effect has already been applied to an event simultaneous with it dying. If the Replacement Effect appended by Guardian Angel is applied first, it saves Soraka and recalls her - then when Soraka’s Replacement Effect is applied, it can only save the Recruits in base.

373.2.a. A sequence of Replacement Effects is an uninterrupted series of applications to a set of simultaneous events.

373.2.a.1. A Replacement Effect that replaces an event or Game Action that is part of another Replacement Effect will not interrupt the sequence of the replaced Replacement Effect’s application.

374. A **Replacement Effect** ’s controller is the player that controls the source of the **Replacement Effect.**

375. If an event that a **Replacement Effect** applies to would be modified by the **Game Effect** that generated that     event, or the results of that event would be modified by a **Game Action** from a linked ability that references     the replaced event, the **Replacement Effect** will inherit those modifications.        _Example:_ Treasure Hunter reads “When I move, play a Gold gear token exhausted.” A Replacement        Effect that says “if you would play a token gear, play that token and an additional copy instead” is        applied to the event of the Gold gear token being played. The additional copy will also be exhausted,        as it inherits the “exhausted” modification. Example: Another Replacement Effect says “if you would play a token, draw 1 instead.” The modification from Treasure Hunter’s ability cannot apply, so we ignore it. Example: A spell reads “play a ready 3 [M] Mech token. Then do this: Give it Temporary.” A Replacement Effect that says “if you would play a unit token, play that token and a 1 [M] Recruit token instead” is applied to the event of the Mech token being made. The Recruit token enters ready and is given Temporary.

376. Activated Abilities

377. **Activated Abilities** are repeatable effects with a cost. They follow a process of going onto the chain and     resolving, similar to **Playing a Card.**        _See_ **_rule 349. Playing Cards_** _for more information._

377.1. **Activated Abilities** are recognized by the presence of a ":" in the text of the card, preceded by a cost and succeeded by an effect. _Example:_ "[2]: Draw 1" is an activated ability. The **cost** is 2 energy. The **effect** is to draw 1 card.

377.2. Card text will refer to activating **Activated Abilities** with the word “use” or “play.”

377.2.a. If “using” or “playing” an **Activated Ability** is part of a trigger condition, that condition is fulfilled when the **Activated Ability** resolves.

377.2.b. If an Activated Ability has a condition on “using” or “playing” it, that condition must be true in order to activate the ability in question. Example: Ultrasoft Poro reads “[E]: Play two 1 [M] Bird unit tokens with [Deflect]. Use this ability only while I'm at a battlefield.” In order to activate the ability, Ultrasoft Poro must be located at a battlefield.

377.3. **Activated Abilities** use the chain.

377.3.a. Declare activation of the **Ability.**

377.3.a.1. The ability goes on the chain but has no card to represent it, so players need to take note that it is now a **Closed State.**

377.3.b. Proceed with executing the **Chain.**

377.3.b.1. Follow the steps of “Playing or Activating Abilities” in **rule 398**. This ability will become a **Pending Chain Item.**

377.3.b.2. Opponents have an opportunity to respond, as appropriate, as if a card was played onto the chain.

377.3.b.3. If no further action is taken, execute the **Activated Ability.**

378. The player who controls the source of the **Activated Ability** decides when and whether to activate the ability.

378.1. If the source of the **Activated Ability** is uncontrolled, and it isn’t a **Battlefield,** the owner of the source decides when and whether to activate the ability.

378.2. Some activated abilities specify that one or more players other than the controller or owner of their source can activate them. Those players decide when and whether to activate the ability.

379. Activated abilities are present on **Game Objects** and some **Spells.**

380. Can primarily be activated while on **the Board.**

381. All **Activated Abilities** can only be activated on the _appropriate Player's Turn_ and during an **Open State.**

381.1. If the source of the **Activated Ability** is controlled by a player, that is the controller’s **Main Phase** during an **Open State.**

381.2. If the source of the **Activated Ability** is uncontrolled and it isn’t a **Battlefield,** that is the owner’s **Main Phase** during an **Open State.**

381.3. If the **Activated Ability** specifies that one or more players other than the controller or owner of the source can activate it, that is during the activating player's **Main Phase** during an **Open State.**

382. Triggered Abilities

383. **Triggered Abilities** are repeatable effects that happen when a **Condition** is met.

383.1. **Triggered Abilities** can usually be recognized by the word "when" followed by a game action or event; the word "at" followed by a point in time during the turn sequence; or the phrase “the [Nth] time” followed by a game action or event. _Examples:_ " _When_ you conquer here, you may spend a buff to draw 1." " At the end of your turn, ready 2 runes." “The first time I move each turn, you may ready something else that's exhausted.”

383.1.a. The phrases that identify triggered abilities do not always appear at the beginning of sentences or abilities.


383.1.b. If an ability triggers “the [Nth] time” something happens and that trigger condition is met multiple times simultaneously, the ability’s controller picks one of those instances to serve as the trigger condition. The ability triggers only once, due to the chosen condition. _Example:_ Wraith of Echoes reads “The first time another friendly unit dies each turn, draw 1.” That ability hasn’t triggered yet this turn. Two other friendly units die simultaneously (say, due to combat damage). The Wraith’s controller chooses one of those deaths to trigger Wraith’s ability.

383.2. **Triggered Abilities** have a **Condition** and an **Effect.**

383.2.a. The **Condition** is the clause with **When, At,** or **the Nth Time.**

383.2.a.1. Any additional conditional statement immediately after the **Condition** must be true in order for the **Condition** to be fulfilled. Such a conditional statement is part of the **Trigger Condition** and not the **Effect.** _Example:_ Sona, Harmonious reads “At the end of your turn, if I'm at a battlefield, ready up to 4 friendly runes.” Her Trigger Ability’s Condition will be fulfilled in the Ending Step, but the Triggered Ability will only be placed on the chain if she is located at a battlefield when the Condition is fulfilled. If she is removed in reaction to the triggered ability, it will still resolve. Example: Loose Cannon reads “At the start of your Beginning Phase, draw 1 if you have one or fewer cards in your hand.” The “if you have one or fewer cards in your hand” conditional statement is not immediately after the trigger condition, so it is part of the effect and not the condition.

383.2.b. The **Effect** is the **Instructions** that are not part of the **Condition.**

383.2.c. The **Condition** of a **Trigger** is evaluated after a potentially inciting event has been processed, unless the event the **Condition** checks is the source of the triggered ability leaving the board.

383.2.c.1. If a **Game Object** has a **Triggered Ability** that is active in a specific zone, it is evaluated and subsequently triggered if it enters that zone at the same time that its **Trigger** ’s condition is met. _Example:_ Immortal Phoenix says “When you kill a unit with a spell, you may pay [1][C] to play me from your trash.” This ability triggers if Immortal Phoenix is in your trash immediately after you kill a unit with a spell, even if the unit you killed with a spell was that Immortal Phoenix.

383.2.c.2. A **Game Object** will not be able to successfully evaluate its **Trigger Condition** , however, if it leaves the zone that its **Trigger** is active from at the same time that its **Trigger** is satisfied. _Example:_ Viktor, Leader says “When another non-Recruit unit you control dies, play a 1 [M] Recruit unit token into your base.” This ability triggers if Viktor is on the board immediately after another non-Recruit unit you control dies. It does _not_ trigger if Viktor and another non-Recruit unit you control die during the same game action (for instance, if they are both killed in the same Cleanup due to the damage dealt by Unchecked Power).

383.2.c.3. If a **Game Object** has a **Triggered Ability** whose condition is the **Game Object** leaving the board, such a **Triggered Ability** is processed immediately before the **Game Object** changes zones. _Example:_ If a game object has a deathknell ability, which triggers on the game object dying, it will be processed and placed on the chain just prior to the game object being placed in the trash, during the event of the game object dying. Example: Treasure Trove has a triggered ability that triggers as it “leaves the board.” Such a triggered ability is processed and placed on the chain just before Treasure Trove completes the action of leaving the board by being moved to another zone.

383.2.c.3.a. **Triggered Abilities** that trigger from **Game Objects** leaving the board trigger and are placed on the chain _after_ any **Replacement Effects** are processed. If a **Replacement Effect** causes the **Game Object** to not leave the board in the appropriate way, the relevant **Triggered Abilities** will not trigger. _Example:_ If a unit’s death is replaced by an event of that unit being healed, exhausted, and recalled, that unit’s Deathknell abilities will not trigger, as the unit’s death event is replaced and does not occur. Example: If Treasure Trove’s being killed is replaced with it being banished, it will still trigger just before the banish action is executed.

383.2.c.3.b. When the **Triggered Ability** is being processed, note any information about the source of the **Triggered Ability** or the state of the game as needed in order to process the resulting **Triggered Ability.** _Example:_ A unit reads in part “When I leave the board, deal 2 to a unit where I was.” Its controller plays Retreat on the unit, returning it to hand. Before the unit is returned to hand, the triggered ability is placed on the chain and the necessary information about that unit is noted. When the triggered ability is being finalized, we can identify the former location of the unit in question with the noted information.

383.3. When a **Condition** is met, a **Triggered Ability** behaves like an **Activated Ability** and is placed on the **Chain.**

383.3.a. If a **Triggered Ability** says “you may”or “they may” as the first part of its **Effect** , the controller of its source will choose whether or not to perform the **Triggered Ability** during finalization. _Example:_ Tideturner reads “When you play me, you may choose a unit you control at another location. Move me to its location and it to my original location.” This “you may” appears as the first part of its effect, so the choice represents whether or not to perform the triggered ability.

383.3.a.1. The decision of “may” when it appears in this way is solely whether or not to perform said triggered ability.

383.3.a.2. If the controller of the **Triggered Ability** chooses not to perform that **Triggered Ability** during finalization, it is removed from the chain and considered to have not triggered.

383.3.a.3. If “you may” or “they may” appears in any later part of the **Effect** of a triggered ability, it is decided on resolution. _Example:_ Ornn, Blacksmith reads “When you play me or when I hold, look at the top 4 cards of your Main Deck. You may reveal a gear from among them and draw it. Then recycle the rest.” This “you may” does not appear as the first part of its effect, so the choice is made on resolution. The ability is always finalized to the chain.

383.3.b. If a **Triggered Ability** contains a cost within instructions at the beginning of the effect or immediately following the “you may” or “they may” that appears as the first part of the effect, that cost is treated as the base cost of the **Triggered Ability.** _Example:_ Ekko, Recurrent reads “[Deathknell][>] Recycle me to ready your runes.” In this case, “recycle me to ready your runes” is a cost within instructions that appears at the beginning of the effect of the ability, and thus “recycle me” is taken as the base cost of the triggered ability. Example: Insightful Investigator reads “When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1.” The “pay 2 XP” is a cost within instructions, but because it does not appear in the first part of the effect, it is not taken as the base cost of the triggered ability. Paying 2 XP is performed on resolution.

383.3.b.1. The cost must be paid in order to finalize the **Triggered Ability** to the **Chain.**

383.3.c. **Triggered Abilities** can be put on the **Chain** during **Closed States** or **Open States** on any player's turn.

383.3.d. If more than one **Triggered Ability** is **Triggered** simultaneously, then the player that controls the **Abilities** selects the order to place them on the **Chain.**

383.3.d.1. If multiple players separately control **Triggered Abilities** that are **Triggered** simultaneously, then starting with the **Turn Player** and proceeding in **Turn Order** , each player orders their **Triggered Abilities** on the **Chain.**

383.3.e. Some **Triggered Abilities** will trigger “once each turn,” or “N times each turn.”

383.3.e.1. Such a **Triggered Ability** will only be performed the specified number of times each turn. If its trigger condition would be fulfilled and it has already been performed that many times, it does not trigger.

383.3.e.2. If the Triggered Ability says “you may” or “they may” as the first part of its effect, its controller has the choice of whether or not it is performed.

383.3.e.2.a. During finalization of the **Triggered Ability** , the player who controls the **Triggered Ability** may choose to perform it.

383.3.e.2.b. If they do not, it is removed from the chain. _Example:_ A player controls a unit that reads in part “Once each turn, when an enemy unit dies, you may banish it.” When an enemy Recruit token dies, the triggered ability goes on the chain. If they choose not to perform the ability on finalization, it is removed from the chain. When a Stalwart Poro dies later in the turn, they can choose to trigger it then.

383.4. Some **Conditions** are commonly used and structured in a way that explicitly defines their use and other properties of the **Effect** that is associated with it.

383.4.a. **Play Effects** are **Triggered Abilities** whose **Condition** includes the **Permanent** that has the **Play Effect** being played to the board.

383.4.a.1. These are commonly structured as “When you play me…” for **Units** and “When you play this…” for **Gear.**

383.4.a.2. These **Triggered Abilities** are put on the **Chain** as **Pending Items** after the **Permanent** these effects correspond to is finalized and enters the board.

383.4.a.3. These **Triggered Abilities** can be referred to as Play Effects.

383.4.a.4. Abilities that trigger when another object is played are not considered Play Effects.

383.4.b. **Targeting Effects** are **Triggered Abilities** whose **Condition** includes a **Game Object** becoming targeted.

383.4.b.1. These are commonly structured as “When you choose me …” or “When you choose a [Game Object] …”


383.4.b.2. These **Triggered Abilities** are put on the **Chain** as **Pending Items** after a spell or ability targets an appropriate **Game Object.**

383.4.b.3. Although these abilities say “choose” in their **Condition** , they trigger specifically when an appropriate **Game Object** is **Targeted.** _See_ **_rule 355.6. Targeting_** _for more information on what counts as_ **_Targeting._**

383.4.b.4. These **Triggered Abilities** can be referred to as **Targeting Effects.**

383.4.c. **Conquer Effects** are **Triggered Abilities** whose **Condition** includes a **Unit** participating in, and successfully **Conquering** a **Battlefield.**

383.4.c.1. These are commonly structured as “When I conquer…” and “When you conquer…”

383.4.c.2. This category of **Triggered Abilities** encompasses only those that are triggered from **Units** that were present during the **Conquer** action, or **Abilities** that reference the player that performed the **Conquer** action.

383.4.c.2.a. The **Conquer Abilities** of **Units** are put on the **Chain** as **Pending Items** after the **Unit(s)** these effects correspond to are present at a **Battlefield** when a player gains control of it and gains 1 Victory Point from **Conquering.**

383.4.c.2.b. The **Conquer Abilities** of anything that references the player **Conquering** are put on the **Chain** as **Pending Items** when the **Condition** that the player that controls the triggering source has performed a **Conquer.**

383.4.c.2.c. If the act of gaining one point from **Conquering** is negated or replaced in any way, the **Conquer Effect** will still trigger.

383.4.c.3. These **Triggered Abilities** can be referred to as Conquer Effects.

383.4.d. **Hold Effects** are **Triggered Abilities** whose **Condition** includes a **Unit** being present at a **Battlefield** during the **Beginning phase** when a player scores **Victory Points** from **Holding.**

383.4.d.1. These are commonly structured as “When I hold…” or “When you hold…”

383.4.d.2. This category of **Triggered Abilities** encompasses only those that are triggered from **Units** that were present during the **Hold** action, or **Abilities** that reference the player that performed the **Hold** action.

383.4.d.2.a. The **Hold Abilities** of **Units** are put on the **Chain** as **Pending Items** after the **Unit** these effects correspond to are present at a **Battlefield** when a player maintains control of it and Gains 1 Victory Point during their **Beginning Phase** from **Holding.**

383.4.d.2.b. The **Hold Abilities** of anything that references the player **Holding** are put on the **Chain** as **Pending Items** when the **Condition** that the player that controls the triggering source has performed a **Hold.**

383.4.d.2.c. If the act of gaining one point from **Holding** is negated or replaced in any way, the **Hold Effect** will still trigger.

383.4.d.3. These **Triggered Abilities** can be referred to as Hold Effects.

383.4.e. **Attack Triggers** are **Triggered Abilities** that trigger when a **Unit** or **Player** gains the **Attacker** designation for the first time during a combat.

383.4.e.1. These are commonly structured as “When I attack…” or “When you attack…”

383.4.e.2. These **Triggered Abilities** are put on the **Chain** as **Pending Items** after the **Unit** these effects correspond to gains the Attacker designation during Combat.

383.4.e.2.a. These triggers will only have their condition checked once per combat, despite a **Unit** being able to gain and lose the **Attacker** designation multiple times in the same combat.

383.4.e.2.b. If the trigger condition contains other requirements besides attacking and if those requirements are not fulfilled when the unit gains the **Attacker** designation, it will not trigger in that combat.

383.4.e.3. These **Triggered Abilities** can be referred to as Attack Triggers.

383.4.f. **Defend Triggers** are **Triggered Abilities** that trigger when a **Unit** or **Player** gains the **Defender** designation for the first time during a combat.

383.4.f.1. These are commonly structured as “When I defend…” or “When you defend…”

383.4.f.2. These **Triggered Abilities** are put on the **Chain** as **Pending Items** after the **Unit** these effects correspond to gains the **Defender** designation during **Combat**.

383.4.f.2.a. These triggers will only have their condition checked once per combat, despite a **Unit** being able to gain and lose the **Defender** designation multiple times in the same combat.

383.4.f.2.b. If the trigger condition contains other requirements besides defending and if those requirements are not fulfilled when the unit gains the **Defender** designation, it will not trigger in that combat.

383.4.f.3. These **Triggered Abilities** can be referred to as Defend Triggers.

383.4.g. Some effects may instruct a player to “activate” one of these named triggered abilities.

383.4.g.1. To do so, that player checks the condition of all of the specified effects, as if they had fulfilled the named part of the condition. _Example:_ Reckoner’s Arena reads “When you hold here, activate the conquer effects of units here.” For each unit at the battlefield, you will check the trigger condition of their conquer effects to see if the condition has been fulfilled, treating the conquer portion of the condition as having been fulfilled. If all of the conditions are fulfilled for a conquer effect, it is placed on the chain as if it had just triggered. If any of the non-conquer parts of the condition are not fulfilled, it will not be placed on the chain. Example: A spell reads “Activate the play effects of your gear.” For each gear you control, you will treat it as if you had just played the gear and check the other conditions of that gear. If all of the conditions are fulfilled for a play effect, it is placed on the chain as if it had just triggered.

383.4.g.2. The named part of the condition is fulfilled, but no actual such event occurs. _Example:_ Red Brambleback is a unit that reads in part “Your conquer effects for conquering here trigger an additional time.” Reckoner’s Arena is a battlefield that reads “When you hold here, activate the conquer effects of units here.” The conquer effects that were activated in this way were not the result of a conquer occurring, so they will not trigger an additional time from Red Brambleback’s passive ability if it is located there.

384. Presence on **Permanents**

384.1. Typically active while on **the Board.**


384.2. **Triggered Abilities** of **Permanents** are only able to have their **Conditions** evaluated while on **the Board.**

385. Presence on **Cards outside of the Board**

385.1. **Triggered Abilities** on cards outside of **the Board** rely on the **Information Level** of the zone they are in.

385.2. **Triggered Abilities** outside of **the Board** will self-describe their context. _Example:_ The triggered ability "When you conquer, you may discard 1 to return this from your trash to your hand." triggers while the card it's on is in the trash, and not anywhere else.

386. Some **Replacement Effects, Passive Abilities,** and **Triggered Abilities** will begin with “once each turn,” “N     times each turn,” “once on each of your turns,” or “N times on each of your turns.”

386.1. Such **Replacement Effects** and **Triggered Abilities** will only be applied to the specified number of events each turn, or performed the specified number of times each turn. Once they have been performed that many times or been applied to that many events, they cannot trigger or be applied to a later event in the same turn.

386.2. If such a **Triggered Ability** says “you may,” or “they may,” as the first part of its effect, or such a **Replacement Effect** says a player “may” replace the qualifying event, the controller of the ability has the choice of whether or not to perform or apply it.

386.2.a. For **Replacement Effects,** when an event the **Replacement Effect** could apply to occurs, the player who controls the **Replacement Effect** may choose not to apply it to the event. For **Triggered Abilities,** during **Finalization** of the **Triggered Ability,** the player who controls the **Triggered Ability** may choose not to perform it.

386.2.b. If they do not apply the **Replacement Effect** , it has not been applied this turn. If they do not perform the **Triggered Ability,** it is removed from the chain. _Example:_ Zilean, Time mage reads “Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead.” When his controller plays a token, they can choose not to apply the replacement effect to that event. If they do, they can choose to apply it to a later event of a token being played. Example: A player controls a unit that reads in part “Once each turn, when an enemy unit dies, you may banish it.” When an enemy Recruit token dies, the triggered ability goes on the chain. If they choose not to perform the ability on finalization, it is removed from the chain. When a Stalwart Poro dies later in the turn, they can choose to perform it then.

386.3. For such **Passive Abilities,** they will be active until they have been applied to the specified number of events, after which point they will become inactive.

386.3.a. If such a **Passive Ability** says “you may” or “they may” as the first part of the ability after the “once each turn,” the controller of the source of the **Passive Ability** chooses whether or not to apply the ability to the event in question. If they do not, the **Passive Ability** is **Ignored** during that event. _See_ **_rule 764. Ignoring Effects_** _for more information._

387. Reflexive Triggers

388. **Reflexive Triggers** are a type of **Triggered Ability** that create one or more **Chain Items** when their condition is     met.

388.1. **Reflexive Triggers** can be recognized by the phrase “Do this:” or “Do one of the following:”.

388.1.a. “Do this” can be followed by “N times.” The **Reflexive Trigger** will thus be added to the chain N times when its condition is met.


388.1.b. “Do one of the following” can instead be “Do X of the following” or “Do the following”. The effect will specify which of the related **Reflexive Triggers** will go on the chain when the condition is met.

388.2. **Reflexive Triggers** will be preceded by their conditions, if any. If no condition is present in the ability then the **Reflexive Trigger** will always be added to the Chain.

388.3. If present, the **Condition** of a **Reflexive Trigger** will follow the same format as a **Triggered Ability.**

388.4. If a **Reflexive Trigger** says “you may” or “they may” as the first part of its **Effect** , the controller of its source will choose whether or not to perform the **Reflexive Trigger** during finalization. _Example:_ Death From Below is a spell that reads in part “Then, if it had 3 might or less, do this: You may play this from your trash for [A].” The reflexive trigger is added to the chain when the spell is resolving, and then on finalization of the reflexive trigger its controller will decide if they want to perform the effect. If they don’t, it is removed from the chain.

389. **Reflexive Triggers** use the Chain.

389.1. A new ability is created and added to the chain as a **Pending Item**. _See_ **_rule 399. Playing or Activating Abilities_** _for more information._

389.2. If a **Reflexive Trigger** creates more than one **Pending Item** it creates them all in order, but does not go beyond the first step of adding them to the Chain. _See_ **_rule 399. Playing or Activating Abilities_** _for more information._

390. Delayed Abilities

391. **Delayed Abilities** are a type of **Ability** that specifies a window of applicability during which they are active.

391.1. **Delayed Abilities** can be any other type of **Ability** , and contain all of the properties of that type in addition to the properties of **Delayed Abilities.**

391.2. **Delayed Triggers** are **Triggered Abilities** that can be recognized by describing a specific time of the turn, or by structuring a **Triggered Ability** with a specific frame of time as a restriction.

391.3. **Delayed Replacements** are **Replacement Effects** that can be recognized by specifying the effect they are replacing at a specific time, or “the [Nth] time” in the description of the effect as it resolves.

391.3.a. Some **Delayed Replacements** take the form “then recycle it,” or “then banish it,” in reference to chain items being played by linked abilities or instructions. These are short for “if it would leave the chain after becoming a finalized chain item, and leaving the chain wasn’t instructed by its own execution, perform the specified game action instead.”

391.4. **Delayed Passive Abilities** are **Passive Abilities** that are applicable only during a specified window of time. The time that the **Delayed Passive Ability** applies will be recognized in the effect that initiates it.

391.5. **Delayed Linked Abilities** are **Linked Abilities** that are generated by another **Ability** and reference that **Ability** or **Game Objects** it affects instead of a window of time.

391.5.a. If that **Ability** affects a **Game Object** , the **Delayed Linked Ability’s** window will be as long as that **Game Object** is in an appropriate zone.

391.5.b. If the **Delayed Linked Ability** references the source of the abilities, its window will be as long as the source is in an appropriate zone.

391.5.c. The appropriate zones for these **Delayed Linked Abilities** will be determined implicitly by the **Linked Ability** that generated them.

391.5.c.1. If the **Linked Ability** causes the affected **Game Objects** to change zone to a non-board zone, the appropriate zone for the **Delayed Linked Ability** will be the zone the **Game Object** is moved to.


391.5.c.2. Otherwise, the appropriate zone is whatever zone the **Linked Ability** triggered or was played from, or whatever zone the affected **Game Object** is located in when it is affected.

392. **Delayed Abilities** will resolve or be active just like the ability they augment, but only during the specified time     in the effect that created the **Delayed Ability.**        _Example:_ Ravenborn Tome reads “The next spell you play this turn deals 1 Bonus Damage.” This is a        **Delayed Passive Ability** that passively adds 1 Bonus Damage to just the next spell played. The next        spell is a specific time, and the 1 Bonus Damage is a passive ability. Example: Noxian Guillotine reads “Choose a unit. Kill it the next time it takes damage this turn.” When the chosen unit takes damage is the specified time, and killing it is the condition for a Delayed Triggered Ability.

393. **Delayed Abilities** are not associated with **Units** or **Gear;** they are created by other **Abilities** or **Spells**. As such     they are executed when their condition and/or specified time occurs regardless of whether the source of the     **Delayed Ability** is still on the board or not.

394. Linked Abilities

395. **Linked Abilities** are a set of **Abilities** with one or more of the component **Abilities** referencing the other     **Abilities** in the set.

395.1. **Component Abilities** can reference other **Abilities** in the set by means of referencing those **Abilities** directly or by referencing **Game Objects** affected by or mentioned in another **Ability** in the set.

396. In order for a set of **Abilities** to be **Linked** , they must be present in the printed Effect or Rules Text of the same     **Game Object,** or be granted by the same source to another **Game Object.**        _Example:_ The Zero Drive is an Equipment gear whose rules text reads in part “[3][B], Banish this: Play        all units banished with this, ignoring their costs.” The Zero Drive’s effect text reads “[Deathnkell][>]        Banish me.” The granted Deathknell ability is linked with the Zero Drive’s activated ability.

397. **Linked Abilities** can contain component **Abilities** of any type.

398. A component **Linked Ability** that references a **Game Object** affected by another **Ability** in the set may only     interact with **Game Objects** affected by the **Abilities** it is **Linked** with.        _Example:_ The Zero Drive is an Equipment gear whose rules text reads in part “[3][B], Banish this: Play        all units banished with this, ignoring their costs.” Any units banished by effects other than        component Linked Abilities in the same set as the activated ability cannot be played when resolving        the activated ability.

399. Playing or Activating Abilities

400. Playing or activating **Abilities** follows the same steps of playing cards.

401. **Abilities** when added to the Chain become **Pending Items** until they complete the steps of **Playing.**

401.1. When an **Ability** finishes the steps of playing it becomes a **Finalized Chain Item** just like a **Spell.**

401.2. When an **Ability** with the [Add] action is finalized it resolves immediately, like a **Unit** or **Gear.**

402. 1. Activate or trigger the **Ability**

402.1. Add a **Pending Item** to the chain representing the **Ability** that is either being Activated or Triggered. Notably, although this Chain Item will not have a card representing it, this will create a **Closed State.** _See_ **_rule 349. Playing Cards_** _for more information._

402.2. If there is currently a game effect being resolved, continue resolving the game effect instead of continuing the following steps.

403. 2. Make relevant choices


403.1. If the first part of a **Triggered Ability’s** effect is “you may,” or “they may,” its controller decides whether or not to perform the **Triggered Ability** now.

403.1.a. If they choose not to perform the **Triggered Ability** now, it is removed from the chain.

403.2. Make all choices required for this ability, such as targets, modes, or other relevant decisions. _See_ **_rule 349. Playing Cards_** _for more information_

403.3. If legal options are not available for an **Activated Ability,** it is not legal to activate it.

403.4. If there are not enough options to make legal choices for a **Triggered Ability** that has been put on the chain, remove it from the Chain now. It ceases to be a **Pending Item** but never becomes a **Finalized Chain Item.**

403.4.a. This is not an **Ability** being countered.

403.4.b. If there are legal options to choose, the ability’s controller must choose them. They may not decline this stage of playing a **Trigger.**

404. 3. Determine Total Cost

404.1. Determine the base cost of the **Ability.**

404.1.a. **Activated Abilities** will have a cost listed before the “:” in their text.

404.1.b. **Triggered Abilities** will typically not have a base cost associated with them when placed on the chain due to their conditions.

404.1.b.1. If a **Triggered Ability** has a cost within instructions (e.g. “[do X] to [do Y]”), the cost is taken as the base cost. _See_ **_rule 204.3._** _for more information on costs within instructions._

404.2. Apply cost increases and decreases as a result of choices made in the prior step. _See_ **_rule 349. Playing Cards_** _for more information._

404.3. Apply any other cost increases or decreases as necessary. _See_ **_rule 349. Playing Cards_** _for more information._

405. 4. Pay Costs

405.1. Pay costs as determined in the prior step. _See_ **_rule 349. Playing Cards_** _for more information._

405.2. At this stage, players may decline to pay for **Triggered Abilities** that have incurred a cost. If they do, the ability will cease being a **Pending Item** and be removed from the Chain. It never becomes a **Finalized Chain Item.**

405.2.a. This is not an **Ability** being countered.

406. 5. Check Legality

406.1. Ensure that the **Ability’s** targets are still legal.

406.2. Ensure that the **Ability’s** effect would not create an illegal state. If it would, resolve in the same way you would resolve a **Card** that creates an illegal state. _See_ **_rule 349. Playing Cards_** _for more information._

407. 6. Proceed with Play

407.1. This **Ability** is no longer **Pending.**


407.2. This **Ability** becomes a **Finalized Chain Item.**

407.3. If there are other **Pending Chain Items** on the Chain, their controllers perform the remaining steps of playing now.

407.4. Other players have an opportunity to play **Reactions** before the resolution of spells and abilities. _See_ **_rule 327. Chains_** _for more information._

407.5. Otherwise, execute the **Ability** just like a **Spell** , then clear the **Chain Item** from the Chain.

408. (^) **Game Actions**

409. **Game Actions** are actions players may perform at any given time during the game.

410. A player, unless otherwise specified or prompted, may only perform actions on their turn.

411. There are two types of **Game Actions:**

411.1. **Discretionary Actions**

411.1.a. A **Discretionary Action** is a **Game Action** that may be performed **at any time** during a player's turn **during a Neutral Open State.** _See_ **_rule 307. States of the Turn_** _for more information._

411.1.b. A player may take any number of **Discretionary Actions** available to them during their turn.

411.1.b.1. As long as any conditions, if applicable, are met.

411.1.b.2. As long as any costs, if applicable, are paid.

411.1.b.3. As long as it does not result in any forbidden action being taken or game state being created. _Example:_ A player can't use the Standard Move discretionary action to move a unit to a **Battlefield** that's already occupied by **Units** controlled by two other players.

411.2. **Limited Actions**

411.2.a. A **Limited Action** is a game action that a spell, ability, or circumstance of the turn's progression causes the player to perform. A player cannot perform these actions at-will.

411.2.b. These actions can only be taken when a player is instructed to do so as the execution of an effect or during their specified occasion during the turn. _Example:_ A player may Draw during the Draw Phase on their turn or when instructed to do so by a spell or ability. They can't choose to Draw at any other time.

412. **Responsibility**

412.1. **Game Actions** may be the responsibility of up to one player. The player that performs the **Game Action** is responsible for it. _Example:_ Cull the Weak is a spell that reads “Each player kills one of their units.” When the spell resolves, each player picks a unit they control and kills that unit. They are responsible for the death of their own unit.

412.2. In the case where a **Game Action** is performed by procedures of the game and not by any player, that **Game Action** is not the responsibility of any player.

412.3. Certain rules assign responsibility to players for **Game Actions** that they are not normally responsible for.

412.4. If an ability triggers when “you” do something, it triggers when a **Game Action** that you are responsible for occurs. Example: A gear reads “When you move an enemy unit, you may exhaust this to [Stun] it.” It will trigger whenever a move game action that you are responsible for causes an enemy unit to move. If an opponent plays a spell that reads “choose a Battlefield. Each player may move a unit they don’t control to that battlefield,” and a player that controls the gear chooses to move an enemy unit, their gear will trigger.

412.5. Note that certain **Game Actions** , specifically Kill, can be attributed to spells and abilities. This attribution is not the same as the responsibility a given player has for the kill game action.

412.5.a. Spells and abilities have attribution for game actions, while players have responsibility.

412.6. Some Game Effects may check if a player has performed a **Game Action** “with” a **Game Object.** In order to do so, the **Game Action** must be attributed to the spell or ability of that **Game Object** if necessary, the player must control that spell or the ability of that **Game Object** , and the player must be responsible for the **Game Action.**

412.6.a. Abilities granted via the effect text of a **Game Object** to another **Game Object** count for both **Game Objects** for this purpose.

413. Types of Actions (A Non-Exhaustive List)

414. **Draw**

414.1. **Drawing** a card takes a single card from a zone and adds it to the player's **Hand.**

414.1.a. Unless specified otherwise, drawing takes cards from the top of the **Main Deck.**

414.2. This is a **Limited Action.**

414.2.a. Each player draws 1 during the **Draw Phase** on their turn.

414.2.b. The player may draw cards when instructed to do so by other game effects.

414.3. This action, when instructed, is formatted as "Draw X."

414.4. If a player attempts to draw more cards than are available in their **Main Deck** , they do the following:

414.4.a. Draw as many as possible.

414.4.b. Perform a **Burn Out.** _See_ **_rule 432. Burn Out_** _for more information._

414.4.c. Draw the remaining cards needed to complete the **Draw** action.

415. **Exhaust**

415.1. **Exhausting** is an action that marks a non-spell **Game Object** on the board as "spent."

415.1.a. To mark it, rotate the card 90 degrees opposite of **Readying** , so that the orientation of the card is lengthwise in front of you.

415.1.b. A **Game Object** that is already **Exhausted** cannot be **Exhausted** again.

415.1.c. If a **Game Object** is instructed to be **Exhausted** while it is already **Exhausted** , nothing additional happens.

415.2. **"Exhausted"** is a state for **Game Objects** on the board that other game effects and rules can reference.

415.3. This is a **Limited Action.**

415.3.a. Most **Exhaust** actions will be costs for Activated Abilities or **Discretionary Actions.** _Example:_ A unit's Standard Move exhausts the unit as a cost.


415.4. When **Exhausting** is listed as a **Cost** , then the Action must be able to be completed for the cost to be paid. _Example:_ A spell says "As an additional cost to play this, you may exhaust a friendly unit." An exhausted friendly unit may not be exhausted again as the additional cost for the spell, and the additional cost has not been paid.

415.5. In abilities, the **Exhaust symbol** represents the cost "Exhaust this" or "Exhaust me." It resembles a card turning sideways.

416. **Ready**

416.1. **Readying** is an action that marks a non-spell **Game Object** on the board as available for action.

416.1.a. To mark it, rotate the card 90 degrees opposite of **Exhausting** , so that it is vertically oriented in front of you.

416.1.b. A **Unit** that is already **Ready** cannot be **Readied** again.

416.1.c. If a **Unit** is instructed to be **Readied** while it is already **Ready** , nothing additional happens.

416.2. **"Ready"** is a state for **Game Objects** on the board that other game effects and rules can reference.

416.3. This is a **Limited Action.**

416.3.a. A player **Readies** all non-spell **Game Objects** they **Control** during the **Awakening Phase** on their turn.

416.3.b. Players may also **Ready Game Objects** on the board when effects or spells instruct them to do so.

417. **Recycle**

417.1. **Recycling** cards is the action in which a player takes one or more cards from a specific zone and then puts it on the bottom of the corresponding deck.

417.1.a. **Main Deck** cards are **Recycled** to the **Main Deck.**

417.1.b. **Runes** are **Recycled** to the **Rune Deck.**

417.1.c. Each player **Recycles** cards to their own **Main Deck** and **Rune Deck** , regardless of which player is instructed to perform the **Recycle** action.

417.2. This is a **Limited Action.**

417.2.a. The player must **Recycle** cards from the specified zones when instructed to do so by game effects or costs.

417.3. When **Recycling** is listed as a **Cost** , the action must be able to be completed for the cost to be paid. _Example:_ Vi, Destructive has the ability "Recycle 1 from your trash: Give me +1 [M] this turn." Each time a player activates the ability, they must recycle 1 card from their trash to pay its cost. If they have no cards in their trash, they can't activate the ability, because they can't pay its cost.

417.4. When **Recycling** is part of an effect, a player must **Recycle** as many cards as possible from the specified zone or zones.

417.5. If 2 or more cards are **Recycled** to the **Main Deck** simultaneously, they are placed on the bottom of that deck in a random order. _Example:_ Garbage Grabber has the ability "Recycle 3 from your trash, [1], [E]: Draw " To pay the cost of activating this ability, its controller chooses 3 cards from their trash and places them on the bottom of their **Main Deck** in a random order.


417.5.a. If 2 or more cards are **Recycled** to the **Rune Deck** simultaneously, they are placed on the bottom of that deck in the order of their owner's choosing.

417.6. This action, when instructed, is sometimes formatted as " **Recycle** X from [Zone]." That means to take X cards of the instructed player's choice from the relevant zone and recycle them. Such an instruction does not target the recycled cards. _Example:_ Dr. Mundo, Expert has the ability "At the start of your Beginning Phase, recycle 3 from your trash." As that ability resolves, its controller recycles 3 cards from their trash. If there are fewer than 3 cards in that player's trash, they recycle as many as they can.

418. **Deal**

418.1. Spells, Units, Abilities, and other game effects may **Deal Damage** to units.

418.1.a. Assigning **Damage** during the Combat Damage Step is not **Dealing Damage,** but will cause **Damage** to be **Dealt** when assignment is complete.

418.1.b. To **Deal Damage** to **Units,** mark the specified amount of **Damage** on the **Unit.**

418.1.c. **Damage** is marked on each unit separately.

418.1.d. **Damage** can be **Dealt** to more than one **Unit** at the same time.

418.1.e. **Valid Damage** is a positive integer amount, greater than or equal to 1 **Damage**.

418.1.e.1. Only **Valid Damage** is **Dealt.** _Example:_ A unit reads “when I take damage, give me +2 [M] this turn.” A spell is played that Prevents the next 3 damage the unit would take. If a player plays Hextech Ray targeting the unit, it will take no damage and its triggered ability will not trigger. If that player had played Void Seeker instead, it would be Dealt 1 and trigger its ability.

418.2. Only **Damage** can be **Dealt.**

418.3. **Dealing Damage** is a **Limited Action.**

418.3.a. Assigning **Damage** causes **Damage** to be dealt outside of being directed to **Deal Damage.** _See_ **_rule 461. Combat_** _for more information._

418.4. **Dealing** can have the intrinsic property of **Bonus Damage.**

418.5. **Bonus Damage** is a property granted to the action of **Dealing** and alters the amount of **Damage** distributed by this action. _See_ **_rule 712. Bonus Damage_** _for more information._

418.6. **Deal** actions can originate from one or more sources.

418.6.a. If a game effect does not specify a source, the game effect describing the **Deal** action is the source. _Example:_ Void Seeker is a spell that reads “Deal 4 to a unit at a battlefield. Draw 1.” The damage that Void Seeker instructs you to deal is dealt by Void Seeker.

418.6.b. If a game effect does specify a source, then that source is what is considered the origin of the **Damage** for this **Deal** action.

418.6.b.1. Units and Spells can be the source of **Damage** for **Deal** actions.

418.6.b.2. Abilities can be the source of **Damage** for **Deal** actions.

418.6.b.2.a. When an Ability is the source of **Damage** for a **Deal** action, it is in addition to the Spell or Unit that created that Ability. _Example:_ Iron Ballista is a gear that says “[E]: Deal 2 to a unit at a battlefield.” This damage is dealt both by a gear and by an ability.

418.6.b.3. When a spell or ability specifies a Unit as the source of the **Damage** for the **Deal** action, it is not in addition to the spell or ability that instructed it. _Example:_ Challenge is a spell that reads “Choose a friendly unit and an enemy unit. They deal damage equal to their Mights to each other.” The damage that Challenge causes to be dealt is dealt by the chosen units, not by Challenge.

418.6.b.4. The controller of the source of a **Deal** action is responsible for that **Deal** action unless the player performing the **Deal** action is otherwise specified. _Example:_ If a player plays Challenge targeting a friendly unit and an enemy unit, the controller of the enemy unit is responsible for the damage dealt by their unit. Any effects that trigger “when you deal damage” that that player controls will trigger.

418.6.c. **Damage Dealt** as a result of being assigned during **Combat** has the **Units** as its source.

418.6.c.1. The **Damage** assigned, and subsequently **Dealt** , to attackers has the defenders as the source and vice versa.

418.7. **Deal** actions can distribute **Damage** as part of combat actions or non-combat actions.

418.8. Some **Deal** actions may be written as “Deal X … for each …” Such actions **Deal** one instance of **Damage.** _Example:_ Riven, Shattered reads in part “When I attack, choose an enemy unit here. Deal 2 to it for each Equipment attached to me.” If Riven has three Equipment attached to her, she will deal one instance of 6 damage, not three instances of 2 damage.

419. **Heal**

419.1. **Damage** being cleared from **Units** is **Healing.**

419.1.a. If **Damage** is cleared for any reason it is considered **Healing.**

419.2. More than one **Unit** can be **Healed** at the same time.

419.3. **Healing** is a **Limited Action.**

419.3.a. Players may only **Heal** units when game effects instruct them to, or at specific points in the turn.

420. **Play**

420.1. A player **Plays** cards by placing them on the chain and queuing them to be finalized. _See_ **_rule 349. Playing Cards_** _for more information on playing cards. See_ **_rule 337. Finalize_** _for more information on finalizing cards._

420.1.a. By default, a player can only **Play** cards from their hand or their Chosen Champion zone.

420.2. This is a **Discretionary Action.**

420.2.a. As long as a player has the resources to pay the costs associated with the card and legal choices to make for their cards, they may **Play** cards.

420.3. Game effects may result in cards being **Played** as part of their resolution.

420.3.a. This treats **Play** as a **Limited Action.**

420.3.b. Treat all steps of **Play** as normal, except as noted by the game effect instructing this **Limited Play Effect.**


420.3.b.1. Such game effects may specify choices or effects such as alternate costs, ignored costs, play locations, targets, or other choices or effects normally made or processed during **Finalization.**

420.3.b.2. Such game effects may specify those choices or effects based on the condition of the board. If they do so, that information is checked on finalization of the resulting **Game Object,** unless it is specified as being checked earlier. _Example:_ Bone Skewer is a spell that reads in part “Choose a battlefield. An opponent reveals their hand. You may choose a unit from it. They play that unit to that battlefield, ignoring any and all costs.” The chosen battlefield isn’t checked on finalization of the resulting game object but when the spell itself is resolving. Example: A spell reads in part “Play a unit from your trash to an enemy occupied battlefield, ignoring its Energy cost.” On finalization, they can choose any enemy occupied battlefield to play the unit to. If no such battlefield exists as the unit is being finalized, it will fail to finalize. Example: Rek’Sai, Swarm Queen is a unit that reads “When I attack, you may reveal the top 2 cards of your Main Deck. You may banish one, then play it. If it is a unit, you may play it here. Recycle the rest.” The attack trigger adds a permission to the normal valid locations for the played unit, that being “here.” The “here” in Rek’Sai’s ability is a referent, whose information is checked when the ability resolves. As such, it will not check on finalization of the unit being played.

420.3.c. If there are no eligible cards to **Play** when instructed to **Play** in this manner, then nothing happens and resolution continues.

420.4. Some **Abilities** trigger when cards are played or otherwise check whether cards have been played.

420.4.a. Any such triggered abilities trigger when the act of playing the card has been _completed_ by the resolution of the card.

420.4.a.1. If a game effect prevents the resolution of the card—for example, because the card was **countered** —abilities that trigger on playing cards will not trigger. _See_ **_rule 426. Counter_** _for more information._

420.4.b. Non-triggered abilities and conditional clauses that check cards being played do so by means of referencing whether said cards have been **Finalized.** _Example:_ A player plays a spell, which is countered by Defy. Any Legion abilities of game objects controlled by that same player will be active. Example: A player plays a spell, which is countered by Defy. If that player plays Battering Ram and has played no other cards that turn, it will cost [4] Energy.

420.5. If an effect refers to a card being played and doesn’t do so by means of checking whether cards were played, it refers to the card being added to the chain and queued for **Finalization,** that is, the **Play Game Action.** _Example:_ Astral Heron is a unit that reads “When you play your first card each turn, if I'm at a battlefield, the next card you play this turn costs [2][A][A] less.” This effect applies a discount to the next card the play game action, discretionary or limited, is performed on.

421. **Move**

421.1. **Moving** is the act of a **Game Object** moving between two **Locations** on **The Board.** _See_ **_rule 447. Movement_** _for more information on movement._

421.2. **Moving** is a **Limited Action.**

421.2.a. Players may only move **Game Objects** when instructed to do so by Game Effects or costs.


421.2.b. The **Standard Move** inherent to **Units** may also cause **Movement.** _See_ **_rule 144._** _for more information on the_ **_Standard Move_**_._

421.3. The **Standard Move** inherent to **Units** is a **Discretionary Action.**

421.3.a. The **Cost** is **Exhausting** one or more **Units.**

421.3.b. The **Effect** is **Moving** those **Units.**

422. **Hide**

422.1. **Hiding** a card is the act of placing a card facedown at a **Battlefield** you control.

422.2. **Hiding** is a **Discretionary Action.**

422.2.a. The **Hidden** keyword allows a player to pay a cost to **Hide** a card any time they have a **Hidden** card in their hand or Champion Zone and meet the prerequisites. _See_ **_rule 811. Hidden_** _for more information._

422.3. Cards that are facedown at **Battlefields** have their gameplay properties and permissions defined by the effect that put them there. _Example:_ Cards that players **Hide** with the **Hidden** keyword can be **Played** for [0] on any subsequent turn as a property of the **Hidden** keyword.

422.4. If a facedown card would change zones or if the game ends, its owner reveals it to all players. _See_ **_rule 128. Privacy_** _for more information._

423. **Discard**

423.1. **Discarding** a card is moving it from a player's hand directly into their trash without activating or executing its normal rules text.

423.1.a. The player who is performing the action chooses which cards to send to their **Trash** , and may use **Private Information** to do so.

423.1.b. “When I am discarded” abilities or other **Triggered Abilities** that trigger on discarding are executed after discarding has occurred.

423.2. **Discarding** is a **Limited Action.**

423.2.a. A player must **Discard** cards when instructed to do so by game effects or costs.

423.3. When **Discarding** is listed as a **Cost** , then the Action must be able to be completed for the cost to be paid. _Example:_ A card has the ability "Discard 2: Deal 2 damage to a unit at a battlefield." To activate the ability, the card's controller must have at least 2 cards in hand and must be able to discard them.

423.4. When **Discarding** is part of an effect, then a player must **Discard** as many cards as possible from their hand. If instructed to discard more cards than they have in their hand, further discard instructions are negated. _Example:_ Undercover Agent has the ability "[Deathknell][>] Discard 2, then draw 2. (When I die, get the effect.)" If Undercover Agent's controller has 2 or more cards in hand, they must discard 2. If they have 1 card in hand, they discard 1, and the rest of the discard instruction is negated. If they have no cards in hand, the entire discard instruction is negated. Regardless of how many cards they discard, they then draw 2.

423.5. This action is formatted as "Discard X."

424. **Stun**

424.1. **Stunning** is the act of selecting one or more **Units** on **the Board** and rendering them **Stunned.**


424.1.a. **Stunned** is a binary state. A **Unit** is **Stunned** or it isn't.

424.1.a.1. A **Stunned Unit** can not be **Stunned** again. _Example:_ Eclipse Herald has the ability "When you stun an enemy unit, ready me and give me +1 [M] this turn." Its controller plays a spell that reads "Stun a unit." They may choose a unit that's already stunned, but if they do, Eclipse Herald will not trigger.

424.1.a.2. **Stunned Units** lose the **Stunned** status during step 3d of the end of turn cleanup.

424.1.b. A **Stunned Unit** does not contribute its might to damage in the combat damage step. _See_ **_rule 467. The Combat Damage Step_** _for more information._

424.1.c. A **Stunned Unit** must still have damage applied to it equal to, or greater than, its full might value to be killed.

424.2. **Stunning** is a **Limited Action.**

424.2.a. Players may only **Stun Units** when directed to by **Game Effects.**

425. **Reveal**

425.1. **Revealing** is the act of presenting a card to _all players_ from a zone that one or more players do not have access to the information of.

425.1.a. **Revealed** is a temporary state and is not a zone.

425.1.a.1. Other cards, including the card being revealed, can reference the act of _being_ **Revealed.**

425.1.a.2. Cards remain in the zone they are being **Revealed** from. _Example:_ If a card is being **Revealed** from the top of a player's **Main Deck** , it is still the top card of that player's **Main Deck.**

425.1.a.3. The state of being **Revealed** lasts for the duration specified by the game effect that applied the state; if there is no duration specified and the state was caused by a Reveal action as instructed by a spell or ability, it lasts until the resolution of that spell or ability finishes.

425.1.b. Unless otherwise described, **Revealed** cards do nothing else beyond become temporarily known information to _all players._

425.2. **Revealing** is a **Limited Action.**

425.2.a. Players may only **Reveal** cards from **Private** or **Secret** zones when instructed to do so by **Game Effects.**

425.2.b. During the course of a game of **Riftbound** , a player may choose to show **Private** information to one or more other players. This does not count as revealing and does not trigger any effects that trigger when cards are revealed.

425.3. This action is formatted as "Reveal cards from [zone]." or “Reveal [Zone].” _Example:_ "Reveal 2 cards from the top of your Main Deck" would be executed by taking the two cards from the top of your Main Deck, and then presenting them to all players to clearly read and understand at the table. Then, when all players have had a chance to understand the revealed information, return them to the top of the Main Deck in the same order.

425.3.a. When the zone is instructed to be **Revealed** without indicating a number of cards, that refers to “All cards currently in the specified zone.” _Example:_ A card reads “Choose an opponent and reveal your hand. That player picks a card in your hand. You may play the rest this turn, ignoring their costs.” When instructed to reveal their hand, that player reveals the cards currently in their hand.

425.3.a.1. The **Revealed** state is applied to those cards. Any further cards added to that zone after the instruction has been executed do not become **Revealed.**

425.4. **Game Effects** can manipulate or modify the cards **Revealed** while they are **Revealed**

425.4.a. While cards are **Revealed** , those cards can be further manipulated, or accessed. They can even have their destination modified for when the **Reveal** ends. _Example:_ "Reveal 2 cards from the top of your Main Deck. Put one into your hand and Recycle the other" would be executed by taking the top two cards from your Main Deck, presenting them to the table, and once every player present has had a chance to understand them you would make the selection of one of them to add to your hand. The one you did not select would then be **Recycled** to the bottom of the **Main Deck.**

426. **Counter**

426.1. **Countering** is the act of negating the execution, activation, or otherwise playing of a card or ability by a player.

426.1.a. A card or ability that is **Countered** does nothing and is cleared from the chain.

426.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.

426.1.b. A card that is **Countered** is not considered to have been played for abilities that trigger on cards being played.

426.1.c. **Countering** does not refund any costs paid to play a card, activate an ability, or trigger an ability.

426.1.c.1. This includes additional costs.

426.2. Countering is a **Limited Action.**

426.2.a. Players may only **Counter** cards and abilities when directed to by **Game Effects.**

426.3. This action is formatted as " **Counter** [a card or ability on the chain]."

427. **Buff**

427.1. **Buffing** is the action of placing a **Buff** counter on a **Unit**. _See_ **_rule 701. Buffs_** _for more information._

427.1.a. A **Buff** is also an object.

427.1.b. To **Buff** a unit, place a **Buff Counter** on it if it does not have one already

427.1.b.1. If the unit already has a **Buff Counter** on it, it does not get another one.

427.1.b.2. Some effects may grant a **Game Object** permission to be **Buffed** multiple times. Such an effect ignores this restriction.

427.1.c. Units with **Buff Counters** can still be chosen for actions that **Buff** units, but will _not_ be **Buffed** as part of the execution. _Example:_ A spell reads "Buff a unit. Then, if it was buffed this way, draw a card." It will place a buff counter on a unit that has no buff counter, and then its controller will draw a card. However, if the player chooses a unit with a buff counter on it already, then the card will not be drawn. Example: A unit reads “When you buff me, ready me.” If that unit is chosen for a game effect that would buff it and it is already buffed, its ability will not trigger.


427.2. **Buffing** is a **Limited Action.**

427.2.a. Players may only **Buff** units when **Game Effects** direct them to do so.

427.3. This action is formatted as " **Buff** [one or more units]." _e.g.,_ "Buff a unit." _e.g.,_ "Buff a friendly unit." _e.g.,_ "Buff two friendly units at the same battlefield."

428. **Banish**

428.1. **Banishing** is the action of placing a card from any other zone into **Banishment.** _See_ **_108.6. Banishment_** _for more information._

428.2. When a card is **Banished** it is placed directly into the **Banishment** zone from its origin.

428.2.a. Banish is not a subset of **Kill.**

428.2.b. Banish is not a subset of **Discard.**

428.3. Cards and effects can refer to cards that were banished _by the same object._

428.3.a. Separate instances of an object or effect banishing cards do not reference other banished cards by objects of the same name or effects originating from cards of the same name. _Example:_ A spell reads "Banish the top card of your Main Deck. When you conquer this turn, draw it." This card effect allows you to draw the banished card from banishment if a condition is met. If more than one of these effects is played, each one triggers separately. Each card will be drawn separately. If the turn player passes the turn without playing the card, the card remains in banishment indefinitely. If the same player plays another copy of the same spell, banishes another card, and satisfies its condition, they could play the new banished card, but not the original banished card. _See_ **_rule 394. Linked Abilities_** _for more information._

428.4. **Banishing** is a **Limited Action.**

428.4.a. Players may only **Banish** cards or permanents when **Game Effects** direct them to do so.

428.5. This action is formatted as "Banish [one or more permanents or cards]." _e.g.,_ "Banish a card from your hand." _e.g.,_ "Banish 2 cards from your trash." _e.g.,_ "Look at the top 2 cards of your Main Deck. Draw one of them and banish the other."

429. **Kill**

429.1. **Killing** is the action of a **Permanent** going to the trash from the board.

429.1.a. This can be **Active** or **Passive.**

429.1.a.1. **Active Kill** is when the action is taken when instructed by a game effect or as a cost for a card or ability.

429.1.a.1.a. This is referred to as a **Kill Instruction.**

429.1.a.1.b. When a unit with a **Deathknell** or other ability that triggers on its own death is to be put in the **Trash** due to a **Kill Instruction** , it first has any such ability added to the chain as a **Pending Item.** Note the unit’s location, attributes, and other relevant information to process those abilities when finalized before completing this **Kill Instruction**. _Example:_ Draven, Audacious reads in part “When I die in combat, choose an opponent. They gain 1 point.” The ability triggers when Draven himself dies, so it will go on the chain first when a kill instruction is performed on Draven, before he is put in the trash.

429.1.a.2. **Passive Kill** is when the action is taken as a result of **Lethal Damage** or as a consequence for any other state.

429.2. When a **permanent** is **killed** it is placed directly in the trash from its place of origin.

429.2.a. It is only considered **Killed** if its origin was any zone on the board.

429.2.b. This is not a subset of **Move.**

429.3. **Killing** is a **Limited Action.**

429.3.a. Players may only **Kill** units when **Game Effects** direct them to do so.

429.4. **Killing** can also be the result of resolving a **Cleanup.**

429.5. **Killing** can be attributed to one or more **Game Objects.**

429.5.a. The Killed **Unit** or **Gear** is said to be **Killed** by that **Game Object.**

429.5.b. A spell or ability that contains a **Kill** instruction is responsible for **Killing** the **Unit** or **Gear.**

429.5.c. When one or more **Units** is killed due to a **Cleanup** , that kill action is attributed to the spell or ability that resolved immediately prior to that **Cleanup** that dealt damage to the **Unit** or **Units**.

429.5.c.1. The player responsible for the deal action is responsible for the kill action.

429.5.c.2. If the **Cleanup** that caused the units to be killed was the **Combat Cleanup,** the sources of the **Combat Damage** are attributed the kill action, and their controller is responsible for the kill action.

429.5.d. **Abilities** originating from **Game Objects** that are attributed **Kill Actions** are attributed in addition to the **Game Object** that created them. _Example:_ There is a spell that says “Do this twice: Deal 3 to a unit.” Immortal Phoenix is a unit that says “When you kill a unit with a spell, you may pay [1][C] to play me from your trash.” A player plays the spell while Immortal Phoenix is in their trash. The “do this” phrasing means that it has a reflexive triggered ability, which places two triggered abilities on the chain. As each of those triggered abilities resolve, it deals damage to the unit chosen for that ability. If one of these abilities deals lethal damage to a unit, both the spell and its ability are considered sources of the damage, and so both the spell and its ability receive attribution for killing the unit. This means that the spell’s controller killed a unit with a spell, so Immortal Phoenix’s ability will trigger.

429.6. This action is formatted as "Kill [one or more permanents]." _e.g.,_ "Kill an enemy unit." _e.g.,_ "Kill this, [2]: Draw 1." _e.g.,_ "Kill all gear."

430. **Add**

430.1. **Adding** is the action of putting resources into a player's **Rune Pool.**

430.2. Triggered and activated abilities that **Add** resources finalize immediately when they are played, even when handling tasks or during the resolution of spells and abilities, and resolve as soon as they are finalized.

430.2.a. **Priority** and **Focus** will not pass from **Add** abilities being finalized or resolving. Any ongoing **Task** or step in the **FEPR** process is paused while they are being finalized and while they are resolving.


430.2.b. Spells that **Add** resources will be finalized and will resolve at the normal timing for spells.

430.3. Activated abilities that **Add** resources and have the **Reaction** tag can be activated at any time that spells or abilities require resources be paid. _Example:_ A player can add Energy and Power through any means before initiating the process of playing a spell. After initiating that process, in the Pay Costs step, they may activate **Add Reactions** to add Energy or Power to pay costs. Example: A player moves two units to a battlefield where their opponent controls a Mageseeker Investigator. Although they have no window of priority, they may activate Add Reactions to pay for the applied cost from Mageseeker Investigator, and those abilities finalize and resolve immediately.

430.4. **Adding** is a **Limited Action.**

430.4.a. Players may only **Add** resources when **Game Effects** direct them to do so.

430.5. This action is formatted as "Add [one or more resources]." _e.g.,_ "Add [2]." means "Add 2 Energy." _e.g.,_ "[E]: Add [Y]." means "Add 1 Power of the Order domain." _e.g.,_ "Add [1][G]." means "Add 1 Energy and 1 Power of the Calm domain."

431. **Channel**

431.1. **Channeling** is the action of taking one or more **Runes** from the top of a player's **Rune Deck** and putting them on the board.

431.2. The **Game Effect** that instructs a player to channel 1 or more runes may specify the conditions or circumstances under which those runes enter the board. _Example:_ A spell reads "Channel 1 rune exhausted." As that spell resolves, its controller puts the top rune of their rune deck onto the board and that rune enters the board exhausted rather than ready.

431.2.a. By default, runes are channeled readied.

431.3. If there aren’t sufficient runes in the **Rune Deck,** channel as many as possible.

431.4. **Channeling** is a **Limited Action.**

431.4.a. A player **Channels** two **Runes** during the **Channel Phase** on their turn.

431.4.b. Players may also **Channel** runes when **Game Effects** direct them to do so.

431.5. This action is formatted as "Channel X rune(s)," optionally followed by conditions or stipulations. _e.g.,_ "Channel 1 rune." _e.g.,_ "When you play me, channel 1 rune exhausted." _e.g.,_ "Channel 2 runes exhausted. If you couldn't channel 2 runes this way, draw 1."

432. **Burn Out**

432.1. **Burning Out** is an action a player must perform if they attempt to move one or more cards from their **Main Deck** to any other zone in excess of the number of cards remaining in their **Main Deck:**

432.1.a. If a player must **Draw** cards in excess to the number of cards in their Main Deck, they will **Draw** as many as possible, perform this action, then **Draw** the remaining amount instructed.

432.1.b. If a player must put one or more cards from their **Main Deck** in any other zone, such as the **Trash** , in excess of the number of cards in their deck they will do so as much as possible, perform this action, and then complete the remaining number required by the instruction.

432.1.c. If an instruction directs a player to look at or reveal cards in excess to the number of cards in a player’s **Main Deck** , that player looks at or **Reveals** as many as possible, but does not **Burn** Out, then proceeds with the rest of the instruction.

432.1.c.1. If there are insufficient cards among the looked at or revealed cards to perform subsequent actions to the revealed or looked at cards, any further instructions are negated. This does not cause a **Burn Out** , even if those instructions would cause those cards to change zones. _Reminder:_ Cards are considered in the zone of origin while being looked at or revealed, in this case the **Main Deck**.

432.2. To **Burn Out** , a player does the following in sequence:

432.2.a. Performs as much of the prescribed action as possible.

432.2.b. Recycles their trash into their Main Deck. _Reminder:_ When multiple cards are **Recycled** to the **Main Deck** at the same time, those cards must be randomized

432.2.c. Chooses an opponent to gain 1 point.

432.2.d. Completes the remainder of the action that caused them to burn out. _Example:_ A player attempts to draw 1 during their Draw Phase while their Main Deck is empty. That player instead recycles their trash into their Main Deck, randomizing it as normal, then chooses an opponent to gain 1 point, and then draws 1.

432.3. A player's Main Deck may remain empty as they **Burn Out** , usually because their trash is also empty. When they attempt to perform the original action again, it will cause another **Burn Out**.

432.3.a. Unless some effect intervenes, this will result in them burning out repeatedly, giving 1 point to an opponent each time, until an opponent passes the Victory Score and wins the game.

432.3.b. Points gained after the first **Burn Out** being processed in sequence cannot be replaced or prevented by any means.

432.3.c. Points gained after the first **Burn Out** being processed in sequence that cause a player to reach or surpass the Victory Score for their game mode will cause that player to win the game if they also have more points than every opponent. _Example:_ If a player has no cards in their deck or their trash and they go to draw 1, they will begin to burn out repeatedly. After the first burn out is processed, any subsequent burnout that brings a player to a number of points greater than the Victory Score and more than any opponent will cause them to win the game.

432.3.c.1. The player wins immediately, without needing to wait for a cleanup to occur.

432.4. **Burning Out** is a **Limited Action.**

432.4.a. Players may only burn out when **Game Effects** direct them to do so.

432.5. **Burning Out** is a **Replacement Effe** banishin **ct.** _See_ **_rule 367. Replacement Effects_** _for more information._

433. **Double**

433.1. **Doubling** is the act of **increasing** a numeric attribute by an amount equal to that attribute’s current value.

433.1.a. This creates an effect that modulates that attribute by that specific amount for the duration specified by the **Game Effect** that instructed the player to perform this action. _Example:_ A unit with 3 base Might and Shield 2 is in combat as a Defender. Since Shield applies, its current Might is 5. A player chooses it as the target for Last Stand, a spell that reads in part “Double a friendly unit's Might this turn.” Its current Might is 5, so it gets +5 Might this turn, for a current Might of 10. After combat, Shield no longer applies, but the +5 Might from Last Stand does, so the unit’s Might is 8.

433.1.b. Some **Game Effects** may also cause **Damage** to be **Doubled;** in this case, those effects are the equivalent to a replacement effect that reads “If I would take damage from a source, I take double that damage from that source instead.” or “If [I/this] would deal damage, [I/this] deal double that damage instead.” The source of the **Damage** in these cases remains the same after **Doubling.**

433.2. **Doubling** is a **Limited Action.**

433.2.a. Players may only Double when **Game Effects** direct them to do so.

434. **Swap**

434.1. **Swapping** is the act of increasing one numeric value and decreasing another numeric value on some number of **Game Objects** such that their values are reversed.

434.1.a. **Swapping** creates two different effects that apply to each attribute. One that **Increases** one value and one that **Decreases** the other. These effects last for the duration specified by the effect that instructed the **Swap.**

434.1.b. To accomplish this, determine the difference between these values and then apply an **Increase** for that amount to the lower value of the two attributes, and a **Decrease** of that amount to the higher value of the two attributes.

434.1.c. If both attributes are the same numeric value, **Swapping** has no effect.

434.1.d. If the attributes being swapped are **Units’** Mights, this effect is the equivalent to giving those units a Might increasing effect and a Might decreasing effect respectively.

434.2. **Swapping** is a **Limited Action.**

434.2.a. Players may only swap when **Game Effects** direct them to do so.

435. **Attach**

435.1. Attaching is the act of linking two cards on the board together to combine their effects in some way. This causes one or more cards to become Attached and at least one card to become a Top-Most Card. See rule 716. Attachment for more information.

435.1.a. Attaching affects two cards at once.

435.1.a.1. One card will be designated as the one being Attached , and thus become Attached. The other will become the Top-Most Card.

435.1.b. This is represented by physically laying the Top-Most card on top of the other or others such that all Effect Texts and Might Bonuses are showing, but nothing else from the card or cards Attached.

435.1.b.1. In the situation where there is more than one card attached to the Top-Most card , they should be stacked in such a way that all Effect Text boxes and Might Bonuses are readable. The order of the Attached cards has no bearing on the application of effects.

435.1.c. The Top-Most card has all Effect Text of all cards Attached to it appended to its Rules Text.

435.1.d. The Top-Most Card has its Might modulated by the Might Bonus of all cards Attached to it.

435.1.e. Attaching one or more cards will cause those cards’ printed Rules Text to become Inactive for as long as they remain Attached. See rule 716. Attachment for more information.


435.1.f. **Attaching** a card to a new **Top-Most Card** will cause it to **Detach** from the card to which it is currently **Attached.**

435.1.g. **Attaching** a card to its current **Top-Most Card** will not have any effect.

435.1.h. **Units** cannot be **Attached** to other cards. _See_ **_rule 140. Units_** _for more information._

435.1.h.1. If a **Unit** would be **Attached** , nothing happens.

435.1.h.2. If a non- **Unit Game Object** that is attached becomes a **Unit** through any means, it detaches as it becomes a **Unit.**

435.1.i. If a **Game Effect** instructs a player to **Attach** a card to its current **Top-Most Card** , nothing additional happens.

435.2. **Attaching** is a Limited Action.

435.2.a. Players may only **Attach** cards when directed to by **Game Effects.**

435.3. **Attaching** cards does not inherently choose or specify a target. However, **Game Effects** that **Attach** cards may do so.

435.4. When a card **Attaches** to a card, its location becomes the same as the new **Top-Most Card.**

435.4.a. This is not a **Move.**

435.5. **Attaching** a card to another card does not modify either card’s state except in making those cards **Attached** and the **Top-Most Card,** and causing the **Attached** card to change locations. _Example:_ An exhausted equipment being attached to a unit does not ready the equipment.

436. **Detach**

436.1. **Detaching** is the act of unlinking two cards that are currently linked through the act of **Attaching**. This causes one to cease being **Attached** , and potentially causes the other to cease being a **Top-Most card.**

436.1.a. **Detaching** affects only cards that are currently **Attached** to another card.

436.1.a.1. Game effects that instruct a player to **Detach** a card that is currently not **Attached** to anything will do nothing.

436.1.b. When one or more cards become **Detached** , they cease to be in the **Attached** state.

436.1.b.1. To represent this, these cards should no longer be placed under the card they were previously placed under as **Top-Most Card.**

436.1.b.2. If the **Top-Most Card** no longer has any cards **Attached** to it after this, it is no longer a **Top-Most Card.**

436.1.c. The card being **Detached** has its **Effect Text** become **Inactive** and its **Rules Text** cease being **Inactive.**

436.1.d. The **Top-Most Card** ceases to have the **Effect Text** of the card being **Detached** appended to its **Rules Text.**

436.1.e. The **Top-Most Card** ceases to have its **Might** modulated by the **Might Bonus** of the card being **Detached.**

436.2. **Detaching** is a **Limited Action.**

436.2.a. **Players** may only **Detach** cards when directed to by **Game Effects.**


436.3. **Detaching** cards does not inherently choose, or specify a target. However, Game Effects that **Detach** cards may.

436.4. When a card **Detaches** from a **Top-Most Card** , its location is the same as the **Top-Most Card** from which it **Detached.**

436.4.a. If the **Detached** card was a **Gear** and this causes it to become present at a **Battlefield** , it will be **Recalled** during the next **Cleanup.** _See_ **_rule 318. Cleanups_** _for more information._

436.4.b. If the **Attached** card was **Detached** because the **Top-Most Card** changed zones from a board zone to a non-board zone, then the location that the **Attached Card** will **Detach** to is the last location the **Top-Most Card** was at before changing from a board zone to a non-board zone.

437. **Predict**

437.1. **Predicting** a card is the act of looking at a single card from the top of the **Main Deck** and choosing whether or not to **Recycle** it.

437.1.a. When more than one card is **Predicted** , the **Predicting** player looks at that many cards and **Recycles** any number of them before putting the rest back on top of their **Main Deck** in any order.

437.2. **Predicting** is a **Limited Action.**

437.2.a. **Players** may only **Predict** cards when instructed to do so by game effects.

437.3. This action, when instructed, is formatted as "Predict X."

437.3.a. If omitted, X is presumed to be 1.

437.4. If a player attempts to **Predict** more cards than are available in their **Main Deck** , they will **Predict** as many as possible instead.

437.4.a. The **Player** will not perform a **Burn Out** as a result of **Predicting** with too few cards in their deck.

438. **Prevent**

438.1. **Preventing** damage is the act of reducing the **Damage** a set of game objects would take.

438.1.a. **Prevent** is an action that interacts with **Damage.**

438.1.a.1. **Prevent** includes any applied **Bonus Damage** when determining the total damage being prevented.

438.1.b. **Prevent** appears in statements that define an amount of damage and the source of the damage it will affect, as well as the timespan it will be relevant for.

438.1.b.1. **Prevent** actions are usually formatted as “ **Prevent** the next X [source] damage that would be dealt to a [unit] this turn.”

438.1.b.1.a. The X is referred to as the Prevent Value.

438.1.b.1.b. X can be “All,” which specifies an infinite amount of damage.

438.1.b.2. **Prevent** will always apply to the next damage that would be dealt to a unit affected by the **Prevent** action.

438.2. When damage is **Prevented** , it is replaced with an event where the source of the damage deals that much damage reduced by the Prevent Value tracked on the **Unit** specifically.


438.2.a. The damage being dealt as a result of **Preventing** can never be less than 0, but can be 0. This is equivalent to not dealing damage.

438.3. When damage is dealt this way, reduce the Prevent Value being tracked on the **Unit** affected by the **Prevent** action by the prevented amount.

438.3.a. If the Prevent Value is 0 or less, then **Prevent** is no longer being tracked on the **Unit** in question, and the effect expires.

438.3.b. The reduced value is the newly tracked Prevent Value.

438.3.c. If the Prevent Value is “All” then it remains “All.”

438.4. Damage dealt to a **Unit** that has that all of that damage **Prevented** is not considered to have been dealt to it at all.

438.5. Damage can still be assigned to **Units** in combat that are affected by **Prevent**. The damage dealt as a result of that assignment will be affected by the **Prevent** action.

438.5.a. Damage can be assigned to a Unit up to a value that would be **Lethal** considering the Prevent Value of all **Prevent Actions** on a **Unit,** following the normal rules for damage assignment. Example: A unit with 2 [M] is being assigned damage in the combat damage step. The unit has “prevent the first 3 damage I would take each combat.” The unit would need to be assigned 5 damage in order to have lethal damage assigned to it.

438.5.b. No amount of damage is ever considered lethal if the Prevent Value is “All.”

438.6. **Prevent** is a **Limited Action.**

438.6.a. **Players** may only **Prevent Damage** when directed to by **Game Effects.**

438.7. **Prevent** is a **Delayed Replacement Effect.** _See_ **_rule 367. Replacement Effects_** _for more information. See_ **_rule 390. Delayed Abilities_** _for more information._

439. **Replace**

439.1. **Replacing** is the act of **Creating** a token in the place of another card or token without playing it while inheriting all effects or statuses of the game object it replaced.

439.1.a. The replacing token is treated as the same **Game Object** as the card or token it replaced for the purposes of **Game Effects** that target or reference that game object. _Example:_ A player with Green Father as their legend conquers Navori Fighting Pit. They choose to place the Green Father conquer effect on the chain after the Navori Fighting Pit conquer effect. When the Green Father trigger resolves, Navori Fighting Pit is replaced with Brush. Although the Navori Fighting Pit has been replaced, the “here” in its triggered ability still can have its information referenced, because the Brush inherited all statuses and conditions. The unit Navori Fighting Pit’s triggered ability has targeted will still be a legal target on resolution.

439.2. **Replacing** is a **Limited Action.**

439.2.a. The player may **Replace** cards and tokens when instructed to do so by other game effects.

439.3. This action, when instructed, is formatted as "Replace [X] with [Y]."

439.3.a. The [X] is the target to be **Replaced.**

439.3.b. The [Y] is the object that will **Replace** the target.


439.3.b.1. This will always specify a Token to create.

439.4. **Replacing** is not a subset of **Banishing.**

439.5. The card or token that is **Replaced** is placed in Banishment.

439.5.a. While it resides in **Banishment,** it is considered to have been **Replaced** and not **Banished.**

439.6. If a token is **Replaced** it will stop existing once it begins its occupancy in **Banishment.**

439.6.a. This does not invalidate the token created, or the act of **Replacement.**

439.7. Tokens that have been **Created** through a **Replace** action can be instructed to be “Swapped back.” This may also appear as “replace [the token] with the [ **Game Object** ] it replaced.”

439.7.a. **Swapping Back** is an extension of the **Replace** action.

439.7.b. To **Swap Back** , the token stops existing and the original card is returned to the space that the token just occupied, inheriting all current effects and statuses.

439.7.b.1. Any card that has been **Replaced** by that token or any tokens it **Replaced** is eligible to swap back in this way.

439.7.c. If there is nothing in **Banishment** to swap back to then this object can never swap back.

440. **Create**

440.1. **Creating** is the act of producing a **Game Object** that previously did not exist in the game.

440.2. Effects that **Create** one or more **Game Objects** will direct where those **Game Objects** must go - the **Game Objects** are **Created** directly to the zones in question.

440.2.a. Prior to being **Created,** these **Game Objects** did not exist outside of the zone they were **Created** to. After being **Created** , they may change zones as appropriate for **Game Objects** of their type.

440.2.b. If a zone is not specified by the effect, the **Game Object** will be created to the appropriate zone for its type.

440.2.b.1. Permanents will be **Created** at any location on the Board that they can be played to.

440.2.b.2. Spells will be **Created** on the Chain.

440.2.b.3. Runes will be **Created** at base.

440.2.b.4. Legends will be **Created** in the Legend Zone.

440.2.b.5. Battlefields will be **Created** in the Battlefield Zone.

440.2.c. The zone a **Game Object** is created to can be specified implicitly by the **Game Action** being performed. _Example:_ “Play a 1 [M] Recruit token” specifies a zone where the token is Created to implicitly, by specifying the token is played and thus created on the chain. Example: “Create a 1 [M] Recruit token” does not specify a zone, so the Recruit token will be created at any location on the board that it can be played to.

440.3. An effect that **Creates** a **Game Object** will specify the state and nature of the **Game Object** created.

440.3.a. If the **Game Object** is a token, it will follow the normal rules for tokens. _See_ **_rule 179. Tokens_** _for more information._

440.3.b. If the effect specifies a **Game Object** is **Created** for a specific duration, it exists while that duration is ongoing, and ceases to exist once that duration ends.

440.3.c. If a Non - Token Game Object is Created from a finite set of choices made by a Linked Ability during deck building, only one of those Game Objects may exist in play at a time. If a player would Create a Game Object that already exists on the board or on the chain, that action is Negated.

440.4. Unless specified otherwise by the Game Effect that Creates a Game Object , any such Game Object is owned by the player who Created it. Control is established as usual for Game Objects of the appropriate type.

440.4.a. A Created permanent, rune, legend, or spell is controlled by its owner as it is Created.

440.4.b. A Created battlefield is uncontrolled as it is Created.

440.5. This action, when instructed, is usually formatted as "Create [X] at [Y]" or “Add [X] to [Y].”

440.6. Creating is a Limited Action.

440.6.a. Players may only Create Game Objects when directed to by Game Effects.

441. **Burn**

441.1. Burning is the act of moving cards from the top of a player’s Main Deck to their trash.

441.1.a. “When you burn” abilities or other Triggered Abilities that trigger on burning are executed after burning has occurred.

441.2. This action is formatted as "Burn X."

441.2.a. X is the number of cards to be Burned.

441.3. Burning is a Limited Action.

441.3.a. A player must Burn cards when instructed to do so by game effects or costs.

441.4. When Burning is part of an effect, then a player must Burn as many cards as possible. If instructed to burn more cards than they have in their main deck, they burn that many cards, burn out and then burn the rest. See rule 432. Burn Out for more information.

442. **Empower**

442.1. **Empowering** is the act of rendering one or more **Game Objects Empowered.**

442.1.a. **Empowered** is a binary state. A **Game Object** is **Empowered** or it isn’t.

442.1.b. An **Empowered Game Object** can not be **Empowered.**

442.1.c. If a **Game Object** is instructed to be **Empowered** when it is already **Empowered** , nothing additional happens.

442.1.c.1. Some effects may grant a **Game Object** permission to be **Empowered** multiple times. Such an effect ignores this restriction. For these **Game Objects, Empowered** is not a binary state but a stacking status.

442.2. **“Empowered”** is a state for **Game Objects** on the board that other game effects and abilities can reference.

442.2.a. When a **Game Object** becomes **Empowered** as a result of the **Empower** game action, that is an event that can similarly be referenced by game effects and abilities.

442.3. **Empowering** is a **Limited Action.**


442.3.a. Players may only **Empower Game Objects** when directed to by **Game Effects.**

443. **Disempower**

443.1. **Disempowering** is the act of removing the **Empowered** status from one or more **Game Objects.**

443.1.a. **Disempowering** affects only cards that are currently **Empowered.**

443.1.a.1. Game effects that instruct a player to **Disempower** a card that is not currently **Empowered** will do nothing.

443.1.b. **Disempowering** a **Game Object** that has multiple **Empowered** statuses will remove one of those statuses.

443.2. **Disempowering** is a **Limited Action.**

443.2.a. Players may only **Disempower Game Objects** when directed to by **Game Effects.**

444. **Skip**

444.1. **Skipping** an event is the act of replacing that event with nothing.

444.1.a. **Skip** is an action that interacts with events and procedures of the turn. Example: A card reads in part “Choose an enemy unit. Skip the next time that unit would move this turn.” This is a replacement effect that replaces the event of a unit moving with nothing. Example: A card reads in part “Skip your Draw phase.” This is a replacement effect that replaces a player’s Draw Phase with nothing. Example: A card reads in part “Choose a player. They skip their next point from conquering this turn.” This is a replacement effect that replaces the 1 point gained when conquering with nothing.

444.1.a.1. An event is the singular moment that results from a Game Action being performed or from a Game Object changing state. _See_ **_rule 367. Replacement Effects_** _for more information._

444.1.a.2. **Procedures of the turn include turns, phases, steps, and substeps.**

444.1.b. **Skip** actions are usually formatted as “Skip [event or procedure of the turn].”

444.2. When an event or procedure of the turn is **Skipped,** it is replaced with nothing. Play proceeds accordingly.

444.2.a. Anything that triggers on the occurrence of the event or procedure of the turn does not trigger.

444.3. **Skip** is a **Limited Action.**

444.3.a. Players may only **Skip** events or procedures of the turn when directed to by **Game Effects.**

444.4. **Skip** is a **Replacement Effect.** _See_ **_rule 367. Replacement Effects_** _for more information._

445. **Pay**

445.1. **Paying** a resource is the act of removing that resource from your **Rune Pool.**

445.1.a. **Pay** is an action that interacts with **Energy** and **Power.**

445.1.b. In order to qualify as a resource to be removed from the **Rune Pool,** the resource must be [1] or greater, or [C] or [A] or greater. Example: [0] is not a resource that can be removed from the Rune Pool. As a cost, it is paid without performing the pay game action. This cannot be declined.

445.2. When a player is instructed to **Pay** a resource, that player may remove that resource from their **Rune Pool** if it exists there. If they choose not to, the instruction is negated.

445.2.a. If the instruction to **Pay** resources is part of paying costs for a card or ability, choosing not to pay those resources will cause the act of playing the card or ability to be undone. _See_ **_rule 358. Check Legality_** _for more information._

445.2.b. If the instruction to **Pay** resources is part of paying any other cost, choosing not to pay those resources will prevent the execution of the associated effect. _See_ **_rule 201. Costs_** _for more information._

445.2.c. Players may activate abilities that **Add** resources with the **Reaction** keyword at any time that they are instructed to **Pay** resources. Those abilities finalize and resolve immediately, ignoring normal restrictions. _See_ **_rule 430. Add_** _for more information._

445.3. **Pay** is a **Limited Action.**

445.3.a. Players may only **Pay** resources when directed to by **Game Effects.**

446. **Copy**

446.1. **Copying** a **Game Object** is the act of adding or replacing some or all of the copyable traits of another **Game Object** with those of the **Copied Game Object.**

446.2. **Copy Effects** are rendered in the Copy Effects layer. _See_ **_rule 475. Layers_** _for more information._

446.3. Some **Game Objects** may be created as a **Copy** of another **Game Object.** This is not a **Copy Effect.** The **Copy** in such a case is rendered with the same copyable traits as those of the **Game Object** it is a **Copy** of. It has no printed traits of its own that are subsequently replaced. _Example:_ Zilean, Time Mage is a unit that reads “Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead.” The additional copy played by Zilean’s replacement effect has no printed traits of its own. Its printed traits are those of the token it is a copy of.

446.4. **Copy** is a **Limited Action.**

446.4.a. Players may only **Copy Game Objects** when directed to by **Game Effects.**

447. (^) **Movement**

448. **Moving** is a **Limited Action.**

448.1. A **Permanent** changing its position from any space on **the Board** to another space on **the Board** is a **Move** , unless it is caused by a corrective **Recall** or an **Attached Permanent** changing locations to or with its Top-Most Card**.** _See_ **_rule 421. Move_** _for more information._

448.2. A card changing game zones does not in itself constitute a **Move.**

448.3. **Moving** is instantaneous.

448.3.a. There is no state for **Permanents** between locations.

448.3.b. **Permanents** are either at their **Origin** before **Moving** or their **Destination** after **Moving.**

448.3.c. **Moving** does not use the **Chain** , nor is it able to be **Reacted** to.


449. **Moving** is defined by the **Origin** and **Destination** of the **Permanent** that is changing locations.

449.1. The **Origin** is where the **Permanent** is starting from.

449.2. The **Destination** is where the **Permanent** is going to.

449.2.a. In **Modes of Play** with more than two players, **Battlefields** with **Staged Combats** or **Combats in Progress** are **Invalid Destinations** for **Moves** of all kinds ( **Standard Moves** or otherwise) by **Units** controlled by **Players** not involved in those **Combats** or who don't already have units at that **Battlefield**.

449.2.b. In **Modes of Play** with teammates, **Battlefields** occupied by a player’s teammates are **Invalid Destinations** for **Moves** of all kinds ( **Standard Moves** or otherwise) by **Units** that player controls.

449.2.c. If an action would _require_ a **Move** that would cause a **Unit** to become present in a **Location** where it cannot move for any reason, such as a **Battlefield** with two players that are **_not_** the controller of the **Unit** performing this **Move** action are in a **Combat** or such a **Combat** is **Staged** , it instead **_Recalls._** _See_ **_rule 456. Recalls_** _for more information._

450. Players may choose to move their **Units** with the **Standard Move.**     _See_ **_rule 144._** _for more information on the_ **_Standard Move._**

451. **Spells** , **Abilities** , or other effects may cause a **Move** to occur.

451.1. The source of the **Move** will provide details on any restrictions on legality for **Destination.**

451.2. **Units** _cannot_ **Move** to a **Battlefield** that already has units from 2 other players present by any means.

452. The **Destination** becomes **Contested** if it is an **Uncontested Battlefield** not controlled by the controller of the     **Unit** or **Units** that moved.

453. **Units** may cause a **Non-Combat Showdown** when they **Move.**     _See_ **_rule 341. Showdowns_** _for more information._

454. **Units** may cause **Combat** when they **Move.**     _See_ **_rule 461. Combat_** _for more information._

455. When a **Move** action is complete, perform a **Cleanup.**

456. Recalls

457. A **Recall** is when a **Permanent** is relocated from anywhere to its **Base** without it being a **Move.**

458. **Recalls** are not **Moves.**

458.1. They do not cause **Triggered Abilities** to trigger that are triggered by **Move** actions.

458.2. A **Recall** causes a **Permanent** to change locations.

458.3. A **Recall** cannot be prevented by actions and **Game Effects** that restrict or block **Movement.**

459. Gear can be **Recalled.**

459.1. When an un-attached non- **Unit Gear** without deploy is created or played at a battlefield, or is at a battlefield for any other reason, it is **Recalled** to its controller's base during the next **Cleanup.** _Example:_ An Equipment is attached to a unit at a battlefield, so the Equipment is present at that battlefield. If the unit dies, the Equipment will be recalled during the next cleanup.

460. Recalls do not affect the state of the **Permanent** being recalled.

460.1. Unless otherwise stated by the source of the **Recall** , Damage and statuses of a permanent will all remain unaffected by a Recall.

461. (^) **Combat**

462. A **Combat** occurs when a **Cleanup** occurs, there are no items on the **Chain** , there is a staged **Combat** at a     **Battlefield,** and no **Showdown** or **Combat** is ongoing at any other **Battlefield.**        _See_ **_rule 318. Cleanups_** _for more information._

462.1. If there is an ongoing Showdown at the Battlefield where the **Combat** is staged, that **Showdown** will become a **Combat Showdown** and a **Combat** will be initiated there.

463. **Combat** is considered **Staged** if there are units controlled by two opposing players at a **Battlefield** but the     **Steps of Combat** have not been initiated.

463.1. If more than one **Battlefield** has **Units** controlled by opposing players at it at the same time, the **Turn Player** decides which **Combat** to resolve first.

463.2. If **Staged Combats** stop being **Staged** before the **Steps of Combat** are initiated, they are not resolved or executed.

463.3. If a **Combat** and **Showdown** are staged at the same **Battlefield** and the turn player initiates the **Showdown** , it will open as a **Combat Showdown.**

464. **Combat** can only occur between **Units** controlled by exactly two players.

464.1. In **Modes of Play** with more than two players, **Battlefields** with **Staged Combats** or **Combats in Progress** are **Invalid Destinations** for **Moves** of all kinds ( **Standard Moves** or otherwise) by **Units** controlled by **Players** not involved in those **Combats** or who don't already have **Units** at that **Battlefield.** _See_ **_rule 449.2.a._** _for more information on_ **_Invalid Destinations._**

464.2. In **Modes of Play** with more than two players, **Battlefields** with **Staged Combats** or **Combats in Progress** are **Invalid** to be chosen as a location to play one or more **Units** by a player not involved in that **Combat** by any means.

464.2.a. If an effect would _require_ a **Unit** be played to a **Battlefield** with a **Staged Combat** or a **Combat in Progress** , where the controller of the played unit is not a participant, instead the **Unit** is played to its controller's **Base.**

464.2.b. Any subsequent reference to "here" in the corresponding effect is reassigned to the Controller's **Base** , where the **Unit** was played. Any further effects that may be invalidated are invalidated as if the effect was mistargeted. _See_ **_rule 355.6. Targeting_** _for more information on_ **_Mistargeting._**

464.3. All choices that would result in a **Combat** occurring between more than two players simultaneously are invalid and ineligible to be completed.

465. (^) **The Steps of Combat**

466. **Step 1: The Combat Showdown Step**

466.1. **Combat** will open in one of two ways: when a **Combat** and **Showdown** are staged at the same **Battlefield** and the turn player initiates the **Showdown** ; or when the turn is in a **Showdown Open State** and a **Combat** is staged at the **Battlefield** where the current **Showdown** is ongoing. _See_ **_rule 318. Cleanups_** _for more information._

466.2. _When Combat opens, it either opens with a Combat Showdown, or the current Showdown becomes a Combat Showdown._

466.2.a. The following **Tasks** become **Outstanding** , in the order described:


466.2.b. 1. Start of combat effects happen now. If the **Combat** opened with a **Combat Showdown,** start of showdown effects happen simultaneously.

466.2.c. 2. Establish who is **Attacker** and who is **Defender.**

466.2.c.1. The **Attacker** is the player whose unit(s) applied the **Contested** status to the **Battlefield.**

466.2.c.1.a. If a showdown opens as part of combat, this player gains Focus as the showdown begins.

466.2.c.1.b. If a showdown was already ongoing when the combat opens, the player who has Focus maintains their Focus.

466.2.c.2. The **Defender** is the player who did not apply the **Contested** status to the **Battlefield.**

466.2.c.3. The attacker and defender gain the **Attacker** or **Defender designation** now, as appropriate. Units at the **Contested Battlefield** controlled by the **Attacker** or **Defender** gain the **Attacker** or **Defender** designation now, as appropriate.

466.2.c.3.a. If a **Unit** controlled by the **Attacker** or **Defender** becomes present at this **Battlefield** after this moment, it will gain the **Attacker** or **Defender** designation during the **Cleanup** phase following the action that caused it to become present, as appropriate for its controller.

466.2.d. 3. Add items to the **Combat Chain** if establishing **Attacker** and **Defender** has caused **Triggered Abilities** to become **Pending.**

466.2.d.1. The **Attacking** player, who has **Focus** , places **Triggered Abilities** on the Chain first, followed by all non- **Defender** players in **Turn Order** , followed by the **Defending Player.**

466.2.e. The **State Closes** if a **Combat Chain** was created.

466.2.e.1. Otherwise the **Combat Showdown** continues, with the **State Open** as normal.

466.2.f. Players proceed with any play on the **Chain** as normal.

467. **Step 2: The Combat Damage Step**

467.1. If both **Attacking** and **Defending** units remain at this battlefield, the following **Tasks** become **Outstanding** , in the specified order:

467.2. 1. When the **Showdown** closes, **Attackers** and **Defenders** resolve **Combat Damage** at the **Battlefield** that was attacked, using their current **Might.**

467.2.a. Sum the **Might** of all **Attacking Units.**

467.2.b. Sum the **Might** of all **Defending Units.**

467.2.c. Starting with the **Attacker** , each player assigns an amount of damage equal to their summed **Might** among the other's **Units.**

467.2.c.1. Assigning **Damage** is not **Dealing Damage.**

467.2.c.1.a. When all **Damage** is assigned, it will be **Dealt** simultaneously. These actions are not synonymous.

467.2.c.2. Abilities or effects may influence the order in which damage is assigned. **Reminder: Lethal Damage is non-zero damage equaling or exceeding the Might of a Unit.**


467.2.c.3. **Units** must have lethal damage assigned to them in full before damage is assigned to a different **Unit.** _Example:_ If a player has 5 damage to distribute among four 3 Might units, they may _not_ choose to assign 2 damage to one of the units and 1 damage to each of the remaining 3. They must assign 3 damage to one, and the remaining 2 to another.

467.2.c.4. **Units** cannot have more damage assigned to them than the minimum required to constitute lethal damage unless no further units remain to have damage assigned to them. _Example:_ If a player has 5 damage to distribute among four 3 Might units and those units each have 1 damage already marked on them, that player may not assign more than 2 damage to any of those units.

467.2.c.4.a. If the damage assigned to a **Unit** is modified to or replaced by an amount of damage larger than the initial value, the assigning player must choose the minimum applied value such that the unit would take lethal damage. _Example:_ A unit with 3 [M] is being assigned damage in the combat damage step. There are other units without damage assigned to them with the same controller. The unit has a delayed replacement effect applied to it that reads “Double all damage that would be dealt to it this turn.” When assigning damage, the assigning player can only choose to assign 1 or 2 damage to this unit—when doing so, the assigned damage is doubled to 2 or 4 damage respectively. The minimum applied value such that the unit would take lethal damage in this way is 4 damage.

467.2.c.5. When assigning damage in this way, passive abilities and replacement effects that would apply to the resulting damage are considered to apply to the assignment instead. _Example:_ A unit with 2 [M] is being assigned damage in the combat damage step. The unit has “prevent the first 3 damage I would take each combat.” The unit would need to be assigned 5 damage in order to have lethal damage assigned to it. Example: The attacking player is assigning their 3 [M] worth of damage to two defending units with 2 [M] each. One of the units has a delayed replacement effect applied to it that reads “Double all damage that would be dealt to it this turn.” The attacking player assigns two damage to the other defending unit, then when assigning damage to the unit with the delayed replacement effect they assign 2 damage to it; 1 damage that doubles to 2 damage as it is assigned to the unit. When that damage is dealt, it doesn’t get doubled again—the doubling is considered to have already happened during damage assignment. Example: The attacking player is assigning their 3 [M] worth of damage to a 2 [M] unit. That unit has a prevent value of two being applied to it, as well as the effect of Lotus Trap, doubling the damage dealt to them. Both of these replacement effects apply to the assignment of damage, in the order of the controller of the 2 [M] unit’s choice. If they choose to order the replacement effects so that the prevent value is applied first, the unit will prevent 2 of the assigned damage, then the last 1 point of damage will be doubled to 2. The unit will have 4 damage assigned to it. When damage is dealt, the unit will take 2 damage. If they choose the other order, the unit will have 6 damage assigned to it, 2 of which will be prevented. When damage is dealt, the unit will take 4 damage.

467.2.c.6. A player must obey all requirements and restrictions on damage assignment if able. Example: A player is assigning damage to the following units: a unit with Tank ("I must be assigned combat damage first."); a unit with Backline ("I must be assigned combat damage last."); and another unit without any abilities. That player must assign combat damage first to the unit with Tank, then to the unit with no abilities, then to the unit with Backline.

467.2.c.7. If multiple **Units** have abilities or effects that require a player to assign them damage with the same priority, that player may assign damage to those units in any order. _Example:_ A player is assigning damage to the following units: two units with Tank ("I must be assigned combat damage first.") and one unit with no abilities. That player chooses one of the units with Tank and assigns combat damage to it. Then they must assign any remaining damage first to the other unit with Tank, then to the unit with no abilities.

467.2.c.8. If a **Unit** has one or more **Abilities** or effects applying to it that demand it be assigned damage in a specific way that is exclusionary, then the assigning player chooses only one of those abilities to apply when assigning damage. _Example:_ Caitlyn, Patrolling with the Backline ability ("I must be assigned combat damage last.") has been given the Tank ability ("I must be assigned combat damage first."). A player is assigning damage to this Caitlyn with Tank and two units with no abilities. That player can’t fulfill both of Caitlyn’s damage requirements, so they may choose to assign damage to Caitlyn first, fulfilling the Tank requirement, or last, fulfilling the Backline requirement. They can’t choose to apply damage to Caitlyn in between the other two units, because that wouldn’t fulfill either requirement.

467.2.c.9. If there is more than one unit in which this situation applies to, each unit is dealt with individually. The assigning player chooses which ability or effect applies, and then resolves the assignment. If this creates a situation where now more than one unit must be assigned with the same priority, those units may be assigned damage in any order as normal within that priority. _Example:_ Two copies of Caitlyn, Patrolling with the Backline ability ("I must be assigned combat damage last.") have been given the Tank ability ("I must be assigned combat damage first."). A player assigning damage to these two Caitlyns and one unit with no abilities could choose to fulfill both Caitlyns’ Tank requirements by assigning them both damage before the other unit.

467.2.c.10. If a unit cannot be dealt damage, then no amount of damage can be considered lethal. Such a unit is exempt from any considerations of mandatory assignment. _Example:_ Kayn, Unleashed says “If I have moved twice this turn, I don't take damage.” While Kayn can’t take damage, it is ignored for the purposes of assigning lethal damage in combat. Example: Counter Strike says “Choose a unit. The next time that unit would be dealt damage this turn, prevent it.” The unit in question has a replacement effect applied to it, but it still can be dealt damage. Thus, it is not exempt from considerations of mandatory assignment.

467.2.d. Deal **Damage** to each unit equal to the amount assigned to it.

467.3. 2. Skip the **FEPR** process and cancel any outstanding tasks. Proceed to the **Resolution Step.**

468. **Step 3: The Resolution Step**

468.1. 1. Perform a **Combat Cleanup.**

468.1.a. Invoke a **Combat Special Cleanup.**


468.1.a.1. Insert “3c. **Heal** all **Units.** ”

468.1.a.2. Insert “3d. Recall **Attackers** present at the **Battlefield** if **Defenders** are still present.” _See_ **_rule 456. Recalls_** _for more information._

468.2. The following **Task** becomes **Outstanding:** _Reminder:_ Resolve any items on the chain from dealing combat damage and the Combat Cleanup and associated FEPR before performing this step.

468.3. 1. Determine Combat Result

468.3.a. A **Player** has won a combat if they received either the attacker or defender designation and are the only **Player** that has units remaining at this battlefield during this step.

468.3.b. A **Player** has lost a combat if they received either the attacker or defender designation and are the only **Player** that does not have any units remaining at this battlefield during this step.

468.3.c. **Units** at this battlefield inherit the same combat result as their controllers.

468.3.d. There is “No Result” if units were recalled during step 3d of the Combat Cleanup, if both **Players** have **units** present during this task, or if neither player has **units** present during this task.

468.3.d.1. If “No Result” was reached, and both players have **units** remaining, stage a **Showdown** and a **Combat** at this battlefield.

468.4. The following **Task** becomes **Outstanding:** _Reminder:_ Resolve any items on the chain from determining combat result and associated FEPR before performing this step.

468.5. 1. If no Showdown or Combat is staged at this location, the player with **Units** remaining here **Establishes Control** if they didn’t already control this Battlefield**.**

468.5.a. Clear the **Contested Status**.

468.5.b. If there are no **Units** remaining here controlled by any player, the **Battlefield** becomes **Uncontrolled.**

468.5.c. Remove all **Hidden** cards from this **Battlefield** that do not share a controller with the **Battlefield**.

468.5.d. **Establishing Control** results in a **Conquer** if that player has not yet scored this **Battlefield** this turn. _See_ **_rule 188. Control_** _for more information on_ **_Control._** _See_ **_rule 471.1._** _for more information on_ **_Conquering._**

468.5.e. This does not have to be the player that applied **Contested** to the **Battlefield.**

468.6. The following **Task** becomes **Outstanding** : _Reminder:_ Resolve any items on the chain from establishing control and associated FEPR before performing this step.

468.7. 1. Combat ends.

468.7.a. Remove Attacker and Defender Designation from all **Units** and **Players**.

468.7.b. At the end of Combat or Combat ends effects take place.

468.7.c. All “this combat” effects expire simultaneously.

469. (^) **Scoring**


470. **Scoring** is the act of a **Player** seizing or maintaining control over **Battlefields** they have not yet **Scored** this     turn.

470.1. **Scoring** is a distinct process from **Gaining Points. Scoring** may result in a player **Gaining Points,** but the two are not intrinsically linked.

470.2. Card text will refer to the process of **Gaining Points** in the following way: “Score X points.” The “score” in this text does not refer to the process of **Scoring.**

470.3. Card text will refer to the process of **Scoring** using the word “score” without referring to some number of points. This does refer to the process of **Scoring.**

471. A player **Scores** in one of two ways:

471.1. **Conquer:** A player gains **Control** of a **Battlefield** they did not yet **Score** this turn.

471.1.a. In **Modes of Play** with teammates, **Battlefields** under the **Control** of a teammate during the scoring step of the **Beginning Phase** of a player’s turn are also disqualified from being **Scored** through **Conquer** by any means by that player’s team.

471.1.b. A player will gain control of a **Battlefield** after establishing **Control.**

471.2. **Hold:** A player maintains **Control** of a **Battlefield** they did not yet **Score** this turn during their **Beginning Phase.**

472. A player may only **Score** , from either method, once per **Battlefield** per turn.

473. When a player **Scores** , two things occur:

473.1. The player **Gains** up to one **Point** , depending on their current score.

473.1.a. The **Final Point** has additional restrictions.

473.1.a.1. Notably, points **Gained** from sources that are not **Conquer** are not beholden to these restrictions.

473.1.b. When a player tries to **Gain** a **Point** through a **Conquer** , and their current **Point Total** is 1 point from the **Victory Score** of the **Mode of Play** or higher, the following occurs:

473.1.b.1. If the player has **Scored** every **Battlefield** this turn, that player **Gains** the **Final Point.** If the player has _not_ **Scored** every **Battlefield** this turn, that player draws a card instead.

473.2. Trigger **Score abilities** at the **Battlefield** that **Scored.**

473.2.a. **Conquer abilities** trigger at a **Battlefield** that was **Conquered.**

473.2.b. **Hold abilities** trigger at a **Battlefield** that was **Held.**

473.2.c. These will only trigger when the **Battlefield** is **Scored;** I.E. These cannot be triggered more than once per turn for a player.

474. When a cleanup occurs and a player has accrued **Points** greater than or equal to the **Victory Score** for their     **Mode of Play,** and if they have more points than every opponent, they **Win the Game**.

475. (^) **Layers**

476. Layers are the mechanism in which **Game Effects** alter the Traits, Intrinsic Abilities, or other properties of     **Game Objects.**

477. Layers are an organizational structure.


477.1. Layers only serve to structure the application and order that **Game Effects** apply to **Game Objects** to maintain consistency.

478. The layers are applied **repeatedly** until **all effects operating on an object have been applied once** and **no**     **changes** have been processed.

478.1. Layers are applied and evaluated continuously. All **Game Objects** have their layers updated in the same instant, but each **Game Object** is treated separately and individually when evaluating layers.

478.1.a. If evaluating a **Game Effect’s** applicability depends on information from one or more other **Game Objects,** that **Game Effect** has an object level **Dependency.** Pause evaluating the layers of the dependent **Game Object** and evaluate the layer effects of those **Game Objects** whose information is referenced. Continue once the applicability of that **Game Effect** has been established or disqualified. _Example:_ A 4 [M] unit reads in part “While I’m [Mighty], I’m a Yeti.” Another unit reads in part “I have all tags of units you control.” When the 4 [M] unit is buffed, the layers for all game objects are evaluated. While evaluating the layers for the second unit, it requires us to pause and evaluate the layers for all other units. When we’re evaluating the layers for the 4 [M] unit, after all is said and done, the unit has the Yeti tag. Once we’ve evaluated all units, we go back to evaluating the second unit, and at that time it has the Yeti tag as well.

478.1.b. If a **Game Object** has an object level dependency with a **Game Object** that itself has an object level dependency with a third **Game Object** and so on, determine the final point of the dependency chain and evaluate the layer effects of that **Game Object** first, continuing up the dependency chain until all **Game Objects** have had their layer effects evaluated.

478.1.c. If a dependency chain loops back around on itself, identify the minimum set of **Game Objects** in the loop and evaluate their layer effects simultaneously, layer by layer. If any of them have **Game Effects** that reference **Game Objects** from outside the set, pause and evaluate those **Game Objects** first before continuing with the set. _Example:_ A 4 [M] unit reads “If there is a [Mighty] enemy unit here, I have +5 [M].” Both players control one of these units at a battlefield during combat. Each one is buffed. A third player plays Siphon Power, which reads “Choose a battlefield. Give friendly units there +1 [M] this turn, and enemy units there -1 [M] this turn, to a minimum of 1 [M].” Both of the units there are given -1 [M]. Because they have effects that reference each other, they have a dependency chain. After evaluating their layers simultaneously, layer by layer, both units will be 4 [M].

478.2. Layers are applied in sequence. Each effect in them is applied as soon as able, and only a single time across all sequences.

478.3. When a sequence of applications completes, recur the process, and evaluate each layer again applying any effects that may now be applicable.

478.4. The removal or disqualification of an effect is separate from the application of the effect, but still can only be applied once. _Example:_ Fiora, Victorious has printed Might 4 and says “While I'm Mighty, I have Deflect, Ganking, and Shield.” If a player places a buff on Fiora, her Might is increased in the Arithmetic layer, after the layer for Ability-Altering Effects. The Ability-Altering Effect layer is then re-checked and the abilities Deflect, Ganking, and Shield applied. Since each effect has been applied once and there are no other effects to apply, Fiora’s characteristics are finalized as 5 Might with Deflect, Ganking, and Shield. While a buffed Fiora, Victorious is in combat as a defender, an additional +1 Might will be applied in the Arithmetic layer, giving her 6 Might and the 3 keywords. Example: A buffed Fiora, Victorious is in combat as a defender when her buff is removed. Reevaluating the layers in sequence, she no longer gains Deflect, Ganking, and Shield during the Ability-Altering Effect layer, so when the Arithmetic layer is evaluated, neither the buff (which is gone) nor Shield (which she no longer has) apply. She goes directly from 6 Might with three keywords to 4 Might with no keywords.


479. Layers are applied in the following order:

479.1. 1. Copy Effects

479.1.a. This layer deals with all copy effects.

479.1.b. When a **Copy** effect is applied to a **Game Object,** the traits specified by the **Copy Effect** replace or are added to the **Copyable Traits** of the **Game Object** being **Copied** as specified by the effect. If no traits are specified by a **Copy Effect,** all traits of the **Game Object** are replaced with those of the **Copied Game Object.** _Example:_ A player triggers Leblanc, Deceiver’s hold effect and plays a Reflection token, making it a copy of Honest Broker. That player then plays Mirror Image, targeting the Reflection token. When the Mirror Image Reflection token is played, it copies all of the copyable traits of the original Reflection token - which are currently those of Honest Broker which it is a copy of. That player will have three units named Honest Broker in play, two of which are token Copies with Temporary.

479.1.b.1. The copyable traits of a **Game Object** are all of the printed—or if a copy effect is applied, copied—traits of that **Game Object.** In the case of a **Token,** they are the traits the token had when it was **Created.** _Example:_ The copyable traits include the printed versions of the following traits: Name, Supertype, Type, Tags, Cost, Domain, Rules Text, Effect Text, Might, Might Bonus, Flavor Text, Art

479.1.c. Copyable traits of a **Game Object** are distinct from the actual traits of that **Game Object,** which may be modified by subsequent applied Layer effects.

479.1.d. Effects for this layer can be identified by the phrase "copy" in the text. _Example:_ Svellsongur is an Equipment that reads in part “As this is attached to a unit, copy that unit's text to this Equipment's effect text for as long as this is attached to it.” This is a copy effect that is applied in this layer.

479.2. 2. Trait-Altering Effects

479.2.a. This layer deals with effects that grant, remove, or replace inherent traits of **Game Objects.** Name Supertype Type Tags Controller Cost Domain Base Might Base Might Bonus

479.2.b. Effects for this layer can be identified by the phrase "become(s)", "give," "is," or "are" in the text. _Example:_ A permanent has the ability "Other friendly units are Yordles." Other friendly units gain the Yordle tag in this layer.

479.3. 3. Ability-Altering Effects

479.3.a. This layer deals with non-Copy effects that grant, remove, or replace the abilities or rules text of **Game Objects**. Keywords Passive Abilities Appending rules text Removing rules text Effect Text

479.3.b. Effects for this layer can be identified by the phrase "become(s)," "give," "lose(s)," "have," "has," "is," or "are" in the text. Example: A permanent has the ability "Other friendly units have [Vision]." Other friendly units gain the Vision keyword in this layer.

479.3.c. **Abilities** of **Effect Text** of **Attached** cards are appended in this layer.

479.4. 4. Arithmetic Effects

479.4.a. This layer deals with the mathematics of increasing and decreasing the numeric values of the traits of **Game Objects.** Might Energy Cost Power Cost

479.4.b. When an arithmetic effect from a source that is not a passive ability has a limitation that applies, it is limited at the time of its application, and is “remembered” at that limited level for the duration of its effect. This process is called “snapshotting.” _Example:_ If an effect gives a unit “-4 [M] to a min of 1 this turn” choosing a unit with 2 [M], then the effect will generate -1 [M] this turn. Example: A unit reads “Units you control here have their Might increased to 5 [M].” This is a passive ability, so it will not snapshot. Example: A spell reads “Increase a friendly unit’s Might to 5 [M].” This effect is applied once, with an unlimited duration. Because it isn’t from a passive ability, it will snapshot.

479.4.c. Players cannot increase a numeric attribute by a negative amount. If an effect would instruct a player to do so, they increase it by 0 instead. Example: A player plays Last Stand, which reads “Double a friendly unit's Might this turn. Give it Temporary.” The player declares a 2 [M] unit as the target during finalization. In reaction to Last Stand, an opponent plays Eclipse targeting the 2 [M] unit. When Last Stand resolves, the unit is -2 [M]. Last Stand instructs its controller to increase the unit’s Might by its current amount, -2, when the double action is performed. This is not possible, so the unit’s Might is increased by 0 instead.

479.4.d. **Might Bonuses** of **Attached** cards are applied in this layer.

479.4.e. This layer applies arithmetic in the following way.

479.4.e.1. 1. Increases

479.4.e.1.a. Positive values, or increases, to Might are applied first.

479.4.e.1.b. If there is a restriction or limitation to this increase and it isn’t from a passive ability, the limitation is “snapshotted” for the duration of the effect.

479.4.e.2. 2. Decreases

479.4.e.2.a. Negative values, or decreases, to Might are applied last.

479.4.e.2.b. If there is a restriction or limitation to this decrease and it isn’t from a passive ability, the limitation is “snapshotted” for the duration of the effect.

479.4.f. Effects for this layer can be identified by the phrase "give,” “swap,” "increase," "decrease," "cost … less," "cost … more," "-X,” or “+X,” in the text. _Example:_ An effect says “I cost [1] less for each card you've played this turn, to a minimum of [1].” The cost is modified in this layer.

480. If more than one effect applies to the same **Game Object** in the **Same Layer** , or to each other in the same     layer, then both effects will apply but their order may be determined by **Dependency.**


480.1. A **Dependency** is established if:

480.1.a. Applying one of the effects alters the existence of the other; or

480.1.b. Applying one of the effects alters the number of objects the other effect can influence; or

480.1.c. Applying one of the effects alters the outcome when applying the other.

481. To determine which effect **Depends on** another, determine which of the prior criteria applies, and then also     which effect’s evaluation is altered by the sequence of applications. That effect is said to **Depend on** the other.        _Example:_ A unit with 4 [M] is under the effects of a passive ability that reads “Units you control here        have their Might increased to 5 [M].” Its controller plays Discipline on the unit, giving it +2 [M]. When        applying Layer alterations, both effects are applied in the same layer. If we apply the passive ability        first, the passive ability will give +1 [M] while the Discipline effect will give +2 [M]. If we apply them in        the other order, the Discipline effect will give +2 [M], and the passive ability will give +0 [M]. The        passive ability is altered by the sequence of applications, so it depends on the Discipline effect.

481.1. If both effects are altered by the application of the other, no **Dependency** can be established. _Example:_ A unit with 4 [M] is under the effects of a passive ability that reads “Units you control here have their Might increased to 5 [M].” Its controller plays a spell that reads “Give a unit +2 [M], to a maximum of 5 [M].” If we apply the passive ability first, the passive ability will apply +1 [M] and the spell effect will apply +0 [M]. If we apply the spell effect first, it will apply +1 [M] while the passive ability applies +0 [M]. Both effects are altered by the sequence of applications, so we can’t establish a dependency.

481.2. To resolve a dependency, the effects within the same layer that created the dependency must be applied such that: 1. Identify which effect **Depends on** the other within the Layer. 2. Apply the effect that is depended on first. 3. Immediately apply the effect that Depends on the first effect next. Example: A unit with 4[M] is under the effects of a passive ability that reads “Units you control here have their Might increased to 5 [M].” Its controller plays Discipline on the unit. As previously established, the passive ability depends on the Discipline effect. We apply the Discipline effect first, giving the unit +2 [M], and then immediately apply the passive ability that depends on it. The unit’s final Might is 6 [M].

482. If more than one effect applies to the same **Game Object** in the same layer but no dependency is established,     then **Timestamp** order is applied to the effects within that layer and sublayer

482.1. When an effect begins applying, it establishes a time for which it is compared against other Game Effects for purposes of resolving Layered effects as its **Timestamp.**

482.1.a. **Timestamps** are not rote values.

482.1.b. **Timestamps** are relative comparisons between effects and when they began applying to the game.

482.1.c. **Timestamps** are not referenced by Game Effects in any way. They are only used to finalize layered effects.

482.2. When **Rules Text** becomes **Inactive** for any reason, it loses its **Timestamp.** When it ceases to be **Inactive,** a new **Timestamp** is established.

482.3. Effects are applied such that the earliest **Timestamp** within each Layer and Sublayer applies first, followed by other Effects in that Layer and Sublayer in chronological order.

483. (^) **Modes of Play**

484. There are multiple methods of playing **Riftbound.**


485. A **Mode of Play** must define several variables for the game.

485.1. **Number of Players** : How many people are playing the game.

485.2. **Formation of Players** : How the players are organized while playing.

485.2.a. This defines if a player is alone or on a team.

485.2.b. This defines the number of opponents.

485.3. **Victory Score:** The point total a player or team must reach to win.

485.3.a. **Victory Scores** can be any positive number.

485.4. **Battlefield Count:** Determines how many **Battlefields** are in play, contributed by players, during play.

485.4.a. This may influence deck building requirements in competitive settings.

485.4.b. This may involve utilizing less **Battlefields** than there are players.

485.5. **Setup:** Any changes to initial setup required for this mode.

485.6. **Format:** Conditions to win or additional rules added over play.

485.7. **First Turn Process:** Adjustments to each player's first turn.

485.8. **Unique Rules**

485.8.a. If any, they will be appended here.

486. Sanctioned Modes

487. 1v1 (Duel)

487.1. 2 Players

487.2. 1v1 1 opponent each No teams

487.3. **Victory Score:** 8

487.4. **Battlefield Count:** 2

487.4.a. Each player provides three (3) **Battlefields** , included in their deck during deck building. Only 1 will be used, chosen during setup.

487.5. **Setup:** Each player randomly selects one (1) of their three (3) **Battlefields**. The other two are removed and will not be used for this game. The selected **Battlefields** are placed simultaneously in **the Battlefield Zone.**

487.6. **Format:** Best of 1. The first player to reach the **Victory Score** in **Points** wins the **Match.**

487.7. **First Turn Process:** The player going second channels an _extra_ Rune from their Rune Deck during their first **Channel Phase** of the game.

488. 1v1 (Match)

488.1. 2 Players

488.2. 1v1 1 opponent each No teams


488.3. **Victory Score:** 8

488.4. **Battlefield Count:** 2

488.4.a. Each player provides three (3) **Battlefields** , included in their deck during deck building. Only 1 will be used, chosen during setup.

488.5. **Setup:** Each player selects one (1) of their three (3) **Battlefields**. The other two are set aside and will not be used for this round of play. The selected **Battlefields** are placed simultaneously in **the Battlefield Zone**. After this game, if a player won, the **Battlefields** that were used are to be removed and not selected again for this **Match**. One of the remaining **Battlefields** that were set aside must be chosen instead.

488.5.a. If no player won a game, the battlefields presented for that game may be reused in a subsequent game.

488.6. **Format:** Best of 3. The first player to reach the **Victory Score** in **Points** wins the game. The winner of that game earns **One Game Win.** Players then reset the game state, remove the **Battlefields** in play from the game, choose new **Battlefields** from those set aside, and play again. The first player to earn **Two Game Wins** wins the match.

488.6.a. This format may be played as best of 5. In such a case, during games 4 and 5 of the match players may present a battlefield that has been removed from the game.

488.6.a.1. Players may only re-use a battlefield in this way if they have already presented each of their battlefields at least once during the match.

488.6.a.2. Players may not present a battlefield more than twice in a match when re-using battlefields in this way.

488.7. **First Turn Process:** The player going second channels an _extra_ Rune from their Rune Deck during their first **Channel Phase** of the game.

489. FFA3 (Skirmish)

489.1. 3 Players

489.2. FFA 2 opponents each No teams

489.3. **Victory Score:** 8

489.4. **Battlefield Count:** 3

489.4.a. Each player provides three (3) Battlefields, included in their deck during deck building. Only 1 will be used, chosen during setup.

489.5. **Setup:** Each player randomly selects one (1) of their three (3) **Battlefields**. The other two are discarded and will not be used for this game. The selected **Battlefields** are placed simultaneously between the three Players before play and will be used for this game.

489.6. **Format:** Best of 1. The first player to reach the **Victory Score** in **Points** wins the **Match.**

489.7. **First Turn Process:** The player going first _does not draw a card_ during their first **Draw Phase** of the game. The player going last channels an _extra_ Rune from their Rune Deck during their first **Channel Phase** of the game.

490. FFA4 (War)

490.1. 4 Players


490.2. FFA 3 opponents each No teams

490.3. **Victory Score:** 8

490.4. **Battlefield Count:** 3

490.4.a. Each player provides three (3) **Battlefields** , included in their deck during deck building.

490.4.b. The player who is taking the first turn removes their **Battlefields.** They will not be used.

490.5. **Setup:** Each player who is not going first randomly selects one (1) of their three (3) **Battlefields**. The other two are removed and will not be used for this game. The selected **Battlefields** are placed simultaneously between the players before play and will be used for this game.

490.6. **Format:** Best of 1. The first player to reach the **Victory Score** in **Points** wins the **Match.**

490.7. **First Turn Process:** The player going first _does not draw a card_ during their first **Draw Phase** of the game. The player going last channels an _extra_ Rune from their Rune Deck during their first **Channel Phase** of the game.

491. 2v2 (Magma Chamber)

491.1. 4 Players

491.2. 2v2 2 opponents each 1 teammate

491.3. **Victory Score:** 11

491.4. **Battlefield Count:** 3

491.4.a. Each player provides three (3) **Battlefields** , included in their deck during deck building.

491.5. **Setup:**

491.5.a. Each player who is not going first randomly selects one (1) of their three (3) **Battlefields**. The other two are removed and will not be used for this game. The selected **Battlefields** are placed simultaneously between the players before play and will be used for this game.

491.5.b. The player who is taking the first turn removes their **Battlefields.** They will not be used.

491.5.c. Turn order alternates teams.

491.5.c.1. The first player will be followed by an opponent, then the first player's teammate, then the first opponent's teammate, and so on.

491.5.c.2. If allies are sitting across from each other, turn order proceeds clockwise as normal.

491.5.c.3. If allies are sitting next to each other, turn order is passed across the table.

491.6. **Format:** Best of 1. The first team to reach the **Victory Score** in **Points** wins the **Match.**

491.6.a. Teammates win or lose together.

491.6.a.1. If one player **Concedes** , then the entire team loses.

491.6.a.2. If one player **Loses,** then the entire team loses.

491.6.a.3. If one player **Wins** , then the entire team wins.


491.7. **First Turn Process:** The player going first _does not draw a card_ during their first **Draw Phase** of the game. The player going last channels an _extra_ Rune from their Rune Deck during their first **Channel Phase** of the game.

491.8. **Unique Rules**

491.8.a. Players may play spells or activate abilities during their **Teammate's Turn.** In order to do so, their **Teammate** will invite them to play a spell or activate an ability using their own **Priority.**

491.8.b. A **Battlefield** can only be **Scored,** via **Conquering** or **Holding,** once per team per turn.

491.8.b.1. **Battlefields** controlled during the **Scoring Step** in the **Beginning Phase** of a player's turn by that player's teammate are **_disqualified from being scored_** by that Team, that turn. _Example:_ A player may not induce their partner to retreat, and then conquer a Battlefield their teammate was controlling.

491.8.c. **Control** is not shared.

491.8.c.1. Players may not **Hide** cards at **Battlefields** controlled by their Teammate.

491.8.c.2. Players may not issue **Standard Movement** to their Teammate's **Units.**

491.8.d. **Points** are shared by a team.

491.8.d.1. Both players on a team have the same number of **Victory Points.**

491.8.d.2. If a player gains or loses points, their team gains or loses those points.

491.8.d.3. If a spell or ability references or checks a player gaining or losing points, that ability checks whether that player’s team gains or loses points.

491.8.e. **Friendly** describes controlled **Game Objects** by a player or their Teammate. _Example:_ "When you play me, ready a _friendly unit_ " could target a player's own Units or their teammate's Units.

491.8.f. Hands are **Private Information.** Players may show their **Private Information** to one or more players at any time during play, including their teammate.

491.8.f.1. **Revealing Cards** is still a game action and cannot be done unless instructed. _See_ **_rule 425. Reveal_** _for more information._

491.8.g. The **Final Point** has an adjustment to the criteria when scoring.

491.8.g.1. When scoring the **Final Point** from **Conquer** during their or a teammate’s turn, a player must **Score** each **Battlefield** in the same turn, _excepting_ any that were occupied by their ally during the scoring step of that turn’s **Beginning Phase**. _See_ **_rule 469. Scoring_** _for more information._

491.8.g.2. No other changes to **Final Point** restrictions.

491.8.h. Teammates may not utilize the same **Champion Legend.**

491.8.i. Teammates may not utilize the same **Battlefields.**
