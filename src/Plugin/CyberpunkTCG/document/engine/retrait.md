# Le retrait du moteur PHP — ce qui le lit encore

Généré par `cyberpunk:engine:readers --write` — **ne pas éditer à la main** : `make cyberpunk-engine-readers-check` rougit quand il ne correspond plus au dépôt. Tout ce qui dépend du moteur PHP hors de son dossier, et la fiche d'[E12](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md) qui le traite. **Le total descend à zéro** à la dernière fiche de l'étape.

<a id="comptes"></a>
## Les comptes

| Famille | Fichiers | Fiches |
|---|---|---|
| Fichiers de `src/` qui importent le moteur | 65 | 2.4, 2.5, 2.6, 2.7, 2.8, 3.4, 4.1, 4.2, 4.3, 5.3 |
| Fichiers de `src/` qui l'atteignent sans l'importer | 25 | 2.4, 4.1, 4.2, 4.3, 4.4, 5.3 |
| Fichiers de `tests/` qui importent le moteur ou ses aides de test | 44 | 4.1, 4.2, 5.3 |
| Fichiers de `tests/` qui l'atteignent sans l'importer | 9 | 4.3, 5.3 |
| Tests du moteur lui-même | 91 | 2.9, 3.2, 5.3 |
| Scripts PHP sous `native/` | 36 | 5.2, 5.3 |
| Commandes qui l'atteignent sans l'importer | 7 | 4.1, 5.3 |
| Cibles du `Makefile` | 21 | 4.1, 5.3 |
| Fichiers suivis écrits par le moteur PHP | 63 | 5.1, 5.2, 5.3 |
| Documentation | 35 | 5.3 |
| Code qui le cite sans l'importer | 31 | 5.3 |
| **Total** | 427 |  |

Une cible du `Makefile` et une commande comptent pour un. Un « trou » est une dépendance qu'aucune fiche ne couvre : [la liste](#trous).

<a id="par-fiche"></a>
## Par fiche

Une ligne que deux fiches traitent compte dans les deux.

| Fiche | Titre | Fichiers |
|---|---|---|
| 2.4 | La vue d'un siège : le masque et ses lectures | 6 |
| 2.5 | Le board de la vue | 4 |
| 2.6 | Les effets et les offres de la vue | 5 |
| 2.7 | Le pas d'un rang en forme d'écran | 3 |
| 2.8 | Le journal d'une partie servi par le Rust | 4 |
| 2.9 | L'export des scénarios des tests du moteur | 91 |
| 3.2 | Les scénarios rejoués par le Rust | 91 |
| 3.4 | La route de la concession | 1 |
| 4.1 | Une session créée et jouée sur le Rust | 16 |
| 4.2 | La projection, le journal et la concession d'une session sur le Rust | 25 |
| 4.3 | Les textes d'affichage lisent la vue | 14 |
| 4.4 | Les parties déclarées et les fixtures sur le Rust | 3 |
| 5.1 | Le plateau joué sur le Rust | 8 |
| 5.2 | Le gel : la dernière référence du PHP | 91 |
| 5.3 | Le retrait du moteur PHP | 362 |

<a id="trous"></a>
## Les trous du cadrage

Aucun.

<a id="source"></a>
## Fichiers de `src/` qui importent le moteur — 65

