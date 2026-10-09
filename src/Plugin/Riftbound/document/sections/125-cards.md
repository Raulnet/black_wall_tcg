> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `125` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 125. Cards

126. _Riftbound_ games are composed of players playing the cards in their respective decks.


127. **Ownership**

127.1. For gameplay purposes, a card's **Owner** is the player who brought it into the game, either as their **Champion Legend** , one of their **Battlefields** , as part of their **Main Deck** or **Rune Deck,** or **Created** during the process of play. The legal owner of a card doesn't matter during gameplay. _Example:_ Bo didn't bring a deck, so Alice loans him a deck. During the game, Bo is considered the owner of those cards, even though legally they belong to Alice.

128. **Privacy**

128.1. A card will always exist in one of the many **Zones** described during **Setup.**

128.2. A card will have a different level of **Privacy** based on its state or where it resides at a given time.

128.2.a. Unless specified otherwise by the state of the card, a card’s **Privacy** is the same as the zone it is located in.

128.3. **Secret:** This level of Privacy indicates that no player may read or look at the face of the card.

128.4. **Private:** This level of Privacy indicates that only the controller of a card on the board or the owner of a card in any other zone may read or look at the face of the card. _Example:_ Cards in a player's hand are owned by that player. Only that player may read or look at their faces. Example: If a player controls a facedown card at a battlefield, that player and only that player may read or look at that card's face, regardless of who owns that card.

128.5. **Public:** This level of Privacy indicates that any player may read or look at the face of the card.

128.6. A player cannot be compelled to perform an action on cards whose privacy is secret or private if that action specifies a type or quality of card. _Example:_ A card effect reads, “Play a unit from your hand, ignoring its costs.” Although the effect does not say “may”, the player can choose not to perform the action even if they have a unit in their hand, because the effect specifies a card type.

128.6.a. If an effect would compel a player to perform an action on cards whose privacy is secret or private, and if that effect specifies a type or quality of card, the player in question may choose to ignore that instruction. Ignored instructions are deemed impossible.

129. **Back Side**

129.1. The back side of a card is the side with the **Riftbound** logo.

129.2. There is a unique pattern of back side for each of the three categories of card: **Main Deck** cards, **Rune Deck** cards, and **Battlefields** and **Champion Legends.**

129.3. The back side of a card is presented to conceal information for **Private** and **Secret** information cards. For example, cards in the **Main Deck** and cards in hand have their back side presented.

129.4. The term **facedown** is used to describe the state during regular play of having a card's back side presented on the Board. A facedown card’s front side is considered **Private Information.**

130. **Front Side**

130.1. The front side of a card is the opposite of its back.

130.2. This is also referred to as a **front face.**

130.3. This can be identified in situations where the back is not easily discernible by the presence of the **Play Cost** in the upper left corner of the card.

130.4. Cards, when played, are played with their front face presented.


130.5. The term **face up** is used to describe the state during regular play of having a card's front face presented

130.6. Cards are considered to be **Public Information** while in this state, even if obscured by other cards in a pile. _Example:_ The Trash is **Public Information** because all cards there have their front face presented even while stacked.

131. **Cost**

131.1. **Main Deck** cards have a **Cost** , listed in the upper left corner of the front face of the card. _See_ **_rule 165. Rune Pools_** _for more information._

131.2. **Energy** Cost

131.2.a. The numeral listed in the **Cost** element in the upper left corner of the card.

131.3. **Power** cost

131.3.a. The symbols, listed vertically, in the **Cost** element in the upper left corner of the card.

131.3.b. This section may not be present on every card.

132. **Name**

132.1. Each card has a name that identifies it uniquely.

132.2. This is usually located in the middle of the card.

132.3. Cards that are printed in different languages but represent the same card are considered to have the same name for the purposes of deckbuilding and gameplay. _Example:_ Chemtech Enforcer in English and its counterpart in Chinese are considered the same card, despite the **Name** element on the card reading differently.

132.4. Some cards have both a short name and a subtitle. For all purposes, including rules and deckbuilding, such a card’s name is “[Short Name], [Subtitle]”. _Example:_ Kai’Sa, Evolutionary and Kai’Sa, Survivor both have the short name Kai’Sa, but they have different names. You can include 3 of each in your deck under normal deckbuilding rules. If one of them is your Chosen Champion, the other is not.

133. **Category**

133.1. A card can have one or more **Categories** and **Sub-Categories** based on the properties of its front and back sides.

