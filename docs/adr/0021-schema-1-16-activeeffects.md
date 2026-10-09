# ADR 0021 — Schéma Boardgame 1.16 — `activeEffects`, et l'ordre qui EST le timestamp de la 480

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par les règles 473-480
**Task** : `docs/tasks/task-23-layers-resolver-la-might-derivee.md`

## Contexte

Un « +2 ce tour » joué au tour 4 n'est écrit nulle part ailleurs sur le plateau.

## Décision

Les effets de jeu qui s'appliquent encore sont STOCKÉS — une caractéristique se dérive, un effet se stocke.

## Conséquences

- L'ORDRE de la liste EST le timestamp de la 480 (« *not rote values* », « *relative comparisons* »), donc aucun entier n'est écrit et une relecture qui réordonnerait changerait l'ordre d'application sans perdre un champ.
- Ce qu'elle ne porte PAS : ni la Might résultante (elle se recalcule), ni l'attribut (tout effet stocké est un `might` par construction), ni la limitation de la 477.3.b (sans producteur).
- Un payload 1.15 se lit « aucun effet actif » : aucun nœud `modifier` ne compilait, et Assault et Shield se DÉRIVENT d'une désignation.

## Corps

La **1.16** (task-23, tranche 2, 2026-08-25) a ajouté `activeEffects` — **les effets de jeu qui
s'appliquent encore** (473-480), c'est-à-dire la liste que le `LayersResolver` relit à chaque fois
qu'on lui demande la Might d'un objet. Elle est arrivée avec le premier `modifier` à durée que ce
moteur sache exécuter (« *Give a unit +2 [M] this turn* », 477.3).

**Elle est stockée parce que rien ne la redérive**, et c'est la seconde moitié du principe qui
découpe cette task : *une caractéristique se dérive, un effet se stocke*. Les autres entrées du
calcul sont déjà sur le plateau — la Might imprimée, un mot-clef imprimé (807, 814), une désignation
posée par la 323.2 — mais un « +2 ce tour » joué au tour 4 n'est écrit nulle part ailleurs, et une
partie reprise le perdrait sans qu'une ligne ne plante. C'est la doctrine de `Showdown` (1.13)
appliquée une seconde fois, au même endroit du raisonnement.

**L'ORDRE de la liste est le timestamp de la 480**, et c'est ce qui distingue ce champ de tous les
autres du payload : « *Timestamps are not rote values* » (480.1.a), « *relative comparisons between
effects and when they began applying* » (480.1.b). Une liste ordonnée **est** cette comparaison,
donc aucun entier n'est écrit et une relecture qui réordonnerait la liste changerait l'ordre
d'application de la 480.3 sans perdre un seul champ. Un test de sérialisation la tient dans
l'ordre.

**Ce qu'elle ne porte PAS est une décision à chaque fois** : ni la Might résultante (elle se
recalcule, et `CardInstance` refuse de porter une statistique résolue par couches — §7.3), ni
l'attribut (le compilateur refuse par leur nom tous ceux qui ne sont pas `might`, donc tout effet
stocké en est un par construction), ni la limitation de la 477.3.b (le *snapshotting* n'a aucun
producteur, et la seule forme du corpus est refusée sous `modifier:limited`).

Un payload 1.15 se lit **aucun effet actif**, et c'est la lecture EXACTE plutôt qu'un défaut : aucun
nœud `modifier` ne compilait avant cette tranche, et les deux couches écrites avant elle — Assault
(807) et Shield (814) — se **dérivent** d'une désignation sans rien poser. Un plateau 1.15 n'avait
donc, par construction, aucun effet à appliquer.

## Origine

`.agent/database.md` (lignes 620–648), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