Un `use` ou un nom qualifié sous `App\Plugin\CyberpunkTCG\Game\` ; le nombre est celui des classes du moteur nommées.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `src/Plugin/CyberpunkTCG/Command/CyberpunkChanceVectorCommand.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Command/CyberpunkInvariantsVectorCommand.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Command/CyberpunkRustSeedsCommand.php` | 1 | 2 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Command/CyberpunkStateExportCommand.php` | 1 | 14 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Measure/PhpMeasure.php` | 1 | 11 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityBodies.php` | 1 | 6 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityGame.php` | 1 | 5 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityGames.php` | 1 | 14 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityHarness.php` | 1 | 7 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityPosed.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityRegister.php` | 1 | 9 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityReplay.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/EngineTape.php` | 1 | 14 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/TapedCardAst.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/TapedCards.php` | 1 | 11 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/TapedDeclaration.php` | 1 | 7 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/TapedReaders.php` | 1 | 2 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Seeds/PhpGame.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Seeds/SeedsReport.php` | 1 | 7 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Seeds/SeedsTally.php` | 1 | 1 classe | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkActs.php` | 1 | 5 classes | 2.6, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkAwaiting.php` | 1 | 9 classes | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkBoard.php` | 1 | 9 classes | 2.5, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkBoardAttack.php` | 1 | 8 classes | 2.5, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkBoardDice.php` | 1 | 7 classes | 2.5, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkCards.php` | 1 | 4 classes | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkDecisionRow.php` | 1 | 3 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkDesignationNames.php` | 1 | 11 classes | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkEffectsView.php` | 1 | 9 classes | 2.6, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkFacts.php` | 1 | 3 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkGigArrivals.php` | 1 | 10 classes | 2.6, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkHiddenCards.php` | 1 | 4 classes | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournal.php` | 1 | 1 classe | 2.8, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalLine.php` | 1 | 4 classes | 2.8, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalSight.php` | 1 | 5 classes | 2.8, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalSteps.php` | 1 | 2 classes | 2.8, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalText.php` | 1 | 3 classes | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkLegendCall.php` | 1 | 13 classes | 2.6, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkLegendsAway.php` | 1 | 7 classes | 2.5, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkOfferPrices.php` | 1 | 16 classes | 2.6, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkOptionTexts.php` | 1 | 9 classes | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkPhpDeclaredGame.php` | 1 | 4 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkProjection.php` | 1 | 3 classes | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRefusalText.php` | 1 | 5 classes | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustEngine.php` | 1 | 1 classe | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSeatMask.php` | 1 | 6 classes | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSeatReadings.php` | 1 | 2 classes | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionAdvance.php` | 1 | 11 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionAnswer.php` | 1 | 2 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionConcede.php` | 1 | 2 classes | 3.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionDeclarations.php` | 1 | 2 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionEngine.php` | 1 | 5 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionSetup.php` | 1 | 11 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionState.php` | 1 | 3 classes | 4.1 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStepPowers.php` | 1 | 4 classes | 2.7, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStepReplay.php` | 1 | 3 classes | 2.7, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStepView.php` | 1 | 17 classes | 2.7, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStoredDeclarations.php` | 1 | 3 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/MemoryDeclarations.php` | 1 | 2 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativeCardsVector.php` | 1 | 5 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativeFacts.php` | 1 | 9 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativeOffers.php` | 1 | 8 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativePayments.php` | 1 | 19 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativeViewGame.php` | 1 | 6 classes | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/Native/NativeViews.php` | 1 | 7 classes | 5.3 |

<a id="source-reach"></a>
## Fichiers de `src/` qui l'atteignent sans l'importer — 25

Une classe de ce plugin, commandes à part, dont une dépendance importe le moteur, par le graphe des noms.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `src/Plugin/CyberpunkTCG/Native/Parity/ParityJudge.php` | 1 | `ParityJudge` → `ParityRegister` | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/EngineCopies.php` | 1 | `EngineCopies` → `EngineTape` | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario/TapedChain.php` | 1 | `TapedChain` → `TapedDeclaration` | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Seeds/FirstDifference.php` | 1 | `FirstDifference` → `ParityGame` | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Seeds/SeedsCheck.php` | 1 | `SeedsCheck` → `ParityBodies` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkCardInfo.php` | 1 | `CyberpunkCardInfo` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkDeclaredEngine.php` | 1 | `CyberpunkDeclaredEngine` → `CyberpunkPhpDeclaredGame` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkDeclaredGames.php` | 1 | `CyberpunkDeclaredGames` → `CyberpunkSessionSetup` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkE2eFixtures.php` | 1 | `CyberpunkE2eFixtures` → `CyberpunkDeclaredGames` → `CyberpunkSessionSetup` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkEffectsMask.php` | 1 | `CyberpunkEffectsMask` → `CyberpunkHiddenCards` | 2.4, 4.2 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkPointCopy.php` | 1 | `CyberpunkPointCopy` → `CyberpunkSessionSetup` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustAdvance.php` | 1 | `CyberpunkRustAdvance` → `CyberpunkRustEngine` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustAnswer.php` | 1 | `CyberpunkRustAnswer` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustConcede.php` | 1 | `CyberpunkRustConcede` → `CyberpunkSessionState` | 4.4 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustDecisionRow.php` | 1 | `CyberpunkRustDecisionRow` → `CyberpunkDecisionRow` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustDeclarations.php` | 1 | `CyberpunkRustDeclarations` → `CyberpunkFacts` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustDeclaredGame.php` | 1 | `CyberpunkRustDeclaredGame` → `CyberpunkRustEngine` | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustJournal.php` | 1 | `CyberpunkRustJournal` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustJournalSteps.php` | 1 | `CyberpunkRustJournalSteps` → `CyberpunkRustReader` → `CyberpunkRustDeclarations` → `CyberpunkFacts` | 4.4 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustProjection.php` | 1 | `CyberpunkRustProjection` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustReader.php` | 1 | `CyberpunkRustReader` → `CyberpunkRustDeclarations` → `CyberpunkFacts` | 4.4 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustStep.php` | 1 | `CyberpunkRustStep` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkServedNames.php` | 1 | `CyberpunkServedNames` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkServedWords.php` | 1 | `CyberpunkServedWords` → `CyberpunkCards` | 4.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSessionPlay.php` | 1 | `CyberpunkSessionPlay` → `CyberpunkProjection` | 4.1, 4.2 |

<a id="test"></a>
## Fichiers de `tests/` qui importent le moteur ou ses aides de test — 44

Hors de `tests/Plugin/CyberpunkTCG/Game/` ; les aides de ce dossier partent avec lui.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `tests/Api/GameSessionCyberpunkDeclaredEnginesTest.php` | 1 | 2 classes | 5.3 |
| `tests/Api/GameSessionCyberpunkEffectsTest.php` | 1 | 7 classes | 4.1 |
| `tests/Api/GameSessionCyberpunkEnginesTest.php` | 1 | 5 classes | 5.3 |
| `tests/Api/GameSessionCyberpunkFixturePointsTest.php` | 1 | 2 classes | 5.3 |
| `tests/Api/GameSessionCyberpunkFixtureTest.php` | 1 | 1 classe | 5.3 |
| `tests/Api/GameSessionCyberpunkJournalTest.php` | 1 | 2 classes | 4.2 |
| `tests/Api/GameSessionCyberpunkPlayTest.php` | 1 | 18 classes | 4.1 |
| `tests/Api/GameSessionCyberpunkTest.php` | 1 | 6 classes | 4.1 |
| `tests/Api/GameSessionCyberpunkTurnTest.php` | 1 | 12 classes | 4.1 |
| `tests/Plugin/CyberpunkTCG/Command/CyberpunkInitGameCommandTest.php` | 1 | 5 classes | 4.1 |
| `tests/Plugin/CyberpunkTCG/Native/Measure/MeasureVocabularyTest.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Measure/NativeGameMeasureTest.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Measure/NativeSetupMeasureTest.php` | 1 | 5 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Measure/ServicePlayedInPhp.php` | 1 | 9 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Parity/ParityHarnessTest.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/BookCards.php` | 1 | 8 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/EngineCopiesTest.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/ScenarioReplay.php` | 1 | 14 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/TrackedScenariosTest.php` | 1 | 3 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Seeds/SeedsCheckTest.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Seeds/SeedsReportTest.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Schema/GameStateSchemaTest.php` | 1 | 15 classes | 4.1 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/BoardPoints.php` | 1 | 9 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkBoardReadingsTest.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkE2eFixturesTest.php` | 1 | 3 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkEffectRequestProjectionTest.php` | 1 | 13 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkEffectStepViewTest.php` | 1 | 7 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkGesturesServedTest.php` | 1 | 6 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkHiddenEffectSourceTest.php` | 1 | 10 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalStepsTest.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalSweep.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkJournalTest.php` | 1 | 2 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkLegendCallTest.php` | 1 | 5 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkLegendsAwayTest.php` | 1 | 8 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkMoreReadingsTest.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkNumberAskedTest.php` | 1 | 8 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkOptionalCostTest.php` | 1 | 9 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkReplacedViewTest.php` | 1 | 9 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkRustReadingsTest.php` | 1 | 4 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSeatMaskTest.php` | 1 | 15 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkSeatReadingsTest.php` | 1 | 7 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkTurnProjectionTest.php` | 1 | 6 classes | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkTwoReaders.php` | 1 | 1 classe | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/Native/NativeViewsTest.php` | 1 | 5 classes | 5.3 |

