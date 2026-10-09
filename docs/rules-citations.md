# Qui cite quoi — les numéros de règles cités par ce dépôt

> **Fichier DÉRIVÉ, jamais corrigé à la main.**
> Régénérer : `make rules-index`. Vérifier : la même commande avec `--check`.
> Source : `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` (révision `2026-07-16`), 2381 numéros.

Il répond à la question qu'un diff de règlement laisse ouverte : **une règle a bougé, qu'est-ce que ça touche ?** Les trois natures ne demandent pas le même travail — une citation *structurelle* est un comportement à relire, une *documentaire* se renumérote mécaniquement, une *historique* ne se réécrit pas.

| Mesure | Valeur |
|---|---|
| Citations retenues | 56 588 |
| — structurelles | 5 904 |
| — documentaires | 36 036 |
| — historiques | 14 648 |
| Règles distinctes citées | 1 833 |
| Fichiers citants | 1 418 |
| Citations vers un numéro **inexistant** | 479 |
| Candidats que la grammaire ne classe pas | 9 939 |

## Par racine

| Racine | Citations |
|---|---|
| .agent | 64 |
| CLAUDE.md | 7 |
| docs | 16 881 |
| src/Plugin/Riftbound | 27 192 |
| tests/Api | 1 740 |
| tests/Plugin/Riftbound | 10 704 |

## Ce que la grammaire écarte, et sous quel nom

Chaque famille est **comptée** plutôt que crue : c'est la seule façon de dire qu'un tri de 49 825 occurrences brutes en a gardé 56 588.

| Masque ou rejet | Occurrences | Ce que c'est |
|---|---|---|
| carte | 24 833 | un identifiant de carte (`ogn-039-298`) — son suffixe est le numéro du set |
| tableau-de-mesure | 4 745 | une cellule d'une ligne de tableau à trois nombres nus ou plus |
| millier | 3 046 | un séparateur de milliers (« 1 072 cartes ») |
| date | 3 006 | une date `AAAA-MM-JJ` |
| pas-un-numero-du-reglement | 2 898 | un nombre hors de toute plage du règlement, sans preuve |
| unite | 101 | une unité collée (`px`, `ms`, `Mo`…) |
| code-http | 60 | un code HTTP (`assertStatusCodeSame(422)`) — le seul faux ami à porter un numéro RÉEL du règlement |
| pourcentage | 46 | un pourcentage |
| url | 15 | une adresse |
| flottant | 2 | un flottant PHP (`200.0`) — aucune règle ne porte un segment `0` |

## Les 25 règles les plus citées

**Ce classement est un résultat en soi** : ce sont les règles dont un changement coûte le plus cher, et elles ne sont pas celles qu'on aurait nommées de mémoire.

