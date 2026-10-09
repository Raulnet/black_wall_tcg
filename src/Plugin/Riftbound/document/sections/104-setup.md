> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `104` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 104. Setup

105. Spaces

106. The **Play Area** is a collection of logical **Zones** that are defined by their behaviors and relationships to **Players.**     These **Zones** are grouped into **The Board** and **Non-Board Zones.**

107. **The Board**

107.1. **Bases**

107.1.a. Each player has their own **Base.**

107.1.b. Each Base is a **Location.** _See_ **_rule 197. Locations_** _for more information._


107.1.c. **Permanents** and **Runes** controlled by a player reside in that player's **Base.**

107.1.c.1. **Permanents** attached to **Permanents** controlled by a player may also be found in that player’s **Base,** regardless of their controller.

107.1.d. **Permanents** and **Runes** in **Bases** are **Public Information.**

107.2. **Battlefield Zone**

107.2.a. The **Battlefield Zone** houses multiple **Battlefields.**

107.2.b. Each **Battlefield** is individually a **Location.** _See_ **_rule 197. Locations_** _for more information._

107.2.c. **Battlefields** and permanents at **Battlefields** are **Public Information.**

107.3. **Facedown Zones**

107.3.a. Each Battlefield is associated with a sub-zone called a **Facedown Zone** , a single logical space that a card can be put facedown in through various **Game Effects.**

107.3.b. Each **Facedown Zone** has a maximum occupancy of one card.

107.3.b.1. The maximum occupancy of a **Facedown Zone** can increase or decrease.

107.3.b.2. If the maximum occupancy of a **Facedown Zone** decreases to a number less than the number of cards currently located there, the controller of that **Facedown Zone** must put a number of cards equal to the difference in the trash from the **Facedown Zone.**

107.3.c. Cards can only be placed in or occupy the **Facedown Zone** if the controller of the card also controls the associated **Battlefield.**

107.3.d. If a player loses **Control** of a **Battlefield** , any cards in the **Facedown Zone** associated with that **Battlefield** are removed during the next **Cleanup.** _See_ **_rule 318. Cleanups_** _for more information. See_ **_rule 422. Hide_** _for more information._

107.3.e. Facedown Zones are not locations.

107.3.f. Facedown Zones are **Public Zones,** though facedown cards located there are **Private.**

107.4. **Legend Zone**

107.4.a. The space for each player's **Champion Legend.**

107.4.b. This is not a location.

107.4.c. The **Champion Legend** here is a **Game Object.** _See_ **_rule 119. Game Objects_** _for more information._

107.4.d. The **Champion Legend** cannot be removed, moved, or displaced from this zone.

107.4.d.1. Some effects may add a legend card or token to the **Legend Zone.** These legends are not **Champion Legends.**

107.4.d.2. Non-Champion legends may be removed from the Legend Zone. They cannot exist in any zone other than the Legend Zone or **Banishment.**

108. **Non-Board Zones**

108.1. **The Chain**


108.1.a. Cards and abilities are placed here as part of the process of being **played.** _See_ **_rule 327. Chains_** _for more information._

108.1.b. Cards and abilities on the **Chain** are **Public Information.**

108.2. **Trashes**

108.2.a. Each player has their own **Trash.**

108.2.b. This space is where cards are placed when they are killed or discarded, when they finish being executed as spells, when they are moved to the trash as an effect, etc.

108.2.c. Cards in each player’s **Trash** are **unordered.** Their sequence does not matter, and they may be reorganized.

108.2.d. Cards in a player's **Trash** are **Public Information.** _See_ **_rule 128. Privacy_** _for more information._

108.3. **Champion Zones**

108.3.a. Each player has their own **Champion Zone.**

108.3.b. The space each player puts their **Chosen Champion** at the start of the game.

108.3.c. The **Chosen Champion** cannot be returned to this zone by normal means.

108.3.c.1. If a **Chosen Champion** is instructed to be returned to this zone, it can only do so if there is not a card already in this zone.

