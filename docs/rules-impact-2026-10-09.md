# Impact d'un diff de règlement — 2026-10-09

- **Ancien** : `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` (révision `2026-07-16`) — 2381 numéros
- **Nouveau** : `var/rules-convert/rup5.md` (révision `2026-10-09`) — 2493 numéros
- **Recensement** : 58 140 citations sur 2 276 règles (`docs/rules-citations.md`)

**Ce rapport ne juge pas, il n'oublie pas.** Il est *traité* quand chacune de ses lignes est cochée, renumérotée ou ouverte en task — et **aucun import en base ne se fait avant** (`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement », étape 5).

| Ce que la révision fait | Règles | Citations | S | D | H |
|---|---|---|---|---|---|
| **décale** un bloc | 707 | 17604 | 2044 | 11593 | 3967 |
| modifie un texte | 161 | 8113 | 770 | 5396 | 1947 |
| retire | 387 | 6763 | 672 | 4530 | 1561 |
| renomme | 1 | 22 | 3 | 16 | 3 |
| ajoute | 499 | 0 | 0 | 0 | 0 |

## 1. Décalages — le renommage mécanique, PROPOSÉ et non appliqué

Un bloc décalé rend fausse **toute** citation de ces numéros sans qu'une ligne ne plante. Les commandes ci-dessous portent des **couples exacts**, bornés des deux côtés, et vont du numéro le plus haut au plus bas — l'ordre inverse renommerait deux fois les mêmes lignes.

### `103.1 → 103.1.b.4` devient `103.2 → 103.2.b.4` (k = +1, 7 numéros)

| Avant | Après |
|---|---|
| 103.1.b.4 | 103.2.b.4 |
| 103.1.b.3 | 103.2.b.3 |
| 103.1.b.2 | 103.2.b.2 |
| 103.1.b.1 | 103.2.b.1 |
| 103.1.b | 103.2.b |
| 103.1.a | 103.2.a |
| 103.1 | 103.2 |

**72 citations documentaires**, 31 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])103\.1\.b\.4([^0-9]|$)/\1103.2.b.4\2/g
    s/(^|[^0-9.])103\.1\.b\.3([^0-9]|$)/\1103.2.b.3\2/g
    s/(^|[^0-9.])103\.1\.b\.2([^0-9]|$)/\1103.2.b.2\2/g
    s/(^|[^0-9.])103\.1\.b\.1([^0-9]|$)/\1103.2.b.1\2/g
    s/(^|[^0-9.])103\.1\.b([^0-9]|$)/\1103.2.b\2/g
    s/(^|[^0-9.])103\.1\.a([^0-9]|$)/\1103.2.a\2/g
    s/(^|[^0-9.])103\.1([^0-9]|$)/\1103.2\2/g
' \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Play/PaymentSolver.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php \
    src/Plugin/Riftbound/Query/RiftboundCardCatalog.php \
    src/Plugin/Riftbound/Query/RiftboundCatalogFilter.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentity.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/RiftboundDeckLegality.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/verification.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentityTest.php \
    tests/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionBaseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php \
    tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php \
    tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php
```

### `103.2 → 103.4.c` devient `103.3 → 103.5.c` (k = +1, 22 numéros)

| Avant | Après |
|---|---|
| 103.4.c | 103.5.c |
| 103.4.b | 103.5.b |
| 103.4.a | 103.5.a |
| 103.4 | 103.5 |
| 103.3.b | 103.4.b |
| 103.3.a.1 | 103.4.a.1 |
| 103.3.a | 103.4.a |
| 103.3 | 103.4 |
| 103.2.e | 103.3.e |
| 103.2.d.3 | 103.3.d.3 |
| 103.2.d.2 | 103.3.d.2 |
| 103.2.d.1 | 103.3.d.1 |
| 103.2.d | 103.3.d |
| 103.2.c | 103.3.c |
| 103.2.b.2 | 103.3.b.2 |
| 103.2.b.1 | 103.3.b.1 |
| 103.2.b | 103.3.b |
| 103.2.a.3 | 103.3.a.3 |
| 103.2.a.2 | 103.3.a.2 |
| 103.2.a.1 | 103.3.a.1 |
| 103.2.a | 103.3.a |
| 103.2 | 103.3 |

**300 citations documentaires**, 72 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])103\.4\.c([^0-9]|$)/\1103.5.c\2/g
    s/(^|[^0-9.])103\.4\.b([^0-9]|$)/\1103.5.b\2/g
    s/(^|[^0-9.])103\.4\.a([^0-9]|$)/\1103.5.a\2/g
    s/(^|[^0-9.])103\.4([^0-9]|$)/\1103.5\2/g
    s/(^|[^0-9.])103\.3\.b([^0-9]|$)/\1103.4.b\2/g
    s/(^|[^0-9.])103\.3\.a\.1([^0-9]|$)/\1103.4.a.1\2/g
    s/(^|[^0-9.])103\.3\.a([^0-9]|$)/\1103.4.a\2/g
    s/(^|[^0-9.])103\.3([^0-9]|$)/\1103.4\2/g
    s/(^|[^0-9.])103\.2\.e([^0-9]|$)/\1103.3.e\2/g
    s/(^|[^0-9.])103\.2\.d\.3([^0-9]|$)/\1103.3.d.3\2/g
    s/(^|[^0-9.])103\.2\.d\.2([^0-9]|$)/\1103.3.d.2\2/g
    s/(^|[^0-9.])103\.2\.d\.1([^0-9]|$)/\1103.3.d.1\2/g
    s/(^|[^0-9.])103\.2\.d([^0-9]|$)/\1103.3.d\2/g
    s/(^|[^0-9.])103\.2\.c([^0-9]|$)/\1103.3.c\2/g
    s/(^|[^0-9.])103\.2\.b\.2([^0-9]|$)/\1103.3.b.2\2/g
    s/(^|[^0-9.])103\.2\.b\.1([^0-9]|$)/\1103.3.b.1\2/g
    s/(^|[^0-9.])103\.2\.b([^0-9]|$)/\1103.3.b\2/g
    s/(^|[^0-9.])103\.2\.a\.3([^0-9]|$)/\1103.3.a.3\2/g
    s/(^|[^0-9.])103\.2\.a\.2([^0-9]|$)/\1103.3.a.2\2/g
    s/(^|[^0-9.])103\.2\.a\.1([^0-9]|$)/\1103.3.a.1\2/g
    s/(^|[^0-9.])103\.2\.a([^0-9]|$)/\1103.3.a\2/g
    s/(^|[^0-9.])103\.2([^0-9]|$)/\1103.3\2/g
' \
    .agent/database.md \
    .agent/routing.md \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php \
    src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php \
    src/Plugin/Riftbound/Entity/CardRiftbound.php \
    src/Plugin/Riftbound/Exception/InvalidSideboardSubstitutionException.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Effect/Condition/ThisBattlefieldIsControlled.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundDrawKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundSupplyKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundUsageBound.php \
    src/Plugin/Riftbound/Query/Kpi/RiftboundResourceKpiView.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/ArchetypeSignature.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckComposition.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckCompositionBuilder.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckPowerBudget.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentity.php \
    src/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/RiftboundDeckLegality.php \
    src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/classification.md \
    src/Plugin/Riftbound/document/deck-analyse/corpus-baseline.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-draw.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-supply.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/deck-analyse/verification.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/DeckBuildControllerTest.php \
    tests/Api/GameSessionChosenChampionTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php \
    tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php \
    tests/Plugin/Riftbound/Kpi/RiftboundNeverDrawnPilesTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundPrintingsShareOneNameTest.php \
    tests/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MulliganViewFactoryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionBaseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php \
    tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php \
    tests/Plugin/Riftbound/Service/RiftboundUnlimitedCopiesTest.php
```

### `108.4.d → 108.4.d` devient `108.4.e → 108.4.e` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 108.4.d | 108.4.e |

**6 citations documentaires**, 4 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])108\.4\.d([^0-9]|$)/\1108.4.e\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/Game/ZoneId.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `143.2.a → 143.2.a` devient `143.2.b → 143.2.b` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 143.2.a | 143.2.b |

**4 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])143\.2\.a([^0-9]|$)/\1143.2.b\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `143.2.b.1 → 143.2.b.1` devient `143.2.c.1 → 143.2.c.1` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 143.2.b.1 | 143.2.c.1 |

**7 citations documentaires**, 3 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])143\.2\.b\.1([^0-9]|$)/\1143.2.c.1\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php
```

### `191.1 → 191.4.e` devient `191.2 → 191.5.e` (k = +1, 17 numéros)

| Avant | Après |
|---|---|
| 191.4.e | 191.5.e |
| 191.4.d | 191.5.d |
| 191.4.c | 191.5.c |
| 191.4.b | 191.5.b |
| 191.4.a.1 | 191.5.a.1 |
| 191.4.a | 191.5.a |
| 191.4 | 191.5 |
| 191.3.d | 191.4.d |
| 191.3.c | 191.4.c |
| 191.3.b | 191.4.b |
| 191.3.a | 191.4.a |
| 191.3 | 191.4 |
| 191.2.c | 191.3.c |
| 191.2.b | 191.3.b |
| 191.2.a | 191.3.a |
| 191.2 | 191.3 |
| 191.1 | 191.2 |

**53 citations documentaires**, 13 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])191\.4\.e([^0-9]|$)/\1191.5.e\2/g
    s/(^|[^0-9.])191\.4\.d([^0-9]|$)/\1191.5.d\2/g
    s/(^|[^0-9.])191\.4\.c([^0-9]|$)/\1191.5.c\2/g
    s/(^|[^0-9.])191\.4\.b([^0-9]|$)/\1191.5.b\2/g
    s/(^|[^0-9.])191\.4\.a\.1([^0-9]|$)/\1191.5.a.1\2/g
    s/(^|[^0-9.])191\.4\.a([^0-9]|$)/\1191.5.a\2/g
    s/(^|[^0-9.])191\.4([^0-9]|$)/\1191.5\2/g
    s/(^|[^0-9.])191\.3\.d([^0-9]|$)/\1191.4.d\2/g
    s/(^|[^0-9.])191\.3\.c([^0-9]|$)/\1191.4.c\2/g
    s/(^|[^0-9.])191\.3\.b([^0-9]|$)/\1191.4.b\2/g
    s/(^|[^0-9.])191\.3\.a([^0-9]|$)/\1191.4.a\2/g
    s/(^|[^0-9.])191\.3([^0-9]|$)/\1191.4\2/g
    s/(^|[^0-9.])191\.2\.c([^0-9]|$)/\1191.3.c\2/g
    s/(^|[^0-9.])191\.2\.b([^0-9]|$)/\1191.3.b\2/g
    s/(^|[^0-9.])191\.2\.a([^0-9]|$)/\1191.3.a\2/g
    s/(^|[^0-9.])191\.2([^0-9]|$)/\1191.3\2/g
    s/(^|[^0-9.])191\.1([^0-9]|$)/\1191.2\2/g
' \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Service/GameSetup/MysticReversalNewChoicesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php
```

### `204.3.b → 204.3.b` devient `204.3.a → 204.3.a` (k = -1, 1 numéros)

| Avant | Après |
|---|---|
| 204.3.b | 204.3.a |

**50 citations documentaires**, 27 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])204\.3\.b([^0-9]|$)/\1204.3.a\2/g
' \
    docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Effect/CostGatedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Service/GameSetup/AnswerVerb.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivatedAdds.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceExhaustAndOccurrencesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RelativeMightPoolAndChosenAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php
```

### `323.6 → 323.6` devient `323.5 → 323.5` (k = -1, 1 numéros)

| Avant | Après |
|---|---|
| 323.6 | 323.5 |

**21 citations documentaires**, 16 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])323\.6([^0-9]|$)/\1323.5\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php
```

### `323.8.a → 323.8.a` devient `323.7.a → 323.7.a` (k = -1, 1 numéros)

| Avant | Après |
|---|---|
| 323.8.a | 323.7.a |

**11 citations documentaires**, 5 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])323\.8\.a([^0-9]|$)/\1323.7.a\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php
```

### `323.11 → 323.14` devient `323.10 → 323.13` (k = -1, 5 numéros)

| Avant | Après |
|---|---|
| 323.11 | 323.10 |
| 323.11.a | 323.10.a |
| 323.12 | 323.11 |
| 323.13 | 323.12 |
| 323.14 | 323.13 |

**87 citations documentaires**, 24 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])323\.11([^0-9]|$)/\1323.10\2/g
    s/(^|[^0-9.])323\.11\.a([^0-9]|$)/\1323.10.a\2/g
    s/(^|[^0-9.])323\.12([^0-9]|$)/\1323.11\2/g
    s/(^|[^0-9.])323\.13([^0-9]|$)/\1323.12\2/g
    s/(^|[^0-9.])323\.14([^0-9]|$)/\1323.13\2/g
' \
    docs/adr/0017-schema-1-12-units-et-contestedby.md \
    docs/adr/0044-le-defaut-de-main-phase-active.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/FirstPlayThenFirstMovePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/DesignedProfiles.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionCpuShowdownTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Api/GameSessionTriggeredTargetTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php
```

### `355.17 → 355.17` devient `355.18 → 355.18` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 355.17 | 355.18 |

**2 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])355\.17([^0-9]|$)/\1355.18\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `386 → 388` devient `387 → 389` (k = +1, 8 numéros)

| Avant | Après |
|---|---|
| 388 | 389 |
| 387.3 | 388.3 |
| 387.2 | 388.2 |
| 387.1.b | 388.1.b |
| 387.1.a | 388.1.a |
| 387.1 | 388.1 |
| 387 | 388 |
| 386 | 387 |

**167 citations documentaires**, 36 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])388([^0-9]|$)/\1389\2/g
    s/(^|[^0-9.])387\.3([^0-9]|$)/\1388.3\2/g
    s/(^|[^0-9.])387\.2([^0-9]|$)/\1388.2\2/g
    s/(^|[^0-9.])387\.1\.b([^0-9]|$)/\1388.1.b\2/g
    s/(^|[^0-9.])387\.1\.a([^0-9]|$)/\1388.1.a\2/g
    s/(^|[^0-9.])387\.1([^0-9]|$)/\1388.1\2/g
    s/(^|[^0-9.])387([^0-9]|$)/\1388\2/g
    s/(^|[^0-9.])386([^0-9]|$)/\1387\2/g
' \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md \
    docs/adr/0120-schema-1-84-la-liaison-de-pas.md \
    docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md \
    docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md \
    docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectAddress.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Effect/StepBinding.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Service/GameSetup/ChoosingAPlayerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MelAndWildClawTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TwistedFateReflexiveTriggerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderBindingsAndCostsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php
```

### `389 → 394.1` devient `390 → 395.1` (k = +1, 18 numéros)

| Avant | Après |
|---|---|
| 394.1 | 395.1 |
| 394 | 395 |
| 393 | 394 |
| 392 | 393 |
| 391 | 392 |
| 390.5.c.2 | 391.5.c.2 |
| 390.5.c.1 | 391.5.c.1 |
| 390.5.c | 391.5.c |
| 390.5.b | 391.5.b |
| 390.5.a | 391.5.a |
| 390.5 | 391.5 |
| 390.4 | 391.4 |
| 390.3.a | 391.3.a |
| 390.3 | 391.3 |
| 390.2 | 391.2 |
| 390.1 | 391.1 |
| 390 | 391 |
| 389 | 390 |

**448 citations documentaires**, 109 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])394\.1([^0-9]|$)/\1395.1\2/g
    s/(^|[^0-9.])394([^0-9]|$)/\1395\2/g
    s/(^|[^0-9.])393([^0-9]|$)/\1394\2/g
    s/(^|[^0-9.])392([^0-9]|$)/\1393\2/g
    s/(^|[^0-9.])391([^0-9]|$)/\1392\2/g
    s/(^|[^0-9.])390\.5\.c\.2([^0-9]|$)/\1391.5.c.2\2/g
    s/(^|[^0-9.])390\.5\.c\.1([^0-9]|$)/\1391.5.c.1\2/g
    s/(^|[^0-9.])390\.5\.c([^0-9]|$)/\1391.5.c\2/g
    s/(^|[^0-9.])390\.5\.b([^0-9]|$)/\1391.5.b\2/g
    s/(^|[^0-9.])390\.5\.a([^0-9]|$)/\1391.5.a\2/g
    s/(^|[^0-9.])390\.5([^0-9]|$)/\1391.5\2/g
    s/(^|[^0-9.])390\.4([^0-9]|$)/\1391.4\2/g
    s/(^|[^0-9.])390\.3\.a([^0-9]|$)/\1391.3.a\2/g
    s/(^|[^0-9.])390\.3([^0-9]|$)/\1391.3\2/g
    s/(^|[^0-9.])390\.2([^0-9]|$)/\1391.2\2/g
    s/(^|[^0-9.])390\.1([^0-9]|$)/\1391.1\2/g
    s/(^|[^0-9.])390([^0-9]|$)/\1391\2/g
    s/(^|[^0-9.])389([^0-9]|$)/\1390\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0051-schema-1-38-les-capacites-retardees.md \
    docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md \
    docs/adr/0054-schema-1-39-un-chain-item-sans-source.md \
    docs/adr/0073-schema-1-52-lidentite-du-fait.md \
    docs/adr/0079-schema-1-56-la-cible-dune-capacite-retardee.md \
    docs/adr/0093-schema-1-62-le-prevent-value.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md \
    docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md \
    docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md \
    docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md \
    docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md \
    docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php \
    src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/LeaveChain.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Damage/BonusDamage.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Delayed/DelayedAbility.php \
    src/Plugin/Riftbound/Game/Delayed/DelayedAbilityReader.php \
    src/Plugin/Riftbound/Game/Delayed/DelayedQuantifier.php \
    src/Plugin/Riftbound/Game/Delayed/DelayedWindow.php \
    src/Plugin/Riftbound/Game/Effect/CompiledEffect.php \
    src/Plugin/Riftbound/Game/Effect/Condition/LimitedPlayWasMade.php \
    src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectAddress.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Layers/EffectDuration.php \
    src/Plugin/Riftbound/Game/Layers/ModifierOperation.php \
    src/Plugin/Riftbound/Game/Play/CostResolver.php \
    src/Plugin/Riftbound/Game/Play/EntryStateResolver.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspendedResolution.php \
    src/Plugin/Riftbound/Game/Replacement/ApplicableDeathReplacement.php \
    src/Plugin/Riftbound/Game/Replacement/DeathReplacement.php \
    src/Plugin/Riftbound/Game/Replacement/DeathReplacements.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/PendingTrigger.php \
    src/Plugin/Riftbound/Service/GameSetup/BonusDamageShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DeathReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplacementBodyShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDelayedAbilityReader.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/UnreadableReplacementBody.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Damage/BonusDamageTest.php \
    tests/Plugin/Riftbound/Game/Delayed/DelayedAbilityTest.php \
    tests/Plugin/Riftbound/Game/Delayed/DelayedTriggerTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventIdentityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BonusDamageShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DeathReplacementShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DelayedReplacementCorpusTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/LegionAndTurnHistoryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceExhaustAndOccurrencesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpellOwnCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneSixtyToOneNinetyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/StateConditionsAndDamageTriggerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TheIdentityOfAFactTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TrashTriggerAndLegionInsteadTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEighteenToHundredFortyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php \
    tests/Plugin/Riftbound/Service/Simulation/MeasuredSeedReplayTest.php
```

### `396 → 403.1.b` devient `397 → 404.1.b` (k = +1, 22 numéros)

| Avant | Après |
|---|---|
| 403.1.b | 404.1.b |
| 403.1.a | 404.1.a |
| 403.1 | 404.1 |
| 403 | 404 |
| 402.4.b | 403.4.b |
| 402.4.a | 403.4.a |
| 402.4 | 403.4 |
| 402.3 | 403.3 |
| 402.2 | 403.2 |
| 402.1.a | 403.1.a |
| 402.1 | 403.1 |
| 402 | 403 |
| 401.2 | 402.2 |
| 401.1 | 402.1 |
| 401 | 402 |
| 400.2 | 401.2 |
| 400.1 | 401.1 |
| 400 | 401 |
| 399 | 400 |
| 398 | 399 |
| 397 | 398 |
| 396 | 397 |

**325 citations documentaires**, 94 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])403\.1\.b([^0-9]|$)/\1404.1.b\2/g
    s/(^|[^0-9.])403\.1\.a([^0-9]|$)/\1404.1.a\2/g
    s/(^|[^0-9.])403\.1([^0-9]|$)/\1404.1\2/g
    s/(^|[^0-9.])403([^0-9]|$)/\1404\2/g
    s/(^|[^0-9.])402\.4\.b([^0-9]|$)/\1403.4.b\2/g
    s/(^|[^0-9.])402\.4\.a([^0-9]|$)/\1403.4.a\2/g
    s/(^|[^0-9.])402\.4([^0-9]|$)/\1403.4\2/g
    s/(^|[^0-9.])402\.3([^0-9]|$)/\1403.3\2/g
    s/(^|[^0-9.])402\.2([^0-9]|$)/\1403.2\2/g
    s/(^|[^0-9.])402\.1\.a([^0-9]|$)/\1403.1.a\2/g
    s/(^|[^0-9.])402\.1([^0-9]|$)/\1403.1\2/g
    s/(^|[^0-9.])402([^0-9]|$)/\1403\2/g
    s/(^|[^0-9.])401\.2([^0-9]|$)/\1402.2\2/g
    s/(^|[^0-9.])401\.1([^0-9]|$)/\1402.1\2/g
    s/(^|[^0-9.])401([^0-9]|$)/\1402\2/g
    s/(^|[^0-9.])400\.2([^0-9]|$)/\1401.2\2/g
    s/(^|[^0-9.])400\.1([^0-9]|$)/\1401.1\2/g
    s/(^|[^0-9.])400([^0-9]|$)/\1401\2/g
    s/(^|[^0-9.])399([^0-9]|$)/\1400\2/g
    s/(^|[^0-9.])398([^0-9]|$)/\1399\2/g
    s/(^|[^0-9.])397([^0-9]|$)/\1398\2/g
    s/(^|[^0-9.])396([^0-9]|$)/\1397\2/g
' \
    .agent/mesures.md \
    docs/adr/0013-chain-items-source.md \
    docs/adr/0034-schema-1-21-awaitscontroller.md \
    docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md \
    docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md \
    docs/adr/0083-schema-1-60-les-capacites-empruntees.md \
    docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md \
    docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/AwaitingKind.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainItemKind.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/ReactionActionKind.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Layers/PassiveGrant.php \
    src/Plugin/Riftbound/Game/Layers/PermissionGrants.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscard.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscount.php \
    src/Plugin/Riftbound/Game/Play/ActivationExhaust.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/ActivationRecycle.php \
    src/Plugin/Riftbound/Game/Play/ActivationRestriction.php \
    src/Plugin/Riftbound/Game/Play/ActivationSpendBuff.php \
    src/Plugin/Riftbound/Game/Play/AdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/Payable.php \
    src/Plugin/Riftbound/Game/Play/PayableAction.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/PlayerRestriction.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/ActivationDiscountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscount.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundModeChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentSources.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReactionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionEmpowerTest.php \
    tests/Plugin/Riftbound/Game/Action/HideTest.php \
    tests/Plugin/Riftbound/Game/Chain/ChainTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationNeedsATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSourceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UdyrModesNotChosenThisTurnTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php
```

### `403.2 → 406.5` devient `404.2 → 407.5` (k = +1, 15 numéros)

| Avant | Après |
|---|---|
| 406.5 | 407.5 |
| 406.4 | 407.4 |
| 406.3 | 407.3 |
| 406.2 | 407.2 |
| 406.1 | 407.1 |
| 406 | 407 |
| 405.2 | 406.2 |
| 405.1 | 406.1 |
| 405 | 406 |
| 404.2.a | 405.2.a |
| 404.2 | 405.2 |
| 404.1 | 405.1 |
| 404 | 405 |
| 403.3 | 404.3 |
| 403.2 | 404.2 |

**116 citations documentaires**, 35 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])406\.5([^0-9]|$)/\1407.5\2/g
    s/(^|[^0-9.])406\.4([^0-9]|$)/\1407.4\2/g
    s/(^|[^0-9.])406\.3([^0-9]|$)/\1407.3\2/g
    s/(^|[^0-9.])406\.2([^0-9]|$)/\1407.2\2/g
    s/(^|[^0-9.])406\.1([^0-9]|$)/\1407.1\2/g
    s/(^|[^0-9.])406([^0-9]|$)/\1407\2/g
    s/(^|[^0-9.])405\.2([^0-9]|$)/\1406.2\2/g
    s/(^|[^0-9.])405\.1([^0-9]|$)/\1406.1\2/g
    s/(^|[^0-9.])405([^0-9]|$)/\1406\2/g
    s/(^|[^0-9.])404\.2\.a([^0-9]|$)/\1405.2.a\2/g
    s/(^|[^0-9.])404\.2([^0-9]|$)/\1405.2\2/g
    s/(^|[^0-9.])404\.1([^0-9]|$)/\1405.1\2/g
    s/(^|[^0-9.])404([^0-9]|$)/\1405\2/g
    s/(^|[^0-9.])403\.3([^0-9]|$)/\1404.3\2/g
    s/(^|[^0-9.])403\.2([^0-9]|$)/\1404.2\2/g
' \
    .agent/mesures.md \
    docs/adr/0025-schema-1-23-stage-de-la-suspension.md \
    docs/adr/0029-schema-1-27-stage-optional-cost.md \
    docs/adr/0034-schema-1-21-awaitscontroller.md \
    docs/adr/0088-rolled-back-from-est-une-provenance-d-etat.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Effect/CompiledEffect.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentSources.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionEmpowerTest.php \
    tests/Api/GameSessionEquipTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php
```

### `408 → 411` devient `409 → 412` (k = +1, 13 numéros)

| Avant | Après |
|---|---|
| 411 | 412 |
| 410.2.b | 411.2.b |
| 410.2.a | 411.2.a |
| 410.2 | 411.2 |
| 410.1.b.3 | 411.1.b.3 |
| 410.1.b.2 | 411.1.b.2 |
| 410.1.b.1 | 411.1.b.1 |
| 410.1.b | 411.1.b |
| 410.1.a | 411.1.a |
| 410.1 | 411.1 |
| 410 | 411 |
| 409 | 410 |
| 408 | 409 |

