# ADR 0737 — GameSessionOnePieceEffectTest tourne dans son propre processus

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : aucune — fiche hors Cyberpunk à cadrer

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

La classe de test qui porte la suite `core` à la limite de mémoire est isolée dans son propre processus PHPUnit.

## Conséquences

- Une fiche hors Cyberpunk est à cadrer.

## Corps

La question posée par Fable :

> « Question 11 — la mémoire de la suite de tests. `make test SUITE=core` monte à 511 Mo pour une limite de 512 : le prochain test ajouté peut la faire tomber. La cause mesurée est une classe de test One Piece (GameSessionOnePieceEffectTest, de 114 à 450 Mo), pas Cyberpunk. Que fait-on ? »

La réponse de Raulnet :

> « Isoler la classe (Recommandé) »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
