# ADR 0129 — Un sort qui s'ordonne de se rejouer pendant qu'il résout : la lecture littérale (A)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : Raulnet (décision du 2026-10-08, posée par la task-193 `#la-question-de-death-from-below`, cadrée par la task-203)
**Task** : `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md`

## Contexte

```
351.2.     Spells create game effects that are executed, then the card is placed in the trash when Played.
359.3.d.   Otherwise, execute the game effect of the spell, from top to bottom of the rules text of the card and
           then place the card in the Trash of the owning player.
359.3.e.6. Instructions that can't be followed, either because of illegal targets or other circumstances, are ignored.
359.3.f.2. Information referenced in an instruction in this way will be checked on execution of the instruction.
419.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
419.3.c.   If there are no eligible cards to Play when instructed to Play in this manner, then nothing happens and
           resolution continues.
```

`Death from Below` (unl-186-219) — « *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this
from your trash for [A].* » — et `Dancing Grenade` (unl-020-219) — « *Deal 2 to a unit. Its controller may play this
spell again for [A]. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt damage this
turn.* » — s'ordonnent de se jouer pendant leur propre résolution. Quand l'instruction s'exécute, la carte est l'item
qui résout, sur la Chain : elle n'est placée au Trash qu'APRÈS son texte (359.3.d, 351.2, 108.2.b). Le règlement
n'écrit aucune règle de rejeu depuis la Chain ni de permission différée ; la question a été posée mot pour mot par la
task-193 avec ses deux lectures.

## Décision

**Lecture A, littérale.** L'instruction est vérifiée à son exécution (359.3.f.2) ; la carte n'est ni au Trash ni dans
une zone d'où l'on joue (419.1.a), rien n'est éligible, rien ne se passe et la résolution continue (419.3.c,
359.3.e.6). Les deux cartes ENTRENT : leur première phrase s'exécute (le Kill, le Deal 2), la seconde est une
**instruction inerte**, compilée et consignée comme telle (`InertInstruction`, `ReplayOnTheChainShape`
`#la-zone-exigee`) — ni offerte, ni mémorisée, ni rejouée. Pour `Dancing Grenade`, la porte de coût « *for [A]. If
they do, …* » est inerte en entier : le prix est celui du jeu, et le compte « *each time this spell has dealt damage
this turn* » (417.4, 713) ne vaudrait jamais que un — il est nommé, pas écrit.

Le code est générique : un `play` sur `self` à la racine d'un `spell_effect` (la carte est sur la Chain), avec ou sans
le « *you may* » qui l'enveloppe, avec ou sans la porte de coût dont il est la première instruction. Aucun schéma :
rien ne se mémorise. La Might que `Death from Below` relit (« *if it HAD* ») est notée avant le Kill sur l'item qui
résout (808.1.d.3, `SubjectNotedMightIs`), la clef de la 1.69 — sous la lecture A, la condition ne garde qu'une
instruction inerte, et la lecture opposée (359.3.e.12 : une unité partie a une Might nulle, donc la condition est
ignorée) mène au même plateau.

<a id="la-lecture-b"></a>
**Lecture B — nommée, non écrite** : l'offre serait une permission rattachée à ce que devient la carte à la FIN de sa
résolution — une fois au Trash, le contrôleur (ou, pour `Dancing Grenade`, le contrôleur de la cible) pourrait la
rejouer aussitôt pour [A], un rejeu différé à la façon des « *then recycle it / banish it* » de la 390.3.a (dont le
texte ne parle pourtant que de sortie de Chain). Son coût : une attente sur l'instance qui survive à la sortie de
Chain (un schéma d'état), son offre au bon siège après `LeaveChain`, une politique CPU pour la décider, et pour
`Dancing Grenade` l'offre au contrôleur de la cible (un autre siège que celui de la résolution), le rejeu par
l'autre contrôleur et le compte des dégâts du sort sur le tour (417.4, 713) porté par l'item.

## Conséquences

- `effects:coverage` classe les deux cartes « exécutables avec une instruction inerte » (la sœur de la ligne des
  déclencheurs inertes) : comptées dans la colonne « avec effet » parce que leur première phrase s'exécute, nommées
  par leur instruction dans une table à part.
- Le journal d'une résolution porte `detail.inert_instruction` quand l'effet résolu en imprime une.
- **Ce qui rouvrirait la question** : une errata de l'une des deux cartes, ou une règle de rejeu depuis la Chain / de
  permission différée dans une révision du règlement — `make rules-diff` la ferait voir (une règle ajoutée sous la
  359.3 ou la 419.3), et la lecture B redeviendrait une task avec son schéma.

## Corps

*(décision orale de Raulnet le 2026-10-08 — « lecture A, littérale » — sur la question posée par la task-193
`#la-question-de-death-from-below` ; aucun texte antérieur à recopier au-delà de cette question, que la task-193
garde mot pour mot.)*

## Origine

`docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#la-question-de-death-from-below`
(la question), `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md` (le cadrage et la
livraison).
