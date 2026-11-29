# ADR 0459 — Un test libère dans `tearDown` tout ce qu'il tient, et le recrée dans `setUp`

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md`

## Contexte

Depuis la E5/4.22 du chantier One Piece, `make test SUITE=core` dépasse la limite de 512 Mo vers le 3 405e test sur
3 449 ; la suite du plugin One Piece seule culmine à 485 Mo, et `engine` a déjà touché la limite deux fois. Les deux
tests qui tombent pèsent 172 Mo joués seuls : c'est ce qui précède qui n'a pas rendu sa mémoire. PHPUnit garde chaque
instance de test jusqu'à la fin du processus, donc ce qu'une instance tient y reste.

## Décision

Raulnet, le 2026-11-29 : « lors des tests, si des services sont créés (`$this->service = new MyClass()`), il faut
libérer la mémoire avec le `tearDown` à la fin du test (`$this->service = null`) » ; et : « une classe ne sera pas
forcément créée dans le `setUp`, d'où l'importance de tout *clear* dans le `tearDown` et de recréer dans le `setUp` ».

1. **Un test libère dans `tearDown` tout ce que son instance tient**, quel que soit l'endroit où la valeur a été
   posée — `setUp`, le corps d'un test, une méthode d'aide. La libération ne suit pas la liste de ce que `setUp` crée.
2. **Ce dont un test a besoin se recrée dans `setUp`** : aucun test ne compte sur ce qu'un autre a laissé.
3. **La règle vaut pour TOUS les tests** — Core, plugins, API, contrôleurs, et ceux qui s'écriront (« c'est valable pour tous les tests, core, plugin, etc. »).
4. La limite de mémoire des tests n'est pas montée pour faire passer une suite : on corrige ce qui retient.

## Conséquences

- La task 240 mesure ce que chaque classe retient, puis applique la règle à toutes les suites.
- Ce que la décision ne dit pas, et que la task instruit sans le trancher : le sort des caches `static` partagés entre
  les tests d'une même classe (`tearDownAfterClass`) ou entre classes (une aide comme `SetupGames`).
