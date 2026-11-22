# ADR 0298 — Les cartes de Vie One Piece s'empilent dernier arrivé, premier sorti

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *On est sur une sortie dernier arrivé premier sortie CAD la première carte pioché va en bas de la pile, ainsi de suite ensuite la Premier carte de Vie retirer seras la dernière carte piocher* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 9 du bilan)

## Contexte

`5.2.1.7` dit que les cartes de Vie se placent « de manière à ce que la carte du dessus de son deck soit au-dessous de sa
zone de Vie ». Le moteur en Draft écrit un renversement : la carte du dessus du deck devient celle du dessous de la Vie.
La question avait été enregistrée parce que chaque partie en dépend.

## Décision

La Vie est une pile **dernier arrivé, premier sorti** : la première carte piochée va en bas de la pile, et ainsi de
suite ; la première carte de Vie retirée est la dernière carte piochée.

## Conséquences

- Le moteur ne change pas.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
