# La vérification de l'analyse de deck Cyberpunk TCG

Pour chaque KPI publié, comment son nombre se vérifie : la **valeur de contrôle** recalculée à la main et où elle est
écrite, la **propriété** qu'un test tient (son nom et son fichier), et ce que **rien ne tient**. Les tests vivent sous
`tests/Plugin/CyberpunkTCG/Deck/Analysis/` et passent par `make test` ; ce que l'analyse ne voit pas est dans
[`limits.md`](limits.md).

Ce document vérifie les payloads des services de famille (`src/Plugin/CyberpunkTCG/Deck/Analysis/Kpi/`) ; leur
assemblage en une analyse est la fiche [3.1](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/3.1-cyberpunkdeckanalyse.md).

<a id="discipline"></a>
## La discipline

- **Deux étages de test par famille.** Un test sur une population **écrite à la main** (`Kpi/PopulationOf.php`,
  `Kpi/AstCardOf.php`), sans base, porte les valeurs exactes ; un test `…OnTheListsTest` lit les listes importées par
  `make db-test` et retrouve les valeurs de contrôle du relevé
  ([0.1](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md),
  [0.2](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md)), à
  quatre décimales (`0.00005`). Il se saute, en le disant, quand la base de test n'a pas les listes.
- **Une valeur attendue s'écrit en fraction dans le commentaire du test** (`1 − C(37, 6) / C(40, 6)`) ; plusieurs
  tests calculent l'attendu par `Hypergeometric` du Core plutôt qu'en entiers : ceux-là vérifient l'**assemblage**
  (quelle population, quels exemplaires, combien de cartes vues), pas le tirage, que les tests du Core tiennent.
- **Les lois exactes se comparent à une énumération brute** à `1e-12` près : la marche par classe de coût
  (`CyberpunkCostWalk`) à chaque tirage joint, les lois de dés (`CyberpunkDiceLaw`) à chaque issue des dés.
- **Une probabilité publiée est arrondie une fois, à 6 décimales** (`CyberpunkKpiTable::round()`), ce que
  `CyberpunkSellKpiTest::testAProbabilityIsRoundedToSixDecimals` tient.
