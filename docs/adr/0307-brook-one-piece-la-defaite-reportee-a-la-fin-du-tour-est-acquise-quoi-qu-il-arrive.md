# ADR 0307 — Brook `OP15-022` : la défaite reportée à la fin du tour est acquise quoi qu'il arrive

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, tu perds quoi qu'il arrive* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md` (famille `game_result_replacement`), à cadrer dans `docs/tasks/one-piece/E4-compilateur/`

## Contexte

`OP15-022` imprime « Under the rules of this game, you do not lose when your deck has 0 cards. You lose at the end of the
turn in which your deck becomes 0 cards. » Si des cartes reviennent dans le deck avant la fin du tour, la défaite pouvait
rester acquise (lecture A) ou ne tomber que si le deck est encore vide à la fin du tour (lecture B).

## Décision

Lecture **A** : dès que le deck devient 0 carte, la défaite est **acquise pour la fin de ce tour**, même si le deck
reçoit des cartes entre-temps.

## Conséquences

- L'AST écrit une règle de défaite remplacée par une défaite différée à la fin du tour, sans condition relue.
- La règle vaut aussi quand le deck devient 0 pendant le tour adverse : la défaite tombe à la fin de ce tour-là.
