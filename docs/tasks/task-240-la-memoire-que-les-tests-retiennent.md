# Task 240 — La mémoire que les tests retiennent

**Cadrée le 2026-11-29**, sur la décision de Raulnet du même jour ([ADR 0459](../adr/0459-un-test-libere-dans-teardown-tout-ce-qu-il-tient-et-le-recree-dans-setup.md)). **Task d'OUTILLAGE de test**, transversale aux deux jeux, affectée à `opus-moteur` en worktree. Zéro ligne sous `src/` ; aucun schéma ; aucun comportement de test changé.

## Le fait qui la fonde

`make test SUITE=core` est rouge sur `main` depuis la E5/4.22 de One Piece (`e609d27a`) : « Allowed memory size of 536870912 bytes exhausted » vers 3 405 tests sur 3 449, dans `RulebookXrefIdentityTest` un passage, `RulebookLocaleTest` le suivant. Mesuré le 2026-11-29 :

| Passage | Résultat |
|---|---|
| `core` avant la 4.22 (`e9827e54`) | va au bout, 3 447 tests, le seul rouge connu `HomeConsoleTest` |
| `core` avec la 4.22 | mémoire épuisée vers 3 405 |
| `tests/Api/RulebookLocaleTest.php` et `RulebookXrefIdentityTest.php` seuls | 8 verts, 172,5 Mo |
| `tests/Plugin/OnePieceCardGame` seul | 3 218 verts, 485 Mo |

Les tests qui tombent ne sont pas ceux qui retiennent. La suite `engine` a touché la même limite deux fois (2026-11-13, `ResponseAuditPlayedSessionTest`), attribué alors au cache de test froid.

Relevé par `grep`, sans mesure, à refaire par l'agent :

| Dossier | Classes avec `setUp()` | Dont sans `tearDown()` |
|---|---|---|
| `tests/Plugin/OnePieceCardGame` | 32 | 3 |
| `tests/Plugin/Riftbound` | 46 | 18 |
| `tests/Core` | 8 | 3 |
| `tests/Api` | 6 | 0 |
| `tests/Controller` | 7 | 0 |

Une soixantaine de fichiers sous `tests/Plugin/OnePieceCardGame` portent un `private static` ; une trentaine n'ont pas de `tearDownAfterClass`, dont l'aide `Game/Setup/SetupGames.php` (le corpus compilé, l'arbitre). Six classes rejouent les soixante-dix parties du protocole (`Service/GameSetup/Step/DraftRanks::all()`).

## Livrable

**T1 — la mesure, avant toute correction.** Un relevé de la mémoire retenue classe par classe (`memory_get_usage()` après `gc_collect_cycles()`, à la fin de chaque classe de test) sur un passage entier de chacune des quatre suites, par une extension PHPUnit inscrite au bloc `<extensions>` de `phpunit.dist.xml` (vide aujourd'hui) et active sur demande seulement (une variable d'environnement, une cible `make test-memory`) ; son relevé dans `var/`. La fiche publie, par suite : le pic, la mémoire retenue à la fin, les vingt classes qui en retiennent le plus, et la part de ce que tiennent les instances contre celle des `static`. **L'agent s'arrête là et rend la mesure** : la suite se décide dessus.

**T2 — la règle de l'ADR 0459, pour toutes les suites.** Tout ce qu'une instance de test tient est libéré dans `tearDown`, où qu'il ait été posé ; ce dont un test a besoin est recréé dans `setUp`. **La forme est tranchée ([ADR 0466](../adr/0466-le-teardown-s-ecrit-dans-chaque-classe-de-test.md)) : un `tearDown` écrit dans chaque classe de test**, et un garde qui refuse une propriété d'instance qu'il ne libère pas — ni classe de base ni trait qui le ferait par réflexion. Une propriété typée non nullable se traite sans changer ce que le test éprouve (la rendre nullable, ou la désinitialiser) ; une valeur qu'un test lisait d'un test précédent est un défaut à nommer, pas à préserver. Un `tearDown` qui existe déjà appelle `parent::tearDown()` là où le parent en a un (un `KernelTestCase` éteint son noyau dans le sien).

**T3 — plus aucun `static` qui porte une donnée dans un test** ([ADR 0467](../adr/0467-un-test-unitaire-ne-partage-aucune-valeur-avec-un-autre.md)) : un test unitaire ne partage rien avec un autre, et ce qu'il reçoit est une fixture remise à neuf à chaque test. Chaque `private static` de donnée devient une valeur construite dans `setUp` et libérée dans `tearDown` ; une aide comme `SetupGames` devient un objet que le test crée. Le garde de la T2 refuse aussi un `static` de donnée dans `tests/` (une constante, une méthode statique sans état restent permises). **Les classes dont le partage était la raison d'être** — celles qui rejouent le corpus entier ou les soixante-dix parties une fois pour beaucoup d'assertions — ne sont pas des tests unitaires : l'agent les énumère avec leur coût (mémoire, durée, nombre de méthodes) et ce que coûterait de reconstruire à chaque test ; leur sort se décide avec Raulnet sur ces chiffres, AVANT de les toucher — *option A* : une suite à part, hors de `make test`, jouée par sa propre cible et au merge ; *option B* : une seule méthode de test par relevé, toutes ses assertions dedans ; *option C* : la vérification passe à la commande de mesure qui existe déjà (`make onepiece-draft-measure`, `make onepiece-ast-verify`).

**T4 — la mesure rejouée** : le même relevé après, suite par suite ; `make test` entier vert sous 512 Mo, la marge dite ; la durée de chaque suite avant et après.

## Critères d'acceptation

- `make test SUITE=core` va au bout sous 512 Mo ; `docker/php/conf.d/memory-limit.ini` n'est pas touché.
- `make test` entier : les mêmes comptes de tests qu'avant, aucun test retiré, sauté ni réécrit dans ce qu'il affirme ; `make test-suites-check` vert.
- Le pic de chaque suite avant et après, dans `## Mesures` ; un pic qui ne baisse pas est dit tel quel.
- `make stan`, `make cs-check`, `make docs-check`, `make rules-check` verts.

## Ce qui est tranché d'avance

- L'ADR 0459 : tout libérer dans `tearDown`, recréer dans `setUp` ; la limite n'est pas montée. L'ADR 0466 : un `tearDown` par classe.
- **Tous les tests PHP du dépôt, sans exception** : `tests/Core`, `tests/Plugin/*`, `tests/Api`, `tests/Controller`, `tests/Twig` et tout autre dossier de `tests/` — la T2 ne s'arrête pas aux classes que la mesure désigne, et son garde tient la règle pour les tests à venir.
- Rien sous `src/`. L'extension de mesure vit sous `tests/`.
- Les deux plugins sont traités chacun dans ses tests, sans aide commune entre eux (ADR 0064) ; ce qui est commun vit sous `tests/` hors des dossiers de plugin.
- Un test qui devient rouge parce qu'il dépendait d'un état laissé par un autre se corrige en recréant ce qu'il lui faut, jamais en rétablissant la fuite.

## Hors périmètre

Les tests JavaScript ; l'instabilité de `session-onepiece-journal.spec.js:208` ; le rouge connu `HomeConsoleTest`.
