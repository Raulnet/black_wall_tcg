# ADR 0302 — Les cartes One Piece défaussées ensemble s'empilent dans l'ordre de leur sélection

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *B, l'ordre de sélection* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 13 du bilan), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`3.1.7` laisse au propriétaire l'ordre des cartes placées ensemble dans une zone. Le moteur en Draft pose les cartes
défaussées d'une main dans l'ordre de la main (`Resolve/Verbs::trashed()`), un écart à `3.1.7` nommé par la fiche 3.6.3.
Les lectures proposées : une demande d'ordre après la sélection (A), l'ordre de la sélection (B), l'ordre de la main (C).

## Décision

Lecture **B** : les cartes défaussées ensemble s'empilent dans **l'ordre où le joueur les a sélectionnées**, sans
seconde question.

## Conséquences

- Le moteur pose les cartes dans l'ordre de la sélection et non plus dans celui de la main.
- Les parties rejouées à l'octet changent là où une défausse de plusieurs cartes a lieu.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
