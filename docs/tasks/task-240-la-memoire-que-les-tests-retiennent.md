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

**T2 — abandonnée le 2026-11-30** ([ADR 0468](../adr/0468-le-teardown-par-classe-est-abandonne-les-releves-des-parties-simulees-s-ecrivent-dans-un-json-compare-a-la-fin.md), qui remplace l'ADR 0466) : la T1 l'a mesuré, une instance part avec son test, un `tearDown` par classe rendrait 0 Mo. Aucun `tearDown` n'est écrit classe par classe, aucun garde sur les propriétés d'instance.

**T3 — plus aucun `static` qui porte une donnée dans un test** ([ADR 0467](../adr/0467-un-test-unitaire-ne-partage-aucune-valeur-avec-un-autre.md)) : un test unitaire ne partage rien avec un autre, et ce qu'il reçoit est une fixture remise à neuf à chaque test. Chaque `private static` de donnée, chaque `static` de fonction qui garde une valeur devient une valeur construite pour le test (dans `setUp`, ou là où le test la lit) ; une aide comme `SetupGames` devient un objet que le test crée. Un garde — un test sous `tests/`, hors des dossiers de plugin, rangé dans une suite — refuse une propriété `static` non constante et une variable `static` de fonction sous `tests/` (une constante, une méthode statique sans état restent permises).

**T3 bis — les relevés des soixante-dix parties s'écrivent dans un JSON, comparé à la fin** (ADR 0468). Les cinq classes à `$census` (`AnswerStepsTest`, `EffectCardsTest`, `EffectValuesTest`, `EffectStepsTest`, `OnePieceEffectRequestTest`) ne tiennent plus leur relevé dans un `static` : **une partie par test** (une paire du protocole et une graine, par un data provider qui ne rend que des scalaires), le test joue la partie, fait sur place ce qui se vérifie rang par rang, **ajoute au JSON le relevé de cette partie** — des scalaires et des tableaux, jamais un `GameState` — et ne garde rien ; **un dernier test relit le fichier entier et fait les comparaisons** qui portent sur les soixante-dix parties (comptes, listes attendues, la mesure `ONEPIECE_VALUES_MEASURE`). Le fichier vit sous `var/onepiece/` (gitignoré), un par classe, vidé avant la première partie. Le dernier test dit ce qui lui manque quand il est rejoué seul (un relevé absent ou incomplet est un échec nommé, pas un vert). `OnePieceSeatMaskTest::$states` suit la même forme si ses états se partagent entre tests, sinon la règle de la T3. L'agent choisit si une partie est jouée une fois par classe ou une fois pour les cinq (un relevé commun que chaque classe lit) et publie la durée et le pic des deux ; à égalité, une fois pour les cinq.

**T4 — la mesure rejouée** : le même relevé après, suite par suite ; `make test` entier vert sous 512 Mo, la marge dite ; la durée de chaque suite avant et après.

## Critères d'acceptation

- `make test SUITE=core` va au bout sous 512 Mo ; `docker/php/conf.d/memory-limit.ini` n'est pas touché.
- `make test` entier : aucune affirmation retirée, sautée ni affaiblie ; les comptes de tests bougent par la seule T3 bis (une partie par test, un test de comparaison par relevé), et l'écart est publié classe par classe ; `make test-suites-check` vert, son total mis à jour.
- Le pic de chaque suite avant et après, dans `## Mesures` ; un pic qui ne baisse pas est dit tel quel.
- `make stan`, `make cs-check`, `make docs-check`, `make rules-check` verts.

## Ce qui est tranché d'avance

- L'ADR 0459 : la limite n'est pas montée. L'ADR 0468 : pas de `tearDown` par classe (l'ADR 0466 est remplacé) ; les relevés des parties dans un JSON, une partie par test, la comparaison dans un dernier test. L'ADR 0467 : aucun `static` de donnée.
- **Tous les tests PHP du dépôt, sans exception** : `tests/Core`, `tests/Plugin/*`, `tests/Api`, `tests/Controller`, `tests/Twig` et tout autre dossier de `tests/` — la T3 ne s'arrête pas aux classes que la mesure désigne, et son garde tient la règle pour les tests à venir.
- Rien sous `src/`. L'extension de mesure vit sous `tests/`.
- Les deux plugins sont traités chacun dans ses tests, sans aide commune entre eux (ADR 0064) ; ce qui est commun vit sous `tests/` hors des dossiers de plugin.
- Un test qui devient rouge parce qu'il dépendait d'un état laissé par un autre se corrige en recréant ce qu'il lui faut, jamais en rétablissant la fuite.

## Hors périmètre

Les tests JavaScript ; l'instabilité de `session-onepiece-journal.spec.js:208` ; le rouge connu `HomeConsoleTest`.

## Mesures

<a id="t1-releve-240"></a>
### T1 — le relevé, avant toute correction (`main` `20d00574` + l'extension, 2026-11-29)

**Comment.** `make test-memory SUITE=… MEMORY_LIMIT=2G` : l'extension `tests/Support/PhpUnit/MemoryRecorderExtension.php`
(PHPUnit 12.5.31, PHP 8.4.26) écrit `var/test-memory/{suite}.csv`, une ligne par classe après `gc_collect_cycles()`.
**La limite est relevée à 2 Go pour CE passage seul** (`-d memory_limit=2G`), pour que `core` aille au bout ;
`docker/php/conf.d/memory-limit.ini` n'est pas touché. Trois mots, pour lire les chiffres :

- *retenu* : `memory_get_usage()` après le ramasse-miettes — les octets vivants ;
- *pic vivant* : `memory_get_peak_usage()` relevé à la fin de chaque test (PHPUnit 12 le remet à zéro à chaque
  `Test\Prepared`, `DispatchingEmitter::testPrepared()`) ;
- *pic réel* : `memory_get_usage(true)` — les blocs pris au système. **C'est lui que `memory_limit` compare**
  (`zend_alloc.c` confronte la demande à `real_size`), et c'est lui que PHPUnit imprime en « Memory: ». Le réel ne
  redescend presque pas : un pic de 140 Mo laisse ses blocs au processus.

