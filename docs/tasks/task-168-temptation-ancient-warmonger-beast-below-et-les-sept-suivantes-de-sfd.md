# Task 168 — SFD, rangs 129 à 154 : de Temptation à Guards!

**Cadrée le 2026-09-29 (plan 27, cinquième task)**, part au merge de la 167. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : le jeu d'un sort depuis la trash (161, Kai'Sa), la
lecture de la valeur d'un mot-clef (164, Lucian), les remises comptées (164 / 165).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Temptation | 129 | `unsupported_effect` | `move:to:battlefield:chosen` | — |
| Ancient Warmonger | 131 | `unsupported_ability` | `static:target:self` | Teemo Turbo Tempo |
| Beast Below | 132 | `unsupported_effect` | `return:to:hand:owner:foreign_binding` | — |
| Harpoon Squad | 137 | `unsupported_trigger` | `direction:from:location:battlefield` | — |
| Fizz, Trickster | 140 | `unsupported_effect` | `optional:play:spell` | Endless Jinx, Kennen Draft, Kennen Miracle, Zed Lex 1, Zed Look At The Moves |
| Irelia, Graceful (×2) | 141 | `unsupported_ability` | `static:cost_modifier:reduction:choice` | — |
| Sivir, Mercenary (×2) | 143 | `unsupported_ability` | `static:condition:resource_spent:power` | — |
| Switcheroo | 145 | `unsupported_effect` | `swap_values` | Endless Riches Jinx, Kennen Miracle, Teemo Turbo Tempo, Zed Look At The Moves |
| Ezreal, Prodigy (×2) | 149 | `unsupported_ability` | `static:cost_modifier:appliesTo:optional_additional_costs_paid` | — |
| Guards! | 154 | `targeting_effect` | `ready:determiner:self` | Azir Emperor Of The Sands |

Dix textes, treize impressions. **C'est la tranche la plus jouée du Set** : Fizz est dans cinq
listes, Switcheroo dans quatre.

## 1. Temptation — « *Move an enemy unit to a location where there's a unit with the same controller* » (420.1, 449.1, 447.2, 198.1, 355.10.b)

Une cible (l'unité ennemie) et une **destination** restreinte par une relation : un lieu —
battlefield **ou base** (198.1) — où se trouve déjà une unité du même contrôleur que la cible. La
destination est une restriction de Move (449.1, 355.10.b), choisie par le lanceur. Un lieu où la
cible est déjà ne compte pas (un Move change de lieu, 446.1). `[Repeat] [2]` écrit.

## 2. Ancient Warmonger — « *I have [Assault] equal to the number of enemy units here* » (807.1.b, 807.2, 364.2, 477.2.a, 740.1.b)

Un mot-clef **à valeur dérivée** : l'Assault Value est un compte (unités ennemies au lieu de la
source), recalculé à chaque lecture — c'est une passive (364.2), donc **pas** mémorisée (477.3.b ne
vaut que pour une source non passive). La réciproque de Lucian (164) : là on lisait une valeur, ici
on l'écrit. `static:target:self` est refusé depuis la 56 (« portée `self` des passives non
rouverte ») : c'est cette task qui la rouvre, pour une passive qui s'accorde un mot-clef à
elle-même. `[Accelerate]` écrit.

## 3. Beast Below — « *When you play me, return another friendly unit and an enemy unit to their owners' hands* » (383.4.a, 355.9.b, 183, 186.1)

Deux cibles, chacune renvoyée à la main de **son** propriétaire (`foreign_binding` : le renvoi
d'un objet qu'on ne possède pas). Un jeton renvoyé cesse d'exister (186.1). « another » exclut la
source. Les deux renvois sont simultanés (370.1.a.2 : un seul Game Action).

## 4. Harpoon Squad — « *When I move from a battlefield, give me +2 [M] this turn* » (446.1, 447.1, 456.1)

Un déclencheur sur l'**Origine** d'un Move (447.1) : quitter un battlefield, vers la Base ou vers
un autre battlefield. Un Recall ne déclenche pas (456.1). L'émetteur `moved` existe et porte la
destination ; il lui faut l'origine (`direction: from`).

## 5. Fizz, Trickster — « *When you play me, you may play a spell from your trash with Energy cost no more than [3], ignoring its Energy cost. Recycle that spell after you play it* » (419.3, 356.1.b.2, 206, 390.3.a)

La forme de Kai'Sa (161) avec une borne **fixe** : attendue écrite. 390.3.a : « then recycle it »
est une Delayed Replacement — si le sort quittait la Chain après finalisation, il est recyclé au
lieu d'aller à la trash. **Constater d'abord** : si la 161 a fait entrer Fizz, le dossier le dit et
passe ; sinon n'écrire que la différence.