133.2. These **Categories** and **Sub-Categories** dictate the behaviors of the card during play.

133.3. Spells and other effects can refer to categories, sub-categories, supertypes, card types, tags, and other characteristics inclusively or exclusively. _Example:_ A "non-unit card" is any card that is not a unit. Example: A "unit" is any game object that is a unit, regardless of any other categories it belongs to.

133.3.a. When characteristics are referred to in this way, it refers to any **Game Object** with the appropriate characteristic on the board, unless the zone is specified implicitly or explicitly by the effect doing the referring or the nature of the characteristic. _Example:_ A "Yeti" refers to a game object with the Yeti tag on the board. Example: A "spell" refers to a spell on the chain, because spells cannot exist as game objects on the board. Example: A "spell in your trash" refers to a spell card in your trash because the effect specifies the zone in question.

133.4. **Main Deck Cards** begin the game in the **Main Deck** or (in the case of a **Chosen Champion** ) the **Champion Zone.**

133.4.a. **Permanents**

133.4.a.1. An umbrella sub-category encompassing **Main Deck** Game Objects that remain on the board after being played.

133.4.a.2. **Unit** and **Gear** are permanent types.

133.4.b. **Spells**

133.4.b.1. A sub-category encompassing Main Deck cards with the spell type, which do not remain on the board after being played.

133.5. **Rune Deck Cards** begin the game in the **Rune Deck.**

133.5.a. **Runes**

133.5.a.1. A sub-category encompassing cards with the rune type. These are **channeled** rather than played. They remain on the board after being channeled, but they are _not_ permanents, as they are not **Main Deck** cards.

133.6. **Other Cards** are not part of either the **Main** or **Rune Decks** and begin the game in a zone determined by their type.

133.6.a. **Battlefields**

133.6.a.1. A sub-category encompassing cards with the battlefield type. They are not played or channeled. They start the game on the board.

133.6.b. **Legends**

133.6.b.1. A sub-category encompassing cards with the legend type. They are not played or channeled. They start the game in the Legend Zone and cannot typically leave it during play.

133.7. **Supertypes** are **Categories** that may apply to game objects of multiple types. They are listed before a card’s type.

133.7.a. **Champion** is a supertype that applies exclusively to units. It impacts the rules for deckbuilding. _See_ **_rule 103.2.a. Chosen Champion_** _for more information._

133.7.b. **Signature** is a supertype that may apply to game objects of any card type. It impacts the rules for deckbuilding. _See_ **_rule 103.2.d._** _for more information about_ **_Signature cards._**

133.8. **Tags** are **Categories** that may apply to game objects of multiple types. They are listed after a card’s type.

133.8.a. **Tags** have no innate rules meaning, but may be referenced by game rules and card effects.

133.8.b. **Tags** used to link **Legends** , **Champion Units** , and **Signature** cards are known as **Champion Tags.**

134. **Domain**

134.1. Most cards belong to one or more of six **Domains** , identified by one or more symbols in the lower right corner.


134.2. Each Domain has an associated color, a unique symbol, and a shorthand used to represent that symbol in written text.

134.2.a. **Fury** is associated with the color red and represented by a circular symbol with three projecting points. Its shorthand is [R].

134.2.b. **Calm** is associated with the color green and represented by a symbol resembling a leaf. Its shorthand is [G].

134.2.c. **Mind** is associated with the color blue and represented by a symbol resembling a sun and moon. Its shorthand is [B].

134.2.d. **Body** is associated with the color orange and represented by a blocky diamond-shaped symbol. Its shorthand is [O].

134.2.e. **Chaos** is associated with the color purple and represented by a hexagonal symbol with swirls emanating from its center. Its shorthand is [P].

134.2.f. **Order** is associated with the color yellow and represented by an angular winged symbol. Its shorthand is [Y].

135. **Rules Text**

135.1. All cards have a section that describes how they affect the game. This section is known as the **Rules Text** of the card.

135.2. This section may contain:

135.2.a. **Abilities**

135.2.a.1. Abilities are discrete pieces of text that describe what a card may or must do. _See_ **_rule 360. Abilities_** _for more information._

135.2.a.2. They may appear on any card.

135.2.b. **Instructions**

135.2.b.1. Instructions are a type of text that appears on spells and within abilities.

135.2.b.2. They describe actions to be performed by one or more players.