| Suite | Tests | Classes | Avant le 1er test | dont construction de la suite | Retenu à la fin | Pic vivant | Pic réel | Durée |
|---|---|---|---|---|---|---|---|---|
| `core` | 3 449 | 329 | 71,7 Mo | 52,1 Mo | **306,9 Mo** | 425,1 Mo | **511 Mo** | 4 min 25 s |
| `engine` | 4 932 | 524 | 84,6 Mo | 65,0 Mo | 181,4 Mo | 1 106,4 Mo | 1,16 Go | 47 min 17 s |
| `cardast` | 509 | 53 | 27,1 Mo | 7,5 Mo | 105,4 Mo | 137,1 Mo | 169 Mo | 12 s |
| `deck` | 853 | 67 | 31,2 Mo | 11,6 Mo | 99,4 Mo | 117,5 Mo | 129 Mo | 16 s |

`core` : 3 449 tests, un rouge (`HomeConsoleTest`, connu, hors périmètre), 3 notices PHPUnit. `engine` : vert ; ses
dernières minutes ont tourné à côté des mesures de construction ci-dessous (même conteneur, 16 cœurs), sa durée est
donc un majorant. L'amorçage (PHPUnit + `tests/bootstrap.php`) pèse 19,6 Mo dans les quatre.

**`engine` ne passe que parce que trois de ses tests montent la limite eux-mêmes** —
`ini_set('memory_limit', '1536M')` dans `PlaysEverythingTest`, `ChainSeatTest`, `ChainCommittedPaymentTest` (le
premier depuis la task-182). Le passage s'exécute donc sous 1,5 Go dès sa 200e classe. Mesuré : `PlaysEverythingTest`
monte seul à 1 106 Mo vivants ; `GameSessionOnePieceEffectTest`, qui ne touche pas la limite, à 520 Mo vivants dans
la suite et **493 Mo réels joué seul** (1 test, 58 s, vert) — dans la suite, il passe grâce à la limite qu'un autre
test a laissée. Avant la 200e classe, le pic réel d'`engine` est 491 Mo (`ResponseAuditPlayedSessionTest`, l'incident
du 2026-11-13). C'est une entorse au point 4 de l'ADR 0459, non touchée par la T1.

<a id="t1-instances-240"></a>
### Ce que tiennent les instances : rien après leur test (mesuré)

