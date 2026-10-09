> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-10-09`.
> Section `160` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

### 160. Runes

161. **Rune** is a **Card Type.**

161.1. A **Rune** is not a **Main Deck** card.

161.1.a. This means, despite remaining on **the Board** until **Recycled** or otherwise removed from the board, it is _not_ a **Permanent.**

161.2. **Runes** are kept in the **Rune Deck.**

161.2.a. Exactly 12 **Rune** cards chosen during Deck Construction. _See_ **_rule 103.3. Rune Deck_** _for more information._

161.2.b. When a **Rune** is **Recycled** it is returned to the **Rune Deck** , not the **Main Deck.** _See_ **_rule 417. Recycle_** _for more information._

162. **Runes** produce the resources needed to pay costs.

163. **Runes** produce **Energy** and **Power.**

163.1. **Energy** is used to pay numeric **Energy costs.**


163.1.a. **Energy** has no Domain.

163.1.b. **Energy** has no type.

163.2. **Power** is used to pay Domain-associated **Power Costs.**

163.2.a. **Power** has a Domain.

163.2.a.1. **Power** 's Domain usually corresponds to the Domain of the **Rune** that produced it.

163.2.b. Some **Power** is **Universal** and can be used to pay for costs of any Domain.

164. **Basic Runes**

164.1. There are six **Basic Runes** , each with a Domain corresponding to its name: Fury Rune Calm Rune Mind Rune Body Rune Chaos Rune Order Rune

164.2. A **Basic Rune** always has the following two **Abilities** :

164.2.a. [Reaction][>] [E]: Add [1].

164.2.b. [Reaction][>] Recycle this: Add [C].

164.2.b.1. The **Power** added this way corresponds to the **Domain** of the **Rune** that is being **Recycled.**

165. Rune Pools

166. The **Rune Pool** is a conceptual collection of a player's available **Energy** and **Power** available to pay **Costs.**

166.1. When a card adds **Energy** or **Power,** it is added to the controlling player's **Rune Pool**.

166.2. Players must add **Energy** and **Power** to their **Rune Pool** in order to be able to spend it to play cards or pay for **Abilities** with costs.

166.3. **Energy** and **Power** do not have a physical marker or tracker, although players may wish to use a physical tracker if they are retaining unspent **Energy** and **Power** over the course of their turn.

167. Every player's **Rune Pool** empties at the start of each player's Main Phase and the end of each player's turn.

167.1. Any unspent **Energy** or **Power** are lost.

168. All **Abilities** that include the action " **Add** " are abilities that are adding **Energy** or **Power** to the **Rune Pool.**     _See_ **_rule 430. Add_** _for more information._