**399 citations documentaires**, 122 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])411([^0-9]|$)/\1412\2/g
    s/(^|[^0-9.])410\.2\.b([^0-9]|$)/\1411.2.b\2/g
    s/(^|[^0-9.])410\.2\.a([^0-9]|$)/\1411.2.a\2/g
    s/(^|[^0-9.])410\.2([^0-9]|$)/\1411.2\2/g
    s/(^|[^0-9.])410\.1\.b\.3([^0-9]|$)/\1411.1.b.3\2/g
    s/(^|[^0-9.])410\.1\.b\.2([^0-9]|$)/\1411.1.b.2\2/g
    s/(^|[^0-9.])410\.1\.b\.1([^0-9]|$)/\1411.1.b.1\2/g
    s/(^|[^0-9.])410\.1\.b([^0-9]|$)/\1411.1.b\2/g
    s/(^|[^0-9.])410\.1\.a([^0-9]|$)/\1411.1.a\2/g
    s/(^|[^0-9.])410\.1([^0-9]|$)/\1411.1\2/g
    s/(^|[^0-9.])410([^0-9]|$)/\1411\2/g
    s/(^|[^0-9.])409([^0-9]|$)/\1410\2/g
    s/(^|[^0-9.])408([^0-9]|$)/\1409\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/PROJECT_GUIDELINES.md \
    docs/adr/0044-le-defaut-de-main-phase-active.md \
    docs/adr/0051-schema-1-38-les-capacites-retardees.md \
    docs/adr/0073-schema-1-52-lidentite-du-fait.md \
    docs/adr/0084-schema-1-61-la-file-des-tours.md \
    docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md \
    docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md \
    docs/adr/README.md \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/RevealFromDeck.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/AwaitingKind.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/BestScoreMainPhasePolicy.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/FirstPlayThenFirstMovePolicy.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhasePolicy.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhasePolicyCatalog.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseView.php \
    src/Plugin/Riftbound/Game/Decision/OptionalCost/DeclinesOptionalCostsPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/FirstReactionPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ScoredCandidate.php \
    src/Plugin/Riftbound/Game/Effect/CompiledInstruction.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventOccurredThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/ConditionalInstruction.php \
    src/Plugin/Riftbound/Game/Effect/CostGatedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EachSeatMayInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayerTarget.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Trigger/EventIdentity.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/PendingTrigger.php \
    src/Plugin/Riftbound/Service/GameSetup/AnswerVerb.php \
    src/Plugin/Riftbound/Service/GameSetup/ChooserControlsShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DamageSource.php \
    src/Plugin/Riftbound/Service/GameSetup/EachSeatKeepsShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EventOccurredConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/MainPhaseViewFactory.php \
    src/Plugin/Riftbound/Service/GameSetup/OptionChoiceShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEachSeatChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReactionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBaseCostTest.php \
    tests/Api/GameSessionCpuReactionTest.php \
    tests/Api/GameSessionPlayCardTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php \
    tests/Plugin/Riftbound/Game/Action/StunTest.php \
    tests/Plugin/Riftbound/Game/AdditionalTurnTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventIdentityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/CardChangesZoneTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ChoosingAPlayerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DiscardWithoutATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DivineJudgmentAndCataclysmicDuelTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EachPlayerKillsAndRevealUntilTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KingsEdictAndBlindFuryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainLiteralReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TheIdentityOfAFactTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEighteenToHundredFortyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VoidHatchlingLookBeforeRevealTest.php
```

### `411.2 → 411.6.a` devient `412.2 → 412.6.a` (k = +1, 7 numéros)

| Avant | Après |
|---|---|
| 411.6.a | 412.6.a |
| 411.6 | 412.6 |
| 411.5.a | 412.5.a |
| 411.5 | 412.5 |
| 411.4 | 412.4 |
| 411.3 | 412.3 |
| 411.2 | 412.2 |

**22 citations documentaires**, 10 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])411\.6\.a([^0-9]|$)/\1412.6.a\2/g
    s/(^|[^0-9.])411\.6([^0-9]|$)/\1412.6\2/g
    s/(^|[^0-9.])411\.5\.a([^0-9]|$)/\1412.5.a\2/g
    s/(^|[^0-9.])411\.5([^0-9]|$)/\1412.5\2/g
    s/(^|[^0-9.])411\.4([^0-9]|$)/\1412.4\2/g
    s/(^|[^0-9.])411\.3([^0-9]|$)/\1412.3\2/g
    s/(^|[^0-9.])411\.2([^0-9]|$)/\1412.2\2/g
' \
    docs/adr/0073-schema-1-52-lidentite-du-fait.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Action/StunTest.php
```

### `413 → 413.4.a` devient `414 → 414.4.a` (k = +1, 9 numéros)

| Avant | Après |
|---|---|
| 413.4.a | 414.4.a |
| 413.4 | 414.4 |
| 413.3 | 414.3 |
| 413.2.b | 414.2.b |
| 413.2.a | 414.2.a |
| 413.2 | 414.2 |
| 413.1.a | 414.1.a |
| 413.1 | 414.1 |
| 413 | 414 |

**143 citations documentaires**, 57 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])413\.4\.a([^0-9]|$)/\1414.4.a\2/g
    s/(^|[^0-9.])413\.4([^0-9]|$)/\1414.4\2/g
    s/(^|[^0-9.])413\.3([^0-9]|$)/\1414.3\2/g
    s/(^|[^0-9.])413\.2\.b([^0-9]|$)/\1414.2.b\2/g
    s/(^|[^0-9.])413\.2\.a([^0-9]|$)/\1414.2.a\2/g
    s/(^|[^0-9.])413\.2([^0-9]|$)/\1414.2\2/g
    s/(^|[^0-9.])413\.1\.a([^0-9]|$)/\1414.1.a\2/g
    s/(^|[^0-9.])413\.1([^0-9]|$)/\1414.1\2/g
    s/(^|[^0-9.])413([^0-9]|$)/\1414\2/g
' \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/Game/Action/Buff.php \
    src/Plugin/Riftbound/Game/Action/Burn.php \
    src/Plugin/Riftbound/Game/Action/Draw.php \
    src/Plugin/Riftbound/Game/Action/PlaceInZone.php \
    src/Plugin/Riftbound/Game/Action/TurnDraw.php \
    src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PlacementDestination.php \
    src/Plugin/Riftbound/Game/Effect/PoolRest.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/classification.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionBaseCostTest.php \
    tests/Api/GameSessionCounterTest.php \
    tests/Api/GameSessionCpuShowdownTest.php \
    tests/Api/GameSessionFlowTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Api/GameSessionPaymentTapTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Api/GameSessionReactionTapsTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Api/GameSessionTargetTest.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Api/GameSessionTriggeredTargetTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Game/Action/RecycleAndDrawShoutTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php
```

### `413.4.c → 415.2` devient `414.4.c → 416.2` (k = +1, 17 numéros)

| Avant | Après |
|---|---|
| 415.2 | 416.2 |
| 415.1.c | 416.1.c |
| 415.1.b | 416.1.b |
| 415.1.a | 416.1.a |
| 415.1 | 416.1 |
| 415 | 416 |
| 414.5 | 415.5 |
| 414.4 | 415.4 |
| 414.3.a | 415.3.a |
| 414.3 | 415.3 |
| 414.2 | 415.2 |
| 414.1.c | 415.1.c |
| 414.1.b | 415.1.b |
| 414.1.a | 415.1.a |
| 414.1 | 415.1 |
| 414 | 415 |
| 413.4.c | 414.4.c |

**352 citations documentaires**, 119 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])415\.2([^0-9]|$)/\1416.2\2/g
    s/(^|[^0-9.])415\.1\.c([^0-9]|$)/\1416.1.c\2/g
    s/(^|[^0-9.])415\.1\.b([^0-9]|$)/\1416.1.b\2/g
    s/(^|[^0-9.])415\.1\.a([^0-9]|$)/\1416.1.a\2/g
    s/(^|[^0-9.])415\.1([^0-9]|$)/\1416.1\2/g
    s/(^|[^0-9.])415([^0-9]|$)/\1416\2/g
    s/(^|[^0-9.])414\.5([^0-9]|$)/\1415.5\2/g
    s/(^|[^0-9.])414\.4([^0-9]|$)/\1415.4\2/g
    s/(^|[^0-9.])414\.3\.a([^0-9]|$)/\1415.3.a\2/g
    s/(^|[^0-9.])414\.3([^0-9]|$)/\1415.3\2/g
    s/(^|[^0-9.])414\.2([^0-9]|$)/\1415.2\2/g
    s/(^|[^0-9.])414\.1\.c([^0-9]|$)/\1415.1.c\2/g
    s/(^|[^0-9.])414\.1\.b([^0-9]|$)/\1415.1.b\2/g
    s/(^|[^0-9.])414\.1\.a([^0-9]|$)/\1415.1.a\2/g
    s/(^|[^0-9.])414\.1([^0-9]|$)/\1415.1\2/g
    s/(^|[^0-9.])414([^0-9]|$)/\1415\2/g
    s/(^|[^0-9.])413\.4\.c([^0-9]|$)/\1414.4.c\2/g
' \
    .agent/ai.md \
    .agent/mesures.md \
    docs/adr/0009-un-code-de-refus-en-vocabulaire-ferme.md \
    docs/adr/0022-schema-1-17-buffed.md \
    docs/adr/0028-schema-1-26-empowered.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php \
    src/Plugin/Riftbound/Ast/Grammar/PermissionModifierParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/Ast/Index/ChainCeiling.php \
    src/Plugin/Riftbound/Entity/CardRiftbound.php \
    src/Plugin/Riftbound/Exception/TurnRuleViolationException.php \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Exhaust.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/Ready.php \
    src/Plugin/Riftbound/Game/Action/ReadyAll.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/TurnDraw.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php \
    src/Plugin/Riftbound/Game/Decision/Choice/BestScoreChoicePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Location/OfferedLocation.php \
    src/Plugin/Riftbound/Game/Decision/OrderTriggers/OfferedOrder.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/StateReading.php \
    src/Plugin/Riftbound/Game/Effect/Condition/CountMatches.php \
    src/Plugin/Riftbound/Game/Effect/Condition/UnitExists.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PassiveRestriction.php \
    src/Plugin/Riftbound/Game/Layers/PermissionRestrictions.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/ActivationCostComponent.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationExhaust.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/AdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/PaymentMode.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/ApplicableDeathReplacement.php \
    src/Plugin/Riftbound/Game/Replacement/DeathReplacements.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementCost.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementInstruction.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/SubjectCondition.php \
    src/Plugin/Riftbound/Game/Turn/TurnTaskId.php \
    src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/MatchesFilterShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/PendingOptionalCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/verification.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionCpuPlaysTest.php \
    tests/Api/GameSessionEmpowerTest.php \
    tests/Plugin/Riftbound/Ast/ChainCeilingTest.php \
    tests/Plugin/Riftbound/Game/Action/ReadyAllTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/UnitExistsTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DamagedSomethingAndDeparturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DesignatingAdditionalCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnBacklineWardenLeonaTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceDerivedAmountsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceExhaustAndOccurrencesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReadyNObjectsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php
```

### `415.3.a → 416.1.c` devient `416.3.a → 417.1.c` (k = +1, 7 numéros)

| Avant | Après |
|---|---|
| 416.1.c | 417.1.c |
| 416.1.b | 417.1.b |
| 416.1.a | 417.1.a |
| 416.1 | 417.1 |
| 416 | 417 |
| 415.3.b | 416.3.b |
| 415.3.a | 416.3.a |

**512 citations documentaires**, 129 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])416\.1\.c([^0-9]|$)/\1417.1.c\2/g
    s/(^|[^0-9.])416\.1\.b([^0-9]|$)/\1417.1.b\2/g
    s/(^|[^0-9.])416\.1\.a([^0-9]|$)/\1417.1.a\2/g
    s/(^|[^0-9.])416\.1([^0-9]|$)/\1417.1\2/g
    s/(^|[^0-9.])416([^0-9]|$)/\1417\2/g
    s/(^|[^0-9.])415\.3\.b([^0-9]|$)/\1416.3.b\2/g
    s/(^|[^0-9.])415\.3\.a([^0-9]|$)/\1416.3.a\2/g
' \
    .agent/mesures.md \
    docs/PROJECT_GUIDELINES.md \
    docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md \
    docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/PermissionModifierParser.php \
    src/Plugin/Riftbound/Ast/Index/InteractionIndexBuilder.php \
    src/Plugin/Riftbound/Command/RiftboundMulliganOracleCommand.php \
    src/Plugin/Riftbound/Entity/CardRiftbound.php \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Disempower.php \
    src/Plugin/Riftbound/Game/Action/Exhaust.php \
    src/Plugin/Riftbound/Game/Action/PerformMulligan.php \
    src/Plugin/Riftbound/Game/Action/PlaceInZone.php \
    src/Plugin/Riftbound/Game/Action/Ready.php \
    src/Plugin/Riftbound/Game/Action/ReadyAll.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Decision/Payment/MostRunesReadyPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PlacementDestination.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolRest.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/ActivationCostComponent.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscard.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/ActivationRecycle.php \
    src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php \
    src/Plugin/Riftbound/Game/Play/PaymentMode.php \
    src/Plugin/Riftbound/Game/Play/PaymentOption.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Game/Turn/TurnTaskId.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckPowerBudget.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscardChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentSources.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganCounterfactualRunner.php \
    src/Plugin/Riftbound/Service/Simulation/ProjectedPlayability.php \
    src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionAccelerateTest.php \
    tests/Api/GameSessionEquipTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Api/GameSessionTargetTest.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Plugin/Riftbound/Game/Action/AddAbilitiesTest.php \
    tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php \
    tests/Plugin/Riftbound/Game/Action/ReadyAllTest.php \
    tests/Plugin/Riftbound/Game/Action/RecycleAndDrawShoutTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Decision/Payment/MostRunesReadyPolicyTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/GroupSubsetAndRuneOrderTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnSeerPouchAvaMundoEkkoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceSplitZoneAndRunesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RecycleFromAZoneAndLinkedDrawTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentTapTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionBaseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionDesignationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TwistedFateReflexiveTriggerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksEightyThreeToHundredEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquipTest.php
```

### `416.2 → 416.2` devient `416.3 → 416.3` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 416.2 | 416.3 |

**5 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])416\.2([^0-9]|$)/\1416.3\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `416.2.a → 417.3` devient `417.2.a → 418.3` (k = +1, 16 numéros)

| Avant | Après |
|---|---|
| 417.3 | 418.3 |
| 417.2 | 418.2 |
| 417.1.e.1 | 418.1.e.1 |
| 417.1.e | 418.1.e |
| 417.1.d | 418.1.d |
| 417.1.c | 418.1.c |
| 417.1.b | 418.1.b |
| 417.1.a | 418.1.a |
| 417.1 | 418.1 |
| 417 | 418 |
| 416.6 | 417.6 |
| 416.5.a | 417.5.a |
| 416.5 | 417.5 |
| 416.4 | 417.4 |
| 416.3 | 417.3 |
| 416.2.a | 417.2.a |

**407 citations documentaires**, 102 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])417\.3([^0-9]|$)/\1418.3\2/g
    s/(^|[^0-9.])417\.2([^0-9]|$)/\1418.2\2/g
    s/(^|[^0-9.])417\.1\.e\.1([^0-9]|$)/\1418.1.e.1\2/g
    s/(^|[^0-9.])417\.1\.e([^0-9]|$)/\1418.1.e\2/g
    s/(^|[^0-9.])417\.1\.d([^0-9]|$)/\1418.1.d\2/g
    s/(^|[^0-9.])417\.1\.c([^0-9]|$)/\1418.1.c\2/g
    s/(^|[^0-9.])417\.1\.b([^0-9]|$)/\1418.1.b\2/g
    s/(^|[^0-9.])417\.1\.a([^0-9]|$)/\1418.1.a\2/g
    s/(^|[^0-9.])417\.1([^0-9]|$)/\1418.1\2/g
    s/(^|[^0-9.])417([^0-9]|$)/\1418\2/g
    s/(^|[^0-9.])416\.6([^0-9]|$)/\1417.6\2/g
    s/(^|[^0-9.])416\.5\.a([^0-9]|$)/\1417.5.a\2/g
    s/(^|[^0-9.])416\.5([^0-9]|$)/\1417.5\2/g
    s/(^|[^0-9.])416\.4([^0-9]|$)/\1417.4\2/g
    s/(^|[^0-9.])416\.3([^0-9]|$)/\1417.3\2/g
    s/(^|[^0-9.])416\.2\.a([^0-9]|$)/\1417.2.a\2/g
' \
    docs/PROJECT_GUIDELINES.md \
    docs/adr/0022-schema-1-17-buffed.md \
    docs/adr/0028-schema-1-26-empowered.md \
    docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md \
    docs/adr/0093-schema-1-62-le-prevent-value.md \
    docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md \
    docs/adr/0122-schema-cardast-2-172-la-portee-dun-mot-clef-ignore.md \
    docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php \
    src/Plugin/Riftbound/Ast/Index/InteractionIndexBuilder.php \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Disempower.php \
    src/Plugin/Riftbound/Game/Action/PerformMulligan.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/DerivedStat.php \
    src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/ActivationCostComponent.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscard.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/ActivationRecycle.php \
    src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/DamageSource.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscardChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganCounterfactualRunner.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionTargetTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php \
    tests/Plugin/Riftbound/Game/Action/RecycleAndDrawShoutTest.php \
    tests/Plugin/Riftbound/Game/Damage/BonusDamageTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/GroupSubsetAndRuneOrderTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnSeerPouchAvaMundoEkkoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundDamageSourceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundDerivedAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionDesignationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/StateConditionsAndDamageTriggerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksEightyThreeToHundredEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquipTest.php
```

### `417.4 → 419.2.a` devient `418.4 → 420.2.a` (k = +1, 24 numéros)

| Avant | Après |
|---|---|
| 419.2.a | 420.2.a |
| 419.2 | 420.2 |
| 419.1.a | 420.1.a |
| 419.1 | 420.1 |
| 419 | 420 |
| 418.3.a | 419.3.a |
| 418.3 | 419.3 |
| 418.2 | 419.2 |
| 418.1.a | 419.1.a |
| 418.1 | 419.1 |
| 418 | 419 |
| 417.7 | 418.7 |
| 417.6.c.1 | 418.6.c.1 |
| 417.6.c | 418.6.c |
| 417.6.b.4 | 418.6.b.4 |
| 417.6.b.3 | 418.6.b.3 |
| 417.6.b.2.a | 418.6.b.2.a |
| 417.6.b.2 | 418.6.b.2 |
| 417.6.b.1 | 418.6.b.1 |
| 417.6.b | 418.6.b |
| 417.6.a | 418.6.a |
| 417.6 | 418.6 |
| 417.5 | 418.5 |
| 417.4 | 418.4 |

**871 citations documentaires**, 230 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])419\.2\.a([^0-9]|$)/\1420.2.a\2/g
    s/(^|[^0-9.])419\.2([^0-9]|$)/\1420.2\2/g
    s/(^|[^0-9.])419\.1\.a([^0-9]|$)/\1420.1.a\2/g
    s/(^|[^0-9.])419\.1([^0-9]|$)/\1420.1\2/g
    s/(^|[^0-9.])419([^0-9]|$)/\1420\2/g
    s/(^|[^0-9.])418\.3\.a([^0-9]|$)/\1419.3.a\2/g
    s/(^|[^0-9.])418\.3([^0-9]|$)/\1419.3\2/g
    s/(^|[^0-9.])418\.2([^0-9]|$)/\1419.2\2/g
    s/(^|[^0-9.])418\.1\.a([^0-9]|$)/\1419.1.a\2/g
    s/(^|[^0-9.])418\.1([^0-9]|$)/\1419.1\2/g
    s/(^|[^0-9.])418([^0-9]|$)/\1419\2/g
    s/(^|[^0-9.])417\.7([^0-9]|$)/\1418.7\2/g
    s/(^|[^0-9.])417\.6\.c\.1([^0-9]|$)/\1418.6.c.1\2/g
    s/(^|[^0-9.])417\.6\.c([^0-9]|$)/\1418.6.c\2/g
    s/(^|[^0-9.])417\.6\.b\.4([^0-9]|$)/\1418.6.b.4\2/g
    s/(^|[^0-9.])417\.6\.b\.3([^0-9]|$)/\1418.6.b.3\2/g
    s/(^|[^0-9.])417\.6\.b\.2\.a([^0-9]|$)/\1418.6.b.2.a\2/g
    s/(^|[^0-9.])417\.6\.b\.2([^0-9]|$)/\1418.6.b.2\2/g
    s/(^|[^0-9.])417\.6\.b\.1([^0-9]|$)/\1418.6.b.1\2/g
    s/(^|[^0-9.])417\.6\.b([^0-9]|$)/\1418.6.b\2/g
    s/(^|[^0-9.])417\.6\.a([^0-9]|$)/\1418.6.a\2/g
    s/(^|[^0-9.])417\.6([^0-9]|$)/\1418.6\2/g
    s/(^|[^0-9.])417\.5([^0-9]|$)/\1418.5\2/g
    s/(^|[^0-9.])417\.4([^0-9]|$)/\1418.4\2/g
' \
    docs/adr/0020-schema-1-15-suspended.md \
    docs/adr/0025-schema-1-23-stage-de-la-suspension.md \
    docs/adr/0027-schema-1-25-stage-target.md \
    docs/adr/0029-schema-1-27-stage-optional-cost.md \
    docs/adr/0043-schema-1-32-alternate-play-cost.md \
    docs/adr/0050-schema-1-37-le-cout-en-resolution.md \
    docs/adr/0054-schema-1-39-un-chain-item-sans-source.md \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md \
    docs/adr/0070-schema-1-49-la-pile-de-continuations.md \
    docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md \
    docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md \
    docs/adr/0093-schema-1-62-le-prevent-value.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md \
    docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md \
    docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md \
    docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md \
    docs/adr/0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md \
    docs/adr/0128-cardast-2-176-la-zone-d-ou-une-carte-remisee-est-jouee.md \
    docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md \
    docs/adr/0137-schema-1-95-jouer-depuis-le-bannissement-et-la-question-a-l-entree.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/Game/Action/Counter.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Mulligan/HoldsComboPiecesCriterion.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php \
    src/Plugin/Riftbound/Game/Effect/CompiledEffect.php \
    src/Plugin/Riftbound/Game/Effect/Condition/ChampionZoneIsEmpty.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventOccurredThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/Condition/LimitedPlayWasMade.php \
    src/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceWasPlayedFromHand.php \
    src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/InertInstruction.php \
    src/Plugin/Riftbound/Game/Effect/PlacementDestination.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationRestriction.php \
    src/Plugin/Riftbound/Game/Play/AlternatePlayCost.php \
    src/Plugin/Riftbound/Game/Play/Continuation.php \
    src/Plugin/Riftbound/Game/Play/ContinuationKind.php \
    src/Plugin/Riftbound/Game/Play/Continuations.php \
    src/Plugin/Riftbound/Game/Play/CostModifier.php \
    src/Plugin/Riftbound/Game/Play/CostResolver.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlayCost.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlayDestination.php \
    src/Plugin/Riftbound/Game/Play/LimitedSpellPrice.php \
    src/Plugin/Riftbound/Game/Play/LimitedSpellReader.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayDestinations.php \
    src/Plugin/Riftbound/Game/Play/PlayOriginRequirement.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Play/SuspendedResolution.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Play/TargetZone.php \
    src/Plugin/Riftbound/Game/Play/WithdrawnPlay.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/TriggerOrigin.php \
    src/Plugin/Riftbound/Game/Trigger/TurnLedger.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundUsageBound.php \
    src/Plugin/Riftbound/Service/GameSetup/ComparisonConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EventOccurredConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/FlowShape.php \
    src/Plugin/Riftbound/Service/GameSetup/OptionalPlayShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PendingOptionalCost.php \
    src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplacementBodyShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLimitedSpellReader.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGestures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php \
    src/Plugin/Riftbound/Service/RiftboundEffectsCoverageMeasure.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionChoiceTest.php \
    tests/Api/GameSessionChosenChampionTest.php \
    tests/Api/GameSessionCounterTest.php \
    tests/Api/GameSessionDiscardedTriggerTest.php \
    tests/Api/GameSessionFlowTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionSpellPlayedInResolutionTest.php \
    tests/Plugin/Riftbound/Ast/InteractionIndexTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/ContinuationStackTest.php \
    tests/Plugin/Riftbound/Game/Decision/Mulligan/HoldsComboPiecesCriterionTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurnTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ConditionalPassiveShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DiscardedIntoTheTrashTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EndlessRichesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KaisaPlaysASpellFromTheTrashTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KingsEdictAndBlindFuryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/LimitedPlaySpellCorpusTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MelAndWildClawTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnPointsStatesAndDesignationsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayEffectShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingASpellFromAPoolTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PoolSelectionShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceBanishmentOriginTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceGrantsAndPricesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainLiteralReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSuspendedTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TurnFactsTheGrammarLostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEightyOneToTwoHundredTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksFiftyNineToEightyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php \
    tests/Plugin/Riftbound/Service/Playbook/RiftboundPlaybookDeriverTest.php
```

### `419.3.a → 419.3.a` devient `420.3.a → 420.3.a` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 419.3.a | 420.3.a |

**16 citations documentaires**, 11 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])419\.3\.a([^0-9]|$)/\1420.3.a\2/g
' \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayDestinations.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php
```

### `419.3.c → 419.4.a` devient `420.3.c → 420.4.a` (k = +1, 3 numéros)

| Avant | Après |
|---|---|
| 419.4.a | 420.4.a |
| 419.4 | 420.4 |
| 419.3.c | 420.3.c |

**187 citations documentaires**, 80 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])419\.4\.a([^0-9]|$)/\1420.4.a\2/g
    s/(^|[^0-9.])419\.4([^0-9]|$)/\1420.4\2/g
    s/(^|[^0-9.])419\.3\.c([^0-9]|$)/\1420.3.c\2/g
' \
    docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md \
    docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md \
    docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Game/Action/Counter.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Effect/CompiledEffect.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventOccurredThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/Condition/LimitedPlayWasMade.php \
    src/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/InertInstruction.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Play/ActivationRestriction.php \
    src/Plugin/Riftbound/Game/Play/CostModifier.php \
    src/Plugin/Riftbound/Game/Play/CostResolver.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlayDestination.php \
    src/Plugin/Riftbound/Game/Play/LimitedSpellPrice.php \
    src/Plugin/Riftbound/Game/Play/LimitedSpellReader.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayDestinations.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/TurnLedger.php \
    src/Plugin/Riftbound/Service/GameSetup/ComparisonConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EventOccurredConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLimitedSpellReader.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php \
    src/Plugin/Riftbound/Service/RiftboundEffectsCoverageMeasure.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    tests/Api/GameSessionCounterTest.php \
    tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurnTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayEffectShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainLiteralReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TurnFactsTheGrammarLostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEightyOneToTwoHundredTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksFiftyNineToEightyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php \
    tests/Plugin/Riftbound/Service/Playbook/RiftboundPlaybookDeriverTest.php
