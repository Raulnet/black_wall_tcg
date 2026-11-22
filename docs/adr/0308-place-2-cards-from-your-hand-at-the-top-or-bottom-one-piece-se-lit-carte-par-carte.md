# ADR 0308 — « Place 2 cards from your hand at the top or bottom of your deck in any order » One Piece se lit carte par carte

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, carte par carte* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md` (question 1), à cadrer dans `docs/tasks/one-piece/E4-compilateur/`

## Contexte

`P-103` imprime « [On Play] Draw 2 cards and place 2 cards from your hand at the top or bottom of your deck in any order.
Then, give up to 1 rested DON!! card to your Leader. » ; `OP07-053`, `OP08-050` et `OP11-054` portent la même phrase.
L'[ADR 0280](0280-place-them-at-the-top-or-bottom-of-the-deck-in-any-order-one-piece-se-lit-comme-l-adr-0277.md) l'a
tranchée pour des cartes regardées du dessus du deck. Ici les cartes viennent de la main : carte par carte (lecture A)
ou les deux au même endroit (lecture B).

## Décision

Lecture **A** : **carte par carte**. Chaque carte va au-dessus ou au-dessous du deck, au choix du joueur ; l'une
au-dessus et l'autre au-dessous est permis.

## Conséquences

- Les quatre cartes s'écrivent comme celles de l'ADR 0280 (`ZoneRef.perCard`).
- La phrase a une seule lecture, d'où que viennent les cartes.
