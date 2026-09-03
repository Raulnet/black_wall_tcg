# Qui cite quoi — les numéros de règles cités par ce dépôt

> **Fichier DÉRIVÉ, jamais corrigé à la main.**
> Régénérer : `make rules-index`. Vérifier : la même commande avec `--check`.
> Source : `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` (révision `2026-07-16`), 2381 numéros.

Il répond à la question qu'un diff de règlement laisse ouverte : **une règle a bougé, qu'est-ce que ça touche ?** Les trois natures ne demandent pas le même travail — une citation *structurelle* est un comportement à relire, une *documentaire* se renumérote mécaniquement, une *historique* ne se réécrit pas.

| Mesure | Valeur |
|---|---|
| Citations retenues | 19 861 |
| — structurelles | 2 310 |
| — documentaires | 14 554 |
| — historiques | 2 997 |
| Règles distinctes citées | 1 220 |
| Fichiers citants | 550 |
| Citations vers un numéro **inexistant** | 98 |
| Candidats que la grammaire ne classe pas | 3 240 |

## Par racine

| Racine | Citations |
|---|---|
| .agent | 1 406 |
| CLAUDE.md | 175 |
| docs | 3 300 |
| src/Plugin/Riftbound | 9 505 |
| tests/Api | 1 389 |
| tests/Plugin/Riftbound | 4 086 |

## Ce que la grammaire écarte, et sous quel nom

Chaque famille est **comptée** plutôt que crue : c'est la seule façon de dire qu'un tri de 49 825 occurrences brutes en a gardé 19 861.

| Masque ou rejet | Occurrences | Ce que c'est |
|---|---|---|
| carte | 8 033 | un identifiant de carte (`ogn-039-298`) — son suffixe est le numéro du set |
| tableau-de-mesure | 2 219 | une cellule d'une ligne de tableau à trois nombres nus ou plus |
| date | 1 409 | une date `AAAA-MM-JJ` |
| millier | 1 126 | un séparateur de milliers (« 1 072 cartes ») |
| pas-un-numero-du-reglement | 832 | un nombre hors de toute plage du règlement, sans preuve |
| unite | 82 | une unité collée (`px`, `ms`, `Mo`…) |
| code-http | 57 | un code HTTP (`assertStatusCodeSame(422)`) — le seul faux ami à porter un numéro RÉEL du règlement |
| pourcentage | 39 | un pourcentage |
| url | 12 | une adresse |
| flottant | 2 | un flottant PHP (`200.0`) — aucune règle ne porte un segment `0` |

## Les 25 règles les plus citées

**Ce classement est un résultat en soi** : ce sont les règles dont un changement coûte le plus cher, et elles ne sont pas celles qu'on aurait nommées de mémoire.

| Règle | Nom | Total | S | D | H | Fichiers en tête |
|---|---|---|---|---|---|---|
| 355.8 | — | 378 | 42 | 262 | 74 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `.agent/moteur.md` |
| 422.1.a | — | 264 | 40 | 197 | 27 | `tests/Api/GameSessionChoiceTest.php`, `.agent/mesures.md` |
| 444 | Pay | 222 | 17 | 158 | 47 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 117 | — | 177 | 32 | 128 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 340.1 | — | 154 | 33 | 104 | 17 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 383.3.a | — | 144 | 17 | 106 | 21 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 429.2 | — | 141 | 14 | 87 | 40 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md` |
| 164.2.b | — | 140 | 14 | 106 | 20 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 141.1.a.1 | Units | 139 | 6 | 116 | 17 | `tests/Api/GameSessionBattlefieldsTest.php`, `.agent/mesures.md` |
| 355.3 | — | 129 | 23 | 82 | 24 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Api/GameSessionModeTest.php` |
| 337.1 | — | 125 | 28 | 86 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 358.5 | — | 125 | 17 | 82 | 26 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 383.3.d | — | 124 | 10 | 96 | 18 | `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 444.2.c | — | 124 | 13 | 94 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 164.2.a | — | 122 | 20 | 92 | 10 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 477.2 | — | 122 | 10 | 98 | 14 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 383.3 | — | 119 | 20 | 84 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 124.1 | — | 118 | 6 | 87 | 25 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 357.2 | — | 118 | 5 | 75 | 38 | `docs/tasks/task-42-couts-additionnels.md`, `.agent/mesures.md` |
| 419.1.a | — | 116 | 15 | 83 | 18 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 164.2 | — | 109 | 1 | 90 | 18 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 359.3.d | — | 108 | 18 | 79 | 11 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Api/GameSessionTargetTest.php` |
| 444.2.a | — | 106 | 8 | 59 | 39 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 305 | — | 105 | 25 | 67 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 355.10.d | — | 103 | 7 | 88 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |

## Toutes les règles citées

Par numéro. `S` / `D` / `H` sont les trois natures ; la colonne « Fichiers » en nomme au plus trois, et jamais une ligne — un numéro de ligne bouge à chaque paragraphe ajouté, donc un rapport ligne à ligne serait rouge en permanence. Le détail complet est dans `--format=json`, qui n'est pas suivi.

