# ADR 0538 — Cyberpunk : Shattered Memories compte les cartes défaussées par les deux joueurs

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

035 Shattered Memories imprime « Each player discards their hand and may draw 5. » puis « If the total number of discarded cards equals the value of a friendly Gig, draw 2. » ; le compilateur ne lit pas la seconde ligne (question q2 de la cyberpunk E2/2.1) et aucune règle ne définit ce total. Fable a proposé deux lectures : A, le total des cartes défaussées par les deux joueurs ; B, seulement celles du joueur qui joue la carte.

## Décision

Raulnet, le 2026-12-04 : « a ».

## Conséquences

- « the total number of discarded cards » est la somme des cartes défaussées par tous les joueurs sur l'effet de la ligne précédente.
- La ligne se compile ; la question q2 de la E2/2.1 est close.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
