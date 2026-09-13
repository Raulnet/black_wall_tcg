> **Généré — ne pas éditer à la main.** Source : `RULE_Cyberpunk_TCG_EN_2026.md`, révision `SEP 1, 2026`.
> Chapitre `09` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/cyberpunk/split-rulebook.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --output src/Plugin/CyberpunkTCG/document/sections --write`. Vérifier : la même commande avec `--check`.

## 09 ATTACK, FIGHT, AND STEAL

9.1 “Attack” is a game action in which you spend a friendly ready Unit to attack a valid target, which results in the friendly Unit fighting or stealing.
9.2 You may attack as a Main Phase action. See TURN ORDER > Main Phase.

##### DECLARE THE ATTACK
9.3 To attack, you must declare the attack by completing these steps in order.
9.3.1 Choose a friendly ready Unit in the field area that can attack.
9.3.1.1 Lagging Units can’t attack. See Lag.
9.3.2 Choose a valid attack target for that Unit.
9.3.2.1 A spent rival Unit is a valid attack target.
9.3.2.2 A rival Gig area containing one or more Gigs is a valid attack target. (An empty Gig area is not a valid attack target.)
9.3.2.3 Card effects may add to, remove, or restrict a Unit’s valid attack targets.
9.3.2.3.1 An effect that allows a Unit to attack only grants the specific permission described by that effect and does not remove other attack restrictions.
9.3.2.4 If there are no valid targets, you cannot attack.
9.3.3 Spend the friendly Unit.
9.3.4 Communicate the attack and the attack target to your Rival.
9.4 When you declare an attack to your Rival, the game process of “attacking” begins immediately.
9.4.1 While attacking, you are the “attacking player.”
9.4.2 While you’re attacking, your Rival is the “defending player.”
9.4.3 The Unit you spend to attack is the “attacker” or “attacking Unit.” It attacks the selected target.
9.4.4 If your attack target is a Unit, it’s called the “defending Unit,” “defender,” or “opposing Unit.”
9.4.5 If your attack target is the rival Gig area, it’s called the “defending Gig area.”
9.5 When you declare the attack to your Rival, apply effects that last “while attacking” and variations thereof. All effects triggered by attacking or spending the attacker become pending. See EFFECTS > Pending Resolution}.
9.6 After all pending effects are resolved, if the attacker or the defending Unit is no longer in the field area, the attack ends. See ATTACK, FIGHT, AND STEAL > Ending an Attack. Otherwise, the attack continues; proceed to the React Step.

##### REACT STEP
9.7 During the “React Step” of an attack, the defending player has an opportunity to react. They may take as many reactions as they want, in any order they choose.
9.7.1 You may only take reactions during the React Step of an attack, and only if you are the defending player.
9.8 You may Call a Legend as a reaction. See Call a Legend.
9.9 You may activate the effect on a ready Unit as a reaction.
9.9.1 When a Unit uses , it becomes the defending Unit, fully replacing the previous attack target.
9.10 You may activate any effects with the keyword as a reaction. See TERMS > Effect Keywords > QUICK.
9.10.1 If an effect on a Program in your hand has the keyword, you may play that Program as a reaction.
9.11 If a reaction triggers one or more effects, those effects become pending. Both players must resolve all pending effects before the defending player may take another reaction. See EFFECTS > Triggered Effects.
9.12 At any point during the React Step, while not taking a reaction and while there are no effects pending resolution, the defending player may choose to end the React Step.
9.13 If at any point the attacker or the defending Unit is no longer in the field area, the attack ends. See ATTACK, FIGHT, AND STEAL > Ending an Attack.

##### FIGHT STEP

9.14 When the React Step ends, the attack continues. If the attack target is a Unit, proceed to the Fight Step. If the attack target is a Gig area, proceed to the Steal Step.
9.15 The Fight Step only happens if the attack target is a Unit. If the attack target is a Gig Area, the Steal Step happens instead.
9.16 During the “Fight Step” of an attack, the attacking Unit and the defending Unit fight.
9.16.1 At the start of the Fight Step, apply effects that last “while fighting” and variations thereof.
9.17 A “fight” is a game process in which two opposing Units compare power to determine at least one loser and potentially one winner.
9.17.1 A Unit wins a fight when it has a higher power than the opposing Unit.
9.17.1.1 When a Unit wins a fight, the opposing Unit always loses, regardless of power.
9.17.2 A Unit loses a fight when it has equal or lower power than the opposing Unit.
9.17.3 If both Units in a fight have the same power, neither Unit wins and both Units lose the fight.
9.17.4 If a card effect says that a Unit wins or loses a fight, it supersedes any win or loss status determined by power comparison.
9.18 When you determine the loser(s), any effects triggered by the fight (i.e. “when this Unit fights,” “when this Unit loses a fight,” etc.) become pending. Both players must resolve all pending effects before they may defeat the loser(s).
9.19 After resolving all effects triggered by the fight, resolve the fight’s result.
9.19.1 When a Unit loses a fight, the opposing Unit defeats it as a result.
9.19.1.1 When a Unit is defeated, its owner moves it to their trash.
9.19.2 A Unit with 0 power cannot defeat a Unit as the result of a fight.
9.19.3 If an effect prevents a Unit from being defeated in a fight, it is still a loser that has lost the fight, it only ignores the resulting defeat.

##### STEAL STEP

9.20 After resolving all effects triggered by the fight’s result, the Fight Step and the attack ends. See ATTACK, FIGHT, AND STEAL > Ending an Attack.
9.21 The Steal Step only happens if the attack target is a Gig area. If the attack target is a Unit, the Fight Step happens instead.
9.22 If the attacked Gig area has no Gigs in it when the Steal Step begins, no Gigs can be or are stolen.

##### ENDING AN ATTACK

9.23 During the “Steal Step” of an attack, the attacker attempts to steal one or more Gig dice from the defending Gig area.
9.23.1 At the start of the Steal Step, before choosing which Gigs are stolen, apply effects that last “while stealing” and variations thereof. Apply any other effects that modify, prevent, or restrict the attacker’s power or ability to steal.
9.23.2 The number of Gigs an attacker steals is based on its power.
9.23.2.1 If the attacking Unit has 0 power, it steals 0 Gigs.
9.23.2.2 If the attacking Unit has 1 or more power, it steals X Gigs (rounded down) according to this formula, where P = the attacking Unit’s power.

X = (P / 10) + 1)

EXAMPLE: A Unit with 1 to 9 power steals 1 Gig. A Unit with 10 to 19 power steals 2 Gigs. Continue this pattern for higher power values.

9.23.3 The attacking player chooses which Gigs the attacker will steal from the attacked Gig area.
9.23.3.1 An attacking player may choose to steal any Gig in the defending Gig area, regardless of its value.
9.23.3.2 If the attacker will steal multiple Gigs, the attacking player chooses the Gigs one at a time.
9.23.3.3 If the attacker steals more Gigs than are in the attacked Gig area, choose as many Gigs as possible to steal.
9.23.4 After all Gigs are chosen, apply any effects that prevent or restrict one or more of those Gigs from being stolen.
9.23.5 After all Gigs are chosen and prevention effects are applied, the attacker steals the Gig(s).
9.23.5.1 To steal the Gig(s), move all chosen Gigs from the defending Gig area to the attacking Gig area at the same time.
9.23.5.2 Multiple Gigs are stolen at the same time, each stolen Gig is considered a separate stolen Gig.
9.23.6 Effects that trigger when a Gig is stolen become pending after a stolen Gig is moved.
9.24 Resolve all pending effects. See EFFECTS > Pending Resolution.
9.25 After all pending effects from the Steal Step are resolved, the attack ends. See Ending an Attack.
9.26 An attack ends if any of the following are true:
9.26.1 The attacking Unit is no longer in the field area.
9.26.2 The attack target is no longer in the area it was attacked in.
9.26.3 The attack target is no longer a legal attack target for the attacking Unit.
9.26.4 An effect has ended the attack.
9.27 An attack can end before reaching the React Step, Fight Step or Steal Step.
9.27.1 If an attack ends before reaching the React Step, Fight Step or Steal Step, no fight happens and no Gigs are stolen.
9.27.2 If an attack ends while an effect or pending effect is resolving, finish resolving that effect or pending effect.
9.28 When an attack ends, resolve any pending effects that are already pending for the current timing window.
9.29 After an attack ends and all effects and pending effects for the current timing window have resolved, remove effects that last “while attacking,” “while stealing,” “while fighting” and variations thereof. The turn player’s Main Phase continues.
