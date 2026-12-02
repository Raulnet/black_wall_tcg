# ADR 0500 — La partie e2e jouée en entier part d'une graine dédiée, du mulligan à la victoire, son nombre de tours borné

**Date** : 2026-12-02
**Statut** : acceptée — précise l'[ADR 0499](0499-l-e2e-one-piece-ne-joue-qu-une-partie-en-entier-tout-le-reste-part-d-un-snapshot.md)
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

L'ADR 0499 ne laisse à l'e2e qu'une partie jouée en entier. Fable y avait noté une lecture à confirmer sur ce que cette partie couvre.

## Décision

Raulnet, le 2026-12-02 : « Je dirais que le test qui effectue une partie en entier peu partir d'une graine dédier, jouer çà partie au complet debut mulligan T1, T2, etc... et victoire KO, important le temps/nombre de tour doit petre controller, on ne doit pas avoir une partie qui boucle infiniment, çà doit recembler à une partie normale. Le test valid juste une partie normale qui va du debit à la fin ».

## Conséquences

- Le scénario de la partie entière part d'une graine entière qui lui est dédiée, pas d'une déclaration ni d'une fixture.
- Il joue la partie du début à la fin : le mulligan, le tour 1, le tour 2 et les suivants, jusqu'à la victoire.
- Son nombre de tours et sa durée sont bornés : une partie qui ne finit pas dans la borne fait rougir le scénario, elle ne boucle pas.
- Il valide qu'une partie normale va du début à la fin ; il n'affirme pas le détail d'une mécanique, que les scénarios partis d'un snapshot tiennent.
- La lecture de Fable dans l'ADR 0499 tient pour le reste : les scénarios de mise en place qui affirment un tirage partent d'une fixture.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
