# ADR 0002 — `winnerIndex` et `conclude` ne sont plus écartés

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : tranché par la règle 472 — le moteur de tour lui a donné un producteur
**Task** : `docs/tasks/task-06-move-combat-showdown.md`

## Contexte

Sans combat, aucun battlefield ne changeait de mains et les points n'avaient qu'une source, la 431.2.c.

## Décision

Les deux places de fin de partie sont écrites : une partie se conclut réellement.

## Conséquences

- Le paragraphe décrivait un moteur qui n'existe plus — le Combat (task-06) puis la politique de Main Phase (task-07) ont inversé la mesure : 0 % de Burn Out, 100 % par les points.
- La conclusion n'a pas bougé : c'est une fin de partie réelle, pas une fin plausible.

## Corps

> **`winnerIndex` et `conclude` ne sont plus écartés.** Le moteur de tour les a débloqués, et par
> un chemin qu'on n'attendait pas : sans combat, aucun battlefield ne change de mains, donc la 469.2
> (Hold) n'accordait jamais rien et les points avaient **une seule source**, la 431.2.c —
> l'adversaire gagne un point à chaque Burn Out. Un deck s'épuisait vers le tour 35, les burn out
> s'enchaînaient, et la 472 était atteinte pour de bon.
>
> **Ce paragraphe décrit un moteur qui n'existe plus, et il est gardé pour ça.** Le Combat (task-06)
> puis la politique de Main Phase (task-07) ont inversé la mesure : sur 30 parties CPU vs CPU,
> **0 % finissent par Burn Out** et 100 % par les points — un Conquer suivi de six ou sept Hold. La
> mesure à jour est plus bas, sous « Structure du tour ». Ce qui n'a pas bougé est la conclusion :
> c'est une fin de partie réelle, pas une fin plausible.

## Origine

`.agent/moteur.md` (lignes 26–36), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
