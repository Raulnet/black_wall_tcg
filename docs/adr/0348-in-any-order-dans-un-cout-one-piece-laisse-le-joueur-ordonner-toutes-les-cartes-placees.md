# ADR 0348 — « in any order » dans un coût One Piece laisse le joueur ordonner toutes les cartes placées

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.24
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.24-le-corpus-entier-septieme-lot.md`

## Contexte

`EB01-030` : « [Activate: Main] You may place this card and 1 card from your hand at the bottom of your deck in any
order: Draw 2 cards. » La FAQ ne porte pas la carte.

Deux lectures étaient posées : **A** — « in any order » vaut pour les deux cartes, le joueur choisit laquelle est la
carte du dessous ; **B** — l'ordre imprimé, cette carte d'abord puis la carte de la main, qui devient la carte du
dessous.

## Décision

Lecture **A**. « in any order » vaut pour toutes les cartes que le coût place : le joueur choisit leur ordre, donc
laquelle devient la carte du dessous.

## Conséquences

- Le manque « coût : `place` card depuis `hand_zone` » de `EB01-030` s'écrit dans un lot du moteur, avec une
  demande d'ordre (ADR 0301).
- La question 2 de la fiche E5/3.6.24 est close.

## Corps

« in any order » dans un coût laisse le joueur ordonner toutes les cartes placées.

## Origine

Réponse de Raulnet du 2026-11-23 à la question enregistrée par la fiche E5/3.6.24.