135.2.b.3. Instructions will self-describe when they are to be executed. If there is no timing described, they will execute during resolution. _Example:_ An instruction says “as you play me, kill a unit as an additional cost.” That instruction will execute as the card is being played. If the card is given Repeat and the Repeat cost is paid, this instruction will not execute because the Repeat execution does not happen until resolution of the spell, after this instruction has executed.

135.2.b.4. Instructions can usually be recognized by the way they are written. An instruction is written in the imperative mood, using the base form of a verb and omitting the subject unless necessary.

135.2.b.5. A single instruction is made up of a game action and its complement.

135.2.b.5.a. The complement of a game action is made up of the players or **Game Objects** that perform that game action, that that game action is performed on, the condition under which it is performed, and the duration for its effect to last. Some game actions omit a complement entirely. _Example:_ Void Seeker is made up of two instructions. The first is “deal 4 to a unit at a battlefield.” Here “deal 4” is the game action, while “a unit at a battlefield,” is its complement. The second instruction, “draw 1,” has no complement. Example: Teemo, Strategist’s defend trigger reads “When I defend, choose an enemy unit here and reveal the top 5 cards of your Main Deck. Deal 1 to that unit for each card with Hidden revealed this way, then recycle the revealed cards.” There are four instructions here: “choose an enemy unit here,” “reveal the top 5 cards of your Main Deck,” “deal 1 to that unit for each card with Hidden revealed this way,” and “recycle the revealed cards.”

135.2.b.5.b. If a conditional clause appears in instructions prior to one or more clauses with multiple instructions, that condition applies to all instructions in subsequent clauses in the same sentence. _Example:_ A spell reads in part “If you’ve gained a point this turn, draw 1, then discard 1.” In order for either of the instructions that follow the “If you’ve gained a point this turn,” conditional clause to execute, the condition must be true. Example: Rogue Assassin is a legend that reads in part “[Action][>] [E]: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready it.” The first conditional clause in the activated ability applies to all subsequent instructions in the same sentence. The second conditional clause, “if I’m [Empowered],” only applies to the instruction that immediately follows it.

135.2.b.6. Instructions do not include trigger conditions or the events or actions that a replacement effect defines as being eligible to be replaced. _Example:_ An ability reads “When you play me, draw 1.” The trigger condition for this ability is not an instruction. “Draw 1,” is the only instruction included in the ability. Example: An ability reads “If a unit would die, banish it instead.” The text “If a unit would die,” is not an instruction of the ability. Example: An ability reads “As I’m revealed from your Main Deck, Add [2].” The text “As I’m revealed from your Main Deck,” is not an instruction of the ability.

135.2.b.7. Instructions of a spell or ability may reference actions taken during **Finalization.** They will do so by checking whether “you” performed those game actions. These instructions check whether the game action was performed, not by whom. If another player gains control of the spell or ability after the game action was performed during finalization, it will still be considered true for the purposes of these instructions. _Example:_ Rampage is a spell that reads “As you play this, you may pay [C] as an additional cost.” and “Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friendly unit +2 [Might] this turn. They deal damage equal to their Mights to each other.” If another player gains control of Rampage, although they are not the one who paid the cost, the “if you paid the additional cost,” condition will still be fulfilled. Example: Back Off is a spell that reads in part “If you played this from your hand, draw 1.” On resolution, Back Off checks if it was played from hand. If another player gained control of Back Off, as long as the card was played from hand, the condition will be true and the controller of the spell will draw 1.

135.2.c. **Keywords**


135.2.c.1. Keywords are short words or phrases that represent longer abilities or instructions. _See_ **_rule 800. Keywords_** _for more information._

135.2.c.2. Keywords may or may not have reminder text.

135.2.d. **Reminder Text**

135.2.d.1. Reminder text appears in italics and parentheses.

135.2.d.2. Its purpose is to summarize relevant rules, including keywords and other rules.

135.2.d.3. The presence, absence, or exact wording of reminder text has no effect on game function.

135.2.e. **Symbols**

135.2.e.1. Rules text sometimes contains symbols that express game concepts. Each symbol also has a shorthand used to represent it in written text.

135.2.e.2. The cost of **Exhausting** a **Permanent** is represented by the “exhaust symbol,” which resembles a card turning sideways. Its shorthand is [E]. (Some previous rules information has given its shorthand as [T].)

135.2.e.3. **Might** is represented by the “Might symbol,” which resembles a sword and shield. Its shorthand is [M]. (Some previous rules information has given its shorthand as [S].)

135.2.e.4. **Power** of a specific **Domain** is represented by its domain symbol and the corresponding shorthand. _See_ **_rule 134. Domain_** _for more information._