```

### `420 → 420` devient `421 → 421` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 420 | 421 |

**132 citations documentaires**, 56 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])420([^0-9]|$)/\1421\2/g
' \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Ast/Index/ChainCeiling.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceMovedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/CreatedToken.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/EntryState.php \
    src/Plugin/Riftbound/Game/Layers/RestrictedPermission.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventFacts.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/ToOrFromBaseShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/Service/GameSetup/TurnHistoryConditionShape.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Ast/ChainCeilingTest.php \
    tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DamagedSomethingAndDeparturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceEntryAndRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksThirtySixToFiftyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TideturnerZenithBladeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderBindingsAndCostsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ZoneAsPerimeterTest.php
```

### `420.2 → 422.3` devient `421.2 → 423.3` (k = +1, 19 numéros)

| Avant | Après |
|---|---|
| 422.3 | 423.3 |
| 422.2.a | 423.2.a |
| 422.2 | 423.2 |
| 422.1.b | 423.1.b |
| 422.1.a | 423.1.a |
| 422.1 | 423.1 |
| 422 | 423 |
| 421.4 | 422.4 |
| 421.3 | 422.3 |
| 421.2.a | 422.2.a |
| 421.2 | 422.2 |
| 421.1 | 422.1 |
| 421 | 422 |
| 420.3.b | 421.3.b |
| 420.3.a | 421.3.a |
| 420.3 | 421.3 |
| 420.2.b | 421.2.b |
| 420.2.a | 421.2.a |
| 420.2 | 421.2 |

**723 citations documentaires**, 172 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])422\.3([^0-9]|$)/\1423.3\2/g
    s/(^|[^0-9.])422\.2\.a([^0-9]|$)/\1423.2.a\2/g
    s/(^|[^0-9.])422\.2([^0-9]|$)/\1423.2\2/g
    s/(^|[^0-9.])422\.1\.b([^0-9]|$)/\1423.1.b\2/g
    s/(^|[^0-9.])422\.1\.a([^0-9]|$)/\1423.1.a\2/g
    s/(^|[^0-9.])422\.1([^0-9]|$)/\1423.1\2/g
    s/(^|[^0-9.])422([^0-9]|$)/\1423\2/g
    s/(^|[^0-9.])421\.4([^0-9]|$)/\1422.4\2/g
    s/(^|[^0-9.])421\.3([^0-9]|$)/\1422.3\2/g
    s/(^|[^0-9.])421\.2\.a([^0-9]|$)/\1422.2.a\2/g
    s/(^|[^0-9.])421\.2([^0-9]|$)/\1422.2\2/g
    s/(^|[^0-9.])421\.1([^0-9]|$)/\1422.1\2/g
    s/(^|[^0-9.])421([^0-9]|$)/\1422\2/g
    s/(^|[^0-9.])420\.3\.b([^0-9]|$)/\1421.3.b\2/g
    s/(^|[^0-9.])420\.3\.a([^0-9]|$)/\1421.3.a\2/g
    s/(^|[^0-9.])420\.3([^0-9]|$)/\1421.3\2/g
    s/(^|[^0-9.])420\.2\.b([^0-9]|$)/\1421.2.b\2/g
    s/(^|[^0-9.])420\.2\.a([^0-9]|$)/\1421.2.a\2/g
    s/(^|[^0-9.])420\.2([^0-9]|$)/\1421.2\2/g
' \
    .agent/routing.md \
    docs/adr/0020-schema-1-15-suspended.md \
    docs/adr/0025-schema-1-23-stage-de-la-suspension.md \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md \
    docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md \
    docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md \
    docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php \
    src/Plugin/Riftbound/Ast/Index/ChainCeiling.php \
    src/Plugin/Riftbound/Game/Action/Buff.php \
    src/Plugin/Riftbound/Game/Action/Discard.php \
    src/Plugin/Riftbound/Game/Action/Empower.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/Action/PlaceInZone.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/RevealFromDeck.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/AwaitingKind.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Decision/Choice/BestScoreChoicePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Choice/ChoicePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Choice/ChoiceView.php \
    src/Plugin/Riftbound/Game/Decision/Choice/FirstCardInHandPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Choice/OfferedDiscard.php \
    src/Plugin/Riftbound/Game/Decision/Location/LocationPolicy.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/HidesWhatItCannotPlayPolicy.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseView.php \
    src/Plugin/Riftbound/Game/Decision/Mode/ModePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Mode/ModeView.php \
    src/Plugin/Riftbound/Game/Decision/OptionalCost/DeclinesOptionalCostsPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Predict/PredictPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ScoredCandidate.php \
    src/Plugin/Riftbound/Game/Effect/CompiledInstruction.php \
    src/Plugin/Riftbound/Game/Effect/Condition/CardDiscardedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/ConditionalInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/DerivedStat.php \
    src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php \
    src/Plugin/Riftbound/Game/Effect/PlacementDestination.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/RestrictedPermission.php \
    src/Plugin/Riftbound/Game/Play/ActivationCostComponent.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscard.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/ContinuationKind.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/RunePoolPayment.php \
    src/Plugin/Riftbound/Game/Play/SuspendedResolution.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetZone.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/MainPhaseViewFactory.php \
    src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ResolvedSeatProfile.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChoiceActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscardChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEachSeatChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundHiddenCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundHideAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundHideView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundModeActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundModeChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGestures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/TurnHistoryConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionBaseCostTest.php \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionChoiceTest.php \
    tests/Api/GameSessionChosenChampionTest.php \
    tests/Api/GameSessionModeTest.php \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Plugin/Riftbound/Ast/ChainCeilingTest.php \
    tests/Plugin/Riftbound/Game/Action/DiscardTest.php \
    tests/Plugin/Riftbound/Game/Action/HideTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Decision/Choice/FirstCardInHandPolicyTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ChoosingAPlayerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DiscardWithoutATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/FoxFireAndGuerillaWarfareTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/LegionAndTurnHistoryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/LinkedObjectReadsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSuspendedTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundDerivedAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionDesignationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TreasureTroveRhasaPackOfWondersTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php
```

### `422.5 → 423.1.a.2` devient `423.5 → 424.1.a.2` (k = +1, 6 numéros)

| Avant | Après |
|---|---|
| 423.1.a.2 | 424.1.a.2 |
| 423.1.a.1 | 424.1.a.1 |
| 423.1.a | 424.1.a |
| 423.1 | 424.1 |
| 423 | 424 |
| 422.5 | 423.5 |

**305 citations documentaires**, 87 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])423\.1\.a\.2([^0-9]|$)/\1424.1.a.2\2/g
    s/(^|[^0-9.])423\.1\.a\.1([^0-9]|$)/\1424.1.a.1\2/g
    s/(^|[^0-9.])423\.1\.a([^0-9]|$)/\1424.1.a\2/g
    s/(^|[^0-9.])423\.1([^0-9]|$)/\1424.1\2/g
    s/(^|[^0-9.])423([^0-9]|$)/\1424\2/g
    s/(^|[^0-9.])422\.5([^0-9]|$)/\1423.5\2/g
' \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/adr/0051-schema-1-38-les-capacites-retardees.md \
    docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md \
    docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Command/RiftboundReportEffectCoverageCommand.php \
    src/Plugin/Riftbound/Command/RiftboundReportKpiCoverageCommand.php \
    src/Plugin/Riftbound/Game/Action/Discard.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Decision/Choice/ChoiceView.php \
    src/Plugin/Riftbound/Game/Effect/Condition/UnitExists.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/ChosenInstruction.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationDiscard.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspendedResolution.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Replacement/DeathReplacements.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/SubjectCondition.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/InsteadOnTheTargetStateShape.php \
    src/Plugin/Riftbound/Service/GameSetup/MatchesFilterShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscardChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionChoiceTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Action/StunTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/UnitExistsTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/StunnedStatusTest.php \
    tests/Plugin/Riftbound/Game/Trigger/StunnedAtTheMomentOfTheFactTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DiscardWithoutATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EntryStateShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSuspendedTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEighteenToHundredFortyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php
```

### `423.1.c → 427.3` devient `424.1.c → 428.3` (k = +1, 44 numéros)

| Avant | Après |
|---|---|
| 427.3 | 428.3 |
| 427.2.b | 428.2.b |
| 427.2.a | 428.2.a |
| 427.2 | 428.2 |
| 427.1 | 428.1 |
| 427 | 428 |
| 426.3 | 427.3 |
| 426.2.a | 427.2.a |
| 426.2 | 427.2 |
| 426.1.c | 427.1.c |
| 426.1.b.2 | 427.1.b.2 |
| 426.1.b.1 | 427.1.b.1 |
| 426.1.b | 427.1.b |
| 426.1.a | 427.1.a |
| 426.1 | 427.1 |
| 426 | 427 |
| 425.3 | 426.3 |
| 425.2.a | 426.2.a |
| 425.2 | 426.2 |
| 425.1.c.1 | 426.1.c.1 |
| 425.1.c | 426.1.c |
| 425.1.b | 426.1.b |
| 425.1.a.1 | 426.1.a.1 |
| 425.1.a | 426.1.a |
| 425.1 | 426.1 |
| 425 | 426 |
| 424.4.a | 425.4.a |
| 424.4 | 425.4 |
| 424.3.a.1 | 425.3.a.1 |
| 424.3.a | 425.3.a |
| 424.3 | 425.3 |
| 424.2.b | 425.2.b |
| 424.2.a | 425.2.a |
| 424.2 | 425.2 |
| 424.1.b | 425.1.b |
| 424.1.a.3 | 425.1.a.3 |
| 424.1.a.2 | 425.1.a.2 |
| 424.1.a.1 | 425.1.a.1 |
| 424.1.a | 425.1.a |
| 424.1 | 425.1 |

_… et 4 couples de plus — le script `sed` ci-dessous les porte tous._

**926 citations documentaires**, 179 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])427\.3([^0-9]|$)/\1428.3\2/g
    s/(^|[^0-9.])427\.2\.b([^0-9]|$)/\1428.2.b\2/g
    s/(^|[^0-9.])427\.2\.a([^0-9]|$)/\1428.2.a\2/g
    s/(^|[^0-9.])427\.2([^0-9]|$)/\1428.2\2/g
    s/(^|[^0-9.])427\.1([^0-9]|$)/\1428.1\2/g
    s/(^|[^0-9.])427([^0-9]|$)/\1428\2/g
    s/(^|[^0-9.])426\.3([^0-9]|$)/\1427.3\2/g
    s/(^|[^0-9.])426\.2\.a([^0-9]|$)/\1427.2.a\2/g
    s/(^|[^0-9.])426\.2([^0-9]|$)/\1427.2\2/g
    s/(^|[^0-9.])426\.1\.c([^0-9]|$)/\1427.1.c\2/g
    s/(^|[^0-9.])426\.1\.b\.2([^0-9]|$)/\1427.1.b.2\2/g
    s/(^|[^0-9.])426\.1\.b\.1([^0-9]|$)/\1427.1.b.1\2/g
    s/(^|[^0-9.])426\.1\.b([^0-9]|$)/\1427.1.b\2/g
    s/(^|[^0-9.])426\.1\.a([^0-9]|$)/\1427.1.a\2/g
    s/(^|[^0-9.])426\.1([^0-9]|$)/\1427.1\2/g
    s/(^|[^0-9.])426([^0-9]|$)/\1427\2/g
    s/(^|[^0-9.])425\.3([^0-9]|$)/\1426.3\2/g
    s/(^|[^0-9.])425\.2\.a([^0-9]|$)/\1426.2.a\2/g
    s/(^|[^0-9.])425\.2([^0-9]|$)/\1426.2\2/g
    s/(^|[^0-9.])425\.1\.c\.1([^0-9]|$)/\1426.1.c.1\2/g
    s/(^|[^0-9.])425\.1\.c([^0-9]|$)/\1426.1.c\2/g
    s/(^|[^0-9.])425\.1\.b([^0-9]|$)/\1426.1.b\2/g
    s/(^|[^0-9.])425\.1\.a\.1([^0-9]|$)/\1426.1.a.1\2/g
    s/(^|[^0-9.])425\.1\.a([^0-9]|$)/\1426.1.a\2/g
    s/(^|[^0-9.])425\.1([^0-9]|$)/\1426.1\2/g
    s/(^|[^0-9.])425([^0-9]|$)/\1426\2/g
    s/(^|[^0-9.])424\.4\.a([^0-9]|$)/\1425.4.a\2/g
    s/(^|[^0-9.])424\.4([^0-9]|$)/\1425.4\2/g
    s/(^|[^0-9.])424\.3\.a\.1([^0-9]|$)/\1425.3.a.1\2/g
    s/(^|[^0-9.])424\.3\.a([^0-9]|$)/\1425.3.a\2/g
    s/(^|[^0-9.])424\.3([^0-9]|$)/\1425.3\2/g
    s/(^|[^0-9.])424\.2\.b([^0-9]|$)/\1425.2.b\2/g
    s/(^|[^0-9.])424\.2\.a([^0-9]|$)/\1425.2.a\2/g
    s/(^|[^0-9.])424\.2([^0-9]|$)/\1425.2\2/g
    s/(^|[^0-9.])424\.1\.b([^0-9]|$)/\1425.1.b\2/g
    s/(^|[^0-9.])424\.1\.a\.3([^0-9]|$)/\1425.1.a.3\2/g
    s/(^|[^0-9.])424\.1\.a\.2([^0-9]|$)/\1425.1.a.2\2/g
    s/(^|[^0-9.])424\.1\.a\.1([^0-9]|$)/\1425.1.a.1\2/g
    s/(^|[^0-9.])424\.1\.a([^0-9]|$)/\1425.1.a\2/g
    s/(^|[^0-9.])424\.1([^0-9]|$)/\1425.1\2/g
    s/(^|[^0-9.])424([^0-9]|$)/\1425\2/g
    s/(^|[^0-9.])423\.2\.a([^0-9]|$)/\1424.2.a\2/g
    s/(^|[^0-9.])423\.2([^0-9]|$)/\1424.2\2/g
    s/(^|[^0-9.])423\.1\.c([^0-9]|$)/\1424.1.c\2/g
' \
    .agent/mesures.md \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0022-schema-1-17-buffed.md \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md \
    docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md \
    docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md \
    docs/adr/0081-schema-1-58-plusieurs-buffs.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md \
    docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md \
    docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md \
    docs/adr/0120-schema-1-84-la-liaison-de-pas.md \
    docs/adr/0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md \
    docs/adr/0137-schema-1-95-jouer-depuis-le-bannissement-et-la-question-a-l-entree.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php \
    src/Plugin/Riftbound/Ast/Index/EffectEventMap.php \
    src/Plugin/Riftbound/Command/RiftboundReportKpiCoverageCommand.php \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/Banish.php \
    src/Plugin/Riftbound/Game/Action/Buff.php \
    src/Plugin/Riftbound/Game/Action/Counter.php \
    src/Plugin/Riftbound/Game/Action/Draw.php \
    src/Plugin/Riftbound/Game/Action/Empower.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/LeaveChain.php \
    src/Plugin/Riftbound/Game/Action/PlaceInZone.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/RevealFromDeck.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php \
    src/Plugin/Riftbound/Game/Effect/CardPlacement.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BanishedWithTheSource.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectMatches.php \
    src/Plugin/Riftbound/Game/Effect/ConditionalInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Effect/StepBinding.php \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Layers/MightReductionAmplifier.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PassiveRestriction.php \
    src/Plugin/Riftbound/Game/Layers/PermissionRestrictions.php \
    src/Plugin/Riftbound/Game/Layers/RestrictedPermission.php \
    src/Plugin/Riftbound/Game/Layers/TrashReplacement.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Play/TargetZone.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/InsteadOnTheTargetStateShape.php \
    src/Plugin/Riftbound/Service/GameSetup/LookBeforeRevealShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundUnitState.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionCounterTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php \
    tests/Plugin/Riftbound/Game/Action/BuffTest.php \
    tests/Plugin/Riftbound/Game/Action/CounterTest.php \
    tests/Plugin/Riftbound/Game/Action/EmpowerTest.php \
    tests/Plugin/Riftbound/Game/Action/SeveralBuffsTest.php \
    tests/Plugin/Riftbound/Game/Action/StunTest.php \
    tests/Plugin/Riftbound/Game/Action/ZoneTransferTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/CardChangesZoneTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DelayedReplacementCorpusTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DiscardWithoutATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EndlessRichesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KingsEdictAndBlindFuryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MelAndWildClawTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnPointsStatesAndDesignationsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PoolSelectionShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceBanishmentOriginTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceSplitZoneAndRunesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RevealAnotherDeckTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundModeNeedsATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksThirtySixToFiftyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEighteenToHundredFortyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEightyOneToTwoHundredTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderBindingsAndCostsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnlessItsControllerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VoidHatchlingLookBeforeRevealTest.php
```

### `427.4 → 429.1` devient `428.4 → 430.1` (k = +1, 26 numéros)

| Avant | Après |
|---|---|
| 429.1 | 430.1 |
| 429 | 430 |
| 428.6 | 429.6 |
| 428.5.d | 429.5.d |
| 428.5.c.2 | 429.5.c.2 |
| 428.5.c.1 | 429.5.c.1 |
| 428.5.c | 429.5.c |
| 428.5.b | 429.5.b |
| 428.5.a | 429.5.a |
| 428.5 | 429.5 |
| 428.4 | 429.4 |
| 428.3.a | 429.3.a |
| 428.3 | 429.3 |
| 428.2.b | 429.2.b |
| 428.2.a | 429.2.a |
| 428.2 | 429.2 |
| 428.1.a.2 | 429.1.a.2 |
| 428.1.a.1.b | 429.1.a.1.b |
| 428.1.a.1.a | 429.1.a.1.a |
| 428.1.a.1 | 429.1.a.1 |
| 428.1.a | 429.1.a |
| 428.1 | 429.1 |
| 428 | 429 |
| 427.5 | 428.5 |
| 427.4.a | 428.4.a |
| 427.4 | 428.4 |

**521 citations documentaires**, 160 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])429\.1([^0-9]|$)/\1430.1\2/g
    s/(^|[^0-9.])429([^0-9]|$)/\1430\2/g
    s/(^|[^0-9.])428\.6([^0-9]|$)/\1429.6\2/g
    s/(^|[^0-9.])428\.5\.d([^0-9]|$)/\1429.5.d\2/g
    s/(^|[^0-9.])428\.5\.c\.2([^0-9]|$)/\1429.5.c.2\2/g
    s/(^|[^0-9.])428\.5\.c\.1([^0-9]|$)/\1429.5.c.1\2/g
    s/(^|[^0-9.])428\.5\.c([^0-9]|$)/\1429.5.c\2/g
    s/(^|[^0-9.])428\.5\.b([^0-9]|$)/\1429.5.b\2/g
    s/(^|[^0-9.])428\.5\.a([^0-9]|$)/\1429.5.a\2/g
    s/(^|[^0-9.])428\.5([^0-9]|$)/\1429.5\2/g
    s/(^|[^0-9.])428\.4([^0-9]|$)/\1429.4\2/g
    s/(^|[^0-9.])428\.3\.a([^0-9]|$)/\1429.3.a\2/g
    s/(^|[^0-9.])428\.3([^0-9]|$)/\1429.3\2/g
    s/(^|[^0-9.])428\.2\.b([^0-9]|$)/\1429.2.b\2/g
    s/(^|[^0-9.])428\.2\.a([^0-9]|$)/\1429.2.a\2/g
    s/(^|[^0-9.])428\.2([^0-9]|$)/\1429.2\2/g
    s/(^|[^0-9.])428\.1\.a\.2([^0-9]|$)/\1429.1.a.2\2/g
    s/(^|[^0-9.])428\.1\.a\.1\.b([^0-9]|$)/\1429.1.a.1.b\2/g
    s/(^|[^0-9.])428\.1\.a\.1\.a([^0-9]|$)/\1429.1.a.1.a\2/g
    s/(^|[^0-9.])428\.1\.a\.1([^0-9]|$)/\1429.1.a.1\2/g
    s/(^|[^0-9.])428\.1\.a([^0-9]|$)/\1429.1.a\2/g
    s/(^|[^0-9.])428\.1([^0-9]|$)/\1429.1\2/g
    s/(^|[^0-9.])428([^0-9]|$)/\1429\2/g
    s/(^|[^0-9.])427\.5([^0-9]|$)/\1428.5\2/g
    s/(^|[^0-9.])427\.4\.a([^0-9]|$)/\1428.4.a\2/g
    s/(^|[^0-9.])427\.4([^0-9]|$)/\1428.4\2/g
' \
    .agent/mesures.md \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md \
    docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md \
    docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md \
    docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md \
    docs/adr/0083-schema-1-60-les-capacites-empruntees.md \
    docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md \
    docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md \
    docs/adr/0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SpendRestrictionNormalizer.php \
    src/Plugin/Riftbound/Ast/Index/EffectZoneMap.php \
    src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php \
    src/Plugin/Riftbound/Command/RiftboundReportKpiCoverageCommand.php \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/AddAbility.php \
    src/Plugin/Riftbound/Game/Action/Banish.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/Recall.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/AwaitingKind.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainItemKind.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseActionKind.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/MainPhaseView.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/ReactionActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/ReactionView.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownView.php \
    src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php \
    src/Plugin/Riftbound/Game/Effect/CompiledEffect.php \
    src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/ResourceBonus.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/ActivationCostComponent.php \
    src/Plugin/Riftbound/Game/Play/ActivationCosts.php \
    src/Plugin/Riftbound/Game/Play/ActivationKill.php \
    src/Plugin/Riftbound/Game/Play/ActivationRestriction.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/PaymentSource.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/ResourcePurpose.php \
    src/Plugin/Riftbound/Game/Player.php \
    src/Plugin/Riftbound/Game/PriorityAndFocus.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/RunePocket.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckPowerBudget.php \
    src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DeathReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php \
    src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/MainPhaseViewFactory.php \
    src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivatedAdds.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentSources.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReactionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionPaymentTapTest.php \
    tests/Api/GameSessionPlayCardTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Api/GameSessionReactionTapsTest.php \
    tests/Api/GameSessionShowdownGustTest.php \
    tests/Api/GameSessionTargetTest.php \
    tests/Api/GameSessionTemporaryTest.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Api/GameSessionUnplayableHandTest.php \
    tests/Plugin/Riftbound/Ast/ChainLinkTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php \
    tests/Plugin/Riftbound/Game/Chain/ChainTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Decision/MainPhase/OrderedMainPhasePolicyTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php \
    tests/Plugin/Riftbound/Game/RunePocketTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Game/UniversalPowerTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EndlessRichesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/HeraldAndSpoilsOfWarCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MalzaharKillCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReactionWindowRuneTapsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundConditionalAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionBaseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ShowdownRuneTapsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksFiftyNineToEightyTest.php
```

### `429.3 → 429.3` devient `430.3 → 430.3` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 429.3 | 430.3 |

**34 citations documentaires**, 19 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])429\.3([^0-9]|$)/\1430.3\2/g
' \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/ReactionActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/ReactionView.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownActionKind.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReactionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionReactionTapsTest.php \
    tests/Api/GameSessionShowdownGustTest.php \
    tests/Plugin/Riftbound/Game/Chain/ChainTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ReactionWindowRuneTapsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ShowdownRuneTapsTest.php
```

### `429.4 → 431.1.c` devient `430.4 → 432.1.c` (k = +1, 17 numéros)

| Avant | Après |
|---|---|
| 431.1.c | 432.1.c |
| 431.1.b | 432.1.b |
| 431.1.a | 432.1.a |
| 431.1 | 432.1 |
| 431 | 432 |
| 430.5 | 431.5 |
| 430.4.b | 431.4.b |
| 430.4.a | 431.4.a |
| 430.4 | 431.4 |
| 430.3 | 431.3 |
| 430.2.a | 431.2.a |
| 430.2 | 431.2 |
| 430.1 | 431.1 |
| 430 | 431 |
| 429.5 | 430.5 |
| 429.4.a | 430.4.a |
| 429.4 | 430.4 |

**328 citations documentaires**, 87 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])431\.1\.c([^0-9]|$)/\1432.1.c\2/g
    s/(^|[^0-9.])431\.1\.b([^0-9]|$)/\1432.1.b\2/g
    s/(^|[^0-9.])431\.1\.a([^0-9]|$)/\1432.1.a\2/g
    s/(^|[^0-9.])431\.1([^0-9]|$)/\1432.1\2/g
    s/(^|[^0-9.])431([^0-9]|$)/\1432\2/g
    s/(^|[^0-9.])430\.5([^0-9]|$)/\1431.5\2/g
    s/(^|[^0-9.])430\.4\.b([^0-9]|$)/\1431.4.b\2/g
    s/(^|[^0-9.])430\.4\.a([^0-9]|$)/\1431.4.a\2/g
    s/(^|[^0-9.])430\.4([^0-9]|$)/\1431.4\2/g
    s/(^|[^0-9.])430\.3([^0-9]|$)/\1431.3\2/g
    s/(^|[^0-9.])430\.2\.a([^0-9]|$)/\1431.2.a\2/g
    s/(^|[^0-9.])430\.2([^0-9]|$)/\1431.2\2/g
    s/(^|[^0-9.])430\.1([^0-9]|$)/\1431.1\2/g
    s/(^|[^0-9.])430([^0-9]|$)/\1431\2/g
    s/(^|[^0-9.])429\.5([^0-9]|$)/\1430.5\2/g
    s/(^|[^0-9.])429\.4\.a([^0-9]|$)/\1430.4.a\2/g
    s/(^|[^0-9.])429\.4([^0-9]|$)/\1430.4\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md \
    docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md \
    docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php \
    src/Plugin/Riftbound/Ast/Segmentation/AbilityGrouper.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/AddAbility.php \
    src/Plugin/Riftbound/Game/Action/Burn.php \
    src/Plugin/Riftbound/Game/Action/BurnOut.php \
    src/Plugin/Riftbound/Game/Action/Channel.php \
    src/Plugin/Riftbound/Game/Action/Draw.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/TurnDraw.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/CountsCompare.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Effect/ShortfallInstruction.php \
    src/Plugin/Riftbound/Game/Layers/ResourceBonus.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Player.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Game/Turn/TurnTaskId.php \
    src/Plugin/Riftbound/Kpi/RiftboundDrawKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php \
    src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivatedAdds.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganMeasurementRunner.php \
    src/Plugin/Riftbound/Service/Simulation/ProjectedPlayability.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-draw.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-supply.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionAdvanceControllerTest.php \
    tests/Api/GameSessionBaseCostTest.php \
    tests/Api/GameSessionCpuPlaysTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Api/GameSessionTemporaryTest.php \
    tests/Plugin/Riftbound/Ast/VendettaKeywordAbilityTest.php \
    tests/Plugin/Riftbound/Game/Action/BurnTest.php \
    tests/Plugin/Riftbound/Game/Action/RecycleAndDrawShoutTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/CountMatchesTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Game/UniversalPowerTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EachPlayerKillsAndRevealUntilTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnCannonMobilizeTeemoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceSplitZoneAndRunesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RelativeMightPoolAndChosenAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerConditionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php \
    tests/Plugin/Riftbound/Service/Simulation/RiftboundGameSimulatorTest.php
```

