> **Généré — ne pas éditer à la main.** Source : `RiftboundCoreRules_en_EN.md`, `Last Updated: 2026-07-16`.
> Section `153` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/riftbound/split-rulebook.py src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md --output src/Plugin/Riftbound/document/sections --write`. Vérifier : la même commande avec `--check`.

#### 153. Spells

154. Spell is a card type.
155. A spell can be played during an **Open State** outside of **Showdowns** on its controller's turn.
156. A spell is controlled by the player who played it.
157. A spell creates a game effect according to its instructions and is then placed in the **Trash** of the player who owns it.
158. When a spell is successfully played, a player executes the rules text of the spell. This is called **Resolving** the spell.
158.1. Spells have their rules text executed from top to bottom when they are **Resolved.**
158.2. If a later part of a spell applies a **Replacement Effect** that alters earlier parts of the spell, apply those replacement effects as appropriate. _Example:_ A spell says "Choose a unit. Kill it the next time it takes damage this turn." and "[Legion] — Kill it now instead. _(Get the effect if you've played another card_ _this turn.)_ " If the Legion condition is satisfied, the unit is killed immediately and the instruction to kill it the next time it takes damage is ignored, even if the unit remains on the board somehow. _See_ **_rule 367. Replacement Effects_** _for more information._
158.3. While a spell or ability on the chain is **Resolving** , no other spells or abilities can be finalized on the chain or resolved, including triggered abilities or game effects that would occur as a result of the execution of the spell.
158.3.a. Finish resolving _all effects_ of a spell before addressing any chain items or Tasks the spell may have added or made outstanding through execution.
159. Certain **Keywords** on spells are not executable rules text, but instead intrinsic properties of the spell.
159.1. These determine inherent properties and behaviors of the spell before being played or while on the chain.
159.2. These keywords are:
159.2.a. **Action**
159.2.a.1. This indicates that, in addition to being able to be played during an **Open State** , this spell may _also_ be played during **Open States** during **Showdowns.** _See_ **_rule 806. Action_** _for more information._
159.2.b. **Reaction**
159.2.b.1. Grants all cases and rules of **Action.**
159.2.b.2. In addition to all prior cases, may _also_ be played during **all forms of Closed State.**
159.2.b.3. This will result in this spell resolving before spells and abilities that are already on the chain. _See_ **_rule 813. Reaction_** _for more information._
