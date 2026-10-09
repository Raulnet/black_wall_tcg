# Qui cite quoi — les numéros de règles cités par ce dépôt

> **Fichier DÉRIVÉ, jamais corrigé à la main.**
> Régénérer : `make rules-index`. Vérifier : la même commande avec `--check`.
> Source : `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` (révision `2026-07-16`), 2381 numéros.

Il répond à la question qu'un diff de règlement laisse ouverte : **une règle a bougé, qu'est-ce que ça touche ?** Les trois natures ne demandent pas le même travail — une citation *structurelle* est un comportement à relire, une *documentaire* se renumérote mécaniquement, une *historique* ne se réécrit pas.

| Mesure | Valeur |
|---|---|
| Citations retenues | 58 367 |
| — structurelles | 5 904 |
| — documentaires | 37 815 |
| — historiques | 14 648 |
| Règles distinctes citées | 2 276 |
| Fichiers citants | 1 419 |
| Citations vers un numéro **inexistant** | 1 006 |
| Candidats que la grammaire ne classe pas | 10 336 |

## Par racine

| Racine | Citations |
|---|---|
| .agent | 64 |
| CLAUDE.md | 7 |
| docs | 16 881 |
| src/Plugin/Riftbound | 28 971 |
| tests/Api | 1 740 |
| tests/Plugin/Riftbound | 10 704 |

## Ce que la grammaire écarte, et sous quel nom

Chaque famille est **comptée** plutôt que crue : c'est la seule façon de dire qu'un tri de 49 825 occurrences brutes en a gardé 58 367.

| Masque ou rejet | Occurrences | Ce que c'est |
|---|---|---|
| carte | 24 966 | un identifiant de carte (`ogn-039-298`) — son suffixe est le numéro du set |
| tableau-de-mesure | 4 745 | une cellule d'une ligne de tableau à trois nombres nus ou plus |
| millier | 3 046 | un séparateur de milliers (« 1 072 cartes ») |
| date | 3 007 | une date `AAAA-MM-JJ` |
| pas-un-numero-du-reglement | 2 903 | un nombre hors de toute plage du règlement, sans preuve |
| unite | 101 | une unité collée (`px`, `ms`, `Mo`…) |
| code-http | 60 | un code HTTP (`assertStatusCodeSame(422)`) — le seul faux ami à porter un numéro RÉEL du règlement |
| pourcentage | 46 | un pourcentage |
| url | 15 | une adresse |
| flottant | 2 | un flottant PHP (`200.0`) — aucune règle ne porte un segment `0` |

## Les 25 règles les plus citées

**Ce classement est un résultat en soi** : ce sont les règles dont un changement coûte le plus cher, et elles ne sont pas celles qu'on aurait nommées de mémoire.

