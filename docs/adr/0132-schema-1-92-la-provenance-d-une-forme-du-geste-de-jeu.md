# ADR 0132 — Schéma 1.92 — la provenance d'une forme du geste de jeu

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-206 (plan 31, regroupement n°5 de la 201), sans ⚖️ — la 356.2.b.1 dit qu'un coût
optionnel peut venir « *of another card* », la 356.1.a qu'un coût peut remplacer l'imprimé ; un seul numéro de
schéma d'état pour la task.
**Task** : `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`

## Contexte

```
356.1.a.   If an ability or instruction allows you to play a card "for [Cost]", replace the card's Base Costs
           with [Cost].
356.2.b.1. Some Optional Costs specified by Passive Abilities on the card being played or another card are
           Non-Mandatory, and must be paid only if the player made the choice to pay them in step 2.
366.2.a.   These apply at all times in any zone from which the card with the ability can be played.
355.15.    These choices cannot be changed after this step unless instructed to by a spell or ability.
```

Jusqu'à la task-205, l'offre de jeu était une liste de formes **de la carte jouée seule** : son coût imprimé, ses
coûts alternatifs imprimés, ses `[Repeat]`, son coût additionnel. Quatre textes demandent que la forme vienne
**d'ailleurs** : d'un lieu qui taxe « *a Dragon* » pour tout joueur (`Dragon Roost`), d'un fait du tour qui ouvre un
coût imprimé (`Jhin, Meticulous Killer`), d'une passive du Board qui accorde `[Repeat]` à des sorts en main
(`Syndra, Transcendent`). La provenance d'une forme est un **choix de l'étape 2** — le joueur déclare quelle forme
il joue — et rien du plateau ne la redérive une fois l'objet qui l'offrait parti : elle se stocke.

## Décision

**Schéma d'état 1.92**, une chose qu'un payload peut désormais PORTER : **la clef d'item `provenances`** — la liste
des provenances de la forme sous laquelle la carte a été jouée (`FormProvenance`, `ChainItem`
`#la-provenance-de-la-forme`), chacune l'instance d'un objet du Board ou le mot `turn` (le registre du tour).

- **La carte jouée n'a pas de valeur** : l'absence EST cette provenance, donc une liste vide se relit exactement et
  la clef est ABSENTE de tout item dont la forme vient de la carte ;
- l'identifiant `play:` porte la provenance en queue, derrière un `@` qu'aucune instance ni Location n'écrit
  (`RiftboundTurnActions` `#la-provenance`) ; une forme imprimée n'en a aucune, donc tout identifiant d'avant reste
  identique ;
- `PlayCard::begin()` la reçoit DÉCLARÉE (l'identifiant) et OFFERTE (l'offre de cette forme), refuse quand les deux
  diffèrent ou quand l'objet du Board n'y est plus (356.2.b.1, `additional_cost_not_offered`), et l'inscrit sur
  l'item avant de retirer la carte de sa zone.

Sous le même numéro, deux valeurs que la provenance rend nécessaires (T2) :

- **`alternateCost: opened_this_turn`** (`AlternatePlayCost::OpenedThisTurn`, 356.1.a / 366.2.a) — la carte a été
  jouée depuis la main sous un coût imprimé qu'un fait du tour ouvre (`Jhin, Meticulous Killer`, « *for [Mind]* ») ;
  la provenance `turn` distingue cette seconde forme de l'imprimée ;
- **la clef de choix `offered`** (`AdditionalCost::Offered`, 356.2.b.1) — l'item a déclaré le coût optionnel qu'un
  lieu offre (`Dragon Roost`, « *Any player may pay [A][A] … to play a Dragon* ») ; la provenance est le lieu, et
  `PlayCard::begin()` en tire la Location imposée (355.2.b, `#la-location-imposee`).

Et une clef que la provenance d'une instance rend nécessaire (T3) :

- **la clef de choix `repeat_instances`** (`ChainItem::REPEAT_INSTANCES`, 820.1.c.2 / 820.3) — la liste des rangs
  d'instances de `[Repeat]` que l'étape 2 a déclarées, quand la carte en a plusieurs — imprimées (`Curtain Call`) ou
  accordées par une passive du Board (`Syndra, Transcendent`, sa provenance dans `provenances`). La résolution exécute
  une fois de plus par instance ; absente, « payé » vaut une fois.

Un payload 1.91 se lit « ***toute forme venait de la carte jouée*** », lecture EXACTE : le compilateur refusait les
cartes dont l'offre vient d'ailleurs (`additional_cost:applies_to_other`, `static:cost_gated`,
`grant_keyword:repeat`). La relecture **LÈVE** sur une provenance qui n'est pas une chaîne, sur une chaîne vide ou
contenant le séparateur (`FormProvenance::fromId()`).

## Conséquences

- `Game/` ne relit pas la passive qui offre la forme (il ne lit aucun corpus) : il vérifie ce qu'il sait lire, que
  la forme déclarée est celle que l'offre a servie et que son objet est encore sur le Board.
- Une même instance peut être offerte sous deux formes (`RiftboundPlayableCard` `#la-provenance`) ; l'offre et le
  Process of Play retrouvent celle que l'identifiant nomme par sa provenance propre
  (`RiftboundPlayableCard::isTheForm()`).
- Les formes accordées d'avant (`[Accelerate]` hors de la main, task-164 ; `[Repeat]` d'une fenêtre du tour,
  task-166) gardent leur identifiant sans provenance : l'écran les compose déjà, et cette task n'écrit aucune ligne
  de JS (remontée consignée, `plateau.md` `#une-seconde-forme-du-geste-de-jeu`).
