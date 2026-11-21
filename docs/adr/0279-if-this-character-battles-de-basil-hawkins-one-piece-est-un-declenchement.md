# ADR 0279 — « If this Character battles … » de Basil Hawkins One Piece est un déclenchement, au moment où le combat s'engage

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, au moment où le combat s'engage* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (la carte `ST02-010`)

## Contexte

`ST02-010` imprime « [DON!! x1] [Once Per Turn] [Your Turn] If this Character battles your opponent's Character, set this
card as active. » Les cartes plus récentes écrivent « When … battles » (`ST05-010`). Le « If » pouvait se lire comme un
déclenchement, formulation ancienne de « When » (lecture A), ou comme la condition d'un effet permanent (lecture B, celle
que l'artefact portait) — un effet permanent qui porte une action ne fait rien.

## Décision

Lecture **A** : c'est un **effet automatique**. Quand ce Personnage combat un Personnage adverse, il se redresse.

Il se redresse **au moment où le combat s'engage**.

## Conséquences

- L'artefact porte un effet déclenché par le combat contre un Personnage adverse, et non un effet permanent.
- `[Once Per Turn]` borne l'effet à une fois par tour ; `[Your Turn]` et `[DON!! x1]` restent ses conditions.
- Une attaque contre le Leader adverse ne déclenche rien.
- Lecture de Fable : redressé dès que le combat s'engage, le Personnage peut attaquer de nouveau dans le même tour.
