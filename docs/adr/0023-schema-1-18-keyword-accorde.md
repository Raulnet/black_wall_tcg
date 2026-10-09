# ADR 0023 — Schéma Boardgame 1.18 — `keyword` sur une entrée d'`activeEffects`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par la règle 477.2
**Task** : `docs/tasks/task-23-layers-resolver-la-might-derivee.md`

## Contexte

La couche Ability accorde un mot-clef, c'est-à-dire un effet qui modifie une caractéristique SANS être un nombre.

## Décision

Une clef de plus sur l'entrée existante, et AUCUNE seconde liste.

## Conséquences

- `layer` dit déjà laquelle des deux couches est en jeu, et l'ordre d'une liste unique est le timestamp de la 480.3 pour tous les effets ; deux listes auraient demandé deux ordres à tenir d'accord.
- Une clef de plus sur un élément de liste est une montée de version comme une autre, même quand la lecture ancienne est exacte : c'est la version qui dit ce qu'un payload peut PORTER.
- Un payload 1.17 se lit `keyword: null` — le compilateur refusait la couche Ability entière.

## Corps

La **1.18** (task-23, tranche 4, 2026-08-25) a ajouté `keyword` sur chaque entrée d'`activeEffects` —
le **mot-clef accordé** de la couche Ability (477.2), c'est-à-dire ce qu'un « *give a unit
[Assault 2] this turn* » laisse sur le plateau. Elle est arrivée avec le premier effet de ce moteur
qui modifie une caractéristique **sans être un nombre**.

**Elle n'ajoute aucune liste**, et c'est la décision de forme : les deux couches partagent
`activeEffects`, parce que `layer` dit déjà laquelle des deux est en jeu et que l'**ordre** d'une
liste unique est le timestamp de la 480.3 pour tous les effets. Deux listes auraient demandé deux
ordres d'arrivée à tenir d'accord l'un avec l'autre, c'est-à-dire exactement la seconde vérité que
la 1.16 refusait déjà en n'écrivant aucun entier de timestamp.

**Une clef de plus sur un élément de liste est une montée de version comme une autre**, même quand
la lecture ancienne est exacte : c'est la version qui dit ce qu'un payload peut **porter**. Un
payload 1.17 se lit `keyword: null`, donc « tous ses effets actifs sont de l'arithmétique », et
c'est la lecture EXACTE plutôt qu'un défaut — le compilateur refusait la couche Ability entière sous
`modifier:layer:ability`, donc rien ne pouvait poser un mot-clef accordé.

## Origine

`.agent/database.md` (lignes 676–691), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