### `431.2 → 431.3.b` devient `432.2 → 432.3.b` (k = +1, 8 numéros)

| Avant | Après |
|---|---|
| 431.3.b | 432.3.b |
| 431.3.a | 432.3.a |
| 431.3 | 432.3 |
| 431.2.d | 432.2.d |
| 431.2.c | 432.2.c |
| 431.2.b | 432.2.b |
| 431.2.a | 432.2.a |
| 431.2 | 432.2 |

**110 citations documentaires**, 32 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])431\.3\.b([^0-9]|$)/\1432.3.b\2/g
    s/(^|[^0-9.])431\.3\.a([^0-9]|$)/\1432.3.a\2/g
    s/(^|[^0-9.])431\.3([^0-9]|$)/\1432.3\2/g
    s/(^|[^0-9.])431\.2\.d([^0-9]|$)/\1432.2.d\2/g
    s/(^|[^0-9.])431\.2\.c([^0-9]|$)/\1432.2.c\2/g
    s/(^|[^0-9.])431\.2\.b([^0-9]|$)/\1432.2.b\2/g
    s/(^|[^0-9.])431\.2\.a([^0-9]|$)/\1432.2.a\2/g
    s/(^|[^0-9.])431\.2([^0-9]|$)/\1432.2\2/g
' \
    docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md \
    docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/Action/Burn.php \
    src/Plugin/Riftbound/Game/Action/BurnOut.php \
    src/Plugin/Riftbound/Game/Action/Draw.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/TurnDraw.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Player.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Kpi/RiftboundDrawKpi.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-draw.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionTemporaryTest.php \
    tests/Plugin/Riftbound/Game/Action/BurnTest.php \
    tests/Plugin/Riftbound/Game/Action/RecycleAndDrawShoutTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/Simulation/RiftboundGameSimulatorTest.php
```

### `431.3.c.1 → 431.4.a` devient `432.3.c.1 → 432.4.a` (k = +1, 3 numéros)

| Avant | Après |
|---|---|
| 431.4.a | 432.4.a |
| 431.4 | 432.4 |
| 431.3.c.1 | 432.3.c.1 |

**23 citations documentaires**, 12 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])431\.4\.a([^0-9]|$)/\1432.4.a\2/g
    s/(^|[^0-9.])431\.4([^0-9]|$)/\1432.4\2/g
    s/(^|[^0-9.])431\.3\.c\.1([^0-9]|$)/\1432.3.c.1\2/g
' \
    docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/Action/Burn.php \
    src/Plugin/Riftbound/Game/Action/BurnOut.php \
    src/Plugin/Riftbound/Game/Action/TurnDraw.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php
```

### `432 → 434.1.g` devient `433 → 435.1.g` (k = +1, 23 numéros)

| Avant | Après |
|---|---|
| 434.1.g | 435.1.g |
| 434.1.f | 435.1.f |
| 434.1.e | 435.1.e |
| 434.1.d | 435.1.d |
| 434.1.c | 435.1.c |
| 434.1.b.1 | 435.1.b.1 |
| 434.1.b | 435.1.b |
| 434.1.a.1 | 435.1.a.1 |
| 434.1.a | 435.1.a |
| 434.1 | 435.1 |
| 434 | 435 |
| 433.2.a | 434.2.a |
| 433.2 | 434.2 |
| 433.1.c | 434.1.c |
| 433.1.b | 434.1.b |
| 433.1.a | 434.1.a |
| 433.1 | 434.1 |
| 433 | 434 |
| 432.2.a | 433.2.a |
| 432.2 | 433.2 |
| 432.1.a | 433.1.a |
| 432.1 | 433.1 |
| 432 | 433 |

**269 citations documentaires**, 63 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])434\.1\.g([^0-9]|$)/\1435.1.g\2/g
    s/(^|[^0-9.])434\.1\.f([^0-9]|$)/\1435.1.f\2/g
    s/(^|[^0-9.])434\.1\.e([^0-9]|$)/\1435.1.e\2/g
    s/(^|[^0-9.])434\.1\.d([^0-9]|$)/\1435.1.d\2/g
    s/(^|[^0-9.])434\.1\.c([^0-9]|$)/\1435.1.c\2/g
    s/(^|[^0-9.])434\.1\.b\.1([^0-9]|$)/\1435.1.b.1\2/g
    s/(^|[^0-9.])434\.1\.b([^0-9]|$)/\1435.1.b\2/g
    s/(^|[^0-9.])434\.1\.a\.1([^0-9]|$)/\1435.1.a.1\2/g
    s/(^|[^0-9.])434\.1\.a([^0-9]|$)/\1435.1.a\2/g
    s/(^|[^0-9.])434\.1([^0-9]|$)/\1435.1\2/g
    s/(^|[^0-9.])434([^0-9]|$)/\1435\2/g
    s/(^|[^0-9.])433\.2\.a([^0-9]|$)/\1434.2.a\2/g
    s/(^|[^0-9.])433\.2([^0-9]|$)/\1434.2\2/g
    s/(^|[^0-9.])433\.1\.c([^0-9]|$)/\1434.1.c\2/g
    s/(^|[^0-9.])433\.1\.b([^0-9]|$)/\1434.1.b\2/g
    s/(^|[^0-9.])433\.1\.a([^0-9]|$)/\1434.1.a\2/g
    s/(^|[^0-9.])433\.1([^0-9]|$)/\1434.1\2/g
    s/(^|[^0-9.])433([^0-9]|$)/\1434\2/g
    s/(^|[^0-9.])432\.2\.a([^0-9]|$)/\1433.2.a\2/g
    s/(^|[^0-9.])432\.2([^0-9]|$)/\1433.2\2/g
    s/(^|[^0-9.])432\.1\.a([^0-9]|$)/\1433.1.a\2/g
    s/(^|[^0-9.])432\.1([^0-9]|$)/\1433.1\2/g
    s/(^|[^0-9.])432([^0-9]|$)/\1433\2/g
' \
    .agent/mesures.md \
    docs/CARDAST.md \
    docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Ast/Index/ChainLink.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EffectTextPassive.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionEquipTest.php \
    tests/Api/GameSessionUnplayableHandTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php \
    tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/AttachTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Kpi/RiftboundEquipmentBonusKpiTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceDerivedAmountsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneSixtyToOneNinetyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksThirtySixToFiftyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php
```

### `434.2 → 437.1.b.2` devient `435.2 → 438.1.b.2` (k = +1, 40 numéros)

| Avant | Après |
|---|---|
| 437.1.b.2 | 438.1.b.2 |
| 437.1.b.1.b | 438.1.b.1.b |
| 437.1.b.1.a | 438.1.b.1.a |
| 437.1.b.1 | 438.1.b.1 |
| 437.1.b | 438.1.b |
| 437.1.a.1 | 438.1.a.1 |
| 437.1.a | 438.1.a |
| 437.1 | 438.1 |
| 437 | 438 |
| 436.4.a | 437.4.a |
| 436.4 | 437.4 |
| 436.3.a | 437.3.a |
| 436.3 | 437.3 |
| 436.2.a | 437.2.a |
| 436.2 | 437.2 |
| 436.1.a | 437.1.a |
| 436.1 | 437.1 |
| 436 | 437 |
| 435.4.b | 436.4.b |
| 435.4.a | 436.4.a |
| 435.4 | 436.4 |
| 435.3 | 436.3 |
| 435.2.a | 436.2.a |
| 435.2 | 436.2 |
| 435.1.e | 436.1.e |
| 435.1.d | 436.1.d |
| 435.1.c | 436.1.c |
| 435.1.b.2 | 436.1.b.2 |
| 435.1.b.1 | 436.1.b.1 |
| 435.1.b | 436.1.b |
| 435.1.a.1 | 436.1.a.1 |
| 435.1.a | 436.1.a |
| 435.1 | 436.1 |
| 435 | 436 |
| 434.5 | 435.5 |
| 434.4.a | 435.4.a |
| 434.4 | 435.4 |
| 434.3 | 435.3 |
| 434.2.a | 435.2.a |
| 434.2 | 435.2 |

**499 citations documentaires**, 116 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])437\.1\.b\.2([^0-9]|$)/\1438.1.b.2\2/g
    s/(^|[^0-9.])437\.1\.b\.1\.b([^0-9]|$)/\1438.1.b.1.b\2/g
    s/(^|[^0-9.])437\.1\.b\.1\.a([^0-9]|$)/\1438.1.b.1.a\2/g
    s/(^|[^0-9.])437\.1\.b\.1([^0-9]|$)/\1438.1.b.1\2/g
    s/(^|[^0-9.])437\.1\.b([^0-9]|$)/\1438.1.b\2/g
    s/(^|[^0-9.])437\.1\.a\.1([^0-9]|$)/\1438.1.a.1\2/g
    s/(^|[^0-9.])437\.1\.a([^0-9]|$)/\1438.1.a\2/g
    s/(^|[^0-9.])437\.1([^0-9]|$)/\1438.1\2/g
    s/(^|[^0-9.])437([^0-9]|$)/\1438\2/g
    s/(^|[^0-9.])436\.4\.a([^0-9]|$)/\1437.4.a\2/g
    s/(^|[^0-9.])436\.4([^0-9]|$)/\1437.4\2/g
    s/(^|[^0-9.])436\.3\.a([^0-9]|$)/\1437.3.a\2/g
    s/(^|[^0-9.])436\.3([^0-9]|$)/\1437.3\2/g
    s/(^|[^0-9.])436\.2\.a([^0-9]|$)/\1437.2.a\2/g
    s/(^|[^0-9.])436\.2([^0-9]|$)/\1437.2\2/g
    s/(^|[^0-9.])436\.1\.a([^0-9]|$)/\1437.1.a\2/g
    s/(^|[^0-9.])436\.1([^0-9]|$)/\1437.1\2/g
    s/(^|[^0-9.])436([^0-9]|$)/\1437\2/g
    s/(^|[^0-9.])435\.4\.b([^0-9]|$)/\1436.4.b\2/g
    s/(^|[^0-9.])435\.4\.a([^0-9]|$)/\1436.4.a\2/g
    s/(^|[^0-9.])435\.4([^0-9]|$)/\1436.4\2/g
    s/(^|[^0-9.])435\.3([^0-9]|$)/\1436.3\2/g
    s/(^|[^0-9.])435\.2\.a([^0-9]|$)/\1436.2.a\2/g
    s/(^|[^0-9.])435\.2([^0-9]|$)/\1436.2\2/g
    s/(^|[^0-9.])435\.1\.e([^0-9]|$)/\1436.1.e\2/g
    s/(^|[^0-9.])435\.1\.d([^0-9]|$)/\1436.1.d\2/g
    s/(^|[^0-9.])435\.1\.c([^0-9]|$)/\1436.1.c\2/g
    s/(^|[^0-9.])435\.1\.b\.2([^0-9]|$)/\1436.1.b.2\2/g
    s/(^|[^0-9.])435\.1\.b\.1([^0-9]|$)/\1436.1.b.1\2/g
    s/(^|[^0-9.])435\.1\.b([^0-9]|$)/\1436.1.b\2/g
    s/(^|[^0-9.])435\.1\.a\.1([^0-9]|$)/\1436.1.a.1\2/g
    s/(^|[^0-9.])435\.1\.a([^0-9]|$)/\1436.1.a\2/g
    s/(^|[^0-9.])435\.1([^0-9]|$)/\1436.1\2/g
    s/(^|[^0-9.])435([^0-9]|$)/\1436\2/g
    s/(^|[^0-9.])434\.5([^0-9]|$)/\1435.5\2/g
    s/(^|[^0-9.])434\.4\.a([^0-9]|$)/\1435.4.a\2/g
    s/(^|[^0-9.])434\.4([^0-9]|$)/\1435.4\2/g
    s/(^|[^0-9.])434\.3([^0-9]|$)/\1435.3\2/g
    s/(^|[^0-9.])434\.2\.a([^0-9]|$)/\1435.2.a\2/g
    s/(^|[^0-9.])434\.2([^0-9]|$)/\1435.2\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0047-la-definition-lemporte-sur-la-forme.md \
    docs/adr/0093-schema-1-62-le-prevent-value.md \
    docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md \
    docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md \
    docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php \
    src/Plugin/Riftbound/Command/RiftboundReportKpiCoverageCommand.php \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Decision/Location/LocationPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Predict/KeepsTopCardPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Predict/PredictPolicy.php \
    src/Plugin/Riftbound/Game/Effect/CompiledInstruction.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/ConditionalInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Effect/PoolSelection.php \
    src/Plugin/Riftbound/Game/Layers/ActiveEffect.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/GrantableKeywords.php \
    src/Plugin/Riftbound/Game/Layers/ModifierOperation.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspendedResolution.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/AnswerVerb.php \
    src/Plugin/Riftbound/Service/GameSetup/DeathReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EffectTextPassive.php \
    src/Plugin/Riftbound/Service/GameSetup/LookBeforeRevealShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ResolvedSeatProfile.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundChoiceActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEachSeatChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundUnitState.php \
    src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionEquipTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Plugin/Riftbound/Ast/LongFormNormalizationTest.php \
    tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php \
    tests/Plugin/Riftbound/Game/Action/AttachTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Layers/RecordingCharacteristics.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DeathReplacementShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MelAndWildClawTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ObeliskKaynWhirlwindTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnCannonMobilizeTeemoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php
```

### `437.2.a → 437.6.a` devient `438.2.a → 438.6.a` (k = +1, 11 numéros)

| Avant | Après |
|---|---|
| 437.6.a | 438.6.a |
| 437.6 | 438.6 |
| 437.5.b | 438.5.b |
| 437.5.a | 438.5.a |
| 437.5 | 438.5 |
| 437.4 | 438.4 |
| 437.3.c | 438.3.c |
| 437.3.b | 438.3.b |
| 437.3.a | 438.3.a |
| 437.3 | 438.3 |
| 437.2.a | 438.2.a |

**67 citations documentaires**, 24 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])437\.6\.a([^0-9]|$)/\1438.6.a\2/g
    s/(^|[^0-9.])437\.6([^0-9]|$)/\1438.6\2/g
    s/(^|[^0-9.])437\.5\.b([^0-9]|$)/\1438.5.b\2/g
    s/(^|[^0-9.])437\.5\.a([^0-9]|$)/\1438.5.a\2/g
    s/(^|[^0-9.])437\.5([^0-9]|$)/\1438.5\2/g
    s/(^|[^0-9.])437\.4([^0-9]|$)/\1438.4\2/g
    s/(^|[^0-9.])437\.3\.c([^0-9]|$)/\1438.3.c\2/g
    s/(^|[^0-9.])437\.3\.b([^0-9]|$)/\1438.3.b\2/g
    s/(^|[^0-9.])437\.3\.a([^0-9]|$)/\1438.3.a\2/g
    s/(^|[^0-9.])437\.3([^0-9]|$)/\1438.3\2/g
    s/(^|[^0-9.])437\.2\.a([^0-9]|$)/\1438.2.a\2/g
' \
    docs/adr/0093-schema-1-62-le-prevent-value.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Layers/ActiveEffect.php \
    src/Plugin/Riftbound/Game/Layers/ModifierOperation.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundUnitState.php \
    src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php
```

### `438 → 439.2.c` devient `439 → 440.2.c` (k = +1, 30 numéros)

| Avant | Après |
|---|---|
| 439.2.c | 440.2.c |
| 439.2.b.5 | 440.2.b.5 |
| 439.2.b.4 | 440.2.b.4 |
| 439.2.b.3 | 440.2.b.3 |
| 439.2.b.2 | 440.2.b.2 |
| 439.2.b.1 | 440.2.b.1 |
| 439.2.b | 440.2.b |
| 439.2.a | 440.2.a |
| 439.2 | 440.2 |
| 439.1 | 440.1 |
| 439 | 440 |
| 438.7.c | 439.7.c |
| 438.7.b.1 | 439.7.b.1 |
| 438.7.b | 439.7.b |
| 438.7.a | 439.7.a |
| 438.7 | 439.7 |
| 438.6.a | 439.6.a |
| 438.6 | 439.6 |
| 438.5.a | 439.5.a |
| 438.5 | 439.5 |
| 438.4 | 439.4 |
| 438.3.b.1 | 439.3.b.1 |
| 438.3.b | 439.3.b |
| 438.3.a | 439.3.a |
| 438.3 | 439.3 |
| 438.2.a | 439.2.a |
| 438.2 | 439.2 |
| 438.1.a | 439.1.a |
| 438.1 | 439.1 |
| 438 | 439 |

**296 citations documentaires**, 57 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])439\.2\.c([^0-9]|$)/\1440.2.c\2/g
    s/(^|[^0-9.])439\.2\.b\.5([^0-9]|$)/\1440.2.b.5\2/g
    s/(^|[^0-9.])439\.2\.b\.4([^0-9]|$)/\1440.2.b.4\2/g
    s/(^|[^0-9.])439\.2\.b\.3([^0-9]|$)/\1440.2.b.3\2/g
    s/(^|[^0-9.])439\.2\.b\.2([^0-9]|$)/\1440.2.b.2\2/g
    s/(^|[^0-9.])439\.2\.b\.1([^0-9]|$)/\1440.2.b.1\2/g
    s/(^|[^0-9.])439\.2\.b([^0-9]|$)/\1440.2.b\2/g
    s/(^|[^0-9.])439\.2\.a([^0-9]|$)/\1440.2.a\2/g
    s/(^|[^0-9.])439\.2([^0-9]|$)/\1440.2\2/g
    s/(^|[^0-9.])439\.1([^0-9]|$)/\1440.1\2/g
    s/(^|[^0-9.])439([^0-9]|$)/\1440\2/g
    s/(^|[^0-9.])438\.7\.c([^0-9]|$)/\1439.7.c\2/g
    s/(^|[^0-9.])438\.7\.b\.1([^0-9]|$)/\1439.7.b.1\2/g
    s/(^|[^0-9.])438\.7\.b([^0-9]|$)/\1439.7.b\2/g
    s/(^|[^0-9.])438\.7\.a([^0-9]|$)/\1439.7.a\2/g
    s/(^|[^0-9.])438\.7([^0-9]|$)/\1439.7\2/g
    s/(^|[^0-9.])438\.6\.a([^0-9]|$)/\1439.6.a\2/g
    s/(^|[^0-9.])438\.6([^0-9]|$)/\1439.6\2/g
    s/(^|[^0-9.])438\.5\.a([^0-9]|$)/\1439.5.a\2/g
    s/(^|[^0-9.])438\.5([^0-9]|$)/\1439.5\2/g
    s/(^|[^0-9.])438\.4([^0-9]|$)/\1439.4\2/g
    s/(^|[^0-9.])438\.3\.b\.1([^0-9]|$)/\1439.3.b.1\2/g
    s/(^|[^0-9.])438\.3\.b([^0-9]|$)/\1439.3.b\2/g
    s/(^|[^0-9.])438\.3\.a([^0-9]|$)/\1439.3.a\2/g
    s/(^|[^0-9.])438\.3([^0-9]|$)/\1439.3\2/g
    s/(^|[^0-9.])438\.2\.a([^0-9]|$)/\1439.2.a\2/g
    s/(^|[^0-9.])438\.2([^0-9]|$)/\1439.2\2/g
    s/(^|[^0-9.])438\.1\.a([^0-9]|$)/\1439.1.a\2/g
    s/(^|[^0-9.])438\.1([^0-9]|$)/\1439.1\2/g
    s/(^|[^0-9.])438([^0-9]|$)/\1439\2/g
' \
    docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md \
    docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md \
    docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md \
    docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md \
    docs/adr/README.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Index/NodeEffect.php \
    src/Plugin/Riftbound/Game/Action/CreateToken.php \
    src/Plugin/Riftbound/Game/Action/Replace.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php \
    src/Plugin/Riftbound/Game/Effect/CardPlacement.php \
    src/Plugin/Riftbound/Game/Effect/CreatedToken.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PlacementDestination.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/ReadsDeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayDestinations.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementSite.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TokenCopyReplacementShape.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Ast/InteractionIndexTest.php \
    tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/DeclaredTokenCharacteristicsTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EffectTextIsInactiveUnlessAttachedTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundModeNeedsATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundRepeatNodeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpellOwnCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TheIdentityOfAFactTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php
```

### `439.3.a → 440.3.a` devient `440.3.a → 441.3.a` (k = +1, 14 numéros)

| Avant | Après |
|---|---|
| 440.3.a | 441.3.a |
| 440.3 | 441.3 |
| 440.2.a | 441.2.a |
| 440.2 | 441.2 |
| 440.1.a | 441.1.a |
| 440.1 | 441.1 |
| 440 | 441 |
| 439.6.a | 440.6.a |
| 439.6 | 440.6 |
| 439.5 | 440.5 |
| 439.4.b | 440.4.b |
| 439.4.a | 440.4.a |
| 439.4 | 440.4 |
| 439.3.a | 440.3.a |

**154 citations documentaires**, 55 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])440\.3\.a([^0-9]|$)/\1441.3.a\2/g
    s/(^|[^0-9.])440\.3([^0-9]|$)/\1441.3\2/g
    s/(^|[^0-9.])440\.2\.a([^0-9]|$)/\1441.2.a\2/g
    s/(^|[^0-9.])440\.2([^0-9]|$)/\1441.2\2/g
    s/(^|[^0-9.])440\.1\.a([^0-9]|$)/\1441.1.a\2/g
    s/(^|[^0-9.])440\.1([^0-9]|$)/\1441.1\2/g
    s/(^|[^0-9.])440([^0-9]|$)/\1441\2/g
    s/(^|[^0-9.])439\.6\.a([^0-9]|$)/\1440.6.a\2/g
    s/(^|[^0-9.])439\.6([^0-9]|$)/\1440.6\2/g
    s/(^|[^0-9.])439\.5([^0-9]|$)/\1440.5\2/g
    s/(^|[^0-9.])439\.4\.b([^0-9]|$)/\1440.4.b\2/g
    s/(^|[^0-9.])439\.4\.a([^0-9]|$)/\1440.4.a\2/g
    s/(^|[^0-9.])439\.4([^0-9]|$)/\1440.4\2/g
    s/(^|[^0-9.])439\.3\.a([^0-9]|$)/\1440.3.a\2/g
' \
    docs/CARDAST.md \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0047-la-definition-lemporte-sur-la-forme.md \
    docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md \
    docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/plan-de-deck.md \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php \
    src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php \
    src/Plugin/Riftbound/Command/RiftboundReportKpiCoverageCommand.php \
    src/Plugin/Riftbound/Game/Action/Burn.php \
    src/Plugin/Riftbound/Game/Action/Recycle.php \
    src/Plugin/Riftbound/Game/Action/Replace.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/usage-bound.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Ast/LongFormNormalizationTest.php \
    tests/Plugin/Riftbound/Ast/VendettaKeywordAbilityTest.php \
    tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php \
    tests/Plugin/Riftbound/Game/Action/BurnTest.php \
    tests/Plugin/Riftbound/Game/Action/ZoneTransferTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/DeclaredTokenCharacteristicsTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ChoosingAPlayerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EndlessRichesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php
```

### `441 → 441.1.c` devient `442 → 442.1.c` (k = +1, 5 numéros)

| Avant | Après |
|---|---|
| 441.1.c | 442.1.c |
| 441.1.b | 442.1.b |
| 441.1.a | 442.1.a |
| 441.1 | 442.1 |
| 441 | 442 |

**314 citations documentaires**, 84 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])441\.1\.c([^0-9]|$)/\1442.1.c\2/g
    s/(^|[^0-9.])441\.1\.b([^0-9]|$)/\1442.1.b\2/g
    s/(^|[^0-9.])441\.1\.a([^0-9]|$)/\1442.1.a\2/g
    s/(^|[^0-9.])441\.1([^0-9]|$)/\1442.1\2/g
    s/(^|[^0-9.])441([^0-9]|$)/\1442\2/g
' \
    .agent/mesures.md \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/adr/0028-schema-1-26-empowered.md \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0081-schema-1-58-plusieurs-buffs.md \
    docs/adr/0126-schema-1-88-plusieurs-empowerments.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php \
    src/Plugin/Riftbound/Ast/Grammar/PermissionModifierParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/Disempower.php \
    src/Plugin/Riftbound/Game/Action/Empower.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceEmpowermentsAre.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SubjectHasState.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PlayerStat.php \
    src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Layers/PassiveGrant.php \
    src/Plugin/Riftbound/Game/Layers/PermissionGrants.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/ActivationRestriction.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionEmpowerTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/EffectEventMapTest.php \
    tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php \
    tests/Plugin/Riftbound/Game/Action/EmpowerTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/SubjectAndPhasePredicatesTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/Trigger/UnemittedEventTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ConditionalPassiveShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundConditionalAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveGrantTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksFiftyNineToEightyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php
```

### `441.2 → 444.1.a` devient `442.2 → 445.1.a` (k = +1, 24 numéros)

| Avant | Après |
|---|---|
| 444.1.a | 445.1.a |
| 444.1 | 445.1 |
| 444 | 445 |
| 443.4 | 444.4 |
| 443.3.a | 444.3.a |
| 443.3 | 444.3 |
| 443.2.a | 444.2.a |
| 443.2 | 444.2 |
| 443.1.b | 444.1.b |
| 443.1.a.2 | 444.1.a.2 |
| 443.1.a.1 | 444.1.a.1 |
| 443.1.a | 444.1.a |
| 443.1 | 444.1 |
| 443 | 444 |
| 442.2.a | 443.2.a |
| 442.2 | 443.2 |
| 442.1.a.1 | 443.1.a.1 |
| 442.1.a | 443.1.a |
| 442.1 | 443.1 |
| 442 | 443 |
| 441.3.a | 442.3.a |
| 441.3 | 442.3 |
| 441.2.a | 442.2.a |
| 441.2 | 442.2 |

