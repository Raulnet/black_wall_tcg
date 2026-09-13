> **Généré — ne pas éditer à la main.** Source : `RULE_Cyberpunk_TCG_EN_2026.md`, révision `SEP 1, 2026`.
> Chapitre `06` du règlement ; le document entier reste la source unique.
> Régénérer : `python3 tools/rules/cyberpunk/split-rulebook.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --output src/Plugin/CyberpunkTCG/document/sections --write`. Vérifier : la même commande avec `--check`.

## 06 GIGS
6.1 1 polyhedral die represents 1 Gig. Gigs are also referred to as “Gig dice” (and variations thereof).
6.1.1 Gig dice are represented by d4, d6, d8, d10, d12, d20. These designations refer both to the number of sides on a die and the highest value a die can reach.
6.1.2 You control the Gigs in your Gig area. They are considered “friendly Gigs”.
6.1.3 You don’t control the Gig dice in your fixer area. They are not considered friendly Gigs.
6.1.4 You can’t target Gig dice in the fixer area to fulfill or resolve effects.

6.2 Whenever you roll a die, you may use any method you want as long as it is timely and meets these requirements:
6.2.1 Your roll method properly randomizes the die faces.
6.2.2 The result is immediately visible when the die stops rolling.
6.2.3 No one touches the rolling die or interferes with its trajectory until it is completely still and shows a definitive result.
6.2.4 The die lands on a definitive result, not cocked between faces.
6.2.5 If your roll breaks any of the above rules, ignore the result and roll it again properly.
6.2.6 When you move a die to the area of play after rolling, you must preserve the value.

6.3 A Gig’s value is the number on its current top face.
6.3.1 A min Gig is any Gig die at its lowest possible value.
6.3.2 A max Gig is any Gig die at its highest possible value.

EXAMPLE: A d4 has four sides with possible values of 1, 2, 3, and 4. If its current value is 4, then it’s a max Gig.

6.3.3 The highest value on a die is always equal to its number of sides, and the lowest value on a die is always 1. This is true even if the specific die represents the number differently.

EXAMPLE: If the faces of your d10 are labelled 0-9, the 0 represents “10” and is considered the highest value, while the 1 is considered the lowest value.

6.4 Adjust a Gig by changing its value.
6.4.1 “Increase” a Gig by adjusting to a higher number.
6.4.2 “Decrease” a Gig by adjusting to a lower number.
6.4.3 “Set” a Gig by adjusting it to a specific value.
6.4.4 You cannot adjust a Gig to a value that isn’t on its face. (i.e. set a d6 to 8). If an effect tells you to do so, the effect fails.
6.4.5 A Gig’s value cannot be adjusted to the value it already has. If an effect tells you to do so, the effect fails.

EXAMPLE: If a Gig is at a min value, it cannot be changed to its min value by an effect. You may choose it for an effect that could adjust it to a min, but nothing would happen.

6.5 A value-pair is 2 dice with the same value in the same Gig area.
6.5.1 A Gig can only count towards a single value-pair at a time.

EXAMPLE: A Unit’s card text reads “Draw 1 for each friendly value-pair of Gigs.” And your Gig area contains three Gig dice with the same value: a d4, d6, and d8. The d4 and d6 may be counted as a value- pair, and then there are no more Gigs to pair with the d8. So, there is exactly one friendly value-pair of Gigs. Draw 1 card.

6.6 To swap a Gig is to choose a friendly Gig die and a rival Gig die, then move the friendly Gig die to the rival Gig area and the rival Gig die to the friendly Gig area at the same time.
6.6.1 The values on both Gigs remain the same throughout the swap, and cannot be adjusted during it.
6.6.2 A swap is not considered stealing, and doesn’t trigger any effects related to stealing.

##### REQUIRED GAME PIECES

6.7 To steal a Gig is to take control of a rival Gig, such that it becomes a friendly Gig.
6.7.1 Whenever a Gig is stolen, there is an “actor” that steals it.
6.7.1.1 When a Unit/Legend attacks to steal a Gig, they are the actor, the one doing the stealing
6.7.1.2 If card text specifies a different actor, the specified actor is the one that steals.
6.7.2 When you or a friendly actor steals one or more Gig(s), follow these steps in order.
6.7.2.1 Choose the rival Gig(s) to steal.
6.7.2.2 Move the Gig(s) to your Gig area.
6.7.2.2.1 When an actor steals multiple Gigs simultaneously, choose the Gigs first, then move them all at the same time.
6.7.2.3 You take control of the Gig(s). They become friendly Gigs.
6.7.3 If a card effect triggers when a Gig is stolen, resolve the effect after the Gig changes control.
6.7.4 If a card effect triggers when a Gig would be stolen, resolve the effect after the Gig is selected, but before the Gig changes control.

EXAMPLE: A Unit’s card text reads “When a rival Unit would steal a Gig, you may discard 1 with cost equal to that Gig's value. If you do, the Gig isn't stolen.” A rival Unit attacks your Gig area to steal 2 Gigs. Your Rival chooses to steal Gigs with values 3 and 10. You discard a card with cost 3, so the rival Unit only steals the value 10 Gig.

6.7.5 A Gig’s value can’t change during stealing. If an effect adjusts the Gig’s value, you must resolve it either before choosing the Gig(s), or after the Gig(s) change control.
