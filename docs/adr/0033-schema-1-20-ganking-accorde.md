# ADR 0033 — Schéma Boardgame 1.20 — le TYPE d'un mot-clef accordé l'empêche d'être compté deux fois

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-28, option B)
**Task** : `docs/tasks/task-28-ganking-ambush.md`

## Contexte

La couche Ability sait accorder un mot-clef de permission de Move, à côté des deux de Might.

## Décision

Le champ porte un `GrantableKeyword` TYPÉ ; le vocabulaire d'un champ existant s'élargit.

## Conséquences

- La 807.2 SOMME et la 810.2 non (« *are redundant* ») : le résolveur boucle sur `MightKeyword::cases()` et compare par `===`, donc c'est le TYPE qui interdit la somme, pas une garde.
- `ActiveEffect` `#coherence` en tire la conséquence arithmétique : un mot-clef redondant porte un `amount` de 0, et tout autre montant lève.
- ⚠️ ÉCART AU CADRAGE : la task-28 annonçait « zéro schéma attendu » — c'est le vocabulaire d'un champ déjà présent qui s'élargit, ce que le cadrage n'avait pas envisagé.

## Corps

La **1.20** (task-28, tranche 1, 2026-08-25) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** d'`activeEffects[].keyword`. La couche Ability (477.2) sait désormais accorder un
mot-clef de **permission de Move** — `[Ganking]`, 810 — à côté des deux de Might, donc ce champ peut
porter `"ganking"` là où un payload 1.19 ne pouvait porter que `"assault"`, `"shield"` ou `null`.

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18 appliqué un cran plus bas : ce n'est pas la lecture ancienne qui décide, c'est
**ce qu'un payload peut porter**. Un 1.19 se lit « *tous ses mots-clefs accordés sont de Might* », ce
qui est la lecture EXACTE et non un défaut — le compilateur refusait `grant_keyword:ganking` par son
nom, donc rien ne pouvait en poser un.

**Le type d'un mot-clef accordé est ce qui l'empêche d'être compté deux fois.** `ActiveEffect::
$keyword` porte un `GrantableKeyword`, dont chaque famille répond à une règle opposée — la 807.2
somme (« *the values are summed* »), la 810.2 non (« *are redundant* »). Le `LayersResolver` boucle
sur `MightKeyword::cases()` et compare par `===`, donc un `MoveKeyword` accordé **ne peut pas** entrer
dans une somme de Might : c'est le type qui l'interdit, pas une garde (⚖️ n°1 de la task-28,
option B). `ActiveEffect` `#coherence` en tire la conséquence arithmétique à la relecture — un
mot-clef redondant porte un `amount` de **0**, et tout autre montant lève.

**La relecture reste stricte** : `fromArray()` passe par `GrantableKeywords::from()`, qui LÈVE sur un
identifiant qu'aucune famille ne connaît. Un snapshot écrit par un moteur plus récent n'est donc pas
lu à moitié — la stance que le `MightKeyword::from()` qu'il remplace tenait déjà.

**⚠️ ÉCART AU CADRAGE, nommé** : le dossier de la task-28 annonçait « zéro schéma attendu » et ne
prévoyait qu'une montée possible, une forme de plus de `PlayLocation` dans un `ChainItem`. Celle-là
n'a pas eu lieu ; c'est le vocabulaire d'un champ **déjà présent** qui s'élargit, ce que le cadrage
n'avait pas envisagé et que la discipline de cette section impose quand même.

## Origine

`.agent/database.md` (lignes 989–1015), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
