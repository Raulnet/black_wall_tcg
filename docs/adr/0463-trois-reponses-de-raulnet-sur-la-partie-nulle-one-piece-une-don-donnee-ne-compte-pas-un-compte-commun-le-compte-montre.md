# ADR 0463 — Trois réponses de Raulnet sur la partie nulle One Piece : une DON!! donnée ne compte pas, un compte commun, le compte montré

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md`

## Contexte

L'ADR 0462 pose la règle : la partie est nulle quand les deux joueurs passent leur tour trois fois de suite. La fiche E5/4.36 enregistrait trois questions avant le code.

## Décision

Raulnet retient B, A, B.

1. **Un tour est passé quand le joueur n'y fait aucun geste volontaire, et donner une DON!! seule ne suffit pas à dire qu'on a joué** : ni carte jouée, ni attaque, ni effet activé. La Recharge, la Pioche et les DON!! du début de tour ne comptent pas ; bloquer ou contrer pendant le tour adverse non plus.
2. **Le compte est commun** : six tours de suite passés, trois par joueur ; dès qu'un des deux joueurs fait un geste qui compte, tout repart de zéro.
3. **Le compte est montré** : l'écran prévient avant le troisième tour passé (« 2 / 3 tours passés »), donc le moteur sert le compte aux deux sièges.

## Conséquences

- La fiche E5/4.36 est lancée sur ces réponses ; la fiche d'écran qui suit dessine la cause de fin et l'avertissement.
