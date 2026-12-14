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

## Livrée

**Le 2026-12-14**, branche `worktree-agent-a117e56b25c1fe14b`, depuis `46c53d73e`.

1. **`make test` sans `SUITE=` ni `ARGS=`** (`Makefile`, cible `test`) réchauffe le cache une fois, puis lance
   `engine`, `cardast`, `deck`, `core` (la liste `TEST_SUITES`, celle de `test-suites-check`), un processus PHPUnit par
   suite. Une suite rouge n'arrête pas les suivantes ; la sortie de chacune est copiée dans `var/test/{suite}.log`
   (son statut dans `var/test/{suite}.status`, `sh` n'ayant pas `pipefail`), puis un bloc « bilan par suite » imprime
   une ligne par suite — son verdict, la sortie de PHPUnit, sa dernière ligne de compte (`OK (…)` ou `Tests: …`), ou
   « interrompue avant son bilan » quand le processus est mort sans en écrire (une limite de mémoire). La cible sort
   en 1 si une suite est rouge. `make test SUITE=…` et `make test ARGS=…` lancent la même commande qu'avant, au
   caractère près (`make -n` comparé).
2. **`core` repasse sous 512 Mo par deux classes de test corrigées, aucune ligne sous `src/`** ; la limite
   (`docker/php/conf.d/`) n'est pas touchée. Le relevé ([Mesures](#mesures-task-243-core)) montre que ce n'est pas
   une retenue ENTRE les tests — `core` ne retient que 157 Mo à sa fin — mais deux pics DANS un test, dont PHP garde
   les blocs au processus pour tout le reste du passage :
   - `tests/Plugin/OnePieceCardGame/Service/GameSetup/OnePieceE2eFixturesTest.php` — le test qui relit et projette les
     152 points des fixtures One Piece les jouait tous dans UN noyau ; il en démarre un par fichier de fixture,
     arrêté (`ensureKernelShutdown`) une fois ses points lus. Vider l'`EntityManager`, le collecteur de requêtes de
     Doctrine ou le tampon de Monolog à chaque point ne rendait rien (mesuré, 295 → 284 Mo) : ce qui grandit est
     tenu par les services du noyau de test, pas par une valeur `static` ;
   - `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalTest.php` — le balayage des cinq parties de fixture
     Cyberpunk les jouait dans un noyau ; chaque partie a désormais son noyau et sa transaction (`rebooted()`), le
     `tearDown` annulant la dernière comme avant.
   Aucune affirmation retirée ni affaiblie : mêmes comptes de tests et d'assertions avant et après (5 522 tests,
   1 317 119 assertions dans `core`).
