> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `179` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 179. Tokens

180. **Tokens** are **Game Objects** created by spells and abilities during play.

181. Tokens can be represented by anything. Printed tokens are included in **Riftbound** booster packs, but they are     not required to play a token.

182. A token's **controller** is the controller of the spell or ability that created it, unless the token's type innately     determines control or that spell or ability specifies that a different player is the token's controller.

183. A token's **owner** is the player who controlled the effect that created it.

184. The effect that creates a token may specify the conditions or circumstances under which it enters the board.     These stipulations may alter the usual steps for playing a card if the token is played.

184.1. The effect may state that the token enters ready or exhausted, if that state is contrary to the default for the token's type.

184.2. The effect may restrict the location to which the token may be played.


184.3. The effect may grant temporary abilities or modifications to the token.

185. Tokens are not cards.

185.1. “Token” is an intrinsic category of **Game Objects,** in the same way “card” is.

185.1.a. Token **Game Objects** cannot lose their token nature by any means.

185.1.b. Card **Game Objects** cannot become tokens by any means.

185.2. Tokens have some properties in common with cards.

185.2.a. Tokens can be **played** by their owner if their card type is played, following all the applicable steps for playing a card plus any restrictions or modifications from the effect that created the token. _See_ **_rule 349. Playing Cards_** _for more information._

185.2.b. Token units have a **Might**.

185.2.c. Tokens may have one or more **tags**.

185.2.d. Tokens have a **type**. They follow all rules for their type unless otherwise specified. _Example:_ A token unit is a unit. It enters exhausted, can take the standard move action, deals damage equal to its Might in combat, is destroyed if it takes damage equal to or greater than its might, can be chosen or otherwise affected by spells or abilities that choose or affect units, etc.

185.2.e. Tokens inherit the recycle destination of their type. _Example:_ Token runes will be recycled to the Rune Deck. Token units, gear, and spells will be recycled to the Main Deck. Token battlefields and legends can’t be recycled.

185.3. Tokens differ from cards in some ways.

185.3.a. Tokens do not have **costs**.

185.3.a.1. Although tokens do not have costs, their cost is treated as being 0 for all purposes.

185.3.a.2. Tokens can have costs appended to them via applied Layer effects. _Example:_ Deceiver’s conquer effect creates a 0 [M] Reflection unit token and applies a copy effect to that token. The copy effect will append all copyable traits, including the cost of the unit to be copied. This appends a cost to the Reflection token.

185.3.b. Tokens do not have **domains**.

185.3.b.1. Tokens can have domains appended to them via applied Layer effects. _Example:_ A card reads in part “As you play this, pick a domain. All units and gear are that domain.” If that card is in play, any unit and gear tokens will have the chosen domain appended to them.

186. Tokens are **Created** on the board or the Chain and cannot exist elsewhere.

186.1. If a token is put into any **Non-Board Zone** besides the chain, it ceases to exist immediately after moving to its new zone.

187. The spell or ability that **Creates** a token specifies some of its characteristics. It may have other characteristics,     as listed below.

187.1. A **1 [M] Recruit token** is a domainless unit token with 1 Might and the Recruit tag.

187.2. A **3 [M] Sprite token with Temporary** is a domainless unit token with 3 Might, the Fae tag, and the Temporary keyword. See rule 816. Temporary for more information.

187.3. A **2 [M] Sand Soldier token** is a domainless unit token with 2 Might and the Shurima tag.

187.4. A **3 [M] Mech token** is a domainless unit token with 3 Might and the Mech tag.

187.5. A **Gold gear token** is a domainless gear token with “[Reaction][>] Kill this, [E]: [Add] [A].”

187.6. A **0 [M] Reflection token** is a domainless unit token with 0 Might.

187.7. A **1 [M] Bird token** is a domainless unit token with 1 Might, the Bird tag, and the **Deflect** keyword. _See_ **_rule 809. Deflect_** _for more information._

187.8. A **Brush battlefield token** is a domainless battlefield token with “Bird, Cat, Dog, Poro, and Ivern units here have +1 [M]” and “When you score here, you may replace this with the battlefield it replaced.”

187.9. The **Baron Pit battlefield token** is a domainless battlefield token with “Units can move here from anywhere.”

187.10. A **1 [M] Tentacle token** is a domainless unit token with 1 Might and the Bilgewater tag.

187.11. A **0 [M] Shadow Clone token** is a domainless unit token with 0 Might and “When I attack, you may banish a unit from your trash. If you do, give me [Assault 4] this turn.” _See_ **_rule 807. Assault_** _for more information._

187.12. A **Bomb gear token** is a domainless gear token with “[Deploy]” and “[Deathknell][>] Deal 2 to an enemy unit here and kill all other Bombs you control here.” _See_ **_rule 830. Deploy_** _for more information._