<a id="test-reach"></a>
## Fichiers de `tests/` qui l'atteignent sans l'importer — 9

Un test qui nomme une classe de `src/` qui atteint le moteur, sans l'importer.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `tests/Api/GameSessionCyberpunkReadingsTest.php` | 1 | `CyberpunkPointCopy` → `CyberpunkSessionSetup` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Command/CyberpunkCardsVectorCommandTest.php` | 1 | `CyberpunkCardsVectorCommand` → `NativeCardsVector` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Command/CyberpunkChanceVectorCommandTest.php` | 1 | `CyberpunkChanceVectorCommand` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Command/CyberpunkGameMeasureCommandTest.php` | 1 | `CyberpunkGameMeasureCommand` → `PhpMeasure` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Command/CyberpunkInvariantsVectorCommandTest.php` | 1 | `CyberpunkInvariantsVectorCommand` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/TapeExtension.php` | 1 | `EngineCopies` → `EngineTape` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/TapeStarted.php` | 1 | `EngineTape` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario/TapeStopped.php` | 1 | `EngineTape` | 5.3 |
| `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkDesignationNamesTest.php` | 1 | `CyberpunkCards` | 4.3 |

<a id="engine-test"></a>
## Tests du moteur lui-même — 91

Par sous-dossier de `tests/Plugin/CyberpunkTCG/Game/` : les fichiers, aides comprises, et les méthodes `test…`.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `tests/Plugin/CyberpunkTCG/Game` | 1 | 3 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Ability` | 2 | 6 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Card` | 5 | 25 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Chance` | 3 | 21 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Coverage` | 1 | 9 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Deck` | 1 | 16 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Declared` | 5 | 20 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Effect` | 34 | 188 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Engine` | 4 | 10 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Fact` | 1 | 6 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Measure` | 3 | 9 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Policy` | 5 | 42 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Request` | 9 | 57 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Setup` | 2 | 4 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/State` | 8 | 69 méthodes `test…` | 2.9, 3.2, 5.3 |
| `tests/Plugin/CyberpunkTCG/Game/Turn` | 7 | 49 méthodes `test…` | 2.9, 3.2, 5.3 |

