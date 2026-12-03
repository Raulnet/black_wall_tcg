> **Généré — ne pas éditer à la main.** Source : `RULE_Cyberpunk_TCG_EN_2026.md`, révision `NOV 17, 2026`.
> Chapitre `04` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/cyberpunk/split-rulebook.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --output src/Plugin/CyberpunkTCG/document/sections --write`. Vérifier : la même commande avec `--check`.

## 04 CARD TYPES

##### GENERAL

4.1 The card types in Cyberpunk TCG are Legends, Units, Gears, and Programs.
4.2 A card can be multiple types simultaneously.
4.2.1 Legends on the field are both Units and Legends.

##### LEGENDS

4.3 All 3 of your Legends begin face-down in your Legends area in a random order. See 7 GAME SETUP > Pre-Game Setup.
4.3.1 Once per turn, you may Call a Legend to flip a Legend face-up. See 11.14 Call a Legend.
4.4 A Legend is only valid in the Legends area or field area. All other areas (trash, hand, deck, etc.) are invalid areas.
4.4.1 If a Legend moves to an invalid area, remove it from the game.
4.4.2 If a Legend moves to an invalid area, any effects that trigger from the card entering the area become pending. Remove the Legend from the game before you resolve them. See 5.13 Removed from Game.
4.5 You may play a Legend from the Legends area to the field as a Unit by paying its cost.
4.5.1 A Legend played in this way enters in the same orientation as it was when it left the Legends area.
4.5.2 A Legend played in this way enters with Lag. See 11.3 Lag.
4.5.3 Legends with cost Null ( - ) do not have a cost, and cannot be played to the field. See 3.11 Cost Value.

##### UNITS

4.6 To play a Unit, reveal the card to your Rival, pay its cost, and place it ready in the field area.
4.7 Units enter the field with Lag. See 11.3 Lag.
4.8 You may spend a Unit to declare an attack on a valid attack target. See 9 ATTACK, FIGHT, AND STEAL.

##### GEARS

4.9 Gear cards can be equipped to your Units and Legends to grant them additional power and/or effects.
4.10 To play a Gear, reveal the card to your Rival, pay its cost, and equip it to a friendly Unit or friendly face-up Legend. See 11.9 Equip.
4.10.1 By default, a Gear can be equipped to a friendly Unit or friendly face-up Legend.
4.10.2 You can only equip Gear to a card in the field or Legends area.
4.10.3 There’s no upper limit on the number of Gears equipped to a single Unit.
4.11 Gears have two textboxes, referred to as the “top textbox” and “bottom textbox.”
4.11.1 The top textbox contains effects for the Gear. These effects are relevant when you play the Gear, and generally not relevant after a Gear is equipped.
4.11.2 Effects described in the top textbox apply to the Gear itself, and are not inherited by the Unit or Legend it’s equipped to.

EXAMPLE: A Gear’s top text box contains the reminder text “(Equip to a friendly Unit or face-up Legend.)” You equip this Gear to a friendly Unit. That Gear cannot be equipped to another friendly Unit, nor face-up Legend.

4.11.3 The bottom textbox contains effects inherited by the Unit or Legend the Gear is equipped to. Read the bottom textbox as if it's printed on that Unit or Legend.
4.11.3.1 Effects described in a Gear card’s bottom textbox apply only to the Unit or Legend the Gear is equipped to, not the Gear itself.
4.11.3.2 A Unit or Legend does not inherit Tags or other characteristics from a Gear equipped to it.
4.12 When a Legend or Unit moves to a different area (field, trash, hand, etc.), all of its equipped Gear moves with it.
4.12.1 When a Gear moves with a Unit or Legend to an area other than the field or Legends area, the Gear isn’t equipped to the Unit or Legend in that area.

EXAMPLE: An equipped Unit has the effect “At the end of your turn, return this Unit to its owner's hand.” When you move the Unit to your hand, you also move its equipped Gear to your hand. Once the cards are in your hand, the Gear is no longer equipped to the Unit. So, if you play the Unit from your hand next turn, the Gear does not move with it.

4.12.2 If an equipped Legend moves to an area other than the Field or Legends area, the Gear follows the Legend to the new area. The Gear is no longer equipped in the new area, so it stays there when you remove the Legend from play.
4.12.3 When you bottom-deck an equipped Unit, place the cards at the bottom of your deck in a random order. Randomize them amongst any other cards bottom-decked at the same time. See 11.15 Bottom-deck.

##### PROGRAMS

4.13 Programs provide immediate one-time effects.
4.14 To play a Program, reveal the card to your Rival, pay its cost, resolve its effect(s), and immediately move it to your trash.
4.14.1 When you reveal a played Program, place it on the table to allow your Rival to read and understand its effects before you resolve it.
4.14.2 After you pay a Program’s cost, the card is considered outside of your hand, field, trash, or any other game area until you finish resolving its effects (though it’s not considered “Removed from Play”). After you resolve the program, it enters your trash.