- **Les règles citées** par un payload sont relues dans `../RULE_Cyberpunk_TCG_EN_2026.md` pour les familles Tour,
  Legends et composition, Texte compilé et Gigs ([plus bas](#regles-citees)).

<a id="fondations"></a>
## Les fondations : la population et le tour

| Objet | Valeur de contrôle | Propriété tenue | Ce que rien ne tient |
|---|---|---|---|
| la population (`CyberpunkDeckPopulationBuilder`) | les huit listes : main decks de 40 (six), 42, 44 cartes ; 3 Legends à part | `CyberpunkDeckPopulationBuilderTest` : `testTheEightListsEachHaveThreeLegendsApartAndTheirWholeMainDeck`, `testEachCardCarriesItsCharacteristicsAndItsCardAstAsTheImportCompiledIt`, `testADeckWithTwoLegendsIsRefusedWithItsReason`, `testADeckWithoutMainDeckIsRefusedWithItsReason`, `testAnIllegalButReadableDeckHasItsPopulation`, `testTheSideboardEntersNoPopulation`, `testTwoPrintingsOfOneCardAreOneCardWithTheirCopiesSummed` | — |
| le tour (`CyberpunkTurnModel`) | la table de [`game-model.md#budget`](game-model.md#budget) : premier 2, 5, 6… 13, second 4, 5, 6… 13 ; 6 + T cartes vues | `CyberpunkTurnModelTest` : `testTheKeptLegendsTableOfASeat` (dix tours, deux sièges, écrits à la main), `testTheOneLegendGoneTableOfASeat` (D = 1 et 3 au premier, 3 et 10 au second), `testOneTurnIsTheRowOfItsTable`, `testATurnOutsideOneToTenIsRefused`, `testATableOutsideTheHorizonIsRefused` | — |

<a id="kpi"></a>
## Les KPI

`N` la taille du main deck, `K` les exemplaires visés, `n` = 6 + T les cartes vues au tour T. Les fichiers sont sous
`tests/Plugin/CyberpunkTCG/Deck/Analysis/Kpi/`.

<a id="pioche"></a>
### Pioche — [fiche 2.3](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.3-cyberpunkdrawkpi.md)

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `opening_hand` | `1 − C(N−K, 6) / C(N, 6)` : Unit (K = 4, N = 40) 1 − 1 947 792 / 3 838 380 = 0,492548 ; gig control, 15 Units : 0,953861 | `testTheOpeningHandIsPerTypeInTheOrderOfTheTypeNames` · `CyberpunkDrawKpiTest.php` ; gig control 0,9539 et IDEAL BLUE MONO 0,9749 : `testTheSurveyValuesAreFound` · `CyberpunkDrawKpiOnTheListsTest.php` | les valeurs par type des six autres listes ([mesures 2.3](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.3-cyberpunkdrawkpi.md)) |
| `mulligan_gain` | `1 − (1 − p)²` : p = 0,4925484 → 0,742493, gain 0,249944 ; gig control 0,997871 | `testTheMulliganIsASecondIndependentDrawOfSix` · `CyberpunkDrawKpiTest.php` ; 0,9979 et 0,9994 : `testTheSurveyValuesAreFound` · `CyberpunkDrawKpiOnTheListsTest.php` | — |
| `seen_by_turn` | un exemplaire : n / N, 0,175 au tour 1, 0,4 au tour 10 ; deux : 1 − (33 × 32) / (40 × 39) = 0,323077 au tour 1 | `testSeenByTurnCountsSixPlusTCardsForBothSeats`, `testASmallDeckIsDrawnWhole` · `CyberpunkDrawKpiTest.php` | les tours 2 à 9 (seuls les tours 1 et 10 sont écrits) ; aucune liste |
| `redundancy` | 15 cartes, 1 / 2 / 3 exemplaires : 2 / 1 / 12 | `testRedundancyCountsTheCardsByTheirCopies`, `testAnIllegalCountOfCopiesHasItsOwnKeyAndAMissingCountIsZero` · `CyberpunkDrawKpiTest.php` ; somme des exemplaires = N : `testTheSurveyValuesAreFound` | la répartition des huit listes |
| `deck_exhaustion` | N − 6 et N − 5 : 34 et 35 pour 40 cartes, 39 pour 44 ; 6 cartes → 0 et 1, 5 → 0 et 0 | `testTheDeckRunsOutOnTurnNMinusFive` · `CyberpunkDrawKpiTest.php` ; 35 et 39 : `testTheSurveyValuesAreFound` | — |

<a id="vente"></a>
### Vente — [fiche 2.4](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.4-cyberpunksellkpi.md)

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `sell_supply` | 20 cartes dont 8 à Sell Tag : `opening` 1 − 924 / 38 760 = 0,976161, tour 1 1 − 792 / 77 520 = 0,989783 ; une seule carte à Sell Tag : n / 40, 0,4 au tour 10 | `testTwentyCardsWithEightSellTags`, `testOneSellTagCardSellsOnceAtMost`, `testADeckWithoutSellTagNeverSells` · `CyberpunkSellKpiTest.php` | aucune valeur des huit listes (« au moins 0,999998 au tour 6 » n'est qu'une mesure de la fiche) |
| `eddies_on_curve` | P(au moins T cartes à Sell Tag parmi 6 + T) : 20 / 8 → 0,989783, 0,945773 (tour 2), 0,259609 (tour 6), 0 au tour 9 ; Relic Smasher (42 / 24) au tour 6 : 0,825568 ; gig control (40 / 25) : 0,922006 ; Hanako Control (40 / 29) : 0,992247 | la marche retombe sur la loi d'un seul tirage à `1e-12`, et le produit des marginales est plus petit : `testTheCurveIsTheLawOfTheSequenceNotAProductOfTurns` ; `testTwentyCardsWithEightSellTags`, `testASmallDeckIsSeenWholeAndRunsOutOfSales`, `testOneSellTagCardSellsOnceAtMost` · `CyberpunkSellKpiTest.php` ; les tours 1 à 6 des trois listes, deux sièges : `testTheSurveyCurveIsFound` · `CyberpunkSellKpiOnTheListsTest.php` | les tours 7 à 10 des listes ; les cinq autres listes |

<a id="cout"></a>
### €$ et coût — [fiche 2.5](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md)

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `budget_by_turn` | « Legends gardées » : la table de [`game-model.md#budget`](game-model.md#budget) ; Legend de coût 5 → D = 2, plafond 5 aux tours 2 et 3, 12 au tour 10 ; coût 14 → `gone_on: null` ; OLA RRG retient V: Streetkid (5) et non Adam Smasher (9) | `testTheLegendsKeptTableIsTheGameModels`, `testTheCheapestLegendWithACostLeavesOnTheFirstTurnItIsPayable`, `testATieKeepsTheFirstLegendAndACheapLegendLeavesOnTurnOne`, `testALegendNoTurnCanPayHasNoTurnAndNoTable` · `CyberpunkCostKpiTest.php` ; `testOlaRrgHasBothTablesAndRetainsVStreetkid`, `testGigControlHasTheLegendsKeptTableOnly` · `CyberpunkCostKpiOnTheListsTest.php` | le D des autres listes (Relic Smasher 4, YYR et RareTotem's YYR 6) |
| `cost_curve` | moyenne (10·1 + 5·2 + 3·4) / 18 ; gig control 105 / 40 = 2,625, `1:12 2:11 3:8 4:2 5:5 7:2` | `testTheCostCurveCountsTheCardsWithoutACostApart` · `CyberpunkCostKpiTest.php` ; `testGigControlCostCurveIsItsComposition` · `CyberpunkCostKpiOnTheListsTest.php` | la courbe des sept autres listes |
| `playability` (`spend_all`, `curve_top`) | 20 cartes de coût 1 et 20 de coût 3 : premier siège au tour 1, P(au moins deux 1 parmi 7) = 0,954262 ; second siège, `curve_top` = 3p + (1 − p) avec p = 1 − C(20, 7) / C(40, 7), soit 2,991684 ; tout à 1 : 1 partout ; tout à 2 : 1 sur un plafond pair, 0 sur un impair | la marche par classe de coût égale l'énumération de chaque tirage joint, 0 à 12 cartes vues, plafonds 0 à 13, à `1e-12` : `testTheWalkIsTheEnumerationOfEveryJointDraw` · `CyberpunkCostWalkTest.php` ; `testAllOnesSpendEverythingAndAllTwosNeverAnOddCeiling`, `testOnesAndThreesRecomputedByHand`, `testACardOfCostZeroOrAboveEveryCeilingFillsNothing` · `CyberpunkCostKpiTest.php` ; sur les listes, des probabilités dans [0, 1] seulement : `testEveryListHasItsThreePayloadsWithProbabilitiesInRange` · `CyberpunkCostKpiOnTheListsTest.php` | aucune valeur des huit listes : les tables `spend_all` et `curve_top` de la fiche 2.5 ne sont tenues par aucun test |

<a id="legendes-et-composition"></a>
### Legends et composition — [fiche 2.6](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.6-cyberpunklegendkpi-et-cyberpunkcompositionkpi.md)

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `legend_profile` | le coût décide, pas `{Go Solo}` ; face visible après k appels : k / 3 ; gig control : aucune Legend à coût ; OLA RRG : V: Streetkid 5, Adam Smasher 9, Saburo sans coût | `testALegendWithACostCanJoinTheFieldAndOneWithoutCannot`, `testEachLegendCarriesItsPrintedCharacteristicsAndItsCompiledKeywords`, `testAGivenLegendIsFaceUpAfterKCallsWithProbabilityKOverThree`, `testACardOfTheLegendsSectionThatIsNoLegendIsNotProfiled`, `testThePayloadIsJsonSerialisable` · `CyberpunkLegendKpiTest.php` ; `testGigControlHasNoLegendThatCanJoinTheField`, `testOlaRrgHasTwoLegendsThatCanJoinTheFieldVAtFiveAndAdamSmasherAtNine` · `CyberpunkLegendAndCompositionKpiOnTheListsTest.php` | le `sell_tag` des Legends des listes |
| `ram_profile` | Green 4 → 3 (marge 1), Yellow 2 → 2 (marge 0) pour gig control ; Yellow 6 → 6 pour Relic Smasher ; une marge négative pour un deck illégal | `testTheRamProfileGivesTheLimitTheHighestRamUsedAndTheMarginByColor` · `CyberpunkCompositionKpiTest.php` ; `testGigControlRamProfileIsGreenFourUsedThreeAndYellowTwoUsedTwo`, `testRelicSmasherUsesItsWholeYellowRam` · `CyberpunkLegendAndCompositionKpiOnTheListsTest.php` | — |
| `composition` | gig control : U / G / P 15 / 12 / 13, Green 26, Yellow 14, 25 cartes à Sell Tag | `testTheCompositionCountsTheMainDeckCopiesOnly`, `testThePayloadsAreRamProfileAndCompositionAndSerialiseAsJson` · `CyberpunkCompositionKpiTest.php` ; `testGigControlCompositionIsTheSurveys`, et la somme par type égale N pour les huit listes : `testEveryListHasItsFourPayloadsSerialisableAsJson` · `CyberpunkLegendAndCompositionKpiOnTheListsTest.php` | la composition des sept autres listes |
| `legality` | une recopie, aucun calcul : chaque ligne, sa règle, le compte par statut | `testTheLegalityIsTheChecklistCopiedLineByLineWithItsRule` · `CyberpunkCompositionKpiTest.php` ; `testTheLegalityOfGigControlIsItsChecklistCopied` · `CyberpunkLegendAndCompositionKpiOnTheListsTest.php` | la checklist elle-même est tenue par les tests de E4, pas ici |

<a id="texte-compile"></a>
### Texte compilé — [fiche 2.7](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md)

Les lignes de ces KPI partagent `CyberpunkCopiesRow` : sa probabilité d'avoir vu, `1 − C(N−K, n) / C(N, n)`, n'est
tenue que par la ligne « Draw and hand » de `effect_groups`.

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `effect_groups` | 3 exemplaires qui piochent sur 20 : 1 − C(17, 7) / C(20, 7) = 1 − 19 448 / 77 520 = 0,749123 au tour 1 ; Hanako Control « Draw and hand » 18, « Discard and trash » 16 ; ola RRY « Destruction » 9 | `testThePayloadsHaveStableKeysAndAreDeterministic`, `testTheGroupOfDrawCountsTheMainDeckAndNamesTheLegend`, `testACardNotReadWholeIsNamedInUnreadAndInAstStatus` · `CyberpunkTextKpiTest.php` ; `testHanakoControlDrawAndHandIsEighteen`, `testOlaRryDestructionIsNineAndThreeUnitsStealTwo` · `CyberpunkTextKpiOnTheListsTest.php` | les autres groupes des listes |
| `verbs` | `draw` 3 exemplaires, règle 11.8 ; `give` sans règle | `testEachVerbCarriesItsRuleAndTheKeywordEffectsAreNotVerbs` · `CyberpunkTextKpiTest.php` | les verbes des listes ; leurs probabilités |
| `keywords` | `{Blocker}` porté 2, nommé 1 ; gig control porte 12 `{Blocker}` | `testAKeywordIsCarriedOrNamed` · `CyberpunkTextKpiTest.php` ; `testGigControlHasTwelveBlockersAndFiveQuick` · `CyberpunkTextKpiOnTheListsTest.php` | les autres mots-clefs des listes ; leurs probabilités |
| `ast_status` | main 9 / 1 / 0 / 10 (complete, partial, unparsed, empty), Legends 1 / 0 / 0 / 2 ; gig control sans carte non `complete` | `testACardNotReadWholeIsNamedInUnreadAndInAstStatus` · `CyberpunkTextKpiTest.php` ; `testGigControlHasTwelveBlockersAndFiveQuick` · `CyberpunkTextKpiOnTheListsTest.php` | les sept autres listes |
| `cost_changes` | `this_card` 2, `another` 0, `free` 1, `any` 3, `applied: false` | `testCostChangesAreCountedByKindAndNeverApplied` · `CyberpunkTextKpiTest.php` | aucune valeur des listes (Hanako Control 3 / 3 / 5, 8, n'est qu'une mesure de la fiche) |
| `attackers` | 20 cartes, 4 Units de coût 3, 2 Units `{Adrenaline}` de coût 2 : tour 1, 1 − C(18, 7) / C(20, 7) = 0,589474 ; tour 2, premier siège 1 − [C(18, 7) / C(20, 7)] × 11 / 13 = 0,652632, second 1 − [C(14, 7) / C(20, 7)] × 11 / 13 = 0,962539 | `testOnTurnOneOnlyAnAdrenalineUnitAttacks`, `testOnTurnTwoAUnitSeenOnTurnOneUnderItsCeilingAttacks`, `testTheAttackersPayloadNamesItsReadingAndTheGoSoloLegend` · `CyberpunkAttackKpiTest.php` | les tours 3 à 10 ; aucune valeur des huit listes |
| `steal_power` | ⌊P / 10⌋ + 1 : 0 → 0, 1 et 9 → 1, 10 et 15 → 2, 20 → 3 ; ola RRY 3 Units de puissance ≥ 10, gig control 0 | `testTheGigsAUnitSteals`, `testStealPowerAndReactions` · `CyberpunkAttackKpiTest.php` ; `testOlaRryDestructionIsNineAndThreeUnitsStealTwo`, `testGigControlHasTwelveBlockersAndFiveQuick` · `CyberpunkTextKpiOnTheListsTest.php` | IDEAL BLUE MONO et Relic Smasher (2 chacun) |
| `reactions` | `{Quick}` 3, `{Blocker}` 0 ; gig control 12 et 5 | `testStealPowerAndReactions` · `CyberpunkAttackKpiTest.php` ; `testGigControlHasTwelveBlockersAndFiveQuick` · `CyberpunkTextKpiOnTheListsTest.php` | sa probabilité d'avoir vu : aucun test ne l'affirme |

<a id="gigs"></a>
### Gigs et Street Cred — [fiche 2.8](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.8-cyberpunkgigkpi.md)

| KPI | Valeur de contrôle (à la main) | Propriété tenue (test · fichier) | Ce que rien ne tient |
|---|---|---|---|
| `street_cred_by_turn` | l'espérance d'un dN est (N + 1) / 2 : la table de [`game-model.md#gigs`](game-model.md#gigs), croissant 2,5 · 6 · 10,5 · 16 · 22,5 · 33, décroissant 6,5 · 12 · 16,5 · 20 · 22,5 · 33 | `testTheExpectedStreetCredIsTheSurveyUnderBothOrders` · `CyberpunkGigKpiTest.php` | — |
| `street_cred_conditions` | un seuil « less than 20 ☆ » contre l'énumération de la somme des dés aux tours 1 à 5, `at_least` son complément ; la parité de la Street Cred vaut 0,5 à chaque tour, chaque Gig portant autant de faces paires qu'impaires | `testAStreetCredThresholdIsExactOnTheSumOfTheDice`, `testAStreetCredAgainstARivalHasNoProbabilityAndSaysWhy` · `CyberpunkGigKpiTest.php` ; la loi de la somme : `testTheSumIsTheEnumeration` · `CyberpunkDiceLawTest.php` ; gig control, parité 2 exemplaires, 0,5 : `testGigControlChangesItsGigsAndReadsItsStreetCredParity` · `CyberpunkGigKpiOnTheListsTest.php` | les lectures des sept autres listes |
| `gig_conditions` | d12 ≥ 8 : 5 / 12 ; d4 et d6 ne montrent jamais 8 ; une paire sur d4 et d6 : 4 / 24 ; un min ou un max sur le dé lancé : 2 / N (0,5 au tour 1 croissant, 0,1 au tour 6, 0 ensuite) | `testTheGigReadingsAreRankedAndComputedOnTheDice` · `CyberpunkGigKpiTest.php` ; les lois contre l'énumération de chaque issue à `1e-12` : `testTheSumIsTheEnumeration`, `testPairsAndDistinctValuesAreTheEnumeration`, `testJointRequirementsAreTheEnumeration`, `testARequirementReadsTheDieMinMaxAndItsKind` · `CyberpunkDiceLawTest.php` ; OLA RRG, « 8+ » 3 exemplaires, 5 / 12 : `testOlaRrgReadsAGigOfEightOrMore` · `CyberpunkGigKpiOnTheListsTest.php` | les formes `different_values`, `min_max` et `all` ne sont tenues qu'à travers leurs lois, pas par une valeur de liste |
| `gig_changes` | `increase` 2 exemplaires × « up to 6 » = 12, `amount_is_maximum` ; `set` sans montant ; gig control : `adjust` 6 (6 en tout), `set` 3 + Padre, `swap` 3, `reroll` une Legend | `testTheChangesAreCountedByGenreWithTheirPrintedAmount` · `CyberpunkGigKpiTest.php` ; `testGigControlChangesItsGigsAndReadsItsStreetCredParity` · `CyberpunkGigKpiOnTheListsTest.php` | sa probabilité d'avoir vu : aucun test ne l'affirme ; les sept autres listes |

<a id="regles-citees"></a>
## Les règles citées

Un test relit chaque numéro qu'un payload cite dans le règlement :

| Famille | Test · fichier |
|---|---|
| Tour | `testEveryCitedRuleIsInTheRulebook` · `CyberpunkTurnModelTest.php` (les constantes `RULE_*`, chacune avec un fragment de son texte) |
| Legends | `testEveryCitedRuleIsInTheRulebook` · `CyberpunkLegendKpiTest.php` |
| Composition | `testEveryCitedRuleIsInTheRulebook` · `CyberpunkCompositionKpiTest.php` |
| Texte compilé (`effect_groups`, `verbs`, `keywords`, `ast_status`, `cost_changes`, `attackers`, `steal_power`, `reactions`) | `testEveryRuleTheTextKpisCiteIsInTheRulebook` · `CyberpunkTextKpiOnTheListsTest.php` |
| Gigs | `testEveryRuleTheGigKpisCiteIsInTheRulebook` · `CyberpunkGigKpiOnTheListsTest.php` |

**Pioche, Vente et €$ et coût ne sont relues par aucun test** : leurs tests comparent la liste `rules` d'un payload à
une liste écrite, sans l'ouvrir dans le règlement ; seules les règles qu'elles partagent avec les constantes de
`CyberpunkTurnModel` le sont.