**754 citations documentaires**, 234 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])444\.1\.a([^0-9]|$)/\1445.1.a\2/g
    s/(^|[^0-9.])444\.1([^0-9]|$)/\1445.1\2/g
    s/(^|[^0-9.])444([^0-9]|$)/\1445\2/g
    s/(^|[^0-9.])443\.4([^0-9]|$)/\1444.4\2/g
    s/(^|[^0-9.])443\.3\.a([^0-9]|$)/\1444.3.a\2/g
    s/(^|[^0-9.])443\.3([^0-9]|$)/\1444.3\2/g
    s/(^|[^0-9.])443\.2\.a([^0-9]|$)/\1444.2.a\2/g
    s/(^|[^0-9.])443\.2([^0-9]|$)/\1444.2\2/g
    s/(^|[^0-9.])443\.1\.b([^0-9]|$)/\1444.1.b\2/g
    s/(^|[^0-9.])443\.1\.a\.2([^0-9]|$)/\1444.1.a.2\2/g
    s/(^|[^0-9.])443\.1\.a\.1([^0-9]|$)/\1444.1.a.1\2/g
    s/(^|[^0-9.])443\.1\.a([^0-9]|$)/\1444.1.a\2/g
    s/(^|[^0-9.])443\.1([^0-9]|$)/\1444.1\2/g
    s/(^|[^0-9.])443([^0-9]|$)/\1444\2/g
    s/(^|[^0-9.])442\.2\.a([^0-9]|$)/\1443.2.a\2/g
    s/(^|[^0-9.])442\.2([^0-9]|$)/\1443.2\2/g
    s/(^|[^0-9.])442\.1\.a\.1([^0-9]|$)/\1443.1.a.1\2/g
    s/(^|[^0-9.])442\.1\.a([^0-9]|$)/\1443.1.a\2/g
    s/(^|[^0-9.])442\.1([^0-9]|$)/\1443.1\2/g
    s/(^|[^0-9.])442([^0-9]|$)/\1443\2/g
    s/(^|[^0-9.])441\.3\.a([^0-9]|$)/\1442.3.a\2/g
    s/(^|[^0-9.])441\.3([^0-9]|$)/\1442.3\2/g
    s/(^|[^0-9.])441\.2\.a([^0-9]|$)/\1442.2.a\2/g
    s/(^|[^0-9.])441\.2([^0-9]|$)/\1442.2\2/g
' \
    .agent/mesures.md \
    docs/CLAUDE_CODE_HANDOFF.md \
    docs/PROJECT_GUIDELINES.md \
    docs/adr/0003-le-retrait-de-legalactions.md \
    docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md \
    docs/adr/0005-le-smart-pass.md \
    docs/adr/0019-schema-1-14-origin-du-chain-item.md \
    docs/adr/0028-schema-1-26-empowered.md \
    docs/adr/0043-schema-1-32-alternate-play-cost.md \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0050-schema-1-37-le-cout-en-resolution.md \
    docs/adr/0051-schema-1-38-les-capacites-retardees.md \
    docs/adr/0054-schema-1-39-un-chain-item-sans-source.md \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md \
    docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md \
    docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md \
    docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0106-schema-1-72-le-power-depense-ce-tour.md \
    docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md \
    docs/adr/0126-schema-1-88-plusieurs-empowerments.md \
    docs/adr/0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php \
    src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Buff.php \
    src/Plugin/Riftbound/Game/Action/Counter.php \
    src/Plugin/Riftbound/Game/Action/Disempower.php \
    src/Plugin/Riftbound/Game/Action/Empower.php \
    src/Plugin/Riftbound/Game/Action/Exhaust.php \
    src/Plugin/Riftbound/Game/Action/Hide.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/LeaveChain.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/Stun.php \
    src/Plugin/Riftbound/Game/AwaitingKind.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/Chain.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Decision/OptionalCost/DeclinesOptionalCostsPolicy.php \
    src/Plugin/Riftbound/Game/Decision/OptionalCost/OptionalCostPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Payment/MostRunesReadyPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Payment/PaymentPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Reaction/FirstReactionPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/FirstShowdownPlayPolicy.php \
    src/Plugin/Riftbound/Game/Effect/CompiledInstruction.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPredicate.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventFactIs.php \
    src/Plugin/Riftbound/Game/Effect/Condition/PowerSpentThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceEmpowermentsAre.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SubjectHasState.php \
    src/Plugin/Riftbound/Game/Effect/ConditionalInstruction.php \
    src/Plugin/Riftbound/Game/Effect/CostGatedInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/PlayerStat.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Layers/ProcedureReplacement.php \
    src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php \
    src/Plugin/Riftbound/Game/Play/ActivationCost.php \
    src/Plugin/Riftbound/Game/Play/CardCost.php \
    src/Plugin/Riftbound/Game/Play/Payable.php \
    src/Plugin/Riftbound/Game/Play/PaymentOption.php \
    src/Plugin/Riftbound/Game/Play/PaymentSolver.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/RunePoolPayment.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Play/WithdrawnPlay.php \
    src/Plugin/Riftbound/Game/Player.php \
    src/Plugin/Riftbound/Game/PriorityAndFocus.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementCost.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/PendingTriggers.php \
    src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Service/GameSetup/AnswerVerb.php \
    src/Plugin/Riftbound/Service/GameSetup/ComparisonConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/PendingOptionalCost.php \
    src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ReplacementBodyShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivatedAdds.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscount.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundHideView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLookahead.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/SourceConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/UnplayableLayer.php \
    src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionAccelerateTest.php \
    tests/Api/GameSessionActivateTest.php \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionChoiceTest.php \
    tests/Api/GameSessionChosenChampionTest.php \
    tests/Api/GameSessionCounterTest.php \
    tests/Api/GameSessionCpuPlaysTest.php \
    tests/Api/GameSessionCpuReactionTest.php \
    tests/Api/GameSessionCpuShowdownTest.php \
    tests/Api/GameSessionEmpowerTest.php \
    tests/Api/GameSessionEquipTest.php \
    tests/Api/GameSessionFlowTest.php \
    tests/Api/GameSessionModeTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionOptionalReplacementTest.php \
    tests/Api/GameSessionPaymentTapTest.php \
    tests/Api/GameSessionPlayCardTest.php \
    tests/Api/GameSessionPlaySpellTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Api/GameSessionTargetTest.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Api/GameSessionTriggeredTargetTest.php \
    tests/Api/GameSessionUnplayTest.php \
    tests/Api/GameSessionUnplayableHandTest.php \
    tests/Api/GameSessionWeaponmasterTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/EffectEventMapTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/EmpowerTest.php \
    tests/Plugin/Riftbound/Game/Action/HideTest.php \
    tests/Plugin/Riftbound/Game/AwaitingKindProducerTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Decision/Payment/MostRunesReadyPolicyTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurnTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/SubjectAndPhasePredicatesTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventFactsTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Game/Trigger/UnemittedEventTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EndlessRichesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ExistenceConditionShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KaisaPlaysASpellFromTheTrashTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlaysEverythingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RelativeMightPoolAndChosenAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSourceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundConditionalAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundHideViewTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundModeNeedsATargetTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentActionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundRepeatScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionBaseTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SeatDecisionContractTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksFiftyNineToEightyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksThirtyFourToFiftyFiveTest.php \
    tests/Plugin/Riftbound/Service/Simulation/MeasuredSeedReplayTest.php
```

### `444.2.a → 444.2.b` devient `445.2.a → 445.2.b` (k = +1, 2 numéros)

| Avant | Après |
|---|---|
| 444.2.b | 445.2.b |
| 444.2.a | 445.2.a |

**88 citations documentaires**, 49 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])444\.2\.b([^0-9]|$)/\1445.2.b\2/g
    s/(^|[^0-9.])444\.2\.a([^0-9]|$)/\1445.2.a\2/g
' \
    docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md \
    docs/adr/0019-schema-1-14-origin-du-chain-item.md \
    docs/adr/0043-schema-1-32-alternate-play-cost.md \
    docs/adr/0054-schema-1-39-un-chain-item-sans-source.md \
    docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md \
    docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md \
    docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Game/Action/AddAbilities.php \
    src/Plugin/Riftbound/Game/Action/Counter.php \
    src/Plugin/Riftbound/Game/Action/Exhaust.php \
    src/Plugin/Riftbound/Game/Action/LeaveChain.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Effect/CostGatedInstruction.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/WithdrawnPlay.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionTargetTest.php \
    tests/Api/GameSessionUnplayTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundChainViewSourceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentActionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php
```

### `444.3 → 444.3.a` devient `445.3 → 445.3.a` (k = +1, 2 numéros)

| Avant | Après |
|---|---|
| 444.3.a | 445.3.a |
| 444.3 | 445.3 |

**5 citations documentaires**, 3 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])444\.3\.a([^0-9]|$)/\1445.3.a\2/g
    s/(^|[^0-9.])444\.3([^0-9]|$)/\1445.3\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `446 → 446` devient `448 → 448` (k = +2, 1 numéros)

| Avant | Après |
|---|---|
| 446 | 448 |

**121 citations documentaires**, 46 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])446([^0-9]|$)/\1448\2/g
' \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Game/Action/Banish.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php \
    src/Plugin/Riftbound/Game/Decision/Location/LocationPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Location/OfferedLocation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/AtTheBoundLocation.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Layers/RestrictedPermission.php \
    src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlay.php \
    src/Plugin/Riftbound/Game/Play/LimitedPlayDestination.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/PlayDestinations.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Action/StandardMoveByInstructionTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TideturnerZenithBladeTest.php
```

### `446.2 → 447.2.b` devient `448.2 → 449.2.b` (k = +2, 10 numéros)

| Avant | Après |
|---|---|
| 447.2.b | 449.2.b |
| 447.2.a | 449.2.a |
| 447.2 | 449.2 |
| 447.1 | 449.1 |
| 447 | 449 |
| 446.3.c | 448.3.c |
| 446.3.b | 448.3.b |
| 446.3.a | 448.3.a |
| 446.3 | 448.3 |
| 446.2 | 448.2 |

**52 citations documentaires**, 21 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])447\.2\.b([^0-9]|$)/\1449.2.b\2/g
    s/(^|[^0-9.])447\.2\.a([^0-9]|$)/\1449.2.a\2/g
    s/(^|[^0-9.])447\.2([^0-9]|$)/\1449.2\2/g
    s/(^|[^0-9.])447\.1([^0-9]|$)/\1449.1\2/g
    s/(^|[^0-9.])447([^0-9]|$)/\1449\2/g
    s/(^|[^0-9.])446\.3\.c([^0-9]|$)/\1448.3.c\2/g
    s/(^|[^0-9.])446\.3\.b([^0-9]|$)/\1448.3.b\2/g
    s/(^|[^0-9.])446\.3\.a([^0-9]|$)/\1448.3.a\2/g
    s/(^|[^0-9.])446\.3([^0-9]|$)/\1448.3\2/g
    s/(^|[^0-9.])446\.2([^0-9]|$)/\1448.2\2/g
' \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/Ast/Index/ChainCeiling.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MoveZoneShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php
```

### `448 → 451` devient `450 → 453` (k = +2, 6 numéros)

| Avant | Après |
|---|---|
| 451 | 453 |
| 450 | 452 |
| 449.2 | 451.2 |
| 449.1 | 451.1 |
| 449 | 451 |
| 448 | 450 |

**254 citations documentaires**, 73 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])451([^0-9]|$)/\1453\2/g
    s/(^|[^0-9.])450([^0-9]|$)/\1452\2/g
    s/(^|[^0-9.])449\.2([^0-9]|$)/\1451.2\2/g
    s/(^|[^0-9.])449\.1([^0-9]|$)/\1451.1\2/g
    s/(^|[^0-9.])449([^0-9]|$)/\1451\2/g
    s/(^|[^0-9.])448([^0-9]|$)/\1450\2/g
' \
    .agent/mesures.md \
    docs/adr/0046-schema-1-34-location-en-resolution.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/adr/0068-schema-cardast-2-162-all-locations.md \
    docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md \
    docs/adr/README.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/Recall.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Decision/Location/FirstLocationPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Location/LocationPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Location/LocationView.php \
    src/Plugin/Riftbound/Game/Decision/Location/OfferedLocation.php \
    src/Plugin/Riftbound/Game/Decision/MainPhase/FirstPlayThenFirstMovePolicy.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/LocationFilter.php \
    src/Plugin/Riftbound/Game/Effect/MightAgainstDestination.php \
    src/Plugin/Riftbound/Game/Effect/NewChoicesInstruction.php \
    src/Plugin/Riftbound/Game/Layers/RestrictedPermission.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/SuspensionStage.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/AnswerVerb.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ResolvedSeatProfile.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionCpuShowdownTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/EffectEventMapTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveByInstructionTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MoveZoneShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneSixtyToOneNinetyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php
```

### `453 → 457` devient `455 → 459` (k = +2, 8 numéros)

| Avant | Après |
|---|---|
| 457 | 459 |
| 456.3 | 458.3 |
| 456.2 | 458.2 |
| 456.1 | 458.1 |
| 456 | 458 |
| 455 | 457 |
| 454 | 456 |
| 453 | 455 |

**154 citations documentaires**, 62 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])457([^0-9]|$)/\1459\2/g
    s/(^|[^0-9.])456\.3([^0-9]|$)/\1458.3\2/g
    s/(^|[^0-9.])456\.2([^0-9]|$)/\1458.2\2/g
    s/(^|[^0-9.])456\.1([^0-9]|$)/\1458.1\2/g
    s/(^|[^0-9.])456([^0-9]|$)/\1458\2/g
    s/(^|[^0-9.])455([^0-9]|$)/\1457\2/g
    s/(^|[^0-9.])454([^0-9]|$)/\1456\2/g
    s/(^|[^0-9.])453([^0-9]|$)/\1455\2/g
' \
    .agent/mesures.md \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/CLAUDE.md \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/Recall.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/RefusalCode.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionChosenChampionTest.php \
    tests/Api/GameSessionMoveCompletedTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/EffectEventMapTest.php \
    tests/Plugin/Riftbound/Ast/InteractionIndexTest.php \
    tests/Plugin/Riftbound/Game/Action/AttachTest.php \
    tests/Plugin/Riftbound/Game/Action/DiscardTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveByInstructionTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundChainDerivationTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckInteractionsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundMoveViewTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TheIdentityOfAFactTest.php
```

### `458 → 458.1` devient `460 → 460.1` (k = +2, 2 numéros)

| Avant | Après |
|---|---|
| 458.1 | 460.1 |
| 458 | 460 |

**29 citations documentaires**, 20 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])458\.1([^0-9]|$)/\1460.1\2/g
    s/(^|[^0-9.])458([^0-9]|$)/\1460\2/g
' \
    .agent/mesures.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/Game/Action/Kill.php \
    src/Plugin/Riftbound/Game/Action/Recall.php \
    src/Plugin/Riftbound/Game/Action/ReturnToHand.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php
```

### `460 → 462` devient `462 → 464` (k = +2, 7 numéros)

| Avant | Après |
|---|---|
| 462 | 464 |
| 461.3 | 463.3 |
| 461.2 | 463.2 |
| 461.1 | 463.1 |
| 461 | 463 |
| 460.1 | 462.1 |
| 460 | 462 |

**39 citations documentaires**, 16 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])462([^0-9]|$)/\1464\2/g
    s/(^|[^0-9.])461\.3([^0-9]|$)/\1463.3\2/g
    s/(^|[^0-9.])461\.2([^0-9]|$)/\1463.2\2/g
    s/(^|[^0-9.])461\.1([^0-9]|$)/\1463.1\2/g
    s/(^|[^0-9.])461([^0-9]|$)/\1463\2/g
    s/(^|[^0-9.])460\.1([^0-9]|$)/\1462.1\2/g
    s/(^|[^0-9.])460([^0-9]|$)/\1462\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php
```

### `462.2 → 462.3` devient `464.2 → 464.3` (k = +2, 4 numéros)

| Avant | Après |
|---|---|
| 462.3 | 464.3 |
| 462.2.b | 464.2.b |
| 462.2.a | 464.2.a |
| 462.2 | 464.2 |

**4 citations documentaires**, 3 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])462\.3([^0-9]|$)/\1464.3\2/g
    s/(^|[^0-9.])462\.2\.b([^0-9]|$)/\1464.2.b\2/g
    s/(^|[^0-9.])462\.2\.a([^0-9]|$)/\1464.2.a\2/g
    s/(^|[^0-9.])462\.2([^0-9]|$)/\1464.2\2/g
' \
    docs/CLAUDE_CODE_HANDOFF.md \
    src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php
```

### `464 → 464.2.a` devient `466 → 466.2.a` (k = +2, 4 numéros)

| Avant | Après |
|---|---|
| 464.2.a | 466.2.a |
| 464.2 | 466.2 |
| 464.1 | 466.1 |
| 464 | 466 |

**208 citations documentaires**, 90 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])464\.2\.a([^0-9]|$)/\1466.2.a\2/g
    s/(^|[^0-9.])464\.2([^0-9]|$)/\1466.2\2/g
    s/(^|[^0-9.])464\.1([^0-9]|$)/\1466.1\2/g
    s/(^|[^0-9.])464([^0-9]|$)/\1466\2/g
' \
    .agent/ai.md \
    docs/adr/0017-schema-1-12-units-et-contestedby.md \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatStep.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Decision/Choice/BestScoreChoicePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/DesignedProfiles.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Layers/MightKeyword.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Play/TargetRelationKind.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/PriorityAndFocus.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/EventQualifier.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/TriggerDesignation.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EffectCompilationRefusal.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionFriendlyPassiveTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionTriggeredTargetTest.php \
    tests/Api/GameSessionUnplayableHandTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DerivedMoveDestinationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KrakenHunterUnforgivenAndNineTailedFoxTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnCannonMobilizeTeemoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundConditionalAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveGrantTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php
```

### `464.2.c → 464.2.c.3.a` devient `466.2.c → 466.2.c.3.a` (k = +2, 7 numéros)

| Avant | Après |
|---|---|
| 464.2.c.3.a | 466.2.c.3.a |
| 464.2.c.3 | 466.2.c.3 |
| 464.2.c.2 | 466.2.c.2 |
| 464.2.c.1.b | 466.2.c.1.b |
| 464.2.c.1.a | 466.2.c.1.a |
| 464.2.c.1 | 466.2.c.1 |
| 464.2.c | 466.2.c |

**171 citations documentaires**, 78 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])464\.2\.c\.3\.a([^0-9]|$)/\1466.2.c.3.a\2/g
    s/(^|[^0-9.])464\.2\.c\.3([^0-9]|$)/\1466.2.c.3\2/g
    s/(^|[^0-9.])464\.2\.c\.2([^0-9]|$)/\1466.2.c.2\2/g
    s/(^|[^0-9.])464\.2\.c\.1\.b([^0-9]|$)/\1466.2.c.1.b\2/g
    s/(^|[^0-9.])464\.2\.c\.1\.a([^0-9]|$)/\1466.2.c.1.a\2/g
    s/(^|[^0-9.])464\.2\.c\.1([^0-9]|$)/\1466.2.c.1\2/g
    s/(^|[^0-9.])464\.2\.c([^0-9]|$)/\1466.2.c\2/g
' \
    .agent/ai.md \
    docs/adr/0017-schema-1-12-units-et-contestedby.md \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Decision/Choice/BestScoreChoicePolicy.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/DesignedProfiles.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Layers/MightKeyword.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Play/TargetRelationKind.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/EventQualifier.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/TriggerDesignation.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EffectCompilationRefusal.php \
    src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionFriendlyPassiveTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionTriggeredTargetTest.php \
    tests/Api/GameSessionUnplayableHandTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/DerivedMoveDestinationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/KrakenHunterUnforgivenAndNineTailedFoxTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnCannonMobilizeTeemoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundConditionalAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveGrantTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php
```

### `465 → 465.2.c.2` devient `467 → 467.2.c.2` (k = +2, 9 numéros)

| Avant | Après |
|---|---|
| 465.2.c.2 | 467.2.c.2 |
| 465.2.c.1.a | 467.2.c.1.a |
| 465.2.c.1 | 467.2.c.1 |
| 465.2.c | 467.2.c |
| 465.2.b | 467.2.b |
| 465.2.a | 467.2.a |
| 465.2 | 467.2 |
| 465.1 | 467.1 |
| 465 | 467 |

**196 citations documentaires**, 76 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])465\.2\.c\.2([^0-9]|$)/\1467.2.c.2\2/g
    s/(^|[^0-9.])465\.2\.c\.1\.a([^0-9]|$)/\1467.2.c.1.a\2/g
    s/(^|[^0-9.])465\.2\.c\.1([^0-9]|$)/\1467.2.c.1\2/g
    s/(^|[^0-9.])465\.2\.c([^0-9]|$)/\1467.2.c\2/g
    s/(^|[^0-9.])465\.2\.b([^0-9]|$)/\1467.2.b\2/g
    s/(^|[^0-9.])465\.2\.a([^0-9]|$)/\1467.2.a\2/g
    s/(^|[^0-9.])465\.2([^0-9]|$)/\1467.2\2/g
    s/(^|[^0-9.])465\.1([^0-9]|$)/\1467.1\2/g
    s/(^|[^0-9.])465([^0-9]|$)/\1467\2/g
' \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0047-la-definition-lemporte-sur-la-forme.md \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php \
    src/Plugin/Riftbound/Game/Action/Ready.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Cleanup/UnitMight.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatStep.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Damage/DamagePrevention.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownView.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPredicate.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventFactIs.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php \
    src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/GrantableKeyword.php \
    src/Plugin/Riftbound/Game/Layers/GrantableKeywords.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Layers/MightKeyword.php \
    src/Plugin/Riftbound/Game/Layers/ModifierOperation.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Service/GameSetup/ComparisonConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionBattlefieldsTest.php \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php
```

### `465.2.c.4 → 465.2.c.4.a` devient `467.2.c.4 → 467.2.c.4.a` (k = +2, 2 numéros)

| Avant | Après |
|---|---|
| 465.2.c.4.a | 467.2.c.4.a |
| 465.2.c.4 | 467.2.c.4 |

**49 citations documentaires**, 25 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])465\.2\.c\.4\.a([^0-9]|$)/\1467.2.c.4.a\2/g
    s/(^|[^0-9.])465\.2\.c\.4([^0-9]|$)/\1467.2.c.4\2/g
' \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Effect/Condition/BoardPredicate.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventFactIs.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Service/GameSetup/ComparisonConditionShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Trigger/EventQualifierTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php
```

### `465.2.c.6 → 466.1.a.1` devient `467.2.c.6 → 468.1.a.1` (k = +2, 11 numéros)

| Avant | Après |
|---|---|
| 466.1.a.1 | 468.1.a.1 |
| 466.1.a | 468.1.a |
| 466.1 | 468.1 |
| 466 | 468 |
| 465.3 | 467.3 |
| 465.2.d | 467.2.d |
| 465.2.c.9 | 467.2.c.9 |
| 465.2.c.8 | 467.2.c.8 |
| 465.2.c.7 | 467.2.c.7 |
| 465.2.c.6 | 467.2.c.6 |
| 465.2.c.10 | 467.2.c.10 |

**286 citations documentaires**, 75 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])466\.1\.a\.1([^0-9]|$)/\1468.1.a.1\2/g
    s/(^|[^0-9.])466\.1\.a([^0-9]|$)/\1468.1.a\2/g
    s/(^|[^0-9.])466\.1([^0-9]|$)/\1468.1\2/g
    s/(^|[^0-9.])466([^0-9]|$)/\1468\2/g
    s/(^|[^0-9.])465\.3([^0-9]|$)/\1467.3\2/g
    s/(^|[^0-9.])465\.2\.d([^0-9]|$)/\1467.2.d\2/g
    s/(^|[^0-9.])465\.2\.c\.9([^0-9]|$)/\1467.2.c.9\2/g
    s/(^|[^0-9.])465\.2\.c\.8([^0-9]|$)/\1467.2.c.8\2/g
    s/(^|[^0-9.])465\.2\.c\.7([^0-9]|$)/\1467.2.c.7\2/g
    s/(^|[^0-9.])465\.2\.c\.6([^0-9]|$)/\1467.2.c.6\2/g
    s/(^|[^0-9.])465\.2\.c\.10([^0-9]|$)/\1467.2.c.10\2/g
' \
    .agent/mesures.md \
    docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md \
    docs/adr/0047-la-definition-lemporte-sur-la-forme.md \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/adr/0070-schema-1-49-la-pile-de-continuations.md \
    docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md \
    docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/Recall.php \
    src/Plugin/Riftbound/Game/Action/ScoreHolds.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php \
    src/Plugin/Riftbound/Game/Cleanup/UnitMight.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatStep.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/EffectDuration.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Play/ContinuationKind.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatTieReplacementTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php \
    tests/Plugin/Riftbound/Game/StunnedStatusTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnPointsStatesAndDesignationsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php
```

### `466.2 → 466.3.b` devient `468.2 → 468.3.b` (k = +2, 4 numéros)

| Avant | Après |
|---|---|
| 466.3.b | 468.3.b |
| 466.3.a | 468.3.a |
| 466.3 | 468.3 |
| 466.2 | 468.2 |

**82 citations documentaires**, 24 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])466\.3\.b([^0-9]|$)/\1468.3.b\2/g
    s/(^|[^0-9.])466\.3\.a([^0-9]|$)/\1468.3.a\2/g
    s/(^|[^0-9.])466\.3([^0-9]|$)/\1468.3\2/g
    s/(^|[^0-9.])466\.2([^0-9]|$)/\1468.2\2/g
' \
    .agent/mesures.md \
    docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php \
    src/Plugin/Riftbound/Game/Action/Attach.php \
    src/Plugin/Riftbound/Game/Action/ScoreHolds.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatStep.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php
```

### `466.3.d → 466.5.c` devient `468.3.d → 468.5.c` (k = +2, 7 numéros)

| Avant | Après |
|---|---|
| 466.5.c | 468.5.c |
| 466.5.b | 468.5.b |
| 466.5.a | 468.5.a |
| 466.5 | 468.5 |
| 466.4 | 468.4 |
| 466.3.d.1 | 468.3.d.1 |
| 466.3.d | 468.3.d |

**54 citations documentaires**, 16 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])466\.5\.c([^0-9]|$)/\1468.5.c\2/g
    s/(^|[^0-9.])466\.5\.b([^0-9]|$)/\1468.5.b\2/g
    s/(^|[^0-9.])466\.5\.a([^0-9]|$)/\1468.5.a\2/g
    s/(^|[^0-9.])466\.5([^0-9]|$)/\1468.5\2/g
    s/(^|[^0-9.])466\.4([^0-9]|$)/\1468.4\2/g
    s/(^|[^0-9.])466\.3\.d\.1([^0-9]|$)/\1468.3.d.1\2/g
    s/(^|[^0-9.])466\.3\.d([^0-9]|$)/\1468.3.d\2/g
' \
    .agent/mesures.md \
    docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/Game/Action/ZoneTransfer.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    tests/Api/GameSessionOrderTriggersTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php
```

### `466.5.e → 466.7.c` devient `468.5.e → 468.7.c` (k = +2, 6 numéros)

| Avant | Après |
|---|---|
| 466.7.c | 468.7.c |
| 466.7.b | 468.7.b |
| 466.7.a | 468.7.a |
| 466.7 | 468.7 |
| 466.6 | 468.6 |
| 466.5.e | 468.5.e |