Le fait de départ « PHPUnit garde chaque instance de `TestCase` jusqu'à la fin du processus » **est faux pour la
version installée**. `PHPUnit\Framework\TestSuite::run()` (12.5.31) vide `$this->tests`, puis dépile chaque test
(`array_pop`) avant de le jouer : une fois joué, plus rien ne le référence. Sonde mesurée (une classe de deux tests, le
premier pose 50 Mo dans une propriété d'instance et garde une `WeakReference` sur lui-même) : au second test de la
MÊME classe, la référence est déjà nulle et la mémoire est redescendue à 19,8 Mo. **Une propriété d'instance ne vit
que le temps de son test** : elle compte dans le pic de ce test, jamais dans le retenu.

<a id="t1-core-240"></a>
### `core` — les vingt plus gros écarts, et ce qui les tient

Écart = retenu à la fin de la classe moins retenu à la fin de la précédente. Les quatre colonnes de droite donnent
l'écart de la MÊME classe dans quatre passages d'expérience non commités ([plus bas](#t1-experience-240)) : les
`static` des classes de test remis à leur valeur par défaut à la fin de chaque classe ; les mêmes plus ceux des aides
de `tests/` et de `src/` ; `opcache.enable_cli=1` (le code compilé sort du tas) ; les deux. **La colonne qui tombe à
zéro nomme la cause.**

| # | classe | tests | écart (Mo) | cumul | statics remis | + aides et src | opcache | les deux |
|---|---|---|---|---|---|---|---|---|
| 1 | `Core\Card\Legality\CardLegalityTablesTest` | 7 | 21,5 | 21,5 | 21,5 | 21,5 | 4,9 | 4,9 |
| 2 | `OnePieceCardGame\Resources\CardAstContractFixturesTest` | 62 | 19,2 | 40,8 | −0,1 | −0,1 | 19,2 | −0,1 |
| 3 | `OnePieceCardGame\Resources\CardAstSchemaTest` | 97 | 19,2 | 59,9 | −0,2 | −0,2 | 19,2 | −0,2 |
| 4 | `OnePieceCardGame\Service\GameSetup\OnePieceSeatMaskTest` | 6 | 9,5 | 69,4 | 0,0 | 0,0 | 9,5 | 0,0 |
| 5 | `OnePieceCardGame\Game\Battle\BattleTest` | 27 | 8,7 | 78,1 | 8,7 | 5,6 | 3,8 | 0,8 |
| 6 | `OnePieceCardGame\Service\GameSetup\Step\EffectStepsTest` | 8 | 7,2 | 85,3 | 0,0 | 0,0 | 7,2 | 0,0 |
| 7 | `OnePieceCardGame\Service\GameSetup\Step\AnswerStepsTest` | 5 | 6,5 | 91,8 | 1,1 | 1,0 | 5,8 | 0,3 |
| 8 | `OnePieceCardGame\Ast\Assembly\AttackConditionsReadingsTest` | 11 | 6,2 | 98,0 | 6,2 | 6,2 | 3,2 | 3,2 |
| 9 | `OnePieceCardGame\Service\GameSetup\Step\EffectCardsTest` | 11 | 5,5 | 103,5 | 0,1 | 0,1 | 5,4 | 0,0 |
| 10 | `OnePieceCardGame\Ast\Instruction\ActorCauseZoneTest` | 13 | 4,6 | 108,1 | 0,0 | 0,0 | 4,5 | 0,0 |
| 11 | `OnePieceCardGame\Ast\Cost\OnePieceCostParserTest` | 32 | 4,5 | 112,5 | −0,1 | −0,1 | 4,5 | −0,1 |
| 12 | `OnePieceCardGame\Ast\Selector\OnePieceSelectorParserTest` | 69 | 4,2 | 116,8 | −0,1 | −0,1 | 4,2 | −0,1 |
| 13 | `Api\CardCatalogControllerTest` | 10 | 4,2 | 121,0 | 4,2 | 4,2 | 0,8 | 0,8 |
| 14 | `OnePieceCardGame\Ast\Assembly\SchemaOneFiveReadingsTest` | 11 | 3,3 | 124,3 | 3,3 | 3,3 | 3,3 | 3,3 |
| 15 | `OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenterTest` | 46 | 3,3 | 127,5 | −0,1 | −0,1 | 3,3 | −0,1 |
| 16 | `OnePieceCardGame\Ast\Lexing\OnePieceTextLexerTest` | 50 | 3,2 | 130,7 | −0,1 | −0,1 | 3,2 | −0,1 |
| 17 | `OnePieceCardGame\Ast\Golden\SecondSetGoldenTest` | 31 | 3,0 | 133,7 | 2,0 | 2,0 | 3,0 | 2,0 |
| 18 | `OnePieceCardGame\Ast\Assembly\RetainedCardsTest` | 5 | 2,8 | 136,5 | 2,8 | 2,8 | 2,8 | 2,8 |
| 19 | `OnePieceCardGame\Ast\Assembly\EnteredCardsTest` | 4 | 2,8 | 139,3 | 2,8 | 2,8 | 2,8 | 2,8 |
| 20 | `OnePieceCardGame\Ast\Assembly\ReadableFormsTest` | 12 | 2,7 | 142,0 | 2,7 | 2,7 | 2,7 | 2,7 |

Les causes, **mesurées** par la colonne qui s'annule, **lues** dans le code pour le nom de la valeur :

- **`static` de la classe de test, jamais libéré** — 2 et 3 (`$corpus`, le corpus en tableau, 19,4 Mo chacun : deux
  copies du même fichier), 4 (`$states`), 6 (`$census`, sans `tearDownAfterClass`), 7 et 9 (`$power`, un
  `CurrentPower` d'environ 5,4 Mo : leur `tearDownAfterClass` ne libère que `$census`), 10 à 12, 15, 16 (parseurs,
  lexique et faces gardés par la classe ou par sa base `InstructionTestCase` / `SelectorTestCase`).
- **`static` DE FONCTION** (`static $assembler = null;` dans une méthode) — 8, 14, 17 à 20 : aucune des trois
  expériences ne les touche, et c'est la preuve. La réflexion ne sait pas remettre à zéro une variable statique de
  fonction, `tearDownAfterClass` ne l'atteint pas sans réécrire la méthode. Mesuré à part (construction identique à
  `RetainedCardsTest::assemble()`) : **2,8 Mo et 0,13 s par assembleur**. 35 classes de
  `tests/Plugin/OnePieceCardGame/Ast` en gardent un ; leur somme d'écarts reste à **82,8 Mo** quand tout le reste est
  libéré et le code sorti du tas.
- **Code compilé et premier noyau Symfony** — 1 (le premier `bootKernel()` du passage : 16,6 Mo de ses 21,5 sont du
  code), 13, et la part « opcache » de 5. Sans opcache en CLI (`opcache.enable_cli => Off`), chaque classe chargée
  reste dans le tas jusqu'à la fin : **77,5 Mo du retenu final de `core` sont du code** (306,9 → 229,5 Mo sous
  opcache). Ce n'est la fuite d'aucun test, et aucun `tearDown` n'y touche.
- **Aides partagées de `tests/` et caches de `src/`** — 5 (`SetupGames::$corpus`, `PermanentReading::$read`, que
  toute la famille `Game/` lit) : leur remise à zéro à chaque classe ne rend que **3,4 Mo** sur toute la suite.
- **Data provider** : aucun des vingt — ils pèsent avant le premier test ([ci-dessous](#t1-providers-240)).
- **Propriété d'instance jamais libérée** : aucune, par construction ([ci-dessus](#t1-instances-240)).

<a id="t1-providers-240"></a>
### Avant le premier test — ce que coûtent les data providers

PHPUnit appelle TOUS les providers en construisant la suite, avant `ExecutionStarted`, et range chaque jeu de données
dans l'instance de test qui le recevra ; l'instance, et ses données avec elle, part après son test. Mesuré sur `core` :
**52,1 Mo** entre l'amorçage et le premier test, dont 33,3 Mo sous opcache — donc **~19 Mo de code de test compilé** ;
les 128 providers de `core` laissent **15,9 Mo** à la sortie de leur appel (sonde sur `DataProviderMethodFinished`,
0,34 s en tout, le plus lourd 0,82 Mo : `FifteenthSetGoldenTest::testTheArtifactIsTheGoldenOne`) ; le reste, ~17 Mo,
est l'arbre des 3 449 instances et de leurs métadonnées. `engine` : 65,0 Mo avant le premier test, 3,6 Mo laissés par
ses 121 providers. **Les providers ne font pas franchir la limite** : ce qu'ils posent est payé une fois et rendu au
fil du passage.

<a id="t1-512-240"></a>
### Pourquoi `core` franchit 512 Mo depuis la E5/4.22

Le passage meurt sur le **réel**, pas sur le vivant. Mesuré :

- quand `RulebookLocaleTest` commence (classe 324 sur 329), `core` **retient 303,1 Mo** et a déjà pris **489 Mo réels**
  au système ;
- ces 489 Mo viennent des deux pics des relevés des soixante-dix parties : `AnswerStepsTest` (423,8 Mo vivants, le réel
  passe à 479 Mo) et `EffectCardsTest` (425,1 Mo, 483 Mo réels) ; leur `$census` (142 et 136 Mo) est libéré par
  `tearDownAfterClass`, mais les blocs restent au processus ;
- `RulebookLocaleTest` et `RulebookXrefIdentityTest` travaillent sur 113 Mo vivants (303 → 416 Mo), et le réel arrive à
  **507 puis 511 Mo** — sous 512 Mo à 1 Mo près dans ce passage-ci, au-dessus dans ceux du 2026-11-29 selon l'ordre des
  blocs.

La E5/4.22 n'a pas posé un gros coupable : elle a ajouté des tests aux relevés de parties (`EffectValuesTest` +155
lignes, `EffectCardsTest`) et les quelques Mo qui manquaient. **Lu, non mesuré** : le relevé n'a pas été rejoué sur
`e9827e54`. La réponse chiffrée : **306,9 Mo retenus, dont ~95 Mo de `static` de classes de test, ~83 Mo de `static`
de fonction, ~78 Mo de code compilé, ~3 Mo d'aides et de caches de `src/`, le reste (~50 Mo) l'amorçage, les providers
et le premier noyau** — plus 113 Mo de travail des tests du règlement, sur un réel que les deux relevés de 140 Mo ont
déjà porté à 483 Mo.

<a id="t1-experience-240"></a>
### L'expérience — ce que rend chaque geste (non commitée, annulée)

Passages entiers de `core`, `-d memory_limit=2G`, même base, même ordre. Les variantes 2 à 5 passent par une extension
et une configuration d'expérience jamais suivies (`phpunit.t240.xml`, `var/t240/`) ; la 6e ajoute à la main quatre
`tearDownAfterClass` (`CardAstContractFixturesTest::$corpus`, `CardAstSchemaTest::$corpus`,
`OnePieceSeatMaskTest::$states`, `EffectStepsTest::$census`), retirés par `git checkout` après le passage.

| Variante | Retenu à la fin | Pic vivant | Pic réel | Rendu (réel) | Durée |
|---|---|---|---|---|---|
| 1. référence | 306,9 Mo | 425,1 Mo | 511 Mo | — | 266 s |
| 2. `static` des classes de test remis à la fin de chaque classe | 212,3 Mo | 347,4 Mo | 425 Mo | **−86 Mo** | 245 s |
| 3. + aides de `tests/` et caches de `src/` | 208,9 Mo | 347,3 Mo | 421 Mo | −90 Mo | 254 s |
| 4. `opcache.enable_cli=1` seul | 229,5 Mo | 356,0 Mo | 438 Mo | −73 Mo | 229 s |
| 5. 3 + 4 | 130,0 Mo | 276,9 Mo | 348 Mo | −163 Mo | 240 s |
| 6. quatre `tearDownAfterClass` à la main | 258,4 Mo | 378,4 Mo | 467 Mo | **−44 Mo** | 271 s |

Les mêmes comptes partout (3 449, un rouge `HomeConsoleTest`, 3 notices). Quatre lignes écrites à la main rendent
48,6 Mo retenus et 44 Mo réels : `core` repasse sous 512 Mo avec 45 Mo de marge ; la variante 2 en laisse 87. Aucune
ne touche aux `static` de fonction (~83 Mo).

<a id="t1-statics-240"></a>
### L'inventaire des `static` de donnée sous `tests/` (ADR 0467)

Relevé par analyse du source (non suivi) : **150 déclarations dans 85 fichiers**, toutes sous `tests/Plugin/` — aucune
dans `tests/Core`, `tests/Api`, `tests/Controller`, `tests/Twig`, `tests/Command`. **8** sont libérées par un
`tearDownAfterClass`.

| Dossier | Propriétés `static` | `static` de fonction | Ce qu'elles portent |
|---|---|---|---|
| `Plugin/OnePieceCardGame/Ast` | 56 | 34 | 37 × `?TrackedCardCorpus $corpus` (les faces, paresseuses) ; 34 × `static $assembler` ; parseurs, lexeur, segmenteur, faces, schéma |
| `Plugin/OnePieceCardGame/Service` | 11 | 0 | 5 × `$census` (les relevés des soixante-dix parties), 4 × `?CurrentPower $power`, `$states`, `$rules` |
| `Plugin/OnePieceCardGame/Resources` | 8 | 0 | 4 × `$corpus` (le corpus en tableau), `$texts`, `$rules` |
| `Plugin/OnePieceCardGame/Game` | 1 | 0 | `SetupGames::$corpus` (`TrackedCorpus`) — lu par 83 appels dans 49 fichiers |
| `Plugin/OnePieceCardGame/Deck`, `Query` | 1 | 1 | `$keywordIds`, `static $cards` |
| `Plugin/Riftbound/Ast` | 28 | 0 | 7 × `$cards` + 7 × `?AstAssembler` (posés en `setUpBeforeClass`), deux `InteractionIndex`, `ChainYield`, `ChainCeiling`, les tables d'`EffectEventMapTest` |
| `Plugin/Riftbound/Game`, `Service`, `Scenario`, `Analyzer` | 6 | 4 | des compteurs (`$placed`, `$count`), `BeliefServiceTest::$game`, `AgreementReaderTest::$base`, `DeclaredCorpusPathsTest::$baseline`, `static $corpus` de `RiftboundCardTypeRepairTest` |

Les compteurs (`$placed`, `$count`, 5 déclarations) portent un état et non une donnée : un test qui lit un
identifiant laissé par un autre dépend de l'ordre, l'ADR 0467 les vise aussi. **Hors `tests/`** : deux caches de
`src/` (`PermanentReading::$read`, `TagVocabulary::$originIdByLabel`), mesurés à quelques Mo, hors périmètre.

**Leur poids et UNE reconstruction** — mesurés un par un dans un processus neuf (la méthode qui remplit la valeur est
appelée, puis rappelée après remise à zéro ; « tenu » = mémoire vivante gardée, données seules au second appel) :

| Valeur | Tenu (données) | Une reconstruction | Qui la lit |
|---|---|---|---|
| `AnswerStepsTest::$census` | 142,3 Mo | 13,3 s | ses 5 tests |
| `EffectCardsTest::$census` | 135,6 Mo | 14,3 s | ses 11 tests |
| `EffectValuesTest::$census` | 41,3 Mo | 13,6 s | ses 9 tests |
| `OnePieceEffectRequestTest::$census` | 14,1 Mo | 20,1 s | ses 3 tests |
| `EffectStepsTest::$census` | 7,3 Mo | 13,3 s | ses 8 tests |
| `OnePieceSeatMaskTest::$states` | 9,5 Mo | 3,9 s | ses 6 tests |
| `CardAstContractFixturesTest::$corpus`, `CardAstSchemaTest::$corpus` | 19,4 Mo chacun | 0,02 s | 62 et 97 tests |
| `static $assembler` (un des 35) | 2,8 Mo | 0,13 s | 609 tests en tout |
| `SetupGames::$corpus` (lu en entier, 3 001 cartes) | 3,1 Mo | 0,03 s | 83 appels, 49 fichiers |
| `TrackedCardCorpus` (toutes les faces) | 1,7 Mo | 0,03 s | 37 classes |
| `SetupGames::referee()` (non gardé : rebâti à chaque appel) | 3,5 Mo | 0,02 s | — |
| Riftbound `MechanicFacetTest::setUpBeforeClass` | 0,1 Mo (11,1 Mo au premier appel, code compris) | 0,39 s | 15 tests |
| Riftbound `InteractionIndexTest::setUpBeforeClass` | 0,1 Mo (5,1 Mo) | 0,32 s | 23 tests |
| Riftbound `AdditionalCostPhaseTest::setUpBeforeClass` | 1,1 Mo (6,0 Mo) | 0,01 s | 5 tests |

**Reconstruire à chaque test — EXTRAPOLATION**, une reconstruction × (tests − 1), rien de joué : les cinq `$census`
ajouteraient 53 + 143 + 109 + 40 + 93 s, `$states` 19 s, les 35 assembleurs 75 s, les deux corpus en tableau 3 s,
Riftbound ~13 s : **`core` passerait de ~4 min 25 s à ~13 min**, dont 438 s pour les cinq `$census` seuls ; `cardast`
gagnerait ~13 s. Le reste est sous la seconde.

<a id="t1-partage-240"></a>
### Les classes dont le partage est la raison d'être

Celles qui construisent une fois le relevé des soixante-dix parties (`DraftRanks::all()`) ou du corpus entier pour
beaucoup d'assertions. Durée de la classe dans le passage de référence ; sa construction est au tableau précédent.

| Classe | Méthodes de test | Durée | Pic vivant | Ce qu'elle rejoue |
|---|---|---|---|---|
| `OnePieceCardGame\Service\GameSetup\Step\AnswerStepsTest` | 5 | 17,1 s | 423,8 Mo | les 70 parties |
| `…\Step\EffectCardsTest` | 11 | 16,0 s | 425,1 Mo | les 70 parties (deux appels à `DraftRanks::all()`) |
| `…\Step\EffectValuesTest` | 9 | 14,9 s | 343,6 Mo | les 70 parties (deux appels) |
| `…\Step\EffectStepsTest` | 8 | 13,8 s | 315,9 Mo | les 70 parties |
| `…\GameSetup\OnePieceEffectRequestTest` | 3 | 23,4 s | 285,3 Mo | les 70 parties |
| `…\GameSetup\OnePieceSeatMaskTest` | 6 | 4,5 s | 282,5 Mo | des parties jouées, leurs états |
| `OnePieceCardGame\Resources\CardAstContractFixturesTest` | 62 (provider) | 0,2 s | 249,3 Mo | le corpus en tableau |
| `OnePieceCardGame\Resources\CardAstSchemaTest` | 97 (provider) | 0,2 s | 268,5 Mo | le corpus en tableau |

Les six premières font **89,7 s sur 266** (34 % de `core`) et portent les deux pics qui montent le réel. Les deux
dernières ne coûtent que 19,4 Mo et 0,02 s par construction : reconstruites à chaque test, elles ne posent pas de
question de durée. Les 35 classes d'AST à `static $assembler` n'en sont pas : l'assembleur est un outil, pas un relevé.
Côté `engine`, aucune classe ne partage un relevé par `static` ; ses coûts sont par test — `PlaysEverythingTest`
(6 tests, 413 s, 1 106 Mo), les `Api\GameSessionOnePiece*` (1 à 5 tests, 36 à 128 s chacune, jusqu'à 520 Mo).

<a id="t1-t2-240"></a>
### Ce que la T2 (un `tearDown` par classe, ADR 0466) toucherait — compté

Analyse du source (non suivie) : une propriété d'instance déclarée dans une classe `*Test.php`, et un `tearDown()` qui
la remet à `null` ou l'`unset` — faute de quoi elle est « à libérer ».

| Dossier | Classes | Avec propriétés d'instance | dont avec un `tearDown` | Classes à toucher | Propriétés à libérer | Typées non nullables / propriétés |
|---|---|---|---|---|---|---|
| `tests/Api` | 85 | 54 | 42 | 52 | 93 | 92 / 111 |
| `tests/Controller` | 16 | 11 | 11 | 7 | 12 | 12 / 19 |
| `tests/Core` | 45 | 10 | 7 | 10 | 15 | 14 / 15 |
| `tests/Plugin/OnePieceCardGame` | 292 | 39 | 32 | 39 | 79 | 75 / 79 |
| `tests/Plugin/Riftbound` | 532 | 57 | 32 | 57 | 70 | 63 / 70 |
| `tests/Plugin/Magic` | 1 | 1 | 0 | 1 | 1 | 1 / 1 |
| `tests/Twig` | 2 | 2 | 0 | 2 | 2 | 2 / 2 |
| `tests/Command` | 1 | 1 | 1 | 1 | 1 | 1 / 1 |
| **Total** | **974** | **175** | **125** | **169** | **273** | **260 / 298** |

140 classes ont déjà un `tearDown` (le plus souvent l'extinction d'un noyau) ; 125 d'entre elles portent des
propriétés et sont à compléter. Aucune propriété n'est `readonly`. **Ce que la T2 libérerait du retenu, d'après la
mesure : 0 Mo** — une instance part avec son test — et au plus ce que chaque test tient pendant qu'il tourne. Elle tient
la règle ; elle ne règle pas le dépassement de `core`.

Le garde proposé : **un test sous `tests/`, hors des dossiers de plugin**, qui parcourt chaque `*Test.php` et, pour
chaque classe concrète de `TestCase`, lit par réflexion ses propriétés d'instance DÉCLARÉES par elle
(`getProperties()` filtré sur `getDeclaringClass()`), puis refuse celle que le corps de son `tearDown()` (lu par
`token_get_all`) ne remet pas à `null` ni n'`unset`, en nommant classe et propriété ; le même test refuse, pour la T3,
une propriété `static` non constante et une variable `static` de fonction sous `tests/`. Rangé dans une suite pour que
`make test-suites-check` le compte.

**Ce que ni la T2 ni un `tearDownAfterClass` ne couvrent** : les `static` de fonction (~83 Mo, 39 déclarations, dont
35 assembleurs) ; le code compilé (~78 Mo, que seul `opcache.enable_cli` sortirait du tas — un réglage d'image, pas une
règle de test) ; le premier noyau Symfony ; les caches `static` de `src/` (hors périmètre).

<a id="t3bis-240"></a>
### T3 bis — les relevés des soixante-dix parties dans un JSON (`main` `58c6c058` + la tranche, 2026-11-30)

**La forme.** Les cinq `$census` deviennent cinq **relevés** (`Step/DraftSurvey` : `rank()` affirme sur place,
`record()` rend des scalaires et des tableaux, `compare()` fait les comparaisons d'ensemble) : `AnswerSurvey`,
`EffectCardsSurvey`, `EffectValuesSurvey`, `EffectStepsSurvey`, `GameSetup/EffectRequestSurvey`. **Une seule classe,
`Step/SeventyGamesTest`, joue chaque partie une fois pour les cinq** : 70 tests `test_a_game_is_read_rank_by_rank_and
_recorded` (provider `DraftRanks::games()`, deux listes et une graine), chacun lit ses rangs par les cinq relevés et
ajoute son relevé à `var/onepiece/seventy-games.json` (`Step/DraftRecords`), puis cinq comparaisons, une par fiche,
relisent le fichier entier. Le fichier est vidé par `setUpBeforeClass` (une méthode statique sans état) : rejouée seule,
une comparaison échoue en nommant les parties qui manquent (« 70 of the 70 games have no record in … — replay the class
whole », vérifié). `OnePieceSeatMaskTest::$states` se partageait entre six tests : même forme, une partie par test
(21 parties, `var/onepiece/seat-mask.json`) et une comparaison. Les tests qui voulaient **le premier rang** d'une sorte
(les rangs de base des cartes arrangées, le premier rang qui bouge une DON!!, l'état 200, le premier `[Déclenchement]`…)
jouent les parties dans l'ordre jusqu'à lui (`DraftRanks::all()`, paresseux) : une fixture refaite à chaque test, le même
rang qu'avant.

**L'équivalence, mesurée.** Les sept fichiers de mesure (`ONEPIECE_ANSWER_MEASURE`, `ONEPIECE_CARDS_MEASURE` × 3,
`ONEPIECE_VALUES_MEASURE`, `ONEPIECE_MASK_MEASURE` × 2) écrits par les classes d'avant (rejouées depuis `main`) et par
celles d'après sont **identiques octet pour octet** (`md5sum`).

**Une fois par classe contre une fois pour les cinq** — chaque variante seule, dans un processus neuf (`phpunit` sur le
fichier, deux passages) ; la variante « par classe » a été écrite pour la mesure (cinq classes à un relevé chacune) et
retirée :

| Variante | Tests | Durée | Pic réel (« Memory: ») |
|---|---|---|---|
| une fois par classe (5 × 70 parties) | 355 | 83,7 s · 80,9 s | 62,5 Mo |
| **une fois pour les cinq** (70 parties) | 75 | **24,2 s · 23,6 s** | **60,5 Mo** |

Pas d'égalité : le pic est le même à 2 Mo près, la durée tombe au tiers. **Une fois pour les cinq.**

**Dans `core`** (`make test-memory SUITE=core MEMORY_LIMIT=2G`, même conteneur) :

| Passage | Tests | Retenu à la fin | Pic vivant | Pic réel | Durée | Les six classes |
|---|---|---|---|---|---|---|
| `main` `58c6c058` | 3 464 | 306,1 Mo | 419,0 Mo (`EffectCardsTest`) | **505 Mo** | 215,7 s | 72,1 s |
| + T3 bis | 3 539 | 279,7 Mo | 389,4 Mo (`RulebookLocaleTest`) | **453 Mo** | 177,9 s | 32,0 s (+ `SeventyGamesTest`) |

Le rouge connu `HomeConsoleTest` et les 3 notices PHPUnit, dans les deux. Le plus haut pic vivant n'est plus un relevé :
`SeventyGamesTest` monte à 296,5 Mo (une partie à la fois), `RulebookLocaleTest` à 389,4 Mo sur ce qui reste retenu.

**Les comptes, classe par classe** (`core`, +75) : `SeventyGamesTest` +75 (70 parties, 5 comparaisons) ;
`OnePieceSeatMaskTest` 6 → 27 (21 parties et une comparaison à la place d'un test) ; `AnswerStepsTest` 5 → 1 ;
`EffectCardsTest` 11 → 4 ; `EffectValuesTest` 9 → 4 ; `EffectStepsTest` 8 → 5 ; `OnePieceEffectRequestTest` 3 → 1.

<a id="t3bis-affirmations-240"></a>
### T3 bis — chaque affirmation d'avant, et où elle vit

« Partie » = `SeventyGamesTest::test_a_game_is_read_rank_by_rank_and_recorded` (ou le test d'une partie de
`OnePieceSeatMaskTest`), par le relevé nommé ; « comparaison » = le test de comparaison de la fiche. **Renforcée** : ce
qui ne se vérifiait que sur le premier rang trouvé se vérifie maintenant sur chaque rang de chaque partie, et « il en
existe au moins un » passe à la comparaison avec le même message.

| Classe · test d'avant | Affirmation | Où elle vit |
|---|---|---|
| `AnswerStepsTest` · `…said_in_full_by_what_it_chose` | `partial` ⇔ le rang touche autre chose que la résolution ; les `choose` attendus | partie (`AnswerSurvey::saidInFull`) |
| | plus de 1 000 réponses dites en entier | comparaison `test_the_answers_of_the_seventy_games` |
| `AnswerStepsTest` · `…writes_its_line_in_both_languages` | la clef et les deux textes de chaque réponse | partie (`AnswerSurvey::line`) |
| | les six clefs vues | comparaison |
| `AnswerStepsTest` · `…secret_zone_is_its_place…` | les cartes servies à chacun, pur (sur le premier rang trouvé) | partie, **renforcée** (chaque rang) |
| | au moins une carte d'une zone secrète | comparaison, même message |
| `AnswerStepsTest` · `…the_seventy_games_are_measured` | `ranks > 0`, la mesure `ONEPIECE_ANSWER_MEASURE` | comparaison |
| `AnswerStepsTest` · `…an_order_chosen…` | (tablier arrangé) | inchangé, `AnswerStepsTest` |
| `EffectCardsTest` · `…said_in_full_on_the_seventy_games` | rang imposé, le K.O. avant le déplacement | partie (`EffectCardsSurvey::inFull`) |
| | aucun rang régressé, moins de `partial`, les neuf routes | comparaison `test_the_cards_the_effects_of_the_seventy_games_move` |
| `EffectCardsTest` · `…the_don_of_a_character_knocked_out…` | DON!! `given → rested` (sur le premier rang trouvé) | partie, **renforcée** ; « au moins un » en comparaison |
| `EffectCardsTest` · `…served_as_each_reader_may_see_it` | caché ⇔ lecteur adverse et zone secrète, pur, formes des places | partie (`readers`) |
| | `deck>hand hidden` et `deck>trash` vus | comparaison |
| `EffectCardsTest` · `…each_line…names_no_hidden_card` | aucune ligne `effect.draw` ne nomme sa carte (sur la première de chaque clef) | partie, sur la première de chaque clef de CHAQUE partie |
| | les onze textes, ceux de la première ligne des soixante-dix parties | comparaison (la première partie qui porte la clef) |
| `EffectCardsTest` · `…a_search_reveals_is_shown_to_both_seats…` | `reveal` avant le déplacement, les numéros, la ligne | partie (`reveal`) |
| | au moins un rang, la mesure `search-reveal` | comparaison |
| `EffectCardsTest` · `…no_card_chosen_and_a_search_without_reveal…` | pas de `reveal`, la carte cachée à l'autre | partie (`noReveal`) |
| | les deux cas vus, la mesure `search-unrevealed` | comparaison |
| `EffectCardsTest` · `…the_seventy_games_are_measured` | `ranks > 0`, la mesure `effect-cards` | comparaison |
| `EffectCardsTest` · verbes non joués, `shuffle`, `trashed_is_no_ko`, `private_again_at_the_next_rank` | (rangs réels arrangés) | inchangés, `EffectCardsTest` ; le rang de base, le premier des soixante-dix, joué jusqu'à lui |
| `EffectValuesTest` · `…each_form…with_its_line` | chaque rang qui pose dit en entier | partie (`EffectValuesSurvey::posedRank`) |
| | les huit textes (le premier de chaque clef), les treize formes | comparaison `test_the_values_the_effects_of_the_seventy_games_pose` |
| `EffectValuesTest` · `…served_to_every_reader_and_a_reading_is_pure` | les trois lecteurs, pur, marque de joueur vide, `until` | partie |
| `EffectValuesTest` · `…falls_by_its_expire…` | les huit `modifies` qui tombent | comparaison |
| `EffectValuesTest` · `…an_once_per_turn_used…` | `once_per_turn` / `this_turn`, le nom de l'effet voisin, à chaque rang | partie (`marks`) |
| | plus de 500 marques, dont en rang `partial` | comparaison |
| | (rang arrangé) la marque cachée avec sa carte | `EffectValuesTest::test_an_once_per_turn_used_is_hidden_with_its_card` |
| `EffectValuesTest` · `…each_route_of_a_don…` | fait nul, pur, trois lecteurs, le siège de l'effet | partie (`donRank`) |
| | les quatre routes, leurs cartes, les trois lignes | comparaison |
| `EffectValuesTest` · `…the_seventy_games_are_measured` | 18 793 rangs, la mesure `effect-values` | comparaison |
| `EffectValuesTest` · formes non jouées, Refresh, routes non jouées | (rangs réels arrangés) | inchangés ; les rangs de base joués jusqu'à eux |
| `EffectStepsTest` · `…every_window…` | l'`effect` servi = ce que l'état dit, ses lignes, leurs textes, **sur le premier rang des soixante-dix parties** par fenêtre (`executed` d'abord) | comparaison `test_the_windows_the_seventy_games_open`, sur le relevé scalaire du premier rang de chaque fenêtre de chaque partie, la même sélection |
| | les douze fenêtres | comparaison |
| `EffectStepsTest` · `…hidden_from_the_other_seat…` | non servi à l'autre siège, chaque rang | partie ; « non vide » en comparaison |
| `EffectStepsTest` · `…the_effect_moves_are_pure` | deux lectures, mêmes octets (sur les premiers rangs des soixante-dix) | partie, **renforcée** (le premier rang de chaque fenêtre de CHAQUE partie) |
| `EffectStepsTest` · `On Block`, `End phase`, fin de combat, effet sauté, ordre | (tabliers arrangés) | inchangés |
| `OnePieceEffectRequestTest` · `…requests_of_the_seventy_games…` | `declinable`, `zones`, `source` ; une autre requête servie telle quelle | partie (`EffectRequestSurvey`) |
| | les trois sortes | comparaison `test_the_requests_of_the_seventy_games` |
| `OnePieceEffectRequestTest` · `…a_source_the_reader_does_not_see…` | la source par sa place (sur le premier rang trouvé) | partie, **renforcée** ; aucun → `markTestIncomplete` en comparaison, comme avant |
| `OnePieceEffectRequestTest` · `…an_order_serves…` | (tablier arrangé) | inchangé |
| `OnePieceSeatMaskTest` · `…no_seat_ever_reads…` | l'oracle, par état et par siège ; ni `seed`, ni `draws`, ni `policyPicks` | une partie par test |
| | plus de 1 000 états, la mesure `mask` | `test_the_games_read_are_more_than_a_thousand_states` |
| `OnePieceSeatMaskTest` · les cinq autres | (un état choisi) | inchangés ; l'état joué jusqu'à lui |

**Le seul écart de forme** : `EffectStepsTest` vérifiait sur place le premier rang de chaque fenêtre des soixante-dix
parties. Vérifiée sur le premier rang de chaque fenêtre de CHAQUE partie, l'affirmation des textes est fausse dans 40
parties sur 70 (`[Activate: Main] — nothing happens`, `[On Play] — nothing happens` : un effet exécuté qui n'a rien
fait) ; elle n'a donc pas été renforcée : chaque partie relève les scalaires de son premier rang, et la comparaison
choisit le premier des soixante-dix comme avant et y fait les mêmes affirmations. Aucun `GameState` dans le JSON.

<a id="t3-240"></a>
### T3 — les `static` de donnée retirés, sauf un (`main` `58c6c058` + T3 bis + la tranche, 2026-11-30)

**Ce qui est fait : 139 des 140 déclarations** qui restaient après la T3 bis (100 propriétés, les 39 `static` de
fonction dont les 34 `static $assembler`), dans 88 fichiers — 63 sous `tests/Plugin/OnePieceCardGame`, 25 sous
`tests/Plugin/Riftbound`, chaque plugin dans ses tests, aucune aide commune. La forme est la même partout : la valeur
devient une **propriété d'instance**, remplie paresseusement par la méthode qui la gardait (`$this->corpus ??= …`) ou
posée dans `setUp` ; les méthodes privées qui la lisent deviennent des méthodes d'instance ; un `setUpBeforeClass` qui
remplissait des `static` devient `setUp` (18), un `tearDownAfterClass` qui ne faisait que les remettre à zéro disparaît,
les trois qui supprimaient un fichier temporaire deviennent `tearDown`. Les compteurs (`$placed`, `$count`) repartent de
zéro à chaque test. Aucune affirmation touchée, aucun test ajouté ni retiré par la T3.

**L'exception : `SetupGames::$corpus`, et le garde qui la nomme** ([ADR 0478](../adr/0478-le-static-setupgames-corpus-reste-comme-exception-nommee-et-le-garde-des-static-de-donnee-entre.md)).
Mesuré : sans sa mémoire (`corpus()` rend un `TrackedCorpus` neuf, qui relit et décode le corpus à son premier
`card()`), `core` passe de 4 min 11 s à **plus de 12 min** et n'était qu'à sa 222e classe sur 334 quand le passage a
été arrêté — `BattleTest` 215 s, `PlayTest` 78 s, `EffectsInProgressTest` 41 s : `SetupGames::referee()` est appelé à
chaque réponse par les aides `PlayGames`, `BattleGames`, `ResolveGames`, `FieldGames`, `TurnGames`, `CostGames`,
statiques elles aussi. Faire de `SetupGames` un objet que le test crée demanderait que ces six aides en deviennent
aussi : **~2 580 appels dans 121 fichiers** (`ResolveGames::` 1 272, `FieldGames::` 496, `PlayGames::` 444,
`BattleGames::` 223, `TurnGames::` 90, `CostGames::` 55). Raulnet a tranché : le `static` reste (3,1 Mo, il ne retient
pas de mémoire), aucune task ne convertit ces aides.

Le garde est **`tests/Support/NoStaticDataTest.php`, dans la suite `core`** (`<directory>tests/Support</directory>`).
Il lit les jetons : il refuse une propriété `static` non constante et une variable `static` de fonction sous `tests/`,
et laisse `static function`, `static fn`, `static::`, `new static` et le type de retour `static`. Son exception est
**une seule, écrite par son nom** : le fichier `Plugin/OnePieceCardGame/Game/Setup/SetupGames.php` et la PROPRIÉTÉ
`$corpus` (un `static` précédé d'un modificateur de visibilité) — ni un motif, ni une liste ; une seconde exception est
un nouvel ADR. Quatre tests : l'arbre entier (vert), le détecteur (les mêmes lignes qu'à la T3), l'exception qui ne
couvre que cette propriété (un second `static` du même fichier et une variable `static $corpus` de fonction y sont
refusés, la même propriété dans un autre fichier aussi), et l'exception qui couvre encore quelque chose (le jour où
`$corpus` disparaît, le garde demande qu'on la retire).

<a id="t4-240"></a>
### T4 — la mesure rejouée (`main` `58c6c058` + T3 bis + T3, 2026-11-30)

`make test-memory SUITE=… MEMORY_LIMIT=2G`, le même conteneur que la T1. **Avant** : `core` rejoué sur `58c6c058` dans
ce conteneur ; `engine`, `cardast`, `deck` sont ceux de la T1 (`20d00574`, [plus haut](#t1-releve-240)), non rejoués
sur `58c6c058` — aucun test de ces trois suites n'a changé entre les deux.

| Suite | Tests avant → après | Retenu à la fin | Pic vivant | Pic réel | Durée |
|---|---|---|---|---|---|
| `core` | 3 464 → 3 539 | 306,1 → **115,1 Mo** | 419,0 → **224,8 Mo** | 505 → **291 Mo** | 215,7 → **251,1 s** |
| `engine` | 4 932 → 4 932 | 181,4 → 160,2 Mo | 1 106,4 → 1 085,3 Mo | 1,16 → 1,15 Go | 47 min 17 s (majorant) → 42 min 53 s |
| `cardast` | 509 → 509 | 105,4 → 82,2 Mo | 137,1 → 111,3 Mo | 169 → 161 Mo | 12 → **25,2 s** |
| `deck` | 853 → 853 | 99,4 → 70,6 Mo | 117,5 → 88,7 Mo | 129 → 121 Mo | 16 → 17,7 s |

- **`core` va au bout sous 512 Mo** : `make test SUITE=core` sans `MEMORY_LIMIT` (`memory_limit => 512M`, le
  `memory-limit.ini` non touché) : 3 539 tests, « Memory: 297.00 MB », 4 min 2 s, le seul rouge `HomeConsoleTest`
  (connu), 3 notices. **Marge : 215 Mo.** Le plus haut pic vivant est `RulebookLocaleTest` (224,8 Mo) ; les relevés des
  soixante-dix parties n'y sont plus.
- **Ce que coûte la T3 en durée** : `core` 177,9 s après la T3 bis → 251,1 s (+73 s, l'extrapolation de la T1 disait
  ~75 s pour les assembleurs) — `OnePieceAstGenerateCommandTest` 42,7 s, `GameStateContractTest` 33,5 s (premières
  lectures du corpus dans le passage), `SchemaOneFiveReadingsTest` 11,8 s, les parseurs refaits à chaque test ;
  `cardast` double (12 → 25 s) : `InteractionIndexTest` 7,5 s et `MechanicFacetTest` 5,8 s rebâtissent leur index à
  chaque test. Le gain de la T3 bis (−38 s) n'efface pas ce coût : **`core` est 35 s plus lent qu'avant la task.**
- **Le pic d'`engine` ne baisse pas** (1 085 Mo vivants, 1,15 Go réels) : c'est `PlaysEverythingTest` seul, un coût par
  test et non une rétention ; `engine` ne passe toujours que parce que ses trois tests relèvent la limite à 1,5 Go
  ([T1](#t1-releve-240)), hors du périmètre de la T3.
- `deck` : 7 tests sautés dans ce passage (`DeckListPaginationTest`, `DeckListPageTest` : « 0 deck(s) en base de test »)
  — `make db-test` n'importe pas de listes ; sans rapport avec la tranche.
- `make test-suites-check` : **9 833** = 4 932 + 509 + 853 + 3 539 (le compte que porte `CLAUDE.md`, « 2 091 », date
  d'avant et n'a pas été touché : `CLAUDE.md` est hors de ce que la task écrit).

<a id="garde-240"></a>
### Le garde entré (`main` `5b9d9202` + la tranche, 2026-11-30)

- `make test ARGS=tests/Support` : 4 tests, 5 assertions, verts — l'arbre courant ne porte aucun `static` de donnée
  hors `SetupGames::$corpus` ; aucun n'est entré depuis la T3.
- `make test-suites-check` : **9 866 → 9 870** = 4 942 + 509 + 853 + 3 566 (`core` 3 562 → 3 566, les quatre tests du
  garde) ; le total de `CLAUDE.md` est mis à jour.