| Règle | Nom | Total | S | D | H | Fichiers en tête |
|---|---|---|---|---|---|---|
| 355.8 | — | 664 | 81 | 403 | 180 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 740.1.a | — | 494 | 67 | 370 | 57 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 422.1.a | — | 475 | 53 | 306 | 116 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php` |
| 411.1 | Game Actions | 451 | 70 | 297 | 84 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.f.1 | — | 439 | 57 | 342 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 419.3 | — | 408 | 30 | 271 | 107 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.15 | — | 402 | 17 | 330 | 55 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.3 | — | 394 | 69 | 225 | 100 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 419.1.a | — | 394 | 44 | 282 | 68 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 357.2 | — | 374 | 25 | 238 | 111 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 363 | — | 336 | 17 | 267 | 52 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 359.3.e.14 | — | 321 | 28 | 241 | 52 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.13 | — | 319 | 33 | 208 | 78 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.3 | — | 295 | 42 | 180 | 73 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 383.3.a | — | 294 | 28 | 173 | 93 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 359.3.e.6 | — | 292 | 24 | 220 | 48 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 444 | Pay | 286 | 22 | 173 | 91 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 377.2.b | — | 282 | 24 | 193 | 65 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 449.1 | — | 270 | 37 | 170 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.a | Play Effects | 249 | 28 | 182 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 247 | 12 | 177 | 58 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 355.2.a | — | 242 | 21 | 171 | 50 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 359.3.d | — | 242 | 37 | 154 | 51 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 436.1 | Predicting | 236 | 42 | 160 | 34 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.1 | — | 235 | 49 | 155 | 31 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |

## Toutes les règles citées

Par numéro. `S` / `D` / `H` sont les trois natures ; la colonne « Fichiers » en nomme au plus trois, et jamais une ligne — un numéro de ligne bouge à chaque paragraphe ajouté, donc un rapport ligne à ligne serait rouge en permanence. Le détail complet est dans `--format=json`, qui n'est pas suivi.

| Règle | Nom | Total | S | D | H | Fichiers |
|---|---|---|---|---|---|---|
| 000 | Golden and Silver Rules | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php` |
| 002 | — | 54 | 2 | 51 | 1 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 052 | Card | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 053.1 | — | 3 | 2 | 1 | 0 | `tests/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParserTest.php`, `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php` |
| 054 | — | 17 | 1 | 10 | 6 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 054.1 | — | 182 | 24 | 137 | 21 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 054.2 | — | 52 | 6 | 32 | 14 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php`,… |
| 056 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 056.2 | — | 20 | 4 | 10 | 6 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 100 | Game Concepts | 9 | 0 | 0 | 9 | `docs/tasks/task-101-les-nombres-derives.md`, `docs/tasks/task-10-ux-contrat-front.md`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` |
| 101 | Deck Construction | 45 | 1 | 3 | 41 | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md`, `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`,… |
| 102 | — | 25 | 0 | 3 | 22 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md`,… |
| 103 | — | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `tests/Api/GameSessionTriggerTest.php`,… |
| 103.1 | — | 16 | 3 | 12 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 103.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 103.1.b | — | 31 | 3 | 22 | 6 | `src/Plugin/Riftbound/Query/RiftboundCatalogFilter.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/getdesign.md` |
| 103.1.b.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`, `docs/rules-diff-2026-10-09.md` |
| 103.1.b.2 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 103.1.b.3 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.1.b.4 | — | 15 | 1 | 12 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 103.1.b.5 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.2 | A Main Deck of at least 40 cards | 29 | 3 | 26 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.a | Chosen Champion | 23 | 1 | 22 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md`, `docs/getdesign.md` |
| 103.2.a.1 | — | 28 | 1 | 27 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php`,… |
| 103.2.a.2 | — | 31 | 5 | 23 | 3 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.2.a.3 | — | 25 | 3 | 18 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`,… |
| 103.2.b | — | 73 | 7 | 60 | 6 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `docs/getdesign.md` |
| 103.2.b.1 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `.agent/database.md` |
| 103.2.b.2 | — | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.2.c | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d | — | 9 | 1 | 6 | 2 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md`,… |
| 103.2.d.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d.3 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php` |
| 103.2.e | — | 14 | 3 | 11 | 0 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`,… |
| 103.3 | Rune Deck | 9 | 1 | 8 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`, `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php` |
| 103.3.a | — | 28 | 2 | 26 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.3.a.1 | — | 14 | 0 | 14 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 103.3.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 103.4 | Battlefields | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolver.php` |
| 103.4.a | — | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.4.b | — | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentity.php` |
| 103.4.c | — | 14 | 4 | 10 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/rules-diff-2026-10-09.md`,… |
| 104 | Setup | 12 | 0 | 3 | 9 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/task-29-capacites-activees.md`,… |
| 105 | — | 14 | 0 | 1 | 13 | `docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md`, `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`,… |
| 106 | — | 26 | 2 | 15 | 9 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`,… |
| 107 | The Board | 36 | 0 | 23 | 13 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 107.1 | Bases | 14 | 2 | 9 | 3 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 107.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 107.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php` |
| 107.1.c | Permanents | 22 | 4 | 18 | 0 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 107.1.d | Permanents | 91 | 6 | 66 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 107.2 | Battlefield Zone | 25 | 1 | 17 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`, `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`,… |
| 107.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 107.2.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`, `src/Plugin/Riftbound/document/boardgame.md` |
| 107.3 | Facedown Zones | 25 | 0 | 14 | 11 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 107.3.a | — | 28 | 0 | 26 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 107.3.b | — | 36 | 7 | 23 | 6 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php`,… |
| 107.3.b.1 | — | 27 | 3 | 16 | 8 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 107.3.b.2 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md` |
| 107.3.c | — | 59 | 9 | 42 | 8 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.d | — | 13 | 0 | 9 | 4 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 107.3.e | — | 10 | 0 | 8 | 2 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.f | — | 20 | 2 | 14 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 107.4 | Legend Zone | 41 | 1 | 34 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.a | — | 1 | 0 | 1 | 0 | `tests/Api/GameSessionActivateTest.php` |
| 107.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php` |
| 107.4.c | — | 14 | 0 | 9 | 5 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.d | — | 29 | 1 | 16 | 12 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 107.4.d.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` |
| 108 | Non-Board Zones | 31 | 0 | 18 | 13 | `docs/tasks/task-109-le-parseur-du-reglement-riftbound-redescend-dans-son-plugin.md`, `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`,… |
| 108.1 | The Chain | 11 | 0 | 11 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 108.1.b | — | 4 | 0 | 0 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 108.2 | Trashes | 37 | 5 | 27 | 5 | `src/Plugin/Riftbound/Game/Effect/PlacementDestination.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 108.2.a | — | 73 | 7 | 54 | 12 | `src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.2.b | — | 21 | 6 | 7 | 8 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.2.d | — | 110 | 7 | 81 | 22 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php`,… |
| 108.3 | Champion Zones | 30 | 3 | 19 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `docs/tasks/task-43-static.md` |
| 108.3.b | — | 3 | 0 | 3 | 0 | `tests/Api/GameSessionChosenChampionTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 108.3.c | — | 10 | 0 | 6 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.c.1 | — | 20 | 3 | 11 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.d | — | 53 | 0 | 45 | 8 | `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.3.e | — | 29 | 4 | 18 | 7 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.4 | Main Deck Zones | 10 | 0 | 7 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.4.d | — | 5 | 0 | 5 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php` |
| 108.5 | Rune Deck Zones | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`,… |
| 108.5.d | — | 4 | 0 | 4 | 0 | `tests/Plugin/Riftbound/Game/Decision/PolicyViewIsolationTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.6 | Banishments | 23 | 2 | 13 | 8 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.6.a | — | 7 | 0 | 4 | 3 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 108.6.c | — | 6 | 0 | 5 | 1 | `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md`, `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md`,… |
| 108.6.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/.agent/routing.md` |
| 108.6.e | — | 10 | 1 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php`,… |
| 108.7 | The Hand | 202 | 22 | 144 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.7.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 108.7.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php` |
| 108.7.f | — | 1 | 0 | 0 | 1 | `docs/tasks/task-97-choisir-un-joueur.md` |
| 109 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`, `docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md`,… |
| 110 | — | 24 | 5 | 16 | 3 | `docs/getdesign.md`, `docs/tasks/task-98-la-charge-utile-dun-fait.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundStartGameSession.php` |
| 111 | — | 23 | 2 | 6 | 15 | `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md`,… |
| 112 | — | 14 | 2 | 7 | 5 | `docs/tasks/task-126-un-cout-optionnel-composite.md`, `docs/getdesign.md`,… |
| 113 | — | 32 | 0 | 2 | 30 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 113.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 114 | — | 14 | 0 | 6 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `docs/getdesign.md`,… |
| 115 | — | 31 | 2 | 22 | 7 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`,… |
| 115.1.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 115.1.c | — | 27 | 3 | 16 | 8 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 115.2 | — | 7 | 0 | 5 | 2 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 116 | — | 45 | 7 | 27 | 11 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php`, `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md`,… |
| 117 | — | 222 | 32 | 129 | 61 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 117.1 | — | 76 | 17 | 46 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionActionControllerTest.php`,… |
| 117.2 | — | 25 | 6 | 17 | 2 | `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`, `src/Plugin/Riftbound/Game/Action/Draw.php`,… |
| 117.3 | — | 27 | 3 | 21 | 3 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`,… |
| 118 | — | 56 | 9 | 26 | 21 | `docs/tasks/task-08-historique-replay-whatif.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 119 | Game Objects | 39 | 3 | 28 | 8 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 120 | — | 14 | 0 | 0 | 14 | `docs/tasks/task-124-la-pile-de-continuations.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 121 | — | 18 | 1 | 1 | 16 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 122 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 123 | Game Objects | 5 | 0 | 0 | 5 | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`, `docs/tasks/task-126-un-cout-optionnel-composite.md`,… |
| 124 | — | 104 | 24 | 69 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 247 | 12 | 177 | 58 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 124.2 | — | 13 | 0 | 12 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 125 | Cards | 12 | 0 | 0 | 12 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 126 | — | 23 | 0 | 0 | 23 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 127 | Ownership | 10 | 0 | 0 | 10 | `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md`,… |
| 127.1 | — | 150 | 23 | 102 | 25 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 128 | Privacy | 35 | 0 | 19 | 16 | `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 128.4 | Private | 14 | 2 | 10 | 2 | `src/Plugin/Riftbound/.agent/plateau.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php`,… |
| 128.6 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 129 | Back Side | 24 | 0 | 1 | 23 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 129.4 | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`, `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 130 | Front Side | 10 | 0 | 1 | 9 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 131 | Cost | 23 | 0 | 3 | 20 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`,… |
| 132 | Name | 33 | 0 | 8 | 25 | `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 132.1 | — | 33 | 0 | 26 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`,… |
| 132.3 | — | 12 | 0 | 10 | 2 | `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`, `docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md`,… |
| 132.4 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md` |
| 133 | Category | 2 | 0 | 0 | 2 | `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md` |
| 133.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` |
| 133.4 | Main Deck Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 133.4.a.2 | Unit | 12 | 1 | 7 | 4 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`,… |
| 133.5.a | Runes | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.7.a | Champion | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.7.b | Signature | 5 | 0 | 3 | 2 | `docs/getdesign.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 133.8 | Tags | 10 | 0 | 8 | 2 | `src/Plugin/Riftbound/Game/Play/OfferedAdditionalCost.php`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 133.8.a | Tags | 61 | 6 | 40 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 134 | Domain | 8 | 0 | 3 | 5 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`, `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md`,… |
| 135 | Rules Text | 18 | 0 | 3 | 15 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 135.2.b | Instructions | 33 | 1 | 24 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-81-les-couts-en-resolution.md`,… |
| 135.2.b.5.a | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 135.2.d.3 | — | 14 | 0 | 11 | 3 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`,… |
| 135.2.e.5 | — | 92 | 9 | 57 | 26 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.5.a | — | 10 | 0 | 7 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 135.2.e.5.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 135.2.e.6 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `src/Plugin/Riftbound/Game/Play/CardCost.php` |
| 135.2.e.6.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.6.c | — | 48 | 6 | 39 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 135.4 | — | 17 | 2 | 12 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 136 | Effect Text | 79 | 5 | 38 | 36 | `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.1 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Chain/AbilitySection.php`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.2 | Effect Text | 4 | 0 | 3 | 1 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`,… |
| 136.2.a | Effect Text | 3 | 0 | 1 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 136.2.b | Effect Text | 79 | 5 | 55 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 136.2.c | — | 57 | 5 | 46 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 136.2.d | Effect Text | 46 | 1 | 27 | 18 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 137 | Might Bonus | 80 | 4 | 51 | 25 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 137.1 | — | 25 | 1 | 19 | 5 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.2 | — | 34 | 2 | 27 | 5 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 137.3 | — | 55 | 2 | 42 | 11 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 137.3.a | — | 19 | 1 | 15 | 3 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.3.b | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 138 | Flavor Text | 9 | 0 | 0 | 9 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 139 | Illustration | 7 | 0 | 0 | 7 | `docs/tasks/task-103-filtrer-les-cartes-par-deck.md`,… |
| 140 | Units | 15 | 0 | 4 | 11 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 141 | Unit is | 11 | 0 | 3 | 8 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 141.1 | — | 47 | 7 | 40 | 0 | `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`, `src/Plugin/Riftbound/Game/Layers/PermissionRestrictions.php`,… |
| 141.1.a.1 | Units | 231 | 12 | 176 | 43 | `docs/tasks/task-43-static.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 141.1.a.4 | Units | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 142 | Damage | 38 | 5 | 14 | 19 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 142.2 | Damage | 11 | 2 | 7 | 2 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 142.3 | Damage | 3 | 0 | 0 | 3 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` |
| 142.4 | Damage | 10 | 0 | 5 | 5 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.a | Lethal Damage | 3 | 0 | 2 | 1 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.b | Lethal Damage | 167 | 14 | 123 | 30 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 142.4.c | — | 34 | 2 | 28 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php`,… |
| 142.5 | Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 143 | Units | 29 | 0 | 2 | 27 | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md`,… |
| 143.1 | Tag | 17 | 3 | 10 | 4 | `tests/Api/GameSessionBattlefieldsTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/.agent/routing.md` |
| 143.2 | Might | 5 | 0 | 2 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-27-en-garde-then-an-additional.md`,… |
| 143.2.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md` |
| 143.2.b | — | 15 | 1 | 10 | 4 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` |
| 143.2.b.1 | — | 9 | 1 | 7 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php` |
| 143.3 | Units | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php` |
| 143.3.a | — | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 143.3.b | Damage | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php` |
| 143.3.b.2 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 143.4 | Units | 1 | 0 | 1 | 0 | `tests/Api/GameSessionShowdownTest.php` |
| 143.4.a | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 144 | Units | 147 | 21 | 92 | 34 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 144.1 | — | 16 | 1 | 12 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-53-return-et-move-d-effet.md`,… |
| 144.1.a | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.b | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.c | — | 17 | 0 | 12 | 5 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 144.2 | Exhausting | 44 | 2 | 32 | 10 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-37-move-completed.md` |
| 144.3 | — | 27 | 2 | 12 | 13 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `docs/tasks/task-37-move-completed.md`,… |
| 144.3.c | — | 1 | 0 | 0 | 1 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md` |
| 144.4 | — | 109 | 9 | 67 | 33 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 144.4.a | Units | 39 | 5 | 25 | 9 | `tests/Api/GameSessionMoveCompletedTest.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 144.4.a.1 | Units | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` |
| 144.4.b | Units | 30 | 4 | 19 | 7 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.4.c | Ganking | 2 | 0 | 1 | 1 | `docs/tasks/task-76-is-stunned-et-cant-move-it.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.4.c.1 | Units | 32 | 2 | 23 | 7 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 145 | Units | 12 | 0 | 1 | 11 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 145.2 | — | 26 | 4 | 17 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 146 | Units | 5 | 0 | 0 | 5 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 146.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 147 | Gear | 6 | 0 | 0 | 6 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 148 | Gear | 21 | 0 | 1 | 20 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 148.1.a.1 | Gear | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php`,… |
| 148.1.a.4 | Gear | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 148.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` |
| 149 | Gear | 11 | 0 | 3 | 8 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 149.1 | Gear | 17 | 2 | 10 | 5 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 149.2 | Gear | 50 | 7 | 33 | 10 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 149.3 | — | 38 | 3 | 21 | 14 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 150 | Gear | 45 | 4 | 11 | 30 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`,… |
| 150.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php` |
| 150.2 | Equipment | 149 | 13 | 120 | 16 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 150.3 | Equipment | 4 | 2 | 0 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 150.4 | Equipment | 16 | 2 | 12 | 2 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 151 | Gear | 32 | 0 | 2 | 30 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 151.1 | Activated Abilities | 1 | 0 | 0 | 1 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` |
| 151.2 | — | 21 | 2 | 14 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 152 | Gear | 9 | 0 | 0 | 9 | `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md` |
| 152.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 152.2 | Non-Unit Gear | 4 | 1 | 2 | 1 | `docs/CARDAST.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 153 | Spells | 2 | 0 | 0 | 2 | `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md`,… |
| 154 | — | 9 | 0 | 1 | 8 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 155 | — | 13 | 0 | 0 | 13 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`,… |
| 156 | — | 8 | 0 | 0 | 8 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 157 | — | 20 | 0 | 0 | 20 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 158 | — | 9 | 0 | 0 | 9 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-43-static.md`,… |
| 158.2 | — | 19 | 1 | 16 | 2 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 159 | — | 16 | 0 | 0 | 16 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 159.2.a | Action | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.a.1 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b | Reaction | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b.3 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 160 | Runes | 35 | 0 | 2 | 33 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 161 | Rune | 24 | 0 | 1 | 23 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 161.1.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 161.2.b | — | 16 | 0 | 8 | 8 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 162 | Runes | 21 | 0 | 0 | 21 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 163 | Runes | 34 | 2 | 19 | 13 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 163.1 | Energy | 35 | 4 | 27 | 4 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 163.1.a | Energy | 21 | 2 | 16 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `docs/tasks/task-66-filtre-multi-domaines.md`, `docs/getdesign.md` |
| 163.2 | Power | 25 | 3 | 20 | 2 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 163.2.a | Power | 28 | 0 | 25 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 163.2.a.1 | Power | 1 | 0 | 0 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` |
| 163.2.b | — | 101 | 4 | 62 | 35 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `tests/Plugin/Riftbound/Game/UniversalPowerTest.php`,… |
| 164 | Basic Runes | 41 | 0 | 5 | 36 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 164.1 | — | 47 | 4 | 17 | 26 | `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 164.2 | — | 131 | 1 | 96 | 34 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md`,… |
| 164.2.a | — | 141 | 22 | 101 | 18 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 164.2.b | — | 172 | 16 | 110 | 46 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 164.2.b.1 | — | 27 | 6 | 19 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`, `tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php`,… |
| 165 | — | 31 | 0 | 1 | 30 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 166 | — | 45 | 0 | 12 | 33 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 166.1 | — | 19 | 1 | 18 | 0 | `docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md`, `docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md`,… |
| 166.2 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/getdesign.md`,… |
| 166.3 | Energy | 25 | 2 | 21 | 2 | `src/Plugin/Riftbound/.agent/routing.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 167 | — | 41 | 1 | 20 | 20 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 167.1 | — | 7 | 3 | 4 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`,… |
| 168 | — | 29 | 1 | 5 | 23 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 169 | Battlefields | 27 | 0 | 3 | 24 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 170 | Battlefields | 34 | 0 | 0 | 34 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 170.2.b | Battlefields | 10 | 3 | 7 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md`,… |
| 170.4 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 170.11 | Battlefields | 3 | 0 | 2 | 1 | `docs/tasks/task-122-trois-formes-de-passive.md`, `src/Plugin/Riftbound/Game/Effect/LocationFilter.php`,… |
| 170.11.a | — | 64 | 7 | 48 | 9 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 170.11.b | — | 3 | 0 | 3 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php` |
| 170.11.c | — | 53 | 7 | 34 | 12 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 171 | Battlefields | 68 | 1 | 2 | 65 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 172 | — | 22 | 0 | 7 | 15 | `docs/tasks/task-173-designer-partout.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 173 | Legends | 7 | 0 | 1 | 6 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 174 | Legends | 5 | 0 | 0 | 5 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-173-designer-partout.md`,… |
| 174.2 | Legends | 21 | 0 | 21 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.2.a | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.2.b | Legends | 11 | 0 | 11 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.3 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.4 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.5 | Legends | 2 | 0 | 0 | 2 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` |
| 174.6 | Legends | 4 | 0 | 2 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 174.7 | Legends | 4 | 0 | 0 | 4 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 174.8 | Legends | 17 | 2 | 5 | 10 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 175 | Legends | 8 | 0 | 0 | 8 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 176 | Legends | 6 | 0 | 1 | 5 | `docs/tasks/task-178-les-retours-du-test-en-live.md`,… |
| 177 | — | 8 | 0 | 0 | 8 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 178 | Game Objects | 2 | 0 | 1 | 1 | `docs/adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md`,… |
| 178.1.a.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 179 | Tokens | 68 | 0 | 18 | 50 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 180 | Tokens | 33 | 0 | 7 | 26 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 181 | — | 28 | 0 | 0 | 28 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 182 | — | 35 | 1 | 4 | 30 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 183 | — | 32 | 1 | 5 | 26 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 184 | — | 18 | 0 | 0 | 18 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 184.1 | — | 42 | 5 | 18 | 19 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php` |
| 184.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 184.3 | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-57-temporary.md` |
| 185 | — | 22 | 1 | 3 | 18 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 185.1 | — | 59 | 9 | 42 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 185.1.a | — | 8 | 2 | 6 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 185.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php` |
| 185.2.a | — | 20 | 3 | 11 | 6 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`,… |
| 185.2.b | — | 7 | 0 | 7 | 0 | `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php`,… |
| 185.2.d | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Command/RiftboundReportAstGapsCommand.php`,… |
| 185.2.e | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Action/Recycle.php` |
| 185.3.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-55-create-token.md`, `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 185.3.a.1 | — | 9 | 1 | 5 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 185.3.a.2 | — | 6 | 1 | 3 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 185.3.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php` |
| 186 | — | 29 | 1 | 8 | 20 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 186.1 | — | 73 | 2 | 57 | 14 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`,… |
| 187 | — | 86 | 1 | 41 | 44 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 187.1 | — | 31 | 6 | 16 | 9 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 187.2 | — | 10 | 2 | 5 | 3 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 187.3 | — | 4 | 1 | 0 | 3 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 187.5 | — | 33 | 4 | 16 | 13 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 187.6 | — | 29 | 5 | 17 | 7 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 187.7 | — | 14 | 4 | 7 | 3 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 187.8 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.9 | — | 29 | 3 | 23 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php`,… |
| 187.10 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CARDAST.md`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.11 | — | 8 | 3 | 0 | 5 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php`,… |
| 188 | Control | 25 | 0 | 20 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 189 | Control | 134 | 21 | 87 | 26 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 190 | Battlefields | 33 | 0 | 10 | 23 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 190.1 | Control | 3 | 0 | 0 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` |
| 190.2 | Control | 64 | 13 | 37 | 14 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 190.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/Condition/OpponentControlsABattlefield.php` |
| 190.2.b | — | 63 | 7 | 44 | 12 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 190.3 | Control | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 190.3.a | Contested | 12 | 0 | 10 | 2 | `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/rules-diff-2026-10-09.md` |
| 190.3.a.1 | Units | 62 | 7 | 40 | 15 | `docs/tasks/task-31-card-scorer.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md` |
| 190.3.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 190.4 | Control | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Play/AmbushPermission.php`, `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`,… |
| 190.4.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 190.4.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php` |
| 190.4.c | — | 29 | 2 | 19 | 8 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 190.6 | Control | 43 | 9 | 19 | 15 | `tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 190.6.a | — | 43 | 5 | 24 | 14 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 190.6.b | — | 27 | 3 | 10 | 14 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 190.6.c | — | 70 | 9 | 35 | 26 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 190.6.d | — | 46 | 8 | 24 | 14 | `src/Plugin/Riftbound/Game/Effect/Condition/ThisBattlefieldIsControlled.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 191 | Everything Else | 8 | 0 | 0 | 8 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 191.1 | — | 10 | 3 | 4 | 3 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 191.2 | — | 21 | 2 | 16 | 3 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 191.2.a | — | 2 | 0 | 2 | 0 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`, `docs/rules-diff-2026-10-09.md` |
| 191.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.2.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.3 | — | 4 | 0 | 2 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 191.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.3.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.3.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.3.d | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4.a | — | 4 | 1 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 191.4.a.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4.b | — | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 191.4.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4.d | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4.e | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 192 | — | 13 | 0 | 0 | 13 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 193 | Winning | 14 | 0 | 0 | 14 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 194 | — | 65 | 4 | 15 | 46 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 194.1.a | Holding | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Player.php` |
| 194.1.b | Conquering | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 194.1.c | Spells, Triggered Abilities | 53 | 12 | 27 | 14 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 194.1.d | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md` |
| 194.2 | — | 28 | 6 | 17 | 5 | `docs/getdesign.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 194.2.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.2.b | — | 8 | 0 | 8 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.3 | — | 29 | 2 | 20 | 7 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 194.3.a | — | 34 | 2 | 29 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldPassivesTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 194.4 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Effect/PlayerStat.php` |
| 195 | — | 43 | 5 | 15 | 23 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 196 | — | 15 | 2 | 2 | 11 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 197 | Locations | 21 | 1 | 7 | 13 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 198 | Locations | 18 | 0 | 2 | 16 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 198.1 | Locations | 39 | 5 | 27 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 198.2 | — | 19 | 6 | 13 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/ZoneAsPerimeterTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 199 | — | 23 | 0 | 1 | 22 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 199.1 | — | 58 | 2 | 45 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 200 | Locations | 27 | 0 | 0 | 27 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 201 | Costs | 25 | 0 | 4 | 21 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 202 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 203 | Costs | 2 | 0 | 0 | 2 | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` |
| 203.3 | — | 9 | 1 | 4 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 204 | Costs | 8 | 0 | 1 | 7 | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 204.1 | Base Costs | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 204.1.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 204.2 | Additional Costs | 5 | 0 | 2 | 3 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 204.2.a | Additional Costs | 12 | 2 | 6 | 4 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 204.3 | Costs within Instructions | 9 | 0 | 2 | 7 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 204.3.a | — | 21 | 1 | 13 | 7 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 204.3.b | — | 95 | 20 | 53 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 204.4 | Applied Costs | 10 | 0 | 7 | 3 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 204.4.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 204.4.b | Applied Costs | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/AppliedCostShape.php` |
| 204.4.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 204.4.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/AppliedCostShape.php` |
| 205 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 206 | — | 86 | 17 | 34 | 35 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 206.1 | — | 62 | 11 | 35 | 16 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 303 | — | 43 | 6 | 28 | 9 | `tests/Api/GameSessionShowdownGustTest.php`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/ReplaysSession303.php` |
| 303.2.a | — | 82 | 8 | 57 | 17 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 304 | — | 37 | 7 | 27 | 3 | `src/Plugin/Riftbound/Game/Effect/Condition/PhaseIs.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 305 | — | 120 | 27 | 69 | 24 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 306 | — | 8 | 2 | 4 | 2 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 307 | — | 2 | 0 | 1 | 1 | `docs/getdesign.md`, `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` |
| 308 | — | 14 | 1 | 10 | 3 | `src/Plugin/Riftbound/Game/Play/PurposeClause.php`, `docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md`,… |
| 308.1 | — | 49 | 2 | 31 | 16 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 308.1.a | — | 67 | 9 | 42 | 16 | `tests/Api/GameSessionShowdownTest.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 308.2 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 309 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 309.1 | — | 18 | 4 | 14 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 309.1.a | — | 32 | 3 | 15 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 309.2 | — | 5 | 2 | 3 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/TurnState.php` |
| 310 | — | 33 | 2 | 21 | 10 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-11-ux-plateau-v1.md` |
| 310.1 | Neutral Open | 16 | 8 | 6 | 2 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionPlayCardTest.php` |
| 310.2 | Neutral Closed | 24 | 5 | 15 | 4 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 310.3 | Showdown Open | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 310.4 | Showdown Closed | 9 | 2 | 6 | 1 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 311 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 312.1 | Priority | 21 | 7 | 13 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`,… |
| 312.1.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.1.b | — | 60 | 5 | 32 | 23 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 312.1.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 312.2.a | — | 21 | 3 | 16 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`,… |
| 312.2.b | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.2.c | — | 9 | 2 | 7 | 0 | `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 312.2.d | — | 4 | 1 | 3 | 0 | `docs/getdesign.md`, `docs/PROJECT_GUIDELINES.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 312.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 313.1 | Focus | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.2 | — | 19 | 3 | 14 | 2 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 313.3 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.4 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.5 | — | 30 | 3 | 21 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 314 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Phase.php`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 315 | Start of Turn | 30 | 4 | 25 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Effect/Condition/PhaseIs.php` |
| 315.1 | — | 6 | 1 | 3 | 2 | `tests/Api/GameSessionAdvanceControllerTest.php`, `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 315.1.b | — | 28 | 4 | 19 | 5 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`,… |
| 315.2 | — | 27 | 4 | 17 | 6 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 315.2.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 315.2.a.1 | — | 27 | 1 | 12 | 14 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `tests/Api/GameSessionTemporaryTest.php` |
| 315.2.b | — | 5 | 0 | 2 | 3 | `docs/getdesign.md`, `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md`,… |
| 315.2.b.2 | — | 8 | 1 | 6 | 1 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/rules-diff-2026-10-09.md`,… |
| 315.2.b.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 315.3 | — | 10 | 1 | 9 | 0 | `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` |
| 315.3.b | — | 71 | 9 | 58 | 4 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 315.3.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `src/Plugin/Riftbound/document/deck-analyse/verification.md`,… |
| 315.4 | — | 15 | 1 | 7 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 315.4.b | — | 25 | 2 | 18 | 5 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 315.4.b.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 315.4.b.2 | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 316 | Main Phase | 4 | 2 | 0 | 2 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`, `docs/tasks/task-60-emetteurs-de-phase.md`,… |
| 316.1 | — | 1 | 1 | 0 | 0 | `tests/Api/GameSessionAdvanceControllerTest.php` |
| 316.2 | — | 27 | 0 | 19 | 8 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 316.3 | — | 114 | 7 | 78 | 29 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 316.4 | — | 22 | 1 | 8 | 13 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 316.5 | — | 12 | 1 | 9 | 2 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 316.5.a | — | 22 | 3 | 15 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php`,… |
| 316.5.b | — | 42 | 11 | 26 | 5 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 316.6 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 316.7 | Combat | 2 | 0 | 1 | 1 | `docs/getdesign.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 316.7.d | — | 4 | 0 | 1 | 3 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/rules-diff-2026-10-09.md` |
| 316.7.e | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 316.8 | Showdowns | 1 | 0 | 0 | 1 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` |
| 317 | Ending Phase | 26 | 2 | 22 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 317.1 | — | 17 | 1 | 7 | 9 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 317.1.a | — | 39 | 2 | 18 | 19 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-130-le-controle-qui-change.md` |
| 317.2 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 317.2.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 317.2.b | — | 26 | 0 | 19 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 317.2.c | — | 186 | 12 | 121 | 53 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 317.2.d | — | 39 | 2 | 34 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/getdesign.md` |
| 317.2.e | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php` |
| 317.2.f | — | 9 | 0 | 4 | 5 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-43-static.md` |
| 317.3 | — | 20 | 3 | 14 | 3 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 318 | Cleanups | 44 | 2 | 30 | 12 | `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/getdesign.md`, `docs/tasks/task-05-cleanup.md` |
| 319 | — | 43 | 2 | 31 | 10 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/getdesign.md` |
| 319.1 | — | 23 | 3 | 18 | 2 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/getdesign.md` |
| 319.2 | — | 19 | 3 | 15 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 319.3 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.4 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.5 | — | 17 | 2 | 12 | 3 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.6 | — | 62 | 7 | 45 | 10 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 319.7 | — | 42 | 3 | 31 | 8 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`,… |
| 319.8 | — | 21 | 1 | 12 | 8 | `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 320 | — | 12 | 2 | 6 | 4 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 320.1 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 321 | — | 67 | 3 | 49 | 15 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 321.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php` |
| 322 | — | 85 | 7 | 57 | 21 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php`,… |
| 322.1 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php`,… |
| 323 | — | 26 | 0 | 15 | 11 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md` |
| 323.1 | — | 23 | 2 | 15 | 6 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.2 | — | 137 | 2 | 92 | 43 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 323.2.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 323.2.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.2.c | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 323.3 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md`,… |
| 323.4 | — | 35 | 1 | 24 | 10 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 323.5 | — | 160 | 7 | 99 | 54 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 323.6 | — | 37 | 1 | 21 | 15 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.7 | — | 56 | 3 | 36 | 17 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-38-jouer-un-gear.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.8 | — | 35 | 2 | 27 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.8.a | — | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 323.9 | — | 33 | 1 | 25 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.9.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/rules-diff-2026-10-09.md` |
| 323.10 | — | 12 | 0 | 8 | 4 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.11 | — | 24 | 2 | 17 | 5 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 323.11.a | — | 13 | 0 | 10 | 3 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 323.12 | — | 39 | 0 | 27 | 12 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 323.13 | — | 43 | 2 | 24 | 17 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.14 | — | 14 | 0 | 8 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 324 | Special Cleanups | 22 | 0 | 13 | 9 | `docs/tasks/task-05-cleanup.md`, `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.2 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 325 | Chains and Showdowns | 11 | 0 | 7 | 4 | `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-03-process-of-play-et-couts.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 327 | Chains | 6 | 0 | 5 | 1 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 328 | — | 93 | 15 | 60 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 328.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 329 | — | 32 | 0 | 24 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 329.1 | Pending Items | 4 | 2 | 1 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 329.2 | Chain Items | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 329.3 | — | 40 | 6 | 28 | 6 | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`, `docs/tasks/task-111-legion.md`,… |
| 330 | — | 13 | 5 | 7 | 1 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 330.1 | — | 24 | 1 | 19 | 4 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 330.2 | — | 9 | 3 | 6 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/rules-diff-2026-10-09.md` |
| 331 | — | 6 | 0 | 5 | 1 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 331.1 | — | 3 | 1 | 1 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php`,… |
| 331.1.a | — | 15 | 2 | 8 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 333 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 333.1 | Tasks | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 334 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 335 | — | 20 | 2 | 15 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 335.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 336 | — | 30 | 4 | 17 | 9 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 337 | Step 1: Finalize | 13 | 0 | 10 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.1 | — | 170 | 32 | 123 | 15 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 337.1.a | — | 13 | 3 | 9 | 1 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 337.1.b | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.2 | — | 150 | 13 | 101 | 36 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.3 | — | 20 | 3 | 15 | 2 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.4 | — | 44 | 10 | 27 | 7 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 338 | Step 2: Execute | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 338.1 | — | 142 | 17 | 79 | 46 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/GameSessionCpuReactionTest.php` |
| 338.1.a | Play | 112 | 17 | 55 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 338.1.a.2 | — | 68 | 10 | 44 | 14 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 338.1.a.3 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-12-ux-chaine-reactions.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 338.1.a.4 | — | 22 | 4 | 11 | 7 | `docs/tasks/task-12-ux-chaine-reactions.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 338.1.a.6 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 338.1.a.7 | — | 5 | 1 | 4 | 0 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 338.1.b | Pass Priority | 83 | 18 | 47 | 18 | `tests/Api/GameSessionPlaySpellTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 338.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 339 | Step 3: Pass | 26 | 0 | 17 | 9 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 339.1 | — | 46 | 5 | 34 | 7 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 339.2 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340 | Step 4: Resolve | 25 | 3 | 18 | 4 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 340.1 | — | 235 | 49 | 155 | 31 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 340.2 | — | 40 | 9 | 22 | 9 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.2.a | — | 9 | 0 | 2 | 7 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-02-chain-priority-focus.md` |
| 340.3 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340.4 | — | 23 | 4 | 15 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 341 | Showdowns | 21 | 2 | 10 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 342.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/TurnState.php` |
| 343 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 343.1 | — | 12 | 1 | 7 | 4 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 343.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 343.1.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 344 | — | 18 | 3 | 10 | 5 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 344.1 | — | 18 | 0 | 16 | 2 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 344.2 | — | 9 | 2 | 7 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 345 | — | 10 | 2 | 8 | 0 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 346 | — | 13 | 1 | 4 | 8 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 346.1 | — | 33 | 1 | 15 | 17 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 347 | — | 71 | 6 | 47 | 18 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownActionKind.php`,… |
| 347.1 | Play | 131 | 26 | 55 | 50 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.a | — | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.b | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 347.2 | — | 113 | 24 | 45 | 44 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 347.2.a | — | 36 | 2 | 25 | 9 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 347.2.b | — | 11 | 1 | 7 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 348 | — | 24 | 2 | 14 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 348.1 | — | 13 | 2 | 10 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 348.2 | — | 28 | 7 | 19 | 2 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 348.2.a | — | 7 | 2 | 4 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/rules-diff-2026-10-09.md` |
| 348.2.a.1 | — | 17 | 4 | 9 | 4 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 349 | Playing Cards | 19 | 1 | 11 | 7 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 350 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` |
| 350.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 350.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php` |
| 351 | — | 10 | 1 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php`,… |
| 351.1 | Permanents | 45 | 17 | 14 | 14 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 351.2 | Spells | 34 | 2 | 19 | 13 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 353 | The Process of Play | 117 | 28 | 66 | 23 | `tests/Plugin/Riftbound/Game/Decision/Scoring/BestScorePolicyTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 354 | — | 54 | 11 | 31 | 12 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 354.1 | — | 35 | 7 | 16 | 12 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`,… |
| 354.2 | — | 21 | 6 | 10 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`, `docs/getdesign.md` |
| 355 | — | 72 | 2 | 48 | 22 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 355.1 | — | 15 | 0 | 2 | 13 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.1.a | — | 23 | 1 | 16 | 6 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 355.2 | — | 155 | 13 | 106 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md` |
| 355.2.a | — | 242 | 21 | 171 | 50 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 355.2.b | — | 188 | 20 | 132 | 36 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 355.3 | — | 295 | 42 | 180 | 73 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.4 | — | 18 | 0 | 8 | 10 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.4.a | — | 6 | 1 | 3 | 2 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.5 | — | 226 | 25 | 143 | 58 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.5.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.5.b | — | 103 | 8 | 58 | 37 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`,… |
| 355.6 | Targeting | 39 | 2 | 27 | 10 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 355.7 | — | 9 | 1 | 5 | 3 | `src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `docs/rules-diff-2026-10-09.md` |
| 355.8 | — | 664 | 81 | 403 | 180 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.9 | — | 212 | 31 | 145 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 355.9.a | — | 220 | 26 | 162 | 32 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.1 | — | 51 | 5 | 35 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.9.a.2 | — | 95 | 12 | 63 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.4 | — | 12 | 1 | 8 | 3 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 355.9.b | — | 205 | 24 | 142 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`,… |
| 355.9.c | — | 21 | 2 | 13 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 355.10 | — | 13 | 0 | 12 | 1 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 355.10.a | — | 60 | 3 | 29 | 28 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 355.10.b | — | 139 | 15 | 91 | 33 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.10.c | — | 34 | 1 | 25 | 8 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/adr/0120-schema-1-84-la-liaison-de-pas.md`,… |
| 355.10.c.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/task-26-spend-buff.md`,… |
| 355.10.d | — | 207 | 20 | 146 | 41 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.10.d.1 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md`, `docs/tasks/task-56-determiners-self-et-each.md` |
| 355.10.d.2 | — | 155 | 12 | 92 | 51 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 355.10.e | — | 73 | 4 | 52 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 355.11 | — | 70 | 13 | 44 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.11.a | — | 7 | 1 | 4 | 2 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 355.11.b | — | 68 | 16 | 34 | 18 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 355.12 | — | 123 | 5 | 84 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.13 | — | 319 | 33 | 208 | 78 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.14 | Splitting | 50 | 6 | 27 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 355.14.a | — | 6 | 0 | 3 | 3 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.b | — | 13 | 0 | 11 | 2 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.c | — | 30 | 4 | 20 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.e | — | 75 | 19 | 47 | 9 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 355.14.f | — | 12 | 4 | 7 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.g | — | 16 | 1 | 14 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSplitChoice.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h | — | 18 | 1 | 12 | 5 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h.1 | — | 7 | 1 | 6 | 0 | `docs/adr/0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.i | — | 1 | 0 | 0 | 1 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md` |
| 355.15 | — | 402 | 17 | 330 | 55 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 355.16 | — | 121 | 15 | 68 | 38 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.17 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 356 | — | 132 | 7 | 93 | 32 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.1 | — | 48 | 0 | 25 | 23 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `docs/tasks/task-88-play-en-resolution.md`, `docs/tasks/task-94-banish-puis-rejouer.md` |
| 356.1.a | — | 54 | 2 | 51 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.1.b | — | 72 | 6 | 48 | 18 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.1.b.1 | — | 59 | 7 | 23 | 29 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-94-banish-puis-rejouer.md`,… |
| 356.1.b.2 | — | 47 | 11 | 23 | 13 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 356.1.b.3 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 356.2 | — | 138 | 9 | 92 | 37 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a | Mandatory Additional Costs | 4 | 0 | 1 | 3 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a.1 | — | 59 | 3 | 39 | 17 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.2.a.2 | — | 72 | 1 | 43 | 28 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 356.2.b | Optional Additional Costs | 83 | 6 | 45 | 32 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md` |
| 356.2.b.1 | — | 167 | 27 | 117 | 23 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 356.3 | — | 82 | 9 | 46 | 27 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4 | — | 184 | 19 | 108 | 57 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4.a | — | 171 | 20 | 110 | 41 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php`,… |
| 356.4.b | — | 83 | 11 | 42 | 30 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 356.4.c | — | 40 | 5 | 17 | 18 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/Game/Play/CostModifier.php`,… |
| 356.4.c.1 | — | 9 | 1 | 6 | 2 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/rules-diff-2026-10-09.md`,… |
| 356.4.d | — | 12 | 1 | 6 | 5 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 356.4.e | — | 52 | 7 | 25 | 20 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 356.4.f | — | 69 | 9 | 49 | 11 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 356.4.f.1 | — | 119 | 12 | 73 | 34 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 356.5 | — | 41 | 2 | 15 | 24 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 356.5.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-94-banish-puis-rejouer.md` |
| 356.6 | — | 63 | 6 | 35 | 22 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.7 | Costs | 115 | 4 | 93 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 357 | — | 45 | 3 | 34 | 8 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 357.1 | — | 44 | 15 | 25 | 4 | `src/Plugin/Riftbound/Game/Play/ActivationCosts.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 357.1.a | — | 27 | 2 | 20 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 357.2 | — | 374 | 25 | 238 | 111 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 357.2.a | — | 11 | 0 | 4 | 7 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 358 | — | 17 | 3 | 7 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 358.1 | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 358.2 | — | 120 | 22 | 88 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 358.3 | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 358.4 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.5 | — | 163 | 18 | 96 | 49 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359 | — | 15 | 1 | 9 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 359.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2 | — | 38 | 8 | 19 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-04-effets-et-triggers.md` |
| 359.2.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.2.b | — | 23 | 2 | 17 | 4 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php`,… |
| 359.2.c | — | 181 | 40 | 115 | 26 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2.d | — | 130 | 10 | 97 | 23 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md`,… |
| 359.3 | — | 99 | 12 | 66 | 21 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-88-play-en-resolution.md` |
| 359.3.c | — | 110 | 7 | 76 | 27 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionPlaySpellTest.php` |
| 359.3.d | — | 242 | 37 | 154 | 51 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 359.3.e | — | 62 | 7 | 35 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-52-les-you-may.md`,… |
| 359.3.e.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` |
| 359.3.e.2 | — | 47 | 2 | 43 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.5 | — | 32 | 4 | 23 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.6 | — | 292 | 24 | 220 | 48 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.3.e.7 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-52-les-you-may.md` |
| 359.3.e.9 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-52-les-you-may.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 359.3.e.9.a | — | 18 | 2 | 12 | 4 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 359.3.e.11 | — | 26 | 6 | 14 | 6 | `src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php`,… |
| 359.3.e.12 | — | 39 | 0 | 29 | 10 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.e.13 | — | 54 | 2 | 33 | 19 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 359.3.e.14 | — | 321 | 28 | 241 | 52 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.e.14.a | — | 63 | 4 | 52 | 7 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 359.3.e.14.b | — | 11 | 2 | 7 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 359.3.e.16 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f.1 | — | 439 | 57 | 342 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`,… |
| 359.3.f.2 | — | 25 | 1 | 16 | 8 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.f.2.a | — | 44 | 4 | 38 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.f.3 | — | 35 | 3 | 23 | 9 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f.3.a | — | 8 | 0 | 6 | 2 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.3.b | — | 20 | 1 | 15 | 4 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.4 | — | 151 | 13 | 106 | 32 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 363 | — | 336 | 17 | 267 | 52 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 364 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 364.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 364.3 | Passive Abilities | 5 | 1 | 2 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksEightyThreeToHundredEightTest.php`, `docs/adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md`,… |
| 364.3.a | Conditional Passive Abilities | 76 | 7 | 44 | 25 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 365 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 365.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 366 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` |
| 366.1 | Passive Abilities | 52 | 3 | 31 | 18 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/OptionalPlayShape.php`,… |
| 366.2 | Passive Abilities | 7 | 0 | 0 | 7 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 366.2.a | — | 75 | 1 | 38 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 367 | — | 8 | 0 | 6 | 2 | `tests/Plugin/Riftbound/Ast/ReplacementInsteadTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 368 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` |
| 369 | Replacement Effects | 5 | 0 | 0 | 5 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 369.1 | — | 110 | 2 | 74 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 369.3 | Replacement Effects | 90 | 9 | 50 | 31 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 370 | — | 87 | 1 | 49 | 37 | `docs/tasks/task-85-l-etat-d-entree.md`, `docs/tasks/task-90-le-declencheur-retarde.md`,… |
| 370.1 | Replacement Effects | 7 | 0 | 4 | 3 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 370.1.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Replacement/ReplacementObject.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 370.1.a.1 | — | 20 | 3 | 9 | 8 | `tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.1.a.2 | — | 4 | 0 | 2 | 2 | `src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php`,… |
| 370.1.b | — | 174 | 20 | 119 | 35 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 370.1.b.1 | — | 6 | 0 | 0 | 6 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 370.1.c | Replacement Effects | 109 | 14 | 72 | 23 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.2 | — | 89 | 8 | 50 | 31 | `src/Plugin/Riftbound/Game/Play/EntryStateResolver.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.3 | — | 23 | 1 | 9 | 13 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 370.4 | — | 22 | 2 | 14 | 6 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 371 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 371.1 | — | 33 | 3 | 17 | 13 | `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 371.2 | — | 63 | 6 | 37 | 20 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md`,… |
| 371.2.a | — | 142 | 30 | 95 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 371.2.b | — | 40 | 9 | 13 | 18 | `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 372 | — | 62 | 13 | 31 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 372.1 | — | 6 | 0 | 4 | 2 | `docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md`, `src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php`,… |
| 373 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 373.1 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md` |
| 373.2 | — | 8 | 0 | 4 | 4 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 374 | — | 21 | 4 | 12 | 5 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 375 | — | 5 | 1 | 3 | 1 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 376 | — | 7 | 0 | 6 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 377 | Activated Abilities | 75 | 19 | 42 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 377.1 | Activated Abilities | 23 | 5 | 12 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 377.2 | — | 8 | 1 | 5 | 2 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`,… |
| 377.2.a | — | 44 | 8 | 24 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 377.2.b | — | 282 | 24 | 193 | 65 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`,… |
| 377.3.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 377.3.a.1 | — | 60 | 9 | 42 | 9 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 377.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 378 | — | 37 | 0 | 24 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-69-un-siege-cpu-qui-active.md`,… |
| 379 | — | 1 | 0 | 1 | 0 | `docs/adr/0005-le-smart-pass.md` |
| 380 | — | 31 | 4 | 20 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 381 | — | 51 | 11 | 31 | 9 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 382 | — | 16 | 3 | 3 | 10 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 383 | Triggered Abilities | 44 | 2 | 28 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 383.1 | Triggered Abilities | 185 | 13 | 133 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.1.b | — | 110 | 6 | 68 | 36 | `docs/tasks/task-75-les-compteurs-par-tour.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php`,… |
| 383.2 | Triggered Abilities | 13 | 0 | 8 | 5 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md`,… |
| 383.2.a | — | 94 | 5 | 72 | 17 | `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.a.1 | — | 89 | 9 | 43 | 37 | `src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php`,… |
| 383.2.c | — | 18 | 0 | 12 | 6 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.c.1 | — | 56 | 2 | 39 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`,… |
| 383.2.c.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-178-les-retours-du-test-en-live.md` |
| 383.3 | — | 137 | 23 | 92 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 383.3.a | — | 294 | 28 | 173 | 93 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.1 | — | 6 | 0 | 0 | 6 | `docs/tasks/task-52-les-you-may.md`, `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md`,… |
| 383.3.a.2 | — | 126 | 13 | 75 | 38 | `docs/tasks/task-52-les-you-may.md`, `tests/Api/GameSessionOptionalCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 383.3.a.3 | — | 394 | 69 | 225 | 100 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.b | — | 189 | 11 | 119 | 59 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-39-cout-de-base-declenchee.md`,… |
| 383.3.b.1 | — | 118 | 12 | 82 | 24 | `docs/tasks/task-39-cout-de-base-declenchee.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.c | Triggered Abilities | 4 | 0 | 1 | 3 | `docs/tasks/task-37-move-completed.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 383.3.d | — | 211 | 14 | 136 | 61 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 383.3.d.1 | — | 43 | 4 | 28 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.3.e | — | 35 | 2 | 15 | 18 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.1 | — | 23 | 2 | 5 | 16 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md`,… |
| 383.3.e.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 383.4 | — | 18 | 1 | 10 | 7 | `docs/tasks/task-137-a-player-et-your-second-card.md`, `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 383.4.a | Play Effects | 249 | 28 | 182 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.4.a.1 | — | 8 | 0 | 4 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.a.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 383.4.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 383.4.a.4 | — | 5 | 1 | 3 | 1 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`, `docs/tasks/task-04-effets-et-triggers.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.b | Targeting Effects | 7 | 1 | 2 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.b.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`, `docs/rules-diff-2026-10-09.md` |
| 383.4.b.3 | — | 24 | 2 | 16 | 6 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.c | Conquer Effects | 42 | 1 | 17 | 24 | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md`,… |
| 383.4.c.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 383.4.c.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php` |
| 383.4.c.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.c.2.c | — | 10 | 0 | 5 | 5 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.d | Hold Effects | 25 | 3 | 12 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.d.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.d.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php` |
| 383.4.d.2.b | — | 8 | 1 | 4 | 3 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.d.2.c | — | 10 | 1 | 6 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.e | Attack Triggers | 26 | 2 | 11 | 13 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 383.4.e.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.e.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.e.2.a | — | 12 | 1 | 6 | 5 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 383.4.f | Defend Triggers | 10 | 1 | 5 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.f.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.g | — | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 383.4.g.1 | — | 25 | 3 | 18 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`,… |
| 384.2 | Triggered Abilities | 1 | 0 | 0 | 1 | `docs/tasks/task-90-le-declencheur-retarde.md` |
| 385.1 | Triggered Abilities | 4 | 0 | 2 | 2 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 385.2 | Triggered Abilities | 26 | 2 | 17 | 7 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 387 | Reflexive Triggers | 14 | 1 | 8 | 5 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 387.1 | Reflexive Triggers | 76 | 2 | 46 | 28 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 387.1.a | — | 5 | 0 | 2 | 3 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `docs/rules-diff-2026-10-09.md`,… |
| 387.1.b | — | 43 | 5 | 26 | 12 | `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`,… |
| 387.2 | Reflexive Triggers | 27 | 4 | 18 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`,… |
| 387.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 388 | Reflexive Triggers | 2 | 0 | 0 | 2 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md` |
| 388.1 | — | 96 | 11 | 60 | 25 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 388.2 | — | 8 | 0 | 4 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`,… |
| 389 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 390 | Delayed Abilities | 59 | 2 | 48 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 390.1 | Delayed Abilities | 3 | 0 | 1 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 390.2 | Delayed Triggers | 166 | 20 | 93 | 53 | `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 390.3 | Delayed Replacements | 80 | 1 | 56 | 23 | `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 390.3.a | — | 32 | 3 | 11 | 18 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 390.4 | Delayed Passive Abilities | 117 | 15 | 75 | 27 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 390.5 | Delayed Linked Abilities | 54 | 6 | 35 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php`,… |
| 390.5.a | — | 23 | 4 | 15 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 390.5.b | — | 23 | 3 | 16 | 4 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 390.5.c | — | 10 | 0 | 2 | 8 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 390.5.c.1 | — | 11 | 0 | 10 | 1 | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md`, `docs/rules-diff-2026-10-09.md`,… |
| 390.5.c.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 391 | Delayed Abilities | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 392 | Delayed Abilities | 112 | 17 | 75 | 20 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`,… |
| 393 | — | 5 | 0 | 2 | 3 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-75-les-compteurs-par-tour.md`, `docs/tasks/task-76-is-stunned-et-cant-move-it.md` |
| 394.1 | Component Abilities | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 395 | — | 3 | 0 | 2 | 1 | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md`, `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md`,… |
| 396 | Linked Abilities | 2 | 0 | 0 | 2 | `docs/tasks/task-62-alleger-le-contexte-auto-charge.md`, `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` |
| 397 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php` |
| 398 | — | 9 | 0 | 2 | 7 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 399 | — | 28 | 0 | 22 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`,… |
| 400 | Abilities | 41 | 3 | 29 | 9 | `docs/adr/0013-chain-items-source.md`, `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php` |
| 400.1 | — | 4 | 1 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-90-le-declencheur-retarde.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 400.2 | — | 10 | 0 | 8 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 401 | — | 14 | 0 | 8 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 401.1 | — | 59 | 10 | 47 | 2 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 401.2 | — | 14 | 0 | 11 | 3 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 402 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/ActivationDiscount.php`,… |
| 402.1 | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 402.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.2 | — | 42 | 2 | 29 | 11 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`, `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 402.3 | — | 149 | 17 | 82 | 50 | `docs/tasks/task-44-activer-dans-le-score.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 402.4 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.4.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403 | — | 24 | 1 | 18 | 5 | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`,… |
| 403.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403.1.a | Activated Abilities | 32 | 0 | 27 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 403.1.b | Triggered Abilities | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 403.1.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403.2 | — | 14 | 0 | 6 | 8 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 403.3 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-29-capacites-activees.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-41-empower.md` |
| 404 | — | 26 | 2 | 18 | 6 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 404.1 | — | 11 | 2 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Api/GameSessionEmpowerTest.php`,… |
| 404.2 | — | 13 | 0 | 10 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 404.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 405 | — | 4 | 1 | 1 | 2 | `docs/tasks/task-70-stun.md`, `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 405.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php` |
| 405.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md` |
| 406 | — | 16 | 0 | 10 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 406.1 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 406.2 | — | 13 | 8 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 406.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 406.4 | — | 27 | 4 | 21 | 2 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 406.5 | — | 22 | 5 | 17 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEmpowerTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 407 | Game Actions | 9 | 0 | 6 | 3 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`, `docs/CARDAST.md` |
| 408 | Game Actions | 30 | 2 | 20 | 8 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 409 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-152-second-allegement-du-contexte-auto-charge.md` |
| 410 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` |
| 410.1 | Discretionary Actions | 77 | 14 | 50 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 410.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.1.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.1.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.1.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.1.b.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.2 | Limited Actions | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 410.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411 | Responsibility | 13 | 1 | 2 | 10 | `docs/tasks/task-94-banish-puis-rejouer.md`, `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 411.1 | Game Actions | 451 | 70 | 297 | 84 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 411.2 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.4 | — | 16 | 2 | 13 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 411.5 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.6 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.6.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412 | — | 13 | 0 | 3 | 10 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 413 | Draw | 60 | 21 | 22 | 17 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Api/GameSessionPlaySpellTest.php`,… |
| 413.1 | Drawing | 93 | 17 | 63 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 413.1.a | — | 19 | 4 | 14 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 413.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 413.2.a | — | 15 | 0 | 14 | 1 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `docs/adr/0040-le-grain-d-un-refus-est-l-action.md`, `docs/rules-diff-2026-10-09.md` |
| 413.2.b | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` |
| 413.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 413.4 | — | 22 | 0 | 19 | 3 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`,… |
| 413.4.a | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 413.4.b | — | 5 | 0 | 2 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md`,… |
| 413.4.c | — | 5 | 1 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 414 | Exhaust | 65 | 23 | 26 | 16 | `tests/Api/GameSessionOptionalReplacementTest.php`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-69-un-siege-cpu-qui-active.md` |
| 414.1 | Exhausting | 69 | 11 | 49 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 414.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 414.1.b | — | 16 | 2 | 12 | 2 | `src/Plugin/Riftbound/Game/Play/ActivationExhaust.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/rules-diff-2026-10-09.md` |
| 414.1.c | — | 24 | 6 | 14 | 4 | `src/Plugin/Riftbound/Game/Action/Exhaust.php`, `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md`,… |
| 414.2 | "Exhausted" | 27 | 4 | 14 | 9 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 414.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 414.3.a | — | 22 | 2 | 14 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Action/Exhaust.php`,… |
| 414.4 | — | 80 | 13 | 57 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 414.5 | — | 11 | 2 | 9 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 415 | Ready | 77 | 13 | 34 | 30 | `docs/tasks/task-60-emetteurs-de-phase.md`,… |
| 415.1 | Readying | 59 | 12 | 38 | 9 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 415.1.a | — | 17 | 2 | 10 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php` |
| 415.1.b | — | 5 | 2 | 2 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`,… |
| 415.1.c | — | 20 | 3 | 13 | 4 | `src/Plugin/Riftbound/Game/Action/Ready.php`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 415.2 | "Ready" | 21 | 3 | 15 | 3 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/rules-diff-2026-10-09.md`,… |
| 415.3.a | — | 51 | 6 | 31 | 14 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/Ready.php`, `docs/tasks/task-60-emetteurs-de-phase.md` |
| 415.3.b | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 416 | Recycle | 95 | 23 | 51 | 21 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 416.1 | Recycling | 81 | 22 | 56 | 3 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 416.1.a | Main Deck | 11 | 4 | 3 | 4 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 416.1.b | Runes | 89 | 9 | 65 | 15 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 416.1.c | — | 51 | 9 | 31 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 416.2 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 416.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 416.3 | — | 125 | 25 | 76 | 24 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php`,… |
| 416.4 | — | 13 | 4 | 7 | 2 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 416.5 | — | 72 | 6 | 44 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 416.5.a | — | 51 | 13 | 26 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 416.6 | — | 154 | 23 | 107 | 24 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/ActivationRecycle.php`,… |
| 417 | Deal | 48 | 11 | 30 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDamageSourceTest.php`,… |
| 417.1 | — | 19 | 4 | 8 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 417.1.b | — | 38 | 3 | 29 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 417.1.c | Damage | 15 | 1 | 11 | 3 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 417.1.d | Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.1.e | Valid Damage | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 417.1.e.1 | — | 19 | 4 | 13 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md`,… |
| 417.3 | Dealing Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.4 | Dealing | 15 | 0 | 4 | 11 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 417.5 | Bonus Damage | 3 | 0 | 0 | 3 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 417.6 | Deal | 19 | 2 | 13 | 4 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 417.6.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.6.b | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 417.6.b.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` |
| 417.6.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.6.b.2.a | — | 5 | 1 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 417.6.b.3 | — | 6 | 1 | 2 | 3 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 417.6.b.4 | — | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 417.6.c | Damage Dealt | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.6.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.7 | Deal | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418 | Heal | 10 | 3 | 5 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php`,… |
| 418.1 | Damage | 23 | 6 | 15 | 2 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 418.1.a | — | 2 | 2 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json` |
| 418.3 | Healing | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 419 | Play | 5 | 1 | 3 | 1 | `docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md`,… |
| 419.1 | — | 20 | 1 | 11 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 419.1.a | — | 394 | 44 | 282 | 68 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 419.2.a | — | 6 | 0 | 2 | 4 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 419.3 | — | 408 | 30 | 271 | 107 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 419.3.a | — | 18 | 0 | 15 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-88-play-en-resolution.md`, `docs/rules-diff-2026-10-09.md` |
| 419.3.b | — | 54 | 3 | 39 | 12 | `docs/tasks/task-124-la-pile-de-continuations.md`, `src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php`,… |
| 419.3.c | — | 95 | 10 | 73 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md`,… |
| 419.4 | — | 8 | 1 | 3 | 4 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 419.4.a | — | 106 | 10 | 65 | 31 | `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 419.4.a.1 | — | 17 | 3 | 14 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 419.4.b | — | 59 | 6 | 33 | 20 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 420 | Move | 22 | 4 | 10 | 8 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 420.1 | Moving | 153 | 24 | 92 | 37 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 420.2 | Moving | 2 | 0 | 1 | 1 | `docs/tasks/task-73-move-vers-une-location-choisie.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 420.2.a | — | 32 | 1 | 16 | 15 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 420.2.b | — | 4 | 0 | 3 | 1 | `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-73-move-vers-une-location-choisie.md` |
| 420.3 | — | 9 | 0 | 8 | 1 | `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 420.3.a | — | 10 | 0 | 7 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 421 | Hide | 56 | 10 | 36 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md`,… |
| 421.1 | Hiding | 23 | 4 | 15 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php`, `docs/tasks/task-134-cacher-une-carte.md` |
| 421.2 | Hiding | 14 | 0 | 13 | 1 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php` |
| 421.2.a | — | 47 | 8 | 28 | 11 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php` |
| 421.3 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`,… |
| 421.4 | — | 42 | 3 | 27 | 12 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 422 | Discard | 65 | 10 | 39 | 16 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 422.1 | Discarding | 100 | 20 | 70 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 422.1.a | — | 475 | 53 | 306 | 116 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`,… |
| 422.1.b | — | 38 | 6 | 26 | 6 | `src/Plugin/Riftbound/Game/Action/Discard.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 422.2.a | — | 9 | 0 | 3 | 6 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Action/Discard.php`,… |
| 422.3 | — | 5 | 1 | 3 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php`,… |
| 422.4 | — | 52 | 5 | 39 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 422.5 | — | 92 | 16 | 62 | 14 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 423 | Stun | 49 | 9 | 30 | 10 | `src/Plugin/Riftbound/Game/Action/Stun.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/adr/0045-schema-1-33-stunned.md` |
| 423.1 | Stunning | 49 | 10 | 31 | 8 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `tests/Plugin/Riftbound/Game/Action/StunTest.php` |
| 423.1.a | Stunned | 86 | 8 | 66 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 423.1.a.1 | — | 44 | 7 | 31 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php` |
| 423.1.a.2 | Stunned Units | 38 | 4 | 29 | 5 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-70-stun.md` |
| 423.1.b | — | 27 | 3 | 15 | 9 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 423.1.c | — | 30 | 4 | 23 | 3 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-70-stun.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 423.2 | Stunning | 3 | 0 | 2 | 1 | `docs/tasks/task-70-stun.md`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 423.2.a | — | 13 | 1 | 11 | 1 | `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 424 | Reveal | 101 | 9 | 70 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 424.1 | Revealing | 120 | 15 | 75 | 30 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 424.1.a.1 | — | 9 | 0 | 8 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 424.1.a.2 | — | 82 | 9 | 58 | 15 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 424.1.a.3 | — | 9 | 0 | 7 | 2 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md`, `docs/rules-diff-2026-10-09.md` |
| 424.1.b | — | 19 | 1 | 10 | 8 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/tasks/task-97-choisir-un-joueur.md`, `docs/tasks/task-99-reveler-une-main-un-regard.md` |
| 424.2 | Revealing | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 424.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`,… |
| 424.2.b | — | 5 | 2 | 1 | 2 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 424.3 | — | 19 | 4 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 424.3.a | — | 98 | 6 | 75 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 424.3.a.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 424.4 | Game Effects | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 424.4.a | — | 58 | 4 | 47 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 425 | Counter | 57 | 5 | 28 | 24 | `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 425.1 | Countering | 51 | 5 | 31 | 15 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md`,… |
| 425.1.a | — | 30 | 7 | 15 | 8 | `tests/Api/GameSessionCounterTest.php`, `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `src/Plugin/Riftbound/Game/Action/Counter.php` |
| 425.1.a.1 | — | 34 | 5 | 22 | 7 | `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 425.1.b | — | 16 | 2 | 11 | 3 | `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 425.1.c | Countering | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-72-counter-reveal-gain-point.md` |
| 425.1.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 425.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Counter.php` |
| 425.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 426 | Buff | 54 | 9 | 34 | 11 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 426.1 | Buffing | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Play/TargetState.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`,… |
| 426.1.a | — | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.1.b | — | 16 | 2 | 11 | 3 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 426.1.b.1 | — | 28 | 1 | 21 | 6 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 426.1.b.2 | — | 41 | 3 | 23 | 15 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 426.1.c | — | 35 | 4 | 18 | 13 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 426.2 | Buffing | 4 | 0 | 3 | 1 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.2.a | — | 17 | 1 | 15 | 1 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `docs/adr/0022-schema-1-17-buffed.md` |
| 426.3 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php` |
| 427 | Banish | 80 | 13 | 43 | 24 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 427.1 | Banishing | 95 | 14 | 59 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceBanishmentOriginTest.php`,… |
| 427.2 | — | 30 | 5 | 20 | 5 | `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 427.2.a | — | 19 | 3 | 13 | 3 | `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 427.2.b | — | 11 | 1 | 9 | 1 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-94-banish-puis-rejouer.md` |
| 427.3 | — | 73 | 9 | 52 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 427.3.a | — | 16 | 3 | 9 | 4 | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md`,… |
| 427.4 | Banishing | 6 | 0 | 4 | 2 | `docs/tasks/task-94-banish-puis-rejouer.md`, `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md`, `docs/rules-diff-2026-10-09.md` |
| 427.4.a | — | 19 | 0 | 18 | 1 | `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 427.5 | — | 19 | 1 | 12 | 6 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 428 | Kill | 83 | 32 | 29 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 428.1 | Killing | 9 | 3 | 4 | 2 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 428.1.a | — | 53 | 6 | 41 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/MalzaharKillCostTest.php`, `src/Plugin/Riftbound/Game/Action/Kill.php`,… |
| 428.1.a.1 | Active Kill | 47 | 4 | 34 | 9 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php` |
| 428.1.a.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.1.a.1.b | — | 18 | 2 | 13 | 3 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 428.1.a.2 | Passive Kill | 8 | 0 | 5 | 3 | `docs/tasks/task-16-cibler-355-8.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-120-le-replacement-would-die-instead.md` |
| 428.2 | — | 37 | 15 | 19 | 3 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 428.2.a | — | 14 | 1 | 13 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 428.2.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 428.3 | Killing | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.4 | Killing | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 428.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.d | Abilities | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md` |
| 428.6 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/rules-diff-2026-10-09.md`,… |
| 429 | Add | 21 | 3 | 9 | 9 | `docs/tasks/task-51-add-resource.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md` |
| 429.1 | Adding | 106 | 17 | 69 | 20 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 429.2 | — | 228 | 19 | 127 | 82 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 429.2.a | Priority | 50 | 8 | 33 | 9 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 429.2.b | — | 10 | 0 | 6 | 4 | `docs/tasks/task-03-process-of-play-et-couts.md`, `docs/tasks/task-51-add-resource.md`, `tests/Api/GameSessionPlayCardTest.php` |
| 429.3 | — | 42 | 0 | 30 | 12 | `docs/tasks/task-178-les-retours-du-test-en-live.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 429.3.a | — | 5 | 1 | 2 | 2 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 429.4 | Adding | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5 | — | 20 | 3 | 15 | 2 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 430 | Channel | 35 | 7 | 19 | 9 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 430.1 | Channeling | 51 | 7 | 32 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.2 | — | 50 | 10 | 29 | 11 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.2.a | — | 17 | 3 | 12 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 430.3 | — | 27 | 3 | 18 | 6 | `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.4 | Channeling | 3 | 0 | 3 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 430.4.a | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 430.4.b | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/Channel.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 430.5 | — | 26 | 5 | 17 | 4 | `src/Plugin/Riftbound/Game/Effect/ShortfallInstruction.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 431 | Burn Out | 27 | 6 | 18 | 3 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 431.1 | Burning Out | 7 | 4 | 3 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 431.1.a | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.1.b | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.1.c | — | 27 | 3 | 18 | 6 | `src/Plugin/Riftbound/Game/Effect/PoolSelection.php`,… |
| 431.1.c.1 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 431.2 | — | 32 | 5 | 21 | 6 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php` |
| 431.2.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php`,… |
| 431.2.b | — | 25 | 4 | 14 | 7 | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Action/Burn.php`,… |
| 431.2.c | — | 30 | 5 | 21 | 4 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/Burn.php`,… |
| 431.2.d | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.3 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` |
| 431.3.a | — | 14 | 3 | 11 | 0 | `tests/Plugin/Riftbound/Game/Action/BurnTest.php`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 431.3.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 431.3.c | — | 7 | 0 | 5 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-63-weaponmaster.md` |
| 431.3.c.1 | — | 25 | 0 | 20 | 5 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/BurnOut.php` |
| 431.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 432 | Double | 26 | 2 | 12 | 12 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 432.1 | Doubling | 61 | 11 | 39 | 11 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 432.1.a | — | 37 | 1 | 16 | 20 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 432.2 | Doubling | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`,… |
| 432.2.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` |
| 433 | Swap | 22 | 3 | 8 | 11 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 433.1 | Swapping | 5 | 4 | 0 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 433.1.a | Swapping | 5 | 1 | 2 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 433.1.b | — | 9 | 2 | 5 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 433.1.c | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 434 | Attach | 60 | 13 | 33 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 434.1 | Attaching | 10 | 5 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 434.1.a | Attaching | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php`,… |
| 434.1.a.1 | — | 17 | 1 | 12 | 4 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md`,… |
| 434.1.b | — | 24 | 2 | 14 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 434.1.b.1 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-11-ux-plateau-v1.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 434.1.d | — | 14 | 0 | 10 | 4 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 434.1.e | Attaching | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 434.1.f | Attaching | 24 | 2 | 11 | 11 | `docs/tasks/task-63-weaponmaster.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 434.1.g | Attaching | 24 | 2 | 15 | 7 | `src/Plugin/Riftbound/Game/Action/Attach.php`,… |
| 434.1.h | — | 8 | 1 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `docs/rules-diff-2026-10-09.md` |
| 434.2 | Attaching | 5 | 1 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Action/Attach.php` |
| 434.2.a | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.3 | Attaching | 9 | 1 | 4 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 434.4 | — | 19 | 2 | 15 | 2 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Service/GameSetup/EffectTextPassive.php`, `tests/Api/GameSessionEquipTest.php` |
| 434.4.a | — | 13 | 1 | 8 | 4 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.5 | Attaching | 7 | 1 | 6 | 0 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/rules-diff-2026-10-09.md` |
| 435 | Detach | 31 | 8 | 10 | 13 | `tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php`,… |
| 435.1 | Detaching | 7 | 5 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 435.1.a.1 | — | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 435.1.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 435.2 | Detaching | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 435.3 | Detaching | 7 | 1 | 3 | 3 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 435.4 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 435.4.a | — | 6 | 0 | 3 | 3 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 435.4.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 436 | Predict | 30 | 6 | 9 | 15 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 436.1 | Predicting | 236 | 42 | 160 | 34 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 436.1.a | — | 80 | 9 | 50 | 21 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php`,… |
| 436.2 | Predicting | 7 | 1 | 4 | 2 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 436.3.a | — | 23 | 2 | 19 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 436.4 | — | 5 | 0 | 4 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 436.4.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 437 | Prevent | 33 | 7 | 15 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php`,… |
| 437.1 | Preventing | 4 | 2 | 1 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 437.1.a.1 | Prevent | 13 | 0 | 10 | 3 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 437.1.b | Prevent | 17 | 0 | 13 | 4 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.1.b.1 | Prevent | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/adr/0093-schema-1-62-le-prevent-value.md`, `docs/rules-diff-2026-10-09.md` |
| 437.1.b.1.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php` |
| 437.1.b.1.b | — | 26 | 4 | 17 | 5 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php`,… |
| 437.1.b.2 | Prevent | 9 | 1 | 7 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.2 | — | 9 | 2 | 4 | 3 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php`,… |
| 437.2.a | — | 3 | 1 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.3 | — | 18 | 3 | 15 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 437.3.a | — | 9 | 2 | 7 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/.agent/database.md` |
| 437.3.b | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php` |
| 437.3.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.4 | — | 18 | 1 | 13 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 437.5 | — | 10 | 1 | 9 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 437.5.a | — | 12 | 1 | 8 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.5.b | — | 7 | 1 | 4 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 437.6 | Prevent | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.6.a | Players | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.7 | Prevent | 17 | 1 | 11 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 438 | Replace | 19 | 3 | 7 | 9 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.1 | Replacing | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`,… |
| 438.1.a | — | 18 | 5 | 10 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.3 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 438.3.b.1 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php` |
| 438.4 | Replacing | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.5 | — | 8 | 1 | 4 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.5.a | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.6 | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.6.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7 | — | 8 | 1 | 5 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.7.a | Swapping Back | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7.b | — | 19 | 2 | 14 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Action/Replace.php`,… |
| 438.7.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7.c | — | 11 | 2 | 6 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Action/Replace.php`,… |
| 439 | Create | 44 | 8 | 24 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 439.1 | Creating | 23 | 5 | 18 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Ast/Index/NodeEffect.php` |
| 439.2 | — | 87 | 11 | 70 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/DeclaredTokenCharacteristicsTest.php`,… |
| 439.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 439.2.b | — | 16 | 1 | 11 | 4 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php` |
| 439.2.b.1 | — | 52 | 5 | 35 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 439.2.b.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-96-la-destination-dun-token.md` |
| 439.2.c | — | 31 | 3 | 17 | 11 | `docs/tasks/task-96-la-destination-dun-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 439.3 | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`,… |
| 439.3.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php` |
| 439.4 | — | 12 | 0 | 6 | 6 | `docs/tasks/task-97-choisir-un-joueur.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 439.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 439.6.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 440 | Burn | 50 | 7 | 29 | 14 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 440.1 | Burning | 58 | 7 | 37 | 14 | `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php`, `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 440.1.a | — | 20 | 3 | 11 | 6 | `docs/tasks/task-79-burn.md`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 440.2 | — | 24 | 1 | 18 | 5 | `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php`, `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 440.2.a | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php` |
| 440.3 | Burning | 2 | 0 | 1 | 1 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php` |
| 440.3.a | — | 12 | 0 | 9 | 3 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-79-burn.md` |
| 440.4 | — | 39 | 2 | 24 | 13 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 441 | Empower | 51 | 6 | 29 | 16 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `docs/adr/0028-schema-1-26-empowered.md` |
| 441.1 | Empowering | 42 | 5 | 23 | 14 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 441.1.a | Empowered | 75 | 3 | 52 | 20 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-41-empower.md`, `docs/adr/0028-schema-1-26-empowered.md` |
| 441.1.b | — | 31 | 1 | 24 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 441.1.c | — | 32 | 2 | 21 | 9 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `src/Plugin/Riftbound/Game/Action/Empower.php` |
| 441.1.c.1 | — | 62 | 7 | 47 | 8 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `docs/tasks/task-41-empower.md` |
| 441.2 | “Empowered” | 92 | 9 | 72 | 11 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/adr/0028-schema-1-26-empowered.md`, `docs/tasks/task-41-empower.md` |
| 441.2.a | — | 39 | 8 | 23 | 8 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php` |
| 441.3 | Empowering | 5 | 0 | 2 | 3 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 441.3.a | — | 17 | 1 | 15 | 1 | `src/Plugin/Riftbound/Game/Action/Empower.php`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`,… |
| 442 | Disempower | 48 | 4 | 26 | 18 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 442.1 | Disempowering | 38 | 8 | 18 | 12 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 442.1.a | Disempowering | 10 | 1 | 7 | 2 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 442.1.a.1 | — | 33 | 3 | 20 | 10 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `src/Plugin/Riftbound/Game/Action/Disempower.php`,… |
| 442.2 | Disempowering | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `src/Plugin/Riftbound/Game/Action/Disempower.php` |
| 442.2.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/Disempower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 443 | Skip | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 443.1 | Skipping | 13 | 2 | 6 | 5 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 443.1.a | Skip | 3 | 0 | 2 | 1 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`,… |
| 443.1.a.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` |
| 443.1.b | Skip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php` |
| 443.2 | — | 19 | 3 | 10 | 6 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 443.2.a | — | 13 | 2 | 4 | 7 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 443.4 | Skip | 7 | 0 | 3 | 4 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 444 | Pay | 286 | 22 | 173 | 91 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 444.1 | Paying | 188 | 46 | 126 | 16 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 444.1.a | Pay | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 444.2 | — | 38 | 4 | 24 | 10 | `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md`,… |
| 444.2.a | — | 156 | 9 | 86 | 61 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 444.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 444.2.c | — | 170 | 14 | 113 | 43 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 444.3 | Pay | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 444.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 445 | Movement | 14 | 0 | 4 | 10 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 446 | Moving | 5 | 1 | 2 | 2 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 446.1 | — | 135 | 19 | 101 | 15 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 446.2 | — | 7 | 5 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 446.3 | Moving | 9 | 0 | 5 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 446.3.a | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 446.3.c | Moving | 9 | 2 | 5 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 447 | Moving | 12 | 0 | 10 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php`,… |
| 447.1 | — | 11 | 3 | 5 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 447.2 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 447.2.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/adr/0046-schema-1-34-location-en-resolution.md`,… |
| 447.2.b | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/rules-diff-2026-10-09.md` |
| 447.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 448 | — | 5 | 0 | 2 | 3 | `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/tasks/task-128-les-plateaux-pre-montes-perimes.md`,… |
| 449 | Spells | 51 | 3 | 32 | 16 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 449.1 | — | 270 | 37 | 170 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 449.2 | Units | 8 | 0 | 5 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-73-move-vers-une-location-choisie.md`,… |
| 450 | — | 47 | 4 | 32 | 11 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 451 | Units | 18 | 1 | 10 | 7 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 452 | Units | 17 | 0 | 9 | 8 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 453 | — | 109 | 13 | 72 | 24 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-37-move-completed.md` |
| 454 | — | 47 | 8 | 29 | 10 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php`,… |
| 455 | — | 63 | 21 | 22 | 20 | `src/Plugin/Riftbound/Game/Action/Recall.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 456 | Recalls | 29 | 6 | 19 | 4 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 456.1 | — | 10 | 3 | 5 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 456.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Recall.php` |
| 456.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 457 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 457.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 458 | — | 38 | 3 | 26 | 9 | `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Action/Recall.php`,… |
| 458.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 459 | Combat | 16 | 0 | 3 | 13 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 460 | — | 8 | 2 | 3 | 3 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 460.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 461 | Combat | 14 | 2 | 9 | 3 | `src/Plugin/Riftbound/Game/Battlefield.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 461.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 461.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 461.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 462 | Combat | 13 | 0 | 6 | 7 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 462.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.b | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 463 | The Steps of Combat | 20 | 1 | 16 | 3 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 464 | Step 1: The Combat Showdown Step | 20 | 2 | 12 | 6 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 464.1 | Combat | 25 | 6 | 7 | 12 | `docs/tasks/task-60-emetteurs-de-phase.md`, `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 464.2 | — | 7 | 2 | 4 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 464.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 464.2.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 464.2.c | — | 84 | 9 | 56 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 464.2.c.1 | — | 52 | 7 | 33 | 12 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 464.2.c.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 464.2.c.2 | — | 11 | 3 | 5 | 3 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 464.2.c.3 | — | 92 | 10 | 60 | 22 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 464.2.c.3.a | — | 28 | 1 | 17 | 10 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 464.2.d | — | 11 | 1 | 6 | 4 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 464.2.e | — | 2 | 0 | 1 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 464.2.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465 | Step 2: The Combat Damage Step | 20 | 3 | 10 | 7 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 465.1 | — | 17 | 1 | 12 | 4 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 465.2 | — | 28 | 0 | 16 | 12 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 465.2.a | — | 41 | 3 | 25 | 13 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 465.2.b | — | 9 | 4 | 4 | 1 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.c | — | 36 | 1 | 23 | 12 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 465.2.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.c.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.c.2 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/rules-diff-2026-10-09.md` |
| 465.2.c.3 | Units | 10 | 1 | 7 | 2 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.c.4 | Units | 64 | 5 | 46 | 13 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 465.2.c.4.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`, `docs/rules-diff-2026-10-09.md`,… |
| 465.2.c.5 | — | 28 | 0 | 13 | 15 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 465.2.c.6 | — | 20 | 0 | 13 | 7 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 465.2.c.7 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` |
| 465.2.c.8 | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 465.2.c.9 | — | 4 | 0 | 2 | 2 | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 465.2.c.10 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465.2.d | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md`,… |
| 465.3 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466 | Step 3: The Resolution Step | 29 | 3 | 16 | 10 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php` |
| 466.1 | — | 40 | 3 | 21 | 16 | `docs/tasks/task-124-la-pile-de-continuations.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 466.1.a | — | 4 | 1 | 2 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 466.1.a.1 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 466.1.a.2 | — | 36 | 3 | 31 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php`,… |
| 466.2 | — | 11 | 0 | 9 | 2 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/rules-diff-2026-10-09.md` |
| 466.3 | — | 44 | 2 | 24 | 18 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.3.a | — | 14 | 0 | 9 | 5 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.3.b | — | 8 | 0 | 5 | 3 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.3.c | Units | 31 | 1 | 19 | 11 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`,… |
| 466.3.d | — | 26 | 3 | 15 | 8 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.5 | — | 24 | 1 | 14 | 9 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 466.5.a | — | 10 | 1 | 9 | 0 | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.5.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.5.c | — | 8 | 0 | 3 | 5 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/rules-diff-2026-10-09.md`,… |
| 466.5.d | Establishing Control | 15 | 2 | 8 | 5 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 466.5.e | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 466.7 | — | 39 | 5 | 19 | 15 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 466.7.a | — | 23 | 2 | 20 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 466.7.b | — | 4 | 1 | 2 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php`,… |
| 466.7.c | — | 22 | 2 | 16 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`,… |
| 467 | Scoring | 11 | 2 | 3 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 468 | Scoring | 21 | 1 | 13 | 7 | `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`, `docs/PROJECT_GUIDELINES.md`,… |
| 468.1 | — | 26 | 4 | 14 | 8 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`,… |
| 469 | — | 25 | 3 | 11 | 11 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md`,… |
| 469.1 | Conquer | 142 | 10 | 96 | 36 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 469.2 | Hold | 76 | 6 | 55 | 15 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 470 | — | 59 | 14 | 35 | 10 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 471 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 471.1 | — | 31 | 4 | 18 | 9 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 471.1.a.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 471.1.b | — | 25 | 1 | 16 | 8 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 471.1.b.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 471.2 | — | 16 | 1 | 8 | 7 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 471.2.a | Conquer abilities | 2 | 0 | 1 | 1 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 471.2.b | Hold abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 471.2.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 472 | — | 46 | 7 | 29 | 10 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 473 | Layers | 70 | 0 | 59 | 11 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 474 | — | 1 | 0 | 1 | 0 | `docs/PROJECT_GUIDELINES.md` |
| 475 | — | 4 | 0 | 3 | 1 | `docs/PROJECT_GUIDELINES.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` |
| 476 | — | 193 | 4 | 133 | 56 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/RecordingCharacteristics.php`,… |
| 476.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 476.2 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 476.3 | — | 23 | 3 | 15 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/MightyNonRecruitAndSpentBuffsTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 477 | — | 79 | 5 | 64 | 10 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 477.1 | — | 52 | 1 | 33 | 18 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 477.1.a | — | 43 | 5 | 33 | 5 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/GainTagInstruction.php`,… |
| 477.1.a.1 | — | 21 | 3 | 12 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Layers/EffectLayer.php`,… |
| 477.1.b | — | 88 | 9 | 59 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 477.1.b.1 | — | 5 | 0 | 4 | 1 | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md`,… |
| 477.1.b.1.a | — | 16 | 3 | 12 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php`,… |
| 477.1.b.1.b | — | 15 | 2 | 10 | 3 | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md`, `src/Plugin/Riftbound/Game/Layers/CopyOf.php`,… |
| 477.1.b.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/CopyTextShape.php` |
| 477.1.c | — | 4 | 0 | 1 | 3 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 477.2 | — | 222 | 15 | 164 | 43 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.2.a | — | 105 | 14 | 64 | 27 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 477.2.b | — | 10 | 0 | 10 | 0 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`,… |
| 477.2.c | Abilities | 10 | 0 | 3 | 7 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 477.3 | — | 159 | 11 | 104 | 44 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 477.3.a | — | 18 | 0 | 14 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.3.b | — | 146 | 10 | 85 | 51 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.3.c | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md`,… |
| 477.3.d | Might Bonuses | 17 | 0 | 10 | 7 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php`,… |
| 477.3.e | — | 36 | 2 | 27 | 7 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 477.3.e.1 | — | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 477.3.e.1.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`,… |
| 477.3.e.1.b | — | 7 | 0 | 5 | 2 | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 477.3.e.2 | — | 8 | 2 | 5 | 1 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `tests/Api/GameSessionOptionalCostTest.php`,… |
| 477.3.e.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php` |
| 477.3.e.2.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` |
| 478 | — | 51 | 0 | 26 | 25 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-43-static.md`, `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` |
| 478.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 479 | — | 49 | 0 | 25 | 24 | `docs/tasks/task-43-static.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 479.2 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 480 | — | 84 | 0 | 68 | 16 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/adr/0021-schema-1-16-activeeffects.md` |
| 480.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.1.a | Timestamps | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 480.1.b | Timestamps | 2 | 0 | 2 | 0 | `docs/adr/0021-schema-1-16-activeeffects.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 480.2 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.3 | — | 22 | 0 | 20 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php` |
| 481 | Modes of Play | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/PROJECT_GUIDELINES.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md` |
| 483 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/GameMode.php` |
| 483.1 | Number of Players | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 483.2.a | — | 11 | 0 | 5 | 6 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 483.3 | Victory Score | 10 | 0 | 5 | 5 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 483.7 | First Turn Process | 10 | 1 | 7 | 2 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 485 | — | 28 | 1 | 21 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 485.1 | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 485.3 | Victory Score | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.4 | Battlefield Count | 32 | 2 | 24 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 485.4.a | — | 23 | 4 | 19 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php`, `docs/getdesign.md` |
| 485.5 | Setup | 40 | 3 | 37 | 0 | `docs/getdesign.md`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.7 | First Turn Process | 84 | 2 | 70 | 12 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` |
| 486 | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 486.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 486.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 486.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 486.5 | Setup | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 486.6.a.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 487.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 487.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 487.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 487.7 | First Turn Process | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 488.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 488.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 488.5 | Setup | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 488.7 | First Turn Process | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 489.4.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.5 | Setup | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.6.a.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.7 | First Turn Process | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 489.8 | Unique Rules | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.c | Control | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.f | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.g | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.g.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.i | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 649 | Conceding | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 700 | Additional Rules | 1 | 0 | 0 | 1 | `docs/tasks/task-98-la-charge-utile-dun-fait.md` |
| 701 | Buffs | 14 | 0 | 3 | 11 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 702 | Buffs | 6 | 0 | 4 | 2 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 702.2 | Buffs | 8 | 0 | 4 | 4 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.2.a | — | 13 | 3 | 6 | 4 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 702.2.b | Spending | 191 | 34 | 121 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpendBuffAdditionalCostTest.php`,… |
| 702.2.b.1 | — | 70 | 10 | 48 | 12 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 702.2.b.2 | — | 35 | 7 | 19 | 9 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.3 | — | 79 | 8 | 53 | 18 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 702.3.a | — | 8 | 0 | 5 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 703 | — | 43 | 4 | 28 | 11 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 704 | Buffs | 62 | 5 | 34 | 23 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 704.1 | Buffs | 12 | 0 | 9 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 705 | — | 48 | 4 | 34 | 10 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-26-spend-buff.md` |
| 705.1 | Champions | 9 | 0 | 4 | 5 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 706 | Mighty | 8 | 3 | 4 | 1 | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 707 | Mighty | 21 | 1 | 12 | 8 | `src/Plugin/Riftbound/Game/Effect/Condition/SubjectIsMighty.php`,… |
| 708 | — | 83 | 13 | 54 | 16 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/MightBoundShape.php`,… |
| 709 | — | 106 | 6 | 67 | 33 | `docs/tasks/task-25-became-mighty.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 710 | — | 100 | 10 | 70 | 20 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 711 | — | 66 | 4 | 46 | 16 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 712 | Bonus Damage | 21 | 0 | 10 | 11 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 713 | Bonus Damage | 61 | 4 | 45 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`,… |
| 714 | — | 15 | 3 | 9 | 3 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`, `tests/Plugin/Riftbound/Game/Damage/BonusDamageTest.php`,… |
| 714.1 | — | 16 | 4 | 8 | 4 | `src/Plugin/Riftbound/Game/Damage/BonusDamageModifier.php`,… |
| 714.2 | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`,… |
| 715 | — | 16 | 0 | 9 | 7 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.1 | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 715.2 | — | 14 | 2 | 8 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.3 | — | 16 | 0 | 10 | 6 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 715.4 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.4.a | — | 4 | 0 | 0 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 716 | Attachment | 7 | 0 | 4 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 718 | Attached | 49 | 3 | 38 | 8 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 718.1 | — | 29 | 6 | 18 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 718.2 | — | 8 | 0 | 2 | 6 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 718.3 | — | 90 | 10 | 57 | 23 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 718.4 | — | 16 | 3 | 10 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php`,… |
| 718.5 | Attached | 5 | 0 | 2 | 3 | `docs/tasks/task-130-le-controle-qui-change.md`,… |
| 718.5.a | Attached | 1 | 0 | 1 | 0 | `tests/Api/GameSessionBattlefieldsTest.php` |
| 718.5.c | Attached | 18 | 1 | 13 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 718.5.d | — | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 718.5.e | Attached | 36 | 2 | 22 | 12 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 718.5.f | — | 16 | 1 | 11 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 719 | — | 31 | 1 | 19 | 11 | `docs/tasks/task-113-le-tag-dune-population-de-passive.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 719.1 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.2 | — | 4 | 0 | 4 | 0 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 719.3 | — | 52 | 3 | 39 | 10 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Api/GameSessionBattlefieldsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 719.3.a | — | 32 | 1 | 17 | 14 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 719.4 | — | 9 | 2 | 6 | 1 | `tests/Api/GameSessionBattlefieldsTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 719.5 | — | 56 | 2 | 40 | 14 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.5.a | — | 4 | 0 | 1 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 720 | Inactive | 3 | 0 | 0 | 3 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` |
| 721 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 721.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` |
| 721.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` |
| 722 | Inactive | 1 | 0 | 0 | 1 | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` |
| 725 | Inactive | 1 | 0 | 0 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 725.3 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-63-weaponmaster.md` |
| 726 | Dependent Keywords | 1 | 0 | 0 | 1 | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` |
| 727 | Keywords | 3 | 0 | 0 | 3 | `docs/tasks/task-101-les-nombres-derives.md`,… |
| 727.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 727.1.a.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-98-la-charge-utile-dun-fait.md` |
| 727.1.b.2 | — | 7 | 0 | 2 | 5 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 728 | XP | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json`,… |
| 729 | XP | 29 | 5 | 18 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 729.1 | — | 15 | 1 | 13 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 729.1.a | XP | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 729.2 | — | 14 | 1 | 6 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 730 | XP | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 730.1 | — | 56 | 11 | 33 | 12 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Player.php` |
| 730.2 | — | 104 | 11 | 75 | 18 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 731 | XP | 24 | 0 | 19 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 733 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php`,… |
| 734 | Additional Turns | 3 | 2 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 735 | — | 36 | 8 | 22 | 6 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 736 | — | 13 | 2 | 10 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0084-schema-1-61-la-file-des-tours.md`,… |
| 737 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 738 | — | 47 | 3 | 35 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 740 | — | 15 | 0 | 11 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `.agent/mesures.md` |
| 740.1 | — | 12 | 1 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 740.1.a | — | 494 | 67 | 370 | 57 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 740.1.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 740.2 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md`,… |
| 740.2.a | — | 175 | 21 | 107 | 47 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 740.2.b | — | 13 | 2 | 9 | 2 | `src/Plugin/Riftbound/Game/Trigger/TriggerDesignation.php`,… |
| 740.2.c | — | 14 | 2 | 10 | 2 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`,… |
| 740.3.a | — | 25 | 2 | 18 | 5 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 740.4.a.1 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` |
| 740.4.a.2 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 742 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 745 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-97-choisir-un-joueur.md` |
| 749 | Counters | 2 | 0 | 1 | 1 | `docs/adr/0025-schema-1-23-stage-de-la-suspension.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 750 | Making New Choices | 4 | 0 | 2 | 2 | `docs/getdesign.md`, `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-13-ux-combat-showdown-v15.md` |
| 751 | — | 32 | 9 | 18 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 752.1 | — | 44 | 5 | 25 | 14 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 752.2 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 753 | — | 29 | 7 | 15 | 7 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.1 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.2 | — | 14 | 2 | 8 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 754 | — | 12 | 0 | 8 | 4 | `src/Plugin/Riftbound/Game/Effect/NewChoicesInstruction.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 755 | — | 10 | 0 | 7 | 3 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 756 | Untargetability | 1 | 0 | 0 | 1 | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` |
| 757 | — | 31 | 0 | 23 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 757.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 758 | — | 24 | 2 | 17 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 758.1 | — | 29 | 1 | 15 | 13 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 758.2.a | — | 2 | 0 | 0 | 2 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` |
| 759 | Naming Cards, Types, and Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 762 | — | 57 | 15 | 37 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 762.1 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 762.2 | — | 11 | 0 | 7 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763 | — | 17 | 5 | 7 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/NamedInResolutionCardsTest.php`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763.1 | — | 25 | 1 | 11 | 13 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 800 | Keywords | 6 | 0 | 4 | 2 | `docs/tasks/task-01-vocabulaire-et-contrats.md`, `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`,… |
| 801 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 801.3.a | — | 6 | 0 | 2 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 801.3.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 802 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 803 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 805 | Accelerate | 54 | 4 | 26 | 24 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/task-85-l-etat-d-entree.md` |
| 805.1 | — | 13 | 1 | 11 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 805.1.a | — | 46 | 5 | 33 | 8 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 805.1.a.1 | — | 19 | 3 | 9 | 7 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php` |
| 805.1.a.2 | — | 7 | 0 | 3 | 4 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/rules-diff-2026-10-09.md` |
| 805.2 | — | 22 | 5 | 16 | 1 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 805.2.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 805.2.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 805.3 | — | 9 | 0 | 7 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` |
| 805.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php` |
| 805.5 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php` |
| 805.6 | — | 37 | 2 | 24 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-85-l-etat-d-entree.md`,… |
| 805.6.a | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 806 | Action | 13 | 2 | 7 | 4 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 806.1 | — | 20 | 2 | 13 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 806.1.a | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 806.1.b | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c | — | 1 | 0 | 0 | 1 | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` |
| 806.1.c.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c.2 | — | 23 | 1 | 17 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 806.2 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md`,… |
| 806.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php` |
| 806.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 806.4.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-29-capacites-activees.md` |
| 806.4.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 807 | Assault | 58 | 6 | 34 | 18 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1.a | — | 11 | 3 | 8 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 807.1.b | — | 19 | 3 | 14 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 807.1.b.2 | — | 13 | 1 | 9 | 3 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`,… |
| 807.1.b.3 | — | 45 | 3 | 38 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 807.1.c | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 807.1.d.1 | — | 32 | 3 | 21 | 8 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.2 | — | 101 | 2 | 80 | 19 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.3 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` |
| 808 | Deathknell | 16 | 2 | 6 | 8 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-57-temporary.md`,… |
| 808.1.b.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `tests/Api/GameSessionTriggerTest.php` |
| 808.1.c | — | 27 | 2 | 16 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php`,… |
| 808.1.d | — | 27 | 2 | 21 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerAmplifierTest.php`, `src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php`,… |
| 808.1.d.1 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 808.1.d.2 | — | 44 | 3 | 32 | 9 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 808.1.d.3 | — | 151 | 11 | 110 | 30 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 808.2 | — | 5 | 1 | 3 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SvellsongurTextTwiceTest.php`, `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 808.2.a | — | 15 | 0 | 8 | 7 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 809 | Deflect | 44 | 3 | 29 | 12 | `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php`, `docs/tasks/task-42-couts-additionnels.md`, `tests/Api/GameSessionTargetTest.php` |
| 809.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.b.2 | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 809.1.b.3 | — | 24 | 5 | 14 | 5 | `docs/tasks/task-91-deflect-accorde.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.c | — | 134 | 8 | 97 | 29 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCostTest.php`,… |
| 809.1.c.1 | — | 59 | 7 | 37 | 15 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 809.1.d | — | 8 | 0 | 4 | 4 | `docs/tasks/task-91-deflect-accorde.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`,… |
| 809.2 | — | 79 | 2 | 58 | 19 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 809.3 | — | 33 | 0 | 21 | 12 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 810 | Ganking | 51 | 8 | 27 | 16 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 810.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 810.1.b | — | 11 | 0 | 9 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 810.1.c | — | 5 | 2 | 2 | 1 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`,… |
| 810.1.c.1 | — | 37 | 0 | 28 | 9 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.2 | — | 81 | 3 | 67 | 11 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 810.3 | — | 16 | 0 | 14 | 2 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 811 | Hidden | 48 | 5 | 21 | 22 | `src/Plugin/Riftbound/Game/Trigger/TriggerOrigin.php`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 811.1 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 811.1.b | — | 164 | 13 | 130 | 21 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c | — | 16 | 0 | 8 | 8 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`,… |
| 811.1.c.1 | — | 28 | 0 | 23 | 5 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c.2 | — | 15 | 2 | 10 | 3 | `tests/Plugin/Riftbound/Game/Action/HideTest.php`, `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php` |
| 811.1.c.3 | — | 10 | 0 | 4 | 6 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 811.1.d | — | 27 | 0 | 16 | 11 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`,… |
| 811.1.d.1 | — | 36 | 5 | 26 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.1.a | — | 16 | 1 | 11 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.1.d.2 | — | 52 | 3 | 34 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.2.a | — | 18 | 1 | 8 | 9 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.1.d.3 | — | 27 | 2 | 10 | 15 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.2 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` |
| 811.3 | — | 34 | 1 | 24 | 9 | `docs/tasks/task-134-cacher-une-carte.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 811.5 | — | 49 | 1 | 33 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 811.5.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` |
| 811.6 | — | 67 | 3 | 33 | 31 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.6.a | — | 7 | 0 | 5 | 2 | `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 812 | Legion | 22 | 3 | 17 | 2 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1 | — | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.b.1 | Legion | 39 | 5 | 28 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.b.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-111-legion.md` |
| 812.1.c | — | 135 | 21 | 89 | 25 | `docs/tasks/task-111-legion.md`, `tests/Plugin/Riftbound/Service/GameSetup/LegionAndTurnHistoryTest.php`,… |
| 812.2 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 812.3 | Legion | 21 | 1 | 14 | 6 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 813 | Reaction | 17 | 2 | 11 | 4 | `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 813.1 | — | 30 | 3 | 21 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 813.1.b | Reaction | 17 | 1 | 14 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 813.1.c | Reaction | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 813.1.c.1 | — | 51 | 4 | 37 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.c.2 | — | 21 | 1 | 17 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.2 | — | 13 | 0 | 8 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.3 | — | 16 | 1 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 813.3.a | — | 8 | 0 | 5 | 3 | `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-12-ux-chaine-reactions.md`,… |
| 813.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 813.4.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 814 | Shield | 45 | 2 | 25 | 18 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 814.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MightKeyword.php` |
| 814.1.b | — | 6 | 0 | 5 | 1 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`,… |
| 814.1.b.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 814.1.b.3 | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardProfile.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 814.1.c | — | 10 | 1 | 5 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 814.2 | — | 30 | 0 | 20 | 10 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 814.3 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 815 | Tank | 41 | 4 | 20 | 17 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.b | — | 21 | 1 | 14 | 6 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 815.1.c | — | 23 | 1 | 18 | 4 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`,… |
| 815.1.c.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.c.2 | — | 14 | 1 | 8 | 5 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 815.2 | — | 24 | 1 | 18 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`,… |
| 815.3 | — | 15 | 0 | 10 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 816 | Temporary | 31 | 4 | 14 | 13 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 816.1 | — | 10 | 0 | 3 | 7 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 816.1.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 816.1.b | — | 65 | 6 | 47 | 12 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Api/GameSessionTemporaryTest.php`, `docs/tasks/task-57-temporary.md` |
| 816.1.c | — | 29 | 2 | 21 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 816.2 | — | 27 | 1 | 20 | 6 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-57-temporary.md`,… |
| 816.3 | — | 47 | 6 | 33 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 817 | Vision | 17 | 2 | 7 | 8 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 817.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 817.1.b | — | 11 | 0 | 8 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.1.c | — | 6 | 0 | 2 | 4 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2 | — | 15 | 0 | 8 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 818 | Equip | 20 | 1 | 10 | 9 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1 | Equip | 15 | 2 | 6 | 7 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 818.1.a | Equip | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 818.1.b | Equip | 34 | 1 | 23 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`,… |
| 818.1.b.1 | Equip’s | 33 | 3 | 23 | 7 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 818.1.b.2 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Ast/Index/ChainLink.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 818.1.c.2 | Equip | 31 | 2 | 21 | 8 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1.c.4 | Equip | 2 | 0 | 0 | 2 | `docs/tasks/task-64-level-et-xp-depense.md` |
| 818.2 | — | 5 | 0 | 3 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 818.2.a | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 818.3 | Equipped | 27 | 4 | 19 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectIsEquipped.php`,… |
| 818.3.b | — | 6 | 3 | 2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php`,… |
| 818.4 | — | 2 | 0 | 2 | 0 | `tests/Api/GameSessionEquipTest.php` |
| 818.5 | Equip | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 819 | Quick-Draw | 42 | 3 | 24 | 15 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 819.1 | Quick-Draw | 14 | 2 | 8 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.a | Quick-Draw | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 819.1.b | — | 22 | 2 | 13 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.c | Quick-Draw | 19 | 4 | 11 | 4 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 819.1.d | Quick-Draw | 13 | 1 | 8 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 819.2 | — | 12 | 0 | 8 | 4 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 820 | Repeat | 42 | 1 | 26 | 15 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1 | Repeat | 12 | 2 | 6 | 4 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.a | Repeat | 1 | 0 | 0 | 1 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` |
| 820.1.b | Repeat | 4 | 1 | 2 | 1 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.c | Repeat | 51 | 6 | 41 | 4 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 820.1.c.1 | — | 25 | 3 | 14 | 8 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 820.1.c.2 | — | 62 | 6 | 41 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 820.1.c.3 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 820.1.d | Repeat | 33 | 5 | 20 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.d.1 | — | 6 | 0 | 1 | 5 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php` |
| 820.2 | — | 24 | 2 | 16 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 820.2.a | — | 63 | 6 | 35 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-82-executer-n-fois.md`,… |
| 820.3 | — | 53 | 2 | 29 | 22 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 820.3.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md` |
| 820.4 | Repeat | 5 | 0 | 0 | 5 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 821 | Weaponmaster | 59 | 5 | 30 | 24 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquipTest.php`,… |
| 821.1 | Weaponmaster | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 821.1.a | Weaponmaster | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 821.1.b | Weaponmaster | 12 | 0 | 6 | 6 | `docs/tasks/task-63-weaponmaster.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 821.1.c | Weaponmaster | 74 | 14 | 53 | 7 | `tests/Api/GameSessionWeaponmasterTest.php`, `tests/Plugin/Riftbound/Game/Play/TargetRequirementTest.php`,… |
| 821.1.c.1 | Weaponmaster | 5 | 1 | 1 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 821.1.c.2 | — | 32 | 3 | 20 | 9 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`,… |
| 821.1.c.3 | — | 9 | 1 | 4 | 4 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`,… |
| 821.1.c.4 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`,… |
| 821.1.c.5 | — | 18 | 3 | 8 | 7 | `docs/tasks/task-63-weaponmaster.md`, `tests/Api/GameSessionWeaponmasterTest.php`,… |
| 821.1.c.6 | — | 20 | 0 | 13 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 821.1.c.7 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 821.2 | Weaponmaster | 7 | 0 | 2 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 822 | Ambush | 25 | 2 | 15 | 8 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 822.1 | Ambush | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 822.1.a | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 822.1.b | — | 85 | 7 | 55 | 23 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 822.1.c | — | 8 | 1 | 3 | 4 | `docs/tasks/task-28-ganking-ambush.md`, `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 822.1.d | Ambush | 18 | 0 | 12 | 6 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`,… |
| 822.2 | — | 19 | 0 | 15 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-28-ganking-ambush.md`,… |
| 822.3 | — | 48 | 3 | 32 | 13 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 822.3.a | — | 30 | 3 | 23 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 822.4 | Ambush | 7 | 0 | 6 | 1 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`, `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php` |
| 823 | Hunt | 16 | 4 | 5 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-28-ganking-ambush.md` |
| 823.1 | Hunt | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 823.1.b | Hunt | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 823.1.c | Hunt | 1 | 0 | 0 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` |
| 823.1.c.1 | Hunt | 21 | 2 | 18 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 823.1.c.2 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` |
| 823.1.c.3 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 823.2 | — | 11 | 1 | 6 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 824 | Level | 34 | 1 | 17 | 16 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-111-legion.md`, `docs/tasks/task-91-deflect-accorde.md` |
| 824.1 | Level | 2 | 0 | 1 | 1 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php` |
| 824.1.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 824.1.b | — | 13 | 0 | 11 | 2 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 824.1.b.1 | — | 76 | 8 | 61 | 7 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 824.1.b.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Game/Layers/LevelGrant.php` |
| 824.1.c | — | 79 | 12 | 57 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`,… |
| 824.1.c.1 | — | 23 | 2 | 16 | 5 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 824.1.d | — | 29 | 6 | 17 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`,… |
| 825 | Unique | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 825.1 | Unique | 1 | 0 | 0 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` |
| 825.3 | Unique | 2 | 0 | 1 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.3.a | — | 4 | 0 | 2 | 2 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.4 | — | 12 | 1 | 5 | 6 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 826 | Backline | 26 | 7 | 11 | 8 | `tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php`,… |
| 826.3 | — | 11 | 0 | 9 | 2 | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`,… |
| 826.4 | — | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 826.4.b | — | 5 | 1 | 2 | 2 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 826.5 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 826.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 827 | Empower | 46 | 6 | 24 | 16 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1 | Empower | 4 | 2 | 1 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1.a | Empower | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 827.1.b | Empower | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 827.1.b.1 | — | 46 | 2 | 31 | 13 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 827.1.c.1 | Empower | 84 | 15 | 46 | 23 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.1.c.2 | Empower | 15 | 1 | 2 | 12 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`, `docs/tasks/task-41-empower.md`,… |
| 827.1.c.3 | Empower | 30 | 6 | 15 | 9 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 827.2 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.2.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 827.4 | Empower | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 828 | Empowered | 66 | 3 | 39 | 24 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 828.1 | Empowered | 5 | 1 | 2 | 2 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-41-empower.md`,… |
| 828.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 828.1.b | — | 6 | 0 | 0 | 6 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 828.1.b.1 | — | 107 | 4 | 86 | 17 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 828.1.c | — | 77 | 6 | 57 | 14 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 828.1.d | — | 34 | 1 | 20 | 13 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`,… |
| 829 | Flow | 56 | 5 | 36 | 15 | `src/Plugin/Riftbound/Game/Layers/AlternateCostKeyword.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 829.1 | Flow | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Service/GameSetup/FlowShape.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.a | Flow | 5 | 0 | 4 | 1 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`,… |
| 829.1.b | — | 80 | 7 | 60 | 13 | `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 829.1.b.1 | — | 53 | 4 | 35 | 14 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Game/Action/LeaveChain.php`,… |
| 829.1.b.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 829.1.c | Flow | 16 | 1 | 9 | 6 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.1 | — | 47 | 4 | 36 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.2 | Flow | 8 | 1 | 4 | 3 | `src/Plugin/Riftbound/Service/GameSetup/FlowShape.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.3 | — | 6 | 0 | 3 | 3 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `docs/adr/0043-schema-1-32-alternate-play-cost.md`,… |
| 829.2 | Flow | 5 | 0 | 1 | 4 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/CLAUDE_CODE_HANDOFF.md`,… |