**60 citations documentaires**, 23 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])466\.7\.c([^0-9]|$)/\1468.7.c\2/g
    s/(^|[^0-9.])466\.7\.b([^0-9]|$)/\1468.7.b\2/g
    s/(^|[^0-9.])466\.7\.a([^0-9]|$)/\1468.7.a\2/g
    s/(^|[^0-9.])466\.7([^0-9]|$)/\1468.7\2/g
    s/(^|[^0-9.])466\.6([^0-9]|$)/\1468.6\2/g
    s/(^|[^0-9.])466\.5\.e([^0-9]|$)/\1468.5.e\2/g
' \
    docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md \
    docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/Showdown.php \
    src/Plugin/Riftbound/Game/Layers/EffectDuration.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnPointsStatesAndDesignationsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksTwoToTwentyNineTest.php
```

### `469 → 471.2.c` devient `471 → 473.2.c` (k = +2, 16 numéros)

| Avant | Après |
|---|---|
| 471.2.c | 473.2.c |
| 471.2.b | 473.2.b |
| 471.2.a | 473.2.a |
| 471.2 | 473.2 |
| 471.1.b.1 | 473.1.b.1 |
| 471.1.b | 473.1.b |
| 471.1.a.1 | 473.1.a.1 |
| 471.1.a | 473.1.a |
| 471.1 | 473.1 |
| 471 | 473 |
| 470 | 472 |
| 469.2 | 471.2 |
| 469.1.b | 471.1.b |
| 469.1.a | 471.1.a |
| 469.1 | 471.1 |
| 469 | 471 |

**262 citations documentaires**, 92 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])471\.2\.c([^0-9]|$)/\1473.2.c\2/g
    s/(^|[^0-9.])471\.2\.b([^0-9]|$)/\1473.2.b\2/g
    s/(^|[^0-9.])471\.2\.a([^0-9]|$)/\1473.2.a\2/g
    s/(^|[^0-9.])471\.2([^0-9]|$)/\1473.2\2/g
    s/(^|[^0-9.])471\.1\.b\.1([^0-9]|$)/\1473.1.b.1\2/g
    s/(^|[^0-9.])471\.1\.b([^0-9]|$)/\1473.1.b\2/g
    s/(^|[^0-9.])471\.1\.a\.1([^0-9]|$)/\1473.1.a.1\2/g
    s/(^|[^0-9.])471\.1\.a([^0-9]|$)/\1473.1.a\2/g
    s/(^|[^0-9.])471\.1([^0-9]|$)/\1473.1\2/g
    s/(^|[^0-9.])471([^0-9]|$)/\1473\2/g
    s/(^|[^0-9.])470([^0-9]|$)/\1472\2/g
    s/(^|[^0-9.])469\.2([^0-9]|$)/\1471.2\2/g
    s/(^|[^0-9.])469\.1\.b([^0-9]|$)/\1471.1.b\2/g
    s/(^|[^0-9.])469\.1\.a([^0-9]|$)/\1471.1.a\2/g
    s/(^|[^0-9.])469\.1([^0-9]|$)/\1471.1\2/g
    s/(^|[^0-9.])469([^0-9]|$)/\1471\2/g
' \
    .agent/mesures.md \
    docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md \
    docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md \
    docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md \
    docs/adr/0040-le-grain-d-un-refus-est-l-action.md \
    docs/adr/0048-schema-1-35-le-registre-du-tour.md \
    docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md \
    docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/plan-de-deck.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php \
    src/Plugin/Riftbound/Game/Action/ScoreHolds.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Combat/CombatTaskId.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventFactIs.php \
    src/Plugin/Riftbound/Game/Effect/Condition/EventLocatedPredicate.php \
    src/Plugin/Riftbound/Game/Effect/Condition/OpponentIsNearVictory.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Layers/PassivePermission.php \
    src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php \
    src/Plugin/Riftbound/Game/Layers/VictoryScore.php \
    src/Plugin/Riftbound/Game/Play/PlayLocation.php \
    src/Plugin/Riftbound/Game/Play/PlayPermissions.php \
    src/Plugin/Riftbound/Game/Player.php \
    src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/Game/Trigger/EventProducer.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php \
    src/Plugin/Riftbound/Game/Trigger/TurnLedger.php \
    src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php \
    src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php \
    src/Plugin/Riftbound/Game/Turn/TurnTaskId.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EntryStateShape.php \
    src/Plugin/Riftbound/Service/GameSetup/NearVictoryShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerAmplifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/verification.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionPlayCardTest.php \
    tests/Api/GameSessionTriggerTest.php \
    tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php \
    tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/StatComparisonPredicatesTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/Trigger/TurnLedgerTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EntryStateShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnBacklineWardenLeonaTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionReadingTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerAmplifierTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpellOwnCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/TriggerConditionAtEventLocationTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php \
    tests/Plugin/Riftbound/Service/Simulation/MeasuredSeedReplayTest.php
```

### `474 → 475.1` devient `476 → 477.1` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 475.1 | 477.1 |
| 475 | 477 |
| 474 | 476 |

**6 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])475\.1([^0-9]|$)/\1477.1\2/g
    s/(^|[^0-9.])475([^0-9]|$)/\1477\2/g
    s/(^|[^0-9.])474([^0-9]|$)/\1476\2/g
' \
    docs/PROJECT_GUIDELINES.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `477 → 477` devient `479 → 479` (k = +2, 1 numéros)

| Avant | Après |
|---|---|
| 477 | 479 |

**743 citations documentaires**, 164 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])477([^0-9]|$)/\1479\2/g
' \
    .agent/mesures.md \
    CLAUDE.md \
    docs/PROJECT_GUIDELINES.md \
    docs/adr/0021-schema-1-16-activeeffects.md \
    docs/adr/0022-schema-1-17-buffed.md \
    docs/adr/0023-schema-1-18-keyword-accorde.md \
    docs/adr/0033-schema-1-20-ganking-accorde.md \
    docs/adr/0045-schema-1-33-stunned.md \
    docs/adr/0049-schema-1-36-la-permission-retiree.md \
    docs/adr/0051-schema-1-38-les-capacites-retardees.md \
    docs/adr/0055-schema-1-40-le-deflect-accorde.md \
    docs/adr/0082-schema-1-59-la-couche-trait.md \
    docs/adr/0083-schema-1-60-les-capacites-empruntees.md \
    docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md \
    docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md \
    docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md \
    docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md \
    docs/adr/README.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md \
    src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md \
    src/Plugin/Riftbound/.agent/moteur/10-ciblage.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/13-permissions.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/.agent/routing.md \
    src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php \
    src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php \
    src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php \
    src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php \
    src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/CardInstance.php \
    src/Plugin/Riftbound/Game/Chain/AbilitySection.php \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Cleanup/Cleanup.php \
    src/Plugin/Riftbound/Game/Combat/CombatProcess.php \
    src/Plugin/Riftbound/Game/Damage/BonusDamageModifier.php \
    src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php \
    src/Plugin/Riftbound/Game/Delayed/DelayedAbility.php \
    src/Plugin/Riftbound/Game/Effect/CompiledInstruction.php \
    src/Plugin/Riftbound/Game/Effect/Condition/TotalMightIs.php \
    src/Plugin/Riftbound/Game/Effect/CopyInstruction.php \
    src/Plugin/Riftbound/Game/Effect/DerivedAmount.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php \
    src/Plugin/Riftbound/Game/Effect/GainTagInstruction.php \
    src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php \
    src/Plugin/Riftbound/Game/Effect/NamedCopyInstruction.php \
    src/Plugin/Riftbound/Game/Effect/PlayerStat.php \
    src/Plugin/Riftbound/Game/Effect/PoolCandidates.php \
    src/Plugin/Riftbound/Game/Layers/ActiveEffect.php \
    src/Plugin/Riftbound/Game/Layers/AlternateCostKeyword.php \
    src/Plugin/Riftbound/Game/Layers/ChosenInstruction.php \
    src/Plugin/Riftbound/Game/Layers/ChosenReplacement.php \
    src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php \
    src/Plugin/Riftbound/Game/Layers/CopyOf.php \
    src/Plugin/Riftbound/Game/Layers/DeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/EffectLayer.php \
    src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php \
    src/Plugin/Riftbound/Game/Layers/GrantableKeyword.php \
    src/Plugin/Riftbound/Game/Layers/GrantableKeywords.php \
    src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Layers/MightKeyword.php \
    src/Plugin/Riftbound/Game/Layers/MightReductionAmplifier.php \
    src/Plugin/Riftbound/Game/Layers/ModifierOperation.php \
    src/Plugin/Riftbound/Game/Layers/MoveKeyword.php \
    src/Plugin/Riftbound/Game/Layers/PassiveGrant.php \
    src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/PrintedOnlyKeyword.php \
    src/Plugin/Riftbound/Game/Layers/ReadsDeclaredCharacteristics.php \
    src/Plugin/Riftbound/Game/Layers/TextCopies.php \
    src/Plugin/Riftbound/Game/Play/AdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Play/TargetState.php \
    src/Plugin/Riftbound/Game/Trigger/GameEvent.php \
    src/Plugin/Riftbound/Game/Trigger/PendingTrigger.php \
    src/Plugin/Riftbound/Service/GameSetup/AccelerateGrantShape.php \
    src/Plugin/Riftbound/Service/GameSetup/AttachedChoiceShape.php \
    src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php \
    src/Plugin/Riftbound/Service/GameSetup/BorrowedAbilitiesShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ChosenReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/ContinuousGrantShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CopyTextShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DeathReplacementShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/GrantedActivationShape.php \
    src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/OptionChoiceShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundOptionalBaseCost.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGestures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundUnitState.php \
    src/Plugin/Riftbound/Service/GameSetup/UseMyAbilitiesShape.php \
    src/Plugin/Riftbound/Service/RiftboundEffectsCoverageMeasure.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionFriendlyPassiveTest.php \
    tests/Api/GameSessionOptionalCostTest.php \
    tests/Api/GameSessionShowdownTest.php \
    tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Layers/ContinuousGrantTest.php \
    tests/Plugin/Riftbound/Game/Layers/EnemyGrantWithAFloorTest.php \
    tests/Plugin/Riftbound/Game/Layers/GrantableKeywordsTest.php \
    tests/Plugin/Riftbound/Game/Layers/KeywordsResolverTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Layers/RecordingCharacteristics.php \
    tests/Plugin/Riftbound/Game/Layers/TraitLayerTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BattlefieldPassivesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/ChoiceAsAttachedCopyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/HeimerdingerBorrowedAbilitiesTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnBacklineWardenLeonaTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OgnSeerPouchAvaMundoEkkoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OptionChosenByTheOpponentTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RadianceDerivedAmountsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundRepeatScenarioTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpellOwnCostTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneSixtyToOneNinetyTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneToTwentyNineTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksSixtyToEightyFourTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/SvellsongurTextTwiceTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEightyOneToTwoHundredTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksNinetyNineToOneHundredThirteenTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest.php
```

### `478 → 479.2` devient `480 → 481.2` (k = +2, 8 numéros)

| Avant | Après |
|---|---|
| 479.2 | 481.2 |
| 479.1 | 481.1 |
| 479 | 481 |
| 478.1.c | 480.1.c |
| 478.1.b | 480.1.b |
| 478.1.a | 480.1.a |
| 478.1 | 480.1 |
| 478 | 480 |

**56 citations documentaires**, 20 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])479\.2([^0-9]|$)/\1481.2\2/g
    s/(^|[^0-9.])479\.1([^0-9]|$)/\1481.1\2/g
    s/(^|[^0-9.])479([^0-9]|$)/\1481\2/g
    s/(^|[^0-9.])478\.1\.c([^0-9]|$)/\1480.1.c\2/g
    s/(^|[^0-9.])478\.1\.b([^0-9]|$)/\1480.1.b\2/g
    s/(^|[^0-9.])478\.1\.a([^0-9]|$)/\1480.1.a\2/g
    s/(^|[^0-9.])478\.1([^0-9]|$)/\1480.1\2/g
    s/(^|[^0-9.])478([^0-9]|$)/\1480\2/g
' \
    CLAUDE.md \
    docs/PROJECT_GUIDELINES.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/Game/Effect/PlayerStat.php \
    src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php \
    src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/Game/Play/CostResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/ContinuousGrantShape.php \
    src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php \
    src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php \
    src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/XpConditionShape.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundDerivedAmountTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php
```

### `480.1 → 480.3` devient `482.1 → 482.3` (k = +2, 6 numéros)

| Avant | Après |
|---|---|
| 480.3 | 482.3 |
| 480.2 | 482.2 |
| 480.1.c | 482.1.c |
| 480.1.b | 482.1.b |
| 480.1.a | 482.1.a |
| 480.1 | 482.1 |

**43 citations documentaires**, 12 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])480\.3([^0-9]|$)/\1482.3\2/g
    s/(^|[^0-9.])480\.2([^0-9]|$)/\1482.2\2/g
    s/(^|[^0-9.])480\.1\.c([^0-9]|$)/\1482.1.c\2/g
    s/(^|[^0-9.])480\.1\.b([^0-9]|$)/\1482.1.b\2/g
    s/(^|[^0-9.])480\.1\.a([^0-9]|$)/\1482.1.a\2/g
    s/(^|[^0-9.])480\.1([^0-9]|$)/\1482.1\2/g
' \
    docs/adr/0021-schema-1-16-activeeffects.md \
    docs/adr/0023-schema-1-18-keyword-accorde.md \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Effect/EffectExecutor.php \
    src/Plugin/Riftbound/Game/Layers/ActiveEffect.php \
    src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php \
    src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php \
    src/Plugin/Riftbound/Game/Layers/LayersResolver.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php \
    tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php
```

### `482 → 486` devient `484 → 488` (k = +2, 27 numéros)

| Avant | Après |
|---|---|
| 486 | 488 |
| 485.7 | 487.7 |
| 485.6 | 487.6 |
| 485.5 | 487.5 |
| 485.4.a | 487.4.a |
| 485.4 | 487.4 |
| 485.3 | 487.3 |
| 485.2 | 487.2 |
| 485.1 | 487.1 |
| 485 | 487 |
| 484 | 486 |
| 483.8.a | 485.8.a |
| 483.8 | 485.8 |
| 483.7 | 485.7 |
| 483.6 | 485.6 |
| 483.5 | 485.5 |
| 483.4.b | 485.4.b |
| 483.4.a | 485.4.a |
| 483.4 | 485.4 |
| 483.3.a | 485.3.a |
| 483.3 | 485.3 |
| 483.2.b | 485.2.b |
| 483.2.a | 485.2.a |
| 483.2 | 485.2 |
| 483.1 | 485.1 |
| 483 | 485 |
| 482 | 484 |

**223 citations documentaires**, 97 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])486([^0-9]|$)/\1488\2/g
    s/(^|[^0-9.])485\.7([^0-9]|$)/\1487.7\2/g
    s/(^|[^0-9.])485\.6([^0-9]|$)/\1487.6\2/g
    s/(^|[^0-9.])485\.5([^0-9]|$)/\1487.5\2/g
    s/(^|[^0-9.])485\.4\.a([^0-9]|$)/\1487.4.a\2/g
    s/(^|[^0-9.])485\.4([^0-9]|$)/\1487.4\2/g
    s/(^|[^0-9.])485\.3([^0-9]|$)/\1487.3\2/g
    s/(^|[^0-9.])485\.2([^0-9]|$)/\1487.2\2/g
    s/(^|[^0-9.])485\.1([^0-9]|$)/\1487.1\2/g
    s/(^|[^0-9.])485([^0-9]|$)/\1487\2/g
    s/(^|[^0-9.])484([^0-9]|$)/\1486\2/g
    s/(^|[^0-9.])483\.8\.a([^0-9]|$)/\1485.8.a\2/g
    s/(^|[^0-9.])483\.8([^0-9]|$)/\1485.8\2/g
    s/(^|[^0-9.])483\.7([^0-9]|$)/\1485.7\2/g
    s/(^|[^0-9.])483\.6([^0-9]|$)/\1485.6\2/g
    s/(^|[^0-9.])483\.5([^0-9]|$)/\1485.5\2/g
    s/(^|[^0-9.])483\.4\.b([^0-9]|$)/\1485.4.b\2/g
    s/(^|[^0-9.])483\.4\.a([^0-9]|$)/\1485.4.a\2/g
    s/(^|[^0-9.])483\.4([^0-9]|$)/\1485.4\2/g
    s/(^|[^0-9.])483\.3\.a([^0-9]|$)/\1485.3.a\2/g
    s/(^|[^0-9.])483\.3([^0-9]|$)/\1485.3\2/g
    s/(^|[^0-9.])483\.2\.b([^0-9]|$)/\1485.2.b\2/g
    s/(^|[^0-9.])483\.2\.a([^0-9]|$)/\1485.2.a\2/g
    s/(^|[^0-9.])483\.2([^0-9]|$)/\1485.2\2/g
    s/(^|[^0-9.])483\.1([^0-9]|$)/\1485.1\2/g
    s/(^|[^0-9.])483([^0-9]|$)/\1485\2/g
    s/(^|[^0-9.])482([^0-9]|$)/\1484\2/g
' \
    docs/adr/0041-l-ordre-d-affichage-des-battlefields.md \
    docs/adr/0084-schema-1-61-la-file-des-tours.md \
    docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/database.md \
    src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md \
    src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md \
    src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md \
    src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md \
    src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md \
    src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/.agent/plateau.md \
    src/Plugin/Riftbound/Command/RiftboundCrossMulliganCommand.php \
    src/Plugin/Riftbound/Command/RiftboundMeasureMulliganCommand.php \
    src/Plugin/Riftbound/Game/Action/BurnOut.php \
    src/Plugin/Riftbound/Game/Action/StandardMove.php \
    src/Plugin/Riftbound/Game/Battlefield.php \
    src/Plugin/Riftbound/Game/Boardgame.php \
    src/Plugin/Riftbound/Game/Chain/ChainProcess.php \
    src/Plugin/Riftbound/Game/Decision/Mulligan/MulliganCriterion.php \
    src/Plugin/Riftbound/Game/Decision/Mulligan/MulliganView.php \
    src/Plugin/Riftbound/Game/Decision/Mulligan/UnplayableFirstTurnPolicy.php \
    src/Plugin/Riftbound/Game/Decision/Playbook/PlaybookEntry.php \
    src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownView.php \
    src/Plugin/Riftbound/Game/Effect/Condition/CountsCompare.php \
    src/Plugin/Riftbound/Game/Effect/Condition/OpponentControlsABattlefield.php \
    src/Plugin/Riftbound/Game/Effect/EffectStep.php \
    src/Plugin/Riftbound/Game/Effect/ModeQuestion.php \
    src/Plugin/Riftbound/Game/GameMode.php \
    src/Plugin/Riftbound/Game/Layers/VictoryScore.php \
    src/Plugin/Riftbound/Game/Play/TargetRequirement.php \
    src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php \
    src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php \
    src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php \
    src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php \
    src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckComposition.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckCompositionBuilder.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundSideboardSubstitution.php \
    src/Plugin/Riftbound/Service/DeckImport/RiftboundDeckListParser.php \
    src/Plugin/Riftbound/Service/GameSetup/EntryStateShape.php \
    src/Plugin/Riftbound/Service/GameSetup/MulliganViewFactory.php \
    src/Plugin/Riftbound/Service/GameSetup/OptionChoiceShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundModeChoice.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundSetupResult.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php \
    src/Plugin/Riftbound/Service/GameSetup/ShowdownViewFactory.php \
    src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php \
    src/Plugin/Riftbound/Service/Playbook/RiftboundDeckChains.php \
    src/Plugin/Riftbound/Service/RiftboundDeckLegality.php \
    src/Plugin/Riftbound/Service/Simulation/CounterfactualTally.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganCounterfactualRunner.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganMeasurement.php \
    src/Plugin/Riftbound/Service/Simulation/MulliganMeasurementRunner.php \
    src/Plugin/Riftbound/Service/Simulation/ProjectedPlayability.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/KPI_INDEX.md \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/deck-analyse/classification.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-board.md \
    src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md \
    src/Plugin/Riftbound/document/deck-analyse/roadmap.md \
    src/Plugin/Riftbound/document/deck-analyse/verification.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionControllerTest.php \
    tests/Api/GameSessionCpuPlaysTest.php \
    tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php \
    tests/Plugin/Riftbound/Game/Decision/Mulligan/ChainDistanceCriterionTest.php \
    tests/Plugin/Riftbound/Game/Decision/Mulligan/MulliganPolicyTest.php \
    tests/Plugin/Riftbound/Game/Effect/Condition/StatComparisonPredicatesTest.php \
    tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php \
    tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php \
    tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php \
    tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfilerTest.php \
    tests/Plugin/Riftbound/Service/DeckImport/RiftboundDeckListParserTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/EntryStateShapeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/MulliganViewFactoryTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/OptionChosenByTheOpponentTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveGrantTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/VendettaRanksEightyTwoToNinetyEightTest.php \
    tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php \
    tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php \
    tests/Plugin/Riftbound/Service/Simulation/MulliganCounterfactualRunnerTest.php \
    tests/Plugin/Riftbound/Service/Simulation/MulliganMeasurementRunnerTest.php
```

### `486.1 → 486.4.a` devient `487.1 → 487.4.a` (k = +1, 5 numéros)

| Avant | Après |
|---|---|
| 486.4.a | 487.4.a |
| 486.4 | 487.4 |
| 486.3 | 487.3 |
| 486.2 | 487.2 |
| 486.1 | 487.1 |

**3 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])486\.4\.a([^0-9]|$)/\1487.4.a\2/g
    s/(^|[^0-9.])486\.4([^0-9]|$)/\1487.4\2/g
    s/(^|[^0-9.])486\.3([^0-9]|$)/\1487.3\2/g
    s/(^|[^0-9.])486\.2([^0-9]|$)/\1487.2\2/g
    s/(^|[^0-9.])486\.1([^0-9]|$)/\1487.1\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/boardgame.md
```

### `486.5 → 486.6.a.2` devient `488.5 → 488.6.a.2` (k = +2, 6 numéros)

| Avant | Après |
|---|---|
| 486.6.a.2 | 488.6.a.2 |
| 486.6.a.1 | 488.6.a.1 |
| 486.6.a | 488.6.a |
| 486.6 | 488.6 |
| 486.5.a | 488.5.a |
| 486.5 | 488.5 |

**4 citations documentaires**, 3 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])486\.6\.a\.2([^0-9]|$)/\1488.6.a.2\2/g
    s/(^|[^0-9.])486\.6\.a\.1([^0-9]|$)/\1488.6.a.1\2/g
    s/(^|[^0-9.])486\.6\.a([^0-9]|$)/\1488.6.a\2/g
    s/(^|[^0-9.])486\.6([^0-9]|$)/\1488.6\2/g
    s/(^|[^0-9.])486\.5\.a([^0-9]|$)/\1488.5.a\2/g
    s/(^|[^0-9.])486\.5([^0-9]|$)/\1488.5\2/g
' \
    docs/getdesign.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/deck-analyse/limits.md
```

### `486.7 → 486.7` devient `487.7 → 487.7` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 486.7 | 487.7 |

**Aucune citation documentaire.** Rien à renommer.

### `487 → 487.2` devient `489 → 489.2` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 487.2 | 489.2 |
| 487.1 | 489.1 |
| 487 | 489 |

**15 citations documentaires**, 8 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])487\.2([^0-9]|$)/\1489.2\2/g
    s/(^|[^0-9.])487\.1([^0-9]|$)/\1489.1\2/g
    s/(^|[^0-9.])487([^0-9]|$)/\1489\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/GameMode.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php
```

### `487.4 → 487.5` devient `489.4 → 489.5` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 487.5 | 489.5 |
| 487.4.a | 489.4.a |
| 487.4 | 489.4 |

**4 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])487\.5([^0-9]|$)/\1489.5\2/g
    s/(^|[^0-9.])487\.4\.a([^0-9]|$)/\1489.4.a\2/g
    s/(^|[^0-9.])487\.4([^0-9]|$)/\1489.4\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `487.7 → 488.1` devient `489.7 → 490.1` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 488.1 | 490.1 |
| 488 | 490 |
| 487.7 | 489.7 |

**21 citations documentaires**, 8 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])488\.1([^0-9]|$)/\1490.1\2/g
    s/(^|[^0-9.])488([^0-9]|$)/\1490\2/g
    s/(^|[^0-9.])487\.7([^0-9]|$)/\1489.7\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/GameMode.php \
    src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php \
    src/Plugin/Riftbound/document/boardgame.md \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php
```

### `488.4 → 488.4` devient `489.4 → 489.4` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 488.4 | 489.4 |

**3 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])488\.4([^0-9]|$)/\1489.4\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `488.4.a → 488.5` devient `490.4.a → 490.5` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 488.5 | 490.5 |
| 488.4.b | 490.4.b |
| 488.4.a | 490.4.a |

**5 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])488\.5([^0-9]|$)/\1490.5\2/g
    s/(^|[^0-9.])488\.4\.b([^0-9]|$)/\1490.4.b\2/g
    s/(^|[^0-9.])488\.4\.a([^0-9]|$)/\1490.4.a\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `488.6 → 488.7` devient `489.6 → 489.7` (k = +1, 2 numéros)

| Avant | Après |
|---|---|
| 488.7 | 489.7 |
| 488.6 | 489.6 |

**6 citations documentaires**, 5 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])488\.7([^0-9]|$)/\1489.7\2/g
    s/(^|[^0-9.])488\.6([^0-9]|$)/\1489.6\2/g
' \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/GameMode.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php
```

### `489 → 489` devient `491 → 491` (k = +2, 1 numéros)

| Avant | Après |
|---|---|
| 489 | 491 |

**23 citations documentaires**, 6 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489([^0-9]|$)/\1491\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md \
    src/Plugin/Riftbound/Game/GameMode.php \
    src/Plugin/Riftbound/document/deck-analyse/README.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php
```

### `489.1 → 489.1` devient `490.1 → 490.1` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 489.1 | 490.1 |

**Aucune citation documentaire.** Rien à renommer.

### `489.2 → 489.3` devient `491.2 → 491.3` (k = +2, 2 numéros)

| Avant | Après |
|---|---|
| 489.3 | 491.3 |
| 489.2 | 491.2 |

**2 citations documentaires**, 1 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.3([^0-9]|$)/\1491.3\2/g
    s/(^|[^0-9.])489\.2([^0-9]|$)/\1491.2\2/g
' \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `489.4.a → 489.4.a` devient `490.4.a → 490.4.a` (k = +1, 1 numéros)

| Avant | Après |
|---|---|
| 489.4.a | 490.4.a |

**3 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.4\.a([^0-9]|$)/\1490.4.a\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `489.5 → 489.6.a.3` devient `491.5 → 491.6.a.3` (k = +2, 12 numéros)