| Règle | Nom | Total | S | D | H | Fichiers en tête |
|---|---|---|---|---|---|---|
| 355.8 | — | 665 | 81 | 404 | 180 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 740.1.a | — | 495 | 67 | 371 | 57 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 422.1.a | — | 475 | 53 | 306 | 116 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php` |
| 411.1 | Game Actions | 454 | 70 | 300 | 84 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.f.1 | — | 440 | 57 | 343 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 419.3 | — | 409 | 30 | 272 | 107 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.15 | — | 403 | 17 | 331 | 55 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.3 | — | 395 | 69 | 226 | 100 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 419.1.a | — | 395 | 44 | 283 | 68 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 357.2 | — | 376 | 25 | 240 | 111 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 363 | — | 340 | 17 | 271 | 52 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 359.3.e.14 | — | 322 | 28 | 242 | 52 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.13 | — | 320 | 33 | 209 | 78 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.3 | — | 296 | 42 | 181 | 73 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 383.3.a | — | 295 | 28 | 174 | 93 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 359.3.e.6 | — | 293 | 24 | 221 | 48 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 444 | Pay | 286 | 22 | 173 | 91 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 377.2.b | — | 283 | 24 | 194 | 65 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 449.1 | — | 271 | 37 | 171 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.a | Play Effects | 250 | 28 | 183 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 248 | 12 | 178 | 58 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 355.2.a | — | 243 | 21 | 172 | 50 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 359.3.d | — | 243 | 37 | 155 | 51 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 436.1 | Predicting | 237 | 42 | 161 | 34 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.1 | — | 236 | 49 | 156 | 31 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |

## Toutes les règles citées

Par numéro. `S` / `D` / `H` sont les trois natures ; la colonne « Fichiers » en nomme au plus trois, et jamais une ligne — un numéro de ligne bouge à chaque paragraphe ajouté, donc un rapport ligne à ligne serait rouge en permanence. Le détail complet est dans `--format=json`, qui n'est pas suivi.

| Règle | Nom | Total | S | D | H | Fichiers |
|---|---|---|---|---|---|---|
| 000 | Golden and Silver Rules | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php` |
| 002 | — | 54 | 2 | 51 | 1 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 052 | Card | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 053.1 | — | 4 | 2 | 2 | 0 | `tests/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParserTest.php`, `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php`,… |
| 053.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 053.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 053.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 054 | — | 17 | 1 | 10 | 6 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 054.1 | — | 183 | 24 | 138 | 21 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 054.2 | — | 53 | 6 | 33 | 14 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php`,… |
| 055.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 056 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 056.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 056.2 | — | 21 | 4 | 11 | 6 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 100 | Game Concepts | 9 | 0 | 0 | 9 | `docs/tasks/task-101-les-nombres-derives.md`, `docs/tasks/task-10-ux-contrat-front.md`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` |
| 101 | Deck Construction | 46 | 1 | 4 | 41 | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md`, `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`,… |
| 102 | — | 25 | 0 | 3 | 22 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md`,… |
| 103 | — | 4 | 3 | 1 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `tests/Api/GameSessionTriggerTest.php`,… |
| 103.1 | — | 17 | 3 | 13 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 103.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 103.1.b | — | 31 | 3 | 22 | 6 | `src/Plugin/Riftbound/Query/RiftboundCatalogFilter.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/getdesign.md` |
| 103.1.b.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`, `docs/rules-diff-2026-10-09.md` |
| 103.1.b.2 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 103.1.b.3 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.1.b.4 | — | 15 | 1 | 12 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 103.1.b.5 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 103.2 | A Main Deck of at least 40 cards | 29 | 3 | 26 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.a | Chosen Champion | 25 | 1 | 24 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md`, `docs/getdesign.md` |
| 103.2.a.1 | — | 28 | 1 | 27 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php`,… |
| 103.2.a.2 | — | 31 | 5 | 23 | 3 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.2.a.3 | — | 25 | 3 | 18 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`,… |
| 103.2.b | — | 74 | 7 | 61 | 6 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `docs/getdesign.md` |
| 103.2.b.1 | — | 12 | 0 | 11 | 1 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `.agent/database.md` |
| 103.2.b.2 | — | 5 | 0 | 5 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.2.c | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md`,… |
| 103.2.d.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md` |
| 103.2.d.3 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php` |
| 103.2.e | — | 14 | 3 | 11 | 0 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`,… |
| 103.3 | Rune Deck | 11 | 1 | 10 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.3.a | — | 29 | 2 | 27 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.3.a.1 | — | 15 | 0 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 103.3.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 103.4 | Battlefields | 5 | 0 | 5 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundGroupResolver.php` |
| 103.4.a | — | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.4.b | — | 5 | 0 | 5 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDomainIdentity.php` |
| 103.4.c | — | 14 | 4 | 10 | 0 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/rules-diff-2026-10-09.md`,… |
| 104 | Setup | 12 | 0 | 3 | 9 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/task-29-capacites-activees.md`,… |
| 105 | — | 14 | 0 | 1 | 13 | `docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md`, `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`,… |
| 106 | — | 26 | 2 | 15 | 9 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`,… |
| 107 | The Board | 36 | 0 | 23 | 13 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 107.1 | Bases | 15 | 2 | 10 | 3 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 107.1.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.1.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.1.c | Permanents | 23 | 4 | 19 | 0 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 107.1.c.1 | Permanents | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.1.d | Permanents | 92 | 6 | 67 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 107.2 | Battlefield Zone | 26 | 1 | 18 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`, `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`,… |
| 107.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/boardgame.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.2.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`, `src/Plugin/Riftbound/document/boardgame.md`,… |
| 107.2.c | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.3 | Facedown Zones | 26 | 0 | 15 | 11 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 107.3.a | — | 29 | 0 | 27 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 107.3.b | — | 37 | 7 | 24 | 6 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php`,… |
| 107.3.b.1 | — | 28 | 3 | 17 | 8 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 107.3.b.2 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 107.3.c | — | 60 | 9 | 43 | 8 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.d | — | 14 | 0 | 10 | 4 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 107.3.e | — | 11 | 0 | 9 | 2 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.f | — | 21 | 2 | 15 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 107.4 | Legend Zone | 42 | 1 | 35 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Api/GameSessionActivateTest.php` |
| 107.4.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.4.c | — | 15 | 0 | 10 | 5 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.d | — | 30 | 1 | 17 | 12 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 107.4.d.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 107.4.d.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108 | Non-Board Zones | 31 | 0 | 18 | 13 | `docs/tasks/task-109-le-parseur-du-reglement-riftbound-redescend-dans-son-plugin.md`, `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`,… |
| 108.1 | The Chain | 12 | 0 | 12 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 108.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.1.b | — | 5 | 0 | 1 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.2 | Trashes | 38 | 5 | 28 | 5 | `src/Plugin/Riftbound/Game/Effect/PlacementDestination.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 108.2.a | — | 74 | 7 | 55 | 12 | `src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.2.b | — | 22 | 6 | 8 | 8 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.2.d | — | 111 | 7 | 82 | 22 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php`,… |
| 108.3 | Champion Zones | 31 | 3 | 20 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `docs/tasks/task-43-static.md` |
| 108.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.3.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Api/GameSessionChosenChampionTest.php`,… |
| 108.3.c | — | 11 | 0 | 7 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.c.1 | — | 21 | 3 | 12 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.d | — | 54 | 0 | 46 | 8 | `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.3.e | — | 30 | 4 | 19 | 7 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.4 | Main Deck Zones | 11 | 0 | 8 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.4.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.4.d | — | 6 | 0 | 6 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php` |
| 108.5 | Rune Deck Zones | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`,… |
| 108.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.5.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.5.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.5.d | — | 5 | 0 | 5 | 0 | `tests/Plugin/Riftbound/Game/Decision/PolicyViewIsolationTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.6 | Banishments | 25 | 2 | 15 | 8 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.6.a | — | 8 | 0 | 5 | 3 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 108.6.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.6.c | — | 7 | 0 | 6 | 1 | `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md`, `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md`,… |
| 108.6.d | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/.agent/routing.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.6.e | — | 11 | 1 | 10 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php`,… |
| 108.7 | The Hand | 203 | 22 | 145 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.7.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.7.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.7.c | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/ZoneId.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.7.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.7.e | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 108.7.f | — | 2 | 0 | 1 | 1 | `docs/tasks/task-97-choisir-un-joueur.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 109 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md`, `docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md`,… |
| 109.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 109.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 110 | — | 24 | 5 | 16 | 3 | `docs/getdesign.md`, `docs/tasks/task-98-la-charge-utile-dun-fait.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundStartGameSession.php` |
| 111 | — | 23 | 2 | 6 | 15 | `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md`,… |
| 112 | — | 14 | 2 | 7 | 5 | `docs/tasks/task-126-un-cout-optionnel-composite.md`, `docs/getdesign.md`,… |
| 113 | — | 32 | 0 | 2 | 30 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 113.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 114 | — | 14 | 0 | 6 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `docs/getdesign.md`,… |
| 114.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 114.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 115 | — | 31 | 2 | 22 | 7 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`,… |
| 115.1 | Turn Order | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 115.1.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 115.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 115.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 115.1.c | — | 28 | 3 | 17 | 8 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 115.2 | — | 8 | 0 | 6 | 2 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 116 | — | 45 | 7 | 27 | 11 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php`, `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md`,… |
| 117 | — | 222 | 32 | 129 | 61 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 117.1 | — | 77 | 17 | 47 | 13 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionActionControllerTest.php`,… |
| 117.2 | — | 26 | 6 | 18 | 2 | `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`, `src/Plugin/Riftbound/Game/Action/Draw.php`,… |
| 117.3 | — | 28 | 3 | 22 | 3 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`,… |
| 118 | — | 56 | 9 | 26 | 21 | `docs/tasks/task-08-historique-replay-whatif.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 119 | Game Objects | 41 | 3 | 30 | 8 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 120 | — | 14 | 0 | 0 | 14 | `docs/tasks/task-124-la-pile-de-continuations.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 121 | — | 18 | 1 | 1 | 16 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 122 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 123 | Game Objects | 5 | 0 | 0 | 5 | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`, `docs/tasks/task-126-un-cout-optionnel-composite.md`,… |
| 124 | — | 105 | 24 | 70 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 248 | 12 | 178 | 58 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 124.2 | — | 14 | 0 | 13 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 125 | Cards | 12 | 0 | 0 | 12 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 126 | — | 23 | 0 | 0 | 23 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 127 | Ownership | 10 | 0 | 0 | 10 | `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md`,… |
| 127.1 | — | 151 | 23 | 103 | 25 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 128 | Privacy | 40 | 0 | 24 | 16 | `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 128.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 128.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 128.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 128.3 | Secret | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 128.4 | Private | 15 | 2 | 11 | 2 | `src/Plugin/Riftbound/.agent/plateau.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php`,… |
| 128.5 | Public | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 128.6 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 128.6.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 129 | Back Side | 24 | 0 | 1 | 23 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 129.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 129.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 129.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 129.4 | — | 11 | 1 | 8 | 2 | `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`, `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 130 | Front Side | 10 | 0 | 1 | 9 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 130.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 130.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 130.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 130.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 130.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 130.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131 | Cost | 23 | 0 | 3 | 20 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`,… |
| 131.1 | Main Deck | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131.2 | Energy | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131.3 | Power | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 131.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 132 | Name | 33 | 0 | 8 | 25 | `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 132.1 | — | 34 | 0 | 27 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`,… |
| 132.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 132.3 | — | 13 | 0 | 11 | 2 | `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`, `docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md`,… |
| 132.4 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`,… |
| 133 | Category | 2 | 0 | 0 | 2 | `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md` |
| 133.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.4 | Main Deck Cards | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.4.a | Permanents | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.4.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.4.a.2 | Unit | 13 | 1 | 8 | 4 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`,… |
| 133.4.b | Spells | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.4.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.5 | Rune Deck Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.5.a | Runes | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.5.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.6 | Other Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.6.a | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.6.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.6.b | Legends | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.6.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.7 | Supertypes | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.7.a | Champion | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 133.7.b | Signature | 6 | 0 | 4 | 2 | `docs/getdesign.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 133.8 | Tags | 11 | 0 | 9 | 2 | `src/Plugin/Riftbound/Game/Play/OfferedAdditionalCost.php`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 133.8.a | Tags | 62 | 6 | 41 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 133.8.b | Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134 | Domain | 9 | 0 | 4 | 5 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`, `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md`,… |
| 134.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.a | Fury | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.b | Calm | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.c | Mind | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.d | Body | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.e | Chaos | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 134.2.f | Order | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135 | Rules Text | 18 | 0 | 3 | 15 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 135.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.a | Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.a.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b | Instructions | 34 | 1 | 25 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-81-les-couts-en-resolution.md`,… |
| 135.2.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.5.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.b.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.c | Keywords | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.d | Reminder Text | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.d.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.d.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.d.3 | — | 15 | 0 | 12 | 3 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`,… |
| 135.2.e | Symbols | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.3 | Might | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.4 | Power | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.5 | — | 93 | 9 | 58 | 26 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.5.a | — | 11 | 0 | 8 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 135.2.e.5.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.6 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 135.2.e.6.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.6.b | — | 4 | 0 | 2 | 2 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.6.c | — | 49 | 6 | 40 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 135.2.e.7 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.7.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.2.e.7.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.4 | — | 18 | 2 | 13 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 135.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 135.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 136 | Effect Text | 80 | 5 | 39 | 36 | `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.1 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Chain/AbilitySection.php`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.2 | Effect Text | 5 | 0 | 4 | 1 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`,… |
| 136.2.a | Effect Text | 4 | 0 | 2 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 136.2.b | Effect Text | 80 | 5 | 56 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 136.2.c | — | 58 | 5 | 47 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 136.2.d | Effect Text | 47 | 1 | 28 | 18 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 137 | Might Bonus | 81 | 4 | 52 | 25 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 137.1 | — | 26 | 1 | 20 | 5 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.2 | — | 35 | 2 | 28 | 5 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 137.3 | — | 56 | 2 | 43 | 11 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 137.3.a | — | 20 | 1 | 16 | 3 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.3.b | — | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 138 | Flavor Text | 9 | 0 | 0 | 9 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 138.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 138.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 139 | Illustration | 7 | 0 | 0 | 7 | `docs/tasks/task-103-filtrer-les-cartes-par-deck.md`,… |
| 139.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 140 | Units | 16 | 0 | 5 | 11 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 141 | Unit is | 11 | 0 | 3 | 8 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 141.1 | — | 48 | 7 | 41 | 0 | `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`, `src/Plugin/Riftbound/Game/Layers/PermissionRestrictions.php`,… |
| 141.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.a.1 | Units | 232 | 12 | 177 | 43 | `docs/tasks/task-43-static.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 141.1.a.2 | Units | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.a.3 | Units | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.a.4 | Units | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.b.1 | Units | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.1.b.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 141.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 142 | Damage | 38 | 5 | 14 | 19 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 142.1 | Damage | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 142.2 | Damage | 12 | 2 | 8 | 2 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 142.3 | Damage | 4 | 0 | 1 | 3 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`,… |
| 142.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 142.3.b | Game Effects | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 142.4 | Damage | 12 | 0 | 7 | 5 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.a | Lethal Damage | 4 | 0 | 3 | 1 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.b | Lethal Damage | 168 | 14 | 124 | 30 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 142.4.c | — | 35 | 2 | 29 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php`,… |
| 142.5 | Damage | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 143 | Units | 29 | 0 | 2 | 27 | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md`,… |
| 143.1 | Tag | 18 | 3 | 11 | 4 | `tests/Api/GameSessionBattlefieldsTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/.agent/routing.md` |
| 143.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 143.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 143.2 | Might | 6 | 0 | 3 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-27-en-garde-then-an-additional.md`,… |
| 143.2.a | — | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 143.2.b | — | 16 | 1 | 11 | 4 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` |
| 143.2.b.1 | — | 9 | 1 | 7 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php` |
| 143.3 | Units | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php`,… |
| 143.3.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 143.3.b | Damage | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 143.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 143.3.b.2 | — | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 143.4 | Units | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Api/GameSessionShowdownTest.php` |
| 143.4.a | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 144 | Units | 149 | 21 | 94 | 34 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 144.1 | — | 17 | 1 | 13 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-53-return-et-move-d-effet.md`,… |
| 144.1.a | — | 5 | 1 | 4 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.1.b | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.1.c | — | 18 | 0 | 13 | 5 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 144.2 | Exhausting | 45 | 2 | 33 | 10 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-37-move-completed.md` |
| 144.3 | — | 28 | 2 | 13 | 13 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `docs/tasks/task-37-move-completed.md`,… |
| 144.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 144.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 144.3.c | — | 2 | 0 | 1 | 1 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 144.4 | — | 110 | 9 | 68 | 33 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 144.4.a | Units | 40 | 5 | 26 | 9 | `tests/Api/GameSessionMoveCompletedTest.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 144.4.a.1 | Units | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`,… |
| 144.4.b | Units | 31 | 4 | 20 | 7 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.4.c | Ganking | 3 | 0 | 2 | 1 | `docs/tasks/task-76-is-stunned-et-cant-move-it.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.4.c.1 | Units | 33 | 2 | 24 | 7 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 145 | Units | 12 | 0 | 1 | 11 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 145.1 | Activated Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 145.2 | — | 27 | 4 | 18 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 145.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 145.2.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 146 | Units | 5 | 0 | 0 | 5 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 146.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 147 | Gear | 6 | 0 | 0 | 6 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 148 | Gear | 21 | 0 | 1 | 20 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 148.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.a.1 | Gear | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php`,… |
| 148.1.a.2 | Gear | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.a.3 | Gear | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.a.4 | Gear | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.b.1 | Gear | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.1.b.3 | Gear | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 148.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 148.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 149 | Gear | 11 | 0 | 3 | 8 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 149.1 | Gear | 18 | 2 | 11 | 5 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 149.2 | Gear | 51 | 7 | 34 | 10 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 149.3 | — | 39 | 3 | 22 | 14 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 150 | Gear | 45 | 4 | 11 | 30 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`,… |
| 150.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 150.2 | Equipment | 150 | 13 | 121 | 16 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 150.3 | Equipment | 5 | 2 | 1 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 150.4 | Equipment | 17 | 2 | 13 | 2 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 150.5 | Equipment | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 151 | Gear | 32 | 0 | 2 | 30 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 151.1 | Activated Abilities | 2 | 0 | 1 | 1 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 151.2 | — | 22 | 2 | 15 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 151.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 151.2.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 152 | Gear | 9 | 0 | 0 | 9 | `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md` |
| 152.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`,… |
| 152.2 | Non-Unit Gear | 5 | 1 | 3 | 1 | `docs/CARDAST.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 153 | Spells | 2 | 0 | 0 | 2 | `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md`,… |
| 154 | — | 9 | 0 | 1 | 8 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 155 | — | 13 | 0 | 0 | 13 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`,… |
| 156 | — | 8 | 0 | 0 | 8 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 157 | — | 20 | 0 | 0 | 20 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 158 | — | 9 | 0 | 0 | 9 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-43-static.md`,… |
| 158.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 158.2 | — | 20 | 1 | 17 | 2 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 158.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 158.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159 | — | 16 | 0 | 0 | 16 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 159.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.a | Action | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.a.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.b | Reaction | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 159.2.b.3 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 160 | Runes | 35 | 0 | 2 | 33 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 161 | Rune | 24 | 0 | 1 | 23 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 161.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 161.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 161.2 | Runes | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 161.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 161.2.b | — | 17 | 0 | 9 | 8 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 162 | Runes | 21 | 0 | 0 | 21 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 163 | Runes | 34 | 2 | 19 | 13 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 163.1 | Energy | 36 | 4 | 28 | 4 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 163.1.a | Energy | 22 | 2 | 17 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `docs/tasks/task-66-filtre-multi-domaines.md`, `docs/getdesign.md` |
| 163.1.b | Energy | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 163.2 | Power | 26 | 3 | 21 | 2 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 163.2.a | Power | 29 | 0 | 26 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 163.2.a.1 | Power | 2 | 0 | 1 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 163.2.b | — | 102 | 4 | 63 | 35 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `tests/Plugin/Riftbound/Game/UniversalPowerTest.php`,… |
| 164 | Basic Runes | 41 | 0 | 5 | 36 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 164.1 | — | 48 | 4 | 18 | 26 | `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 164.2 | — | 132 | 1 | 97 | 34 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md`,… |
| 164.2.a | — | 142 | 22 | 102 | 18 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 164.2.b | — | 173 | 16 | 111 | 46 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 164.2.b.1 | — | 28 | 6 | 20 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`, `tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php`,… |
| 165 | — | 34 | 0 | 4 | 30 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 166 | — | 45 | 0 | 12 | 33 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 166.1 | — | 20 | 1 | 19 | 0 | `docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md`, `docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md`,… |
| 166.2 | — | 7 | 0 | 3 | 4 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/getdesign.md`,… |
| 166.3 | Energy | 26 | 2 | 22 | 2 | `src/Plugin/Riftbound/.agent/routing.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 167 | — | 41 | 1 | 20 | 20 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 167.1 | — | 8 | 3 | 5 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`,… |
| 168 | — | 29 | 1 | 5 | 23 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 169 | Battlefields | 27 | 0 | 3 | 24 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 170 | Battlefields | 34 | 0 | 0 | 34 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 170.1 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.2 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.2.a | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.2.b | Battlefields | 11 | 3 | 8 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md`,… |
| 170.3 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.4 | Battlefields | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.5 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.5.a | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.5.b | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.7 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.8 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.9 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.10 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 170.11 | Battlefields | 4 | 0 | 3 | 1 | `docs/tasks/task-122-trois-formes-de-passive.md`, `src/Plugin/Riftbound/Game/Effect/LocationFilter.php`,… |
| 170.11.a | — | 65 | 7 | 49 | 9 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 170.11.b | — | 4 | 0 | 4 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 170.11.c | — | 54 | 7 | 35 | 12 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 171 | Battlefields | 68 | 1 | 2 | 65 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 172 | — | 22 | 0 | 7 | 15 | `docs/tasks/task-173-designer-partout.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 173 | Legends | 7 | 0 | 1 | 6 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 174 | Legends | 5 | 0 | 0 | 5 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-173-designer-partout.md`,… |
| 174.1 | Legends | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 174.2 | Legends | 22 | 0 | 22 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.2.a | Legends | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 174.2.b | Legends | 12 | 0 | 12 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.3 | Legends | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 174.4 | Legends | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 174.5 | Legends | 3 | 0 | 1 | 2 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 174.6 | Legends | 5 | 0 | 3 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 174.7 | Legends | 5 | 0 | 1 | 4 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 174.8 | Legends | 18 | 2 | 6 | 10 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 175 | Legends | 8 | 0 | 0 | 8 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 176 | Legends | 6 | 0 | 1 | 5 | `docs/tasks/task-178-les-retours-du-test-en-live.md`,… |
| 176.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 177 | — | 8 | 0 | 0 | 8 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 178 | Game Objects | 2 | 0 | 1 | 1 | `docs/adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md`,… |
| 178.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.1.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.1.a.1.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.1.a.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.2.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 178.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 179 | Tokens | 70 | 0 | 20 | 50 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 180 | Tokens | 33 | 0 | 7 | 26 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 181 | — | 28 | 0 | 0 | 28 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 182 | — | 35 | 1 | 4 | 30 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 183 | — | 32 | 1 | 5 | 26 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 184 | — | 18 | 0 | 0 | 18 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 184.1 | — | 43 | 5 | 19 | 19 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php` |
| 184.2 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 184.3 | — | 11 | 1 | 9 | 1 | `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-57-temporary.md` |
| 185 | — | 22 | 1 | 3 | 18 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 185.1 | — | 60 | 9 | 43 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 185.1.a | — | 9 | 2 | 7 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 185.1.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 185.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 185.2.a | — | 21 | 3 | 12 | 6 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`,… |
| 185.2.b | — | 8 | 0 | 8 | 0 | `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php`,… |
| 185.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 185.2.d | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Command/RiftboundReportAstGapsCommand.php`,… |
| 185.2.e | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Action/Recycle.php`,… |
| 185.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 185.3.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-55-create-token.md`, `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 185.3.a.1 | — | 10 | 1 | 6 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 185.3.a.2 | — | 7 | 1 | 4 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 185.3.b | — | 3 | 0 | 2 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 185.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 186 | — | 29 | 1 | 8 | 20 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 186.1 | — | 74 | 2 | 58 | 14 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php`,… |
| 187 | — | 86 | 1 | 41 | 44 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 187.1 | — | 32 | 6 | 17 | 9 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 187.2 | — | 11 | 2 | 6 | 3 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 187.3 | — | 5 | 1 | 1 | 3 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 187.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 187.5 | — | 34 | 4 | 17 | 13 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 187.6 | — | 30 | 5 | 18 | 7 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 187.7 | — | 15 | 4 | 8 | 3 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 187.8 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php`,… |
| 187.9 | — | 30 | 3 | 24 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php`,… |
| 187.10 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CARDAST.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 187.11 | — | 9 | 3 | 1 | 5 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php`,… |
| 188 | Control | 27 | 0 | 22 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 189 | Control | 134 | 21 | 87 | 26 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 190 | Battlefields | 33 | 0 | 10 | 23 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 190.1 | Control | 4 | 0 | 1 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.2 | Control | 65 | 13 | 38 | 14 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 190.2.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/Condition/OpponentControlsABattlefield.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.2.b | — | 64 | 7 | 45 | 12 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 190.3 | Control | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 190.3.a | Contested | 13 | 0 | 11 | 2 | `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/rules-diff-2026-10-09.md` |
| 190.3.a.1 | Units | 63 | 7 | 41 | 15 | `docs/tasks/task-31-card-scorer.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md` |
| 190.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.3.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 190.3.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.3.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.4 | Control | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Game/Play/AmbushPermission.php`, `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`,… |
| 190.4.a | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 190.4.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`,… |
| 190.4.c | — | 30 | 2 | 20 | 8 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 190.5 | Control | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 190.6 | Control | 44 | 9 | 20 | 15 | `tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 190.6.a | — | 44 | 5 | 25 | 14 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 190.6.b | — | 28 | 3 | 11 | 14 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 190.6.c | — | 71 | 9 | 36 | 26 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 190.6.d | — | 47 | 8 | 25 | 14 | `src/Plugin/Riftbound/Game/Effect/Condition/ThisBattlefieldIsControlled.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 191 | Everything Else | 8 | 0 | 0 | 8 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 191.1 | — | 11 | 3 | 5 | 3 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 191.2 | — | 22 | 2 | 17 | 3 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 191.2.a | — | 2 | 0 | 2 | 0 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`, `docs/rules-diff-2026-10-09.md` |
| 191.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.2.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.3 | — | 5 | 0 | 3 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 191.3.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.3.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.3.c | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.3.d | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.4.a | — | 5 | 1 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 191.4.a.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 191.4.b | — | 5 | 0 | 5 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 191.4.c | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.4.d | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 191.4.e | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 192 | — | 13 | 0 | 0 | 13 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 192.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 193 | Winning | 14 | 0 | 0 | 14 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 194 | — | 65 | 4 | 15 | 46 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 194.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.1.a | Holding | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.1.b | Conquering | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.1.c | Spells, Triggered Abilities | 54 | 12 | 28 | 14 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 194.1.d | — | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`,… |
| 194.2 | — | 29 | 6 | 18 | 5 | `docs/getdesign.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 194.2.a | — | 4 | 0 | 4 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.2.b | — | 9 | 0 | 9 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.3 | — | 30 | 2 | 21 | 7 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 194.3.a | — | 35 | 2 | 30 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldPassivesTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 194.4 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Effect/PlayerStat.php` |
| 194.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 194.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 195 | — | 43 | 5 | 15 | 23 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 195.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 196 | — | 15 | 2 | 2 | 11 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 197 | Locations | 25 | 1 | 11 | 13 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 198 | Locations | 18 | 0 | 2 | 16 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 198.1 | Locations | 40 | 5 | 28 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 198.2 | — | 20 | 6 | 14 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/ZoneAsPerimeterTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 199 | — | 23 | 0 | 1 | 22 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 199.1 | — | 59 | 2 | 46 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 200 | Locations | 27 | 0 | 0 | 27 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 201 | Costs | 26 | 0 | 5 | 21 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 202 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 203 | Costs | 2 | 0 | 0 | 2 | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` |
| 203.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 203.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 203.3 | — | 10 | 1 | 5 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 204 | Costs | 8 | 0 | 1 | 7 | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 204.1 | Base Costs | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 204.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 204.1.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 204.2 | Additional Costs | 6 | 0 | 3 | 3 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 204.2.a | Additional Costs | 13 | 2 | 7 | 4 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 204.3 | Costs within Instructions | 12 | 0 | 5 | 7 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 204.3.a | — | 22 | 1 | 14 | 7 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 204.3.b | — | 95 | 20 | 53 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 204.4 | Applied Costs | 11 | 0 | 8 | 3 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 204.4.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`,… |
| 204.4.b | Applied Costs | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/AppliedCostShape.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 204.4.b.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 204.4.c | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/AppliedCostShape.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 205 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 206 | — | 86 | 17 | 34 | 35 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 206.1 | — | 63 | 11 | 36 | 16 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 303 | — | 43 | 6 | 28 | 9 | `tests/Api/GameSessionShowdownGustTest.php`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/ReplaysSession303.php` |
| 303.1 | Game Actions | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 303.2 | Game Actions | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 303.2.a | — | 83 | 8 | 58 | 17 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 304 | — | 37 | 7 | 27 | 3 | `src/Plugin/Riftbound/Game/Effect/Condition/PhaseIs.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 305 | — | 120 | 27 | 69 | 24 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 306 | — | 8 | 2 | 4 | 2 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 307 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/getdesign.md`,… |
| 308 | — | 14 | 1 | 10 | 3 | `src/Plugin/Riftbound/Game/Play/PurposeClause.php`, `docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md`,… |
| 308.1 | — | 50 | 2 | 32 | 16 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 308.1.a | — | 68 | 9 | 43 | 16 | `tests/Api/GameSessionShowdownTest.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 308.2 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 309 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php` |
| 309.1 | — | 19 | 4 | 15 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 309.1.a | — | 33 | 3 | 16 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 309.2 | — | 6 | 2 | 4 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/TurnState.php` |
| 310 | — | 33 | 2 | 21 | 10 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-11-ux-plateau-v1.md` |
| 310.1 | Neutral Open | 17 | 8 | 7 | 2 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionPlayCardTest.php` |
| 310.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 310.2 | Neutral Closed | 25 | 5 | 16 | 4 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 310.3 | Showdown Open | 7 | 3 | 4 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 310.4 | Showdown Closed | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 311 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 312.1 | Priority | 22 | 7 | 14 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`,… |
| 312.1.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`,… |
| 312.1.b | — | 61 | 5 | 33 | 23 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 312.1.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 312.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 312.2.a | — | 22 | 3 | 17 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`,… |
| 312.2.b | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 312.2.c | — | 10 | 2 | 8 | 0 | `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 312.2.d | — | 5 | 1 | 4 | 0 | `docs/getdesign.md`, `docs/PROJECT_GUIDELINES.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 312.3 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`,… |
| 313 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 313.1 | Focus | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`,… |
| 313.1.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 313.2 | — | 20 | 3 | 15 | 2 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 313.3 | — | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`,… |
| 313.4 | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.5 | — | 31 | 3 | 22 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 314 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Phase.php`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 315 | Start of Turn | 31 | 4 | 26 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Effect/Condition/PhaseIs.php` |
| 315.1 | — | 7 | 1 | 4 | 2 | `tests/Api/GameSessionAdvanceControllerTest.php`, `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 315.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.1.b | — | 28 | 4 | 19 | 5 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`,… |
| 315.2 | — | 28 | 4 | 18 | 6 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 315.2.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.2.a.1 | — | 28 | 1 | 13 | 14 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `tests/Api/GameSessionTemporaryTest.php` |
| 315.2.b | — | 6 | 0 | 3 | 3 | `docs/getdesign.md`, `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md`,… |
| 315.2.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.2.b.2 | — | 8 | 1 | 6 | 1 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/rules-diff-2026-10-09.md`,… |
| 315.2.b.3 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.3 | — | 11 | 1 | 10 | 0 | `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` |
| 315.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.3.b | — | 71 | 9 | 58 | 4 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 315.3.b.1 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`,… |
| 315.4 | — | 16 | 1 | 8 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 315.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 315.4.b | — | 25 | 2 | 18 | 5 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 315.4.b.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/rules-diff-2026-10-09.md` |
| 315.4.b.2 | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php`,… |
| 316 | Main Phase | 4 | 2 | 0 | 2 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`, `docs/tasks/task-60-emetteurs-de-phase.md`,… |
| 316.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Api/GameSessionAdvanceControllerTest.php` |
| 316.2 | — | 28 | 0 | 20 | 8 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 316.3 | — | 114 | 7 | 78 | 29 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 316.4 | — | 22 | 1 | 8 | 13 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 316.5 | — | 13 | 1 | 10 | 2 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 316.5.a | — | 23 | 3 | 16 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php`,… |
| 316.5.b | — | 43 | 11 | 27 | 5 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 316.5.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.6 | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7 | Combat | 3 | 0 | 2 | 1 | `docs/getdesign.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7.d | — | 5 | 0 | 2 | 3 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/rules-diff-2026-10-09.md`,… |
| 316.7.e | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.7.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8 | Showdowns | 2 | 0 | 1 | 1 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.b.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.8.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.9 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.9.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 316.9.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 317 | Ending Phase | 28 | 2 | 24 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 317.1 | — | 18 | 1 | 8 | 9 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 317.1.a | — | 40 | 2 | 19 | 19 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-130-le-controle-qui-change.md` |
| 317.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 317.2 | — | 12 | 2 | 9 | 1 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 317.2.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 317.2.b | — | 27 | 0 | 20 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 317.2.c | — | 187 | 12 | 122 | 53 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 317.2.d | — | 40 | 2 | 35 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/getdesign.md` |
| 317.2.e | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 317.2.f | — | 9 | 0 | 4 | 5 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-43-static.md` |
| 317.3 | — | 21 | 3 | 15 | 3 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 318 | Cleanups | 54 | 2 | 40 | 12 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/getdesign.md` |
| 319 | — | 43 | 2 | 31 | 10 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/getdesign.md` |
| 319.1 | — | 24 | 3 | 19 | 2 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/getdesign.md` |
| 319.2 | — | 20 | 3 | 16 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 319.3 | — | 10 | 2 | 7 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.4 | — | 10 | 2 | 7 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.5 | — | 18 | 2 | 13 | 3 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.6 | — | 63 | 7 | 46 | 10 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 319.7 | — | 43 | 3 | 32 | 8 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`,… |
| 319.8 | — | 22 | 1 | 13 | 8 | `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 320 | — | 12 | 2 | 6 | 4 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 320.1 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`,… |
| 321 | — | 67 | 3 | 49 | 15 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 321.1 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`,… |
| 322 | — | 85 | 7 | 57 | 21 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php`,… |
| 322.1 | — | 16 | 1 | 13 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php`,… |
| 323 | — | 26 | 0 | 15 | 11 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md` |
| 323.1 | — | 23 | 2 | 15 | 6 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.2 | — | 137 | 2 | 92 | 43 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 323.2.a | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 323.2.b | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 323.2.c | — | 11 | 1 | 9 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 323.3 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md`,… |
| 323.4 | — | 36 | 1 | 25 | 10 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 323.5 | — | 160 | 7 | 99 | 54 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 323.6 | — | 37 | 1 | 21 | 15 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.7 | — | 56 | 3 | 36 | 17 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-38-jouer-un-gear.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.8 | — | 35 | 2 | 27 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.8.a | — | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 323.9 | — | 34 | 1 | 26 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.9.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/rules-diff-2026-10-09.md` |
| 323.10 | — | 12 | 0 | 8 | 4 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.11 | — | 24 | 2 | 17 | 5 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 323.11.a | — | 13 | 0 | 10 | 3 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 323.12 | — | 39 | 0 | 27 | 12 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 323.13 | — | 44 | 2 | 25 | 17 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.14 | — | 14 | 0 | 8 | 6 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 324 | Special Cleanups | 22 | 0 | 13 | 9 | `docs/tasks/task-05-cleanup.md`, `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.1 | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.2 | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 325 | Chains and Showdowns | 11 | 0 | 7 | 4 | `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-03-process-of-play-et-couts.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 326.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 326.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 327 | Chains | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-02-chain-priority-focus.md`,… |
| 328 | — | 93 | 15 | 60 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 328.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 329 | — | 32 | 0 | 24 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 329.1 | Pending Items | 5 | 2 | 2 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 329.2 | Chain Items | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 329.3 | — | 41 | 6 | 29 | 6 | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`, `docs/tasks/task-111-legion.md`,… |
| 330 | — | 13 | 5 | 7 | 1 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 330.1 | — | 25 | 1 | 20 | 4 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 330.2 | — | 10 | 3 | 7 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/rules-diff-2026-10-09.md` |
| 331 | — | 6 | 0 | 5 | 1 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 331.1 | — | 4 | 1 | 2 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php`,… |
| 331.1.a | — | 16 | 2 | 9 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 331.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 331.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 332 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 333 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 333.1 | Tasks | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 334 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 334.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 334.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 334.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 335 | — | 20 | 2 | 15 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 335.1 | — | 4 | 0 | 3 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 336 | — | 30 | 4 | 17 | 9 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 336.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 337 | Step 1: Finalize | 14 | 0 | 11 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.1 | — | 171 | 32 | 124 | 15 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 337.1.a | — | 14 | 3 | 10 | 1 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 337.1.b | — | 8 | 2 | 6 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.2 | — | 151 | 13 | 102 | 36 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.3 | — | 21 | 3 | 16 | 2 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.4 | — | 45 | 10 | 28 | 7 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 338 | Step 2: Execute | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 338.1 | — | 143 | 17 | 80 | 46 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/GameSessionCpuReactionTest.php` |
| 338.1.a | Play | 113 | 17 | 56 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 338.1.a.1 | Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 338.1.a.2 | — | 69 | 10 | 45 | 14 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 338.1.a.3 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-12-ux-chaine-reactions.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 338.1.a.4 | — | 23 | 4 | 12 | 7 | `docs/tasks/task-12-ux-chaine-reactions.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 338.1.a.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 338.1.a.6 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 338.1.a.7 | — | 6 | 1 | 5 | 0 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 338.1.b | Pass Priority | 84 | 18 | 48 | 18 | `tests/Api/GameSessionPlaySpellTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 338.1.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 339 | Step 3: Pass | 26 | 0 | 17 | 9 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 339.1 | — | 47 | 5 | 35 | 7 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 339.2 | — | 11 | 2 | 8 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340 | Step 4: Resolve | 25 | 3 | 18 | 4 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 340.1 | — | 236 | 49 | 156 | 31 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 340.2 | — | 41 | 9 | 23 | 9 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.2.a | — | 10 | 0 | 3 | 7 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-02-chain-priority-focus.md` |
| 340.3 | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 340.4 | — | 24 | 4 | 16 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 341 | Showdowns | 23 | 2 | 12 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 342.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 343 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 343.1 | — | 13 | 1 | 8 | 4 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 343.1.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 343.1.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 343.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 344 | — | 18 | 3 | 10 | 5 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 344.1 | — | 19 | 0 | 17 | 2 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 344.2 | — | 10 | 2 | 8 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 345 | — | 10 | 2 | 8 | 0 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 346 | — | 13 | 1 | 4 | 8 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 346.1 | — | 34 | 1 | 16 | 17 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 347 | — | 71 | 6 | 47 | 18 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownActionKind.php`,… |
| 347.1 | Play | 132 | 26 | 56 | 50 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.a | — | 16 | 0 | 14 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.b | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 347.2 | — | 114 | 24 | 46 | 44 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 347.2.a | — | 37 | 2 | 26 | 9 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 347.2.b | — | 12 | 1 | 8 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 348 | — | 24 | 2 | 14 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 348.1 | — | 14 | 2 | 11 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 348.2 | — | 29 | 7 | 20 | 2 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 348.2.a | — | 8 | 2 | 5 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/rules-diff-2026-10-09.md` |
| 348.2.a.1 | — | 18 | 4 | 10 | 4 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 349 | Playing Cards | 40 | 1 | 32 | 7 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 350 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` |
| 350.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 350.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 351 | — | 10 | 1 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php`,… |
| 351.1 | Permanents | 46 | 17 | 15 | 14 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 351.2 | Spells | 35 | 2 | 20 | 13 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 352.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 352.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 353 | The Process of Play | 117 | 28 | 66 | 23 | `tests/Plugin/Riftbound/Game/Decision/Scoring/BestScorePolicyTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 354 | — | 54 | 11 | 31 | 12 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 354.1 | — | 37 | 7 | 18 | 12 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`,… |
| 354.2 | — | 22 | 6 | 11 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`, `docs/getdesign.md` |
| 354.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 354.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355 | — | 75 | 2 | 51 | 22 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 355.1 | — | 16 | 0 | 3 | 13 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.1.a | — | 24 | 1 | 17 | 6 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 355.2 | — | 157 | 13 | 108 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md` |
| 355.2.a | — | 243 | 21 | 172 | 50 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 355.2.b | — | 189 | 20 | 133 | 36 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 355.3 | — | 296 | 42 | 181 | 73 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.4 | — | 19 | 0 | 9 | 10 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.4.a | — | 7 | 1 | 4 | 2 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.5 | — | 227 | 25 | 144 | 58 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.5.a | — | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.5.b | — | 104 | 8 | 59 | 37 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`,… |
| 355.6 | Targeting | 44 | 2 | 32 | 10 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 355.7 | — | 10 | 1 | 6 | 3 | `src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `docs/rules-diff-2026-10-09.md` |
| 355.8 | — | 665 | 81 | 404 | 180 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.9 | — | 213 | 31 | 146 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 355.9.a | — | 221 | 26 | 163 | 32 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.1 | — | 52 | 5 | 36 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.9.a.2 | — | 96 | 12 | 64 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.9.a.4 | — | 13 | 1 | 9 | 3 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 355.9.a.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.9.b | — | 206 | 24 | 143 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`,… |
| 355.9.c | — | 22 | 2 | 14 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 355.10 | — | 14 | 0 | 13 | 1 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 355.10.a | — | 61 | 3 | 30 | 28 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 355.10.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.10.b | — | 140 | 15 | 92 | 33 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.10.c | — | 35 | 1 | 26 | 8 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/adr/0120-schema-1-84-la-liaison-de-pas.md`,… |
| 355.10.c.1 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/task-26-spend-buff.md`,… |
| 355.10.d | — | 208 | 20 | 147 | 41 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.10.d.1 | — | 12 | 0 | 11 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md`, `docs/tasks/task-56-determiners-self-et-each.md` |
| 355.10.d.2 | — | 156 | 12 | 93 | 51 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 355.10.e | — | 74 | 4 | 53 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 355.10.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.11 | — | 71 | 13 | 45 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.11.a | — | 8 | 1 | 5 | 2 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 355.11.b | — | 69 | 16 | 35 | 18 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 355.12 | — | 124 | 5 | 85 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.13 | — | 320 | 33 | 209 | 78 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.14 | Splitting | 51 | 6 | 28 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 355.14.a | — | 7 | 0 | 4 | 3 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.b | — | 14 | 0 | 12 | 2 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.c | — | 31 | 4 | 21 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.14.e | — | 76 | 19 | 48 | 9 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 355.14.f | — | 13 | 4 | 8 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.g | — | 17 | 1 | 15 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSplitChoice.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h | — | 19 | 1 | 13 | 5 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h.1 | — | 8 | 1 | 7 | 0 | `docs/adr/0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.i | — | 2 | 0 | 1 | 1 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 355.15 | — | 403 | 17 | 331 | 55 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 355.16 | — | 122 | 15 | 69 | 38 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.17 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-58-les-choix-de-letape-2.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 356 | — | 132 | 7 | 93 | 32 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.1 | — | 49 | 0 | 26 | 23 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `docs/tasks/task-88-play-en-resolution.md`, `docs/tasks/task-94-banish-puis-rejouer.md` |
| 356.1.a | — | 55 | 2 | 52 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.1.b | — | 73 | 6 | 49 | 18 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.1.b.1 | — | 60 | 7 | 24 | 29 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-94-banish-puis-rejouer.md`,… |
| 356.1.b.2 | — | 48 | 11 | 24 | 13 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 356.1.b.3 | — | 7 | 0 | 3 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 356.1.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 356.2 | — | 140 | 9 | 94 | 37 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a | Mandatory Additional Costs | 5 | 0 | 2 | 3 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a.1 | — | 60 | 3 | 40 | 17 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.2.a.2 | — | 73 | 1 | 44 | 28 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 356.2.b | Optional Additional Costs | 84 | 6 | 46 | 32 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md` |
| 356.2.b.1 | — | 168 | 27 | 118 | 23 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 356.3 | — | 84 | 9 | 48 | 27 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4 | — | 186 | 19 | 110 | 57 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4.a | — | 172 | 20 | 111 | 41 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php`,… |
| 356.4.b | — | 84 | 11 | 43 | 30 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 356.4.c | — | 41 | 5 | 18 | 18 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/Game/Play/CostModifier.php`,… |
| 356.4.c.1 | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/rules-diff-2026-10-09.md`,… |
| 356.4.d | — | 13 | 1 | 7 | 5 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 356.4.d.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 356.4.e | — | 53 | 7 | 26 | 20 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 356.4.f | — | 70 | 9 | 50 | 11 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 356.4.f.1 | — | 120 | 12 | 74 | 34 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 356.5 | — | 42 | 2 | 16 | 24 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 356.5.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 356.6 | — | 64 | 6 | 36 | 22 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.7 | Costs | 116 | 4 | 94 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 357 | — | 45 | 3 | 34 | 8 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 357.1 | — | 45 | 15 | 26 | 4 | `src/Plugin/Riftbound/Game/Play/ActivationCosts.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 357.1.a | — | 28 | 2 | 21 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 357.2 | — | 376 | 25 | 240 | 111 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 357.2.a | — | 12 | 0 | 5 | 7 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 357.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 358 | — | 18 | 3 | 8 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 358.1 | — | 5 | 0 | 4 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 358.2 | — | 121 | 22 | 89 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 358.3 | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.3.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 358.4 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 358.5 | — | 165 | 18 | 98 | 49 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359 | — | 15 | 1 | 9 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 359.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2 | — | 39 | 8 | 20 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-04-effets-et-triggers.md` |
| 359.2.a | — | 4 | 0 | 3 | 1 | `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.2.b | — | 24 | 2 | 18 | 4 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php`,… |
| 359.2.c | — | 182 | 40 | 116 | 26 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2.d | — | 131 | 10 | 98 | 23 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md`,… |
| 359.3 | — | 100 | 12 | 67 | 21 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-88-play-en-resolution.md` |
| 359.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.c | — | 111 | 7 | 77 | 27 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionPlaySpellTest.php` |
| 359.3.d | — | 243 | 37 | 155 | 51 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 359.3.e | — | 63 | 7 | 36 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-52-les-you-may.md`,… |
| 359.3.e.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.2 | — | 48 | 2 | 44 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.5 | — | 33 | 4 | 24 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.6 | — | 293 | 24 | 221 | 48 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.3.e.7 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.8 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.9 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-52-les-you-may.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 359.3.e.9.a | — | 19 | 2 | 13 | 4 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 359.3.e.10 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.11 | — | 27 | 6 | 15 | 6 | `src/Plugin/Riftbound/Game/Play/EachSeatDesignation.php`,… |
| 359.3.e.12 | — | 40 | 0 | 30 | 10 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.e.12.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.13 | — | 55 | 2 | 34 | 19 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 359.3.e.14 | — | 322 | 28 | 242 | 52 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.e.14.a | — | 64 | 4 | 53 | 7 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 359.3.e.14.b | — | 12 | 2 | 8 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 359.3.e.14.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.15 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.e.16 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 359.3.f.1 | — | 440 | 57 | 343 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`,… |
| 359.3.f.2 | — | 26 | 1 | 17 | 8 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.f.2.a | — | 45 | 4 | 39 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.f.3 | — | 36 | 3 | 24 | 9 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f.3.a | — | 9 | 0 | 7 | 2 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.3.b | — | 21 | 1 | 16 | 4 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.4 | — | 152 | 13 | 107 | 32 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 360 | Abilities | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 361.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 363 | — | 340 | 17 | 271 | 52 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 364 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 364.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 364.2 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 364.3 | Passive Abilities | 6 | 1 | 3 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksEightyThreeToHundredEightTest.php`, `docs/adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md`,… |
| 364.3.a | Conditional Passive Abilities | 77 | 7 | 45 | 25 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 365 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 365.1 | — | 4 | 0 | 3 | 1 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 366 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` |
| 366.1 | Passive Abilities | 53 | 3 | 32 | 18 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/OptionalPlayShape.php`,… |
| 366.2 | Passive Abilities | 8 | 0 | 1 | 7 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 366.2.a | — | 76 | 1 | 39 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 367 | — | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Plugin/Riftbound/Ast/ReplacementInsteadTest.php`,… |
| 368 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` |
| 368.1 | Passive Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 369 | Replacement Effects | 5 | 0 | 0 | 5 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 369.1 | — | 111 | 2 | 75 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 369.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 369.3 | Replacement Effects | 91 | 9 | 51 | 31 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 370 | — | 87 | 1 | 49 | 37 | `docs/tasks/task-85-l-etat-d-entree.md`, `docs/tasks/task-90-le-declencheur-retarde.md`,… |
| 370.1 | Replacement Effects | 8 | 0 | 5 | 3 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 370.1.a | — | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/Game/Replacement/ReplacementObject.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 370.1.a.1 | — | 21 | 3 | 10 | 8 | `tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.1.a.2 | — | 5 | 0 | 3 | 2 | `src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php`,… |
| 370.1.b | — | 175 | 20 | 120 | 35 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 370.1.b.1 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 370.1.c | Replacement Effects | 110 | 14 | 73 | 23 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.2 | — | 90 | 8 | 51 | 31 | `src/Plugin/Riftbound/Game/Play/EntryStateResolver.php`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.3 | — | 24 | 1 | 10 | 13 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 370.4 | — | 23 | 2 | 15 | 6 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 371 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 371.1 | — | 34 | 3 | 18 | 13 | `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 371.2 | — | 64 | 6 | 38 | 20 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md`,… |
| 371.2.a | — | 143 | 30 | 96 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 371.2.b | — | 41 | 9 | 14 | 18 | `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 372 | — | 62 | 13 | 31 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 372.1 | — | 7 | 0 | 5 | 2 | `docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md`, `src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php`,… |
| 372.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 373 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 373.1 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 373.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 373.2 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 373.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 373.2.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 374 | — | 21 | 4 | 12 | 5 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 375 | — | 5 | 1 | 3 | 1 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 376 | — | 12 | 0 | 11 | 1 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-29-capacites-activees.md`,… |
| 377 | Activated Abilities | 75 | 19 | 42 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 377.1 | Activated Abilities | 24 | 5 | 13 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 377.2 | — | 9 | 1 | 6 | 2 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`,… |
| 377.2.a | — | 45 | 8 | 25 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 377.2.b | — | 283 | 24 | 194 | 65 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`,… |
| 377.3 | Activated Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 377.3.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 377.3.a.1 | — | 61 | 9 | 43 | 9 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 377.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 377.3.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 377.3.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 377.3.b.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 378 | — | 37 | 0 | 24 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-69-un-siege-cpu-qui-active.md`,… |
| 379 | — | 1 | 0 | 1 | 0 | `docs/adr/0005-le-smart-pass.md` |
| 380 | — | 31 | 4 | 20 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 381 | — | 51 | 11 | 31 | 9 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 382 | — | 20 | 3 | 7 | 10 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-04-effets-et-triggers.md`,… |
| 383 | Triggered Abilities | 44 | 2 | 28 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 383.1 | Triggered Abilities | 186 | 13 | 134 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.1.b | — | 111 | 6 | 69 | 36 | `docs/tasks/task-75-les-compteurs-par-tour.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php`,… |
| 383.2 | Triggered Abilities | 14 | 0 | 9 | 5 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md`,… |
| 383.2.a | — | 95 | 5 | 73 | 17 | `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.a.1 | — | 90 | 9 | 44 | 37 | `src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php`,… |
| 383.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.2.c | — | 19 | 0 | 13 | 6 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.c.1 | — | 57 | 2 | 40 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`,… |
| 383.2.c.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-178-les-retours-du-test-en-live.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.3 | — | 138 | 23 | 93 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 383.3.a | — | 295 | 28 | 174 | 93 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.1 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-52-les-you-may.md`, `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md`,… |
| 383.3.a.2 | — | 127 | 13 | 76 | 38 | `docs/tasks/task-52-les-you-may.md`, `tests/Api/GameSessionOptionalCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 383.3.a.3 | — | 395 | 69 | 226 | 100 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.b | — | 190 | 11 | 120 | 59 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-39-cout-de-base-declenchee.md`,… |
| 383.3.b.1 | — | 119 | 12 | 83 | 24 | `docs/tasks/task-39-cout-de-base-declenchee.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.c | Triggered Abilities | 5 | 0 | 2 | 3 | `docs/tasks/task-37-move-completed.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 383.3.d | — | 212 | 14 | 137 | 61 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 383.3.d.1 | — | 44 | 4 | 29 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.3.e | — | 36 | 2 | 16 | 18 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.1 | — | 24 | 2 | 6 | 16 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.2 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md`,… |
| 383.3.e.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.3.e.2.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4 | — | 19 | 1 | 11 | 7 | `docs/tasks/task-137-a-player-et-your-second-card.md`, `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 383.4.a | Play Effects | 250 | 28 | 183 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.4.a.1 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.a.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.4.a.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.a.4 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`, `docs/tasks/task-04-effets-et-triggers.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.b | Targeting Effects | 8 | 1 | 3 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.b.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.b.2 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.b.3 | — | 25 | 2 | 17 | 6 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.b.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.c | Conquer Effects | 43 | 1 | 18 | 24 | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md`,… |
| 383.4.c.1 | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`,… |
| 383.4.c.2 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`,… |
| 383.4.c.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.c.2.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.c.2.c | — | 11 | 0 | 6 | 5 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.c.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.d | Hold Effects | 26 | 3 | 13 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.d.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.d.2 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`,… |
| 383.4.d.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.d.2.b | — | 9 | 1 | 5 | 3 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.d.2.c | — | 11 | 1 | 7 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.d.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.e | Attack Triggers | 27 | 2 | 12 | 13 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 383.4.e.1 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.e.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.e.2.a | — | 13 | 1 | 7 | 5 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 383.4.e.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.e.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.f | Defend Triggers | 11 | 1 | 6 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.f.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.f.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.f.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.f.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.f.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 383.4.g | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 383.4.g.1 | — | 26 | 3 | 19 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`,… |
| 384.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 384.2 | Triggered Abilities | 2 | 0 | 1 | 1 | `docs/tasks/task-90-le-declencheur-retarde.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 385.1 | Triggered Abilities | 5 | 0 | 3 | 2 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 385.2 | Triggered Abilities | 27 | 2 | 18 | 7 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 387 | Reflexive Triggers | 14 | 1 | 8 | 5 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 387.1 | Reflexive Triggers | 76 | 2 | 46 | 28 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 387.1.a | — | 5 | 0 | 2 | 3 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `docs/rules-diff-2026-10-09.md`,… |
| 387.1.b | — | 43 | 5 | 26 | 12 | `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`,… |
| 387.2 | Reflexive Triggers | 27 | 4 | 18 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`,… |
| 387.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 388 | Reflexive Triggers | 2 | 0 | 0 | 2 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md` |
| 388.1 | — | 97 | 11 | 61 | 25 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 388.2 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`,… |
| 389 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 390 | Delayed Abilities | 61 | 2 | 50 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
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
| 394 | Linked Abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 394.1 | Component Abilities | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 395 | — | 3 | 0 | 2 | 1 | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md`, `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md`,… |
| 396 | Linked Abilities | 2 | 0 | 0 | 2 | `docs/tasks/task-62-alleger-le-contexte-auto-charge.md`, `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` |
| 397 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php` |
| 398 | — | 10 | 0 | 3 | 7 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 399 | — | 32 | 0 | 26 | 6 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-29-capacites-activees.md`,… |
| 400 | Abilities | 41 | 3 | 29 | 9 | `docs/adr/0013-chain-items-source.md`, `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php` |
| 400.1 | — | 4 | 1 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-90-le-declencheur-retarde.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 400.2 | — | 10 | 0 | 8 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 401 | — | 14 | 0 | 8 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `.agent/mesures.md` |
| 401.1 | — | 60 | 10 | 48 | 2 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 401.2 | — | 15 | 0 | 12 | 3 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 402 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/ActivationDiscount.php`,… |
| 402.1 | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md` |
| 402.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.2 | — | 43 | 2 | 30 | 11 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`, `docs/tasks/task-58-les-choix-de-letape-2.md` |
| 402.3 | — | 149 | 17 | 82 | 50 | `docs/tasks/task-44-activer-dans-le-score.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 402.4 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 402.4.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403 | — | 24 | 1 | 18 | 5 | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`,… |
| 403.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 403.1.a | Activated Abilities | 33 | 0 | 28 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 403.1.b | Triggered Abilities | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 403.1.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403.2 | — | 16 | 0 | 8 | 8 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-42-couts-additionnels.md` |
| 403.3 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-29-capacites-activees.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-41-empower.md` |
| 404 | — | 26 | 2 | 18 | 6 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 404.1 | — | 12 | 2 | 10 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Api/GameSessionEmpowerTest.php`,… |
| 404.2 | — | 14 | 0 | 11 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 404.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 405 | — | 4 | 1 | 1 | 2 | `docs/tasks/task-70-stun.md`, `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 405.1 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php`,… |
| 405.2 | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 406 | — | 16 | 0 | 10 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 406.1 | — | 3 | 1 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 406.2 | — | 14 | 8 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 406.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 406.4 | — | 27 | 4 | 21 | 2 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 406.5 | — | 23 | 5 | 18 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEmpowerTest.php`, `tests/Api/GameSessionEquipTest.php` |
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
| 411.1 | Game Actions | 454 | 70 | 300 | 84 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 411.2 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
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
| 414.1 | Exhausting | 70 | 11 | 50 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 414.1.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 414.1.b | — | 16 | 2 | 12 | 2 | `src/Plugin/Riftbound/Game/Play/ActivationExhaust.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/rules-diff-2026-10-09.md` |
| 414.1.c | — | 24 | 6 | 14 | 4 | `src/Plugin/Riftbound/Game/Action/Exhaust.php`, `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md`,… |
| 414.2 | "Exhausted" | 28 | 4 | 15 | 9 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 414.3 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 414.3.a | — | 22 | 2 | 14 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Action/Exhaust.php`,… |
| 414.4 | — | 81 | 13 | 58 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 414.5 | — | 11 | 2 | 9 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 415 | Ready | 77 | 13 | 34 | 30 | `docs/tasks/task-60-emetteurs-de-phase.md`,… |
| 415.1 | Readying | 60 | 12 | 39 | 9 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 415.1.a | — | 18 | 2 | 11 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php` |
| 415.1.b | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`,… |
| 415.1.c | — | 21 | 3 | 14 | 4 | `src/Plugin/Riftbound/Game/Action/Ready.php`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 415.2 | "Ready" | 22 | 3 | 16 | 3 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/rules-diff-2026-10-09.md`,… |
| 415.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 415.3.a | — | 52 | 6 | 32 | 14 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/Ready.php`, `docs/tasks/task-60-emetteurs-de-phase.md` |
| 415.3.b | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 416 | Recycle | 96 | 23 | 52 | 21 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 416.1 | Recycling | 82 | 22 | 57 | 3 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 416.1.a | Main Deck | 12 | 4 | 4 | 4 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 416.1.b | Runes | 90 | 9 | 66 | 15 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 416.1.c | — | 52 | 9 | 32 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 416.2 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 416.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 416.3 | — | 126 | 25 | 77 | 24 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php`,… |
| 416.4 | — | 13 | 4 | 7 | 2 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 416.5 | — | 72 | 6 | 44 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 416.5.a | — | 51 | 13 | 26 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 416.6 | — | 154 | 23 | 107 | 24 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/ActivationRecycle.php`,… |
| 417 | Deal | 50 | 11 | 32 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDamageSourceTest.php`,… |
| 417.1 | — | 20 | 4 | 9 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 417.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 417.1.b | — | 39 | 3 | 30 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 417.1.c | Damage | 16 | 1 | 12 | 3 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 417.1.d | Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.1.e | Valid Damage | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 417.1.e.1 | — | 19 | 4 | 13 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md`,… |
| 417.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 417.3 | Dealing Damage | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 417.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.4 | Dealing | 16 | 0 | 5 | 11 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 417.5 | Bonus Damage | 4 | 0 | 1 | 3 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 417.6 | Deal | 20 | 2 | 14 | 4 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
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
| 418 | Heal | 11 | 3 | 6 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php`,… |
| 418.1 | Damage | 24 | 6 | 16 | 2 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 418.1.a | — | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 418.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 418.3 | Healing | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 418.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 419 | Play | 6 | 1 | 4 | 1 | `docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md`,… |
| 419.1 | — | 21 | 1 | 12 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 419.1.a | — | 395 | 44 | 283 | 68 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 419.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 419.2.a | — | 6 | 0 | 2 | 4 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 419.3 | — | 409 | 30 | 272 | 107 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 419.3.a | — | 19 | 0 | 16 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-88-play-en-resolution.md`, `docs/rules-diff-2026-10-09.md` |
| 419.3.b | — | 54 | 3 | 39 | 12 | `docs/tasks/task-124-la-pile-de-continuations.md`, `src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php`,… |
| 419.3.c | — | 95 | 10 | 73 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md`,… |
| 419.4 | — | 8 | 1 | 3 | 4 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 419.4.a | — | 106 | 10 | 65 | 31 | `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 419.4.a.1 | — | 17 | 3 | 14 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 419.4.b | — | 59 | 6 | 33 | 20 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 420 | Move | 22 | 4 | 10 | 8 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 420.1 | Moving | 154 | 24 | 93 | 37 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 420.2 | Moving | 3 | 0 | 2 | 1 | `docs/tasks/task-73-move-vers-une-location-choisie.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 420.2.a | — | 33 | 1 | 17 | 15 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 420.2.b | — | 4 | 0 | 3 | 1 | `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-73-move-vers-une-location-choisie.md` |
| 420.3 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 420.3.a | — | 11 | 0 | 8 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 420.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 421 | Hide | 57 | 10 | 37 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md`,… |
| 421.1 | Hiding | 24 | 4 | 16 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php`, `docs/tasks/task-134-cacher-une-carte.md` |
| 421.2 | Hiding | 15 | 0 | 14 | 1 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php` |
| 421.2.a | — | 48 | 8 | 29 | 11 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php` |
| 421.3 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`,… |
| 421.4 | — | 42 | 3 | 27 | 12 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 422 | Discard | 66 | 10 | 40 | 16 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 422.1 | Discarding | 101 | 20 | 71 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 422.1.a | — | 475 | 53 | 306 | 116 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`,… |
| 422.1.b | — | 38 | 6 | 26 | 6 | `src/Plugin/Riftbound/Game/Action/Discard.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 422.2 | Discarding | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 422.2.a | — | 10 | 0 | 4 | 6 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Action/Discard.php`,… |
| 422.3 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php`,… |
| 422.4 | — | 53 | 5 | 40 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 422.5 | — | 92 | 16 | 62 | 14 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 423 | Stun | 49 | 9 | 30 | 10 | `src/Plugin/Riftbound/Game/Action/Stun.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/adr/0045-schema-1-33-stunned.md` |
| 423.1 | Stunning | 50 | 10 | 32 | 8 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `tests/Plugin/Riftbound/Game/Action/StunTest.php` |
| 423.1.a | Stunned | 87 | 8 | 67 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 423.1.a.1 | — | 44 | 7 | 31 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php` |
| 423.1.a.2 | Stunned Units | 38 | 4 | 29 | 5 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-70-stun.md` |
| 423.1.b | — | 28 | 3 | 16 | 9 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 423.1.c | — | 30 | 4 | 23 | 3 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-70-stun.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 423.2 | Stunning | 4 | 0 | 3 | 1 | `docs/tasks/task-70-stun.md`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 423.2.a | — | 14 | 1 | 12 | 1 | `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php`, `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` |
| 424 | Reveal | 101 | 9 | 70 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 424.1 | Revealing | 121 | 15 | 76 | 30 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 424.1.a | Revealed | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 424.1.a.1 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 424.1.a.2 | — | 83 | 9 | 59 | 15 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 424.1.a.3 | — | 9 | 0 | 7 | 2 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md`, `docs/rules-diff-2026-10-09.md` |
| 424.1.b | — | 20 | 1 | 11 | 8 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/tasks/task-97-choisir-un-joueur.md`, `docs/tasks/task-99-reveler-une-main-un-regard.md` |
| 424.2 | Revealing | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 424.2.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`,… |
| 424.2.b | — | 5 | 2 | 1 | 2 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 424.3 | — | 19 | 4 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 424.3.a | — | 98 | 6 | 75 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 424.3.a.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 424.4 | Game Effects | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 424.4.a | — | 58 | 4 | 47 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 425 | Counter | 58 | 5 | 29 | 24 | `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 425.1 | Countering | 52 | 5 | 32 | 15 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md`,… |
| 425.1.a | — | 31 | 7 | 16 | 8 | `tests/Api/GameSessionCounterTest.php`, `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `src/Plugin/Riftbound/Game/Action/Counter.php` |
| 425.1.a.1 | — | 35 | 5 | 23 | 7 | `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 425.1.b | — | 17 | 2 | 12 | 3 | `docs/tasks/task-72-counter-reveal-gain-point.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 425.1.c | Countering | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-72-counter-reveal-gain-point.md` |
| 425.1.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 425.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 425.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 425.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 426 | Buff | 55 | 9 | 35 | 11 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 426.1 | Buffing | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/TargetState.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`,… |
| 426.1.a | — | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.1.b | — | 17 | 2 | 12 | 3 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 426.1.b.1 | — | 28 | 1 | 21 | 6 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 426.1.b.2 | — | 41 | 3 | 23 | 15 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 426.1.c | — | 36 | 4 | 19 | 13 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 426.2 | Buffing | 5 | 0 | 4 | 1 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 426.2.a | — | 18 | 1 | 16 | 1 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `docs/adr/0022-schema-1-17-buffed.md` |
| 426.3 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 427 | Banish | 80 | 13 | 43 | 24 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 427.1 | Banishing | 96 | 14 | 60 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceBanishmentOriginTest.php`,… |
| 427.2 | — | 31 | 5 | 21 | 5 | `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 427.2.a | — | 20 | 3 | 14 | 3 | `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 427.2.b | — | 11 | 1 | 9 | 1 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-94-banish-puis-rejouer.md` |
| 427.3 | — | 74 | 9 | 53 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 427.3.a | — | 16 | 3 | 9 | 4 | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md`,… |
| 427.4 | Banishing | 6 | 0 | 4 | 2 | `docs/tasks/task-94-banish-puis-rejouer.md`, `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md`, `docs/rules-diff-2026-10-09.md` |
| 427.4.a | — | 19 | 0 | 18 | 1 | `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 427.5 | — | 19 | 1 | 12 | 6 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 428 | Kill | 83 | 32 | 29 | 22 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 428.1 | Killing | 10 | 3 | 5 | 2 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 428.1.a | — | 53 | 6 | 41 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/MalzaharKillCostTest.php`, `src/Plugin/Riftbound/Game/Action/Kill.php`,… |
| 428.1.a.1 | Active Kill | 47 | 4 | 34 | 9 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php` |
| 428.1.a.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.1.a.1.b | — | 18 | 2 | 13 | 3 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 428.1.a.2 | Passive Kill | 8 | 0 | 5 | 3 | `docs/tasks/task-16-cibler-355-8.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-120-le-replacement-would-die-instead.md` |
| 428.2 | — | 38 | 15 | 20 | 3 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 428.2.a | — | 15 | 1 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 428.2.b | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 428.3 | Killing | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 428.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 428.4 | Killing | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 428.5 | Killing | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 428.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.c.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 428.5.d | Abilities | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md` |
| 428.6 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/rules-diff-2026-10-09.md`,… |
| 429 | Add | 24 | 3 | 12 | 9 | `docs/tasks/task-51-add-resource.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 429.1 | Adding | 107 | 17 | 70 | 20 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 429.2 | — | 229 | 19 | 128 | 82 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 429.2.a | Priority | 51 | 8 | 34 | 9 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 429.2.b | — | 11 | 0 | 7 | 4 | `docs/tasks/task-03-process-of-play-et-couts.md`, `docs/tasks/task-51-add-resource.md`, `tests/Api/GameSessionPlayCardTest.php` |
| 429.3 | — | 43 | 0 | 31 | 12 | `docs/tasks/task-178-les-retours-du-test-en-live.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 429.3.a | — | 6 | 1 | 3 | 2 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 429.4 | Adding | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 429.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5 | — | 21 | 3 | 16 | 2 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 430 | Channel | 39 | 7 | 23 | 9 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 430.1 | Channeling | 52 | 7 | 33 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.2 | — | 51 | 10 | 30 | 11 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.2.a | — | 18 | 3 | 13 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 430.3 | — | 28 | 3 | 19 | 6 | `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.4 | Channeling | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 430.4.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json`,… |
| 430.4.b | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/Channel.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 430.5 | — | 27 | 5 | 18 | 4 | `src/Plugin/Riftbound/Game/Effect/ShortfallInstruction.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 431 | Burn Out | 28 | 6 | 19 | 3 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 431.1 | Burning Out | 8 | 4 | 4 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 431.1.a | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.1.b | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.1.c | — | 27 | 3 | 18 | 6 | `src/Plugin/Riftbound/Game/Effect/PoolSelection.php`,… |
| 431.1.c.1 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 431.2 | — | 33 | 5 | 22 | 6 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php` |
| 431.2.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php`,… |
| 431.2.b | — | 25 | 4 | 14 | 7 | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Action/Burn.php`,… |
| 431.2.c | — | 30 | 5 | 21 | 4 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/Burn.php`,… |
| 431.2.d | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-79-burn.md` |
| 431.3 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` |
| 431.3.a | — | 14 | 3 | 11 | 0 | `tests/Plugin/Riftbound/Game/Action/BurnTest.php`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 431.3.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 431.3.c | — | 7 | 0 | 5 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-63-weaponmaster.md` |
| 431.3.c.1 | — | 25 | 0 | 20 | 5 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/BurnOut.php` |
| 431.4 | Burning Out | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 431.4.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 431.5 | Burning Out | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 432 | Double | 30 | 2 | 16 | 12 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 432.1 | Doubling | 62 | 11 | 40 | 11 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 432.1.a | — | 38 | 1 | 17 | 20 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 432.2 | Doubling | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`,… |
| 432.2.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 433 | Swap | 22 | 3 | 8 | 11 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 433.1 | Swapping | 6 | 4 | 1 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 433.1.a | Swapping | 6 | 1 | 3 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 433.1.b | — | 10 | 2 | 6 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 433.1.c | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 433.2 | Swapping | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 433.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 434 | Attach | 60 | 13 | 33 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 434.1 | Attaching | 11 | 5 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 434.1.a | Attaching | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php`,… |
| 434.1.a.1 | — | 17 | 1 | 12 | 4 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md`,… |
| 434.1.b | — | 25 | 2 | 15 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 434.1.b.1 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-11-ux-plateau-v1.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 434.1.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 434.1.d | — | 15 | 0 | 11 | 4 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 434.1.e | Attaching | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 434.1.f | Attaching | 24 | 2 | 11 | 11 | `docs/tasks/task-63-weaponmaster.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 434.1.g | Attaching | 24 | 2 | 15 | 7 | `src/Plugin/Riftbound/Game/Action/Attach.php`,… |
| 434.1.h | — | 8 | 1 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `docs/rules-diff-2026-10-09.md` |
| 434.2 | Attaching | 6 | 1 | 4 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Action/Attach.php` |
| 434.2.a | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.3 | Attaching | 9 | 1 | 4 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 434.4 | — | 19 | 2 | 15 | 2 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Service/GameSetup/EffectTextPassive.php`, `tests/Api/GameSessionEquipTest.php` |
| 434.4.a | — | 13 | 1 | 8 | 4 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.5 | Attaching | 7 | 1 | 6 | 0 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/rules-diff-2026-10-09.md` |
| 435 | Detach | 33 | 8 | 12 | 13 | `tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php`,… |
| 435.1 | Detaching | 8 | 5 | 3 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 435.1.a | Detaching | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.1.a.1 | — | 9 | 0 | 7 | 2 | `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 435.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.1.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 435.1.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.1.e | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.2 | Detaching | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.2.a | Players | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 435.3 | Detaching | 8 | 1 | 4 | 3 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 435.4 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 435.4.a | — | 7 | 0 | 4 | 3 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 435.4.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 436 | Predict | 30 | 6 | 9 | 15 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 436.1 | Predicting | 237 | 42 | 161 | 34 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 436.1.a | — | 81 | 9 | 51 | 21 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php`,… |
| 436.2 | Predicting | 8 | 1 | 5 | 2 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 436.2.a | Players | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 436.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 436.3.a | — | 23 | 2 | 19 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 436.4 | — | 6 | 0 | 5 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 436.4.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 437 | Prevent | 33 | 7 | 15 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php`,… |
| 437.1 | Preventing | 5 | 2 | 2 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 437.1.a | Prevent | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 437.1.a.1 | Prevent | 13 | 0 | 10 | 3 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 437.1.b | Prevent | 17 | 0 | 13 | 4 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.1.b.1 | Prevent | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/adr/0093-schema-1-62-le-prevent-value.md`, `docs/rules-diff-2026-10-09.md` |
| 437.1.b.1.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php` |
| 437.1.b.1.b | — | 26 | 4 | 17 | 5 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php`,… |
| 437.1.b.2 | Prevent | 9 | 1 | 7 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.2 | — | 10 | 2 | 5 | 3 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php`,… |
| 437.2.a | — | 4 | 1 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.3 | — | 19 | 3 | 16 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 437.3.a | — | 10 | 2 | 8 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/.agent/database.md` |
| 437.3.b | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php` |
| 437.3.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.4 | — | 19 | 1 | 14 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 437.5 | — | 10 | 1 | 9 | 0 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 437.5.a | — | 12 | 1 | 8 | 3 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 437.5.b | — | 7 | 1 | 4 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 437.6 | Prevent | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.6.a | Players | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.7 | Prevent | 17 | 1 | 11 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 438 | Replace | 19 | 3 | 7 | 9 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.1 | Replacing | 8 | 2 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`,… |
| 438.1.a | — | 19 | 5 | 11 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.2 | Replacing | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 438.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 438.3 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 438.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 438.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 438.3.b.1 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php` |
| 438.4 | Replacing | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.5 | — | 9 | 1 | 5 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.5.a | — | 13 | 1 | 10 | 2 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.6 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.6.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 438.7 | — | 9 | 1 | 6 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 438.7.a | Swapping Back | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7.b | — | 19 | 2 | 14 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Action/Replace.php`,… |
| 438.7.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7.c | — | 11 | 2 | 6 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Action/Replace.php`,… |
| 439 | Create | 45 | 8 | 25 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 439.1 | Creating | 24 | 5 | 19 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Ast/Index/NodeEffect.php` |
| 439.2 | — | 88 | 11 | 71 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/DeclaredTokenCharacteristicsTest.php`,… |
| 439.2.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 439.2.b | — | 16 | 1 | 11 | 4 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php` |
| 439.2.b.1 | — | 52 | 5 | 35 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 439.2.b.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-96-la-destination-dun-token.md` |
| 439.2.c | — | 31 | 3 | 17 | 11 | `docs/tasks/task-96-la-destination-dun-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 439.3 | — | 13 | 1 | 10 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`,… |
| 439.3.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 439.4 | — | 13 | 0 | 7 | 6 | `docs/tasks/task-97-choisir-un-joueur.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 439.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 439.6 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 439.6.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 440 | Burn | 50 | 7 | 29 | 14 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/CLAUDE_CODE_HANDOFF.md` |
| 440.1 | Burning | 59 | 7 | 38 | 14 | `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php`, `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 440.1.a | — | 20 | 3 | 11 | 6 | `docs/tasks/task-79-burn.md`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 440.2 | — | 25 | 1 | 19 | 5 | `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php`, `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`,… |
| 440.2.a | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php` |
| 440.3 | Burning | 3 | 0 | 2 | 1 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 440.3.a | — | 13 | 0 | 10 | 3 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-79-burn.md` |
| 440.4 | — | 40 | 2 | 25 | 13 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 441 | Empower | 51 | 6 | 29 | 16 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `docs/adr/0028-schema-1-26-empowered.md` |
| 441.1 | Empowering | 43 | 5 | 24 | 14 | `docs/tasks/task-41-empower.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 441.1.a | Empowered | 76 | 3 | 53 | 20 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-41-empower.md`, `docs/adr/0028-schema-1-26-empowered.md` |
| 441.1.b | — | 31 | 1 | 24 | 6 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 441.1.c | — | 32 | 2 | 21 | 9 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `src/Plugin/Riftbound/Game/Action/Empower.php` |
| 441.1.c.1 | — | 62 | 7 | 47 | 8 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `docs/tasks/task-41-empower.md` |
| 441.2 | “Empowered” | 93 | 9 | 73 | 11 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/adr/0028-schema-1-26-empowered.md`, `docs/tasks/task-41-empower.md` |
| 441.2.a | — | 40 | 8 | 24 | 8 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php` |
| 441.3 | Empowering | 6 | 0 | 3 | 3 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 441.3.a | — | 18 | 1 | 16 | 1 | `src/Plugin/Riftbound/Game/Action/Empower.php`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`,… |
| 442 | Disempower | 49 | 4 | 27 | 18 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 442.1 | Disempowering | 39 | 8 | 19 | 12 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 442.1.a | Disempowering | 11 | 1 | 8 | 2 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 442.1.a.1 | — | 33 | 3 | 20 | 10 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `src/Plugin/Riftbound/Game/Action/Disempower.php`,… |
| 442.2 | Disempowering | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `src/Plugin/Riftbound/Game/Action/Disempower.php` |
| 442.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Disempower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 443 | Skip | 3 | 2 | 1 | 0 | `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 443.1 | Skipping | 14 | 2 | 7 | 5 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 443.1.a | Skip | 4 | 0 | 3 | 1 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`,… |
| 443.1.a.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 443.1.b | Skip | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 443.2 | — | 20 | 3 | 11 | 6 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 443.2.a | — | 14 | 2 | 5 | 7 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 443.4 | Skip | 7 | 0 | 3 | 4 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 444 | Pay | 286 | 22 | 173 | 91 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 444.1 | Paying | 189 | 46 | 127 | 16 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 444.1.a | Pay | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 444.2 | — | 39 | 4 | 25 | 10 | `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md`,… |
| 444.2.a | — | 157 | 9 | 87 | 61 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 444.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 444.2.c | — | 170 | 14 | 113 | 43 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 444.3 | Pay | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 444.3.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 445 | Movement | 14 | 0 | 4 | 10 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 446 | Moving | 5 | 1 | 2 | 2 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 446.1 | — | 136 | 19 | 102 | 15 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 446.2 | — | 8 | 5 | 3 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 446.3 | Moving | 10 | 0 | 6 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 446.3.a | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 446.3.c | Moving | 9 | 2 | 5 | 2 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 447 | Moving | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/MoveZoneShape.php`,… |
| 447.1 | — | 11 | 3 | 5 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 447.2 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 447.2.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/adr/0046-schema-1-34-location-en-resolution.md`,… |
| 447.2.b | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/rules-diff-2026-10-09.md` |
| 447.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 448 | — | 5 | 0 | 2 | 3 | `docs/adr/0046-schema-1-34-location-en-resolution.md`, `docs/tasks/task-128-les-plateaux-pre-montes-perimes.md`,… |
| 449 | Spells | 51 | 3 | 32 | 16 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 449.1 | — | 271 | 37 | 171 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 449.2 | Units | 10 | 0 | 7 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-73-move-vers-une-location-choisie.md`,… |
| 450 | — | 47 | 4 | 32 | 11 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 451 | Units | 18 | 1 | 10 | 7 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 452 | Units | 17 | 0 | 9 | 8 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 453 | — | 109 | 13 | 72 | 24 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-37-move-completed.md` |
| 454 | — | 47 | 8 | 29 | 10 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php`,… |
| 455 | — | 63 | 21 | 22 | 20 | `src/Plugin/Riftbound/Game/Action/Recall.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 456 | Recalls | 32 | 6 | 22 | 4 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 456.1 | — | 10 | 3 | 5 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 456.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Recall.php` |
| 456.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 457 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 457.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 458 | — | 38 | 3 | 26 | 9 | `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Action/Recall.php`,… |
| 458.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 459 | Combat | 16 | 0 | 3 | 13 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 460 | — | 8 | 2 | 3 | 3 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 460.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 461 | Combat | 21 | 2 | 16 | 3 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `src/Plugin/Riftbound/Game/Battlefield.php`,… |
| 461.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 461.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 461.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 462 | Combat | 13 | 0 | 6 | 7 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 462.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 462.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 462.2.b | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 463 | The Steps of Combat | 20 | 1 | 16 | 3 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 464 | Step 1: The Combat Showdown Step | 20 | 2 | 12 | 6 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 464.1 | Combat | 26 | 6 | 8 | 12 | `docs/tasks/task-60-emetteurs-de-phase.md`, `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 464.2 | — | 8 | 2 | 5 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 464.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 464.2.b | — | 3 | 0 | 2 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 464.2.c | — | 84 | 9 | 56 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 464.2.c.1 | — | 52 | 7 | 33 | 12 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 464.2.c.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 464.2.c.2 | — | 11 | 3 | 5 | 3 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 464.2.c.3 | — | 92 | 10 | 60 | 22 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 464.2.c.3.a | — | 28 | 1 | 17 | 10 | `docs/tasks/task-40-emetteurs-de-combat.md`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 464.2.d | — | 11 | 1 | 6 | 4 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 464.2.e | — | 2 | 0 | 1 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 464.2.f | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 465 | Step 2: The Combat Damage Step | 22 | 3 | 12 | 7 | `src/Plugin/Riftbound/Game/Combat/CombatStep.php`, `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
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
| 466.1 | — | 41 | 3 | 22 | 16 | `docs/tasks/task-124-la-pile-de-continuations.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 466.1.a | — | 4 | 1 | 2 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 466.1.a.1 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-120-le-replacement-would-die-instead.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 466.1.a.2 | — | 36 | 3 | 31 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php`,… |
| 466.2 | — | 12 | 0 | 10 | 2 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/rules-diff-2026-10-09.md` |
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
| 467 | Scoring | 13 | 2 | 5 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 468 | Scoring | 22 | 1 | 14 | 7 | `src/Plugin/Riftbound/Game/Layers/PassivePermission.php`, `docs/PROJECT_GUIDELINES.md`,… |
| 468.1 | — | 27 | 4 | 15 | 8 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`,… |
| 469 | — | 29 | 3 | 15 | 11 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 469.1 | Conquer | 142 | 10 | 96 | 36 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 469.2 | Hold | 76 | 6 | 55 | 15 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 470 | — | 59 | 14 | 35 | 10 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 471 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 471.1 | — | 34 | 4 | 21 | 9 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 471.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 471.1.a.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 471.1.b | — | 26 | 1 | 17 | 8 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 471.1.b.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 471.2 | — | 17 | 1 | 9 | 7 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 471.2.a | Conquer abilities | 2 | 0 | 1 | 1 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 471.2.b | Hold abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 471.2.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 472 | — | 46 | 7 | 29 | 10 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 473 | Layers | 70 | 0 | 59 | 11 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 474 | — | 1 | 0 | 1 | 0 | `docs/PROJECT_GUIDELINES.md` |
| 475 | — | 6 | 0 | 5 | 1 | `docs/PROJECT_GUIDELINES.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 476 | — | 193 | 4 | 133 | 56 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/RecordingCharacteristics.php`,… |
| 476.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 476.2 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 476.3 | — | 23 | 3 | 15 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/MightyNonRecruitAndSpentBuffsTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 477 | — | 79 | 5 | 64 | 10 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 477.1 | — | 53 | 1 | 34 | 18 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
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
| 478.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 478.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 478.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 478.1.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 479 | — | 49 | 0 | 25 | 24 | `docs/tasks/task-43-static.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 479.2 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 480 | — | 84 | 0 | 68 | 16 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/adr/0021-schema-1-16-activeeffects.md` |
| 480.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.1.a | Timestamps | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 480.1.b | Timestamps | 3 | 0 | 3 | 0 | `docs/adr/0021-schema-1-16-activeeffects.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 480.1.c | Timestamps | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 480.2 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 480.3 | — | 22 | 0 | 20 | 2 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php` |
| 481 | Modes of Play | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/PROJECT_GUIDELINES.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md` |
| 483 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `src/Plugin/Riftbound/Game/GameMode.php` |
| 483.1 | Number of Players | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 483.2.a | — | 11 | 0 | 5 | 6 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 483.3 | Victory Score | 10 | 0 | 5 | 5 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 483.7 | First Turn Process | 10 | 1 | 7 | 2 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 485 | — | 28 | 1 | 21 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 485.1 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 485.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 485.3 | Victory Score | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/GameMode.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.4 | Battlefield Count | 33 | 2 | 25 | 6 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 485.4.a | — | 24 | 4 | 20 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php`, `docs/getdesign.md` |
| 485.5 | Setup | 41 | 3 | 38 | 0 | `docs/getdesign.md`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php` |
| 485.6 | Format | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 485.7 | First Turn Process | 85 | 2 | 71 | 12 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` |
| 486 | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 486.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 486.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 486.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 486.5 | Setup | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 486.6.a.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 487.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 487.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.3 | Victory Score | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/boardgame.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.4 | Battlefield Count | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.4.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.5 | Setup | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.6 | Format | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 487.7 | First Turn Process | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 488.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.3 | Victory Score | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/boardgame.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.4 | Battlefield Count | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.4.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.5 | Setup | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.6 | Format | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 488.7 | First Turn Process | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 489.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.4 | Battlefield Count | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.4.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.5 | Setup | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.6 | Format | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 489.6.a.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.7 | First Turn Process | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 489.8 | Unique Rules | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.c | Control | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.f | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.g | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.g.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.8.i | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 649 | Conceding | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 651.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 651.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 651.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 651.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.1 | Banish | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.2.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.4 | Counter | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 652.5.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 700 | Additional Rules | 1 | 0 | 0 | 1 | `docs/tasks/task-98-la-charge-utile-dun-fait.md` |
| 701 | Buffs | 15 | 0 | 4 | 11 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 702 | Buffs | 6 | 0 | 4 | 2 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 702.1 | Buffs | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 702.2 | Buffs | 9 | 0 | 5 | 4 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.2.a | — | 14 | 3 | 7 | 4 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 702.2.b | Spending | 192 | 34 | 122 | 36 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpendBuffAdditionalCostTest.php`,… |
| 702.2.b.1 | — | 71 | 10 | 49 | 12 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 702.2.b.2 | — | 36 | 7 | 20 | 9 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.3 | — | 80 | 8 | 54 | 18 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 702.3.a | — | 9 | 0 | 6 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 703 | — | 43 | 4 | 28 | 11 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 704 | Buffs | 62 | 5 | 34 | 23 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 704.1 | Buffs | 13 | 0 | 10 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 705 | — | 48 | 4 | 34 | 10 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-26-spend-buff.md` |
| 705.1 | Champions | 10 | 0 | 5 | 5 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 706 | Mighty | 8 | 3 | 4 | 1 | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 707 | Mighty | 21 | 1 | 12 | 8 | `src/Plugin/Riftbound/Game/Effect/Condition/SubjectIsMighty.php`,… |
| 708 | — | 83 | 13 | 54 | 16 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/MightBoundShape.php`,… |
| 709 | — | 106 | 6 | 67 | 33 | `docs/tasks/task-25-became-mighty.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 710 | — | 100 | 10 | 70 | 20 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 711 | — | 66 | 4 | 46 | 16 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 712 | Bonus Damage | 22 | 0 | 11 | 11 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 713 | Bonus Damage | 61 | 4 | 45 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`,… |
| 714 | — | 15 | 3 | 9 | 3 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`, `tests/Plugin/Riftbound/Game/Damage/BonusDamageTest.php`,… |
| 714.1 | — | 17 | 4 | 9 | 4 | `src/Plugin/Riftbound/Game/Damage/BonusDamageModifier.php`,… |
| 714.2 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`,… |
| 715 | — | 16 | 0 | 9 | 7 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.1 | — | 11 | 1 | 8 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 715.2 | — | 15 | 2 | 9 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.3 | — | 17 | 0 | 11 | 6 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 715.4 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.4.a | — | 5 | 0 | 1 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 716 | Attachment | 17 | 0 | 14 | 3 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 718 | Attached | 49 | 3 | 38 | 8 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 718.1 | — | 30 | 6 | 19 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 718.2 | — | 9 | 0 | 3 | 6 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 718.3 | — | 91 | 10 | 58 | 23 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 718.4 | — | 17 | 3 | 11 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php`,… |
| 718.5 | Attached | 6 | 0 | 3 | 3 | `docs/tasks/task-130-le-controle-qui-change.md`,… |
| 718.5.a | Attached | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `tests/Api/GameSessionBattlefieldsTest.php` |
| 718.5.b | Attached | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 718.5.c | Attached | 19 | 1 | 14 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 718.5.d | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 718.5.e | Attached | 37 | 2 | 23 | 12 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 718.5.f | — | 17 | 1 | 12 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 718.5.g | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 719 | — | 31 | 1 | 19 | 11 | `docs/tasks/task-113-le-tag-dune-population-de-passive.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 719.1 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.2 | — | 5 | 0 | 5 | 0 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 719.3 | — | 53 | 3 | 40 | 10 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Api/GameSessionBattlefieldsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 719.3.a | — | 33 | 1 | 18 | 14 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 719.4 | — | 10 | 2 | 7 | 1 | `tests/Api/GameSessionBattlefieldsTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 719.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 719.5 | — | 57 | 2 | 41 | 14 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.5.a | — | 5 | 0 | 2 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 720 | Inactive | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`, `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 721 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 721.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 721.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 722 | Inactive | 1 | 0 | 0 | 1 | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` |
| 722.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 722.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 725 | Inactive | 1 | 0 | 0 | 1 | `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 725.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 725.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 725.3 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 725.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 726 | Dependent Keywords | 1 | 0 | 0 | 1 | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` |
| 727 | Keywords | 3 | 0 | 0 | 3 | `docs/tasks/task-101-les-nombres-derives.md`,… |
| 727.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 727.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.a.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-98-la-charge-utile-dun-fait.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.b.2 | — | 8 | 0 | 3 | 5 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 727.1.b.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 727.1.c.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 728 | XP | 6 | 2 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json`,… |
| 729 | XP | 29 | 5 | 18 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 729.1 | — | 16 | 1 | 14 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 729.1.a | XP | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 729.2 | — | 15 | 1 | 7 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 730 | XP | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 730.1 | — | 57 | 11 | 34 | 12 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Player.php` |
| 730.2 | — | 105 | 11 | 76 | 18 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 731 | XP | 24 | 0 | 19 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 731.1 | XP | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 733 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php`,… |
| 734 | Additional Turns | 3 | 2 | 1 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json`,… |
| 735 | — | 36 | 8 | 22 | 6 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 736 | — | 13 | 2 | 10 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0084-schema-1-61-la-file-des-tours.md`,… |
| 737 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 738 | — | 47 | 3 | 35 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 740 | — | 15 | 0 | 11 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `.agent/mesures.md` |
| 740.1 | — | 13 | 1 | 11 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 740.1.a | — | 495 | 67 | 371 | 57 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 740.1.b | — | 4 | 0 | 2 | 2 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 740.2 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md`,… |
| 740.2.a | — | 176 | 21 | 108 | 47 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 740.2.b | — | 14 | 2 | 10 | 2 | `src/Plugin/Riftbound/Game/Trigger/TriggerDesignation.php`,… |
| 740.2.c | — | 15 | 2 | 11 | 2 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`,… |
| 740.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 740.3.a | — | 26 | 2 | 19 | 5 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 740.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 740.4.a | Costs within instructions | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 740.4.a.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 740.4.a.2 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 740.4.a.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 741 | Counters | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 742 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 745 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-97-choisir-un-joueur.md` |
| 745.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 745.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 745.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 745.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 749 | Counters | 2 | 0 | 1 | 1 | `docs/adr/0025-schema-1-23-stage-de-la-suspension.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 750 | Making New Choices | 5 | 0 | 3 | 2 | `docs/getdesign.md`, `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-13-ux-combat-showdown-v15.md` |
| 751 | — | 32 | 9 | 18 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 752.1 | — | 45 | 5 | 26 | 14 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 752.2 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 753 | — | 29 | 7 | 15 | 7 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.1 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.2 | — | 15 | 2 | 9 | 4 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 754 | — | 12 | 0 | 8 | 4 | `src/Plugin/Riftbound/Game/Effect/NewChoicesInstruction.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 755 | — | 10 | 0 | 7 | 3 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 755.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 756 | Untargetability | 1 | 0 | 0 | 1 | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` |
| 757 | — | 31 | 0 | 23 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 757.1 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 758 | — | 24 | 2 | 17 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 758.1 | — | 30 | 1 | 16 | 13 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 758.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 758.2.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 759 | Naming Cards, Types, and Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 762 | — | 57 | 15 | 37 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 762.1 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 762.2 | — | 12 | 0 | 8 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763 | — | 17 | 5 | 7 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/NamedInResolutionCardsTest.php`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763.1 | — | 26 | 1 | 12 | 13 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 764 | Ignoring Effects | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 800 | Keywords | 7 | 0 | 5 | 2 | `docs/tasks/task-01-vocabulaire-et-contrats.md`, `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`,… |
| 801 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 801.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.2 | Keywords | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3 | Keywords | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.a | — | 7 | 0 | 3 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 801.3.a.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.a.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.a.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 801.3.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 802 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 803 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 805 | Accelerate | 55 | 4 | 27 | 24 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/task-85-l-etat-d-entree.md` |
| 805.1 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 805.1.a | — | 47 | 5 | 34 | 8 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php` |
| 805.1.a.1 | — | 19 | 3 | 9 | 7 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php` |
| 805.1.a.2 | — | 7 | 0 | 3 | 4 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/rules-diff-2026-10-09.md` |
| 805.2 | — | 23 | 5 | 17 | 1 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 805.2.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 805.2.b | — | 4 | 0 | 2 | 2 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 805.3 | — | 10 | 0 | 8 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` |
| 805.4 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php`,… |
| 805.5 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 805.6 | — | 38 | 2 | 25 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-85-l-etat-d-entree.md`,… |
| 805.6.a | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 806 | Action | 14 | 2 | 8 | 4 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 806.1 | — | 21 | 2 | 14 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 806.1.a | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 806.1.b | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c | — | 2 | 0 | 1 | 1 | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.1.c.1 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c.2 | — | 24 | 1 | 18 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 806.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.2 | — | 10 | 0 | 7 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md`,… |
| 806.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.4 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 806.4.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.4.b | — | 4 | 0 | 2 | 2 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 806.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.5.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 806.5.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 807 | Assault | 59 | 6 | 35 | 18 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1 | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1.a | — | 12 | 3 | 9 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 807.1.b | — | 20 | 3 | 15 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 807.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 807.1.b.2 | — | 14 | 1 | 10 | 3 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`,… |
| 807.1.b.3 | — | 46 | 3 | 39 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 807.1.c | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 807.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 807.1.d.1 | — | 33 | 3 | 22 | 8 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.2 | — | 102 | 2 | 81 | 19 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.3 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 808 | Deathknell | 16 | 2 | 6 | 8 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-57-temporary.md`,… |
| 808.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 808.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 808.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 808.1.b.1 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 808.1.c | — | 28 | 2 | 17 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php`,… |
| 808.1.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 808.1.d | — | 28 | 2 | 22 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerAmplifierTest.php`, `src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php`,… |
| 808.1.d.1 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 808.1.d.2 | — | 45 | 3 | 33 | 9 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 808.1.d.3 | — | 152 | 11 | 111 | 30 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 808.2 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SvellsongurTextTwiceTest.php`, `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
| 808.2.a | — | 16 | 0 | 9 | 7 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 808.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 809 | Deflect | 46 | 3 | 31 | 12 | `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php`, `docs/tasks/task-42-couts-additionnels.md`, `tests/Api/GameSessionTargetTest.php` |
| 809.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php`,… |
| 809.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 809.1.b | — | 4 | 0 | 2 | 2 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php`,… |
| 809.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 809.1.b.2 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 809.1.b.3 | — | 25 | 5 | 15 | 5 | `docs/tasks/task-91-deflect-accorde.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.c | — | 135 | 8 | 98 | 29 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCostTest.php`,… |
| 809.1.c.1 | — | 60 | 7 | 38 | 15 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 809.1.d | — | 9 | 0 | 5 | 4 | `docs/tasks/task-91-deflect-accorde.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`,… |
| 809.2 | — | 80 | 2 | 59 | 19 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 809.3 | — | 34 | 0 | 22 | 12 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 810 | Ganking | 52 | 8 | 28 | 16 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 810.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 810.1.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 810.1.b | — | 12 | 0 | 10 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 810.1.c | — | 6 | 2 | 3 | 1 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`,… |
| 810.1.c.1 | — | 38 | 0 | 29 | 9 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.c.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 810.1.c.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 810.2 | — | 82 | 3 | 68 | 11 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 810.3 | — | 17 | 0 | 15 | 2 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 811 | Hidden | 50 | 5 | 23 | 22 | `src/Plugin/Riftbound/Game/Trigger/TriggerOrigin.php`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 811.1 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 811.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 811.1.b | — | 165 | 13 | 131 | 21 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c | — | 17 | 0 | 9 | 8 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`,… |
| 811.1.c.1 | — | 29 | 0 | 24 | 5 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c.2 | — | 16 | 2 | 11 | 3 | `tests/Plugin/Riftbound/Game/Action/HideTest.php`, `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php` |
| 811.1.c.3 | — | 11 | 0 | 5 | 6 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 811.1.d | — | 28 | 0 | 17 | 11 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`,… |
| 811.1.d.1 | — | 37 | 5 | 27 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.1.a | — | 17 | 1 | 12 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.1.d.2 | — | 53 | 3 | 35 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.2.a | — | 18 | 1 | 8 | 9 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.1.d.3 | — | 28 | 2 | 11 | 15 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 811.3 | — | 35 | 1 | 25 | 9 | `docs/tasks/task-134-cacher-une-carte.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 811.4 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 811.5 | — | 50 | 1 | 34 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 811.5.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 811.6 | — | 68 | 3 | 34 | 31 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.6.a | — | 8 | 0 | 6 | 2 | `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 812 | Legion | 22 | 3 | 17 | 2 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1 | — | 16 | 0 | 14 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 812.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 812.1.b.1 | Legion | 40 | 5 | 29 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.b.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-111-legion.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 812.1.c | — | 136 | 21 | 90 | 25 | `docs/tasks/task-111-legion.md`, `tests/Plugin/Riftbound/Service/GameSetup/LegionAndTurnHistoryTest.php`,… |
| 812.2 | — | 12 | 1 | 8 | 3 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 812.3 | Legion | 22 | 1 | 15 | 6 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 813 | Reaction | 18 | 2 | 12 | 4 | `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 813.1 | — | 31 | 3 | 22 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.a | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 813.1.b | Reaction | 18 | 1 | 15 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 813.1.c | Reaction | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.c.1 | — | 52 | 4 | 38 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.c.2 | — | 22 | 1 | 18 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 813.2 | — | 14 | 0 | 9 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.3 | — | 17 | 1 | 14 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 813.3.a | — | 9 | 0 | 6 | 3 | `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-12-ux-chaine-reactions.md`,… |
| 813.4 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 813.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 813.4.b | — | 3 | 0 | 2 | 1 | `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`,… |
| 813.5 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 813.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 813.5.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 813.5.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814 | Shield | 45 | 2 | 25 | 18 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 814.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814.1.b | — | 7 | 0 | 6 | 1 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`,… |
| 814.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814.1.b.2 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`,… |
| 814.1.b.3 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardProfile.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 814.1.c | — | 11 | 1 | 6 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 814.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814.1.d.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 814.2 | — | 31 | 0 | 21 | 10 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 814.3 | — | 4 | 0 | 3 | 1 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 815 | Tank | 41 | 4 | 20 | 17 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 815.1.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 815.1.b | — | 22 | 1 | 15 | 6 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 815.1.c | — | 24 | 1 | 19 | 4 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`,… |
| 815.1.c.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`,… |
| 815.1.c.2 | — | 15 | 1 | 9 | 5 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 815.2 | — | 25 | 1 | 19 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`,… |
| 815.3 | — | 16 | 0 | 11 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 816 | Temporary | 32 | 4 | 15 | 13 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 816.1 | — | 11 | 0 | 4 | 7 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 816.1.a | — | 7 | 0 | 5 | 2 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 816.1.b | — | 66 | 6 | 48 | 12 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Api/GameSessionTemporaryTest.php`, `docs/tasks/task-57-temporary.md` |
| 816.1.c | — | 30 | 2 | 22 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 816.2 | — | 28 | 1 | 21 | 6 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-57-temporary.md`,… |
| 816.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 816.3 | — | 48 | 6 | 34 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 817 | Vision | 17 | 2 | 7 | 8 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 817.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 817.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 817.1.b | — | 12 | 0 | 9 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.1.c | — | 7 | 0 | 3 | 4 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2 | — | 16 | 0 | 9 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 817.2.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 817.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818 | Equip | 21 | 1 | 11 | 9 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1 | Equip | 16 | 2 | 7 | 7 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 818.1.a | Equip | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.1.b | Equip | 35 | 1 | 24 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`,… |
| 818.1.b.1 | Equip’s | 34 | 3 | 24 | 7 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 818.1.b.2 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Ast/Index/ChainLink.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 818.1.c | Equip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.1.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.1.c.2 | Equip | 32 | 2 | 22 | 8 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1.c.3 | Equip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.1.c.4 | Equip | 3 | 0 | 1 | 2 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.1.c.5 | Equip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.2 | — | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 818.2.a | — | 13 | 1 | 10 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 818.3 | Equipped | 28 | 4 | 20 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectIsEquipped.php`,… |
| 818.3.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.3.b | — | 7 | 3 | 3 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php`,… |
| 818.3.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.4 | — | 3 | 0 | 3 | 0 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 818.5 | Equip | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 818.5.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 819 | Quick-Draw | 43 | 3 | 25 | 15 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 819.1 | Quick-Draw | 15 | 2 | 9 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.a | Quick-Draw | 3 | 0 | 2 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 819.1.b | — | 23 | 2 | 14 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.c | Quick-Draw | 20 | 4 | 12 | 4 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 819.1.d | Quick-Draw | 14 | 1 | 9 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 819.2 | — | 13 | 0 | 9 | 4 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 819.3 | Quick-Draw | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 820 | Repeat | 42 | 1 | 26 | 15 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1 | Repeat | 13 | 2 | 7 | 4 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.a | Repeat | 2 | 0 | 1 | 1 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 820.1.b | Repeat | 5 | 1 | 3 | 1 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.c | Repeat | 52 | 6 | 42 | 4 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 820.1.c.1 | — | 26 | 3 | 15 | 8 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 820.1.c.2 | — | 63 | 6 | 42 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 820.1.c.3 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 820.1.d | Repeat | 34 | 5 | 21 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.d.1 | — | 7 | 0 | 2 | 5 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php` |
| 820.1.d.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 820.2 | — | 25 | 2 | 17 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 820.2.a | — | 64 | 6 | 36 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-82-executer-n-fois.md`,… |
| 820.3 | — | 54 | 2 | 30 | 22 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 820.3.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 820.4 | Repeat | 6 | 0 | 1 | 5 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 821 | Weaponmaster | 59 | 5 | 30 | 24 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquipTest.php`,… |
| 821.1 | Weaponmaster | 2 | 0 | 1 | 1 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 821.1.a | Weaponmaster | 2 | 0 | 1 | 1 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 821.1.b | Weaponmaster | 13 | 0 | 7 | 6 | `docs/tasks/task-63-weaponmaster.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 821.1.c | Weaponmaster | 75 | 14 | 54 | 7 | `tests/Api/GameSessionWeaponmasterTest.php`, `tests/Plugin/Riftbound/Game/Play/TargetRequirementTest.php`,… |
| 821.1.c.1 | Weaponmaster | 6 | 1 | 2 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 821.1.c.2 | — | 33 | 3 | 21 | 9 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`,… |
| 821.1.c.3 | — | 10 | 1 | 5 | 4 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`,… |
| 821.1.c.4 | — | 10 | 0 | 6 | 4 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`,… |
| 821.1.c.5 | — | 19 | 3 | 9 | 7 | `docs/tasks/task-63-weaponmaster.md`, `tests/Api/GameSessionWeaponmasterTest.php`,… |
| 821.1.c.6 | — | 21 | 0 | 14 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 821.1.c.7 | — | 8 | 0 | 5 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 821.1.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 821.2 | Weaponmaster | 8 | 0 | 3 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 821.3 | Weaponmaster | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 822 | Ambush | 25 | 2 | 15 | 8 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 822.1 | Ambush | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 822.1.a | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 822.1.b | — | 86 | 7 | 56 | 23 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 822.1.c | — | 9 | 1 | 4 | 4 | `docs/tasks/task-28-ganking-ambush.md`, `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 822.1.d | Ambush | 19 | 0 | 13 | 6 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`,… |
| 822.2 | — | 20 | 0 | 16 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-28-ganking-ambush.md`,… |
| 822.3 | — | 49 | 3 | 33 | 13 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 822.3.a | — | 31 | 3 | 24 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 822.4 | Ambush | 8 | 0 | 7 | 1 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`, `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php` |
| 823 | Hunt | 16 | 4 | 5 | 7 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-28-ganking-ambush.md` |
| 823.1 | Hunt | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 823.1.a | Hunt | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 823.1.b | Hunt | 7 | 1 | 5 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 823.1.c | Hunt | 2 | 0 | 1 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 823.1.c.1 | Hunt | 22 | 2 | 19 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 823.1.c.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 823.1.c.3 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 823.2 | — | 12 | 1 | 7 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 823.3 | Hunt | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 824 | Level | 34 | 1 | 17 | 16 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-111-legion.md`, `docs/tasks/task-91-deflect-accorde.md` |
| 824.1 | Level | 3 | 0 | 2 | 1 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`,… |
| 824.1.a | — | 4 | 0 | 2 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 824.1.b | — | 14 | 0 | 12 | 2 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 824.1.b.1 | — | 77 | 8 | 62 | 7 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 824.1.b.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Game/Layers/LevelGrant.php`,… |
| 824.1.c | — | 80 | 12 | 58 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`,… |
| 824.1.c.1 | — | 24 | 2 | 17 | 5 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 824.1.d | — | 30 | 6 | 18 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`,… |
| 824.2 | Level | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 825 | Unique | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 825.1 | Unique | 2 | 0 | 1 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 825.3 | Unique | 3 | 0 | 2 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.3.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.3.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 825.4 | — | 13 | 1 | 6 | 6 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.5 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 826 | Backline | 26 | 7 | 11 | 8 | `tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php`,… |
| 826.1 | Backline | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 826.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 826.3 | — | 12 | 0 | 10 | 2 | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`,… |
| 826.4 | — | 14 | 0 | 12 | 2 | `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 826.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 826.4.b | — | 6 | 1 | 3 | 2 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 826.5 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 826.6 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 827 | Empower | 46 | 6 | 24 | 16 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1 | Empower | 5 | 2 | 2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1.a | Empower | 8 | 0 | 6 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 827.1.b | Empower | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 827.1.b.1 | — | 47 | 2 | 32 | 13 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 827.1.c | Empower | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 827.1.c.1 | Empower | 85 | 15 | 47 | 23 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.1.c.2 | Empower | 16 | 1 | 3 | 12 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`, `docs/tasks/task-41-empower.md`,… |
| 827.1.c.3 | Empower | 31 | 6 | 16 | 9 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 827.1.c.4 | Empower | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 827.2 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md`,… |
| 827.2.a | — | 4 | 0 | 2 | 2 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 827.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 827.4 | Empower | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php`, `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 828 | Empowered | 66 | 3 | 39 | 24 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 828.1 | Empowered | 6 | 1 | 3 | 2 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-41-empower.md`,… |
| 828.1.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 828.1.b | — | 7 | 0 | 1 | 6 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 828.1.b.1 | — | 108 | 4 | 87 | 17 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 828.1.b.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 828.1.c | — | 78 | 6 | 58 | 14 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 828.1.d | — | 35 | 1 | 21 | 13 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`,… |
| 828.2 | Empowered | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` |
| 829 | Flow | 56 | 5 | 36 | 15 | `src/Plugin/Riftbound/Game/Layers/AlternateCostKeyword.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 829.1 | Flow | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Service/GameSetup/FlowShape.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.a | Flow | 6 | 0 | 5 | 1 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`,… |
| 829.1.b | — | 81 | 7 | 61 | 13 | `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 829.1.b.1 | — | 54 | 4 | 36 | 14 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Game/Action/LeaveChain.php`,… |
| 829.1.b.2 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 829.1.c | Flow | 17 | 1 | 10 | 6 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.1 | — | 48 | 4 | 37 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.2 | Flow | 9 | 1 | 5 | 3 | `src/Plugin/Riftbound/Service/GameSetup/FlowShape.php`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 829.1.c.3 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`, `docs/adr/0043-schema-1-32-alternate-play-cost.md`,… |
| 829.2 | Flow | 6 | 0 | 2 | 4 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/CLAUDE_CODE_HANDOFF.md`,… |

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
| 103.2.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 71 | 103.2.1 Champion Legend |
| 103.2.b.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 83 | 103.2.b.3. If a card has a single Domain, then that card is permitted in the… |
| 103.2.b.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 87 | 103.2.b.4. If a card has more than one Domain, then that card is permitted only… |
| 103.2.b.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 91 | 103.2.b.5. If a card has no Domain, then that card is permitted in decks of any… |
| 103.2.b.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 95 | 103.2.b.6. Some Game Effects may allow a player to add cards to their deck… |
| 103.3.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 105 | 103.3.a.2. Must be a champion unit with a champion tag that matches the tag on… |
| 103.3.a.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 111 | 103.3.a.3. A player’s Chosen Champion is both the specific card chosen for this… |
| 103.3.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 119 | 103.3.b.1. This includes your Chosen Champion. |
| 103.3.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 123 | 103.3.b.2. Cards have different names even if they represent the same character. |
| 103.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 127 | 103.3.c. Subject to Domain Identity. |
| 103.3.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 129 | 103.3.d. Your deck may only contain 3 total Signature cards that have the same… |
| 103.3.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 133 | 103.3.d.1. Regardless of name, a deck may only contain a sum total of 3… |
| 103.3.d.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 135 | 103.3.d.2. All of the Signature cards must have the Champion tag that… |
| 103.3.d.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 139 | 103.3.d.3. Signature cards are not Champion units and cannot be placed in the… |
| 103.3.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 143 | 103.3.e. Subject to card legality of the Format being played. |
| 103.4.a.12 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 147 | 103.4.a.12 Rune Cards |
| 103.4.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 149 | 103.4.a.1. Cards in the Rune Deck must be of the Domain Identity of your… |
| 103.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 155 | 103.5. Battlefields |
| 103.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 157 | 103.5.a. The number will be dictated by your Mode of Play. |
| 103.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 159 | 103.5.b. Subject to Domain Identity if applicable. |
| 103.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 161 | 103.5.c. Cannot include more than one of a Battlefield of the same name when… |
| 108.4.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 301 | 108.4.e. The order of cards in the Main Deck is Secret Information during the… |
| 133.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 563 | 133.3.a. When characteristics are referred to in this way, it refers to any… |
| 135.2.b.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 711 | 135.2.b.5.b. If a conditional clause appears in instructions prior to one or… |
| 135.2.b.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 725 | 135.2.b.7. Instructions of a spell or ability may reference actions taken… |
| 143.2.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 965 | 143.2.a.1. Card text may refer to the latter two of these three forms. When… |
| 143.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 973 | 143.2.c. If a unit's Might is ever less than 0, it is treated as 0 when… |
| 143.2.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 977 | 143.2.c.1. Although the unit’s Might is treated as 0, it is not 0. Effects that… |
| 143.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1003 | 143.5. Units cannot be Attached to other permanents. |
| 143.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1007 | 143.5.a. If a Unit would be Attached to a permanent, nothing happens. |
| 143.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1009 | 143.5.b. If a non-Unit Game Object that is Attached becomes a Unit through any… |
| 187.12 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1535 | 187.12. A Bomb gear token is a domainless gear token with “[Deploy]” and… |
| 830 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1537 | enemy unit here and kill all other Bombs you control here.” See rule 830.… |
| 190.3.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1565 | 190.3.a.2. A Unit changing controller while located at a Battlefield will also… |
| 191.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1651 | 191.5. For Abilities, they are the Ability’s Controller. |
| 191.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1653 | 191.5.a. By default, the Controller of an Ability’s Source is the Controller of… |
| 191.5.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1655 | 191.5.a.1. If an Ability’s Source is located in a non-Board Zone, the Ability’s… |
| 191.5.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1659 | 191.5.a.2. If an Ability allows players other than the Controller or Owner of… |
| 191.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1663 | 191.5.b. Changes to Control of an Ability’s Source do not change Control of… |
| 191.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1665 | 191.5.c. That player chooses targets. |
| 191.5.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1667 | 191.5.d. That player chooses modes. |
| 191.5.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1669 | 191.5.e. That player pays costs. |
| 204.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1781 | 204.1.c. On Triggered Abilities, the Base Cost if it is present is the Costs… |
| 315.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1963 | 315.1.b.1. The Turn Player readies all Game Objects they control that are able… |
| 315.2.b.2.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 1977 | 315.2.b.2.1. The Turn Player Holds all Battlefields they Control. |
| 316.3.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2013 | 316.3.1. Each player's Rune Pool empties. Any unspent Energy and Power are lost. |
| 316.4.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2017 | 316.4.2. At the start of Main Phase game effects take place. |
| 317.2.f.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2107 | 317.2.f.1. If any items underwent the FEPR process, return to the start of the… |
| 323.1.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2151 | 323.1.1. If a player has points greater than or equal to the Victory Score, and… |
| 323.2.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2155 | 323.2.2. Assign or Remove the Attacker or Defender designation from Units as… |
| 323.3.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2171 | 323.3.3. Handle outstanding board state |
| 323.5.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2177 | 323.5.4. Players lose control of any controlled Battlefields without their… |
| 323.6.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2181 | 323.6.5. Recall all of the following Game Objects, unless an effect would… |
| 323.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2185 | 323.6.a. Remove all Hidden cards from all Battlefields that are not controlled… |
| 323.7.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2189 | 323.7.6. Mark a Showdown as Staged at each Battlefield that Contested was… |
| 323.7.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2193 | 323.7.a. The Showdown remains Staged at that Battlefield as long as it is… |
| 323.8.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2197 | 323.8.7. Mark a Combat as Staged at each Battlefield that Contested was applied… |
| 323.10.8 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2205 | 323.10.8. Remove Contested status from each Battlefield without Units… |
| 323.10.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2209 | 323.10.a. If as a result of the removal of Contested status there are Units… |
| 323.11.9 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2213 | 323.11.9. If the current state is a Neutral Open State and one or more… |
| 323.12.10 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2217 | 323.12.10. If the current state is a Neutral Open State and one or more Combats… |
| 355.10.g | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2647 | 355.10.g. It is a legend “you” control. |
| 355.11.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2663 | 355.11.b.1. Any legal subset must include the maximum number of legal targets… |
| 355.17.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2725 | 355.17.a. If there are multiple mandatory requirements that do not conflict,… |
| 355.17.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2733 | 355.17.b. If there are one or more restrictions on choices being made during… |
| 355.18 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2739 | 355.18. If a spell or ability requires one or more players to make choices that… |
| 356.4.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2811 | 356.4.c.2. Discounts that apply to a given component of a spell’s cost cannot… |
| 356.4.g | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2839 | 356.4.g. If a discount applies a variable cost reduction to the card, that… |
| 357.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2855 | 357.4. Pay the card's costs. |
| 358.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2895 | 358.3.b. This check only extends to the resolution of the current card. Any… |
| 359.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2909 | 359.6. Finish finalizing this card and proceed with the card's category of Play. |
| 359.3.e.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 2947 | 359.3.e.2.a. This includes targeting restrictions that are applied to the spell… |
| 370.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3199 | 370.1.c.1. If the Replacement Effect of a Game Object applies to an event that… |
| 378.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3321 | 378.1. If the source of the Activated Ability is uncontrolled, and it isn’t a… |
| 378.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3325 | 378.2. Some activated abilities specify that one or more players other than the… |
| 381.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3335 | 381.1. If the source of the Activated Ability is controlled by a player, that… |
| 381.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3339 | 381.2. If the source of the Activated Ability is uncontrolled and it isn’t a… |
| 381.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3343 | 381.3. If the Activated Ability specifies that one or more players other than… |
| 383.2.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3391 | 383.2.c.3. If a Game Object has a Triggered Ability whose condition is the Game… |
| 383.2.c.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3399 | 383.2.c.3.a. Triggered Abilities that trigger from Game Objects leaving the… |
| 383.2.c.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3405 | 383.2.c.3.b. When the Triggered Ability is being processed, note any information |
| 383.4.g.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3601 | 383.4.g.2. The named part of the condition is fulfilled, but no actual such… |
| 386.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3627 | 386.1. Such Replacement Effects and Triggered Abilities will only be applied to… |
| 386.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3631 | 386.2. If such a Triggered Ability says “you may,” or “they may,” as the first… |
| 386.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3635 | 386.2.a. For Replacement Effects, when an event the Replacement Effect could… |
| 386.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3639 | 386.2.b. If they do not apply the Replacement Effect, it has not been applied… |
| 386.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3645 | 386.3. For such Passive Abilities, they will be active until they have been… |
| 386.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3649 | 386.3.a. If such a Passive Ability says “you may” or “they may” as the first… |
| 388.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3661 | 388.1.a. “Do this” can be followed by “N times.” The Reflexive Trigger will… |
| 388.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3665 | 388.1.b. “Do one of the following” can instead be “Do X of the following” or… |
| 388.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3673 | 388.3. If present, the Condition of a Reflexive Trigger will follow the same… |
| 388.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3675 | 388.4. If a Reflexive Trigger says “you may” or “they may” as the first part of… |
| 389.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3681 | 389.1. A new ability is created and added to the chain as a Pending Item. |
| 389.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3685 | 389.2. If a Reflexive Trigger creates more than one Pending Item it creates… |
| 391.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3693 | 391.1. Delayed Abilities can be any other type of Ability, and contain all of… |
| 391.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3697 | 391.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 391.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3701 | 391.3. Delayed Replacements are Replacement Effects that can be recognized by… |
| 391.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3705 | 391.3.a. Some Delayed Replacements take the form “then recycle it,” or “then… |
| 391.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3709 | 391.4. Delayed Passive Abilities are Passive Abilities that are applicable only… |
| 391.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3713 | 391.5. Delayed Linked Abilities are Linked Abilities that are generated by… |
| 391.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3717 | 391.5.a. If that Ability affects a Game Object, the Delayed Linked Ability’s… |
| 391.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3721 | 391.5.b. If the Delayed Linked Ability references the source of the abilities,… |
| 391.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3725 | 391.5.c. The appropriate zones for these Delayed Linked Abilities will be… |
| 391.5.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3729 | 391.5.c.1. If the Linked Ability causes the affected Game Objects to change… |
| 391.5.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3733 | 391.5.c.2. Otherwise, the appropriate zone is whatever zone the Linked Ability… |
| 395.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3753 | 395.1. Component Abilities can reference other Abilities in the set by means of… |
| 403.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3801 | 403.4. If there are not enough options to make legal choices for a Triggered… |
| 403.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3805 | 403.4.a. This is not an Ability being countered. |
| 403.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3807 | 403.4.b. If there are legal options to choose, the ability’s controller must… |
| 404.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3811 | 404.3. Determine Total Cost |
| 404.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3815 | 404.1.a. Activated Abilities will have a cost listed before the “:” in their… |
| 404.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3817 | 404.1.b. Triggered Abilities will typically not have a base cost associated… |
| 404.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3821 | 404.1.b.1. If a Triggered Ability has a cost within instructions (e.g. “[do X]… |
| 404.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3829 | 404.3. Apply any other cost increases or decreases as necessary. |
| 405.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3833 | 405.4. Pay Costs |
| 405.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3843 | 405.2.a. This is not an Ability being countered. |
| 407.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3853 | 407.6. Proceed with Play |
| 407.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3855 | 407.1. This Ability is no longer Pending. |
| 407.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3857 | 407.2. This Ability becomes a Finalized Chain Item. |
| 407.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3859 | 407.3. If there are other Pending Chain Items on the Chain, their controllers… |
| 407.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3863 | 407.4. Other players have an opportunity to play Reactions before the… |
| 407.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3867 | 407.5. Otherwise, execute the Ability just like a Spell, then clear the Chain… |
| 411.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3879 | 411.1.a. A Discretionary Action is a Game Action that may be performed at any… |
| 411.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3883 | 411.1.b. A player may take any number of Discretionary Actions available to… |
| 411.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3885 | 411.1.b.1. As long as any conditions, if applicable, are met. |
| 411.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3887 | 411.1.b.2. As long as any costs, if applicable, are paid. |
| 411.1.b.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3889 | 411.1.b.3. As long as it does not result in any forbidden action being taken or… |
| 411.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3895 | 411.2.a. A Limited Action is a game action that a spell, ability, or… |
| 411.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3899 | 411.2.b. These actions can only be taken when a player is instructed to do so… |
| 412.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3905 | 412.1. Game Actions may be the responsibility of up to one player. The player… |
| 412.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3909 | 412.2. In the case where a Game Action is performed by procedures of the game… |
| 412.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3913 | 412.3. Certain rules assign responsibility to players for Game Actions that… |
| 412.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3917 | 412.4. If an ability triggers when “you” do something, it triggers when a Game… |
| 412.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3923 | 412.5. Note that certain Game Actions, specifically Kill, can be attributed to… |
| 412.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3927 | 412.5.a. Spells and abilities have attribution for game actions, while players… |
| 412.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3929 | 412.6. Some Game Effects may check if a player has performed a Game Action… |
| 412.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3933 | 412.6.a. Abilities granted via the effect text of a Game Object to another Game… |
| 414.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3947 | 414.2.a. Each player draws 1 during the Draw Phase on their turn. |
| 414.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3949 | 414.2.b. The player may draw cards when instructed to do so by other game… |
| 414.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3955 | 414.4.a. Draw as many as possible. |
| 414.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3957 | 414.4.b. Perform a Burn Out. |
| 414.4.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3961 | 414.4.c. Draw the remaining cards needed to complete the Draw action. |
| 415.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3987 | 415.4. When Exhausting is listed as a Cost, then the Action must be able to be… |
| 415.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 3991 | 415.5. In abilities, the Exhaust symbol represents the cost "Exhaust this" or… |
| 416.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4011 | 416.3.a. A player Readies all non-spell Game Objects they Control during the… |
| 416.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4015 | 416.3.b. Players may also Ready Game Objects on the board when effects or… |
| 417.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4035 | 417.2.a. The player must Recycle cards from the specified zones when instructed… |
| 417.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4051 | 417.5.a. If 2 or more cards are Recycled to the Rune Deck simultaneously, they… |
| 418.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4067 | 418.1.b. To Deal Damage to Units, mark the specified amount of Damage on the… |
| 418.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4069 | 418.1.c. Damage is marked on each unit separately. |
| 418.1.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4071 | 418.1.d. Damage can be Dealt to more than one Unit at the same time. |
| 418.1.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4073 | 418.1.e. Valid Damage is a positive integer amount, greater than or equal to 1… |
| 418.1.e.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4075 | 418.1.e.1. Only Valid Damage is Dealt. |
| 418.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4087 | 418.4. Dealing can have the intrinsic property of Bonus Damage. |
| 418.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4089 | 418.5. Bonus Damage is a property granted to the action of Dealing and alters… |
| 418.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4093 | 418.6. Deal actions can originate from one or more sources. |
| 418.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4095 | 418.6.a. If a game effect does not specify a source, the game effect describing… |
| 418.6.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4099 | 418.6.b. If a game effect does specify a source, then that source is what is… |
| 418.6.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4103 | 418.6.b.1. Units and Spells can be the source of Damage for Deal actions. |
| 418.6.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4105 | 418.6.b.2. Abilities can be the source of Damage for Deal actions. |
| 418.6.b.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4107 | 418.6.b.2.a. When an Ability is the source of Damage for a Deal action, it is… |
| 418.6.b.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4113 | 418.6.b.3. When a spell or ability specifies a Unit as the source of the Damage… |
| 418.6.b.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4117 | 418.6.b.4. The controller of the source of a Deal action is responsible for… |
| 418.6.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4121 | 418.6.c. Damage Dealt as a result of being assigned during Combat has the Units… |
| 418.6.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4123 | 418.6.c.1. The Damage assigned, and subsequently Dealt, to attackers has the… |
| 418.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4127 | 418.7. Deal actions can distribute Damage as part of combat actions or… |
| 418.8 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4129 | 418.8. Some Deal actions may be written as “Deal X … for each …” Such actions… |
| 420.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4153 | 420.1.a. By default, a player can only Play cards from their hand or their… |
| 420.3.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4169 | 420.3.b.1. Such game effects may specify choices or effects such as alternate… |
| 420.3.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4173 | 420.3.b.2. Such game effects may specify those choices or effects based on the… |
| 420.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4181 | 420.3.c. If there are no eligible cards to Play when instructed to Play in this… |
| 420.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4185 | 420.4. Some Abilities trigger when cards are played or otherwise check whether… |
| 420.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4187 | 420.4.a. Any such triggered abilities trigger when the act of playing the card… |
| 420.4.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4191 | 420.4.a.1. If a game effect prevents the resolution of the card—for example,… |
| 420.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4195 | 420.4.b. Non-triggered abilities and conditional clauses that check cards being… |
| 420.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4201 | 420.5. If an effect refers to a card being played and doesn’t do so by means of… |
| 421.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4215 | 421.2.b. The Standard Move inherent to Units may also cause Movement. |
| 421.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4221 | 421.3.a. The Cost is Exhausting one or more Units. |
| 421.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4223 | 421.3.b. The Effect is Moving those Units. |
| 423.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4261 | 423.3. When Discarding is listed as a Cost, then the Action must be able to be… |
| 423.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4265 | 423.4. When Discarding is part of an effect, then a player must Discard as many… |
| 423.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4269 | 423.5. This action is formatted as "Discard X." |
| 424.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4287 | 424.1.c. A Stunned Unit must still have damage applied to it equal to, or… |
| 425.1.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4307 | 425.1.a.2. Cards remain in the zone they are being Revealed from. |
| 425.1.a.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4311 | 425.1.a.3. The state of being Revealed lasts for the duration specified by the… |
| 425.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4325 | 425.2.b. During the course of a game of Riftbound, a player may choose to show… |
| 425.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4333 | 425.3.a. When the zone is instructed to be Revealed without indicating a number… |
| 425.3.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4339 | 425.3.a.1. The Revealed state is applied to those cards. Any further cards… |
| 425.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4343 | 425.4. Game Effects can manipulate or modify the cards Revealed while they are… |
| 425.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4345 | 425.4.a. While cards are Revealed, those cards can be further manipulated, or… |
| 426.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4357 | 426.1.a.1. Cards that are cleared from the chain in this way are placed in the… |
| 426.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4367 | 426.1.c.1. This includes additional costs. |
| 427.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4381 | 427.1.a. A Buff is also an object. |
| 427.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4383 | 427.1.b. To Buff a unit, place a Buff Counter on it if it does not have one… |
| 427.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4385 | 427.1.b.1. If the unit already has a Buff Counter on it, it does not get… |
| 427.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4387 | 427.1.b.2. Some effects may grant a Game Object permission to be Buffed… |
| 427.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4391 | 427.1.c. Units with Buff Counters can still be chosen for actions that Buff… |
| 428.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4425 | 428.4.a. Players may only Banish cards or permanents when Game Effects direct… |
| 429.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4435 | 429.1.a. This can be Active or Passive. |
| 429.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4437 | 429.1.a.1. Active Kill is when the action is taken when instructed by a game… |
| 429.1.a.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4441 | 429.1.a.1.a. This is referred to as a Kill Instruction. |
| 429.1.a.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4443 | 429.1.a.1.b. When a unit with a Deathknell or other ability that triggers on… |
| 429.1.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4449 | 429.1.a.2. Passive Kill is when the action is taken as a result of Lethal… |
| 429.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4467 | 429.5.a. The Killed Unit or Gear is said to be Killed by that Game Object. |
| 429.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4469 | 429.5.b. A spell or ability that contains a Kill instruction is responsible for… |
| 429.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4471 | 429.5.c. When one or more Units is killed due to a Cleanup, that kill action is… |
| 429.5.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4475 | 429.5.c.1. The player responsible for the deal action is responsible for the… |
| 429.5.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4477 | 429.5.c.2. If the Cleanup that caused the units to be killed was the Combat… |
| 429.5.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4481 | 429.5.d. Abilities originating from Game Objects that are attributed Kill… |
| 429.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4485 | 429.6. This action is formatted as "Kill [one or more permanents]." |
| 430.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4501 | 430.2.b. Spells that Add resources will be finalized and will resolve at the… |
| 431.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4535 | 431.4.b. Players may also Channel runes when Game Effects direct them to do so. |
| 432.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4551 | 432.1.b. If a player must put one or more cards from their Main Deck in any… |
| 432.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4555 | 432.1.c. If an instruction directs a player to look at or reveal cards in… |
| 432.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4561 | 432.1.c.1. If there are insufficient cards among the looked at or revealed… |
| 432.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4569 | 432.2.b. Recycles their trash into their Main Deck. |
| 432.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4573 | 432.2.c. Chooses an opponent to gain 1 point. |
| 432.2.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4575 | 432.2.d. Completes the remainder of the action that caused them to burn out. |
| 432.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4579 | 432.3. A player's Main Deck may remain empty as they Burn Out, usually because… |
| 432.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4583 | 432.3.a. Unless some effect intervenes, this will result in them burning out… |
| 432.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4587 | 432.3.b. Points gained after the first Burn Out being processed in sequence… |
| 432.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4591 | 432.3.c. Points gained after the first Burn Out being processed in sequence… |
| 432.3.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4595 | 432.3.c.1. The player wins immediately, without needing to wait for a cleanup… |
| 432.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4597 | 432.4. Burning Out is a Limited Action. |
| 432.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4599 | 432.4.a. Players may only burn out when Game Effects direct them to do so. |
| 432.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4601 | 432.5. Burning Out is a Replacement Effebanishinct. |
| 435.1.f | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4677 | 435.1.f. Attaching a card to a new Top-Most Card will cause it to Detach from… |
| 435.1.g | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4681 | 435.1.g. Attaching a card to its current Top-Most Card will not have any effect. |
| 435.1.h | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4683 | 435.1.h. Units cannot be Attached to other cards. |
| 435.1.h.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4687 | 435.1.h.1. If a Unit would be Attached, nothing happens. |
| 435.1.h.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4689 | 435.1.h.2. If a non-Unit Game Object that is attached becomes a Unit through… |
| 435.1.i | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4693 | 435.1.i. If a Game Effect instructs a player to Attach a card to its current… |
| 435.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4709 | 435.5. Attaching a card to another card does not modify either card’s state… |
| 436.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4721 | 436.1.a.1. Game effects that instruct a player to Detach a card that is… |
| 436.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4725 | 436.1.b. When one or more cards become Detached, they cease to be in the… |
| 436.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4727 | 436.1.b.1. To represent this, these cards should no longer be placed under the… |
| 436.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4731 | 436.1.b.2. If the Top-Most Card no longer has any cards Attached to it after… |
| 436.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4735 | 436.1.c. The card being Detached has its Effect Text become Inactive and its… |
| 436.1.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4739 | 436.1.d. The Top-Most Card ceases to have the Effect Text of the card being… |
| 436.1.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4743 | 436.1.e. The Top-Most Card ceases to have its Might modulated by the Might… |
| 436.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4763 | 436.4.b. If the Attached card was Detached because the Top-Most Card changed… |
| 437.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4789 | 437.4.a. The Player will not perform a Burn Out as a result of Predicting with… |
| 438.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4799 | 438.1.a.1. Prevent includes any applied Bonus Damage when determining the total… |
| 438.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4803 | 438.1.b. Prevent appears in statements that define an amount of damage and the… |
| 438.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4807 | 438.1.b.1. Prevent actions are usually formatted as “Prevent the next X… |
| 438.1.b.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4811 | 438.1.b.1.a. The X is referred to as the Prevent Value. |
| 438.1.b.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4813 | 438.1.b.1.b. X can be “All,” which specifies an infinite amount of damage. |
| 438.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4815 | 438.1.b.2. Prevent will always apply to the next damage that would be dealt to… |
| 438.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4837 | 438.3.c. If the Prevent Value is “All” then it remains “All.” |
| 438.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4851 | 438.5.b. No amount of damage is ever considered lethal if the Prevent Value is… |
| 439.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4867 | 439.1.a. The replacing token is treated as the same Game Object as the card or… |
| 439.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4879 | 439.3.b. The [Y] is the object that will Replace the target. |
| 439.3.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4881 | 439.3.b.1. This will always specify a Token to create. |
| 439.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4887 | 439.5.a. While it resides in Banishment, it is considered to have been Replaced… |
| 439.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4893 | 439.7. Tokens that have been Created through a Replace action can be instructed… |
| 439.7.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4897 | 439.7.a. Swapping Back is an extension of the Replace action. |
| 439.7.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4899 | 439.7.b. To Swap Back, the token stops existing and the original card is… |
| 439.7.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4903 | 439.7.b.1. Any card that has been Replaced by that token or any tokens it… |
| 439.7.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4907 | 439.7.c. If there is nothing in Banishment to swap back to then this object can… |
| 440.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4921 | 440.2.b. If a zone is not specified by the effect, the Game Object will be… |
| 440.2.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4925 | 440.2.b.1. Permanents will be Created at any location on the Board that they… |
| 440.2.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4927 | 440.2.b.2. Spells will be Created on the Chain. |
| 440.2.b.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4929 | 440.2.b.3. Runes will be Created at base. |
| 440.2.b.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4931 | 440.2.b.4. Legends will be Created in the Legend Zone. |
| 440.2.b.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4933 | 440.2.b.5. Battlefields will be Created in the Battlefield Zone. |
| 440.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4935 | 440.2.c. The zone a Game Object is created to can be specified implicitly by… |
| 440.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4947 | 440.3.b. If the effect specifies a Game Object is Created for a specific… |
| 440.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4951 | 440.3.c. If a Non-Token Game Object is Created from a finite set of choices… |
| 440.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4959 | 440.4.a. A Created permanent, rune, legend, or spell is controlled by its owner… |
| 440.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4961 | 440.4.b. A Created battlefield is uncontrolled as it is Created. |
| 440.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4963 | 440.5. This action, when instructed, is usually formatted as "Create [X] at… |
| 440.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4965 | 440.6. Creating is a Limited Action. |
| 440.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4967 | 440.6.a. Players may only Create Game Objects when directed to by Game Effects. |
| 441.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4985 | 441.4. When Burning is part of an effect, then a player must Burn as many cards… |
| 442.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4995 | 442.1.b. An Empowered Game Object can not be Empowered. |
| 442.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 4997 | 442.1.c. If a Game Object is instructed to be Empowered when it is already… |
| 442.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5001 | 442.1.c.1. Some effects may grant a Game Object permission to be Empowered… |
| 442.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5013 | 442.3. Empowering is a Limited Action. |
| 442.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5015 | 442.3.a. Players may only Empower Game Objects when directed to by Game Effects. |
| 444.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5047 | 444.1.a.1. An event is the singular moment that results from a Game Action… |
| 444.1.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5051 | 444.1.a.2. Procedures of the turn include turns, phases, steps, and substeps. |
| 444.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5053 | 444.1.b. Skip actions are usually formatted as “Skip [event or procedure of the… |
| 444.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5067 | 444.4. Skip is a Replacement Effect. |
| 445.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5073 | 445.1. Paying a resource is the act of removing that resource from your Rune… |
| 445.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5075 | 445.1.a. Pay is an action that interacts with Energy and Power. |
| 445.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5077 | 445.1.b. In order to qualify as a resource to be removed from the Rune Pool,… |
| 445.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5081 | 445.2. When a player is instructed to Pay a resource, that player may remove… |
| 445.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5085 | 445.2.a. If the instruction to Pay resources is part of paying costs for a card… |
| 445.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5089 | 445.2.b. If the instruction to Pay resources is part of paying any other cost,… |
| 445.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5093 | 445.2.c. Players may activate abilities that Add resources with the Reaction… |
| 445.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5097 | 445.3. Pay is a Limited Action. |
| 445.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5099 | 445.3.a. Players may only Pay resources when directed to by Game Effects. |
| 446.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5115 | 446.4. Copy is a Limited Action. |
| 446.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5117 | 446.4.a. Players may only Copy Game Objects when directed to by Game Effects. |
| 448.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5123 | 448.1. A Permanent changing its position from any space on the Board to another… |
| 448.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5127 | 448.2. A card changing game zones does not in itself constitute a Move. |
| 448.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5129 | 448.3. Moving is instantaneous. |
| 448.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5131 | 448.3.a. There is no state for Permanents between locations. |
| 448.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5133 | 448.3.b. Permanents are either at their Origin before Moving or their… |
| 448.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5135 | 448.3.c. Moving does not use the Chain, nor is it able to be Reacted to. |
| 449.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5143 | 449.2.a. In Modes of Play with more than two players, Battlefields with Staged… |
| 449.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5147 | 449.2.b. In Modes of Play with teammates, Battlefields occupied by a player’s… |
| 449.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5151 | 449.2.c. If an action would require a Move that would cause a Unit to become… |
| 451.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5161 | 451.1. The source of the Move will provide details on any restrictions on… |
| 451.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5163 | 451.2. Units cannot Move to a Battlefield that already has units from 2 other… |
| 458.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5187 | 458.2. A Recall causes a Permanent to change locations. |
| 458.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5189 | 458.3. A Recall cannot be prevented by actions and Game Effects that restrict… |
| 459.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5193 | 459.1. When an un-attached non-Unit Gear without deploy is created or played at… |
| 463.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5217 | 463.1. If more than one Battlefield has Units controlled by opposing players at… |
| 463.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5221 | 463.2. If Staged Combats stop being Staged before the Steps of Combat are… |
| 463.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5225 | 463.3. If a Combat and Showdown are staged at the same Battlefield and the turn… |
| 449.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5233 | Progress are Invalid Destinations for Moves of all kinds (Standard Moves or… |
| 464.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5247 | 464.3. All choices that would result in a Combat occurring between more than… |
| 466.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5263 | 466.2.a. The following Tasks become Outstanding, in the order described: |
| 466.2.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5265 | 466.2.b.1. Start of combat effects happen now. If the Combat opened with a… |
| 466.2.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5269 | 466.2.c.2. Establish who is Attacker and who is Defender. |
| 466.2.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5271 | 466.2.c.1. The Attacker is the player whose unit(s) applied the Contested… |
| 466.2.c.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5275 | 466.2.c.1.a. If a showdown opens as part of combat, this player gains Focus as… |
| 466.2.c.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5279 | 466.2.c.1.b. If a showdown was already ongoing when the combat opens, the player |
| 466.2.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5283 | 466.2.c.2. The Defender is the player who did not apply the Contested status to… |
| 466.2.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5287 | 466.2.c.3. The attacker and defender gain the Attacker or Defender designation… |
| 466.2.c.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5291 | 466.2.c.3.a. If a Unit controlled by the Attacker or Defender becomes present… |
| 466.2.d.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5295 | 466.2.d.3. Add items to the Combat Chain if establishing Attacker and Defender… |
| 466.2.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5299 | 466.2.d.1. The Attacking player, who has Focus, places Triggered Abilities on… |
| 466.2.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5303 | 466.2.e. The State Closes if a Combat Chain was created. |
| 466.2.e.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5305 | 466.2.e.1. Otherwise the Combat Showdown continues, with the State Open as… |
| 466.2.f | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5307 | 466.2.f. Players proceed with any play on the Chain as normal. |
| 467.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5311 | 467.1. If both Attacking and Defending units remain at this battlefield, the… |
| 467.2.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5315 | 467.2.1. When the Showdown closes, Attackers and Defenders resolve Combat… |
| 467.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5319 | 467.2.a. Sum the Might of all Attacking Units. |
| 467.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5321 | 467.2.b. Sum the Might of all Defending Units. |
| 467.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5323 | 467.2.c. Starting with the Attacker, each player assigns an amount of damage… |
| 467.2.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5327 | 467.2.c.1. Assigning Damage is not Dealing Damage. |
| 467.2.c.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5329 | 467.2.c.1.a. When all Damage is assigned, it will be Dealt simultaneously. These |
| 467.2.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5333 | 467.2.c.2. Abilities or effects may influence the order in which damage is… |
| 467.2.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5337 | 467.2.c.3. Units must have lethal damage assigned to them in full before damage… |
| 467.2.c.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5341 | 467.2.c.4. Units cannot have more damage assigned to them than the minimum… |
| 467.2.c.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5345 | 467.2.c.4.a. If the damage assigned to a Unit is modified to or replaced by an… |
| 467.2.c.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5349 | 467.2.c.5. When assigning damage in this way, passive abilities and replacement… |
| 467.2.c.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5357 | 467.2.c.6. A player must obey all requirements and restrictions on damage… |
| 467.2.c.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5363 | 467.2.c.7. If multiple Units have abilities or effects that require a player to… |
| 467.2.c.8 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5367 | 467.2.c.8. If a Unit has one or more Abilities or effects applying to it that… |
| 467.2.c.9 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5371 | 467.2.c.9. If there is more than one unit in which this situation applies to,… |
| 467.2.c.10 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5375 | 467.2.c.10. If a unit cannot be dealt damage, then no amount of damage can be… |
| 467.2.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5381 | 467.2.d. Deal Damage to each unit equal to the amount assigned to it. |
| 467.3.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5383 | 467.3.2. Skip the FEPR process and cancel any outstanding tasks. Proceed to the… |
| 468.1.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5387 | 468.1.1. Perform a Combat Cleanup. |
| 468.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5389 | 468.1.a. Invoke a Combat Special Cleanup. |
| 468.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5391 | 468.1.a.1. Insert “3c. Heal all Units.” |
| 468.1.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5393 | 468.1.a.2. Insert “3d. Recall Attackers present at the Battlefield if Defenders… |
| 468.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5397 | 468.2. The following Task becomes Outstanding: |
| 468.3.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5401 | 468.3.1. Determine Combat Result |
| 468.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5403 | 468.3.a. A Player has won a combat if they received either the attacker or… |
| 468.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5407 | 468.3.b. A Player has lost a combat if they received either the attacker or… |
| 468.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5411 | 468.3.c. Units at this battlefield inherit the same combat result as their… |
| 468.3.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5413 | 468.3.d. There is “No Result” if units were recalled during step 3d of the… |
| 468.3.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5417 | 468.3.d.1. If “No Result” was reached, and both players have units remaining,… |
| 468.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5421 | 468.4. The following Task becomes Outstanding: |
| 468.5.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5425 | 468.5.1. If no Showdown or Combat is staged at this location, the player with… |
| 468.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5429 | 468.5.a. Clear the Contested Status. |
| 468.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5431 | 468.5.b. If there are no Units remaining here controlled by any player, the… |
| 468.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5435 | 468.5.c. Remove all Hidden cards from this Battlefield that do not share a… |
| 468.5.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5439 | 468.5.d. Establishing Control results in a Conquer if that player has not yet… |
| 468.5.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5443 | 468.5.e. This does not have to be the player that applied Contested to the… |
| 468.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5445 | 468.6. The following Task becomes Outstanding: |
| 468.7.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5449 | 468.7.1. Combat ends. |
| 468.7.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5451 | 468.7.a. Remove Attacker and Defender Designation from all Units and Players. |
| 468.7.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5453 | 468.7.b. At the end of Combat or Combat ends effects take place. |
| 468.7.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5455 | 468.7.c. All “this combat” effects expire simultaneously. |
| 470.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5463 | 470.1. Scoring is a distinct process from Gaining Points. Scoring may result in… |
| 470.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5467 | 470.2. Card text will refer to the process of Gaining Points in the following… |
| 470.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5471 | 470.3. Card text will refer to the process of Scoring using the word “score”… |
| 473.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5493 | 473.1. The player Gains up to one Point, depending on their current score. |
| 473.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5495 | 473.1.a. The Final Point has additional restrictions. |
| 473.1.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5497 | 473.1.a.1. Notably, points Gained from sources that are not Conquer are not… |
| 473.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5501 | 473.1.b. When a player tries to Gain a Point through a Conquer, and their… |
| 473.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5505 | 473.1.b.1. If the player has Scored every Battlefield this turn, that player… |
| 473.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5509 | 473.2. Trigger Score abilities at the Battlefield that Scored. |
| 473.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5511 | 473.2.a. Conquer abilities trigger at a Battlefield that was Conquered. |
| 473.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5513 | 473.2.b. Hold abilities trigger at a Battlefield that was Held. |
| 473.2.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5515 | 473.2.c. These will only trigger when the Battlefield is Scored; I.E. These… |
| 478.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5555 | 478.2. Layers are applied in sequence. Each effect in them is applied as soon… |
| 478.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5559 | 478.3. When a sequence of applications completes, recur the process, and… |
| 478.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5563 | 478.4. The removal or disqualification of an effect is separate from the… |
| 479.1.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5571 | 479.1.1. Copy Effects |
| 479.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5573 | 479.1.a. This layer deals with all copy effects. |
| 479.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5575 | 479.1.b. When a Copy effect is applied to a Game Object, the traits specified… |
| 479.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5579 | 479.1.b.1. The copyable traits of a Game Object are all of the printed—or if a… |
| 479.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5583 | 479.1.c. Copyable traits of a Game Object are distinct from the actual traits… |
| 479.1.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5587 | 479.1.d. Effects for this layer can be identified by the phrase "copy" in the… |
| 479.2.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5591 | 479.2.2. Trait-Altering Effects |
| 479.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5593 | 479.2.a. This layer deals with effects that grant, remove, or replace inherent… |
| 479.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5597 | 479.2.b. Effects for this layer can be identified by the phrase "become(s)",… |
| 479.3.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5601 | 479.3.3. Ability-Altering Effects |
| 479.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5603 | 479.3.a. This layer deals with non-Copy effects that grant, remove, or replace… |
| 479.3.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5607 | 479.3.b. Effects for this layer can be identified by the phrase "become(s),"… |
| 479.3.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5611 | 479.3.c. Abilities of Effect Text of Attached cards are appended in this layer. |
| 479.4.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5613 | 479.4.4. Arithmetic Effects |
| 479.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5615 | 479.4.a. This layer deals with the mathematics of increasing and decreasing the… |
| 479.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5619 | 479.4.b. When an arithmetic effect from a source that is not a passive ability… |
| 479.4.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5627 | 479.4.c. Players cannot increase a numeric attribute by a negative amount. If… |
| 479.4.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5631 | 479.4.d. Might Bonuses of Attached cards are applied in this layer. |
| 479.4.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5633 | 479.4.e. This layer applies arithmetic in the following way. |
| 479.4.e.1.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5635 | 479.4.e.1.1. Increases |
| 479.4.e.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5637 | 479.4.e.1.a. Positive values, or increases, to Might are applied first. |
| 479.4.e.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5639 | 479.4.e.1.b. If there is a restriction or limitation to this increase and it… |
| 479.4.e.2.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5643 | 479.4.e.2.2. Decreases |
| 479.4.e.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5645 | 479.4.e.2.a. Negative values, or decreases, to Might are applied last. |
| 479.4.e.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5647 | 479.4.e.2.b. If there is a restriction or limitation to this decrease and it… |
| 479.4.f | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5651 | 479.4.f. Effects for this layer can be identified by the phrase "give,” “swap,”… |
| 481.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5671 | 481.1. If both effects are altered by the application of the other, no… |
| 481.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5675 | 481.2. To resolve a dependency, the effects within the same layer that created… |
| 482.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5691 | 482.1. When an effect begins applying, it establishes a time for which it is… |
| 482.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5695 | 482.1.a. Timestamps are not rote values. |
| 482.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5697 | 482.1.b. Timestamps are relative comparisons between effects and when they… |
| 482.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5701 | 482.1.c. Timestamps are not referenced by Game Effects in any way. They are… |
| 482.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5705 | 482.2. When Rules Text becomes Inactive for any reason, it loses its Timestamp.… |
| 482.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5709 | 482.3. Effects are applied such that the earliest Timestamp within each Layer… |
| 485.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5723 | 485.2.a. This defines if a player is alone or on a team. |
| 485.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5725 | 485.2.b. This defines the number of opponents. |
| 485.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5729 | 485.3.a. Victory Scores can be any positive number. |
| 485.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5735 | 485.4.b. This may involve utilizing less Battlefields than there are players. |
| 485.8 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5743 | 485.8. Unique Rules |
| 485.8.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5745 | 485.8.a. If any, they will be appended here. |
| 487.1.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5751 | 487.1.2 Players |
| 488.1.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5777 | 488.1.2 Players |
| 488.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5795 | 488.5.a. If no player won a game, the battlefields presented for that game may… |
| 488.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5803 | 488.6.a. This format may be played as best of 5. In such a case, during games 4… |
| 488.6.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5807 | 488.6.a.1. Players may only re-use a battlefield in this way if they have… |
| 488.6.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5811 | 488.6.a.2. Players may not present a battlefield more than twice in a match… |
| 489.1.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5821 | 489.1.3 Players |
| 490.1.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5847 | 490.1.4 Players |
| 490.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5849 | 490.2. FFA |
| 490.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5853 | 490.3. Victory Score: 8 |
| 490.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5855 | 490.4. Battlefield Count: 3 |
| 490.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5857 | 490.4.a. Each player provides three (3) Battlefields, included in their deck… |
| 490.4.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5859 | 490.4.b. The player who is taking the first turn removes their Battlefields.… |
| 490.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5861 | 490.5. Setup: Each player who is not going first randomly selects one (1) of… |
| 490.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5865 | 490.6. Format: Best of 1. The first player to reach the Victory Score in Points… |
| 490.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5867 | 490.7. First Turn Process: The player going first does not draw a card during… |
| 491.1.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5873 | 491.1.4 Players |
| 491.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5875 | 491.2.2v2 |
| 491.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5879 | 491.3. Victory Score: 11 |
| 491.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5881 | 491.4. Battlefield Count: 3 |
| 491.4.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5883 | 491.4.a. Each player provides three (3) Battlefields, included in their deck… |
| 491.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5885 | 491.5. Setup: |
| 491.5.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5887 | 491.5.a. Each player who is not going first randomly selects one (1) of their… |
| 491.5.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5891 | 491.5.b. The player who is taking the first turn removes their Battlefields.… |
| 491.5.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5893 | 491.5.c. Turn order alternates teams. |
| 491.5.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5895 | 491.5.c.1. The first player will be followed by an opponent, then the first… |
| 491.5.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5899 | 491.5.c.2. If allies are sitting across from each other, turn order proceeds… |
| 491.5.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5901 | 491.5.c.3. If allies are sitting next to each other, turn order is passed… |
| 491.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5903 | 491.6. Format: Best of 1. The first team to reach the Victory Score in Points… |
| 491.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5905 | 491.6.a. Teammates win or lose together. |
| 491.6.a.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5907 | 491.6.a.1. If one player Concedes, then the entire team loses. |
| 491.6.a.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5909 | 491.6.a.2. If one player Loses, then the entire team loses. |
| 491.6.a.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5911 | 491.6.a.3. If one player Wins, then the entire team wins. |
| 491.7 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5913 | 491.7. First Turn Process: The player going first does not draw a card during… |
| 491.8 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5917 | 491.8. Unique Rules |
| 491.8.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5919 | 491.8.a. Players may play spells or activate abilities during their Teammate's… |
| 491.8.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5923 | 491.8.b. A Battlefield can only be Scored, via Conquering or Holding, once per… |
| 491.8.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5925 | 491.8.b.1. Battlefields controlled during the Scoring Step in the Beginning… |
| 491.8.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5929 | 491.8.c. Control is not shared. |
| 491.8.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5931 | 491.8.c.1. Players may not Hide cards at Battlefields controlled by their… |
| 491.8.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5933 | 491.8.c.2. Players may not issue Standard Movement to their Teammate's Units. |
| 491.8.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5935 | 491.8.d. Points are shared by a team. |
| 491.8.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5937 | 491.8.d.1. Both players on a team have the same number of Victory Points. |
| 491.8.d.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5939 | 491.8.d.2. If a player gains or loses points, their team gains or loses those… |
| 491.8.d.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5941 | 491.8.d.3. If a spell or ability references or checks a player gaining or… |
| 491.8.e | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5945 | 491.8.e. Friendly describes controlled Game Objects by a player or their… |
| 491.8.f | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5949 | 491.8.f. Hands are Private Information. Players may show their Private… |
| 491.8.f.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5953 | 491.8.f.1. Revealing Cards is still a game action and cannot be done unless… |
| 491.8.g | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5957 | 491.8.g. The Final Point has an adjustment to the criteria when scoring. |
| 491.8.g.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5959 | 491.8.g.1. When scoring the Final Point from Conquer during their or a… |
| 491.8.g.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5963 | 491.8.g.2. No other changes to Final Point restrictions. |
| 491.8.h | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5965 | 491.8.h. Teammates may not utilize the same Champion Legend. |
| 491.8.i | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 5967 | 491.8.i. Teammates may not utilize the same Battlefields. |
| 718.6 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6179 | 718.6. Only non-Unit Game Objects may be Attached. |
| 718.6.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6181 | 718.6.a. If a non-Unit Game Object that is Attached becomes a Unit through any… |
| 727.1.c.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6305 | 727.1.c.1.b. If the condition for the Dependent Keyword causes the Triggered… |
| 742.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6419 | 742.1. Unlike other Game Objects, Counters are not targeted by spells and… |
| 753.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6483 | 753.3. Restrictions and requirements applied to a chain item will also apply to… |
| 761.1.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6531 | 761.1.1. Stating the exact name of the card. |
| 761.2.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6535 | 761.2.2. Identifying a combination of traits and characteristics that can… |
| 805.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6623 | 805.1.b. Accelerate is functionally short for "As you play me, you may pay… |
| 805.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6627 | 805.1.b.1. If the unit has one or more domains, the Power portion of the… |
| 805.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6631 | 805.1.b.2. If the unit has no domain, the Power portion of the Accelerate cost… |
| 808.1.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6761 | 808.1.c.2. [Effect] may be written in the past tense. In doing so, it refers to… |
| 811.1.d.3.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6889 | 811.1.d.3.a. A play effect of a permanent played from facedown references |
| 811.1.d.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6893 | 811.1.d.4. Each target is treated separately and individually when processing… |
| 811.1.d.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 6897 | 811.1.d.5. If a hidden spell or a play effect of a hidden permanent causes you… |
| 821.1.c.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7263 | 821.1.c.2.a. The Equip ability is not actually activated when its cost is… |
| 821.1.c.2.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7267 | 821.1.c.2.b. Effects that reduce the cost of Equip abilities without referring… |
| 827.1.c.5 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7459 | 827.1.c.5. Game Objects with Empower abilities may have or gain permissions to… |
| 830.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7539 | 830.1. Deploy is a Passive Ability and a Triggered Ability keyword. |
| 830.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7541 | 830.1.a. Deploy is present on Gear. |
| 830.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7543 | 830.1.b. Deploy is short for “This may be played or created to any… |
| 830.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7547 | 830.1.b.1. Deploy grants permission for Gear to be played to any Battlefield,… |
| 830.1.b.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7551 | 830.1.b.2. Gear with Deploy can be Moved by appropriate effects. |
| 830.1.b.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7553 | 830.1.b.3. Non-Unit Gear with Deploy are not recalled from Battlefields in step… |
| 830.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7557 | 830.2. Multiple instances of Deploy are redundant. |
| 830.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7559 | 830.3. Deploy, and whether or not a card has Deploy, is a characteristic of the… |
| 831.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7565 | 831.1. Disarm is a Triggered Ability keyword. |
| 831.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7567 | 831.1.a. Disarm is present on Units. |
| 831.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7569 | 831.1.b. Disarm is an Attack Trigger. |
| 831.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7571 | 831.1.c. Disarm is formatted as “Disarm X.” |
| 831.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7573 | 831.1.c.1. The X is referenced in the functional text of the ability. |
| 831.1.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7575 | 831.1.c.2. The X is referred to as the Disarm Value. |
| 831.1.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7577 | 831.1.c.3. If X is omitted, it is presumed to be 1. |
| 831.1.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7579 | 831.1.d. Disarm is functionally short for “When I attack, give an enemy unit… |
| 831.1.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7581 | 831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has,… |
| 831.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7585 | 831.2. If a Unit has Disarm, or has been granted Disarm, and is granted Disarm… |
| 831.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7589 | 831.3. Disarm, and whether or not a unit has Disarm, is a characteristic of the… |
| 832.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7595 | 832.1. Show Off is a Passive Ability keyword. |
| 832.1.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7597 | 832.1.a. Show Off is normally present on Cards. |
| 832.1.b | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7599 | 832.1.b. Show Off is formatted as “[Show Off] [Object].” |
| 832.1.b.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7601 | 832.1.b.1. The “[Object]” in this ability could be one object or multiple;… |
| 832.1.c | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7605 | 832.1.c. Show Off is functionally short for “As you play [me/this], you may… |
| 832.1.c.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7609 | 832.1.c.1. Showing Off one or more Cards or Game Objects in this way can be… |
| 832.1.c.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7613 | 832.1.c.2. The decision of whether or not to Show Off is made by the controller… |
| 832.1.c.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7617 | 832.1.c.3. If [Object] is a set of Cards or Game Objects, that set can be… |
| 832.1.c.4 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7623 | 832.1.c.4. If some or all of the [Object] set leave the appropriate zones… |
| 832.1.d | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7627 | 832.1.d. Linked abilities and instructions can reference information about the… |
| 832.1.d.1 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7631 | 832.1.d.1. The information referenced in this way is checked when the card/s in… |
| 832.2 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7635 | 832.2. Multiple instances of Show Off are treated separately. |
| 832.2.a | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7637 | 832.2.a. If a linked effect or instruction refers to an instance of Show Off,… |
| 832.3 | documentaire | `src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.md` | 7641 | 832.3. Show Off, and whether or not a card has Show Off, is a characteristic of… |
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
| 117 | 160 | `.agent/routing.md` — `.agent/database.md`), donc le Core la relit sans rien interpréter — traduire `117` en… |
| 422 | 152 | `.agent/database.md` — tout identifiant hors de la liste fermée est refusé en `422` |
| 363 | 144 | `docs/adr/0055-schema-1-40-le-deflect-accorde.md` — Onze cartes du corpus l'accordent, toutes par une passive… |
| 136 | 124 | `.agent/mesures.md` — <a id="une-seule-ecoute"></a>**`#une-seule-ecoute`** (—) →… |
| 101 | 123 | `CLAUDE.md` — make test-suites-check # chaque test dans exactement une suite (2 091 = 1274+217+499+101) |
| 100 | 119 | `docs/CLAUDE_CODE_HANDOFF.md` — 100+) ressort comme "différent", noyant les vrais changements sémantiques. Si… |
| 206 | 110 | `docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md` — `.agent/moteur.md` (lignes 206–211), au commit… |
| 144 | 95 | `.agent/mesures.md` — <a id="return-et-move-remesure"></a>**`#return-et-move-remesure`** (2026-08-31) →… |
| 124 | 94 | `.agent/mesures.md` — <a id="static-arithmetic-remesure"></a>**`#static-arithmetic-remesure`** (2026-08-30) →… |
| 710 | 94 | `docs/adr/0100-schema-1-69-la-note-prise-au-depart.md` — 710. Units on the board are evaluated according to… |
| 102 | 89 | `docs/CARDAST.md` — « here » **postnominal** (102 artefacts), et que le moteur lit depuis la task-40 tranche… |
| 115 | 89 | `docs/getdesign.md` — \| 115 \| Ordre du tour \| **Aléatoire** \| Modale de révélation \| |
| 119 | 88 | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` — **Décideur** : tranché par les règles 180.1, 186.1… |
| 195 | 87 | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` — **Décideur** : tranché par la règle — 431.3.c.1… |
| 103 | 86 | `.agent/mesures.md` — <a id="cible-declenchee-remesure"></a>**`#cible-declenchee-remesure`** (2026-08-27) →… |
| 179 | 82 | `docs/adr/0073-schema-1-52-lidentite-du-fait.md` — 179), et la 359.3.e.14.a en fait une instruction… |
| 189 | 80 | `docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md` — (`controller_of_binding`, 189) —, traité par son… |
| 108 | 75 | `docs/CLAUDE_CODE_HANDOFF.md` — **Traité cette session : les 3 mots-clés Vendetta** (108 des 239 diagnostics,… |
| 114 | 75 | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` — **Décideur** : la task-199 (plan 30,… |
| 182 | 75 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` — est un oui… |
| 107 | 74 | `docs/adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md` — Les 146 refus d'OGS + OGN (125 textes… |
| 180 | 73 | `docs/getdesign.md` — > rotation de 180°, c'est le même bord physique des deux côtés) et un libellé en toutes… |
| 165 | 71 | `.agent/mesures.md` — <a id="create-token-remesure"></a>**`#create-token-remesure`** (2026-08-31) →… |
| 444 | 70 | `docs/CLAUDE_CODE_HANDOFF.md` — - `444. **Pay**` est une action des règles **sans `effectId`**. Probablement… |
| 191 | 70 | `docs/tasks/task-101-les-nombres-derives.md` — cibles désignées passent de 191 à 191 et les kills de 21 à 21… |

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
