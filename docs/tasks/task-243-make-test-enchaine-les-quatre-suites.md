# Task 243 — `make test` enchaîne les quatre suites

**Cadrée le 2026-12-14**, sur la décision de Raulnet du même jour ([ADR 0833](../adr/0833-make-test-enchaine-les-quatre-suites-chacune-dans-son-processus.md)). **Task d'OUTILLAGE de test**, transversale aux jeux, dans la suite de la [task-240](task-240-la-memoire-que-les-tests-retiennent.md) ([ADR 0459](../adr/0459-un-test-libere-dans-teardown-tout-ce-qu-il-tient-et-le-recree-dans-setup.md)).

## Le fait qui la fonde

Relevé le 2026-12-14 par la fiche [cyberpunk E1/1.7.1](cyberpunk/E1-corpus/1.7.1-les-tests-du-catalogue-suivent-le-corpus-a-156-cartes.md#mesures) : `make test` sans argument épuise 512 Mo au test 708 sur 11 982 ; `engine` (5 016), `cardast` (509) et `deck` (936) passent seules ; `core` s'arrête vers 5 310 sur 5 521, son pic réel étant 519 Mo, par accumulation.

## Livrable

1. **`make test` sans `SUITE=` ni `ARGS=`** enchaîne `engine`, `cardast`, `deck`, `core`, un processus PHPUnit par suite, **sans s'arrêter à la première rouge** : les quatre résultats sont rendus, puis une ligne de bilan par suite, et la sortie est non nulle si l'une est rouge. Le réchauffement du cache ne se fait qu'une fois. `make test SUITE=…` et `make test ARGS=…` ne changent pas.
2. **`core` repasse sous 512 Mo par la doctrine de l'ADR 0459**, pas par la limite : `make test-memory SUITE=core` désigne les classes qui retiennent le plus, et celles qui ne libèrent pas dans `tearDown` sont corrigées jusqu'à ce que la suite aille au bout. Le relevé avant et après est dans « Mesures ».
3. **Ce que la suite entière montre alors** : ses rouges listés avec leur cause, ceux hors de cette fiche rapportés et non corrigés (dont les cinq notices `producedBy` de `SharedPrecisionGoldenTest`).
4. `CLAUDE.md` et les `.agent/` ne sont pas édités par l'agent : la phrase à y poser est donnée dans le rapport.

## ⚖️

Aucun. Si `core` ne peut pas repasser sous 512 Mo sans découper une cinquième suite, l'agent s'arrête et rapporte le relevé : le découpage des suites est une décision.

## Critères d'acceptation

`make test` va au bout et rend quatre bilans ; `make test SUITE=core` va au bout à 512 Mo ; `make test-suites-check`, `make stan`, `make cs-check`, `make docs-check` verts (aux rouges connus près, nommés).

## Hors périmètre

La limite mémoire. L'isolement de `GameSessionOnePieceEffectTest` (ADR 0737). Les tests JavaScript.
