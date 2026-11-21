# ADR 0277 — « reorganize them … and place them at the top or bottom of your deck » One Piece se fait carte par carte

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *c'est comme vision pour Riftbound, tu regarde les 2 premiers cartes de ton deck et tu peu en
"Bootom deck" 0, 1, 2 et ptu place le reste au dessus de ton deck asn l'ordre que tu veux* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `reorganized_order`)

## Contexte

`OP17-050` imprime « [On Play] Look at 2 cards from the top of your deck, reorganize them in any order and place them at
the top or bottom of your deck. Then, draw 1 card. » ; `OP18-053` porte la même forme sur 3 cartes. Les cartes regardées
pouvaient aller toutes ensemble au-dessus ou au-dessous (lecture A), ou se séparer carte par carte (lecture B). Fable
recommandait A dans la fiche E4/5.1.20.

## Décision

Lecture **B**, carte par carte : le joueur regarde les cartes, en place 0, 1 ou 2 sous le deck, et place le reste
au-dessus du deck dans l'ordre qu'il veut.

## Conséquences

- Le joueur peut garder une carte au-dessus et placer l'autre au-dessous.
- Le « Then, draw 1 card » pioche la carte laissée au-dessus, s'il en a laissé une.
- L'artefact doit pouvoir porter un choix dessus ou dessous par carte, ce que le schéma 1.8 ne distingue pas.
- Lecture de Fable : sur `OP18-053`, le joueur place de même 0 à 3 cartes au-dessous ; les cartes placées au-dessous le
  sont aussi dans l'ordre qu'il choisit.
- Les vingt-quatre cartes de l'autre tournure, « place them at the top or bottom of the deck in any order », se lisent de
  même : [ADR 0280](0280-place-them-at-the-top-or-bottom-of-the-deck-in-any-order-one-piece-se-lit-comme-l-adr-0277.md).