| Avant | Après |
|---|---|
| 489.6.a.3 | 491.6.a.3 |
| 489.6.a.2 | 491.6.a.2 |
| 489.6.a.1 | 491.6.a.1 |
| 489.6.a | 491.6.a |
| 489.6 | 491.6 |
| 489.5.c.3 | 491.5.c.3 |
| 489.5.c.2 | 491.5.c.2 |
| 489.5.c.1 | 491.5.c.1 |
| 489.5.c | 491.5.c |
| 489.5.b | 491.5.b |
| 489.5.a | 491.5.a |
| 489.5 | 491.5 |

**4 citations documentaires**, 2 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.6\.a\.3([^0-9]|$)/\1491.6.a.3\2/g
    s/(^|[^0-9.])489\.6\.a\.2([^0-9]|$)/\1491.6.a.2\2/g
    s/(^|[^0-9.])489\.6\.a\.1([^0-9]|$)/\1491.6.a.1\2/g
    s/(^|[^0-9.])489\.6\.a([^0-9]|$)/\1491.6.a\2/g
    s/(^|[^0-9.])489\.6([^0-9]|$)/\1491.6\2/g
    s/(^|[^0-9.])489\.5\.c\.3([^0-9]|$)/\1491.5.c.3\2/g
    s/(^|[^0-9.])489\.5\.c\.2([^0-9]|$)/\1491.5.c.2\2/g
    s/(^|[^0-9.])489\.5\.c\.1([^0-9]|$)/\1491.5.c.1\2/g
    s/(^|[^0-9.])489\.5\.c([^0-9]|$)/\1491.5.c\2/g
    s/(^|[^0-9.])489\.5\.b([^0-9]|$)/\1491.5.b\2/g
    s/(^|[^0-9.])489\.5\.a([^0-9]|$)/\1491.5.a\2/g
    s/(^|[^0-9.])489\.5([^0-9]|$)/\1491.5\2/g
' \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md
```

### `489.8 → 489.8.a` devient `491.8 → 491.8.a` (k = +2, 2 numéros)

| Avant | Après |
|---|---|
| 489.8.a | 491.8.a |
| 489.8 | 491.8 |

**8 citations documentaires**, 1 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.8\.a([^0-9]|$)/\1491.8.a\2/g
    s/(^|[^0-9.])489\.8([^0-9]|$)/\1491.8\2/g
' \
    docs/rules-diff-2026-10-09.md
```

### `489.8.c → 489.8.f` devient `491.8.c → 491.8.f` (k = +2, 9 numéros)

| Avant | Après |
|---|---|
| 489.8.f | 491.8.f |
| 489.8.e | 491.8.e |
| 489.8.d.3 | 491.8.d.3 |
| 489.8.d.2 | 491.8.d.2 |
| 489.8.d.1 | 491.8.d.1 |
| 489.8.d | 491.8.d |
| 489.8.c.2 | 491.8.c.2 |
| 489.8.c.1 | 491.8.c.1 |
| 489.8.c | 491.8.c |

**2 citations documentaires**, 1 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.8\.f([^0-9]|$)/\1491.8.f\2/g
    s/(^|[^0-9.])489\.8\.e([^0-9]|$)/\1491.8.e\2/g
    s/(^|[^0-9.])489\.8\.d\.3([^0-9]|$)/\1491.8.d.3\2/g
    s/(^|[^0-9.])489\.8\.d\.2([^0-9]|$)/\1491.8.d.2\2/g
    s/(^|[^0-9.])489\.8\.d\.1([^0-9]|$)/\1491.8.d.1\2/g
    s/(^|[^0-9.])489\.8\.d([^0-9]|$)/\1491.8.d\2/g
    s/(^|[^0-9.])489\.8\.c\.2([^0-9]|$)/\1491.8.c.2\2/g
    s/(^|[^0-9.])489\.8\.c\.1([^0-9]|$)/\1491.8.c.1\2/g
    s/(^|[^0-9.])489\.8\.c([^0-9]|$)/\1491.8.c\2/g
' \
    docs/rules-diff-2026-10-09.md
```

### `489.8.g → 489.8.g` devient `491.8.g → 491.8.g` (k = +2, 1 numéros)

| Avant | Après |
|---|---|
| 489.8.g | 491.8.g |

**3 citations documentaires**, 1 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.8\.g([^0-9]|$)/\1491.8.g\2/g
' \
    docs/rules-diff-2026-10-09.md
```

### `489.8.g.2 → 489.8.i` devient `491.8.g.2 → 491.8.i` (k = +2, 3 numéros)

| Avant | Après |
|---|---|
| 489.8.i | 491.8.i |
| 489.8.h | 491.8.h |
| 489.8.g.2 | 491.8.g.2 |

**2 citations documentaires**, 1 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])489\.8\.i([^0-9]|$)/\1491.8.i\2/g
    s/(^|[^0-9.])489\.8\.h([^0-9]|$)/\1491.8.h\2/g
    s/(^|[^0-9.])489\.8\.g\.2([^0-9]|$)/\1491.8.g.2\2/g
' \
    docs/rules-diff-2026-10-09.md
```

### `805.1.a → 805.1.a.2` devient `805.1.b → 805.1.b.2` (k = +1, 3 numéros)

| Avant | Après |
|---|---|
| 805.1.a.2 | 805.1.b.2 |
| 805.1.a.1 | 805.1.b.1 |
| 805.1.a | 805.1.b |

**46 citations documentaires**, 21 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])805\.1\.a\.2([^0-9]|$)/\1805.1.b.2\2/g
    s/(^|[^0-9.])805\.1\.a\.1([^0-9]|$)/\1805.1.b.1\2/g
    s/(^|[^0-9.])805\.1\.a([^0-9]|$)/\1805.1.b\2/g
' \
    .agent/mesures.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md \
    src/Plugin/Riftbound/Game/Layers/GrantedPermission.php \
    src/Plugin/Riftbound/Game/Play/AdditionalCost.php \
    src/Plugin/Riftbound/Game/Play/CardCost.php \
    src/Plugin/Riftbound/Game/Play/CostResolver.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Service/GameSetup/AccelerateGrantShape.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php \
    src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Api/GameSessionAccelerateTest.php \
    tests/Plugin/Riftbound/Game/Play/BiDomainPowerTest.php \
    tests/Plugin/Riftbound/Game/Play/PlayCardTest.php \
    tests/Plugin/Riftbound/Game/RefusalCodeTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundRepeatKeywordTest.php \
    tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php
```

### `811.1.d.3 → 811.1.d.3` devient `811.1.d.5 → 811.1.d.5` (k = +2, 1 numéros)

| Avant | Après |
|---|---|
| 811.1.d.3 | 811.1.d.5 |

**11 citations documentaires**, 8 fichiers.

Le script est écrit **une fois** et appliqué à la liste de fichiers. Le répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.

```bash
sed -E -i '
    s/(^|[^0-9.])811\.1\.d\.3([^0-9]|$)/\1811.1.d.5\2/g
' \
    docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md \
    docs/rules-diff-2026-10-09.md \
    src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md \
    src/Plugin/Riftbound/Game/Chain/ChainItem.php \
    src/Plugin/Riftbound/Game/Play/PlayCard.php \
    src/Plugin/Riftbound/Game/Trigger/EventFact.php \
    src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md \
    tests/Plugin/Riftbound/Service/GameSetup/HiddenBattlefieldBoundTest.php
```

**À relire avant d'appliquer**, puis à committer à part — « *renumérotation NNN–MMM (Set X)* ». Un renommage mêlé à autre chose est un diff que personne ne peut relire.

### Les citations STRUCTURELLES du bloc — jamais par `sed`

Un numéro qui vit dans un `match`, dans un enum ou dans un dictionnaire fermé ne se renomme pas par la même main qu'un docblock : ce que le code en fait doit être relu. Elles sont donc **exclues** du script ci-dessus et listées ici, par fichier.

| Fichier | Citations | Numéros |
|---|---|---|
| `src/Plugin/Riftbound/Command/RiftboundInitGameCommand.php` | 2 | 416.1, 485.5 |
| `src/Plugin/Riftbound/Command/RiftboundMeasureGameCommand.php` | 3 | 419.3, 422.1.a, 431.2 |
| `src/Plugin/Riftbound/Game/Action/AddAbilities.php` | 12 | 204.3.b, 415.1, 416.1, 416.1.b, 429.1 |
| `src/Plugin/Riftbound/Game/Action/AddAbility.php` | 1 | 429.5 |
| `src/Plugin/Riftbound/Game/Action/Discard.php` | 2 | 422.1 |
| `src/Plugin/Riftbound/Game/Action/Hide.php` | 4 | 421.2.a, 444.1 |
| `src/Plugin/Riftbound/Game/Action/Kill.php` | 1 | 392 |
| `src/Plugin/Riftbound/Game/Action/StandardMove.php` | 1 | 446.1 |
| `src/Plugin/Riftbound/Game/Action/TurnDraw.php` | 1 | 431.3.a |
| `src/Plugin/Riftbound/Game/AwaitingKind.php` | 3 | 410.1, 422.1.a, 444 |
| `src/Plugin/Riftbound/Game/Boardgame.php` | 6 | 392, 424.1, 437.3, 460 |
| `src/Plugin/Riftbound/Game/CardInstance.php` | 3 | 439.2, 441.1.c.1 |
| `src/Plugin/Riftbound/Game/Chain/ChainItem.php` | 14 | 191.2, 388.1, 390.2, 392, 416.5.a, 419.4.a, 422.1.a, 440.1, 477.2 |
| `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` | 1 | 400 |
| `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` | 1 | 466.1.a |
| `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` | 3 | 323.13, 465, 466 |
| `src/Plugin/Riftbound/Game/Combat/CombatStep.php` | 3 | 464, 465, 466 |
| `src/Plugin/Riftbound/Game/Combat/CombatTaskId.php` | 3 | 323.13, 465, 466 |
| `src/Plugin/Riftbound/Game/Decision/Choice/BestScoreChoicePolicy.php` | 1 | 422.1.a |
| `src/Plugin/Riftbound/Game/Decision/Choice/ChoiceView.php` | 1 | 422.4 |
| `src/Plugin/Riftbound/Game/Decision/Choice/OfferedDiscard.php` | 1 | 422.1.a |
| `src/Plugin/Riftbound/Game/Decision/Location/LocationView.php` | 1 | 449.1 |
| `src/Plugin/Riftbound/Game/Decision/Location/OfferedLocation.php` | 1 | 449.1 |
| `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php` | 2 | 414.1, 464.2.c |
| `src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php` | 1 | 439.2 |
| `src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php` | 2 | 427.1, 427.5 |
| `src/Plugin/Riftbound/Game/Effect/Condition/BanishedWithTheSource.php` | 1 | 427.3 |
| `src/Plugin/Riftbound/Game/Effect/Condition/CardDiscardedThisTurn.php` | 1 | 422.1.b |
| `src/Plugin/Riftbound/Game/Effect/Condition/LimitedPlayWasMade.php` | 1 | 390.3.a |
| `src/Plugin/Riftbound/Game/Effect/Condition/OpponentIsNearVictory.php` | 1 | 469.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/PowerSpentThisTurn.php` | 1 | 444.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/ResourceSpentThisTurn.php` | 1 | 444.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php` | 1 | 417.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/SourceEmpowermentsAre.php` | 1 | 441.1.c.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php` | 1 | 464.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/SourceMovedThisTurn.php` | 2 | 420.1 |
| `src/Plugin/Riftbound/Game/Effect/Condition/SourceWasPlayedFromHand.php` | 1 | 419.1.a |
| `src/Plugin/Riftbound/Game/Effect/CopyInstruction.php` | 2 | 477.1.b |
| `src/Plugin/Riftbound/Game/Effect/CreatedToken.php` | 1 | 439.2 |
| `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php` | 5 | 390, 390.2, 390.4 |

_… et 313 fichiers de plus._

## 2. Règles dont le TEXTE change et que le code cite — une task

Le code *dépend* de ces règles : un texte qui change est peut-être un comportement qui change. Chaque ligne ouvre une tranche à tarifer, et le squelette de la task est en fin de rapport.

| Règle | Citations | Où |
|---|---|---|
| 411.1 | 69 | `src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php`:47,… |
| 340.1 | 49 | `src/Plugin/Riftbound/Game/Boardgame.php`:2795, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`:1548,… |
| 419.3 | 30 | `src/Plugin/Riftbound/Command/RiftboundMeasureGameCommand.php`:369, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`:1731,… |
| 355.9.a | 26 | `src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php`:177, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`:641,… |
| 359.3.e.6 | 24 | `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`:207,… |
| 420.1 | 23 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceMovedThisTurn.php`:39,… |
| 164.2.a | 22 | `tests/Api/GameSessionCpuPlaysTest.php`:233, `tests/Api/GameSessionPaymentTapTest.php`:147,… |
| 355.10.d | 20 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`:4078, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`:4662,… |
| 429.2 | 19 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`:339,… |
| 446.1 | 19 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`:359, `src/Plugin/Riftbound/Game/Play/PlayCard.php`:4846,… |
| 358.5 | 18 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`:5714, `src/Plugin/Riftbound/Game/Play/PlayCard.php`:5718,… |
| 206 | 17 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`:437,… |
| 164.2.b | 16 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`:335, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`:336,… |
| 355.11.b | 16 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`:1297, `src/Plugin/Riftbound/Game/Play/PlayCard.php`:4237,… |
| 328 | 15 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php`:77, `src/Plugin/Riftbound/Game/Play/PlayCard.php`:940,… |
| 142.4.b | 14 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`:242,… |
| 444.2.c | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`:114,… |
| 355.10.d.2 | 12 | `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`:353, `tests/Api/GameSessionCounterTest.php`:134,… |
| 355.9.a.2 | 12 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`:631, `src/Plugin/Riftbound/Game/Trigger/EventFact.php`:211,… |
| 206.1 | 11 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`:228, `tests/Plugin/Riftbound/Game/Trigger/EventFactsTest.php`:101,… |
| 381 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`:6757, `src/Plugin/Riftbound/Game/Play/PlayCard.php`:6758,… |
| 388.1 | 11 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`:454, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`:1464,… |
| 337.4 | 10 | `tests/Api/GameSessionCounterTest.php`:122, `tests/Api/GameSessionPlayCardTest.php`:445,… |
| 419.3.c | 10 | `src/Plugin/Riftbound/Game/Effect/InertInstruction.php`:47, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`:1984,… |
| 315.3.b | 9 | `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`:38, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`:104,… |
| 444.2.a | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`:243,… |
| 477.1.b | 9 | `src/Plugin/Riftbound/Game/Effect/CopyInstruction.php`:42, `src/Plugin/Riftbound/Game/Effect/CopyInstruction.php`:48,… |
| 429.2.a | 8 | `tests/Api/GameSessionPlayCardTest.php`:409, `tests/Api/GameSessionReactionTapsTest.php`:93,… |
| 190.3.a.1 | 7 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`:244,… |
| 312.1 | 7 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`:215, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`:218,… |
| 323.5 | 7 | `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectHasLethalDamage.php`:51,… |
| 348.2 | 7 | `src/Plugin/Riftbound/Game/Combat/CombatTaskId.php`:63, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`:957,… |
| 472 | 7 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`:320,… |
| 753 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`:3352,… |
| 829.1.b | 7 | `tests/Api/GameSessionFlowTest.php`:101, `tests/Plugin/Riftbound/Ast/VendettaKeywordAbilityTest.php`:174,… |
| 164.2.b.1 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`:179,… |
| 359.3.e.11 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/DivineJudgmentAndCataclysmicDuelTest.php`:122,… |
| 312.1.b | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`:5751, `tests/Api/GameSessionPlayCardTest.php`:489,… |
| 355.9.a.1 | 5 | `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`:338,… |
| 422.4 | 5 | `src/Plugin/Riftbound/Game/Decision/Choice/ChoiceView.php`:58, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`:826,… |

_… et 80 règles de plus._

## 3. Citations HISTORIQUES — une note datée, le texte ne bouge pas

Une task fermée cite la règle **telle qu'elle était** ; la réécrire effacerait ce qu'elle avait mesuré. La note se pose en tête du fichier :

`docs/tasks/README.md` — 1 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 429.2. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-01-vocabulaire-et-contrats.md` — 1 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 408. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-02-chain-priority-focus.md` — 21 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 313.5, 328, 340.1, 359.3.e.12, 383.2.c.1, 400.2, 419.3, 422.1.a, 428.1.a.1, 429.2…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-03-process-of-play-et-couts.md` — 13 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.a, 164.2.b, 317.1.a, 410.1, 416.1.b, 429.2, 429.2.b, 444. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-04-effets-et-triggers.md` — 11 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 383.2.c.1, 408, 419.1, 422.1.a, 444, 469.2, 811.1.d, 811.6. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-05-cleanup.md` — 32 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 142.4, 142.4.b, 317.1.a, 323.1, 323.14, 323.4, 323.5, 323.6, 323.7, 428.1.a.1…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-06-move-combat-showdown.md` — 116 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 190.3.a.1, 313.5, 323.10, 323.11, 323.11.a, 323.12, 323.13, 323.14, 323.5, 323.6…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-07-decisions-et-orchestration.md` — 12 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 323.12, 323.13, 323.9, 410.1, 416.5, 444, 469.1, 469.2. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-100-les-droits-retires-seconde-moitie.md` — 12 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 359.3.e.6, 415, 415.1.b, 423.1.b, 425.1, 465, 465.2.a, 465.2.b. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-101-les-nombres-derives.md` — 14 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 359.3.e.6, 422.1.a, 476, 477.3, 477.3.a, 477.3.b, 754. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` — 41 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 402.3, 416.3, 416.5, 416.6, 422.5, 429.2, 441, 441.2.a, 442, 442.1…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-103-filtrer-les-cartes-par-deck.md` — 3 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 103.1.b, 168. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-104-les-poches-flechees-du-rune-pool.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 340.1, 429.1, 429.2, 444, 444.2.c. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-105-le-determinant-dune-cible-dans-chainlink.md` — 2 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 378. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` — 11 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 402.2, 402.3, 403, 444. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-107-qui-channel-et-dans-quel-etat.md` — 32 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 355.9.a, 411.1, 414.1, 430, 430.1, 430.2, 430.2.a, 430.3, 440.4, 485.7. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md` — 1 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 109. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-11-ux-plateau-v1.md` — 9 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 142.4.b, 415.1.a, 426, 434.1.b, 434.1.b.1, 441.1.a, 444, 477.3. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md` — 1 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 109. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-111-legion.md` — 7 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 419.4.a, 425, 429.2. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-112-le-power-universel.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 109, 428, 429, 429.2, 439, 444.2.c. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-113-le-tag-dune-population-de-passive.md` — 3 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 434.1.b, 476. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` — 35 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 390, 390.3, 402.3, 416.3, 416.6, 422, 422.1, 422.1.a, 422.4, 422.5…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 190.3.a.1, 347.1.b, 449.1, 464.2.c. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-116-le-instead-a-condition.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 429, 429.2, 441, 476, 477.3, 477.3.b. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-117-le-cout-optionnel-qui-designe.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 359.3.e.6, 390.4, 402.3, 428. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md` — 7 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 419.1.a, 419.3, 476, 477.3. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` — 27 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 355.10.d, 417, 419.4.a, 432, 432.1, 432.1.a, 432.2, 449.1, 476, 477.3…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-12-ux-chaine-reactions.md` — 9 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 340.1, 410.1, 429.2, 444, 811.6. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-120-le-replacement-would-die-instead.md` — 36 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 323.5, 390, 390.3, 414, 418, 419.3, 428, 428.1.a, 428.1.a.1, 428.1.a.2…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-121-la-source-des-degats.md` — 8 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 206, 323.5, 355.9.a.2, 417, 417.1.b, 465.2. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-122-trois-formes-de-passive.md` — 5 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 423.1.a, 469.1, 469.2. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-123-un-token-sans-carte-de-corpus.md` — 10 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 438, 439.2, 439.4, 477. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-124-la-pile-de-continuations.md` — 37 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 323.1, 323.5, 340.1, 390.2, 416, 419.3, 419.3.b, 422.1.a, 465.2, 466.1…. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-125-un-move-optionnel.md` — 8 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 359.3.e.6, 439.2.b.1, 446.1, 449.1, 464, 464.2.c. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-126-un-cout-optionnel-composite.md` — 6 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 355.10.d, 414.4, 455, 485.4. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` — 24 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 164.2.b, 411.1, 419.3, 422, 422.1, 422.1.a, 422.5, 424, 435. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-128-les-plateaux-pre-montes-perimes.md` — 3 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 423, 448, 477.3.b. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md` — 13 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 355.9.a, 411.1, 413, 416.5, 422.1, 424.4.a, 436.1, 455, 458, 472. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

`docs/tasks/task-13-ux-combat-showdown-v15.md` — 1 citations :

```markdown
> ⚠️ **Numéros renumérotés le 2026-10-09 (Set « RUP5 »)** : 323.12. Les numéros ci-dessous sont ceux de la révision `2026-07-16`.
```

## 4. Règles RETIRÉES et encore citées

Une règle qui disparaît laisse ses citations pointer sur rien. C'est le seul cas où `cite-rulebook.py --check` rougira tout seul au prochain passage.

| Règle | Citations | S | D | H | Où |
|---|---|---|---|---|---|
| 422.1.a | 475 | 53 | 306 | 116 | `docs/adr/0020-schema-1-15-suspended.md`, `docs/adr/0025-schema-1-23-stage-de-la-suspension.md`,… |
| 477.2 | 222 | 15 | 164 | 43 | `docs/adr/0023-schema-1-18-keyword-accorde.md`, `docs/adr/0033-schema-1-20-ganking-accorde.md`,… |
| 444.2.c | 170 | 14 | 113 | 43 | `docs/adr/0050-schema-1-37-le-cout-en-resolution.md`, `docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md`,… |
| 390.2 | 165 | 20 | 93 | 52 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/adr/0051-schema-1-38-les-capacites-retardees.md`,… |
| 477.3 | 159 | 11 | 104 | 44 | `.agent/mesures.md`, `docs/adr/0021-schema-1-16-activeeffects.md`, `docs/adr/0022-schema-1-17-buffed.md` |
| 416.6 | 154 | 23 | 107 | 24 | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md`,… |
| 402.3 | 149 | 17 | 82 | 50 | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md`,… |
| 477.3.b | 146 | 10 | 85 | 51 | `CLAUDE.md`, `docs/PROJECT_GUIDELINES.md`, `docs/adr/0021-schema-1-16-activeeffects.md` |
| 469.1 | 142 | 10 | 96 | 36 | `.agent/mesures.md`, `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md`,… |
| 390.4 | 117 | 15 | 75 | 27 | `docs/adr/0051-schema-1-38-les-capacites-retardees.md`, `docs/adr/0054-schema-1-39-un-chain-item-sans-source.md`,… |
| 419.4.a | 105 | 10 | 64 | 31 | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 477.2.a | 105 | 14 | 64 | 27 | `docs/adr/0055-schema-1-40-le-deflect-accorde.md`, `docs/adr/0083-schema-1-60-les-capacites-empruntees.md`,… |
| 424.3.a | 98 | 6 | 75 | 17 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 419.3.c | 95 | 10 | 73 | 12 | `docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md`, `docs/rules-diff-2026-10-09.md`,… |
| 413.1 | 92 | 17 | 63 | 12 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-137-a-player-et-your-second-card.md`,… |
| 422.5 | 92 | 16 | 62 | 14 | `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/rules-diff-2026-10-09.md`,… |
| 464.2.c.3 | 92 | 10 | 60 | 22 | `docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md`,… |
| 477.1.b | 88 | 9 | 59 | 20 | `docs/adr/0082-schema-1-59-la-couche-trait.md`,… |
| 204.3.b | 87 | 19 | 50 | 18 | `docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md`,… |
| 464.2.c | 84 | 9 | 56 | 19 | `.agent/ai.md`, `docs/adr/0040-le-grain-d-un-refus-est-l-action.md`, `docs/rules-diff-2026-10-09.md` |
| 390.3 | 80 | 1 | 56 | 23 | `docs/adr/0051-schema-1-38-les-capacites-retardees.md`, `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md`,… |
| 410.1 | 77 | 14 | 50 | 13 | `docs/adr/0044-le-defaut-de-main-phase-active.md`, `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 387.1 | 76 | 2 | 46 | 28 | `docs/adr/0120-schema-1-84-la-liaison-de-pas.md`, `docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md`,… |
| 469.2 | 76 | 6 | 55 | 15 | `docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md`,… |
| 416.5 | 72 | 6 | 44 | 22 | `docs/PROJECT_GUIDELINES.md`, `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md`, `docs/rules-diff-2026-10-09.md` |
| 465.2.c.4 | 64 | 5 | 46 | 13 | `docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md`, `docs/rules-diff-2026-10-09.md`,… |
| 441.1.c.1 | 62 | 7 | 47 | 8 | `docs/adr/0028-schema-1-26-empowered.md`, `docs/adr/0081-schema-1-58-plusieurs-buffs.md`,… |
| 419.4.b | 59 | 6 | 33 | 20 | `docs/rules-diff-2026-10-09.md`,… |
| 424.4.a | 58 | 4 | 47 | 7 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md`,… |
| 390.5 | 54 | 6 | 35 | 13 | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md`,… |
| 419.3.b | 54 | 3 | 39 | 12 | `docs/adr/0070-schema-1-49-la-pile-de-continuations.md`, `docs/rules-diff-2026-10-09.md`,… |
| 428.1.a | 53 | 6 | 41 | 6 | `docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md`, `docs/rules-diff-2026-10-09.md`,… |
| 439.2.b.1 | 52 | 5 | 35 | 12 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-125-un-move-optionnel.md`,… |
| 464.2.c.1 | 52 | 7 | 33 | 12 | `docs/adr/0017-schema-1-12-units-et-contestedby.md`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 416.5.a | 51 | 13 | 26 | 12 | `docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/rules-diff-2026-10-09.md`,… |
| 428.1.a.1 | 47 | 4 | 34 | 9 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-05-cleanup.md` |
| 423.1.a.1 | 44 | 7 | 31 | 6 | `docs/adr/0045-schema-1-33-stunned.md`, `docs/rules-diff-2026-10-09.md`,… |
| 466.3 | 44 | 2 | 24 | 18 | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 387.1.b | 43 | 5 | 26 | 12 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`,… |
| 477.1.a | 43 | 5 | 33 | 5 | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md`,… |

_… et 288 règles de plus._

## 5. La task d'accompagnement du Set — squelette

Elle **n'est pas écrite dans `docs/tasks/`** : une task se crée quand on décide de la faire, et un fichier posé par un script serait une task que personne n'a cadrée. À coller dans `docs/tasks/task-NN-set-<nom>.md` une fois le rapport lu.