## Citations vers un numéro que le règlement ne porte pas

Une par ligne, avec son fichier : c'est la seule section de ce rapport où le numéro de ligne compte, parce qu'il faut aller voir.

| Règle citée | Nature | Fichier | Ligne | Contexte |
|---|---|---|---|---|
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
| 180.1 | documentaire | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` | 5 | **Décideur** : tranché par les règles 180.1, 186.1 et 119 |
| 180.1 | documentaire | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` | 28 | - **`CardInstance::$isToken`** — « *cet objet est un token* » (180.1). C'est un… |
| 131.4 | documentaire | `docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md` | 87 | (131.4, la stance de `CostModifier` `#derive-jamais-stocke`), et un `CardCost`… |
| 472.2.a | documentaire | `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` | 57 | - la citation « 472.2.a » de la grammaire est corrigée en 477.2.a… |
| 103.2.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 22 | \| +1 \| 103.1 → 103.1.b.4 \| 103.2 → 103.2.b.4 \| 7 \| |
| 103.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 23 | \| +1 \| 103.2 → 103.4.c \| 103.3 → 103.5.c \| 22 \| |
| 108.4.e | documentaire | `docs/rules-diff-2026-10-09.md` | 24 | \| +1 \| 108.4.d → 108.4.d \| 108.4.e → 108.4.e \| 1 \| |
| 108.4.e | documentaire | `docs/rules-diff-2026-10-09.md` | 24 | \| +1 \| 108.4.d → 108.4.d \| 108.4.e → 108.4.e \| 1 \| |
| 143.2.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 26 | \| +1 \| 143.2.b.1 → 143.2.b.1 \| 143.2.c.1 → 143.2.c.1 \| 1 \| |
| 143.2.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 26 | \| +1 \| 143.2.b.1 → 143.2.b.1 \| 143.2.c.1 → 143.2.c.1 \| 1 \| |
| 191.5.e | documentaire | `docs/rules-diff-2026-10-09.md` | 27 | \| +1 \| 191.1 → 191.4.e \| 191.2 → 191.5.e \| 17 \| |
| 323.7.a | documentaire | `docs/rules-diff-2026-10-09.md` | 30 | \| -1 \| 323.8.a → 323.8.a \| 323.7.a → 323.7.a \| 1 \| |
| 323.7.a | documentaire | `docs/rules-diff-2026-10-09.md` | 30 | \| -1 \| 323.8.a → 323.8.a \| 323.7.a → 323.7.a \| 1 \| |
| 404.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 35 | \| +1 \| 396 → 403.1.b \| 397 → 404.1.b \| 22 \| |
| 412.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 38 | \| +1 \| 411.2 → 411.6.a \| 412.2 → 412.6.a \| 7 \| |
| 412.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 38 | \| +1 \| 411.2 → 411.6.a \| 412.2 → 412.6.a \| 7 \| |
| 414.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 39 | \| +1 \| 413 → 413.4.a \| 414 → 414.4.a \| 9 \| |
| 414.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 40 | \| +1 \| 413.4.c → 415.2 \| 414.4.c → 416.2 \| 17 \| |
| 416.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 41 | \| +1 \| 415.3.a → 416.1.c \| 416.3.a → 417.1.c \| 7 \| |
| 417.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 43 | \| +1 \| 416.2.a → 417.3 \| 417.2.a → 418.3 \| 16 \| |
| 418.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 44 | \| +1 \| 417.4 → 419.2.a \| 418.4 → 420.2.a \| 24 \| |
| 420.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 46 | \| +1 \| 419.3.c → 419.4.a \| 420.3.c → 420.4.a \| 3 \| |
| 420.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 46 | \| +1 \| 419.3.c → 419.4.a \| 420.3.c → 420.4.a \| 3 \| |
| 423.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 49 | \| +1 \| 422.5 → 423.1.a.2 \| 423.5 → 424.1.a.2 \| 6 \| |
| 424.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 50 | \| +1 \| 423.1.c → 427.3 \| 424.1.c → 428.3 \| 44 \| |
| 432.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 53 | \| +1 \| 429.4 → 431.1.c \| 430.4 → 432.1.c \| 17 \| |
| 432.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 54 | \| +1 \| 431.2 → 431.3.b \| 432.2 → 432.3.b \| 8 \| |
| 432.3.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 55 | \| +1 \| 431.3.c.1 → 431.4.a \| 432.3.c.1 → 432.4.a \| 3 \| |
| 432.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 55 | \| +1 \| 431.3.c.1 → 431.4.a \| 432.3.c.1 → 432.4.a \| 3 \| |
| 435.1.g | documentaire | `docs/rules-diff-2026-10-09.md` | 56 | \| +1 \| 432 → 434.1.g \| 433 → 435.1.g \| 23 \| |
| 438.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 57 | \| +1 \| 434.2 → 437.1.b.2 \| 435.2 → 438.1.b.2 \| 40 \| |
| 440.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 59 | \| +1 \| 438 → 439.2.c \| 439 → 440.2.c \| 30 \| |
| 442.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 61 | \| +1 \| 441 → 441.1.c \| 442 → 442.1.c \| 5 \| |
| 445.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 62 | \| +1 \| 441.2 → 444.1.a \| 442.2 → 445.1.a \| 24 \| |
| 445.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 63 | \| +1 \| 444.2.a → 444.2.b \| 445.2.a → 445.2.b \| 2 \| |
| 445.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 63 | \| +1 \| 444.2.a → 444.2.b \| 445.2.a → 445.2.b \| 2 \| |
| 445.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 64 | \| +1 \| 444.3 → 444.3.a \| 445.3 → 445.3.a \| 2 \| |
| 445.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 64 | \| +1 \| 444.3 → 444.3.a \| 445.3 → 445.3.a \| 2 \| |
| 448.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 66 | \| +2 \| 446.2 → 447.2.b \| 448.2 → 449.2.b \| 10 \| |
| 449.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 66 | \| +2 \| 446.2 → 447.2.b \| 448.2 → 449.2.b \| 10 \| |
| 466.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 72 | \| +2 \| 464 → 464.2.a \| 466 → 466.2.a \| 4 \| |
| 466.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 73 | \| +2 \| 464.2.c → 464.2.c.3.a \| 466.2.c → 466.2.c.3.a \| 7 \| |
| 466.2.c.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 73 | \| +2 \| 464.2.c → 464.2.c.3.a \| 466.2.c → 466.2.c.3.a \| 7 \| |
| 467.2.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 74 | \| +2 \| 465 → 465.2.c.2 \| 467 → 467.2.c.2 \| 9 \| |
| 467.2.c.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 75 | \| +2 \| 465.2.c.4 → 465.2.c.4.a \| 467.2.c.4 → 467.2.c.4.a \| 2 \| |
| 467.2.c.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 75 | \| +2 \| 465.2.c.4 → 465.2.c.4.a \| 467.2.c.4 → 467.2.c.4.a \| 2 \| |
| 467.2.c.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 76 | \| +2 \| 465.2.c.6 → 466.1.a.1 \| 467.2.c.6 → 468.1.a.1 \| 11 \| |
| 468.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 76 | \| +2 \| 465.2.c.6 → 466.1.a.1 \| 467.2.c.6 → 468.1.a.1 \| 11 \| |
| 468.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 77 | \| +2 \| 466.2 → 466.3.b \| 468.2 → 468.3.b \| 4 \| |
| 468.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 77 | \| +2 \| 466.2 → 466.3.b \| 468.2 → 468.3.b \| 4 \| |
| 468.3.d | documentaire | `docs/rules-diff-2026-10-09.md` | 78 | \| +2 \| 466.3.d → 466.5.c \| 468.3.d → 468.5.c \| 7 \| |
| 468.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 78 | \| +2 \| 466.3.d → 466.5.c \| 468.3.d → 468.5.c \| 7 \| |
| 468.5.e | documentaire | `docs/rules-diff-2026-10-09.md` | 79 | \| +2 \| 466.5.e → 466.7.c \| 468.5.e → 468.7.c \| 6 \| |
| 468.7.c | documentaire | `docs/rules-diff-2026-10-09.md` | 79 | \| +2 \| 466.5.e → 466.7.c \| 468.5.e → 468.7.c \| 6 \| |
| 473.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 80 | \| +2 \| 469 → 471.2.c \| 471 → 473.2.c \| 16 \| |
| 488.6.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 87 | \| +2 \| 486.5 → 486.6.a.2 \| 488.5 → 488.6.a.2 \| 6 \| |
| 490.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 93 | \| +2 \| 488.4.a → 488.5 \| 490.4.a → 490.5 \| 3 \| |
| 490.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 93 | \| +2 \| 488.4.a → 488.5 \| 490.4.a → 490.5 \| 3 \| |
| 490.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 98 | \| +1 \| 489.4.a → 489.4.a \| 490.4.a → 490.4.a \| 1 \| |
| 490.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 98 | \| +1 \| 489.4.a → 489.4.a \| 490.4.a → 490.4.a \| 1 \| |
| 491.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 99 | \| +2 \| 489.5 → 489.6.a.3 \| 491.5 → 491.6.a.3 \| 12 \| |
| 491.6.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 99 | \| +2 \| 489.5 → 489.6.a.3 \| 491.5 → 491.6.a.3 \| 12 \| |
| 491.8 | documentaire | `docs/rules-diff-2026-10-09.md` | 100 | \| +2 \| 489.8 → 489.8.a \| 491.8 → 491.8.a \| 2 \| |
| 491.8.a | documentaire | `docs/rules-diff-2026-10-09.md` | 100 | \| +2 \| 489.8 → 489.8.a \| 491.8 → 491.8.a \| 2 \| |
| 491.8.c | documentaire | `docs/rules-diff-2026-10-09.md` | 101 | \| +2 \| 489.8.c → 489.8.f \| 491.8.c → 491.8.f \| 9 \| |
| 491.8.f | documentaire | `docs/rules-diff-2026-10-09.md` | 101 | \| +2 \| 489.8.c → 489.8.f \| 491.8.c → 491.8.f \| 9 \| |
| 491.8.g | documentaire | `docs/rules-diff-2026-10-09.md` | 102 | \| +2 \| 489.8.g → 489.8.g \| 491.8.g → 491.8.g \| 1 \| |
| 491.8.g | documentaire | `docs/rules-diff-2026-10-09.md` | 102 | \| +2 \| 489.8.g → 489.8.g \| 491.8.g → 491.8.g \| 1 \| |
| 491.8.g.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 103 | \| +2 \| 489.8.g.2 → 489.8.i \| 491.8.g.2 → 491.8.i \| 3 \| |
| 491.8.i | documentaire | `docs/rules-diff-2026-10-09.md` | 103 | \| +2 \| 489.8.g.2 → 489.8.i \| 491.8.g.2 → 491.8.i \| 3 \| |
| 805.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 104 | \| +1 \| 805.1.a → 805.1.a.2 \| 805.1.b → 805.1.b.2 \| 3 \| |
| 805.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 104 | \| +1 \| 805.1.a → 805.1.a.2 \| 805.1.b → 805.1.b.2 \| 3 \| |
| 811.1.d.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 105 | \| +2 \| 811.1.d.3 → 811.1.d.3 \| 811.1.d.5 → 811.1.d.5 \| 1 \| |
| 811.1.d.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 105 | \| +2 \| 811.1.d.3 → 811.1.d.3 \| 811.1.d.5 → 811.1.d.5 \| 1 \| |
| 103.2.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 111 | \| 103.2.b.3 \| — \| If a card has a single **Domain** , then that card is… |
| 103.2.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 112 | \| 103.2.b.4 \| — \| If a card has more than one **Domain** , then that card is… |
| 103.2.b.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 113 | \| 103.2.b.5 \| — \| If a card has no **Domain,** then that card is permitted… |
| 103.2.b.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 114 | \| 103.2.b.6 \| — \| Some **Game Effects** may allow a player to add cards to… |
| 103.3.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 115 | \| 103.3.a.2 \| — \| Must be a champion unit with a champion tag that matches… |
| 103.3.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 116 | \| 103.3.a.3 \| — \| A player’s **Chosen Champion** is both the specific card… |
| 103.3.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 117 | \| 103.3.b.1 \| — \| This includes your **Chosen Champion.** _Example:_ A deck… |
| 103.3.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 118 | \| 103.3.b.2 \| — \| Cards have different names even if they represent the same… |
| 103.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 119 | \| 103.3.c \| — \| Subject to **Domain Identity.** \| |
| 103.3.d | documentaire | `docs/rules-diff-2026-10-09.md` | 120 | \| 103.3.d \| — \| Your deck may only contain 3 _total_ **Signature** cards… |
| 103.3.d.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 121 | \| 103.3.d.1 \| — \| Regardless of name, a deck may only contain a sum total of… |
| 103.3.d.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 122 | \| 103.3.d.2 \| — \| All of the Signature cards must have the Champion tag that… |
| 103.3.d.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 123 | \| 103.3.d.3 \| — \| Signature cards are not Champion units and cannot be… |
| 103.3.e | documentaire | `docs/rules-diff-2026-10-09.md` | 124 | \| 103.3.e \| — \| Subject to card legality of the **Format** being played. \| |
| 103.4.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 125 | \| 103.4.a.1 \| — \| Cards in the **Rune Deck** must be of the **Domain… |
| 103.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 126 | \| 103.5 \| Battlefields \| **Battlefields** \| |
| 103.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 127 | \| 103.5.a \| — \| The number will be dictated by your **Mode of Play.** \| |
| 103.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 128 | \| 103.5.b \| — \| Subject to **Domain Identity** if applicable. \| |
| 103.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 129 | \| 103.5.c \| — \| Cannot include more than one of a **Battlefield** of the… |
| 108.4.e | documentaire | `docs/rules-diff-2026-10-09.md` | 130 | \| 108.4.e \| — \| The order of cards in the **Main Deck** is **Secret… |
| 133.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 131 | \| 133.3.a \| — \| When characteristics are referred to in this way, it refers… |
| 135.2.b.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 132 | \| 135.2.b.5.b \| — \| If a conditional clause appears in instructions prior to… |
| 135.2.b.7 | documentaire | `docs/rules-diff-2026-10-09.md` | 133 | \| 135.2.b.7 \| — \| Instructions of a spell or ability may reference actions… |
| 143.2.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 134 | \| 143.2.a.1 \| — \| Card text may refer to the latter two of these three… |
| 143.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 135 | \| 143.2.c \| — \| If a unit's **Might** is ever less than 0, it is treated as… |
| 143.2.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 136 | \| 143.2.c.1 \| — \| Although the unit’s Might is treated as 0, it is not 0.… |
| 143.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 137 | \| 143.5 \| Units \| **Units** cannot be **Attached** to other permanents.… |
| 143.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 138 | \| 143.5.a \| — \| If a **Unit** would be **Attached** to a permanent, nothing… |
| 143.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 139 | \| 143.5.b \| — \| If a non- **Unit Game Object** that is **Attached** becomes… |
| 187.12 | documentaire | `docs/rules-diff-2026-10-09.md` | 140 | \| 187.12 \| — \| A **Bomb gear token** is a domainless gear token with… |
| 190.3.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 141 | \| 190.3.a.2 \| — \| A **Unit** changing controller while located at a… |
| 191.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 142 | \| 191.5 \| — \| For **Abilities** , they are the **Ability’s Controller.** \| |
| 191.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 143 | \| 191.5.a \| — \| By default, the **Controller** of an **Ability’s Source** is… |
| 191.5.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 144 | \| 191.5.a.1 \| — \| If an **Ability’s Source** is located in a **non-Board… |
| 191.5.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 145 | \| 191.5.a.2 \| — \| If an **Ability** allows players other than the… |
| 191.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 146 | \| 191.5.b \| — \| Changes to **Control** of an **Ability’s Source** do not… |
| 191.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 147 | \| 191.5.c \| — \| That player chooses targets. \| |
| 191.5.d | documentaire | `docs/rules-diff-2026-10-09.md` | 148 | \| 191.5.d \| — \| That player chooses modes. \| |
| 191.5.e | documentaire | `docs/rules-diff-2026-10-09.md` | 149 | \| 191.5.e \| — \| That player pays costs. \| |
| 204.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 150 | \| 204.1.c \| — \| On **Triggered Abilities,** the **Base Cost** if it is… |
| 323.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 151 | \| 323.6.a \| — \| Remove all **Hidden** cards from all **Battlefields** that… |
| 323.7.a | documentaire | `docs/rules-diff-2026-10-09.md` | 152 | \| 323.7.a \| — \| The **Showdown** remains **Staged** at that **Battlefield**… |
| 323.10.a | documentaire | `docs/rules-diff-2026-10-09.md` | 153 | \| 323.10.a \| — \| If as a result of the removal of **Contested** status there… |
| 355.10.g | documentaire | `docs/rules-diff-2026-10-09.md` | 154 | \| 355.10.g \| — \| It is a legend “you” control. _e.g. “Ready your legend.”… |
| 355.11.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 155 | \| 355.11.b.1 \| — \| Any legal subset must include the maximum number of legal… |
| 355.17.a | documentaire | `docs/rules-diff-2026-10-09.md` | 156 | \| 355.17.a \| — \| If there are multiple mandatory requirements that do not… |
| 355.17.b | documentaire | `docs/rules-diff-2026-10-09.md` | 157 | \| 355.17.b \| — \| If there are one or more restrictions on choices being made… |
| 355.18 | documentaire | `docs/rules-diff-2026-10-09.md` | 158 | \| 355.18 \| — \| If a spell or ability requires one or more players to make… |
| 356.4.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 159 | \| 356.4.c.2 \| — \| Discounts that apply to a given component of a spell’s… |
| 356.4.g | documentaire | `docs/rules-diff-2026-10-09.md` | 160 | \| 356.4.g \| — \| If a discount applies a variable cost reduction to the card,… |
| 358.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 161 | \| 358.3.b \| — \| This check only extends to the resolution of the current… |
| 359.3.e.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 162 | \| 359.3.e.2.a \| — \| This includes targeting restrictions that are applied to… |
| 370.1.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 163 | \| 370.1.c.1 \| — \| If the **Replacement Effect** of a **Game Object** applies… |
| 378.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 164 | \| 378.1 \| — \| If the source of the **Activated Ability** is uncontrolled,… |
| 378.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 165 | \| 378.2 \| — \| Some activated abilities specify that one or more players… |
| 381.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 166 | \| 381.1 \| — \| If the source of the **Activated Ability** is controlled by a… |
| 381.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 167 | \| 381.2 \| — \| If the source of the **Activated Ability** is uncontrolled and… |
| 381.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 168 | \| 381.3 \| — \| If the **Activated Ability** specifies that one or more… |
| 383.2.c.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 169 | \| 383.2.c.3 \| — \| If a **Game Object** has a **Triggered Ability** whose… |
| 383.2.c.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 170 | \| 383.2.c.3.a \| Triggered Abilities \| **Triggered Abilities** that trigger… |
| 383.2.c.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 171 | \| 383.2.c.3.b \| — \| When the **Triggered Ability** is being processed, note… |
| 383.4.g.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 172 | \| 383.4.g.2 \| — \| The named part of the condition is fulfilled, but no… |
| 386.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 173 | \| 386.1 \| — \| Such **Replacement Effects** and **Triggered Abilities** will… |
| 386.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 174 | \| 386.2 \| — \| If such a **Triggered Ability** says “you may,” or “they may,”… |
| 386.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 175 | \| 386.2.a \| — \| For **Replacement Effects,** when an event the **Replacement… |
| 386.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 176 | \| 386.2.b \| — \| If they do not apply the **Replacement Effect** , it has not… |
| 386.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 177 | \| 386.3 \| — \| For such **Passive Abilities,** they will be active until they… |
| 386.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 178 | \| 386.3.a \| — \| If such a **Passive Ability** says “you may” or “they may”… |
| 388.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 179 | \| 388.1.a \| — \| “Do this” can be followed by “N times.” The **Reflexive… |
| 388.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 180 | \| 388.1.b \| — \| “Do one of the following” can instead be “Do X of the… |
| 388.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 181 | \| 388.3 \| — \| If present, the **Condition** of a **Reflexive Trigger** will… |
| 388.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 182 | \| 388.4 \| — \| If a **Reflexive Trigger** says “you may” or “they may” as the… |
| 389.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 183 | \| 389.1 \| — \| A new ability is created and added to the chain as a **Pending… |
| 389.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 184 | \| 389.2 \| — \| If a **Reflexive Trigger** creates more than one **Pending… |
| 391.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 185 | \| 391.1 \| Delayed Abilities \| **Delayed Abilities** can be any other type of… |
| 391.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 186 | \| 391.2 \| Delayed Triggers \| **Delayed Triggers** are **Triggered… |
| 391.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 187 | \| 391.3 \| Delayed Replacements \| **Delayed Replacements** are **Replacement… |
| 391.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 188 | \| 391.3.a \| — \| Some **Delayed Replacements** take the form “then recycle… |
| 391.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 189 | \| 391.4 \| Delayed Passive Abilities \| **Delayed Passive Abilities** are… |
| 391.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 190 | \| 391.5 \| Delayed Linked Abilities \| **Delayed Linked Abilities** are… |
| 391.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 191 | \| 391.5.a \| — \| If that **Ability** affects a **Game Object** , the… |
| 391.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 192 | \| 391.5.b \| — \| If the **Delayed Linked Ability** references the source of… |
| 391.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 193 | \| 391.5.c \| — \| The appropriate zones for these **Delayed Linked Abilities**… |
| 391.5.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 194 | \| 391.5.c.1 \| — \| If the **Linked Ability** causes the affected **Game… |
| 391.5.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 195 | \| 391.5.c.2 \| — \| Otherwise, the appropriate zone is whatever zone the… |
| 395.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 196 | \| 395.1 \| Component Abilities \| **Component Abilities** can reference other… |
| 403.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 197 | \| 403.4 \| — \| If there are not enough options to make legal choices for a… |
| 403.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 198 | \| 403.4.a \| — \| This is not an **Ability** being countered. \| |
| 403.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 199 | \| 403.4.b \| — \| If there are legal options to choose, the ability’s… |
| 404.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 200 | \| 404.1.a \| Activated Abilities \| **Activated Abilities** will have a cost… |
| 404.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 201 | \| 404.1.b \| Triggered Abilities \| **Triggered Abilities** will typically not… |
| 404.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 202 | \| 404.1.b.1 \| — \| If a **Triggered Ability** has a cost within instructions… |
| 404.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 203 | \| 404.3 \| — \| Apply any other cost increases or decreases as necessary.… |
| 405.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 204 | \| 405.2.a \| — \| This is not an **Ability** being countered. \| |
| 407.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 205 | \| 407.1 \| — \| This **Ability** is no longer **Pending.** \| |
| 407.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 206 | \| 407.2 \| — \| This **Ability** becomes a **Finalized Chain Item.** \| |
| 407.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 207 | \| 407.3 \| — \| If there are other **Pending Chain Items** on the Chain, their… |
| 407.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 208 | \| 407.4 \| — \| Other players have an opportunity to play **Reactions** before… |
| 407.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 209 | \| 407.5 \| — \| Otherwise, execute the **Ability** just like a **Spell** ,… |
| 411.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 210 | \| 411.1.a \| — \| A **Discretionary Action** is a **Game Action** that may be… |
| 411.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 211 | \| 411.1.b \| — \| A player may take any number of **Discretionary Actions**… |
| 411.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 212 | \| 411.1.b.1 \| — \| As long as any conditions, if applicable, are met. \| |
| 411.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 213 | \| 411.1.b.2 \| — \| As long as any costs, if applicable, are paid. \| |
| 411.1.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 214 | \| 411.1.b.3 \| — \| As long as it does not result in any forbidden action… |
| 411.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 215 | \| 411.2.a \| — \| A **Limited Action** is a game action that a spell, ability,… |
| 411.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 216 | \| 411.2.b \| — \| These actions can only be taken when a player is instructed… |
| 412.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 217 | \| 412.1 \| Game Actions \| **Game Actions** may be the responsibility of up to… |
| 412.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 218 | \| 412.2 \| — \| In the case where a **Game Action** is performed by procedures… |
| 412.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 219 | \| 412.3 \| — \| Certain rules assign responsibility to players for **Game… |
| 412.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 220 | \| 412.4 \| — \| If an ability triggers when “you” do something, it triggers… |
| 412.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 221 | \| 412.5 \| — \| Note that certain **Game Actions** , specifically Kill, can be… |
| 412.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 222 | \| 412.5.a \| — \| Spells and abilities have attribution for game actions,… |
| 412.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 223 | \| 412.6 \| — \| Some Game Effects may check if a player has performed a **Game… |
| 412.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 224 | \| 412.6.a \| — \| Abilities granted via the effect text of a **Game Object**… |
| 414.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 225 | \| 414.2.a \| — \| Each player draws 1 during the **Draw Phase** on their turn.… |
| 414.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 226 | \| 414.2.b \| — \| The player may draw cards when instructed to do so by other… |
| 414.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 227 | \| 414.4.a \| — \| Draw as many as possible. \| |
| 414.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 228 | \| 414.4.b \| — \| Perform a **Burn Out.** _See_ **_rule 432. Burn Out_** _for… |
| 414.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 229 | \| 414.4.c \| — \| Draw the remaining cards needed to complete the **Draw**… |
| 415.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 230 | \| 415.4 \| — \| When **Exhausting** is listed as a **Cost** , then the Action… |
| 415.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 231 | \| 415.5 \| — \| In abilities, the **Exhaust symbol** represents the cost… |
| 416.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 232 | \| 416.3.a \| — \| A player **Readies** all non-spell **Game Objects** they… |
| 416.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 233 | \| 416.3.b \| — \| Players may also **Ready Game Objects** on the board when… |
| 417.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 234 | \| 417.2.a \| — \| The player must **Recycle** cards from the specified zones… |
| 417.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 235 | \| 417.5.a \| — \| If 2 or more cards are **Recycled** to the **Rune Deck**… |
| 418.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 236 | \| 418.1.b \| — \| To **Deal Damage** to **Units,** mark the specified amount… |
| 418.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 237 | \| 418.1.c \| Damage \| **Damage** is marked on each unit separately. \| |
| 418.1.d | documentaire | `docs/rules-diff-2026-10-09.md` | 238 | \| 418.1.d \| Damage \| **Damage** can be **Dealt** to more than one **Unit**… |
| 418.1.e | documentaire | `docs/rules-diff-2026-10-09.md` | 239 | \| 418.1.e \| Valid Damage \| **Valid Damage** is a positive integer amount,… |
| 418.1.e.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 240 | \| 418.1.e.1 \| — \| Only **Valid Damage** is **Dealt.** _Example:_ A unit… |
| 418.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 241 | \| 418.4 \| Dealing \| **Dealing** can have the intrinsic property of **Bonus… |
| 418.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 242 | \| 418.5 \| Bonus Damage \| **Bonus Damage** is a property granted to the… |
| 418.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 243 | \| 418.6 \| Deal \| **Deal** actions can originate from one or more sources. \| |
| 418.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 244 | \| 418.6.a \| — \| If a game effect does not specify a source, the game effect… |
| 418.6.b | documentaire | `docs/rules-diff-2026-10-09.md` | 245 | \| 418.6.b \| — \| If a game effect does specify a source, then that source is… |
| 418.6.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 246 | \| 418.6.b.1 \| — \| Units and Spells can be the source of **Damage** for… |
| 418.6.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 247 | \| 418.6.b.2 \| — \| Abilities can be the source of **Damage** for **Deal**… |
| 418.6.b.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 248 | \| 418.6.b.2.a \| — \| When an Ability is the source of **Damage** for a… |
| 418.6.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 249 | \| 418.6.b.3 \| — \| When a spell or ability specifies a Unit as the source of… |
| 418.6.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 250 | \| 418.6.b.4 \| — \| The controller of the source of a **Deal** action is… |
| 418.6.c | documentaire | `docs/rules-diff-2026-10-09.md` | 251 | \| 418.6.c \| Damage Dealt \| **Damage Dealt** as a result of being assigned… |
| 418.6.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 252 | \| 418.6.c.1 \| — \| The **Damage** assigned, and subsequently **Dealt** , to… |
| 418.7 | documentaire | `docs/rules-diff-2026-10-09.md` | 253 | \| 418.7 \| Deal \| **Deal** actions can distribute **Damage** as part of… |
| 418.8 | documentaire | `docs/rules-diff-2026-10-09.md` | 254 | \| 418.8 \| — \| Some **Deal** actions may be written as “Deal X … for each …”… |
| 420.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 255 | \| 420.1.a \| — \| By default, a player can only **Play** cards from their hand… |
| 420.3.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 256 | \| 420.3.b.1 \| — \| Such game effects may specify choices or effects such as… |
| 420.3.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 257 | \| 420.3.b.2 \| — \| Such game effects may specify those choices or effects… |
| 420.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 258 | \| 420.3.c \| — \| If there are no eligible cards to **Play** when instructed… |
| 420.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 259 | \| 420.4 \| — \| Some **Abilities** trigger when cards are played or otherwise… |
| 420.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 260 | \| 420.4.a \| — \| Any such triggered abilities trigger when the act of playing… |
| 420.4.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 261 | \| 420.4.a.1 \| — \| If a game effect prevents the resolution of the card—for… |
| 420.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 262 | \| 420.4.b \| — \| Non-triggered abilities and conditional clauses that check… |
| 420.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 263 | \| 420.5 \| — \| If an effect refers to a card being played and doesn’t do so… |
| 421.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 264 | \| 421.2.b \| — \| The **Standard Move** inherent to **Units** may also cause… |
| 421.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 265 | \| 421.3.a \| — \| The **Cost** is **Exhausting** one or more **Units.** \| |
| 421.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 266 | \| 421.3.b \| — \| The **Effect** is **Moving** those **Units.** \| |
| 423.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 267 | \| 423.3 \| — \| When **Discarding** is listed as a **Cost** , then the Action… |
| 423.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 268 | \| 423.4 \| — \| When **Discarding** is part of an effect, then a player must… |
| 423.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 269 | \| 423.5 \| — \| This action is formatted as "Discard X." \| |
| 424.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 270 | \| 424.1.c \| — \| A **Stunned Unit** must still have damage applied to it… |
| 425.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 271 | \| 425.1.a.2 \| — \| Cards remain in the zone they are being **Revealed** from.… |
| 425.1.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 272 | \| 425.1.a.3 \| — \| The state of being **Revealed** lasts for the duration… |
| 425.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 273 | \| 425.2.b \| — \| During the course of a game of **Riftbound** , a player may… |
| 425.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 274 | \| 425.3.a \| — \| When the zone is instructed to be **Revealed** without… |
| 425.3.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 275 | \| 425.3.a.1 \| — \| The **Revealed** state is applied to those cards. Any… |
| 425.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 276 | \| 425.4 \| Game Effects \| **Game Effects** can manipulate or modify the cards… |
| 425.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 277 | \| 425.4.a \| — \| While cards are **Revealed** , those cards can be further… |
| 426.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 278 | \| 426.1.a.1 \| — \| Cards that are cleared from the chain in this way are… |
| 426.1.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 279 | \| 426.1.c.1 \| — \| This includes additional costs. \| |
| 427.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 280 | \| 427.1.a \| — \| A **Buff** is also an object. \| |
| 427.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 281 | \| 427.1.b \| — \| To **Buff** a unit, place a **Buff Counter** on it if it… |
| 427.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 282 | \| 427.1.b.1 \| — \| If the unit already has a **Buff Counter** on it, it does… |
| 427.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 283 | \| 427.1.b.2 \| — \| Some effects may grant a **Game Object** permission to be… |
| 427.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 284 | \| 427.1.c \| — \| Units with **Buff Counters** can still be chosen for actions… |
| 428.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 285 | \| 428.4.a \| — \| Players may only **Banish** cards or permanents when **Game… |
| 429.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 286 | \| 429.1.a \| — \| This can be **Active** or **Passive.** \| |
| 429.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 287 | \| 429.1.a.1 \| Active Kill \| **Active Kill** is when the action is taken when… |
| 429.1.a.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 288 | \| 429.1.a.1.a \| — \| This is referred to as a **Kill Instruction.** \| |
| 429.1.a.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 289 | \| 429.1.a.1.b \| — \| When a unit with a **Deathknell** or other ability that… |
| 429.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 290 | \| 429.1.a.2 \| Passive Kill \| **Passive Kill** is when the action is taken as… |
| 429.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 291 | \| 429.5.a \| — \| The Killed **Unit** or **Gear** is said to be **Killed** by… |
| 429.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 292 | \| 429.5.b \| — \| A spell or ability that contains a **Kill** instruction is… |
| 429.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 293 | \| 429.5.c \| — \| When one or more **Units** is killed due to a **Cleanup** ,… |
| 429.5.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 294 | \| 429.5.c.1 \| — \| The player responsible for the deal action is responsible… |
| 429.5.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 295 | \| 429.5.c.2 \| — \| If the **Cleanup** that caused the units to be killed was… |
| 429.5.d | documentaire | `docs/rules-diff-2026-10-09.md` | 296 | \| 429.5.d \| Abilities \| **Abilities** originating from **Game Objects** that… |
| 429.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 297 | \| 429.6 \| — \| This action is formatted as "Kill [one or more permanents]."… |
| 430.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 298 | \| 430.2.b \| — \| Spells that **Add** resources will be finalized and will… |
| 431.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 299 | \| 431.4.b \| — \| Players may also **Channel** runes when **Game Effects**… |
| 432.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 300 | \| 432.1.b \| — \| If a player must put one or more cards from their **Main… |
| 432.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 301 | \| 432.1.c \| — \| If an instruction directs a player to look at or reveal… |
| 432.1.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 302 | \| 432.1.c.1 \| — \| If there are insufficient cards among the looked at or… |
| 432.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 303 | \| 432.2.b \| — \| Recycles their trash into their Main Deck. _Reminder:_ When… |
| 432.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 304 | \| 432.2.c \| — \| Chooses an opponent to gain 1 point. \| |
| 432.2.d | documentaire | `docs/rules-diff-2026-10-09.md` | 305 | \| 432.2.d \| — \| Completes the remainder of the action that caused them to… |
| 432.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 306 | \| 432.3 \| — \| A player's Main Deck may remain empty as they **Burn Out** ,… |
| 432.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 307 | \| 432.3.a \| — \| Unless some effect intervenes, this will result in them… |
| 432.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 308 | \| 432.3.b \| — \| Points gained after the first **Burn Out** being processed… |
| 432.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 309 | \| 432.3.c \| — \| Points gained after the first **Burn Out** being processed… |
| 432.3.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 310 | \| 432.3.c.1 \| — \| The player wins immediately, without needing to wait for a… |
| 131.4 | historique | `docs/tasks/task-101-les-nombres-derives.md` | 87 | Trash — l'imprimé suffit, 131.4) ; Riven compte les Equipment attachés à `self`… |
| 131.4 | historique | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` | 123 | \| **T1** \| `ActivationDiscountShape` lit le `cost_modifier` d'une `activated`… |
| 417.x | historique | `docs/tasks/task-121-la-source-des-degats.md` | 25 | 417.x (la source d'un dégât : ce qui l'inflige ; 465.2 pour le combat) |
| 131.4 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 41 | (131.4) ; `Service/GameSetup/CostModifierShape.php:49` (`READ_SCOPES =… |
| 131.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 84 | le relit à chaque calcul (131.4, `#derive-jamais-stocke`) ; une carte en MAIN… |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 140 | **⚠️ La grammaire cite la « 472.2.a »**, un numéro d'une révision antérieure… |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 209 | −8 textes OGN (10 impressions), deux schémas, le renvoi « 472.2.a » corrigé en… |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 219 | CSS**. La grammaire n'est touchée que par la citation corrigée (« 472.2.a » →… |
| 207 | historique | `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md` | 276 | ## Le relevé des 10 restantes — ce sur quoi la 207 se cadre (`main` + task-206) |
| 208 | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 222 | ## Le relevé des 7 restantes — ce sur quoi la 208 se cadre (`main` + task-207) |
| 214 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 34 | plan 29). Deux noms de la 214 portent une question que seul le règlement… |
| 214 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 37 | les 149.3 et 152.2 nomment déjà) — elles seront tranchées à l'écriture de la… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 66 | \| Rally for War \| 7 \| gear \| `targeting_effect` \| `choose:filter:no_type`… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 78 | `GameSessionPlaySpellTest` et de `RiftboundPlayableCardsTest::…2378` (posé par… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 79 | changent de témoin — un sort RAD qui attend le règlement (`Primordial Roar`,… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 129 | **chez son propriétaire** (416.1.c). En Duel « *each opponent* » est l'unique… |
| 209 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 156 | (371 : un Replacement optionnel pose une question à son site — la 209 a écrit… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 209 | **relevé des 50 RAD restantes au vocabulaire connu, par rang**, pour la 211 (et… |
| 209 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 287 | aucune carte de Radiance et rend la référence de la 209 graine par graine. Le… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 293 | 10. **Le relevé pour la 211 compte 51 noms** (64 impressions), pas 50… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 391 | ## Le relevé pour la 211 — les 64 impressions RAD restantes au vocabulaire… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 463 | La 211 prend les rangs 37-69 du plan ([`#plan-32`](#plan-32)) : `Watchful… |
| 213 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 466 | Inflection` — et `Seraphine, Not Alone` (rad-sp5-005, l'impression spéciale du… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 4 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 8 | dans le texte** au `grep -nE "^NNN\."` (la 210 en a relu cinq autrement — ce… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 12 | ## Le fait — RELEVÉ (main `a14a4c8b`, la 210 mergée ; à refaire au lancement) |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 24 | \| Clocktower Guardian \| 67 \| unité \| `unsupported_effect` \|… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 32 | `Ahri` (rad-038-167), le geste de la 210 pour Hunker Down. |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 68 | L'activée est lue et jouable depuis la 210 (`channel 1 rune exhausted`, 430.2).… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 108 | Deathknell (808). Le Banish du dessus est lu depuis la 210 ; ce qui reste est… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 111 | du jeu optionnel n'est pas inscrite — la 210 a écrit la permission bornée («… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 167 | des **40 noms / 50 impressions** RAD restantes au vocabulaire connu, par rang,… |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 232 | 3. **Deux textes de tasks suivantes entrent avec la 211** : `Lulu, Whimsical`… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 235 | et une passive déjà lisible. Le relevé de la 212 compte donc **40 noms / 49… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 264 | partie lise. Elle rend la référence de la 210 graine par graine. |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 267 | 11. **Aucun rendu ne manque à l'écran** qui soit propre à la 211 :… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 337 | \| Lux Proving Grounds / Garen Proving Grounds \| 12-18, 21 614, 1 284 \|… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 360 | ## Le relevé pour la 212 — les 49 impressions RAD restantes au vocabulaire… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 417 | La 212 prend les rangs 70-110 du plan (dossier 210, `#plan-32`) : `Hold 'Em`,… |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 419 | « *Pay [C] to draw 1* »), `Bedeviling Stranger` — `Lulu` est entrée avec la… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 4 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 215 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 12 | **Le reliquat du plan 32 se cadre après la 215**, pas ici : `Orianna,… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 17 | entrée avec la 211. |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 19 | ## Le fait — RELEVÉ (main `4e4b703f`, la 211 mergée ; à refaire au lancement) |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 31 | \| Reckless Innovator \| 105 \| unité \| `unsupported_node` \|… |
| 210 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 93 | épuisée / prête : `EntryState`), puis un `instead` conditionnel (le… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 101 | Le déclencheur se lit depuis la 211 (`unit_exhausted`) ; ce qui reste est un… |
| 210 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 109 | Le **choix d'un Battlefield comme liaison** existe depuis la 210 (`Rally for… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 143 | des **30 noms / 39 impressions** RAD restantes au vocabulaire connu, par rang,… |
| 212 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 191 | 2. **`Meticulous Restorationist` (rad-120-167, task-213) entre avec la 212** :… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 193 | lisait. Le relevé de la 213 compte donc **29 noms / 38 impressions** reliquat… |
| 212 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 231 | 13. **Aucun rendu ne manque à l'écran** qui soit propre à la 212 : le coût de… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 297 | \| Lux Proving Grounds / Garen Proving Grounds \| 12-18, 21 614, 1 284 \|… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 322 | ## Le relevé pour la 213 — les 35 impressions RAD restantes au vocabulaire… |
| 215 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 325 | 3 impressions : `Orianna, Mechanical Marvel` ×2, `Zero Point Inflection` —… |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 3 | **Cadrée le 2026-10-09**, hors de la série par rang du plan 32 et **insérée… |
| 213 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 3 | **Cadrée le 2026-10-09**, hors de la série par rang du plan 32 et **insérée… |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 4 | 2026-10-09 : « *après la 212, avant la 213* »). Raulnet a déposé le 2026-10-09… |
| 213 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 4 | 2026-10-09 : « *après la 212, avant la 213* »). Raulnet a déposé le 2026-10-09… |
| 187.12 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 31 | \| mots-clefs \| 800 → 829 (Flow) \| + **830 Deploy**, **831 Disarm**, **832… |
| 459.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 31 | \| mots-clefs \| 800 → 829 (Flow) \| + **830 Deploy**, **831 Disarm**, **832… |
| 103.3.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 34 | → « Exhausted »), 1 453 inchangés ; 211 renvois résolus, 1 cassé** (133.7.b… |
| 211 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 74 | → « Exhausted » (la section renommée, à relire avec `Exhaust` de la 211) ; les… |
| 831.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 86 | `disarm` (831, Triggered, Attack Trigger, « Disarm X », X omis = 1, sommé… |
| 832.1.c.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 87 | Off] [Object] », décidé à la finalisation 832.1.c.2) **avec leur numéro et leur… |
| 187.12 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 88 | Bomb (187.12) au vocabulaire des jetons ; `make keywords-discover` → **0 terme… |
| 217 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 122 | - **T6** — la batterie, Lux / Garen identique, la documentation, le cadrage de… |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 126 | Aucune carte n'entre ; RAD reste à son compte de refusées (18 · 72 · 87 au… |
| 810.1.d | historique | `docs/tasks/task-28-ganking-ambush.md` | 260 | - **La 810.1.d et la 810.3 comme *référence*** : « *whether or not a unit has… |
| 355.2.a.1 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 287 | rien n'attachait : une unité peut entrer à sa Base (355.2.a.1) et y être… |
| 355.2.a.1 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 753 | entrer à sa Base (355.2.a.1) et y être équipée, donc la question s'y pose à… |
| 363.x | historique | `docs/tasks/task-43-static.md` | 13 | 363. Passive Abilities … (363.x : apply as long as the source is on the board… |
| 165.1 | historique | `docs/tasks/task-45-index-par-numero-de-regle.md` | 141 | `165. Rune Pools` n'a même pas de `165.1.`, donc sa ligne emprunte le `166.` —… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 94 | le `.md` actuel où il insère une règle `431.6`, renumérote `432–435` en… |
| 472.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 233 | \| `472.x` \| **20** \| les **couches** — 473-480 aujourd'hui, 472 étant la… |
| 741.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 234 | \| `741.x` \| **12** \| « alone » / « in combat » — 740.2.a et 741 les portent… |
| 464.1.b | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 269 | définisse** (`mighty`, `return`). Un test garde le seul écart connu… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 308 | qu'un Set produit — insérer `431.6`, renuméroter `432-435` → `433-436`,… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 319 | \| **ajoutée** \| **225** numéros, dont **431.6**, en §5 « à tarifer » \| |
| 472.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 369 | numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée — `472.x`… |
| 741.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 370 | (20 occurrences, elles sont en 473-480 aujourd'hui), `741.x` pour « *alone* »… |
| 181.1 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 371 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 182.1.d | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 371 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 184.5 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 371 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 815.1.c.5 | historique | `docs/tasks/task-54-tank.md` | 231 | son `#ecarte` (déjà repris dans le code : la 465.2.c.2 n'est plus écartée, la… |
| 180.1 | historique | `docs/tasks/task-55-create-token.md` | 244 | celle-ci fait naître un Game Object que rien n'a joué et que personne ne tient… |
| 183.1 | historique | `docs/tasks/task-57-temporary.md` | 186 | 4. **Un numéro de règle a été inventé puis corrigé** : la première rédaction… |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 36 | sources, « *the card being played* » et « *any other card or effect* », et la… |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 98 | T3 : « *qui écrit le montant* »). Règles : 356 entière, 131.4, 363, 740.1.a,… |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 192 | (131.4) exactement comme un accord continu (`ContinuousGrant`… |
| 131.4 | historique | `docs/tasks/task-64-level-et-xp-depense.md` | 87 | `CostModifier`/`CostResolver` (131.4, dérivé jamais stocké),… |
| 131.4 | historique | `docs/tasks/task-64-level-et-xp-depense.md` | 110 | Le résolveur relit à chaque calcul (131.4), donc un XP gagné entre l'offre et… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md` | 39 | stocké** : une `Swift Scout` qui meurt entre l'offre et le geste fait… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` | 139 | **RIEN N'EST STOCKÉ, TOUT EST RELU** (131.4, `CostModifier`… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` | 193 | courant, et une rune dépensée entre l'offre et le paiement fait remonter le… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` | 156 | \| un modificateur de coût (356.4.a) \| `Noxus Hopeful` (« *[Legion] — I cost… |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1737 | // couldn't..." - rule 181.1's trailing STATE modifier on the object |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1860 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1860 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1900 | // "Shadow Clone", "Gold" - rule 184.5's own Gold gear token) - joined |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1969 | // on the token (rule 181.1), not a separate grant effect. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2039 | // "exhausted" as a trailing state override (rule 181.1) - Gold gear |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2040 | // tokens (rule 184.5) are the only corpus case, since Gear defaults |
| 169.10.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2338 | // "play me TO AN OPEN battlefield" (rule 169.10.c: "Battlefields can |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2696 | // from VictoryScoreValueNode, which is the fixed total needed to WIN (rule… |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` | 1757 | * replacement shape, rule 182.1.d/390.3), just reached from a different |
| 466.2.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/DynamicCostReductionParser.php` | 155 | // with this shape) - an EVENT count (rule 466.2.b's Hold |
| 464.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php` | 79 | // 359.3.f.4, rule 464.1.b for battlefields). |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 541 | // unit." (Convergent Mutation) - rule 472.1.a.1: assigning Might is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 610 | // 472.1.a.1's own worked example is literally "A unit's Might becomes |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 832 | // "becomes a copy of <target>" (rule 472.1.b) - the pronoun subject |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 1938 | // 182.1.d), just phrased with "enter ready" directly after the |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 346 | // already builds for Isolate (unl-124-219, rule 741.1: alone means no |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1052 | // "your score is within..." - rule 478.3's Victory Score constant, |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1097 | // Rule 741.1: "A unit is alone when there are no other |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1121 | // 741.1 "alone" predicate as the attacking/defending case just |
| 459.2.b.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1192 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 461.7.a | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1192 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1318 | // phrasing) - rule 741.3: "A unit is in combat if it is occupying |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1335 | // 741.3), modeled as its own NamedConditionId since the card text |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` | 201 | // (rule 182.1.d/390.3: a unit's default entry state), not a second |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/PlayCostAbilityParser.php` | 458 | // ready/exhausted" (rule 181.1's entry-state override) is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 781 | // friendly unit." (Convergent Mutation) - rule 472.1.a.1: Might |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 4091 | * "at the same location" for "alone", rule 741.1). Every option after |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 4963 | * "EXACTLY ONE enemy unit [at that location]" (rule 741.1: alone means |
| 478.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1723 | // game-level Victory Score modifier (rule 478.3), checked before |
| 460.2.c.2 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1852 | // shape) - overrides rule 460.2.c.2's Lethal Damage threshold for a |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1980 | // Consequently this is a FULL rule 472.1.b copy, so no copyScope - |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 2136 | // rule 741.1 for 'alone': no other friendly units - the 'at the same |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php` | 559 | * defender designations as the combat ends, so the predicate rule 741.3 |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 428.1.b | documentaire | `src/Plugin/Riftbound/Game/Effect/Condition/EventOccurredThisTurn.php` | 24 | * 428.1.b. [Killing] is an event that can be referenced by other Game Effects. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 19 | * 131.4. … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 27 | * n'expire pas à la 317.2.c, et la 131.4 la fait réévaluer *à chaque fois qu'un… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 79 | * @param BoardPredicate\|null $condition ce que la passive exige de sa SOURCE… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 251 | * à chaque calcul comme toute condition (131.4). Un modificateur déjà… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 42 | * n'est stocké, tout est relu (`CostModifier` `#derive-jamais-stocke`, 131.4). |
| 131.4 | structurelle | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 280 | * ActivationDiscountShape} et traverse **`reaches()`**, donc sa condition… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 322 | // condition sur la source (131.4) et compte la population du « *for each* »… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 655 | * relue (131.4). Un carton de Battlefield en est une source pour son CONTRÔLEUR |
| 131.4 | structurelle | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 963 | // 131.4 — la condition de la passive se relit ICI, sur sa source, à chaque… |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` | 107 | * Le rang du Battlefield visé, ou `null` pour la Base (355.2.a.1). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php` | 103 | // 131.4 — « *While I'm at a battlefield* » : relu sur la SOURCE. |
| 464.1.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` | 1004 | "description": "Changes an object's controller to the acting player (rule 189,… |
| 466.2.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 31 | "description": "A player Scores by gaining Control of a Battlefield they have… |
| 466.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 60 | "description": "A player Scores by maintaining Control of a Battlefield during… |
| 460.2 | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 257 | "description": "Damage is marked on unit(s); may be from combat assignment or… |
| 461.3.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 734 | "the player received either the Attacker or Defender designation and is the… |
| 461.3.a | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 736 | "description": "A player wins a Combat during the Resolution Step's Combat… |
| 461.3.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 762 | "the player received either the Attacker or Defender designation and is the… |
| 461.3.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` | 764 | "description": "The symmetric counterpart to combat_won (rule 461.3.b). Added… |
| 472.1.c | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1663 | "description": "Signals a Trait- or Ability-layer grant (rule 472.1.c, 472.2.b)… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1663 | "description": "Signals a Trait- or Ability-layer grant (rule 472.1.c, 472.2.b)… |
| 472.1.c | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1676 | "description": "Signals a Trait-layer set/replace (rule 472.1.c, e.g. \"A… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1691 | "description": "Signals an Ability-layer keyword/text grant (rule 472.2.b, e.g.… |
| 472.2.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1704 | "description": "Signals removal of a trait/ability (rule 472.2.b). Only 1… |
| 459.2 | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/Lexicon.json` | 1759 | "description": "A unit gains the Defender designation during Combat (rules… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ActivationDiscountShape.php` | 39 | * \| où vit la condition \| sur la **capacité** (131.4) \| sur le **pas**, ce… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ActivationDiscountShape.php` | 356 | * 131.4 — ce que la remise exige du Board, relu **à chaque calcul de coût**. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ConditionalPassiveShape.php` | 13 | * 131.4 … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 44 | * La **condition** de la capacité d'abord (131.4 — c'est elle qui vaut pour… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1205 | * 131.4 — ce que la passive exige de sa SOURCE **ou de son contrôleur**,… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1303 | // coût comme toute remise (131.4, `#derive-jamais-stocke`). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1312 | // 131.4 / 359.3.f.1 — le dictionnaire des conditions qui interrogent la SOURCE… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php` | 76 | * 131.4, donc la remise est relue à chaque calcul). Les natures qu'aucun… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php` | 198 | * toute condition de passive de coût (131.4, `SourceConditionShape`) et que… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php` | 32 | * **Rien n'est stocké** : le coût se relit de l'artefact à chaque question… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` | 78 | // 131.4 — « *While I'm at a battlefield* » : l'état de la SOURCE, relu à la… |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php` | 268 | * Une unité peut entrer à sa Base (355.2.a.1) et y être équipée : la 719.3 met… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` | 2976 | // passives : `CostResolver` relit l'artefact à chaque calcul de coût (131.4, |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` | 3075 | // `#rien-nest-stocke` relit l'artefact à chaque question de coût (131.4). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundHiddenCards.php` | 49 | * geste fait remonter le prix au `[A]` de la règle (131.4, 358.2), donc le… |
| 118.1.a | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 98 | départ (le mulligan de 118.1.a), et le rune deck. |
| 101.2 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 101.4 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 472.x | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 100 | * révision antérieure du règlement numérotait les couches en `472.x` et le «… |
| 741.1 | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 101 | * `741.1`, et ces numéros ont bougé sans que rien ne rougisse. Les reprendre… |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 112 | // « *Changes an object's controller … rule 464.1.b for battlefields* ». La 464… |
| 464.1.b | structurelle | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 115 | 'gain_control' => ['464.1.b'], |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 298 | * Un desserrage nommé se garde des deux côtés : le jour où une révision recrée… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Game/Play/CostResolverTest.php` | 193 | * **131.4 — la condition de la passive est relue à CHAQUE calcul, sur sa… |
| 118.1.a | documentaire | `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php` | 120 | // the mulligan of KPI 11 digs into what the hand left behind (rule 118.1.a),… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 33 | * 131.4. … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 113 | * **131.4 / 358.2 — le prix REMONTE** (`#rien-nest-fige`) : la même capacité,… |
| 131.4 | structurelle | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 128 | 'rule 131.4 : une remise se réévalue à chaque calcul, elle n’est jamais figée', |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 158 | // Une constante sous CONDITION (131.4) |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 161 | /** **131.4** — « *[3] less if you control 4 or fewer runes* » : la condition… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundHideViewTest.php` | 180 | * **131.4 / 358.2 — rien n'est stocké**, donc une `Swift Scout` qui meurt fait… |
| 900 | documentaire | `tests/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParserTest.php` | 91 | #### 900. Glossary |

## Ce que la grammaire ne sait pas classer

Un nombre de trois chiffres qui **tombe dans la plage du règlement** mais qu'aucune preuve n'accompagne — ni segment, ni mot annonceur, ni parenthèse de citation. C'est presque toujours un compte de mesure ; le lister plutôt que le jeter est ce qui permet d'en juger. Groupé par nombre, les dix plus fréquents en tête.

| Nombre | Occurrences | Un exemple |
|---|---|---|
| 117 | 159 | `.agent/routing.md` — `.agent/database.md`), donc le Core la relit sans rien interpréter — traduire `117` en… |
| 422 | 151 | `.agent/database.md` — tout identifiant hors de la liste fermée est refusé en `422` |
| 363 | 143 | `docs/adr/0055-schema-1-40-le-deflect-accorde.md` — Onze cartes du corpus l'accordent, toutes par une passive… |
| 136 | 123 | `.agent/mesures.md` — <a id="une-seule-ecoute"></a>**`#une-seule-ecoute`** (—) →… |
| 101 | 122 | `CLAUDE.md` — make test-suites-check # chaque test dans exactement une suite (2 091 = 1274+217+499+101) |
| 100 | 118 | `docs/CLAUDE_CODE_HANDOFF.md` — 100+) ressort comme "différent", noyant les vrais changements sémantiques. Si… |
| 206 | 109 | `docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md` — `.agent/moteur.md` (lignes 206–211), au commit… |
| 144 | 94 | `.agent/mesures.md` — <a id="return-et-move-remesure"></a>**`#return-et-move-remesure`** (2026-08-31) →… |
| 124 | 93 | `.agent/mesures.md` — <a id="static-arithmetic-remesure"></a>**`#static-arithmetic-remesure`** (2026-08-30) →… |
| 710 | 93 | `docs/adr/0100-schema-1-69-la-note-prise-au-depart.md` — 710. Units on the board are evaluated according to… |
| 102 | 88 | `docs/CARDAST.md` — « here » **postnominal** (102 artefacts), et que le moteur lit depuis la task-40 tranche… |
| 115 | 88 | `docs/getdesign.md` — \| 115 \| Ordre du tour \| **Aléatoire** \| Modale de révélation \| |
| 119 | 87 | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` — **Décideur** : tranché par les règles 180.1, 186.1… |
| 195 | 86 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` — **Décideur** : tranché par la règle — 431.3.c.1… |
| 103 | 85 | `.agent/mesures.md` — <a id="cible-declenchee-remesure"></a>**`#cible-declenchee-remesure`** (2026-08-27) →… |
| 179 | 81 | `docs/adr/0073-schema-1-52-lidentite-du-fait.md` — 179), et la 359.3.e.14.a en fait une instruction… |
| 189 | 79 | `docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md` — (`controller_of_binding`, 189) —, traité par son… |
| 108 | 74 | `docs/CLAUDE_CODE_HANDOFF.md` — **Traité cette session : les 3 mots-clés Vendetta** (108 des 239 diagnostics,… |
| 114 | 74 | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` — **Décideur** : la task-199 (plan 30,… |
| 182 | 74 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` — est un oui… |
| 107 | 73 | `docs/adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md` — Les 146 refus d'OGS + OGN (125 textes… |
| 180 | 72 | `docs/getdesign.md` — > rotation de 180°, c'est le même bord physique des deux côtés) et un libellé en toutes… |
| 165 | 70 | `.agent/mesures.md` — <a id="create-token-remesure"></a>**`#create-token-remesure`** (2026-08-31) →… |
| 444 | 69 | `docs/CLAUDE_CODE_HANDOFF.md` — - `444. **Pay**` est une action des règles **sans `effectId`**. Probablement… |
| 191 | 69 | `docs/tasks/task-101-les-nombres-derives.md` — cibles désignées passent de 191 à 191 et les kills de 21 à 21… |

## Le `CLAUDE.md` racine ne doit citer aucun numéro

C'est une règle du dépôt, écrite dans ce fichier même : « *le moment où la racine explique ce que fait telle règle numérotée, un second jeu hérite d'une affirmation qui est fausse pour lui* ».

**7 écarts**, listés et **non corrigés ici** — les reprendre est un travail de rédaction, pas de recensement.

| Ligne | Règle | Contexte |
|---|---|---|
| 335 | 340.1 | `EffectExecutor` (task-04, rule 340.1 — it resolves a Chain Item's instructions and, since |
| 337 | 473 | 473-480 — an object's current Might, recomputed on every read from printed characteristics, |
| 337 | 480 | 473-480 — an object's current Might, recomputed on every read from printed characteristics, |
| 344 | 478 | dependency (478-479) has no producer and no branch — the Trait layer (477.1) is written since |
| 344 | 479 | dependency (478-479) has no producer and no branch — the Trait layer (477.1) is written since |
| 344 | 477.1 | dependency (478-479) has no producer and no branch — the Trait layer (477.1) is written since |
| 346 | 477.3.b | cost. Snapshotting (477.3.b) is written since task-92 and moves no schema: what the rule remembers |