| Règle | Nom | Total | S | D | H | Fichiers |
|---|---|---|---|---|---|---|
| 000 | Golden and Silver Rules | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php` |
| 002 | — | 13 | 1 | 12 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 052 | Card | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 056.2 | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `tests/Plugin/Riftbound/Ast/InteractionIndexTest.php`,… |
| 100 | Game Concepts | 1 | 0 | 0 | 1 | `docs/tasks/task-10-ux-contrat-front.md` |
| 101 | Deck Construction | 4 | 0 | 1 | 3 | `docs/tasks/task-11-ux-plateau-v1.md`, `docs/tasks/task-13-ux-combat-showdown-v15.md`,… |
| 103 | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `tests/Api/GameSessionTriggerTest.php` |
| 103.1 | — | 8 | 2 | 6 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php` |
| 103.1.b | — | 24 | 3 | 21 | 0 | `src/Plugin/Riftbound/Query/RiftboundCatalogFilter.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/getdesign.md` |
| 103.1.b.1 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 103.1.b.2 | — | 13 | 1 | 11 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 103.1.b.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.1.b.4 | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `tests/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentityTest.php`, `docs/getdesign.md` |
| 103.1.b.5 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.2 | A Main Deck of at least 40 cards | 25 | 2 | 23 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` |
| 103.2.a | Chosen Champion | 21 | 1 | 20 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md`, `docs/getdesign.md` |
| 103.2.a.1 | — | 27 | 1 | 26 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php`,… |
| 103.2.a.2 | — | 27 | 5 | 21 | 1 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.2.a.3 | — | 7 | 1 | 4 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionChosenChampionTest.php`, `.agent/database.md` |
| 103.2.b | — | 58 | 6 | 52 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `docs/getdesign.md` |
| 103.2.b.1 | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `.agent/database.md` |
| 103.2.b.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`,… |
| 103.2.c | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 103.2.d | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php`,… |
| 103.2.d.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.2.d.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.2.d.3 | — | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php` |
| 103.2.e | — | 13 | 3 | 10 | 0 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`,… |
| 103.3 | Rune Deck | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`, `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`,… |
| 103.3.a | — | 27 | 2 | 25 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.3.a.1 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 103.4 | Battlefields | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolver.php`,… |
| 103.4.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php` |
| 103.4.b | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentity.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.4.c | — | 12 | 4 | 8 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 104 | Setup | 4 | 0 | 3 | 1 | `.agent/mesures.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 106 | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/ai.md` |
| 107 | The Board | 14 | 0 | 13 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/ZoneId.php`, `.agent/mesures.md` |
| 107.1 | Bases | 6 | 1 | 5 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeaturesTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 107.1.c | Permanents | 18 | 4 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 107.1.d | Permanents | 41 | 2 | 34 | 5 | `.agent/routing.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 107.2 | Battlefield Zone | 17 | 1 | 16 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`, `src/Plugin/Riftbound/Game/Battlefield.php`,… |
| 107.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 107.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 107.3 | Facedown Zones | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php` |
| 107.3.a | — | 3 | 0 | 3 | 0 | `.agent/plateau.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 107.3.b | — | 1 | 0 | 1 | 0 | `.agent/plateau.md` |
| 107.3.d | — | 1 | 0 | 1 | 0 | `.agent/plateau.md` |
| 107.3.f | — | 1 | 0 | 1 | 0 | `.agent/plateau.md` |
| 107.4 | Legend Zone | 31 | 1 | 27 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`,… |
| 107.4.a | — | 1 | 0 | 1 | 0 | `tests/Api/GameSessionActivateTest.php` |
| 107.4.c | — | 11 | 0 | 9 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`, `.agent/mesures.md`, `.agent/routing.md` |
| 107.4.d | — | 18 | 1 | 14 | 3 | `.agent/mesures.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 108 | Non-Board Zones | 6 | 0 | 5 | 1 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 108.1 | The Chain | 10 | 0 | 10 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 108.1.b | — | 4 | 0 | 0 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 108.2 | Trashes | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 108.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php` |
| 108.2.b | — | 10 | 6 | 4 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 108.2.d | — | 10 | 1 | 8 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `.agent/moteur.md`, `.agent/routing.md` |
| 108.3 | Champion Zones | 25 | 3 | 19 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`,… |
| 108.3.b | — | 3 | 0 | 3 | 0 | `tests/Api/GameSessionChosenChampionTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 108.3.c | — | 9 | 0 | 6 | 3 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 108.3.c.1 | — | 6 | 2 | 1 | 3 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 108.3.d | — | 47 | 0 | 43 | 4 | `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.3.e | — | 11 | 2 | 7 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.4 | Main Deck Zones | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/document/boardgame.md` |
| 108.4.d | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php` |
| 108.5 | Rune Deck Zones | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`,… |
| 108.5.d | — | 4 | 0 | 4 | 0 | `tests/Plugin/Riftbound/Game/Decision/PolicyViewIsolationTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.6 | Banishments | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/document/boardgame.md` |
| 108.7 | The Hand | 73 | 9 | 57 | 7 | `.agent/moteur.md`, `.agent/routing.md`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 108.7.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php` |
| 110 | — | 20 | 5 | 15 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundStartGameSession.php`,… |
| 111 | — | 7 | 2 | 4 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `docs/getdesign.md`, `docs/tasks/task-43-static.md` |
| 112 | — | 5 | 2 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 114 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `docs/getdesign.md`, `docs/tasks/task-43-static.md` |
| 115 | — | 25 | 2 | 21 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `tests/Api/GameSessionControllerTest.php` |
| 115.1.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 116 | — | 35 | 7 | 27 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php`, `src/Plugin/Riftbound/Query/Kpi/RiftboundKpiCatalog.php`,… |
| 117 | — | 177 | 32 | 128 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 117.1 | — | 75 | 17 | 50 | 8 | `tests/Api/GameSessionActionControllerTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 117.2 | — | 21 | 5 | 15 | 1 | `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`, `src/Plugin/Riftbound/Game/Action/Draw.php`,… |
| 117.3 | — | 17 | 2 | 14 | 1 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`, `docs/getdesign.md` |
| 118 | — | 38 | 9 | 28 | 1 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Command/RiftboundInitGameCommand.php` |
| 119 | Game Objects | 21 | 3 | 18 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`,… |
| 124 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/ReturnToHand.php`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`,… |
| 124.1 | — | 118 | 6 | 87 | 25 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/mesures.md` |
| 127.1 | — | 19 | 3 | 15 | 1 | `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`, `tests/Plugin/Riftbound/Game/Action/DiscardTest.php`,… |
| 128 | Privacy | 22 | 0 | 21 | 1 | `.agent/routing.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php` |
| 131 | Cost | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 132 | Name | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 133.4 | Main Deck Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 133.5.a | Runes | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.7.a | Champion | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.7.b | Signature | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.8 | Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 135.2.b.5.a | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 135.2.e.5.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 135.4 | — | 18 | 2 | 14 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 136 | Effect Text | 46 | 4 | 36 | 6 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 136.1 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Chain/AbilitySection.php`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.2 | Effect Text | 4 | 0 | 3 | 1 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`,… |
| 136.2.a | Effect Text | 3 | 0 | 2 | 1 | `.agent/mesures.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 136.2.b | Effect Text | 57 | 3 | 46 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 136.2.c | — | 24 | 0 | 22 | 2 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `tests/Plugin/Riftbound/Service/GameSetup/EffectTextIsInactiveUnlessAttachedTest.php`,… |
| 136.2.d | Effect Text | 29 | 0 | 23 | 6 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 137 | Might Bonus | 56 | 2 | 46 | 8 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `.agent/plan-de-deck.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md` |
| 137.1 | — | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 137.2 | — | 33 | 2 | 26 | 5 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 137.3 | — | 26 | 2 | 21 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Api/GameSessionBattlefieldsTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 137.3.a | — | 12 | 0 | 10 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.3.b | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 140 | Units | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 141.1 | — | 10 | 2 | 8 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php`, `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`,… |
| 141.1.a.1 | Units | 139 | 6 | 116 | 17 | `tests/Api/GameSessionBattlefieldsTest.php`, `.agent/mesures.md`, `docs/tasks/task-43-static.md` |
| 142 | Damage | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 142.4 | Damage | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-25-became-mighty.md` |
| 142.4.a | Lethal Damage | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 142.4.b | Lethal Damage | 87 | 2 | 74 | 11 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 142.4.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 143.1 | Tag | 10 | 2 | 8 | 0 | `tests/Api/GameSessionBattlefieldsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `.agent/moteur.md` |
| 143.2 | Might | 4 | 0 | 2 | 2 | `docs/tasks/task-27-en-garde-then-an-additional.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Api/GameSessionTriggeredTargetTest.php` |
| 143.2.b | — | 9 | 1 | 6 | 2 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 143.2.b.1 | — | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 143.3.b | Damage | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 143.3.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 143.4 | Units | 1 | 0 | 1 | 0 | `tests/Api/GameSessionShowdownTest.php` |
| 143.4.a | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 144 | Units | 80 | 11 | 61 | 8 | `tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 144.1 | — | 12 | 1 | 10 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveView.php`,… |
| 144.1.a | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.b | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.c | — | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` |
| 144.2 | Exhausting | 33 | 2 | 27 | 4 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-37-move-completed.md` |
| 144.3 | — | 12 | 2 | 4 | 6 | `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `.agent/moteur.md` |
| 144.4 | — | 48 | 4 | 30 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 144.4.a | Units | 19 | 3 | 14 | 2 | `tests/Api/GameSessionMoveCompletedTest.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `tests/Api/GameSessionBaseCostTest.php` |
| 144.4.b | Units | 9 | 1 | 7 | 1 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md` |
| 144.4.c | Ganking | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.4.c.1 | Units | 26 | 1 | 20 | 5 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 145.2 | — | 26 | 4 | 17 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 146.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 148.1.a.1 | Gear | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php`,… |
| 148.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` |
| 149 | Gear | 1 | 0 | 0 | 1 | `docs/tasks/task-38-jouer-un-gear.md` |
| 149.1 | Gear | 16 | 2 | 10 | 4 | `docs/tasks/task-38-jouer-un-gear.md`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 149.2 | Gear | 42 | 6 | 28 | 8 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 149.3 | — | 27 | 2 | 17 | 8 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md` |
| 150.2 | Equipment | 21 | 1 | 16 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Ast/EffectTextSectionTest.php`, `.agent/plan-de-deck.md` |
| 150.3 | Equipment | 4 | 2 | 0 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 150.4 | Equipment | 16 | 2 | 14 | 0 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 151.2 | — | 21 | 2 | 14 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 152.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 152.2 | Non-Unit Gear | 3 | 1 | 2 | 0 | `docs/CARDAST.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 158 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-43-static.md` |
| 158.2 | — | 13 | 0 | 12 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 159.2.a | Action | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.a.1 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b | Reaction | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b.3 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 161.1.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 163 | Runes | 10 | 0 | 6 | 4 | `docs/tasks/task-42-couts-additionnels.md`, `.agent/mesures.md`, `docs/tasks/task-29-capacites-activees.md` |
| 163.1 | Energy | 24 | 3 | 19 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 163.1.a | Energy | 18 | 1 | 16 | 1 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/getdesign.md` |
| 163.2 | Power | 24 | 3 | 21 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 163.2.a | Power | 12 | 0 | 11 | 1 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `tests/Api/GameSessionPlaySpellTest.php`, `tests/Api/GameSessionTriggerTest.php` |
| 163.2.b | — | 35 | 2 | 24 | 9 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 164 | Basic Runes | 5 | 0 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/tasks/task-45-index-par-numero-de-regle.md`,… |
| 164.2 | — | 109 | 1 | 90 | 18 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md` |
| 164.2.a | — | 122 | 20 | 92 | 10 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 164.2.b | — | 140 | 14 | 106 | 20 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 164.2.b.1 | — | 27 | 6 | 19 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`, `tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php`,… |
| 165 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Channel.php` |
| 166 | — | 3 | 0 | 3 | 0 | `tests/Api/GameSessionCpuPlaysTest.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 166.1 | — | 13 | 1 | 12 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 166.2 | — | 3 | 0 | 2 | 1 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 166.3 | Energy | 10 | 2 | 8 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`, `.agent/database.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 167 | — | 13 | 0 | 12 | 1 | `docs/getdesign.md`, `docs/tasks/task-03-process-of-play-et-couts.md`, `src/Plugin/Riftbound/CLAUDE.md` |
| 167.1 | — | 7 | 3 | 4 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`,… |
| 168 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `src/Plugin/Riftbound/Query/Kpi/RiftboundKpiCatalog.php`,… |
| 170.11.b | — | 3 | 0 | 3 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php` |
| 172 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 174.2 | Legends | 21 | 0 | 21 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.2.a | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.2.b | Legends | 10 | 0 | 10 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.3 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.4 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.6 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.8 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 179 | Tokens | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 180 | Tokens | 11 | 0 | 9 | 2 | `CLAUDE.md`, `docs/tasks/task-55-create-token.md`, `.agent/mesures.md` |
| 182 | — | 5 | 1 | 4 | 0 | `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 183 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`,… |
| 184.1 | — | 19 | 3 | 12 | 4 | `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `docs/tasks/task-55-create-token.md`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php` |
| 184.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 184.3 | — | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-57-temporary.md` |
| 185 | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Ast/InteractionIndexTest.php`, `src/Plugin/Riftbound/Ast/Index/NodeEffect.php`,… |
| 185.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 185.1.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 185.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php` |
| 185.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Index/NodeEffect.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`,… |
| 185.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 185.2.d | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Command/RiftboundReportAstGapsCommand.php`,… |
| 185.2.e | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Action/Recycle.php` |
| 185.3.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 185.3.a.2 | — | 5 | 1 | 3 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 185.3.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php` |
| 186 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php` |
| 186.1 | — | 43 | 1 | 37 | 5 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`,… |
| 187 | — | 32 | 1 | 27 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 187.1 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentityTest.php` |
| 187.2 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 187.5 | — | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 187.6 | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentityTest.php`, `src/Plugin/Riftbound/Command/RiftboundReportAstGapsCommand.php`,… |
| 187.7 | — | 13 | 4 | 9 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 187.8 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.10 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CARDAST.md`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.11 | — | 3 | 3 | 0 | 0 | `tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 188 | Control | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/ReadyAll.php`, `tests/Plugin/Riftbound/Game/Action/ReadyAllTest.php` |
| 189 | Control | 43 | 12 | 27 | 4 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 190 | Battlefields | 11 | 0 | 9 | 2 | `.agent/mesures.md`, `CLAUDE.md`, `docs/tasks/task-35-conditional-execute.md` |
| 190.2 | Control | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php` |
| 190.2.b | — | 14 | 0 | 13 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 190.3 | Control | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 190.3.a | Contested | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php`,… |
| 190.3.a.1 | Units | 35 | 4 | 26 | 5 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 190.3.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 190.4 | Control | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Play/AmbushPermission.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 190.4.a | — | 2 | 1 | 1 | 0 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php` |
| 190.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 190.4.c | — | 19 | 1 | 16 | 2 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Api/GameSessionPlayCardTest.php` |
| 194.1.c | Spells, Triggered Abilities | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 194.1.d | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 194.2 | — | 14 | 4 | 10 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 194.2.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.2.b | — | 8 | 0 | 8 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.3 | — | 13 | 2 | 11 | 0 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 194.3.a | — | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/document/boardgame.md` |
| 195 | — | 3 | 0 | 2 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-05-cleanup.md` |
| 196 | — | 4 | 2 | 2 | 0 | `tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 197 | Locations | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` |
| 204 | Costs | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 204.1 | Base Costs | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 204.2 | Additional Costs | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 204.4 | Applied Costs | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 204.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 303 | — | 11 | 4 | 6 | 1 | `src/Plugin/Riftbound/Game/RefusalCode.php`, `src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php`,… |
| 304 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 305 | — | 105 | 25 | 67 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 306 | — | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Api/GameSessionAdvanceControllerTest.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 307 | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 308 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-49-le-tableau-des-motifs-sur-laccueil.md`, `src/Plugin/Riftbound/Game/TurnState.php`,… |
| 308.1 | — | 12 | 0 | 12 | 0 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 308.1.a | — | 46 | 7 | 32 | 7 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 308.2 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 309 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-02-chain-priority-focus.md`, `.agent/moteur.md`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 309.1 | — | 18 | 4 | 14 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 309.1.a | — | 26 | 3 | 15 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 309.2 | — | 5 | 2 | 3 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/TurnState.php` |
| 310 | — | 22 | 1 | 19 | 2 | `.agent/moteur.md`, `.agent/plateau.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 310.1 | Neutral Open | 16 | 8 | 7 | 1 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionPlayCardTest.php` |
| 310.2 | Neutral Closed | 18 | 5 | 11 | 2 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/TurnState.php` |
| 310.3 | Showdown Open | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 310.4 | Showdown Closed | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`, `.agent/moteur.md` |
| 311 | — | 8 | 0 | 6 | 2 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 312.1 | Priority | 19 | 7 | 11 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`,… |
| 312.1.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.1.b | — | 59 | 5 | 37 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/moteur.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php` |
| 312.1.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 312.2.a | — | 21 | 3 | 17 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`,… |
| 312.2.b | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.2.c | — | 7 | 2 | 5 | 0 | `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 312.2.d | — | 4 | 1 | 3 | 0 | `docs/getdesign.md`, `docs/PROJECT_GUIDELINES.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 312.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313 | — | 7 | 0 | 5 | 2 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `.agent/moteur.md` |
| 313.1 | Focus | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.2 | — | 18 | 3 | 14 | 1 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 313.3 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.4 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.5 | — | 28 | 3 | 22 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 314 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Phase.php`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 315 | Start of Turn | 18 | 3 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/getdesign.md`, `tests/Api/GameSessionAdvanceControllerTest.php` |
| 315.1 | — | 5 | 1 | 3 | 1 | `tests/Api/GameSessionAdvanceControllerTest.php`, `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 315.1.b | — | 15 | 2 | 12 | 1 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `tests/Api/GameSessionTriggerTest.php`,… |
| 315.2 | — | 14 | 2 | 10 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 315.2.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 315.2.a.1 | — | 20 | 1 | 13 | 6 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `.agent/moteur.md` |
| 315.2.b | — | 3 | 0 | 2 | 1 | `docs/getdesign.md`, `docs/tasks/task-57-temporary.md` |
| 315.2.b.2 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 315.3 | — | 2 | 1 | 1 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 315.3.b | — | 53 | 7 | 46 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`,… |
| 315.3.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `src/Plugin/Riftbound/document/deck-analyse/verification.md`,… |
| 315.4 | — | 4 | 1 | 2 | 1 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 315.4.b | — | 11 | 2 | 9 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 315.4.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 315.4.b.2 | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 316 | Main Phase | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 316.1 | — | 1 | 1 | 0 | 0 | `tests/Api/GameSessionAdvanceControllerTest.php` |
| 316.2 | — | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `.agent/moteur.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 316.3 | — | 66 | 6 | 49 | 11 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-51-add-resource.md` |
| 316.4 | — | 2 | 0 | 1 | 1 | `.agent/moteur.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 316.5 | — | 11 | 1 | 8 | 2 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 316.5.a | — | 21 | 3 | 14 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php`,… |
| 316.5.b | — | 42 | 11 | 27 | 4 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 316.6 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 316.7 | Combat | 2 | 0 | 1 | 1 | `docs/getdesign.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 317 | Ending Phase | 17 | 1 | 16 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 317.1 | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 317.1.a | — | 11 | 1 | 8 | 2 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `.agent/moteur.md`, `docs/tasks/task-57-temporary.md` |
| 317.2 | — | 9 | 2 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/getdesign.md` |
| 317.2.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 317.2.b | — | 25 | 0 | 22 | 3 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md` |
| 317.2.c | — | 69 | 2 | 49 | 18 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 317.2.d | — | 33 | 1 | 31 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/getdesign.md` |
| 317.2.e | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php` |
| 317.2.f | — | 6 | 0 | 6 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Action/ExpireTurn.php` |
| 317.3 | — | 18 | 3 | 13 | 2 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 318 | Cleanups | 28 | 2 | 19 | 7 | `docs/getdesign.md`, `docs/tasks/task-05-cleanup.md`, `.agent/plateau.md` |
| 319 | — | 30 | 1 | 23 | 6 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/getdesign.md` |
| 319.1 | — | 23 | 3 | 18 | 2 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/getdesign.md` |
| 319.2 | — | 19 | 3 | 15 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 319.3 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.4 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.5 | — | 17 | 2 | 12 | 3 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.6 | — | 40 | 3 | 30 | 7 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 319.7 | — | 37 | 3 | 26 | 8 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 319.8 | — | 21 | 1 | 12 | 8 | `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 320 | — | 10 | 2 | 6 | 2 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 320.1 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 321 | — | 21 | 1 | 15 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `.agent/moteur.md` |
| 321.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php` |
| 322 | — | 73 | 5 | 57 | 11 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php` |
| 322.1 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php`,… |
| 323 | — | 21 | 0 | 16 | 5 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md` |
| 323.1 | — | 20 | 2 | 14 | 4 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md` |
| 323.2 | — | 83 | 0 | 58 | 25 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 323.2.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 323.2.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.2.c | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 323.3 | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 323.4 | — | 31 | 1 | 23 | 7 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md`, `docs/tasks/task-05-cleanup.md` |
| 323.5 | — | 76 | 3 | 61 | 12 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `.agent/moteur.md` |
| 323.6 | — | 26 | 1 | 19 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.7 | — | 36 | 2 | 25 | 9 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-38-jouer-un-gear.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.8 | — | 30 | 2 | 24 | 4 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.8.a | — | 9 | 0 | 8 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md` |
| 323.9 | — | 28 | 1 | 23 | 4 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.9.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.10 | — | 10 | 0 | 8 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/moteur.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 323.11 | — | 20 | 2 | 15 | 3 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.11.a | — | 11 | 0 | 9 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 323.12 | — | 35 | 0 | 27 | 8 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 323.13 | — | 38 | 2 | 26 | 10 | `docs/tasks/task-06-move-combat-showdown.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 323.14 | — | 11 | 0 | 6 | 5 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 324 | Special Cleanups | 19 | 0 | 13 | 6 | `.agent/moteur.md`, `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.1 | — | 3 | 0 | 2 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.2 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 325 | Chains and Showdowns | 11 | 0 | 9 | 2 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php`, `docs/tasks/task-02-chain-priority-focus.md` |
| 327 | Chains | 6 | 0 | 5 | 1 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 328 | — | 70 | 13 | 49 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/moteur.md` |
| 328.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 329 | — | 19 | 0 | 16 | 3 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`,… |
| 329.1 | Pending Items | 4 | 2 | 1 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 329.2 | Chain Items | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 329.3 | — | 14 | 4 | 9 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 330 | — | 12 | 5 | 7 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 330.1 | — | 17 | 1 | 14 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 330.2 | — | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 331 | — | 6 | 0 | 6 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 331.1 | — | 3 | 1 | 1 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php`,… |
| 331.1.a | — | 15 | 2 | 8 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 334 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 335 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `.agent/moteur.md` |
| 335.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 336 | — | 27 | 4 | 18 | 5 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php` |
| 337 | Step 1: Finalize | 12 | 0 | 10 | 2 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.1 | — | 125 | 28 | 86 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 337.1.a | — | 13 | 3 | 9 | 1 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 337.1.b | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.2 | — | 102 | 10 | 74 | 18 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `.agent/moteur.md` |
| 337.3 | — | 16 | 2 | 13 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 337.4 | — | 28 | 7 | 19 | 2 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 338 | Step 2: Execute | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 338.1 | — | 69 | 13 | 40 | 16 | `docs/tasks/task-24-smart-pass-showdown.md`, `tests/Api/GameSessionPlaySpellTest.php`, `.agent/moteur.md` |
| 338.1.a | Play | 73 | 5 | 50 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `.agent/moteur.md`,… |
| 338.1.a.2 | — | 63 | 10 | 43 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 338.1.a.3 | — | 2 | 0 | 2 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 338.1.a.4 | — | 15 | 3 | 7 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 338.1.a.7 | — | 5 | 1 | 4 | 0 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 338.1.b | Pass Priority | 42 | 9 | 28 | 5 | `tests/Api/GameSessionPlaySpellTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 338.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 339 | Step 3: Pass | 18 | 0 | 14 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `.agent/plateau.md` |
| 339.1 | — | 41 | 5 | 34 | 2 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 339.2 | — | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340 | Step 4: Resolve | 24 | 3 | 19 | 2 | `.agent/moteur.md`, `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 340.1 | — | 154 | 33 | 104 | 17 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 340.2 | — | 30 | 9 | 18 | 3 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.2.a | — | 7 | 0 | 3 | 4 | `docs/tasks/task-24-smart-pass-showdown.md`, `.agent/mesures.md`, `.agent/moteur.md` |
| 340.3 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340.4 | — | 15 | 3 | 12 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 341 | Showdowns | 16 | 2 | 10 | 4 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`, `.agent/moteur.md` |
| 342.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/TurnState.php` |
| 343.1 | — | 4 | 0 | 3 | 1 | `.agent/moteur.md`, `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php` |
| 343.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 343.1.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 344 | — | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 344.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 344.2 | — | 8 | 1 | 7 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 345 | — | 8 | 2 | 6 | 0 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 346 | — | 9 | 0 | 7 | 2 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `.agent/mesures.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 346.1 | — | 22 | 0 | 11 | 11 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `.agent/moteur.md` |
| 347 | — | 38 | 3 | 27 | 8 | `.agent/moteur.md`, `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 347.1 | Play | 75 | 12 | 42 | 21 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 347.1.a | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`,… |
| 347.1.b | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 347.2 | — | 85 | 19 | 35 | 31 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 347.2.a | — | 28 | 2 | 22 | 4 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `.agent/moteur.md`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 347.2.b | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `.agent/moteur.md` |
| 348 | — | 22 | 2 | 16 | 4 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 348.1 | — | 12 | 2 | 9 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 348.2 | — | 29 | 7 | 21 | 1 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php` |
| 348.2.a | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 348.2.a.1 | — | 17 | 4 | 10 | 3 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 349 | Playing Cards | 9 | 1 | 7 | 1 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 350.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 351 | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php`,… |
| 351.1 | Permanents | 41 | 18 | 17 | 6 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 351.2 | Spells | 19 | 2 | 16 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 353 | The Process of Play | 88 | 26 | 53 | 9 | `tests/Plugin/Riftbound/Game/Decision/Scoring/BestScorePolicyTest.php`, `.agent/moteur.md`,… |
| 354 | — | 42 | 8 | 25 | 9 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 354.1 | — | 31 | 6 | 18 | 7 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`, `.agent/moteur.md` |
| 354.2 | — | 21 | 6 | 10 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`, `docs/getdesign.md` |
| 355 | — | 51 | 1 | 41 | 9 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-42-couts-additionnels.md` |
| 355.1.a | — | 9 | 0 | 7 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `.agent/moteur.md`, `docs/tasks/task-29-capacites-activees.md` |
| 355.2 | — | 101 | 11 | 75 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md` |
| 355.2.a | — | 97 | 14 | 66 | 17 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.2.b | — | 23 | 1 | 18 | 4 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Play/AmbushPermission.php`,… |
| 355.3 | — | 129 | 23 | 82 | 24 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Api/GameSessionModeTest.php`,… |
| 355.4 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` |
| 355.5 | — | 62 | 3 | 45 | 14 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 355.5.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 355.5.b | — | 69 | 5 | 50 | 14 | `docs/tasks/task-40-emetteurs-de-combat.md`, `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php` |
| 355.6 | Targeting | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 355.7 | — | 7 | 1 | 4 | 2 | `src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.8 | — | 378 | 42 | 262 | 74 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `.agent/moteur.md`, `tests/Api/GameSessionTargetTest.php` |
| 355.9 | — | 55 | 5 | 37 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.9.a | — | 6 | 1 | 3 | 2 | `docs/tasks/task-16-cibler-355-8.md`, `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` |
| 355.9.a.1 | — | 31 | 3 | 24 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.9.b | — | 47 | 2 | 38 | 7 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.10 | — | 11 | 0 | 11 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 355.10.a | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 355.10.b | — | 44 | 3 | 31 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.10.c.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 355.10.d | — | 103 | 7 | 88 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.10.d.1 | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Effect/AffectedObjects.php` |
| 355.10.d.2 | — | 56 | 5 | 38 | 13 | `tests/Api/GameSessionTargetTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `.agent/moteur.md` |
| 355.11 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.13 | — | 24 | 1 | 15 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/tasks/task-56-determiners-self-et-each.md`,… |
| 355.14 | Splitting | 2 | 0 | 0 | 2 | `docs/tasks/task-16-cibler-355-8.md`, `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 355.15 | — | 73 | 2 | 59 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.16 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Decision/Target/TargetView.php`,… |
| 355.17 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 356 | — | 69 | 0 | 59 | 10 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 356.1 | — | 6 | 0 | 4 | 2 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 356.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` |
| 356.1.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` |
| 356.1.b.1 | — | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Ast/Grammar/PlayCostAbilityParser.php` |
| 356.2 | — | 54 | 6 | 35 | 13 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a | Mandatory Additional Costs | 1 | 0 | 1 | 0 | `.agent/moteur.md` |
| 356.2.a.1 | — | 20 | 0 | 13 | 7 | `docs/tasks/task-42-couts-additionnels.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundAdditionalCostShapeTest.php`,… |
| 356.2.a.2 | — | 54 | 1 | 38 | 15 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.2.b | Optional Additional Costs | 36 | 2 | 28 | 6 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.b.1 | — | 39 | 2 | 32 | 5 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 356.3 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `.agent/moteur.md` |
| 356.4 | — | 16 | 0 | 7 | 9 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-41-empower.md`, `docs/tasks/task-43-static.md` |
| 356.4.a | — | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-43-static.md` |
| 356.4.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 356.4.f.1 | — | 20 | 0 | 12 | 8 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 356.5 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-42-couts-additionnels.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 356.6 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/CardCost.php` |
| 356.7 | Costs | 26 | 0 | 21 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 357 | — | 37 | 0 | 32 | 5 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 357.1 | — | 19 | 8 | 10 | 1 | `src/Plugin/Riftbound/Game/Play/ActivationCosts.php`, `tests/Api/GameSessionPaymentTapTest.php`,… |
| 357.1.a | — | 17 | 1 | 13 | 3 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PaymentSource.php`,… |
| 357.2 | — | 118 | 5 | 75 | 38 | `docs/tasks/task-42-couts-additionnels.md`, `.agent/mesures.md`, `docs/tasks/task-26-spend-buff.md` |
| 357.2.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 358 | — | 11 | 0 | 5 | 6 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 358.2 | — | 52 | 12 | 38 | 2 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 358.3 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.4 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.5 | — | 125 | 17 | 82 | 26 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359 | — | 10 | 0 | 7 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`, `.agent/moteur.md` |
| 359.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2 | — | 14 | 0 | 9 | 5 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php` |
| 359.2.a | — | 2 | 0 | 2 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.2.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Segmentation/AbilityGrouper.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.2.c | — | 86 | 26 | 53 | 7 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 359.2.d | — | 78 | 6 | 58 | 14 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 359.3 | — | 31 | 4 | 19 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPaymentTapTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.3.c | — | 82 | 6 | 63 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.3.d | — | 108 | 18 | 79 | 11 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Api/GameSessionTargetTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 359.3.e | — | 17 | 0 | 9 | 8 | `docs/tasks/task-52-les-you-may.md`, `docs/tasks/task-56-determiners-self-et-each.md`, `.agent/mesures.md` |
| 359.3.e.2 | — | 30 | 1 | 27 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.5 | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 359.3.e.6 | — | 35 | 1 | 29 | 5 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `.agent/mesures.md` |
| 359.3.e.7 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-52-les-you-may.md` |
| 359.3.e.9 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-52-les-you-may.md`, `CLAUDE.md` |
| 359.3.e.11 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`, `src/Plugin/Riftbound/Game/Effect/CompiledEffect.php` |
| 359.3.e.12 | — | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.e.13 | — | 10 | 0 | 5 | 5 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 359.3.e.14 | — | 50 | 3 | 37 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php` |
| 359.3.e.14.a | — | 8 | 0 | 7 | 1 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Effect/Condition/BoardPredicate.php`,… |
| 359.3.e.14.b | — | 5 | 1 | 3 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 359.3.e.16 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 359.3.f.1 | — | 80 | 10 | 67 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php`,… |
| 359.3.f.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 359.3.f.3 | — | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 359.3.f.4 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 363 | — | 95 | 5 | 80 | 10 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/ContinuousGrantShape.php`,… |
| 364.3.a | Conditional Passive Abilities | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`,… |
| 367 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`, `tests/Plugin/Riftbound/Ast/ReplacementInsteadTest.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 370 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`,… |
| 370.1.a | — | 1 | 0 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md` |
| 375 | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 376 | — | 7 | 0 | 6 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 377 | Activated Abilities | 61 | 17 | 37 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 377.1 | Activated Abilities | 19 | 5 | 11 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 377.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 377.2.b | — | 73 | 3 | 59 | 11 | `docs/tasks/task-41-empower.md`, `tests/Api/GameSessionEmpowerTest.php`, `.agent/mesures.md` |
| 377.3.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 377.3.a.1 | — | 47 | 9 | 34 | 4 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 377.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 378 | — | 20 | 0 | 16 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/database.md`,… |
| 380 | — | 29 | 4 | 22 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 381 | — | 50 | 11 | 31 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 382 | — | 16 | 3 | 4 | 9 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 383 | Triggered Abilities | 29 | 0 | 22 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`,… |
| 383.1 | Triggered Abilities | 8 | 0 | 8 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 383.2 | Triggered Abilities | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/EffectCompilationRefusal.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.2.a | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`, `CLAUDE.md` |
| 383.2.a.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 383.2.c | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php`,… |
| 383.2.c.1 | — | 16 | 0 | 12 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 383.3 | — | 119 | 20 | 84 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 383.3.a | — | 144 | 17 | 106 | 21 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.a.1 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 383.3.a.2 | — | 55 | 6 | 39 | 10 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionOptionalCostTest.php` |
| 383.3.a.3 | — | 11 | 0 | 4 | 7 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 383.3.b | — | 71 | 2 | 55 | 14 | `docs/tasks/task-39-cout-de-base-declenchee.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/database.md` |
| 383.3.b.1 | — | 75 | 7 | 59 | 9 | `tests/Api/GameSessionBaseCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 383.3.c | Triggered Abilities | 4 | 0 | 1 | 3 | `docs/tasks/task-37-move-completed.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 383.3.d | — | 124 | 10 | 96 | 18 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.3.d.1 | — | 36 | 3 | 27 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.3.e | — | 6 | 0 | 5 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `.agent/mesures.md`, `docs/tasks/task-29-capacites-activees.md` |
| 383.4 | — | 4 | 0 | 4 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.a | Play Effects | 55 | 5 | 43 | 7 | `docs/tasks/task-04-effets-et-triggers.md`, `tests/Api/GameSessionTriggerTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 383.4.a.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`,… |
| 383.4.a.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 383.4.a.4 | — | 5 | 1 | 4 | 0 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.b | Targeting Effects | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.c | Conquer Effects | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.c.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 383.4.c.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php` |
| 383.4.d | Hold Effects | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.d.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php` |
| 383.4.e | Attack Triggers | 19 | 2 | 13 | 4 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.4.e.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 383.4.e.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.e.2.a | — | 12 | 1 | 7 | 4 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 383.4.f | Defend Triggers | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 383.4.g | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 385.2 | Triggered Abilities | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 389 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-42-couts-additionnels.md` |
| 390.2 | Delayed Triggers | 5 | 0 | 5 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 390.3 | Delayed Replacements | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php`,… |
| 390.4 | Delayed Passive Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 390.5 | Delayed Linked Abilities | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 390.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 390.5.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 391 | Delayed Abilities | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 393 | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md` |
| 395 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 398 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 399 | — | 12 | 1 | 9 | 2 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `.agent/moteur.md` |
| 400 | Abilities | 27 | 3 | 22 | 2 | `.agent/routing.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php` |
| 400.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 400.2 | — | 8 | 0 | 6 | 2 | `.agent/moteur.md`, `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 401 | — | 11 | 0 | 9 | 2 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 401.1 | — | 50 | 10 | 38 | 2 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php` |
| 402 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 402.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-29-capacites-activees.md` |
| 402.2 | — | 18 | 0 | 14 | 4 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 402.3 | — | 35 | 6 | 20 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationNeedsATargetTest.php`, `docs/tasks/task-44-activer-dans-le-score.md`,… |
| 403 | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Game/Play/ActivationCosts.php`,… |
| 403.1.a | Activated Abilities | 20 | 0 | 18 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php`,… |
| 403.2 | — | 14 | 1 | 8 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `.agent/mesures.md`, `docs/tasks/task-41-empower.md` |
| 403.3 | — | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`, `docs/tasks/task-29-capacites-activees.md` |
| 404 | — | 23 | 2 | 18 | 3 | `tests/Api/GameSessionActivateTest.php`, `.agent/database.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 404.1 | — | 10 | 2 | 8 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Api/GameSessionEmpowerTest.php`,… |
| 404.2 | — | 13 | 0 | 10 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 405 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 405.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php` |
| 405.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-29-capacites-activees.md` |
| 406 | — | 13 | 0 | 11 | 2 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 406.1 | — | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 406.2 | — | 10 | 7 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 406.4 | — | 27 | 4 | 21 | 2 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 406.5 | — | 21 | 5 | 16 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEmpowerTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 407 | Game Actions | 1 | 0 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md` |
| 408 | Game Actions | 24 | 2 | 15 | 7 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 410 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-26-spend-buff.md` |
| 410.1 | Discretionary Actions | 57 | 11 | 40 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 411 | Responsibility | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/CLAUDE.md`, `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` |
| 411.4 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 412 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-26-spend-buff.md`, `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `.agent/mesures.md` |
| 413 | Draw | 25 | 11 | 13 | 1 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Api/GameSessionTriggerTest.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 413.1 | Drawing | 3 | 3 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 413.1.a | — | 11 | 4 | 7 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 413.2.a | — | 17 | 0 | 17 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 413.4 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 413.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 413.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 413.4.c | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 414 | Exhaust | 18 | 3 | 12 | 3 | `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/database.md`, `docs/tasks/task-29-capacites-activees.md` |
| 414.1 | Exhausting | 17 | 6 | 10 | 1 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 414.1.b | — | 7 | 0 | 6 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Entity/CardRiftbound.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 414.1.c | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 414.4 | — | 16 | 4 | 11 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 414.5 | — | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 415 | Ready | 16 | 6 | 9 | 1 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 415.1 | Readying | 30 | 8 | 21 | 1 | `src/Plugin/Riftbound/Game/RefusalCode.php`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 415.1.a | — | 14 | 2 | 7 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php` |
| 415.1.b | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 415.1.c | — | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Action/ReadyAll.php`,… |
| 415.2 | "Ready" | 4 | 0 | 4 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Api/GameSessionCpuPlaysTest.php` |
| 415.3.a | — | 21 | 4 | 13 | 4 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Game/Action/ReadyAllTest.php`, `.agent/mesures.md` |
| 416 | Recycle | 13 | 4 | 9 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`,… |
| 416.1 | Recycling | 28 | 11 | 16 | 1 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`,… |
| 416.1.a | Main Deck | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 416.1.b | Runes | 47 | 3 | 40 | 4 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 416.1.c | — | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Ast/Index/InteractionIndexBuilder.php`,… |
| 416.3 | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/GrammarDefinition.json`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` |
| 416.4 | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 416.5 | — | 23 | 4 | 18 | 1 | `src/Plugin/Riftbound/Game/Action/Recycle.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 416.5.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/Action/Recycle.php` |
| 416.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Index/InteractionIndexBuilder.php` |
| 417 | Deal | 5 | 3 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 417.1 | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 417.1.b | — | 22 | 2 | 18 | 2 | `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/database.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 417.1.c | Damage | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 417.1.e | Valid Damage | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 417.1.e.1 | — | 8 | 4 | 4 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 417.6.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 417.6.b.2.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`,… |
| 417.6.b.4 | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 418 | Heal | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` |
| 418.1 | Damage | 17 | 5 | 12 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 418.1.a | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 419 | Play | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` |
| 419.1 | — | 18 | 1 | 14 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/moteur.md` |
| 419.1.a | — | 116 | 15 | 83 | 18 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 419.3 | — | 71 | 3 | 51 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `.agent/moteur.md` |
| 419.4 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 419.4.a | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 419.4.a.1 | — | 3 | 3 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 420 | Move | 11 | 3 | 8 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `CLAUDE.md` |
| 420.1 | Moving | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 420.2 | Moving | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 420.2.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 420.3 | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 420.3.a | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `.agent/mesures.md`, `CLAUDE.md` |
| 421 | Hide | 5 | 4 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 421.1 | Hiding | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 421.2 | Hiding | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` |
| 421.2.a | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 422 | Discard | 23 | 5 | 16 | 2 | `tests/Plugin/Riftbound/Game/Action/DiscardTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 422.1 | Discarding | 29 | 11 | 18 | 0 | `tests/Plugin/Riftbound/Game/Action/DiscardTest.php`, `src/Plugin/Riftbound/Game/Action/Discard.php`,… |
| 422.1.a | — | 264 | 40 | 197 | 27 | `tests/Api/GameSessionChoiceTest.php`, `.agent/mesures.md`, `.agent/routing.md` |
| 422.1.b | — | 16 | 3 | 12 | 1 | `src/Plugin/Riftbound/Game/Action/Discard.php`, `tests/Plugin/Riftbound/Game/Action/DiscardTest.php`,… |
| 422.2.a | — | 9 | 0 | 3 | 6 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Action/Discard.php`,… |
| 422.4 | — | 26 | 3 | 22 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `.agent/moteur.md` |
| 422.5 | — | 33 | 7 | 25 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 423 | Stun | 13 | 5 | 8 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`,… |
| 423.1 | Stunning | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 423.1.a.1 | — | 3 | 3 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 423.2.a | — | 4 | 0 | 4 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` |
| 424 | Reveal | 8 | 4 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 424.1 | Revealing | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 424.1.a.1 | — | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`,… |
| 424.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` |
| 424.2.b | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 424.4.a | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` |
| 425 | Counter | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` |
| 425.1 | Countering | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 425.1.a.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` |
| 425.1.b | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Ast/Index/EffectEventMap.php` |
| 425.1.c | Countering | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 426 | Buff | 39 | 5 | 32 | 2 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `.agent/database.md` |
| 426.1 | Buffing | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.1.a | — | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.1.b | — | 13 | 1 | 11 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 426.1.b.1 | — | 15 | 0 | 15 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 426.1.b.2 | — | 8 | 0 | 4 | 4 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/database.md` |
| 426.1.c | — | 27 | 4 | 18 | 5 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`,… |
| 426.2 | Buffing | 4 | 0 | 3 | 1 | `.agent/database.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.2.a | — | 17 | 1 | 15 | 1 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `.agent/database.md` |
| 426.3 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 427 | Banish | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 427.1 | Banishing | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 427.3.a | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 427.4.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` |
| 427.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 428 | Kill | 13 | 6 | 6 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json`, `docs/tasks/task-29-capacites-activees.md` |
| 428.1 | Killing | 6 | 2 | 4 | 0 | `src/Plugin/Riftbound/Ast/Index/EffectZoneMap.php`, `src/Plugin/Riftbound/Game/Action/Kill.php`,… |
| 428.1.a | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `.agent/moteur.md`, `docs/tasks/task-16-cibler-355-8.md` |
| 428.1.a.1 | Active Kill | 35 | 3 | 27 | 5 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php` |
| 428.1.a.1.b | — | 15 | 2 | 12 | 1 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 428.1.a.2 | Passive Kill | 6 | 0 | 5 | 1 | `.agent/moteur.md`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 428.2 | — | 22 | 8 | 14 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Action/Kill.php`,… |
| 428.2.a | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 428.2.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 428.4 | Killing | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 428.5.d | Abilities | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 428.6 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Resources/Knowledge/GrammarDefinition.json`,… |
| 429 | Add | 13 | 3 | 7 | 3 | `docs/tasks/task-51-add-resource.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md` |
| 429.1 | Adding | 66 | 16 | 40 | 10 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 429.2 | — | 141 | 14 | 87 | 40 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md`,… |
| 429.2.a | Priority | 13 | 5 | 4 | 4 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/tasks/task-51-add-resource.md`, `.agent/moteur.md` |
| 429.2.b | — | 10 | 0 | 6 | 4 | `docs/tasks/task-03-process-of-play-et-couts.md`, `docs/tasks/task-51-add-resource.md`, `tests/Api/GameSessionPlayCardTest.php` |
| 429.3 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 429.3.a | — | 2 | 1 | 1 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 429.5 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/AddAbility.php`,… |
| 430 | Channel | 15 | 3 | 12 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 430.1 | Channeling | 9 | 5 | 4 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 430.2 | — | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Game/Action/Channel.php` |
| 430.2.a | — | 5 | 2 | 3 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Action/Channel.php`,… |
| 430.3 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 430.4 | Channeling | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 430.4.a | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 430.4.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Channel.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 430.5 | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` |
| 431 | Burn Out | 17 | 5 | 12 | 0 | `src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 431.1 | Burning Out | 6 | 4 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 431.1.b | — | 1 | 0 | 1 | 0 | `tests/Api/GameSessionTemporaryTest.php` |
| 431.2 | — | 25 | 4 | 18 | 3 | `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`,… |
| 431.2.a | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 431.2.b | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 431.2.c | — | 21 | 3 | 15 | 3 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `tests/Plugin/Riftbound/Game/Cleanup/GameConcludesThroughCleanupTest.php`, `.agent/moteur.md` |
| 431.2.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 431.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 431.3.a | — | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php`,… |
| 431.3.c | — | 3 | 0 | 3 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 431.3.c.1 | — | 11 | 0 | 10 | 1 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 432 | Double | 8 | 2 | 1 | 5 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`, `src/Plugin/Riftbound/CLAUDE.md` |
| 432.1 | Doubling | 8 | 4 | 3 | 1 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 432.1.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 433 | Swap | 6 | 3 | 1 | 2 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 433.1 | Swapping | 5 | 4 | 0 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 433.1.a | Swapping | 1 | 0 | 0 | 1 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 434 | Attach | 25 | 4 | 19 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.1 | Attaching | 8 | 4 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 434.1.a | Attaching | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php`,… |
| 434.1.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php` |
| 434.1.b | — | 18 | 2 | 15 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 434.1.b.1 | — | 7 | 0 | 6 | 1 | `.agent/plateau.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-32-plateau-activer-equiper.md` |
| 434.1.d | — | 14 | 0 | 11 | 3 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 434.1.f | Attaching | 8 | 1 | 6 | 1 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/Game/Action/Attach.php`,… |
| 434.1.g | Attaching | 14 | 2 | 11 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Api/GameSessionEquipTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php` |
| 434.1.h | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`,… |
| 434.2 | Attaching | 4 | 1 | 2 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Action/Attach.php`,… |
| 434.2.a | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.4 | — | 11 | 2 | 8 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Api/GameSessionEquipTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php` |
| 434.4.a | — | 12 | 1 | 8 | 3 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.5 | Attaching | 6 | 1 | 5 | 0 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 435 | Detach | 6 | 3 | 0 | 3 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 435.1 | Detaching | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 436 | Predict | 9 | 3 | 4 | 2 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php` |
| 436.1 | Predicting | 6 | 4 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 436.2 | Predicting | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 437 | Prevent | 3 | 3 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 437.1 | Preventing | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 438 | Replace | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` |
| 438.1.a | — | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 439 | Create | 19 | 4 | 14 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`, `.agent/mesures.md` |
| 439.1 | Creating | 18 | 4 | 14 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Ast/Index/NodeEffect.php` |
| 439.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 439.2.b | — | 9 | 0 | 9 | 0 | `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `.agent/database.md` |
| 439.2.b.1 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 439.2.c | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`,… |
| 439.3 | — | 9 | 1 | 6 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`,… |
| 439.3.a | — | 1 | 0 | 1 | 0 | `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php` |
| 439.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 439.6.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 440 | Burn | 23 | 4 | 19 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` |
| 440.1 | Burning | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 440.1.a | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 441 | Empower | 35 | 5 | 25 | 5 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `src/Plugin/Riftbound/Game/Action/Empower.php` |
| 441.1 | Empowering | 28 | 3 | 22 | 3 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 441.1.a | Empowered | 55 | 3 | 45 | 7 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php` |
| 441.1.b | — | 19 | 0 | 18 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`,… |
| 441.1.c | — | 24 | 1 | 17 | 6 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `src/Plugin/Riftbound/Game/Action/Empower.php` |
| 441.1.c.1 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-41-empower.md`, `.agent/database.md`, `src/Plugin/Riftbound/Ast/Grammar/PermissionModifierParser.php` |
| 441.2 | “Empowered” | 51 | 5 | 42 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-41-empower.md`, `tests/Api/GameSessionBattlefieldsTest.php` |
| 441.2.a | — | 32 | 8 | 19 | 5 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php` |
| 441.3 | Empowering | 5 | 0 | 2 | 3 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 441.3.a | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Game/Action/Empower.php`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `.agent/database.md` |
| 442 | Disempower | 15 | 2 | 8 | 5 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/mesures.md` |
| 442.1 | Disempowering | 5 | 4 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 443 | Skip | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` |
| 443.1 | Skipping | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 443.1.a | Skip | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php` |
| 443.1.b | Skip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php` |
| 443.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php` |
| 443.2.a | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 443.4 | Skip | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php` |
| 444 | Pay | 222 | 17 | 158 | 47 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php` |
| 444.1 | Paying | 52 | 16 | 31 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 444.2 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`, `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 444.2.a | — | 106 | 8 | 59 | 39 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 444.2.c | — | 124 | 13 | 94 | 17 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 444.3 | Pay | 2 | 0 | 1 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 446 | Moving | 4 | 1 | 2 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 446.1 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`,… |
| 446.2 | — | 6 | 5 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 446.3 | Moving | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 446.3.a | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 446.3.c | Moving | 8 | 2 | 5 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 447 | Moving | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 447.2 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php`,… |
| 447.2.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 447.2.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 447.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 449 | Spells | 34 | 3 | 22 | 9 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 449.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 449.2 | Units | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 450 | — | 32 | 3 | 24 | 5 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 451 | Units | 6 | 0 | 4 | 2 | `docs/tasks/task-53-return-et-move-d-effet.md`, `.agent/mesures.md`, `CLAUDE.md` |
| 452 | Units | 7 | 0 | 5 | 2 | `docs/tasks/task-53-return-et-move-d-effet.md`, `.agent/mesures.md`, `CLAUDE.md` |
| 453 | — | 87 | 11 | 63 | 13 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-37-move-completed.md` |
| 454 | — | 17 | 3 | 12 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `.agent/mesures.md` |
| 455 | — | 14 | 10 | 0 | 4 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 456 | Recalls | 17 | 5 | 11 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 456.1 | — | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 456.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 457 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 457.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 458 | — | 15 | 2 | 12 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `.agent/mesures.md` |
| 458.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 459 | Combat | 3 | 0 | 1 | 2 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 460 | — | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 460.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 461 | Combat | 11 | 2 | 8 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 461.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 461.2 | — | 5 | 0 | 4 | 1 | `.agent/moteur.md`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 461.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 462 | Combat | 3 | 0 | 2 | 1 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 462.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.b | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 463 | The Steps of Combat | 20 | 1 | 16 | 3 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 464 | Step 1: The Combat Showdown Step | 10 | 3 | 5 | 2 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-31-card-scorer.md` |
| 464.1 | Combat | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 464.2 | — | 7 | 2 | 4 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 464.2.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 464.2.c | — | 25 | 3 | 18 | 4 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `.agent/ai.md`, `.agent/moteur.md` |
| 464.2.c.1 | — | 38 | 5 | 28 | 5 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `.agent/moteur.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 464.2.c.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 464.2.c.2 | — | 8 | 3 | 4 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 464.2.c.3 | — | 50 | 6 | 36 | 8 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 464.2.c.3.a | — | 22 | 1 | 14 | 7 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 464.2.d | — | 11 | 1 | 7 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 464.2.e | — | 3 | 0 | 2 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 464.2.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465 | Step 2: The Combat Damage Step | 15 | 4 | 10 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`,… |
| 465.1 | — | 14 | 0 | 11 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Api/GameSessionShowdownTest.php` |
| 465.2 | — | 17 | 0 | 11 | 6 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 465.2.a | — | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/document/deck-analyse/kpi-board.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.b | — | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 465.2.c | — | 22 | 0 | 17 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 465.2.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.c.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.c.2 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 465.2.c.3 | Units | 8 | 1 | 7 | 0 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.c.4 | Units | 13 | 1 | 10 | 2 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.c.5 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.c.6 | — | 3 | 1 | 1 | 1 | `tests/Plugin/Riftbound/Game/Layers/GrantableKeywordsTest.php`, `docs/tasks/task-54-tank.md` |
| 465.2.c.10 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.d | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.3 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466 | Step 3: The Resolution Step | 21 | 3 | 12 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php` |
| 466.1 | — | 17 | 2 | 12 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `.agent/mesures.md` |
| 466.1.a | — | 4 | 1 | 2 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 466.1.a.1 | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 466.1.a.2 | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 466.2 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `.agent/moteur.md`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 466.3 | — | 32 | 2 | 22 | 8 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.3.a | — | 13 | 0 | 10 | 3 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.3.b | — | 7 | 0 | 5 | 2 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.3.c | Units | 18 | 1 | 13 | 4 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php`,… |
| 466.3.d | — | 23 | 3 | 14 | 6 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 466.5 | — | 15 | 1 | 11 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 466.5.a | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `.agent/database.md`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 466.5.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.5.d | Establishing Control | 13 | 2 | 8 | 3 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.5.e | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 466.7 | — | 15 | 4 | 10 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 466.7.a | — | 16 | 2 | 13 | 1 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.7.b | — | 5 | 1 | 3 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php`,… |
| 467 | Scoring | 3 | 2 | 1 | 0 | `docs/PROJECT_GUIDELINES.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 468 | Scoring | 6 | 0 | 6 | 0 | `docs/PROJECT_GUIDELINES.md`, `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 468.1 | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 469 | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 469.1 | Conquer | 79 | 5 | 60 | 14 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 469.2 | Hold | 51 | 4 | 45 | 2 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php` |
| 470 | — | 35 | 6 | 24 | 5 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 471 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 471.1 | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php` |
| 471.1.a.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 471.1.b | — | 19 | 1 | 15 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 471.1.b.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 471.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/ScoreHolds.php` |
| 472 | — | 25 | 6 | 18 | 1 | `.agent/mesures.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 473 | Layers | 56 | 0 | 49 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 474 | — | 1 | 0 | 1 | 0 | `docs/PROJECT_GUIDELINES.md` |
| 475 | — | 3 | 0 | 3 | 0 | `docs/PROJECT_GUIDELINES.md` |
| 476 | — | 38 | 2 | 28 | 8 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 476.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 476.2 | — | 3 | 0 | 2 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md` |
| 476.3 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-25-became-mighty.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 477 | — | 28 | 3 | 22 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`,… |
| 477.1 | — | 16 | 0 | 10 | 6 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 477.2 | — | 122 | 10 | 98 | 14 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.2.b | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/Game/Layers/EffectLayer.php`,… |
| 477.3 | — | 91 | 5 | 70 | 16 | `.agent/mesures.md`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 477.3.a | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 477.3.b | — | 27 | 0 | 17 | 10 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.3.c | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.3.d | Might Bonuses | 5 | 0 | 1 | 4 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 477.3.e | — | 34 | 2 | 25 | 7 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 477.3.e.1 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 477.3.e.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php` |
| 477.3.e.2 | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `tests/Api/GameSessionOptionalCostTest.php`, `.agent/mesures.md` |
| 477.3.e.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php` |
| 478 | — | 20 | 0 | 9 | 11 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-43-static.md`, `.agent/mesures.md` |
| 479 | — | 26 | 0 | 12 | 14 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-43-static.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 479.2 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 480 | — | 60 | 0 | 50 | 10 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `.agent/database.md` |
| 480.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.1.a | Timestamps | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 480.1.b | Timestamps | 2 | 0 | 2 | 0 | `.agent/database.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 480.2 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.3 | — | 21 | 0 | 19 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php` |
| 481 | Modes of Play | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/PROJECT_GUIDELINES.md`, `src/Plugin/Riftbound/Game/GameMode.php` |
| 483 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/GameMode.php` |
| 483.1 | Number of Players | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 483.7 | First Turn Process | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php` |
| 485 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 485.1 | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 485.3 | Victory Score | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.4 | Battlefield Count | 21 | 2 | 18 | 1 | `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 485.4.a | — | 23 | 4 | 19 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php`, `docs/getdesign.md` |
| 485.5 | Setup | 40 | 3 | 37 | 0 | `docs/getdesign.md`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.7 | First Turn Process | 66 | 2 | 63 | 1 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 486 | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 486.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 486.5 | Setup | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 487.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 487.7 | First Turn Process | 5 | 0 | 5 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php` |
| 488.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 488.7 | First Turn Process | 4 | 0 | 4 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 489.7 | First Turn Process | 4 | 0 | 4 | 0 | `.agent/moteur.md`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 649 | Conceding | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 701 | Buffs | 10 | 0 | 5 | 5 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `.agent/mesures.md`, `.agent/moteur.md` |
| 702 | Buffs | 5 | 0 | 3 | 2 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 702.2 | Buffs | 9 | 0 | 6 | 3 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/mesures.md` |
| 702.2.a | — | 11 | 3 | 5 | 3 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 702.2.b | Spending | 65 | 11 | 43 | 11 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-26-spend-buff.md`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php` |
| 702.2.b.1 | — | 43 | 7 | 29 | 7 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `tests/Plugin/Riftbound/Game/Action/BuffTest.php` |
| 702.2.b.2 | — | 29 | 7 | 16 | 6 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.3 | — | 35 | 3 | 24 | 8 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `.agent/database.md` |
| 702.3.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/BuffTest.php` |
| 703 | — | 32 | 1 | 25 | 6 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 704 | Buffs | 27 | 0 | 18 | 9 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `.agent/plateau.md` |
| 704.1 | Buffs | 7 | 0 | 6 | 1 | `.agent/mesures.md`, `CLAUDE.md`, `docs/tasks/task-26-spend-buff.md` |
| 705 | — | 28 | 0 | 23 | 5 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 705.1 | Champions | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-26-spend-buff.md` |
| 706 | Mighty | 7 | 3 | 4 | 0 | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 707 | Mighty | 6 | 0 | 4 | 2 | `docs/PROJECT_GUIDELINES.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-25-became-mighty.md` |
| 708 | — | 24 | 2 | 16 | 6 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `.agent/mesures.md` |
| 709 | — | 90 | 6 | 64 | 20 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-25-became-mighty.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 710 | — | 24 | 1 | 17 | 6 | `docs/tasks/task-25-became-mighty.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 711 | — | 26 | 0 | 18 | 8 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 712 | Bonus Damage | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 713 | Bonus Damage | 6 | 0 | 6 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 715 | — | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 715.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 716 | Attachment | 7 | 0 | 4 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 718 | Attached | 18 | 0 | 18 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`,… |
| 718.1 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` |
| 718.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-board.md` |
| 718.3 | — | 53 | 4 | 43 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`,… |
| 718.4 | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 718.5 | Attached | 1 | 0 | 1 | 0 | `tests/Api/GameSessionBattlefieldsTest.php` |
| 718.5.a | Attached | 1 | 0 | 1 | 0 | `tests/Api/GameSessionBattlefieldsTest.php` |
| 718.5.c | Attached | 17 | 1 | 14 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 718.5.d | — | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 718.5.e | Attached | 26 | 2 | 21 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 718.5.f | — | 8 | 1 | 6 | 1 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `.agent/routing.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 719 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `.agent/plateau.md` |
| 719.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `.agent/plan-de-deck.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 719.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `.agent/database.md` |
| 719.3 | — | 45 | 3 | 35 | 7 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Api/GameSessionBattlefieldsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 719.3.a | — | 32 | 1 | 21 | 10 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.4 | — | 8 | 2 | 6 | 0 | `tests/Api/GameSessionBattlefieldsTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `.agent/routing.md` |
| 719.5 | — | 45 | 1 | 35 | 9 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.5.a | — | 4 | 0 | 1 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 721 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Service/GameSetup/EffectTextIsInactiveUnlessAttachedTest.php` |
| 725 | Inactive | 1 | 0 | 0 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 728 | XP | 6 | 2 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json`,… |
| 729 | XP | 5 | 4 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 729.1.a | XP | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 730.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` |
| 730.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 731 | XP | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 733 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json` |
| 734 | Additional Turns | 3 | 2 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 735 | — | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 737 | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 738 | — | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 740 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md`, `docs/tasks/task-35-conditional-execute.md` |
| 740.1.a | — | 49 | 1 | 47 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 740.2.a | — | 55 | 4 | 37 | 14 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Game/Effect/Condition/UnitIsAlone.php`,… |
| 740.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/Condition/UnitIsAlone.php` |
| 742 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 749 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 750 | Making New Choices | 4 | 0 | 2 | 2 | `docs/getdesign.md`, `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-13-ux-combat-showdown-v15.md` |
| 752.1 | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 757 | — | 3 | 0 | 2 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-16-cibler-355-8.md` |
| 758 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php` |
| 758.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php` |
| 759 | Naming Cards, Types, and Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 762 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 800 | Keywords | 5 | 0 | 4 | 1 | `docs/tasks/task-01-vocabulaire-et-contrats.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `src/Plugin/Riftbound/CLAUDE.md` |
| 801 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 801.3.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 802 | — | 2 | 0 | 1 | 1 | `.agent/moteur.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 803 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 805 | Accelerate | 26 | 2 | 16 | 8 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`,… |
| 805.1 | — | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 805.1.a | — | 32 | 5 | 24 | 3 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 805.1.a.1 | — | 15 | 2 | 11 | 2 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php`, `docs/tasks/task-42-couts-additionnels.md` |
| 805.1.a.2 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `.agent/mesures.md` |
| 805.2 | — | 22 | 5 | 16 | 1 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 805.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 805.3 | — | 4 | 0 | 3 | 1 | `.agent/mesures.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 805.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php` |
| 805.5 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php` |
| 805.6 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 805.6.a | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 806 | Action | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `.agent/moteur.md`, `docs/tasks/task-29-capacites-activees.md` |
| 806.1 | — | 15 | 2 | 11 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 806.1.a | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 806.1.b | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c.2 | — | 19 | 1 | 16 | 2 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 806.2 | — | 8 | 0 | 6 | 2 | `docs/tasks/task-29-capacites-activees.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php` |
| 806.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php` |
| 806.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 806.4.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-29-capacites-activees.md` |
| 806.4.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 807 | Assault | 50 | 5 | 38 | 7 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php` |
| 807.1 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1.a | — | 11 | 3 | 8 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 807.1.b | — | 10 | 1 | 9 | 0 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`,… |
| 807.1.b.3 | — | 37 | 2 | 33 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 807.1.c | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-board.md`,… |
| 807.1.d.1 | — | 26 | 3 | 19 | 4 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.2 | — | 53 | 0 | 46 | 7 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 808 | Deathknell | 9 | 2 | 5 | 2 | `docs/tasks/task-57-temporary.md`, `tests/Api/GameSessionTargetTest.php`, `.agent/moteur.md` |
| 808.1.b.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `tests/Api/GameSessionTriggerTest.php` |
| 808.1.c | — | 7 | 0 | 6 | 1 | `.agent/moteur.md`, `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 808.1.d.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 808.1.d.2 | — | 27 | 1 | 23 | 3 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 808.1.d.3 | — | 43 | 3 | 36 | 4 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 808.2.a | — | 9 | 0 | 7 | 2 | `docs/tasks/task-40-emetteurs-de-combat.md`, `.agent/moteur.md`, `.agent/plateau.md` |
| 809 | Deflect | 25 | 1 | 18 | 6 | `tests/Api/GameSessionTargetTest.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 809.1.b.2 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php`,… |
| 809.1.b.3 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 809.1.c | — | 61 | 2 | 55 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 809.1.c.1 | — | 33 | 5 | 22 | 6 | `docs/tasks/task-42-couts-additionnels.md`, `tests/Api/GameSessionTargetTest.php`, `tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php` |
| 809.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php` |
| 809.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 809.3 | — | 7 | 0 | 5 | 2 | `.agent/mesures.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 810 | Ganking | 32 | 3 | 26 | 3 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `.agent/mesures.md`, `CLAUDE.md` |
| 810.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 810.1.b | — | 11 | 0 | 9 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 810.1.c | — | 4 | 2 | 2 | 0 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 810.1.c.1 | — | 15 | 0 | 10 | 5 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 810.1.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.2 | — | 56 | 3 | 46 | 7 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`,… |
| 810.3 | — | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 811 | Hidden | 8 | 1 | 3 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-28-ganking-ambush.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 811.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 811.1.b | — | 3 | 0 | 2 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 811.1.c | — | 5 | 0 | 4 | 1 | `.agent/moteur.md`, `.agent/plateau.md`, `docs/tasks/task-04-effets-et-triggers.md` |
| 811.1.c.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 811.1.c.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 811.1.d | — | 9 | 0 | 5 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `.agent/moteur.md`, `docs/tasks/task-04-effets-et-triggers.md` |
| 811.1.d.1 | — | 1 | 0 | 1 | 0 | `.agent/moteur.md` |
| 811.1.d.2 | — | 8 | 0 | 7 | 1 | `.agent/moteur.md`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 811.3 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 811.6 | — | 16 | 0 | 7 | 9 | `docs/tasks/task-28-ganking-ambush.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 812 | Legion | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 812.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 812.1.b.1 | Legion | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` |
| 813 | Reaction | 12 | 1 | 11 | 0 | `src/Plugin/Riftbound/Game/RefusalCode.php`, `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php`,… |
| 813.1 | — | 21 | 2 | 16 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 813.1.b | Reaction | 17 | 1 | 14 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 813.1.c | Reaction | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 813.1.c.1 | — | 40 | 4 | 34 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.c.2 | — | 20 | 1 | 17 | 2 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivation.php`,… |
| 813.2 | — | 12 | 0 | 9 | 3 | `docs/tasks/task-29-capacites-activees.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php` |
| 813.3 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 813.3.a | — | 8 | 0 | 6 | 2 | `docs/tasks/task-38-jouer-un-gear.md`, `.agent/moteur.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php` |
| 813.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 813.4.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 814 | Shield | 39 | 2 | 29 | 8 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`, `.agent/database.md` |
| 814.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MightKeyword.php` |
| 814.1.b | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 814.1.b.3 | — | 12 | 0 | 12 | 0 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardProfile.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 814.1.c | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-board.md`,… |
| 814.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-28-ganking-ambush.md`,… |
| 815 | Tank | 34 | 2 | 26 | 6 | `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `CLAUDE.md` |
| 815.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.b | — | 16 | 1 | 12 | 3 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 815.1.c | — | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.c.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.c.2 | — | 15 | 1 | 9 | 5 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 815.2 | — | 14 | 1 | 10 | 3 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`,… |
| 815.3 | — | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 816 | Temporary | 23 | 2 | 16 | 5 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 816.1 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `.agent/mesures.md` |
| 816.1.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 816.1.b | — | 47 | 4 | 40 | 3 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Api/GameSessionTemporaryTest.php`,… |
| 816.1.c | — | 14 | 0 | 12 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `docs/tasks/task-57-temporary.md`,… |
| 816.2 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-57-temporary.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`,… |
| 816.3 | — | 15 | 0 | 11 | 4 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 817 | Vision | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 818 | Equip | 19 | 1 | 12 | 6 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1 | Equip | 11 | 2 | 7 | 2 | `tests/Api/GameSessionEquipTest.php`, `.agent/mesures.md`, `CLAUDE.md` |
| 818.1.a | Equip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 818.1.b | Equip | 22 | 0 | 20 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 818.1.b.1 | Equip’s | 26 | 2 | 21 | 3 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 818.1.b.2 | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Ast/Index/ChainLink.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `.agent/plan-de-deck.md` |
| 818.1.c.2 | Equip | 29 | 2 | 21 | 6 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.2 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 818.2.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Action/Attach.php` |
| 818.3 | Equipped | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 818.4 | — | 2 | 0 | 2 | 0 | `tests/Api/GameSessionEquipTest.php` |
| 818.5 | Equip | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 819 | Quick-Draw | 20 | 1 | 10 | 9 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-38-jouer-un-gear.md`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php` |
| 819.1 | Quick-Draw | 9 | 1 | 6 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.d | Quick-Draw | 2 | 0 | 1 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php` |
| 820 | Repeat | 6 | 1 | 5 | 0 | `.agent/mesures.md`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` |
| 820.1 | Repeat | 4 | 0 | 3 | 1 | `.agent/mesures.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php` |
| 820.1.c.2 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 820.1.d | Repeat | 1 | 0 | 1 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundAdditionalCostShapeTest.php` |
| 820.1.d.1 | — | 4 | 0 | 3 | 1 | `.agent/mesures.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 820.2.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `.agent/mesures.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 820.3 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 821 | Weaponmaster | 5 | 1 | 1 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 821.1.b | Weaponmaster | 3 | 0 | 3 | 0 | `.agent/plan-de-deck.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `tests/Plugin/Riftbound/Ast/InteractionIndexTest.php` |
| 821.1.c | Weaponmaster | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 822 | Ambush | 19 | 2 | 14 | 3 | `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `.agent/mesures.md`, `CLAUDE.md` |
| 822.1 | Ambush | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 822.1.a | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 822.1.b | — | 59 | 7 | 43 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `docs/tasks/task-28-ganking-ambush.md`,… |
| 822.1.c | — | 7 | 1 | 3 | 3 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 822.1.d | Ambush | 3 | 0 | 1 | 2 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php` |
| 822.2 | — | 12 | 0 | 10 | 2 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php` |
| 822.3 | — | 37 | 3 | 27 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-28-ganking-ambush.md` |
| 822.3.a | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 822.4 | Ambush | 7 | 0 | 6 | 1 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`, `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php` |
| 823 | Hunt | 6 | 3 | 1 | 2 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 823.1.c.1 | Hunt | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 824 | Level | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCostFloorReader.php`,… |
| 824.1.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php`, `src/Plugin/Riftbound/Ast/Grammar/DynamicCostReductionParser.php` |
| 825 | Unique | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 826 | Backline | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Segmentation/JsonKeywordDictionaryLookup.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 826.3 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-board.md` |
| 827 | Empower | 30 | 5 | 21 | 4 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `tests/Plugin/Riftbound/Ast/VendettaKeywordAbilityTest.php`,… |
| 827.1 | Empower | 4 | 2 | 1 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1.a | Empower | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php`, `tests/Api/GameSessionBattlefieldsTest.php`, `.agent/routing.md` |
| 827.1.b | Empower | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 827.1.b.1 | — | 43 | 2 | 32 | 9 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php` |
| 827.1.c.1 | Empower | 60 | 12 | 39 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `docs/tasks/task-41-empower.md`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.1.c.2 | Empower | 7 | 1 | 2 | 4 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `.agent/mesures.md` |
| 827.2 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.2.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 827.4 | Empower | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 828 | Empowered | 38 | 3 | 27 | 8 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 828.1 | Empowered | 4 | 1 | 2 | 1 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 828.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 828.1.b.1 | — | 68 | 4 | 57 | 7 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php`, `docs/tasks/task-41-empower.md`,… |
| 828.1.c | — | 26 | 2 | 21 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php` |
| 828.1.d | — | 35 | 1 | 23 | 11 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `.agent/mesures.md` |
| 829 | Flow | 23 | 3 | 15 | 5 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` |
| 829.1 | Flow | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php` |
| 829.1.a | Flow | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md` |
| 829.1.b | — | 18 | 2 | 15 | 1 | `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 829.1.b.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-42-couts-additionnels.md` |
| 829.1.c.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-42-couts-additionnels.md` |
| 829.2 | Flow | 1 | 0 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md` |

