# ADR 0022 — Schéma Boardgame 1.17 — `buffed`, un booléen parce que la 702.3 borne le compte à un

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par les règles 426, 702.3 et 705
**Task** : `docs/tasks/task-23-layers-resolver-la-might-derivee.md`

## Contexte

Le compteur de Buff de la 426 vaut +1 Might (703) et n'est écrit nulle part.

## Décision

Un BOOLÉEN sur l'objet, et non un entier ni une entrée d'`activeEffects`.

## Conséquences

- Un entier autoriserait un état que la règle ne connaît pas (702.3 : « *only one Buff at a time* »).
- Il vit sur l'objet : ce que la 426 pose est un Game Object (704), pas un effet à durée — le confondre avec un `ActiveEffect` le ferait expirer à la 317.2.c et rendrait la 702.3 intenable.
- Il a le droit d'être sur `CardInstance` là où une Might ne l'a pas : la frontière est « ce qui se DÉRIVE ne se range pas », pas « ce qui touche à la Might reste dehors ».

## Corps

La **1.17** (task-23, tranche 3, 2026-08-25) a ajouté `buffed` sur chaque `CardInstance` — le
**compteur de Buff** de la 426, que la 703 fait valoir +1 Might. Elle est arrivée avec le handler
`buff`, la Game Action que la 426.2 range parmi les Limited Actions.

**Un booléen et non un entier**, parce que la 702.3 borne le compte à un — « *There can only be one
Buff on a Unit at a time* » — et que la 426.1.b.1 en fait une propriété du **geste** (« *it does not
get another one* ») plutôt qu'une conséquence arithmétique. Un entier autoriserait un état que la
règle ne connaît pas. La 426.1.b.2 nomme l'exception (« *Some effects may grant a Game Object
permission to be Buffed multiple times* ») ; aucune carte exécutable ne l'accorde, et le jour où
l'une le fera, c'est ce champ qui deviendra un compteur.

**Il vit sur l'objet et non sur `activeEffects`**, et les deux emplacements ne sont pas
interchangeables. Ce que la 426 pose est un **Game Object** (704) attaché à l'unité, pas un effet à
durée : la 705 le retire quand elle quitte le jeu, et la 317.2.c — qui vide les `this turn` — ne le
regarde pas. Le confondre avec un `ActiveEffect` le ferait expirer en fin de tour, et rendrait la
702.3 intenable (une liste accepte deux entrées identiques).

**Il a le droit d'être sur `CardInstance` là où une Might ne l'a pas** : §7.3 refuse à cette classe
les *statistiques résolues par couches*, et un compteur n'en est pas une — c'est une **entrée** du
calcul de la 477.3, comme `damage` (417.1.b) et `exhausted` (414). La frontière n'est pas « ce qui
touche à la Might reste dehors » mais « ce qui se **dérive** ne se range pas ».

Un payload 1.16 se lit **aucun compteur**, et c'est la lecture EXACTE plutôt qu'un défaut : la
426.2.a réserve le Buff aux Game Effects, l'effet `buff` n'avait aucun handler, et rien d'autre au
règlement ne pose un compteur — aucun plateau 1.16 ne pouvait donc en porter un.

## Origine

`.agent/database.md` (lignes 650–674), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
