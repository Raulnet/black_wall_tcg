# ADR 0297 — « All of your Characters gain … during this turn » One Piece se fixe à la résolution

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, fixé à la résolution* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 8 du bilan)

## Contexte

`OP18-018` imprime « [Main] All of your {Alabasta} type Characters gain +1000 power during this turn. » `8.4.4` fixe à la
résolution ce qu'un effet choisit, mais « all of your » n'est pas un choix : le règlement ne dit pas si un Personnage
joué après la résolution reçoit le bonus (lecture B, la sélection relue pendant la durée) ou non (lecture A, celle que le
moteur écrit).

## Décision

Lecture **A** : les Personnages touchés sont **fixés à la résolution**. Un Personnage joué ensuite n'a pas le bonus.

## Conséquences

- Le moteur ne change pas : les identités sont fixées quand l'effet se résout.
- Un Personnage qui a reçu le bonus le garde jusqu'à la fin de la durée, même s'il cesse de répondre à la description.
- La règle vaut pour un effet résolu une fois avec une durée, pas pour l'effet permanent d'une carte en jeu, qui se lit
  à chaque instant (`OP10-001`).
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
