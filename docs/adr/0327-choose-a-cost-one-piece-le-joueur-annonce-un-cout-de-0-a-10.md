# ADR 0327 — « Choose a cost » One Piece : le joueur annonce un coût de 0 à 10

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet (« *A, un coût de 0 à 10* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.19-le-corpus-entier-deuxieme-lot.md` (la question enregistrée), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP11-081` imprime « Choose a cost and reveal 1 card from the top of your opponent's deck. If the revealed card has the
chosen cost, … » ; `OP11-066`, `OP11-071`, `OP11-073` et `OP11-079` portent la même forme. La FAQ officielle (`qa_op11`)
ne parle que de la suite de l'effet. Il restait à dire quels nombres le joueur peut annoncer : un coût qu'une carte peut
imprimer (lecture A) ou tout entier naturel (lecture B). Le moteur saute ces effets.

## Décision

Lecture **A** : le joueur annonce **un coût de 0 à 10**.

## Conséquences

- Le moteur pose une demande à onze options.
- Il reste à écrire, dans une task du moteur : la demande d'un nombre, la révélation de la carte du dessus du deck
  adverse et la condition « has the chosen cost ».