3. **Les autres classes à `setUp` sans `tearDown`** (46 dans le périmètre de `core`) ne sont pas touchées, et c'est
   la mesure qui le dit : une instance de test part avec son test (task-240, [instances](task-240-la-memoire-que-les-tests-retiennent.md#t1-instances-240), ADR 0468) ;
   aucune classe de `core` n'a un écart de retenue au-dessus de 20 Mo, et la plus lourde (`CardLegalityTablesTest`,
   19,5 Mo) est le premier `bootKernel()` du passage, du code compilé.
4. **Aucune retenue venue d'un cache `static` de production** n'a été trouvée qui demande un arrêt : le seul essayé
   sur le pic One Piece, `PermanentReading::$read` (remis à zéro par réflexion le temps d'une expérience, non
   commitée), ne rend rien de mesurable. Ce que le noyau de test tient pendant la projection de 152 points (environ
   1,3 Mo par point d'effet, rendu à l'arrêt du noyau) est l'état d'un service et non un `static` : il n'est pas
   nommé plus finement ici.

## Mesures

Rejouées dans le worktree, pile sans ports (`COMPOSE_FILE=compose.yaml:compose.override.yaml:var/compose.ports.yaml`),
après `make ast-generate`, `riftbound:index:build`, `make cyberpunk-ast-generate`, `make onepiece-ast-generate`,
`make onepiece-index-build`, la copie des images et `make db-test`. PHPUnit 12.5.31, PHP 8.4.26.

<a id="mesures-task-243-core"></a>
### `core` — le relevé avant et après

`make test-memory SUITE=core MEMORY_LIMIT=2G` (la limite de CE passage seul, pour que le relevé « avant » aille au
bout ; mêmes trois mots que la [task-240](task-240-la-memoire-que-les-tests-retiennent.md#t1-releve-240) : *retenu*
après `gc_collect_cycles()`, *pic vivant*, *pic réel* — celui que `memory_limit` compare).

| Passage | Tests | Retenu à la fin | Pic vivant | Pic réel | Durée |
|---|---|---|---|---|---|
| avant (`46c53d73e`) | 5 522, 5 notices, 3 sautés | 157,2 Mo | 381,9 Mo | **515 Mo** (517,5 en pointe) | 9 min 51 s |
| `OnePieceE2eFixturesTest` corrigé | 5 522, 5 notices, 3 sautés | 155,2 Mo | 286,1 Mo | 371 Mo | 9 min 54 s |
| + `CyberpunkJournalTest` corrigé | 5 522, 5 notices, 3 sautés | 155,2 Mo | 265,8 Mo | **343 Mo** | 9 min 36 s |

**Marge à 512 Mo : 169 Mo**, contre −3 avant. Mêmes 1 317 119 assertions dans les trois passages.

**Où le pic réel saute** (les classes après lesquelles `real_peak_mb` gagne 3 Mo ou plus, relevé
`var/test-memory/core.csv`) :

| Classe | Rang | Retenu avant elle (passage avant) | Pic vivant avant → après | Pic réel du passage avant → après |
|---|---|---|---|---|
| `Core\Card\Legality\CardLegalityTablesTest` (1er `bootKernel`) | 5 | 93,7 Mo | 116,3 → 117,5 | 96,5 → 166,5 (inchangé) |
| `OnePieceCardGame\…\OnePieceE2eFixturesTest` | 314 | 127,6 Mo | **381,9 → 201,8** | **239,0 → 426,7** puis 241,0 → 254,7 |
| `CyberpunkTCG\…\Drawing\CyberpunkAnalysisDrawingRenderTest` | 378 | 139,3 Mo | 231,6 → 198,6 | 434,4 → 455,0 puis 258,4 → 277,0 |
| `CyberpunkTCG\…\GameSetup\CyberpunkJournalTest` | 525 | 142,1 Mo | **291,1 → 198,1** | **459,0 → 513,0** puis aucun saut (281 → 281) |
| `Api\RulebookLocaleTest` | 539 | 152,8 Mo | 268,1 → 265,8 | 517,5 (déjà atteint) puis 287,5 → 333,0 |
| `Api\RulebookXrefIdentityTest` | 540 | 152,9 Mo | 268,3 → 265,8 | — puis 333,0 → 341,0 |

Les deux classes corrigées, jouées seules (`docker compose exec … phpunit <fichier>`, « Memory: » de PHPUnit, le réel) :

| Classe | Pic réel avant | Après | Durée dans `core` avant → après |
|---|---|---|---|
| `OnePieceE2eFixturesTest` (4 tests, 619 assertions) | 300,2 Mo | 100,5 Mo | 8,5 → 14,4 s (+6 s : un noyau par fichier de fixture) |
| `CyberpunkJournalTest` (7 tests, 50 912 assertions) | 202,5 Mo (le balayage seul) | 112,5 Mo (la classe entière) | 17,5 → 19,6 s |

Ce qui a été essayé sur `OnePieceE2eFixturesTest` avant le noyau par fichier, en gardant un seul noyau, mesuré sur le
test seul (pic réel 300,2 Mo) : `EntityManager::clear()` à chaque point → 298,5 ; + `doctrine.debug_data_holder`
remis à zéro → 284,2 ; + le tampon `fingers_crossed` de Monolog vidé, puis `PermanentReading::$read` remis à zéro →
aucun gain de plus. La mémoire grandit pendant `GameSessionPlayService::project()` des points d'effet (environ 3,3 Mo
par point) et ne se rend qu'à l'arrêt du noyau. Aucune de ces expériences n'est commitée.

**Les classes les plus lourdes restantes** (pic vivant dans le passage après) : `RulebookLocaleTest` et
`RulebookXrefIdentityTest` 265,8 Mo (l'import d'un règlement entier dans une transaction, le travail même du test),
`OnePieceE2eFixturesTest` 201,8, `CyberpunkAnalysisDrawingRenderTest` 198,6, `CyberpunkJournalTest` 198,1,
`CyberpunkInteractionsRenderTest` 187,8.

<a id="mesures-task-243-make-test"></a>
### `make test` entier, à 512 Mo

Lancé une fois, sans argument, de 12 h 19 à 13 h 11 (52 min) ; le bilan tel que la cible l'imprime :

```
=== make test : bilan par suite ===
  engine   vert               OK (5016 tests, 202097 assertions)
  cardast  vert               OK (509 tests, 26723 assertions)
  deck     vert               Tests: 936, Assertions: 66841, Skipped: 7.
  core     vert               Tests: 5522, Assertions: 1317119, PHPUnit Notices: 5, Skipped: 3.
```

| Suite | Durée | « Memory: » (réel) |
|---|---|---|
| `engine` | 43 min 08 s | 1,16 Go (trois tests de `GameSetup/` relèvent eux-mêmes la limite à 1 536 Mo, task-240) |
| `cardast` | 24 s | 160,5 Mo |
| `deck` | 31 s | 124,5 Mo |
| `core` | 8 min 18 s | **349 Mo** |

Sortie 0. **Le chemin rouge, rejoué** : `make test TEST_SUITES="nosuch deck"` imprime `nosuch ROUGE (sortie 1)
interrompue avant son bilan`, joue `deck` quand même, et sort en erreur. `make test-suites-check` : 11 983 = 5 016 +
509 + 936 + 5 522.

**Ce qui reste, et pourquoi ce n'est pas un rouge de cette fiche** :

- **les 5 notices PHPUnit de `core`** : `Undefined array key "producedBy"` dans
  `tests/Plugin/OnePieceCardGame/Ast/Golden/SharedPrecisionGoldenTest.php:48` (relevées par la
  [1.7.1](cyberpunk/E1-corpus/1.7.1-les-tests-du-catalogue-suivent-le-corpus-a-156-cartes.md#mesures-cyberpunk-e1-1-7-1)),
  hors de cette fiche, non corrigées ;
- **les 7 sautés de `deck`** : `DeckListPaginationTest` (4) et `DeckListPageTest` (3) se sautent eux-mêmes, la base
  de test ne portant que 18 decks Riftbound (« Moins de 26 decks en base de test »), un état de `make db-test` ;
  **les 3 de `core`** ne sont pas instruits ici (la 1.7.1 les attribue à la parité native, moteur natif non lancé) ;
- **`make stan` (19 erreurs) et `make cs-check` (9 fichiers)** sont rouges sur `main` dans `src/Core/Campaign/`,
  `src/Plugin/Riftbound/Campaign/`, `RiftboundCampaignCommand`, `CyberpunkNativeSimulator`,
  `CyberpunkNativeSimulateCommand` et leurs tests, les mêmes comptes que la 1.7.1 ; aucun dans les fichiers de cette
  fiche.

## Journal des .agent

Aucun `.agent/` ni `CLAUDE.md` touché (consigne de la fiche). La phrase à poser par Fable dans le bloc `## Commands`
de `CLAUDE.md`, à la place des lignes de `make test` :

```
make test                      # les quatre suites, un processus chacune ; un bilan par suite, sortie non nulle si l'une est rouge (ADR 0833)
make test SUITE=engine         # un seul domaine : engine | cardast | deck | core
```