<a id="script"></a>
## Scripts PHP sous `native/` — 36

Un script qui importe le moteur, ses aides de test ou le harnais de parité.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `native/cyberpunk/tests/activate-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/choice-verbs-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/concede-vector.php` | 1 | 7 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/concession-vector.php` | 1 | 3 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/conditions-vector.php` | 1 | 7 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/decide-vector.php` | 1 | 10 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/effects-vector.php` | 1 | 8 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/events-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/gigs-vector.php` | 1 | 10 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/journal-vector.php` | 1 | 20 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/origin-vector.php` | 1 | 12 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/payments/php-vector.php` | 1 | 8 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/persistent-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/policy-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/replacements-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/requests/php-vector.php` | 1 | 8 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/steal-filter-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/step-vector.php` | 1 | 21 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/attack-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/call-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/fight-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/legend-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/main-phase-vector.php` | 1 | 6 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-gear-vector.php` | 1 | 6 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-program-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-unit-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/react-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/rest-vector.php` | 1 | 6 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/restrictions-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/roll-in-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/sell-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/steal-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/verbs-vector.php` | 1 | 5 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/view-vector.php` | 1 | 13 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/whole-game-vector.php` | 1 | 11 classes | 5.2, 5.3 |
| `native/cyberpunk/tests/zone-verbs-vector.php` | 1 | 10 classes | 5.2, 5.3 |

<a id="command"></a>
## Commandes qui l'atteignent sans l'importer — 7

Par le graphe des noms de `src/`, sans borne de profondeur ; une commande du Core passe par le contrat que ce plugin implémente. La chaîne la plus courte est donnée.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `app:e2e:fixture:load` | 1 | `LoadE2eFixturesCommand` → `RecordE2eFixturesCommand` → `E2eFixtureRecorder` → `GameSessionPlayService` → `GameSessionPlayInterface` → `CyberpunkSessionPlay` → `CyberpunkProjection` | 5.3 |
| `app:e2e:fixture:record` | 1 | `RecordE2eFixturesCommand` → `E2eFixtureRecorder` → `GameSessionPlayService` → `GameSessionPlayInterface` → `CyberpunkSessionPlay` → `CyberpunkProjection` | 5.3 |
| `app:e2e:stage` | 1 | `StageE2eScenariosCommand` → `ScenarioStager` → `GameSessionService` → `GameSessionSetupInterface` → `CyberpunkSessionSetup` | 5.3 |
| `cyberpunk:cards:vector` | 1 | `CyberpunkCardsVectorCommand` → `NativeCardsVector` | 5.3 |
| `cyberpunk:game:init` | 1 | `CyberpunkInitGameCommand` → `GameSessionService` → `GameSessionSetupInterface` → `CyberpunkSessionSetup` | 4.1 |
| `cyberpunk:game:measure` | 1 | `CyberpunkGameMeasureCommand` → `PhpMeasure` | 5.3 |
| `cyberpunk:rust:parity` | 1 | `CyberpunkRustParityCommand` → `ParityGames` | 5.3 |

