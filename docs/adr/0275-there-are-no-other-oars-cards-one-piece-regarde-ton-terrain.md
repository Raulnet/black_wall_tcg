# ADR 0275 — « there are no other [Oars] cards » One Piece regarde ton terrain

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, ton terrain* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `unzoned_existence`)

## Contexte

`OP15-080` imprime « If you have [Gecko Moria] with 10000 power or more on your field and there are no other [Oars] cards,
this Character gains +7000 power. » La seconde moitié de la condition n'imprime aucune zone. Elle pouvait regarder le
terrain du contrôleur (lecture A), les deux terrains (lecture B), ou toutes les zones, main, deck et défausse compris
(lecture C).

## Décision

Lecture **A** : la condition regarde **ton terrain**, la zone que la première moitié de la phrase imprime.

## Conséquences

- Un second [Oars] sur ton terrain retire le bonus.
- Un [Oars] sur le terrain adverse, dans ta main, ton deck ou ta défausse ne le retire pas.
- L'artefact porte la zone « terrain » du contrôleur sur le compte des autres [Oars].