## 6. Irelia, Graceful — « *Your spells that choose me cost [1] or [A] less* » (356.4.a, 356.4.b, 356.4.d, 355.6)

Une remise **au choix du joueur** entre deux composants (1 Énergie ou 1 Power universelle), sur
les sorts amis qui **ciblent** la source (« choose » = cibler, 383.4.b.3). Le Total Cost se calcule
à l'étape 3, après les choix de l'étape 2 : les cibles sont connues. La remise « or » est un choix
de plus dans le calcul du coût — le `PaymentSolver` doit proposer les deux options.

## 7. Sivir, Mercenary — « *If you've spent at least [A][A] this turn, I have +2 [M] and [Ganking]* » (364.3.a, 166, 167, 357.1, 810)

Une passive conditionnée par la **Power dépensée ce tour** — deux au moins, de n'importe quel
domaine. Le registre du tour compte des événements ; la dépense de Power n'y est pas. Elle s'y
inscrit au paiement (357.1), par montant. Le Rune Pool se vide (167) mais le **dépensé** reste un
fait du tour. `[Accelerate]` écrit.

## 8. Switcheroo — « *Swap the Might of two units at the same battlefield this turn* » (433, 433.1.a, 433.1.b, 433.1.c, 477.3)

433 donne la mécanique exacte : la différence des deux Might, un Increase sur la plus basse, un
Decrease sur la plus haute, tous deux de la durée de l'effet. Ce sont deux `modifier` mémorisés
(477.3.b) — **aucun schéma** : `ActiveEffect::$amount` porte déjà un montant. Deux cibles
`colocated` à un battlefield, de n'importe quel camp. `[Hidden]`, `[Action]` écrits.

## 9. Ezreal, Prodigy — « *Optional additional costs you pay cost [1] or [A] less* » (356.4.c, 356.4.c.1, 356.4.f, 356.4.f.1)

L'exemple de la 356.4.c : une remise **de composant**, appliquée au coût additionnel optionnel dès
qu'il est ajouté, avant toute remise du total (356.4.d). Elle vaut pour **tous** les coûts
additionnels optionnels payés par le joueur — Accelerate, Repeat, ceux écrits sur les cartes. Le
« or » est celui d'Irelia (n°6). « When you play me, discard 1, then draw 2 » : à vérifier écrit.

## 10. Guards! — « *Play a 2 [M] Sand Soldier unit token. You may pay [Y] to ready it* » (187.3, 439.2.c, 204.3.b, 415, 355.10.d)

Un jeton créé par le sort, puis un coût dans l'instruction (204.3.b, payé à la résolution) pour le
**préparer**. « it » désigne le jeton que cette résolution vient de créer : ni une cible ni la
source (`determiner:self`, le refus, est une mauvaise lecture). `CreatedToken` porte le jeton ;
`ready` doit savoir le prendre comme liaison. `[Hidden]` écrit.

## Ce qui existe (fichiers)

- `MoveZoneShape.php`, `RiftboundLocationChoice.php`, `PlayDestinations.php` ;
- `Game/Layers/MightKeyword.php`, `PassiveGrant.php`, `ConditionalPassiveShape.php`, `DerivedAmountShape.php` ;
- le handler `return`, `TargetRequirement.php`, `TargetExclusion.php` ;
- `RiftboundTriggerDetector.php`, `TriggerListener.php`, `EmittedEvent` (l'origine d'un Move) ;
- `OptionalPlayShape.php`, `LimitedPlay.php` (161) ;
- `CostModifierShape.php`, `CostResolver.php`, `PaymentSolver.php`, `PaymentOption.php` ;
- `TurnLedger`, `TurnHistoryConditionShape.php`, `RunePoolPayment.php` ;
- `ModifierInstruction.php`, `ModifierOperation.php` ;
- `CreatedToken.php`, `RiftboundResolutionCost.php`, `CostGatedInstruction.php`.

## Tranches

- **T1** — Fizz (n°5, constat), Switcheroo (n°8), Guards! (n°10), Beast Below (n°3).
- **T2** — Temptation (n°1), Harpoon Squad (n°4), Ancient Warmonger (n°2), Sivir (n°7).
- **T3** — les remises « or » : Irelia (n°6), Ezreal (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; **cinq paires** parce que la tranche est
  jouée : Lux/Garen identique attendu, `Teemo Turbo Tempo` / `Voilbear Dragon Storm` (Warmonger,
  Switcheroo), `Endless Jinx` / `Garen` (Fizz), une paire `Zed` et une paire `Kennen` au choix ; 30
  parties, 0 gel ; chaque référence déplacée est **expliquée par la carte** qui la déplace ; `make
  db-e2e`, `make js-e2e-full` si un plateau bouge, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions). Un schéma possible (la Power dépensée au registre du tour, si
`TurnLedger` est stocké — il ne l'est pas aujourd'hui, il est absent de la projection).