<a id="target"></a>
## Cibles du `Makefile` — 21

Une cible dont la recette, une cible prérequise ou une cible appelée par `$(MAKE)` lance une commande qui atteint le moteur.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `cyberpunk-game-init` | 1 | `cyberpunk:game:init` | 4.1 |
| `cyberpunk-game-measure` | 1 | `cyberpunk:game:measure` | 5.3 |
| `cyberpunk-game-measure-check` | 1 | `cyberpunk:game:measure` | 5.3 |
| `cyberpunk-chance-vector` | 1 | `cyberpunk:chance:vector` | 5.3 |
| `cyberpunk-chance-vector-check` | 1 | `cyberpunk:chance:vector` | 5.3 |
| `cyberpunk-cards-vector` | 1 | `cyberpunk:cards:vector` | 5.3 |
| `cyberpunk-cards-vector-check` | 1 | `cyberpunk:cards:vector` | 5.3 |
| `cyberpunk-state-export` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-view-export` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-rust-state-check` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-rust-fact-check` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-rust-offer-check` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-rust-pay-check` | 1 | `cyberpunk:state:export` | 5.3 |
| `cyberpunk-rust-parity` | 1 | `cyberpunk:rust:parity` | 5.3 |
| `cyberpunk-rust-parity-check` | 1 | `cyberpunk:rust:parity` | 5.3 |
| `cyberpunk-rust-seeds` | 1 | `cyberpunk:rust:seeds` | 5.3 |
| `cyberpunk-invariants-vector` | 1 | `cyberpunk:invariants:vector` | 5.3 |
| `cyberpunk-rust-invariant-check` | 1 | `cyberpunk:invariants:vector`, `cyberpunk:state:export` | 5.3 |
| `db-e2e` | 1 | `app:e2e:fixture:load`, `app:e2e:stage` | 5.3 |
| `e2e-stage` | 1 | `app:e2e:stage` | 5.3 |
| `e2e-fixtures` | 1 | `app:e2e:fixture:record` | 5.3 |

<a id="written"></a>
## Fichiers suivis écrits par le moteur PHP — 63

Une ligne reste tant que ce qui écrit le fichier atteint le moteur PHP. Le fichier, lui, peut rester.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `src/Plugin/CyberpunkTCG/document/engine/measure.md` | 1 | `CyberpunkGameMeasureCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/cards-vector.json` | 1 | `NativeCardsVector` | 5.2, 5.3 |
| `native/cyberpunk/tests/chance-vector.json` | 1 | `CyberpunkChanceVectorCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/invariants-vector.json` | 1 | `CyberpunkInvariantsVectorCommand` | 5.2, 5.3 |
| `resources/engine-parity/cyberpunk_tcg.json` | 1 | `CyberpunkRustParityCommand` | 5.2, 5.3 |
| `src/Plugin/CyberpunkTCG/document/engine/seeds.md` | 1 | `CyberpunkRustSeedsCommand` | 5.2, 5.3 |
| `resources/engine-scenarios/cyberpunk_tcg.json` | 1 | `EngineTape` | 5.2, 5.3 |
| `native/cyberpunk/tests/facts/exercised.jsonl` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/facts/log-cyberpunk-setup.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/requests/offers.jsonl` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/requests/offers.probes.jsonl` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/delayed-trigger.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/lasting-while.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/overtime-won.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/replacement-suspended.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/setup-first-or-second.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/setup-first-turn.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/setup-mulligan.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `native/cyberpunk/tests/states/steal-chosen.json` | 1 | `CyberpunkStateExportCommand` | 5.2, 5.3 |
| `tests/js/e2e/fixtures/cyberpunk-board.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/e2e/fixtures/cyberpunk-effects.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/e2e/fixtures/cyberpunk-overtime.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/e2e/fixtures/cyberpunk-replacements.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/e2e/fixtures/cyberpunk-setup.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/e2e/fixtures/cyberpunk-turn.json` | 1 | `CyberpunkE2eFixtures` | 5.1 |
| `tests/js/unit/fixtures/cyberpunk-projections.json` | 1 | `CyberpunkProjection` | 5.1 |
| `tests/js/unit/fixtures/cyberpunk-replacements.json` | 1 | `CyberpunkProjection` | 5.1 |
| `native/cyberpunk/tests/activate-vector.json` | 1 | `activate-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/choice-verbs-vector.json` | 1 | `choice-verbs-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/concede-vector.json` | 1 | `concede-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/concession-vector.json` | 1 | `concession-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/conditions-vector.json` | 1 | `conditions-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/decide-vector.json` | 1 | `decide-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/effects-vector.json` | 1 | `effects-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/events-vector.json` | 1 | `events-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/gigs-vector.json` | 1 | `gigs-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/journal-vector.json` | 1 | `journal-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/origin-vector.json` | 1 | `origin-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/payments/php-vector.json` | 1 | `php-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/persistent-vector.json` | 1 | `persistent-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/policy-vector.json` | 1 | `policy-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/replacements-vector.json` | 1 | `replacements-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/requests/php-vector.json` | 1 | `php-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/steal-filter-vector.json` | 1 | `steal-filter-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/step-vector.json` | 1 | `step-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/attack-vector.json` | 1 | `attack-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/call-vector.json` | 1 | `call-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/fight-vector.json` | 1 | `fight-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/legend-vector.json` | 1 | `legend-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/main-phase-vector.json` | 1 | `main-phase-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-gear-vector.json` | 1 | `play-gear-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-program-vector.json` | 1 | `play-program-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/play-unit-vector.json` | 1 | `play-unit-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/react-vector.json` | 1 | `react-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/rest-vector.json` | 1 | `rest-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/restrictions-vector.json` | 1 | `restrictions-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/roll-in-vector.json` | 1 | `roll-in-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/sell-vector.json` | 1 | `sell-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/turn/steal-vector.json` | 1 | `steal-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/verbs-vector.json` | 1 | `verbs-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/view-vector.json` | 1 | `view-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/whole-game-vector.json` | 1 | `whole-game-vector.php` | 5.2, 5.3 |
| `native/cyberpunk/tests/zone-verbs-vector.json` | 1 | `zone-verbs-vector.php` | 5.2, 5.3 |

<a id="document"></a>
## Documentation — 35

Par dossier. Dans la documentation courante, chaque fichier qui cite le dossier du moteur ; dans `docs/`, chaque fichier dont un LIEN y mène, une mention sans lien étant un récit.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `(racine)` | 1 | le cite | 5.3 |
| `docs/tasks/cyberpunk/E11-moteur-rust` | 2 | un lien y mène | 5.3 |
| `docs/tasks/cyberpunk/E8-moteur` | 28 | un lien y mène | 5.3 |
| `src/Plugin/CyberpunkTCG/document/engine` | 4 | le cite | 5.3 |

<a id="citation"></a>
## Code qui le cite sans l'importer — 31

Par dossier : un commentaire ou un docblock qui nomme un fichier du moteur.

| Quoi | Fichiers | Détail | Fiche |
|---|---|---|---|
| `native/cyberpunk/src` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/chance` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/effect` | 6 | en commentaire | 5.3 |
| `native/cyberpunk/src/effect/persistent` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/fact` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/policy` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/request` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/setup` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/src/turn` | 1 | en commentaire | 5.3 |
| `native/cyberpunk/tests` | 2 | en commentaire | 5.3 |
| `src/Plugin/CyberpunkTCG/Command` | 2 | en commentaire | 5.3 |
| `src/Plugin/CyberpunkTCG/Entity` | 1 | en commentaire | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Measure` | 9 | en commentaire | 5.3 |
| `src/Plugin/CyberpunkTCG/Native/Scenario` | 1 | en commentaire | 5.3 |
| `src/Plugin/CyberpunkTCG/Service/GameSetup` | 1 | en commentaire | 5.3 |
| `tests/Plugin/CyberpunkTCG/Native/Scenario` | 1 | en commentaire | 5.3 |