135.2.e.5. Power of any **Domain** is represented by a swirling rainbow symbol. Its shorthand is [A].

135.2.e.5.a. When required as a cost, [A] can be paid by **Power** of any **Domain**.

135.2.e.5.b. When **Added** to a player’s **Rune Pool,** [A] can be spent to pay a **Power** cost of any **Domain.**

135.2.e.6. Power of a domain corresponding to a card’s own **Domain** is not represented by a symbol, but appears in these rules similarly to other symbols. Its shorthand is [C].

135.2.e.6.a. When a [C] shorthand is printed on a card as reminder text, it assumes that card’s usual **Domain** , but it still means “one Power of this card’s **Domain** .”

135.2.e.6.b. A [C] shorthand on a card with no **Domain** is processed as [A] instead.

135.2.e.6.c. A [C] shorthand on a card with multiple **Domains** is processed as any power of that card’s **Domains.** _Example:_ Defiant Dance is a Calm and Chaos spell. Its cost is [1][C]. The power component of that cost can be paid with either [G] or [P]. Example: Tibbers is a Fury and Chaos Unit. If Tibbers is granted the Accelerate keyword, the power component of the optional additional cost can be paid with either [R] or [P].

135.2.e.7. A keyword associated with an ability is indicated by the [>] symbol.

135.2.e.7.a. This could be a dependent keyword like [Legion][>] or [Level][>], a triggered ability with a keyworded trigger condition like [Deathknell] or it could be a permissive keyword associated with an ability like [Action][>] or [Reaction][>].

135.2.e.7.b. Whatever instruction or ability comes after the [>] is modified by the keyword that comes before the [>]. It will either be inactive, in the case of a dependent keyword; the trigger effect, in the case of a keyword triggered ability; or it will receive the permission granted by the keyword in the case of a permissive keyword.

135.3. Rules text can be blank.

135.4. A card’s printed **Rules Text** is **Inactive** while that card is **Attached** to another card. _See_ **_rule 716. Attachment_** _for more information. See_ **_rule 720. Inactive_** _for more information._

135.4.a. The presence of text, rules, **Keywords** , and other effects can still be referenced and detected by other game effects, even while **Rules Text** is **Inactive.**

135.4.b. Any granted or appended **Rules Text** on a card is still **Active** even if that card is **Attached** to another card.

136. **Effect Text**

136.1. Some cards have a separate section of text below the Rules Text. This is referred to as the Effect Text.

136.2. Effect Text can contain additional Abilities.

136.2.a. Effect Text can be blank.

136.2.b. Effect Text is inactive unless the card with the Effect Text is Attached to another card. See rule 716. Attachment for more information. See rule 720. Inactive for more information.

136.2.c. The abilities in the Effect Text section of a card are appended to the Rules Text of the card to which the card with the Effect Text is Attached.

136.2.d. Effect Text may refer to “this” or to the name of the Attached game object that appended the Effect Text. Doing so refers to the Attached game object and not the Top-Most Card, even if the Top-Most Card shares a name with the Attached game object. Example: Guardian Angel’s effect text reads “If I would die, kill Guardian Angel instead. Heal me, exhaust me, and recall me.” Example: Brutalizer’s effect text reads “If this was attached to me this turn, I have an additional +2 [M].” The “this” in the effect text refers to the attached Brutalizer.

137. **Might Bonus**

137.1. Some cards have a Might Bonus in their lower right corner, expressed as an operator plus an integer.

137.2. A card’s Might Bonus can be +0.

137.3. A card’s Might Bonus modulates the Might of the card to which the card that has the Might Bonus is Attached. See rule 716. Attachment for more information.

137.3.a. The Might Bonus is applied while Attached and stops applying as soon as the card with the Might Bonus is no longer Attached.

137.3.b. If the card to which a card with a Might Bonus is Attached has no Might value, the Might Bonus is ignored.


138. **Flavor Text**

138.1. Flavor text is text that appears at the bottom of some cards to provide aesthetic enjoyment. It conveys no gameplay information. _Example:_ The card Void Seeker features a quote from the character Kai'Sa. It does not have the Kai'Sa tag and has no gameplay connection to the Champion unit Kai'Sa.

138.2. Flavor text is located at the bottom of the section provided for rules text, usually in a shaded bar. It appears in italics.

139. **Illustration**

139.1. Each card has an illustration. It conveys no gameplay information.