## Citations vers un numéro que le règlement ne porte pas

Une par ligne, avec son fichier : c'est la seule section de ce rapport où le numéro de ligne compte, parce qu'il faut aller voir.

| Règle citée | Nature | Fichier | Ligne | Contexte |
|---|---|---|---|---|
| 180.1 | documentaire | `.agent/database.md` | 892 | - **`CardInstance::$isToken`** — « *cet objet est un token* » (180.1). C'est un… |
| 180.1 | documentaire | `.agent/mesures.md` | 3977 | celle-ci fait naître un Game Object que rien n'a joué et que personne ne tient… |
| 472.x | documentaire | `.agent/roadmap.md` | 202 | numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée — `472.x`… |
| 741.x | documentaire | `.agent/roadmap.md` | 203 | (20 occurrences, elles sont en 473-480 aujourd'hui), `741.x` pour « *alone* »… |
| 181.1 | documentaire | `.agent/roadmap.md` | 204 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 182.1.d | documentaire | `.agent/roadmap.md` | 204 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 184.5 | documentaire | `.agent/roadmap.md` | 204 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 355.2.a.1 | documentaire | `.agent/routing.md` | 567 | entrer à sa Base (355.2.a.1) et y être équipée, donc la question s'y pose à… |
| 169.10.c | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 512 | \| « to an **occupied** … battlefield » (Maduli) \| `lacksNamedConditions:… |
| 472.1.a.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 810 | VALEUR" (rule 472.1.a.1 : assignation de Might, pas un delta arithmétique… |
| 472.2.a | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 831 | 2.39), rule 472.2.a. A aussi révélé un bug distinct : la boucle de fusion de… |
| 181.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 938 | 181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un… |
| 182.1.d | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 938 | 181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un… |
| 184.5 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 939 | UNIT entre EXHAUSTED par défaut), 149.1 (le Gear entre READY par défaut), 184.5… |
| 741.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 1142 | draw 1." Réutilise TEL QUEL le concept "alone" (rule 741.1, existence négée "no |
| 466.2.b | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 1168 | 2.71, rule 466.2.b) — un compte d'ÉVÉNEMENTS (`eventId='held'`, scope |
| 460.2.c.2 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 2079 | 460.2.c.2 pour une catégorie source/cible. |
| 741.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 2095 | 741.1 : pour un objet quantifié existentiellement, "alone" ⟺ un compte de 1… |
| 480.5 | documentaire | `docs/PROJECT_GUIDELINES.md` | 227 | 2. **Sélection du Battlefield en setup** (rule 480.5) — chaque joueur choisit |
| 810.1.d | historique | `docs/tasks/task-28-ganking-ambush.md` | 260 | - **La 810.1.d et la 810.3 comme *référence*** : « *whether or not a unit has… |
| 355.2.a.1 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 287 | rien n'attachait : une unité peut entrer à sa Base (355.2.a.1) et y être… |
| 363.x | historique | `docs/tasks/task-43-static.md` | 13 | 363. Passive Abilities … (363.x : apply as long as the source is on the board… |
| 165.1 | historique | `docs/tasks/task-45-index-par-numero-de-regle.md` | 141 | `165. Rune Pools` n'a même pas de `165.1.`, donc sa ligne emprunte le `166.` —… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 94 | le `.md` actuel où il insère une règle `431.6`, renumérote `432–435` en… |
| 472.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 233 | \| `472.x` \| **20** \| les **couches** — 473-480 aujourd'hui, 472 étant la… |
| 741.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 234 | \| `741.x` \| **12** \| « alone » / « in combat » — 740.2.a et 741 les portent… |
| 464.1.b | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 269 | définisse** (`mighty`, `return`). Un test garde le seul écart connu… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 308 | qu'un Set produit — insérer `431.6`, renuméroter `432-435` → `433-436`,… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 319 | \| **ajoutée** \| **225** numéros, dont **431.6**, en §5 « à tarifer » \| |
| 815.1.c.5 | historique | `docs/tasks/task-54-tank.md` | 231 | son `#ecarte` (déjà repris dans le code : la 465.2.c.2 n'est plus écartée, la… |
| 183.1 | historique | `docs/tasks/task-57-temporary.md` | 186 | 4. **Un numéro de règle a été inventé puis corrigé** : la première rédaction… |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1646 | // couldn't..." - rule 181.1's trailing STATE modifier on the object |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1769 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1769 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1809 | // "Shadow Clone", "Gold" - rule 184.5's own Gold gear token) - joined |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1878 | // on the token (rule 181.1), not a separate grant effect. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1940 | // "exhausted" as a trailing state override (rule 181.1) - Gold gear |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1941 | // tokens (rule 184.5) are the only corpus case, since Gear defaults |
| 169.10.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2230 | // "play me TO AN OPEN battlefield" (rule 169.10.c: "Battlefields can |
| 169.10.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2244 | // 169.10.c defines as "unoccupied AND uncontrolled": so "occupied" is |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2582 | // from VictoryScoreValueNode, which is the fixed total needed to WIN (rule… |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` | 1617 | * replacement shape, rule 182.1.d/390.3), just reached from a different |
| 466.2.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/DynamicCostReductionParser.php` | 155 | // with this shape) - an EVENT count (rule 466.2.b's Hold |
| 464.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php` | 79 | // 359.3.f.4, rule 464.1.b for battlefields). |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 516 | // unit." (Convergent Mutation) - rule 472.1.a.1: assigning Might is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 585 | // 472.1.a.1's own worked example is literally "A unit's Might becomes |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 804 | // "becomes a copy of <target>" (rule 472.1.b) - the pronoun subject |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 1909 | // 182.1.d), just phrased with "enter ready" directly after the |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 330 | // already builds for Isolate (unl-124-219, rule 741.1: alone means no |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 863 | // "your score is within..." - rule 478.3's Victory Score constant, |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 889 | // Rule 741.1: "A unit is alone when there are no other |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 913 | // 741.1 "alone" predicate as the attacking/defending case just |
| 459.2.b.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 984 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 461.7.a | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 984 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1072 | // phrasing) - rule 741.3: "A unit is in combat if it is occupying |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1089 | // 741.3), modeled as its own NamedConditionId since the card text |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` | 168 | // (rule 182.1.d/390.3: a unit's default entry state), not a second |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/PlayCostAbilityParser.php` | 458 | // ready/exhausted" (rule 181.1's entry-state override) is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 697 | // friendly unit." (Convergent Mutation) - rule 472.1.a.1: Might |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 3499 | * "at the same location" for "alone", rule 741.1). Every option after |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 4337 | * "EXACTLY ONE enemy unit [at that location]" (rule 741.1: alone means |
| 472.2.a | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 589 | // 472.2.a: "Duplicating Rules Text from one Game Object to |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1579 | // game-level Victory Score modifier (rule 478.3), checked before |
| 460.2.c.2 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1700 | // shape) - overrides rule 460.2.c.2's Lethal Damage threshold for a |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1828 | // Consequently this is a FULL rule 472.1.b copy, so no copyScope - |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1984 | // rule 741.1 for 'alone': no other friendly units - the 'at the same |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php` | 544 | * defender designations as the combat ends, so the predicate rule 741.3 |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` | 107 | * Le rang du Battlefield visé, ou `null` pour la Base (355.2.a.1). |
| 464.1.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` | 999 | "description": "Changes an object's controller to the acting player (rule 189,… |
| 466.2.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 31 | "description": "A player Scores by gaining Control of a Battlefield they have… |
| 466.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 60 | "description": "A player Scores by maintaining Control of a Battlefield during… |
| 460.2 | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 257 | "description": "Damage is marked on unit(s); may be from combat assignment or… |
| 461.3.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 713 | "the player received either the Attacker or Defender designation and is the… |
| 461.3.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 715 | "description": "A player wins a Combat during the Resolution Step's Combat… |
| 461.3.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 741 | "the player received either the Attacker or Defender designation and is the… |
| 461.3.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 743 | "description": "The symmetric counterpart to combat_won (rule 461.3.b). Added… |
| 472.1.c | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1663 | "description": "Signals a Trait- or Ability-layer grant (rule 472.1.c, 472.2.b)… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1663 | "description": "Signals a Trait- or Ability-layer grant (rule 472.1.c, 472.2.b)… |
| 472.1.c | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1676 | "description": "Signals a Trait-layer set/replace (rule 472.1.c, e.g. \"A… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1691 | "description": "Signals an Ability-layer keyword/text grant (rule 472.2.b, e.g.… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1704 | "description": "Signals removal of a trait/ability (rule 472.2.b). Only 1… |
| 459.2 | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1759 | "description": "A unit gains the Defender designation during Combat (rules… |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php` | 251 | * Une unité peut entrer à sa Base (355.2.a.1) et y être équipée : la 719.3 met… |
| 118.1.a | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 98 | départ (le mulligan de 118.1.a), et le rune deck. |
| 101.2 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 101.4 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 472.x | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 100 | * révision antérieure du règlement numérotait les couches en `472.x` et le «… |
| 741.1 | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 101 | * `741.1`, et ces numéros ont bougé sans que rien ne rougisse. Les reprendre… |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 112 | // « *Changes an object's controller … rule 464.1.b for battlefields* ». La 464… |
| 464.1.b | structurelle | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 115 | 'gain_control' => ['464.1.b'], |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 298 | * Un desserrage nommé se garde des deux côtés : le jour où une révision recrée… |
| 118.1.a | documentaire | `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php` | 120 | // the mulligan of KPI 11 digs into what the hand left behind (rule 118.1.a),… |

## Ce que la grammaire ne sait pas classer

Un nombre de trois chiffres qui **tombe dans la plage du règlement** mais qu'aucune preuve n'accompagne — ni segment, ni mot annonceur, ni parenthèse de citation. C'est presque toujours un compte de mesure ; le lister plutôt que le jeter est ce qui permet d'en juger. Groupé par nombre, les dix plus fréquents en tête.

| Nombre | Occurrences | Un exemple |
|---|---|---|
| 117 | 94 | `.agent/database.md` — 117 — et `canBeginPlay()` répondrait non pour toujours. |
| 136 | 89 | `.agent/database.md` — `ChainItem` — **de LAQUELLE des deux listes de capacités de sa source ce rang parle**… |
| 422 | 85 | `.agent/database.md` — identifiant nommé, jamais `NULL`, et un identifiant hors de la liste fermée reste… |
| 100 | 62 | `.agent/mesures.md` — \| listes de corpus \| 86 / 95 \| **91 / 100** (écart **9**) \| |
| 444 | 57 | `.agent/moteur.md` — cette fonction associe UNE politique à un genre, et `Pay` en a déjà une (444, |
| 101 | 49 | `.agent/mesures.md` — \| `unsupported_keyword` \| 92 \| **101** \| |
| 116 | 47 | `.agent/mesures.md` — **ET 19 ET 116 DEPUIS LE 2026-08-27 — task-42, tranche 1, ACCELERATE (805).** C'est la |
| 103 | 42 | `.agent/mesures.md` — `unemitted_event` 103 → **108**, `unsupported_trigger` 75 → **78**, `unsupported_node`… |
| 111 | 42 | `.agent/mesures.md` — \| `unsupported_effect` \| 104 \| **111** \| |
| 409 | 40 | `.agent/moteur.md` — majuscules restent ceux du transport — authentification, payload, `409` de concurrence —… |
| 144 | 38 | `.agent/mesures.md` — **19 / 142 / 1 019 → 19 / 144 / 1 017**, et c'est la **sixième** fois qu'un refus… |
| 123 | 36 | `.agent/mesures.md` — rend **19 / 123 / 1 038** et son `--format=json` est **identique au byte** — mesuré en… |
| 363 | 35 | `.agent/mesures.md` — Mesuré sur tout le corpus : **363 déclenchements portent la forme plate, 179 la forme… |
| 205 | 35 | `.agent/mesures.md` — \| `Zed Look At The Moves` / `Garen` (le `[Assault 3]` de `Cleave`) \| 20,9 / **0-30**… |
| 353 | 35 | `.agent/moteur.md` — citée** change (`338.1.a` au lieu de `353`), ce que la puce `.rb-ruleref` de l'écran… |
| 102 | 33 | `.agent/mesures.md` — est postnominal et il le lit depuis toujours (102 artefacts du corpus) ; « *units have… |
| 709 | 32 | `.agent/database.md` — **Might qu'un Cleanup a CONSTATÉE** sur cet objet (709, voir… |
| 305 | 30 | `.agent/database.md` — porte aucune (un `pass`, 305), ou le profil n'en pondère aucune. Un nom rendu là… |
| 110 | 30 | `.agent/mesures.md` — **ET 19 ET 110 DEPUIS LE 2026-08-27 — task-41, tranche 3, l'EMPOWERED ABILITY (828).**… |
| 125 | 30 | `.agent/mesures.md` — \| `unsupported_effect` \| 119 \| **125** \| |
| 195 | 29 | `.agent/mesures.md` — descend est celle qu'on visait : `unsupported_keyword` **224 → 195**, et `tank` (815)… |
| 200 | 29 | `.agent/mesures.md` — \| `unsupported_keyword` \| 195 \| **200** (`grant_keyword:*` ×5 entre) \| |
| 201 | 29 | `.agent/mesures.md` — \| temps \| **201,5 s** (2,86 partie/s) \| **466,7 s** (2,47 partie/s) \| |
| 118 | 28 | `.agent/mesures.md` — \| `unsupported_effect` \| 118 \| **119** \| |
| 108 | 26 | `.agent/mesures.md` — `unemitted_event` 103 → **108**, `unsupported_trigger` 75 → **78**, `unsupported_node`… |

## Le `CLAUDE.md` racine ne doit citer aucun numéro

C'est une règle du dépôt, écrite dans ce fichier même : « *le moment où la racine explique ce que fait telle règle numérotée, un second jeu hérite d'une affirmation qui est fausse pour lui* ».

**175 écarts**, listés et **non corrigés ici** — les reprendre est un travail de rédaction, pas de recensement.

| Ligne | Règle | Contexte |
|---|---|---|
| 148 | 136 | # Effect Text (rule 136) became its own artifact section that day, and **6 |
| 302 | 116 | # A SESSION ALWAYS STOPS AT RULE 116, whatever its seats hold. The Mulligan is a player decision |
| 303 | 117 | # and a session that took it for a human seat would not be that player's game, so rule 117 is a |
| 304 | 118 | # STEP of the match, applied seat by seat on a Boardgame reread from a snapshot. Rule 118 stays |
| 319 | 416.5 | # not do, and why no snapshot written before it would have been replayable. Rule 416.5's random |
| 346 | 305 | # on a player, whose only legal action is rule 305. `.agent/moteur.md` names what each position |
| 356 | 485.7 | # being averaged inside one, because 485.7 gives the seat going second an extra rune and the |
| 412 | 137 | # après `on_board` : `might_bonus` (137) entre dans le vocabulaire fermé, et `uniform` est exhaustif |
| 472 | 440 | # dictionaries (Keyword/Effect/Event), because `[Burn 1]` is a game action (rule 440) and |
| 508 | 810 | # APPLIQUER Ganking (810) par `StandardMove`, donc le compilateur cesse de refuser une carte qui le |
| 515 | 415.3.a | # `ReadyAll` n'appliquait la 415.3.a qu'aux zones du joueur et JAMAIS à sa garnison, donc depuis la |
| 521 | 822 | # LA TRANCHE 2 DE LA MÊME TASK REFAIT LE MÊME MOUVEMENT, à la carte près : Ambush (822) est appliqué |
| 527 | 383.3.b | # (2026-08-26) : la 383.3.b fait du coût écrit en TÊTE d'une capacité déclenchée le coût de la |
| 528 | 383.3.b.1 | # CAPACITÉ, payé pour la finaliser (383.3.b.1) et non exécuté à la résolution. `Traveling Merchant` |
| 533 | 383.3.a | # font refuser plus profond — le comportement voulu. Les « you may » de la 383.3.a restent HORS |
| 540 | 337.2 | # (337.2 le met dans la même phrase que l'unité, 359.2.d dit où il arrive), donc les 115 Gear du |
| 540 | 359.2.d | # (337.2 le met dans la même phrase que l'unité, 359.2.d dit où il arrive), donc les 115 Gear du |
| 552 | 359.3.d | # (2026-08-26) fait ÉVALUER le « if » d'une carte au rang de son instruction (359.3.d), quand le |
| 553 | 740.2.a | # règlement NOMME la condition — ici « alone », que la 740.2.a définit comme terme de carte. Rien |
| 563 | 708 | # CHACUNE POUR UNE RAISON DIFFÉRENTE — « is Mighty » (708) n'a qu'une carte au corpus et c'est un |
| 565 | 190 | # ⚖️ n°1) ; « controls » (190) n'a aucune forme propre, les seize `existence` restantes demandant un |
| 571 | 108.3 | # condition compile enfin (`ChampionZoneIsEmpty`, 108.3, la seule autre `existence` qu'un plateau |
| 574 | 359.3.e.14 | # `conditional` mais la LIAISON de la 359.3.e.14 — « it » désigne la cible déjà choisie d'un pas |
| 580 | 464.2.c.3 | # `gains_attacker_designation` et `gains_defender_designation` (464.2.c.3) sur la TRANSITION du |
| 581 | 383.4.e | # marqueur — gagner un marqueur qu'on n'avait pas EST « la première fois » de la 383.4.e, donc zéro |
| 586 | 355.9.b | # CIBLE (`targeting_effect: deal_damage:filter:namedConditions` 0 → 7), le « here » de la 355.9.b |
| 589 | 383.2.a | # IL NE PORTE QUE SUR DES ÉVÉNEMENTS (383.2.a) : « attaquer OU défendre » n'est pas une logique, |
| 599 | 469.1 | # (2026-08-26) : `conquered` (469.1) et `combat_won` (466.3) — les douzième et treizième de |
| 599 | 466.3 | # (2026-08-26) : `conquered` (469.1) et `combat_won` (466.3) — les douzième et treizième de |
| 610 | 466.3.c | # LOCALITÉ (466.3.c : ce sont les objets qui HÉRITENT du fait), les participants sont ceux à qui il |
| 615 | 470 | # ⚠️ UN CONQUER REFUSÉ AU FINAL POINT CRIE QUAND MÊME, tranché à la règle : la 470 refuse un |
| 617 | 471.1.b | # lieu — là où la 471.1.b refuse seulement de « GAIN A POINT through a Conquer ». Sans quoi « when I |
| 626 | 383.3.d | # (383.3.d) a son producteur, donc LES NEUF attentes de `docs/getdesign.md` §12.12 en ont un — ce |
| 631 | 808.2.a | # 808.2.a décrivant deux Deathknell d'un MÊME permanent. Politique CPU `offer_order`, l'aveu le plus |
| 635 | 355.5.b | # c'est un MOMENT que le Process of Play ne savait pas offrir. La 355.5.b fait désigner la cible |
| 636 | 383.3 | # d'une capacité DÉCLENCHÉE quand la 383.3 pose son item — l'item reste Pending, son contrôleur |
| 646 | 141.1.a.1 | # SOURCE — et il lit une LOCATION (141.1.a.1, « a Battlefield OR THEIR BASE ») là où le nom de |
| 648 | 346 | # 1.25 (`SuspensionStage::Target`). ⚠️ ET LA 346 A DÛ ÊTRE ÉCRITE : la Chain qui se vide pendant un |
| 744 | 809.3 | # une CARACTÉRISTIQUE (809.3), lue comme un mot-clef de Might l'est depuis la task-23, à un mot |
| 841 | 828 | # des Dependent Abilities de la 828 (routées ailleurs), 12 des 38 restantes ont une condition non |
| 862 | 807.1.d.1 | # marque, 807.1.d.1), au Battlefield AVEC elle (+1, 807.1.b.3), et à la BASE (Might imprimée |
| 862 | 807.1.b.3 | # marque, 807.1.d.1), au Battlefield AVEC elle (+1, 807.1.b.3), et à la BASE (Might imprimée |
| 868 | 429 | # LE HANDLER `add_resource` (429) NE DÉPLACE AUCUNE COLONNE et c'est la HUITIÈME façon de bouger |
| 874 | 429.2 | # LA 429.2 EST LA VOIE, ET C'EST LE MOUVEMENT DE LA 337.2 UNE TROISIÈME FOIS : une capacité activée |
| 874 | 337.2 | # LA 429.2 EST LA VOIE, ET C'EST LE MOUVEMENT DE LA 337.2 UNE TROISIÈME FOIS : une capacité activée |
| 876 | 338.1.a | # jamais ouvrir la fenêtre de la 338.1.a ni celle de la 347.1 — le mouvement que la task-29 tranche |
| 876 | 347.1 | # jamais ouvrir la fenêtre de la 338.1.a ni celle de la 347.1 — le mouvement que la task-29 tranche |
| 883 | 338.1.a | # « où chercher ensuite » se referme SANS QU'UNE SEULE de ses cartes n'ouvre `338.1.a` ou `347.1` — |
| 883 | 347.1 | # « où chercher ensuite » se referme SANS QU'UNE SEULE de ses cartes n'ouvre `338.1.a` ou `347.1` — |
| 896 | 383.3.a | # LE « you may » DE LA 383.3.a A SON PRODUCTEUR (task-52, tranche 1, 2026-08-31), et c'est la |
| 907 | 444.2.c | # — même genre, même `detail` {energy, power}, mêmes `add:` de la 444.2.c — plus DEUX actions dans |
| 908 | 383.3.a | # la même offre, `basecost:pay:{instance}` (383.3.a, offerte SEULEMENT si le pool couvre) et |
| 909 | 383.3.a.2 | # `basecost:decline:{instance}` (383.3.a.2, TOUJOURS offerte). C'est le mouvement de la task-39 |
| 912 | 444 | # l'inverse de la 444 — payer sans demander déciderait « oui » à la place du contrôleur. Et la |
| 913 | 444.2.a | # sortie « non » n'est PAS un `unplay:` : la 444.2.a défait un ACTE DE JEU (358.5), or personne n'a |
| 913 | 358.5 | # sortie « non » n'est PAS un `unplay:` : la 444.2.a défait un ACTE DE JEU (358.5), or personne n'a |
| 914 | 383.3.a.2 | # joué cette capacité — la 383.3.a.2 la retire de la Chain et la déclare « to have not triggered ». |
| 922 | 808.1.d.3 | # `GameEvent::looksBack()` ne concède le look-back qu'à `permanent_killed` (808.1.d.3). Elle |
| 927 | 383.3.a.2 | # ici — ce qu'on décide porte sur la CAPACITÉ, que la 383.3.a.2 retire sans que la carte bouge |
| 928 | 377.3.a.1 | # (377.3.a.1). Le navigateur compose depuis `chain.items[]`, là où `unplay:` est déjà composé ; |
| 947 | 359.3.e.9 | # (359.3.e.9) le vocabulaire d'une DÉCISION — la 359.3.e ne connaît qu'une instruction IGNORÉE |
| 947 | 359.3.e | # (359.3.e.9) le vocabulaire d'une DÉCISION — la 359.3.e ne connaît qu'une instruction IGNORÉE |
| 948 | 383.3.a.1 | # faute de cible, et la 383.3.a.1 dit que la décision porte sur la CAPACITÉ et jamais sur une |
| 949 | 383.3.a | # cible. Les deux cartes que l'enveloppe ouverte ferait entrer le confirment : l'une est un 383.3.a |
| 951 | 359.3.d | # dont le « you may » se décide à la résolution (359.3.d). |
| 956 | 124.1 | # `return` (124.1) ET LE `move` D'EFFET (449) DÉPLACENT LA PREMIÈRE COLONNE, ce qui n'était plus |
| 956 | 449 | # `return` (124.1) ET LE `move` D'EFFET (449) DÉPLACENT LA PREMIÈRE COLONNE, ce qui n'était plus |
| 967 | 355.8 | # de « sans handler » à « écrit, inatteignable (355.8) », avec leurs règles 420 et 124.1. |
| 967 | 420 | # de « sans handler » à « écrit, inatteignable (355.8) », avec leurs règles 420 et 124.1. |
| 967 | 124.1 | # de « sans handler » à « écrit, inatteignable (355.8) », avec leurs règles 420 et 124.1. |
| 968 | 454 | # ⚠️ ET `return` N'A AUCUNE GAME ACTION : la 454-458 ne couvre que le Recall (toujours vers la Base, |
| 968 | 458 | # ⚠️ ET `return` N'A AUCUNE GAME ACTION : la 454-458 ne couvre que le Recall (toujours vers la Base, |
| 969 | 456 | # et la 456 dit qu'un Recall n'est PAS un Move), donc le handler cite le FAIT — la 124.1, le |
| 969 | 124.1 | # et la 456 dit qu'un Recall n'est PAS un Move), donc le handler cite le FAIT — la 124.1, le |
| 972 | 450 | # LE `move` D'EFFET PASSE PAR `StandardMove` ET N'EN ÉCRIT PAS UN SECOND : Contested (450), |
| 973 | 451 | # Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` |
| 973 | 452 | # Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` |
| 973 | 453 | # Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` |
| 973 | 719.3.a | # Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` |
| 974 | 144.1 | # sont GRATUITS ; ce qui diffère est nommé par sa règle — la 144.1 (le moment), la 144.2/420.3.a |
| 974 | 144.2 | # sont GRATUITS ; ce qui diffère est nommé par sa règle — la 144.1 (le moment), la 144.2/420.3.a |
| 974 | 420.3.a | # sont GRATUITS ; ce qui diffère est nommé par sa règle — la 144.1 (le moment), la 144.2/420.3.a |
| 975 | 144.4 | # (l'épuisement) et la 144.4 (les destinations) bornent un geste DISCRÉTIONNAIRE, pas une |
| 977 | 108.7 | # déplacé (la main de son PROPRIÉTAIRE, 108.7 ; la Base de son contrôleur), donc rien à stocker — un |
| 983 | 815 | # `[Tank]` (815) CHANGE L'ASSIGNATION DES DÉGÂTS (465.2.c) ET NON LE MIGHT, la QUATRIÈME famille de |
| 983 | 465.2.c | # `[Tank]` (815) CHANGE L'ASSIGNATION DES DÉGÂTS (465.2.c) ET NON LE MIGHT, la QUATRIÈME famille de |
| 999 | 180 | # `create_token` (180-187) FAIT NAÎTRE UN OBJET QUI N'A PAS DE CARTE, la HUITIÈME façon de bouger |
| 999 | 187 | # `create_token` (180-187) FAIT NAÎTRE UN OBJET QUI N'A PAS DE CARTE, la HUITIÈME façon de bouger |
| 1007 | 439 | # « sans handler » à « EXÉCUTABLE », règle 439. |
| 1011 | 439.2.b | # 439.2.b dit qu'un objet créé « is not played », donc ni Chain ni Process of Play. AUCUN événement |
| 1017 | 184.1 | # imprime « play a Gold gear token EXHAUSTED », c'est-à-dire une 184.1 en toutes lettres. Dériver de |
| 1018 | 359.2.d | # la 359.2.d (un gear entre PRÊT) aurait rendu ce Gold tapable le tour même, donc PLUS que la carte. |
| 1024 | 186.1 | # (`CardInstance::$isToken`, `Boardgame::$tokensCreated`), et la 186.1 (« un token hors du Board |
| 1025 | 124.1 | # CESSE d'exister ») vit UNE fois, au point de passage unique de la 124.1 que `Kill`, `Discard`, |
| 1028 | 355.10.d | # LES DETERMINERS `self` ET `each` (355.10.d) AGISSENT SANS DÉSIGNER, et c'est la NEUVIÈME façon |
| 1042 | 827.1.b.1 | # citée n'est PAS celle du cadrage : la 827.1.b.1 le dit pour `[Empower]`, la règle GÉNÉRALE est la |
| 1043 | 355.10.d | # 355.10.d (« programmatically selected … rather than chosen »). Le resserrement `namesItsSource()` |
| 1045 | 359.3.e.14 | # `role: self` reste refusé (359.3.e.14). ⚠️ Et DEUX effets entrent là où le cadrage en nommait un : |
| 1050 | 355.8 | # qui énumère déjà les candidates de la 355.8. C'est `#jamais-deux-listes` appliqué à un ENSEMBLE |
| 1052 | 809.1.c | # appliqué, la 809.1.c ne taxant qu'un CIBLAGE. `EffectStep` gagne sa CINQUIÈME façon de porter |
| 1054 | 359.3.e | # instruction ignorée (la 359.3.e ne connaît que des CIBLES devenues invalides) : l'instruction |
| 1057 | 355.10.b | # la 355.10.b fait de « all units at A battlefield » un ciblage DU battlefield, la 355.10.d dit que |
| 1057 | 355.10.d | # la 355.10.b fait de « all units at A battlefield » un ciblage DU battlefield, la 355.10.d dit que |
| 1063 | 355.13 | # est l'instruction EXÉCUTÉE. Ce qui reste refusé est nommé et mesuré : `up_to` 7 (355.13), |
| 1072 | 816 | # `[Temporary]` (816) EST UNE CAPACITÉ QUE LE RÈGLEMENT ÉCRIT ET QU'AUCUN ARTEFACT NE PORTE, la |
| 1074 | 816.1 | # la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie RIEN — ni la Might (807/814), |
| 1074 | 807 | # la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie RIEN — ni la Might (807/814), |
| 1074 | 814 | # la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie RIEN — ni la Might (807/814), |
| 1075 | 810 | # ni une permission de Move (810) ou de Play (822), ni l'assignation des dégâts (815) — il fait |
| 1075 | 822 | # ni une permission de Move (810) ou de Play (822), ni l'assignation des dégâts (815) — il fait |
| 1075 | 815 | # ni une permission de Move (810) ou de Play (822), ni l'assignation des dégâts (815) — il fait |
| 1076 | 383 | # PARTIR une capacité (383). 29 / 177 / 974 → 31 / 180 / 969, `inert` SEPT INCHANGÉ, listes de |
| 1085 | 315.2.a.1 | # vides du tour à recevoir un producteur depuis la task-04 : `beginning_phase_started` (315.2.a.1) |
| 1088 | 317.1.a | # toutes (`subject.object: any`, mesuré). Il ne reste qu'UNE tâche vide (317.1.a) ; les quatre… |
| 1107 | 816.1.b | # source que depuis cette task, et son premier occupant est LE RÈGLEMENT (816.1.b) plutôt qu'un nœud |
| 1112 | 323.5 | # `first_play_then_first_move` mène le token au Battlefield le tour même et le Combat le tue (323.5) |
| 1117 | 355 | # LES CHOIX DE L'ÉTAPE 2 (355) sont écrits depuis le 2026-09-04 (task-58) : la 355.5 compile en |
| 1117 | 355.5 | # LES CHOIX DE L'ÉTAPE 2 (355) sont écrits depuis le 2026-09-04 (task-58) : la 355.5 compile en |
| 1119 | 355.3 | # cible passe par le MÊME `requirement()` qu'une action — et la 355.3 (les modes à puces) est la |
| 1133 | 807 | # la tranche 1 de la task-23 (2026-08-25) fait APPLIQUER `[Assault X]` (807) et `[Shield X]` (814) |
| 1133 | 814 | # la tranche 1 de la task-23 (2026-08-25) fait APPLIQUER `[Assault X]` (807) et `[Shield X]` (814) |
| 1141 | 477.3 | # (« Give a unit +2 [M] this turn », 477.3), donc CINQ sorts entrent (12 → 17, 1 103 → 1 098) — |
| 1148 | 426 | # la tranche 3 de la task-23 (2026-08-25) écrit le handler `buff` (426) et son émetteur |
| 1167 | 355.8 | # ET DEPUIS LA 355.8, « JOUABLE » DÉPEND DU PLATEAU. Un sort qui cible est injouable quand rien |
| 1177 | 179 | # tient (179), et `ogn-180-298` demande un Power d'un domaine que les runes Mind du balayage ne |
| 1186 | 180 | # valaient 86 et 95 depuis que la task-55 fait `create_token` (180-187) le TROISIÈME mouvement de… |
| 1186 | 187 | # valaient 86 et 95 depuis que la task-55 fait `create_token` (180-187) le TROISIÈME mouvement de… |
| 1190 | 355.10.b | # et dans `AT_A_BATTLEFIELD_SPELLS` 2 → 3 (355.10.b). Les cinq autres entrantes de la task ne sont |
| 1194 | 815 | # la task-54 fait `[Tank]` (815) le PREMIER mouvement de cet écart en |
| 1201 | 355.8 | # d'autre — vise un GEAR (355.8) quand les deux plateaux du balayage ne portent qu'une UNITÉ. C'est |
| 1204 | 383.3.a | # la tranche 1 de la task-52 fait compiler le « you may » de la 383.3.a le 2026-08-31 — DEUX |
| 1207 | 429.2 | # `add_resource` (429.2) le même jour — QUATRE entrantes de chaque côté, l'ÉCART restant à 7 pour |
| 1236 | 477.2 | # task-23 (2026-08-25) : le nœud `modifier` de la couche **Ability** (477.2, « Give a unit |
| 1243 | 806.1 | # première carte exécutable du corpus à porter `[Action]` seul (806.1), donc la première qu'un |
| 1247 | 709 | # sans handler, sans carte qui entre : la task-25 (2026-08-25) écrit `became_mighty` (709), le |
| 1259 | 702.2.b | # dire : la task-26 (2026-08-25) écrit `Buff::spend()` (702.2.b) et son cri `buff_spent`, donc |
| 1267 | 704.1 | # pas exister aujourd'hui — sa règle n'est pas une Game Action 4xx et la 704.1 lui refuse une cible, |
| 1268 | 357.2 | # donc son premier appelant sera le COÛT de la 357.2 (task-29). Détail : |
| 1272 | 401 | # d'une capacité ACTIVÉE (399, 401-406), et les trois colonnes restent à 18 / 63 / 1 099. Le refus |
| 1272 | 406 | # d'une capacité ACTIVÉE (399, 401-406), et les trois colonnes restent à 18 / 63 / 1 099. Le refus |
| 1284 | 357.2 | # LES COÛTS NON STANDARD (357.2) déplacent la SECONDE colonne, et la tranche 2 de la task-29 |
| 1290 | 107.4.d | # main — un Legend est posé par le montage (107.4.d), un Gear n'est pas encore classé jouable… |
| 1290 | 351.1 | # main — un Legend est posé par le montage (107.4.d), un Gear n'est pas encore classé jouable… |
| 1293 | 107.4 | # BOARD (107.4), donc la 380 la vise — l'offre de la tranche 1 ne cherchait qu'à la Base et aux |
| 1293 | 380 | # BOARD (107.4), donc la 380 la vise — l'offre de la tranche 1 ne cherchait qu'à la Base et aux |
| 1296 | 338.1.a | # LES DEUX FENÊTRES (338.1.a, 347.1) ouvrent la tranche 3 de la même task et NE DÉPLACENT AUCUNE |
| 1296 | 347.1 | # LES DEUX FENÊTRES (338.1.a, 347.1) ouvrent la tranche 3 de la même task et NE DÉPLACENT AUCUNE |
| 1303 | 164.2 | # famille de la 164.2 généralisée, que le moteur joue déjà par un autre chemin (429.2). Détail : |
| 1303 | 429.2 | # famille de la 164.2 généralisée, que le moteur joue déjà par un autre chemin (429.2). Détail : |
| 1305 | 434 | # L'ATTACHE (434) DÉPLACE LA SECONDE COLONNE DE VINGT-DEUX, le plus gros mouvement depuis Assault |
| 1312 | 818.1 | # ACTIVÉE (818.1) et non un effet de Play. Et `[Equip]` n'a demandé AUCUNE ligne au chemin |
| 1314 | 818.1.c.2 | # capacités étaient déjà offertes et seul leur effet les refusait. La 818.1.c.2 le dit : |
| 1317 | 136 | # L'EFFECT TEXT (136) DEVIENT ACTIF SOUS ATTACHEMENT et ne déplace AUCUNE colonne — tranche 3 de la |
| 1319 | 136.2.b | # comptent pas : la tranche 2 avait transformé un silence EXACT (136.2.b rend la section inactive, |
| 1329 | 453 | # écrit `move_completed` (453) dans `StandardMove`, donc 18 / 85 / 1 077 — la seconde colonne perd |
| 1350 | 355.10.d | # par sa FORME de cible et non par son effet (`determiner:each` de la 355.10.d, `determiner:self`, |
| 1351 | 355.15 | # `filter:statComparisons`, `reference` de la 355.15…), donc chaque ligne dit son travail. |
| 1437 | 382 | # composition d'`order:{rangs}` (382, 383.3.d), la seule du dossier qui soit une |
| 1437 | 383.3.d | # composition d'`order:{rangs}` (382, 383.3.d), la seule du dossier qui soit une |
| 1439 | 117.1 | # l'inverse de `declared:` (117.1). ⚠️ Et l'INVERSION de la 340.1 y est éprouvée dans |
| 1439 | 340.1 | # l'inverse de `declared:` (117.1). ⚠️ Et l'INVERSION de la 340.1 y est éprouvée dans |
| 1457 | 355.5.b | # une capacité DÉCLENCHÉE qui demande sa cible (355.5.b) — la même attente que la 7a, |
| 1459 | 359.3.f.1 | # la Location de la source (359.3.f.1), et le clic qui vise. Zéro ligne de JS : le module |
| 1462 | 149.1 | # à la Base qui entre PRÊT (149.1, 359.2.d), son `[Equip]` dans le menu contextuel, et |
| 1462 | 359.2.d | # à la Base qui entre PRÊT (149.1, 359.2.d), son `[Equip]` dans le menu contextuel, et |
| 1463 | 137.3 | # l'attache qui fait MONTER la Might servie (137.3) — le premier plateau du dossier à |
| 1467 | 383.3.b | # d'une unité qui OUVRE une question (383.3.b, le premier de ce dossier), et les deux |
| 1556 | 164.2 | # tranche 4 (taper une rune, 164.2) `js-test` 73 → **90**, `js-e2e` 13 → **16** (deux parcours de |
| 1622 | 340.1 | `EffectExecutor` (task-04, rule 340.1 — it resolves a Chain Item's instructions and, since |
| 1624 | 473 | 473-480 — an object's current Might, recomputed on every read from printed characteristics, |
| 1624 | 480 | 473-480 — an object's current Might, recomputed on every read from printed characteristics, |
| 1631 | 477.3.b | snapshotting (477.3.b), dependency (478-479) and the Trait layer (477.1) have no producer and |
| 1631 | 478 | snapshotting (477.3.b), dependency (478-479) and the Trait layer (477.1) have no producer and |
| 1631 | 479 | snapshotting (477.3.b), dependency (478-479) and the Trait layer (477.1) have no producer and |
| 1631 | 477.1 | snapshotting (477.3.b), dependency (478-479) and the Trait layer (477.1) have no producer and |