108.3.d. The **Chosen Champion** can be played from here as normal, following the rules of **Playing a Card.** _See_ **_rule 349. Playing Cards_** _for more information._

108.3.e. Cards in a player’s **Champion Zone** are **Public Information.**

108.4. **Main Deck Zones**

108.4.a. Each player has their own **Main Deck Zone.**

108.4.b. The space for the player's **Main Deck.**

108.4.c. Primarily houses the face-down **Main Deck** during gameplay.

108.4.d. The number of cards in a player’s **Main Deck** is **Public Information.**

108.4.e. The order of cards in the **Main Deck** is **Secret Information** during the course of play. _See_ **_rule 128. Privacy_** _for more information._

108.5. **Rune Deck Zones**

108.5.a. Each player has their own **Rune Deck Zone.**

108.5.b. The space for the player's **Rune Deck.**

108.5.c. Primarily houses the face-down runes during gameplay.

108.5.d. The order of runes in the **Rune Deck** is **Secret Information** during the course of play. _See_ **_rule 128. Privacy_** _for more information._

108.6. **Banishments**

108.6.a. Each player has their own **Banishment.**


108.6.b. This space is where cards are placed when they are banished by a spell or effect.

108.6.c. Represents cards that have been removed from play in a more difficult-to-recover way, **_or_** a temporary space to hold cards while effects are being processed.

108.6.d. The cards in the banishment are **unordered.** Their sequence does not matter, and they may be reorganized.

108.6.e. The cards in any player's **Banishment** are Public **Information.** _See_ **_rule 128. Privacy_** _for more information._

108.7. **The Hand**

108.7.a. Each player has their own **Hand.**

108.7.b. This is the zone that cards go to when **Drawn.**

108.7.c. The cards in a player's hand are **Private Information.**

108.7.d. The cards in a player’s hand are **Unordered.** Their sequence does not matter and they may be reorganized.

108.7.e. The number of cards in a player's hand is **Public Information.**

108.7.f. The hand can be targeted as a zone, and cards there can be affected by spells and effects when specified.

109. All **Game Objects** in the collective **Play Areas** are **Public Information.**     _See_ **_rule 119. Game Objects_** _for more information._

109.1. Any player may view, or be provided with the details of the face-up information printed on the cards in the **Play Area.**

109.2. The **State** of all **Game Objects** in the **Play Area** is also **Public Information.** _Examples:_ If a **Unit** is **Buffed** If a **Gear** is **Exhausted** Etc.

110. **Setup Process**

111. Each player separates their **Champion Legend** and places it in the **Legend Zone.**

112. Each player separates their **Chosen Champion** and places it in the **Champion Zone.**

113. Each player sets aside their **Battlefields.**

113.1. Your **Mode of Play** will dictate how these are used and placed into the **Battlefield Zone.** _See_ **_rule 483. Modes of Play_** _for more information._

114. Each player shuffles their **Main** and **Rune Decks** , separately, then places them into their respective Zones.

114.1. The **Main Deck** is placed in the **Main Deck Zone.**

114.2. The **Rune Deck** is placed in the **Rune Deck Zone.**

115. Determine **Turn Order** using any fair random method agreed on by all players.

115.1. **Turn Order** is established as a repeating set of the players.

115.1.a. The **Mode of Play** will specify how to determine a **First Player.**


115.1.b. If not otherwise specified, **Seating** then determines the sequence, play proceeding clockwise from the **First Player.**

115.1.b.1. The **First Player** is the player who becomes the **Turn Player** first.

115.1.c. The **Turn Order** generates a looping queue of turns, starting with the First Player and repeating until the game ends.

115.2. See the selected **Mode of Play** for any adjustments to each player's first turn. _See_ **_rule 483. Modes of Play_** _for more information._

116. Players each draw 4.

117. In turn order, players perform their **Mulligan.**

117.1. A player may choose up to two cards in their hand. They set those cards aside.

117.2. Then, that player draws as many cards as they set aside.

117.3. Finally, that player **Recycles** the cards that were set aside. _See_ **_rule 417. Recycle_** _for more information._

118. Begin play with the **First Player** taking their turn.
