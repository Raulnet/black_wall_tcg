# ADR 0028 — Schéma Boardgame 1.26 — `empowered`, le seul champ dont la RÈGLE écrit le type

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-27
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-41, option A)
**Task** : `docs/tasks/task-41-empower.md`

## Contexte

La 441.2 nomme le statut Empowered comme l'état « *that other game effects and abilities can reference* », et aucune lecture du plateau ne le dit.

## Décision

Un BOOLÉEN sur l'objet, et non une entrée d'`activeEffects`.

## Conséquences

- « *Empowered is a binary state* » (441.1.a) : c'est le seul champ de ce payload dont le type soit donné par le règlement plutôt que déduit d'une borne.
- Un effet de la 473-480 expirerait à la 317.2.c alors que rien dans la 441 ne borne l'état à un tour, et une liste accepte deux entrées identiques.
- Il tombe en franchissant la ligne Board / Non-Board, et c'est la 441.2 qui l'impose (la ZONE) et non la 124.1 (le geste).

## Corps

La **1.26** (task-41, tranche 1, 2026-08-27) a ajouté `empowered` sur chaque `CardInstance` — le
**statut Empowered** de la 441, que la 441.1.a déclare binaire et que la 441.2 borne au Board. Elle
est arrivée avec la Game Action 441 et son handler d'effet.

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.17 (`buffed`) mot pour mot : ce que
la 441.1 pose n'est pas une caractéristique qu'on recalcule mais un **état** qu'un geste écrit, de la
même nature que `damage` (417.1.b) et `exhausted` (414). Aucune lecture du plateau ne dit si un objet
est Empowered — c'est la 441.2 qui le nomme comme l'état « *that other game effects and abilities can
reference* ».

**Un booléen, et ici la RÈGLE écrit le type** : « *Empowered is a **binary state**. A Game Object is
Empowered or it isn't.* » (441.1.a), que la 441.1.b redit du côté du geste. C'est le seul champ de ce
payload dont le type soit donné par le règlement plutôt que déduit d'une borne — `buffed` l'était de
la 702.3 (« *only one Buff at a time* »), un raisonnement d'un pas de plus. La 441.1.c.1 nomme
l'exception (« *permission to be Empowered multiple times* ») et aucune carte du corpus ne l'accorde ;
le jour où l'une le fera, c'est ce champ qui deviendra un compteur.

**Il vit sur l'objet et non dans `activeEffects`**, et c'est le ⚖️ n°1 de la task-41 (option A) : un
effet de la 473-480 expire à la 317.2.c alors que rien dans la 441 ne borne l'état à un tour, et une
liste accepte deux entrées identiques là où la 441.1.a n'en connaît qu'une.

**Il tombe en franchissant la ligne Board / Non-Board**, comme `damage` et `buffed` — et **c'est la
441.2 qui l'impose, pas la 124.1** : « *a state for Game Objects **on the board*** ». La règle nomme
la **zone** là où la 705 nommait le geste, donc la condition déjà écrite dans
`CardInstance::moveTo()` la porte sans un `case` de plus, Legend Zone comprise (107.4).

**Un payload 1.25 se lit « aucun objet n'est Empowered »**, et c'est la lecture **EXACTE** plutôt
qu'un défaut : la 441.3.a réserve l'Empower aux Game Effects, l'effet `empower` n'avait aucun
handler, et rien d'autre au règlement ne pose ce statut — aucun plateau 1.25 ne pouvait donc en
porter un.

## Origine

`.agent/database.md` (lignes 824–853), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
