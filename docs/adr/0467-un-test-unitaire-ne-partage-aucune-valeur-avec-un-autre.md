# ADR 0467 — Un test unitaire ne partage aucune valeur avec un autre

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md`

## Contexte

Les ADR 0459 et 0466 règlent ce qu'une instance de test tient : libéré dans un `tearDown` écrit dans chaque classe, recréé dans `setUp`. Restaient les valeurs `static` — une soixantaine de fichiers de test One Piece en portent, dont l'aide `SetupGames` (le corpus compilé, lu par 119 fichiers) et six classes qui rejouent une fois les soixante-dix parties du protocole pour que leurs tests lisent le même relevé. Elles survivent à chaque test et à chaque classe, jusqu'à la fin du processus.

## Décision

Raulnet, le 2026-11-29 : « Le problème est justement l'usage de static, ne peut-on pas ne pas utiliser de static ? » ; puis : « un test unitaire est UNITAIRE, il doit être "idempotent", il ne devrait pas avoir à partager de valeur entre les tests, ou alors ce sont des fixtures, mais ces fixtures sont reset à chaque test. Pourquoi a-t-on besoin de partager des data entre chaque test ? »

1. **Un test unitaire ne partage aucune valeur avec un autre** : rejoué seul, dans n'importe quel ordre, il rend le même résultat.
2. **Ce qu'un test reçoit de l'extérieur est une fixture, remise à neuf à chaque test.**
3. **Aucun `static` ne porte de donnée dans un test** : c'est par lui que les valeurs se partagent.

## Conséquences

- La tranche T3 de la task 240 retire les `static` qui portent une donnée, dans tous les tests.
- Les classes dont le partage était la raison d'être — celles qui rejouent le corpus ou les soixante-dix parties une fois pour beaucoup d'assertions — ne sont pas des tests unitaires : leur sort (une suite à part, une commande de mesure, des tests regroupés) est posé à Raulnet sur la mesure de la T1.
