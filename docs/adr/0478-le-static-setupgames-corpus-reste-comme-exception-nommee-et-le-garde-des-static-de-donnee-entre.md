# ADR 0478 — Le `static` `SetupGames::$corpus` reste, comme exception nommée ; le garde des `static` de donnée entre

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md`

## Contexte

L'ADR 0467 retire tout `static` qui porte une donnée dans un test, et la T3 de la task 240 l'a appliqué partout sauf à un endroit : `SetupGames::$corpus`, le corpus One Piece que l'aide de montage des parties garde d'un test à l'autre. Mesuré par la T3 : il tient 3,1 Mo ; sans lui, la suite `core` passe de 4 min 11 s à plus de 12 min ; le retirer en faisant de `SetupGames` un objet que le test crée demande de convertir six autres aides statiques, soit environ 2 580 appels dans 121 fichiers. Le garde qui refuse un `static` de donnée sous `tests/` est écrit et ne rougit que sur cette ligne ; il n'était pas commité, faute de décision sur l'exception.

La question posée : A — garder ce `static` comme exception nommée et commiter le garde ; B — une task qui le retire.

## Décision

Raulnet, le 2026-11-30 : « Reponse A, cette static ne pause pas de soucis car elle ne consome pas de memoire ».

## Conséquences

- `SetupGames::$corpus` reste un `static`. C'est la seule exception à l'ADR 0467, et sa raison est celle que Raulnet donne : il ne consomme pas de mémoire (3,1 Mo mesurés), alors que l'ADR 0467 visait les `static` qui en retiennent.
- Le garde `NoStaticDataTest` entre dans la suite `core`, avec cette exception écrite par son nom (le fichier et la propriété), pas par un motif : tout autre `static` de donnée sous `tests/` le fait rougir.
- Les six aides statiques (`PlayGames`, `BattleGames`, `ResolveGames`, `FieldGames`, `TurnGames`, `CostGames`) et `SetupGames` ne sont pas converties en objets ; aucune task ne le fait.
- L'ADR 0467 tient pour tout le reste.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
