# ADR 0466 — Le `tearDown` s'écrit dans chaque classe de test

**Date** : 2026-11-29
**Statut** : remplacée par ADR-0468
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md`

## Contexte

L'ADR 0459 pose la règle : un test libère dans `tearDown` tout ce qu'il tient et le recrée dans `setUp`, pour tous les tests. La fiche 240 laissait ouverte la forme : une classe de base ou un trait qui vide toutes les propriétés d'instance par réflexion (option A), ou un `tearDown` écrit dans chaque classe (option B).

## Décision

Raulnet, le 2026-11-29, avant la mesure : « pour la première, un `tearDown` pour chaque classe ».

1. **Chaque classe de test écrit son propre `tearDown`**, qui libère ce qu'elle tient ; aucune classe de base ni trait ne le fait à sa place par réflexion.

## Conséquences

- La tranche T2 de la task 240 suit l'option B, avec le garde qui refuse une propriété d'instance qu'un `tearDown` ne libère pas.
- Le sort des caches `static` reste à décider sur la mesure.