```markdown
# Task NN — accompagner le Set « RUP5 »

**Cadrée le 2026-10-09.** Produite par `make rules-impact` : une ligne par règle que la révision déplace et que le code CITE de façon structurelle, plus une par règle nouvelle. **Le rapport ne tarife rien** — il garantit que rien ne manque.

## Le fait

| Ancien | `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` — révision `2026-07-16` |
|---|---|
| Nouveau | `var/rules-convert/rup5.md` — révision `2026-10-09` |

## Une ligne = une règle = une tranche à tarifer

| Règle | Citations structurelles | Fichiers |
|---|---|---|
| 117.3 | 3 | `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`,… |
| 142.4.b | 14 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 142.4.c | 2 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php` |
| 143.2.b | 1 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php` |
| 143.2.b.1 | 1 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php` |
| 149.3 | 3 | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`,… |
| 158.2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php` |
| 164.2.a | 22 | `tests/Api/GameSessionCpuPlaysTest.php`, `tests/Api/GameSessionPaymentTapTest.php`,… |
| 164.2.b | 16 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`,… |
| 164.2.b.1 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`, `tests/Api/GameSessionRecycleTest.php`,… |
| 168 | 1 | `src/Plugin/Riftbound/Query/Kpi/RiftboundKpiCatalog.php` |
| 190.3.a.1 | 7 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 194.1.d | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 194.3.a | 2 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldPassivesTest.php`,… |
| 204.2.a | 2 | `tests/Plugin/Riftbound/Service/GameSetup/DesignatingAdditionalCostTest.php`,… |
| 206 | 17 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`,… |
| 206.1 | 11 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`, `tests/Plugin/Riftbound/Game/Trigger/EventFactsTest.php`,… |
| 312.1 | 7 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 312.1.a | 1 | `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.1.b | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionPlayCardTest.php`,… |
| 313.5 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 315.1.b | 4 | `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 315.2.b.2 | 1 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php` |
| 315.3.b | 9 | `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 316.5.a | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`,… |
| 317.1.a | 2 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 323.1 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.4 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.5 | 7 | `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectHasLethalDamage.php`,… |
| 323.7 | 3 | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`,… |
| 323.8 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 323.9 | 1 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 328 | 15 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 330.2 | 3 | `tests/Api/GameSessionPlayCardTest.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 337.3 | 3 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 337.4 | 10 | `tests/Api/GameSessionCounterTest.php`, `tests/Api/GameSessionPlayCardTest.php`,… |
| 340.1 | 49 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 347.1.b | 1 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 347.2.b | 1 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 348 | 2 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 348.1 | 2 | `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 348.2 | 7 | `src/Plugin/Riftbound/Game/Combat/CombatTaskId.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 348.2.a | 2 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 348.2.a.1 | 4 | `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 351.2 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 355.1.a | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredEighteenToHundredFortyTwoTest.php` |
| 355.10.d | 20 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 355.10.d.2 | 12 | `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`, `tests/Api/GameSessionCounterTest.php`,… |
| 355.11.b | 16 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.g | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SplitDamageTest.php` |
| 355.7 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 355.9.a | 26 | `src/Plugin/Riftbound/Game/Effect/Condition/BoardPopulation.php`,… |
| 355.9.a.1 | 5 | `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`,… |
| 355.9.a.2 | 12 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Game/Trigger/EventFact.php`,… |
| 355.9.a.4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksThirtySixToFiftyNineTest.php` |
| 356.4.c.1 | 1 | `src/Plugin/Riftbound/Game/Play/CostResolver.php` |
| 357.1.a | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundDiscretionaryAction.php`, `tests/Api/GameSessionBiDomainPowerTest.php` |
| 358.5 | 18 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php`,… |
| 359.3.e.11 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/DivineJudgmentAndCataclysmicDuelTest.php`,… |
| 359.3.e.14.a | 4 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.14.b | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 359.3.e.6 | 24 | `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`,… |
| 359.3.e.9.a | 2 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 359.3.f.2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php` |
| 359.3.f.2.a | 4 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 381 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 383.2.c.1 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/DiscardedIntoTheTrashTest.php` |
| 383.4.d.2.b | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredSixtyFourToHundredSeventySevenTest.php` |
| 388.1 | 11 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Effect/EffectAddress.php`,… |
| 411.1 | 69 | `src/Plugin/Riftbound/Game/Effect/EachSeatKeepsInstruction.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 419.3 | 30 | `src/Plugin/Riftbound/Command/RiftboundMeasureGameCommand.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 419.3.b | 3 | `tests/Plugin/Riftbound/Service/GameSetup/KaisaPlaysASpellFromTheTrashTest.php`,… |
| 419.3.c | 10 | `src/Plugin/Riftbound/Game/Effect/InertInstruction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 420.1 | 23 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceMovedThisTurn.php`,… |
| 422.4 | 5 | `src/Plugin/Riftbound/Game/Decision/Choice/ChoiceView.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 423.1.b | 3 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 429.2 | 19 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 429.2.a | 8 | `tests/Api/GameSessionPlayCardTest.php`, `tests/Api/GameSessionReactionTapsTest.php`,… |
| 429.3.a | 1 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 437.2 | 2 | `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php` |
| 437.2.a | 1 | `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php` |
| 439.3 | 1 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 440.4 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php` |
| 444.2 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundResolutionCost.php`,… |
| 444.2.a | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`,… |
| 444.2.c | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`,… |
| 446.1 | 19 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 463 | 1 | `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php` |
| 467 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 468 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` |
| 468.1 | 4 | `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`,… |
| 472 | 7 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 476 | 4 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 476.3 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/MightyNonRecruitAndSpentBuffsTest.php` |
| 477.1 | 1 | `src/Plugin/Riftbound/Game/Layers/EffectLayer.php` |
| 477.1.a | 5 | `src/Plugin/Riftbound/Game/Effect/GainTagInstruction.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`,… |
| 477.1.a.1 | 3 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `tests/Plugin/Riftbound/Game/Layers/TraitLayerTest.php`,… |
| 477.1.b | 9 | `src/Plugin/Riftbound/Game/Effect/CopyInstruction.php`, `src/Plugin/Riftbound/Game/Effect/NamedCopyInstruction.php`,… |
| 477.1.b.1.a | 3 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php` |
| 477.1.b.1.b | 2 | `tests/Plugin/Riftbound/Service/GameSetup/SvellsongurTextTwiceTest.php`,… |
| 753 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 753.2 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/MysticReversalNewChoicesTest.php`,… |
| 763.1 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/NamingStageTest.php` |
| 805.1 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 805.1.a | 5 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php`,… |
| 805.1.a.1 | 3 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Game/Play/BiDomainPowerTest.php`,… |
| 807.1.d.1 | 3 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `tests/Plugin/Riftbound/Game/Cleanup/BecameMightyTest.php` |
| 811.1.d.1 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 811.1.d.1.a | 1 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php` |
| 811.1.d.2 | 3 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`,… |
| 811.1.d.2.a | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php` |
| 811.1.d.3 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/HiddenBattlefieldBoundTest.php` |
| 811.6 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 827.1.b | 1 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 827.1.b.1 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 829.1.b | 7 | `tests/Api/GameSessionFlowTest.php`, `tests/Plugin/Riftbound/Ast/VendettaKeywordAbilityTest.php`,… |
| 829.1.b.1 | 4 | `tests/Api/GameSessionFlowTest.php`, `tests/Plugin/Riftbound/Game/Action/CounterTest.php`,… |
| 829.1.c | 1 | `src/Plugin/Riftbound/Service/GameSetup/FlowShape.php` |
| 829.1.c.1 | 4 | `tests/Api/GameSessionFlowTest.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`,… |
| 829.1.c.2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/FlowShapeTest.php` |

## Les règles NOUVELLES

Une règle ajoutée est une task, tarifée par `riftbound:effects:coverage` comme les précédentes : elle n'a aucune citation à corriger, elle a un comportement à écrire — ou à écarter nommément.

| Règle | À faire |
|---|---|
| 103.2.b.3 | à tarifer |
| 103.2.b.4 | à tarifer |
| 103.2.b.5 | à tarifer |
| 103.2.b.6 | à tarifer |
| 103.3.a.2 | à tarifer |
| 103.3.a.3 | à tarifer |
| 103.3.b.1 | à tarifer |
| 103.3.b.2 | à tarifer |
| 103.3.c | à tarifer |
| 103.3.d | à tarifer |
| 103.3.d.1 | à tarifer |
| 103.3.d.2 | à tarifer |
| 103.3.d.3 | à tarifer |
| 103.3.e | à tarifer |
| 103.4.a.1 | à tarifer |
| 103.5 | à tarifer |
| 103.5.a | à tarifer |
| 103.5.b | à tarifer |
| 103.5.c | à tarifer |
| 108.4.e | à tarifer |
| 133.3.a | à tarifer |
| 135.2.b.5.b | à tarifer |
| 135.2.b.7 | à tarifer |
| 143.2.a.1 | à tarifer |
| 143.2.c | à tarifer |
| 143.2.c.1 | à tarifer |
| 143.5 | à tarifer |
| 143.5.a | à tarifer |
| 143.5.b | à tarifer |
| 187.12 | à tarifer |
| 190.3.a.2 | à tarifer |
| 191.5 | à tarifer |
| 191.5.a | à tarifer |
| 191.5.a.1 | à tarifer |
| 191.5.a.2 | à tarifer |
| 191.5.b | à tarifer |
| 191.5.c | à tarifer |
| 191.5.d | à tarifer |
| 191.5.e | à tarifer |
| 204.1.c | à tarifer |
| 323.10.a | à tarifer |
| 323.6.a | à tarifer |
| 323.7.a | à tarifer |
| 355.10.g | à tarifer |
| 355.11.b.1 | à tarifer |
| 355.17.a | à tarifer |
| 355.17.b | à tarifer |
| 355.18 | à tarifer |
| 356.4.c.2 | à tarifer |
| 356.4.g | à tarifer |
| 358.3.b | à tarifer |
| 359.3.e.2.a | à tarifer |
| 370.1.c.1 | à tarifer |
| 378.1 | à tarifer |
| 378.2 | à tarifer |
| 381.1 | à tarifer |
| 381.2 | à tarifer |
| 381.3 | à tarifer |
| 383.2.c.3 | à tarifer |
| 383.2.c.3.a | à tarifer |
| 383.2.c.3.b | à tarifer |
| 383.4.g.2 | à tarifer |
| 386.1 | à tarifer |
| 386.2 | à tarifer |
| 386.2.a | à tarifer |
| 386.2.b | à tarifer |
| 386.3 | à tarifer |
| 386.3.a | à tarifer |
| 388.1.a | à tarifer |
| 388.1.b | à tarifer |
| 388.3 | à tarifer |
| 388.4 | à tarifer |
| 389.1 | à tarifer |
| 389.2 | à tarifer |
| 391.1 | à tarifer |
| 391.2 | à tarifer |
| 391.3 | à tarifer |
| 391.3.a | à tarifer |
| 391.4 | à tarifer |
| 391.5 | à tarifer |
| 391.5.a | à tarifer |
| 391.5.b | à tarifer |
| 391.5.c | à tarifer |
| 391.5.c.1 | à tarifer |
| 391.5.c.2 | à tarifer |
| 395.1 | à tarifer |
| 403.4 | à tarifer |
| 403.4.a | à tarifer |
| 403.4.b | à tarifer |
| 404.1.a | à tarifer |
| 404.1.b | à tarifer |
| 404.1.b.1 | à tarifer |
| 404.3 | à tarifer |
| 405.2.a | à tarifer |
| 407.1 | à tarifer |
| 407.2 | à tarifer |
| 407.3 | à tarifer |
| 407.4 | à tarifer |
| 407.5 | à tarifer |
| 411.1.a | à tarifer |
| 411.1.b | à tarifer |
| 411.1.b.1 | à tarifer |
| 411.1.b.2 | à tarifer |
| 411.1.b.3 | à tarifer |
| 411.2.a | à tarifer |
| 411.2.b | à tarifer |
| 412.1 | à tarifer |
| 412.2 | à tarifer |
| 412.3 | à tarifer |
| 412.4 | à tarifer |
| 412.5 | à tarifer |
| 412.5.a | à tarifer |
| 412.6 | à tarifer |
| 412.6.a | à tarifer |
| 414.2.a | à tarifer |
| 414.2.b | à tarifer |
| 414.4.a | à tarifer |
| 414.4.b | à tarifer |
| 414.4.c | à tarifer |
| 415.4 | à tarifer |
| 415.5 | à tarifer |
| 416.3.a | à tarifer |
| 416.3.b | à tarifer |
| 417.2.a | à tarifer |
| 417.5.a | à tarifer |
| 418.1.b | à tarifer |
| 418.1.c | à tarifer |
| 418.1.d | à tarifer |
| 418.1.e | à tarifer |
| 418.1.e.1 | à tarifer |
| 418.4 | à tarifer |
| 418.5 | à tarifer |
| 418.6 | à tarifer |
| 418.6.a | à tarifer |
| 418.6.b | à tarifer |
| 418.6.b.1 | à tarifer |
| 418.6.b.2 | à tarifer |
| 418.6.b.2.a | à tarifer |
| 418.6.b.3 | à tarifer |
| 418.6.b.4 | à tarifer |
| 418.6.c | à tarifer |
| 418.6.c.1 | à tarifer |
| 418.7 | à tarifer |
| 418.8 | à tarifer |
| 420.1.a | à tarifer |
| 420.3.b.1 | à tarifer |
| 420.3.b.2 | à tarifer |
| 420.3.c | à tarifer |
| 420.4 | à tarifer |
| 420.4.a | à tarifer |
| 420.4.a.1 | à tarifer |
| 420.4.b | à tarifer |
| 420.5 | à tarifer |
| 421.2.b | à tarifer |
| 421.3.a | à tarifer |
| 421.3.b | à tarifer |
| 423.3 | à tarifer |
| 423.4 | à tarifer |
| 423.5 | à tarifer |
| 424.1.c | à tarifer |
| 425.1.a.2 | à tarifer |
| 425.1.a.3 | à tarifer |
| 425.2.b | à tarifer |
| 425.3.a | à tarifer |
| 425.3.a.1 | à tarifer |
| 425.4 | à tarifer |
| 425.4.a | à tarifer |
| 426.1.a.1 | à tarifer |
| 426.1.c.1 | à tarifer |
| 427.1.a | à tarifer |
| 427.1.b | à tarifer |
| 427.1.b.1 | à tarifer |
| 427.1.b.2 | à tarifer |
| 427.1.c | à tarifer |
| 428.4.a | à tarifer |
| 429.1.a | à tarifer |
| 429.1.a.1 | à tarifer |
| 429.1.a.1.a | à tarifer |
| 429.1.a.1.b | à tarifer |
| 429.1.a.2 | à tarifer |
| 429.5.a | à tarifer |
| 429.5.b | à tarifer |
| 429.5.c | à tarifer |
| 429.5.c.1 | à tarifer |
| 429.5.c.2 | à tarifer |
| 429.5.d | à tarifer |
| 429.6 | à tarifer |
| 430.2.b | à tarifer |
| 431.4.b | à tarifer |
| 432.1.b | à tarifer |
| 432.1.c | à tarifer |
| 432.1.c.1 | à tarifer |
| 432.2.b | à tarifer |
| 432.2.c | à tarifer |
| 432.2.d | à tarifer |
| 432.3 | à tarifer |
| 432.3.a | à tarifer |
| 432.3.b | à tarifer |
| 432.3.c | à tarifer |
| 432.3.c.1 | à tarifer |
| 432.4 | à tarifer |
| 432.4.a | à tarifer |
| 432.5 | à tarifer |
| 435.1.f | à tarifer |
| 435.1.g | à tarifer |
| 435.1.h | à tarifer |
| 435.1.h.1 | à tarifer |
| 435.1.h.2 | à tarifer |
| 435.1.i | à tarifer |
| 435.5 | à tarifer |
| 436.1.a.1 | à tarifer |
| 436.1.b | à tarifer |
| 436.1.b.1 | à tarifer |
| 436.1.b.2 | à tarifer |
| 436.1.c | à tarifer |
| 436.1.d | à tarifer |
| 436.1.e | à tarifer |
| 436.4.b | à tarifer |
| 437.4.a | à tarifer |
| 438.1.a.1 | à tarifer |
| 438.1.b | à tarifer |
| 438.1.b.1 | à tarifer |
| 438.1.b.1.a | à tarifer |
| 438.1.b.1.b | à tarifer |
| 438.1.b.2 | à tarifer |
| 438.3.c | à tarifer |
| 438.5.b | à tarifer |
| 439.1.a | à tarifer |
| 439.3.b | à tarifer |
| 439.3.b.1 | à tarifer |
| 439.5.a | à tarifer |
| 439.7 | à tarifer |
| 439.7.a | à tarifer |
| 439.7.b | à tarifer |
| 439.7.b.1 | à tarifer |
| 439.7.c | à tarifer |
| 440.2.b | à tarifer |
| 440.2.b.1 | à tarifer |
| 440.2.b.2 | à tarifer |
| 440.2.b.3 | à tarifer |
| 440.2.b.4 | à tarifer |
| 440.2.b.5 | à tarifer |
| 440.2.c | à tarifer |
| 440.3.b | à tarifer |
| 440.3.c | à tarifer |
| 440.4.a | à tarifer |
| 440.4.b | à tarifer |
| 440.5 | à tarifer |
| 440.6 | à tarifer |
| 440.6.a | à tarifer |
| 441.4 | à tarifer |
| 442.1.b | à tarifer |
| 442.1.c | à tarifer |
| 442.1.c.1 | à tarifer |
| 442.3 | à tarifer |
| 442.3.a | à tarifer |
| 444.1.a.1 | à tarifer |
| 444.1.a.2 | à tarifer |
| 444.1.b | à tarifer |
| 444.4 | à tarifer |
| 445.1 | à tarifer |
| 445.1.a | à tarifer |
| 445.1.b | à tarifer |
| 445.2 | à tarifer |
| 445.2.a | à tarifer |
| 445.2.b | à tarifer |
| 445.2.c | à tarifer |
| 445.3 | à tarifer |
| 445.3.a | à tarifer |
| 446.4 | à tarifer |
| 446.4.a | à tarifer |
| 448.1 | à tarifer |
| 448.2 | à tarifer |
| 448.3 | à tarifer |
| 448.3.a | à tarifer |
| 448.3.b | à tarifer |
| 448.3.c | à tarifer |
| 449.2.a | à tarifer |
| 449.2.b | à tarifer |
| 449.2.c | à tarifer |
| 451.1 | à tarifer |
| 451.2 | à tarifer |
| 458.2 | à tarifer |
| 458.3 | à tarifer |
| 459.1 | à tarifer |
| 463.1 | à tarifer |
| 463.2 | à tarifer |
| 463.3 | à tarifer |
| 464.3 | à tarifer |
| 466.2.a | à tarifer |
| 466.2.b | à tarifer |
| 466.2.c | à tarifer |
| 466.2.c.1 | à tarifer |
| 466.2.c.1.a | à tarifer |
| 466.2.c.1.b | à tarifer |
| 466.2.c.2 | à tarifer |
| 466.2.c.3 | à tarifer |
| 466.2.c.3.a | à tarifer |
| 466.2.d | à tarifer |
| 466.2.d.1 | à tarifer |
| 466.2.e | à tarifer |
| 466.2.e.1 | à tarifer |
| 466.2.f | à tarifer |
| 467.1 | à tarifer |
| 467.2 | à tarifer |
| 467.2.a | à tarifer |
| 467.2.b | à tarifer |
| 467.2.c | à tarifer |
| 467.2.c.1 | à tarifer |
| 467.2.c.1.a | à tarifer |
| 467.2.c.10 | à tarifer |
| 467.2.c.2 | à tarifer |
| 467.2.c.3 | à tarifer |
| 467.2.c.4 | à tarifer |
| 467.2.c.4.a | à tarifer |
| 467.2.c.5 | à tarifer |
| 467.2.c.6 | à tarifer |
| 467.2.c.7 | à tarifer |
| 467.2.c.8 | à tarifer |
| 467.2.c.9 | à tarifer |
| 467.2.d | à tarifer |
| 467.3 | à tarifer |
| 468.1.a | à tarifer |
| 468.1.a.1 | à tarifer |
| 468.1.a.2 | à tarifer |
| 468.2 | à tarifer |
| 468.3 | à tarifer |
| 468.3.a | à tarifer |
| 468.3.b | à tarifer |
| 468.3.c | à tarifer |
| 468.3.d | à tarifer |
| 468.3.d.1 | à tarifer |
| 468.4 | à tarifer |
| 468.5 | à tarifer |
| 468.5.a | à tarifer |
| 468.5.b | à tarifer |
| 468.5.c | à tarifer |
| 468.5.d | à tarifer |
| 468.5.e | à tarifer |
| 468.6 | à tarifer |
| 468.7 | à tarifer |
| 468.7.a | à tarifer |
| 468.7.b | à tarifer |
| 468.7.c | à tarifer |
| 470.1 | à tarifer |
| 470.2 | à tarifer |
| 470.3 | à tarifer |
| 473.1 | à tarifer |
| 473.1.a | à tarifer |
| 473.1.a.1 | à tarifer |
| 473.1.b | à tarifer |
| 473.1.b.1 | à tarifer |
| 473.2 | à tarifer |
| 473.2.a | à tarifer |
| 473.2.b | à tarifer |
| 473.2.c | à tarifer |
| 478.2 | à tarifer |
| 478.3 | à tarifer |
| 478.4 | à tarifer |
| 479.1.a | à tarifer |
| 479.1.b | à tarifer |
| 479.1.b.1 | à tarifer |
| 479.1.c | à tarifer |
| 479.1.d | à tarifer |
| 479.2.a | à tarifer |
| 479.2.b | à tarifer |
| 479.3 | à tarifer |
| 479.3.a | à tarifer |
| 479.3.b | à tarifer |
| 479.3.c | à tarifer |
| 479.4 | à tarifer |
| 479.4.a | à tarifer |
| 479.4.b | à tarifer |
| 479.4.c | à tarifer |
| 479.4.d | à tarifer |
| 479.4.e | à tarifer |
| 479.4.e.1 | à tarifer |
| 479.4.e.1.a | à tarifer |
| 479.4.e.1.b | à tarifer |
| 479.4.e.2 | à tarifer |
| 479.4.e.2.a | à tarifer |
| 479.4.e.2.b | à tarifer |
| 479.4.f | à tarifer |
| 481.1 | à tarifer |
| 481.2 | à tarifer |
| 482.1 | à tarifer |
| 482.1.a | à tarifer |
| 482.1.b | à tarifer |
| 482.1.c | à tarifer |
| 482.2 | à tarifer |
| 482.3 | à tarifer |
| 485.2.a | à tarifer |
| 485.2.b | à tarifer |
| 485.3.a | à tarifer |
| 485.4.b | à tarifer |
| 485.8 | à tarifer |
| 485.8.a | à tarifer |
| 488.5.a | à tarifer |
| 488.6.a | à tarifer |
| 488.6.a.1 | à tarifer |
| 488.6.a.2 | à tarifer |
| 490 | à tarifer |
| 490.1 | à tarifer |
| 490.3 | à tarifer |
| 490.4 | à tarifer |
| 490.4.a | à tarifer |
| 490.4.b | à tarifer |
| 490.5 | à tarifer |
| 490.6 | à tarifer |
| 490.7 | à tarifer |
| 491 | à tarifer |
| 491.1 | à tarifer |
| 491.2 | à tarifer |
| 491.3 | à tarifer |
| 491.4 | à tarifer |
| 491.4.a | à tarifer |
| 491.5 | à tarifer |
| 491.5.a | à tarifer |
| 491.5.b | à tarifer |
| 491.5.c | à tarifer |
| 491.5.c.1 | à tarifer |
| 491.5.c.2 | à tarifer |
| 491.5.c.3 | à tarifer |
| 491.6 | à tarifer |
| 491.6.a | à tarifer |
| 491.6.a.1 | à tarifer |
| 491.6.a.2 | à tarifer |
| 491.6.a.3 | à tarifer |
| 491.7 | à tarifer |
| 491.8 | à tarifer |
| 491.8.a | à tarifer |
| 491.8.b | à tarifer |
| 491.8.b.1 | à tarifer |
| 491.8.c | à tarifer |
| 491.8.c.1 | à tarifer |
| 491.8.c.2 | à tarifer |
| 491.8.d | à tarifer |
| 491.8.d.1 | à tarifer |
| 491.8.d.2 | à tarifer |
| 491.8.d.3 | à tarifer |
| 491.8.e | à tarifer |
| 491.8.f | à tarifer |
| 491.8.f.1 | à tarifer |
| 491.8.g | à tarifer |
| 491.8.g.1 | à tarifer |
| 491.8.g.2 | à tarifer |
| 491.8.h | à tarifer |
| 491.8.i | à tarifer |
| 718.6 | à tarifer |
| 718.6.a | à tarifer |
| 727.1.c.1.b | à tarifer |
| 742.1 | à tarifer |
| 753.3 | à tarifer |
| 805.1.b | à tarifer |
| 805.1.b.1 | à tarifer |
| 805.1.b.2 | à tarifer |
| 808.1.c.2 | à tarifer |
| 811.1.d.3.a | à tarifer |
| 811.1.d.4 | à tarifer |
| 811.1.d.5 | à tarifer |
| 821.1.c.2.a | à tarifer |
| 821.1.c.2.b | à tarifer |
| 827.1.c.5 | à tarifer |
| 830 | à tarifer |
| 830.1 | à tarifer |
| 830.1.a | à tarifer |
| 830.1.b | à tarifer |
| 830.1.b.1 | à tarifer |
| 830.1.b.2 | à tarifer |
| 830.1.b.3 | à tarifer |
| 830.2 | à tarifer |
| 830.3 | à tarifer |
| 831 | à tarifer |
| 831.1 | à tarifer |
| 831.1.a | à tarifer |
| 831.1.b | à tarifer |
| 831.1.c | à tarifer |
| 831.1.c.1 | à tarifer |
| 831.1.c.2 | à tarifer |
| 831.1.c.3 | à tarifer |
| 831.1.d | à tarifer |
| 831.1.d.1 | à tarifer |
| 831.2 | à tarifer |
| 831.3 | à tarifer |
| 832 | à tarifer |
| 832.1 | à tarifer |
| 832.1.a | à tarifer |
| 832.1.b | à tarifer |
| 832.1.b.1 | à tarifer |
| 832.1.c | à tarifer |
| 832.1.c.1 | à tarifer |
| 832.1.c.2 | à tarifer |
| 832.1.c.3 | à tarifer |
| 832.1.c.4 | à tarifer |
| 832.1.d | à tarifer |
| 832.1.d.1 | à tarifer |
| 832.2 | à tarifer |
| 832.2.a | à tarifer |
| 832.3 | à tarifer |

## Critères d'acceptation

- chaque ligne ci-dessus est cochée, renumérotée ou ouverte en tranche ;
- `make rules-check` vert, `docs/rules-citations.md` régénéré ;
- `riftbound:rules:import --dry-run` annonce la révision attendue et **0 renvoi cassé**.

```
