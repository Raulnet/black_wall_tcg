# Qui cite quoi — les numéros de règles cités par ce dépôt

> **Fichier DÉRIVÉ, jamais corrigé à la main.**
> Régénérer : `make rules-index`. Vérifier : la même commande avec `--check`.
> Source : `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md` (révision `2026-10-09`), 2494 numéros.

Il répond à la question qu'un diff de règlement laisse ouverte : **une règle a bougé, qu'est-ce que ça touche ?** Les trois natures ne demandent pas le même travail — une citation *structurelle* est un comportement à relire, une *documentaire* se renumérote mécaniquement, une *historique* ne se réécrit pas.

| Mesure | Valeur |
|---|---|
| Citations retenues | 62 795 |
| — structurelles | 6 640 |
| — documentaires | 39 099 |
| — historiques | 17 056 |
| Règles distinctes citées | 1 990 |
| Fichiers citants | 1 832 |
| Citations vers un numéro **inexistant** | 2 960 |
| Candidats que la grammaire ne classe pas | 21 891 |

## Par racine

| Racine | Citations |
|---|---|
| .agent | 61 |
| CLAUDE.md | 7 |
| docs | 19 486 |
| src/Plugin/Riftbound | 29 863 |
| tests/Api | 1 759 |
| tests/Plugin/Riftbound | 11 619 |

## Ce que la grammaire écarte, et sous quel nom

Chaque famille est **comptée** plutôt que crue : c'est la seule façon de dire qu'un tri de 49 825 occurrences brutes en a gardé 62 795.

| Masque ou rejet | Occurrences | Ce que c'est |
|---|---|---|
| carte | 46 939 | un identifiant de carte (`ogn-039-298`) — son suffixe est le numéro du set |
| tableau-de-mesure | 18 909 | une cellule d'une ligne de tableau à trois nombres nus ou plus |
| millier | 14 923 | un séparateur de milliers (« 1 072 cartes ») |
| pas-un-numero-du-reglement | 10 393 | un nombre hors de toute plage du règlement, sans preuve |
| date | 9 606 | une date `AAAA-MM-JJ` |
| unite | 531 | une unité collée (`px`, `ms`, `Mo`…) |
| code-http | 152 | un code HTTP (`assertStatusCodeSame(422)`) — le seul faux ami à porter un numéro RÉEL du règlement |
| pourcentage | 101 | un pourcentage |
| url | 64 | une adresse |
| flottant | 4 | un flottant PHP (`200.0`) — aucune règle ne porte un segment `0` |

## Les 25 règles les plus citées

**Ce classement est un résultat en soi** : ce sont les règles dont un changement coûte le plus cher, et elles ne sont pas celles qu'on aurait nommées de mémoire.

| Règle | Nom | Total | S | D | H | Fichiers en tête |
|---|---|---|---|---|---|---|
| 355.8 | — | 686 | 82 | 411 | 193 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 740.1.a | — | 520 | 73 | 384 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.f.1 | — | 465 | 62 | 360 | 43 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.15 | — | 442 | 19 | 354 | 69 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.3 | — | 416 | 70 | 232 | 114 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 423.1.a | — | 408 | 54 | 316 | 38 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 357.2 | — | 405 | 27 | 253 | 125 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 412.1 | Game Actions | 398 | 75 | 306 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 363 | — | 362 | 22 | 277 | 63 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 355.3 | — | 359 | 47 | 221 | 91 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 359.3.e.6 | — | 348 | 29 | 243 | 76 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 355.13 | — | 344 | 36 | 219 | 89 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.e.14 | — | 335 | 29 | 245 | 61 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a | — | 320 | 29 | 186 | 105 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 420.3 | — | 312 | 31 | 264 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 420.1.a | — | 310 | 44 | 264 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 377.2.b | — | 307 | 25 | 202 | 80 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.5 | — | 265 | 28 | 162 | 75 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 260 | 13 | 181 | 66 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 359.3.d | — | 259 | 38 | 161 | 60 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.a | Play Effects | 254 | 28 | 184 | 42 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.2.a | — | 249 | 23 | 173 | 53 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 117 | — | 248 | 35 | 141 | 72 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 141.1.a.1 | Units | 243 | 13 | 183 | 47 | `docs/tasks/task-43-static.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` |
| 340.1 | — | 240 | 48 | 159 | 33 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |

## Toutes les règles citées

Par numéro. `S` / `D` / `H` sont les trois natures ; la colonne « Fichiers » en nomme au plus trois, et jamais une ligne — un numéro de ligne bouge à chaque paragraphe ajouté, donc un rapport ligne à ligne serait rouge en permanence. Le détail complet est dans `--format=json`, qui n'est pas suivi.

| Règle | Nom | Total | S | D | H | Fichiers |
|---|---|---|---|---|---|---|
| 000 | Golden and Silver Rules | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatGesturesTest.php` |
| 001 | Golden Rule | 2 | 0 | 0 | 2 | `docs/tasks/one-piece/E4-compilateur/5.1.15-op-12.md`, `docs/tasks/one-piece/E4-compilateur/5.1.16-op-13.md` |
| 002 | — | 57 | 2 | 51 | 4 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 052 | Card | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 053.1 | — | 3 | 2 | 1 | 0 | `tests/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParserTest.php`, `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php` |
| 054 | — | 18 | 1 | 10 | 7 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 054.1 | — | 189 | 24 | 140 | 25 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 054.2 | — | 52 | 6 | 32 | 14 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveRestrictionTest.php`,… |
| 056 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 056.2 | — | 26 | 4 | 10 | 12 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`,… |
| 100 | Game Concepts | 26 | 1 | 0 | 25 | `docs/tasks/one-piece/E5-moteur/5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md`,… |
| 101 | Deck Construction | 52 | 1 | 5 | 46 | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md`, `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`,… |
| 102 | — | 29 | 0 | 3 | 26 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 103 | — | 26 | 4 | 14 | 8 | `src/Plugin/Riftbound/Game/Decision/Information/InformationBox.php`, `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`,… |
| 103.1 | — | 18 | 0 | 2 | 16 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 103.2 | — | 24 | 4 | 15 | 5 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.2.a | — | 4 | 0 | 1 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 103.2.b | — | 42 | 6 | 22 | 14 | `docs/tasks/one-piece/E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md`,… |
| 103.2.b.1 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 103.2.b.2 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.2.b.3 | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.2.b.4 | — | 14 | 1 | 12 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 103.2.b.5 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 103.2.b.6 | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.3 | A Main Deck of at least 40 cards | 49 | 3 | 39 | 7 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundNamingChoice.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php` |
| 103.3.a | Chosen Champion | 26 | 1 | 22 | 3 | `src/Plugin/Riftbound/Kpi/RiftboundComboKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-combo.md`, `docs/getdesign.md` |
| 103.3.a.1 | — | 37 | 1 | 33 | 3 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php`,… |
| 103.3.a.2 | — | 32 | 5 | 26 | 1 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`,… |
| 103.3.a.3 | — | 21 | 3 | 17 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`,… |
| 103.3.b | — | 68 | 5 | 60 | 3 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `docs/getdesign.md` |
| 103.3.b.1 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Service/RiftboundCorpusLegalityTest.php`, `.agent/database.md` |
| 103.3.b.2 | — | 5 | 0 | 4 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.3.c | — | 3 | 0 | 2 | 1 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 103.3.d | — | 8 | 1 | 5 | 2 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.3.d.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md`,… |
| 103.3.d.2 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `docs/rules-diff-2026-10-09.md`,… |
| 103.3.d.3 | — | 3 | 1 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 103.3.e | — | 15 | 3 | 11 | 1 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php`, `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`,… |
| 103.4 | Rune Deck | 14 | 1 | 9 | 4 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.4.a | — | 31 | 2 | 27 | 2 | `src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md`,… |
| 103.4.a.1 | — | 15 | 0 | 14 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 103.4.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 103.5 | Battlefields | 7 | 0 | 6 | 1 | `docs/etude/notes/2026-10-21-decouverte-de-jeux-et-bibliotheque-de-plays.md`, `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 103.5.a | — | 5 | 0 | 4 | 1 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 103.5.b | — | 5 | 0 | 4 | 1 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 103.5.c | — | 15 | 4 | 10 | 1 | `src/Plugin/Riftbound/Service/DeckBuild/RiftboundDeckMutator.php`, `docs/rules-diff-2026-10-09.md`,… |
| 104 | Setup | 20 | 0 | 5 | 15 | `docs/tasks/task-112-le-power-universel.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-29-capacites-activees.md` |
| 105 | — | 23 | 0 | 2 | 21 | `docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md`,… |
| 106 | — | 45 | 3 | 23 | 19 | `docs/etude/dictionnaire-termes.md`, `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 107 | The Board | 53 | 4 | 30 | 19 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`, `docs/etude/dictionnaire-termes.md`,… |
| 107.1 | Bases | 15 | 2 | 9 | 4 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 107.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 107.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php` |
| 107.1.c | Permanents | 24 | 4 | 19 | 1 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 107.1.d | Permanents | 121 | 8 | 84 | 29 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 107.2 | Battlefield Zone | 26 | 2 | 17 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundCardLocator.php`, `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`,… |
| 107.2.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 107.2.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Trigger/EventFact.php`, `src/Plugin/Riftbound/document/boardgame.md` |
| 107.2.c | Battlefields | 14 | 1 | 9 | 4 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `docs/tasks/phase-3/E2-chaine-offline/1.6-preconditionvariable.md`,… |
| 107.3 | Facedown Zones | 25 | 0 | 14 | 11 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 107.3.a | — | 29 | 0 | 27 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 107.3.b | — | 39 | 9 | 23 | 7 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php`,… |
| 107.3.b.1 | — | 35 | 4 | 22 | 9 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 107.3.b.2 | — | 6 | 0 | 1 | 5 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 107.3.c | — | 65 | 10 | 44 | 11 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.d | — | 13 | 0 | 9 | 4 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 107.3.e | — | 10 | 0 | 8 | 2 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 107.3.f | — | 25 | 2 | 18 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 107.4 | Legend Zone | 47 | 1 | 37 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.a | — | 1 | 0 | 1 | 0 | `tests/Api/GameSessionActivateTest.php` |
| 107.4.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php` |
| 107.4.c | — | 14 | 0 | 9 | 5 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-32-plateau-activer-equiper.md`,… |
| 107.4.d | — | 31 | 1 | 16 | 14 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php` |
| 107.4.d.1 | — | 9 | 0 | 0 | 9 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 107.4.d.2 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 108 | Non-Board Zones | 45 | 4 | 20 | 21 | `docs/tasks/task-109-le-parseur-du-reglement-riftbound-redescend-dans-son-plugin.md`,… |
| 108.1 | The Chain | 11 | 0 | 11 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 108.1.b | — | 14 | 1 | 7 | 6 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`,… |
| 108.2 | Trashes | 41 | 6 | 28 | 7 | `src/Plugin/Riftbound/Game/Effect/PlacementDestination.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 108.2.a | — | 75 | 7 | 56 | 12 | `src/Plugin/Riftbound/Service/GameSetup/PlacementShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.2.b | — | 24 | 6 | 7 | 11 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.2.d | — | 122 | 8 | 89 | 25 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscardCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php`,… |
| 108.3 | Champion Zones | 32 | 3 | 20 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `docs/tasks/task-43-static.md` |
| 108.3.b | — | 5 | 0 | 4 | 1 | `docs/tasks/phase-3/E3-evaluateur/2.3-expectedincomereader.md`, `src/Plugin/Riftbound/Game/Decision/Evaluation/ExpectedIncomeReader.php`,… |
| 108.3.c | — | 10 | 0 | 6 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.c.1 | — | 20 | 3 | 11 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 108.3.d | — | 55 | 0 | 46 | 9 | `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.3.e | — | 41 | 5 | 26 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjectionPublicZonesTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 108.4 | Main Deck Zones | 14 | 1 | 9 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 108.4.d | — | 14 | 1 | 9 | 4 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `docs/etude/fiches/06-bilan.md` |
| 108.4.e | — | 14 | 0 | 10 | 4 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/phase-3/E1-etage-information/5.2-le-test-d-invariance.md`, `docs/etude/fiches/06-bilan.md` |
| 108.5 | Rune Deck Zones | 23 | 3 | 14 | 6 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `src/Plugin/Riftbound/Game/Effect/Condition/OwnZoneIsEmpty.php`,… |
| 108.5.d | — | 13 | 0 | 10 | 3 | `docs/tasks/phase-3/E1-etage-information/5.2-le-test-d-invariance.md`, `src/Plugin/Riftbound/Game/Decision/Information/InformationBox.php`,… |
| 108.6 | Banishments | 24 | 2 | 13 | 9 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 108.6.a | — | 7 | 0 | 4 | 3 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 108.6.c | — | 6 | 0 | 5 | 1 | `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md`, `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md`,… |
| 108.6.d | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/.agent/routing.md` |
| 108.6.e | — | 18 | 2 | 15 | 1 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatStateView.php`,… |
| 108.7 | The Hand | 236 | 30 | 159 | 47 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 108.7.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 108.7.c | — | 10 | 0 | 10 | 0 | `src/Plugin/Riftbound/Game/Decision/Information/InformationBox.php`, `docs/etude/fiches/06-bilan.md`,… |
| 108.7.e | — | 18 | 1 | 13 | 4 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `docs/etude/fiches/05-3-3-efficacite-stocks-et-flux.md`,… |
| 108.7.f | — | 1 | 0 | 0 | 1 | `docs/tasks/task-97-choisir-un-joueur.md` |
| 109 | — | 19 | 2 | 8 | 9 | `docs/etude/fiches/06-bilan.md`, `docs/tasks/phase-3/E3-evaluateur/1.2-les-lectures-par-lieu-statereading-scinde.md`,… |
| 109.2 | — | 19 | 0 | 11 | 8 | `docs/tasks/phase-3/E3-evaluateur/1.1-publicfacts-porte-la-might-courante-et-l-etat-des-runes.md`,… |
| 110 | Setup Process | 39 | 6 | 17 | 16 | `docs/getdesign.md`, `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`,… |
| 111 | — | 36 | 2 | 7 | 27 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md`,… |
| 112 | — | 23 | 2 | 8 | 13 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-126-un-cout-optionnel-composite.md`, `docs/getdesign.md` |
| 113 | — | 36 | 0 | 3 | 33 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 113.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 114 | — | 26 | 1 | 10 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 115 | — | 50 | 2 | 29 | 19 | `docs/tasks/journal-plans-24-a-34.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetup.php` |
| 115.1.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 115.1.c | — | 27 | 3 | 16 | 8 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 115.2 | — | 7 | 0 | 5 | 2 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 116 | — | 55 | 8 | 28 | 19 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundGameSetupTest.php`,… |
| 117 | — | 248 | 35 | 141 | 72 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 117.1 | — | 85 | 20 | 51 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionActionControllerTest.php`,… |
| 117.2 | — | 25 | 6 | 17 | 2 | `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`, `src/Plugin/Riftbound/Game/Action/Draw.php`,… |
| 117.3 | — | 30 | 3 | 24 | 3 | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`, `tests/Plugin/Riftbound/Game/Action/PerformMulliganTest.php`,… |
| 118 | — | 65 | 9 | 26 | 30 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-08-historique-replay-whatif.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php` |
| 119 | Game Objects | 49 | 3 | 28 | 18 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 120 | — | 19 | 0 | 0 | 19 | `docs/tasks/task-124-la-pile-de-continuations.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`,… |
| 121 | — | 20 | 1 | 1 | 18 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 122 | — | 7 | 0 | 0 | 7 | `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`,… |
| 123 | Game Objects | 11 | 0 | 0 | 11 | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`, `docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md`,… |
| 124 | — | 121 | 26 | 79 | 16 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 124.1 | — | 260 | 13 | 181 | 66 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 124.2 | — | 13 | 0 | 12 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 125 | Cards | 17 | 0 | 1 | 16 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 126 | — | 28 | 0 | 0 | 28 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 127 | Ownership | 16 | 1 | 3 | 12 | `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md`,… |
| 127.1 | — | 154 | 23 | 102 | 29 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 128 | Privacy | 44 | 0 | 20 | 24 | `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 128.3 | Secret | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Decision/Information/InformationBox.php` |
| 128.4 | Private | 15 | 2 | 11 | 2 | `src/Plugin/Riftbound/.agent/plateau.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php`,… |
| 128.6 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 129 | Back Side | 26 | 0 | 1 | 25 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 129.4 | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`, `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 130 | Front Side | 14 | 0 | 1 | 13 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 131 | Cost | 26 | 0 | 3 | 23 | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 131.2 | Energy | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/CostDimension.php`, `docs/tasks/phase-3/E2-chaine-offline/1.7-reservation.md`,… |
| 131.3 | Power | 13 | 1 | 5 | 7 | `docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md`,… |
| 132 | Name | 43 | 0 | 8 | 35 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 132.1 | — | 39 | 0 | 28 | 11 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`,… |
| 132.3 | — | 15 | 0 | 11 | 4 | `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md`, `docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md`,… |
| 132.4 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`, `docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md` |
| 133 | Category | 3 | 0 | 0 | 3 | `docs/tasks/phase-3/E3-evaluateur/1.2-les-lectures-par-lieu-statereading-scinde.md`,… |
| 133.3 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Game/Effect/Condition/ShowedOff.php`,… |
| 133.3.a | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 133.4 | Main Deck Cards | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md` |
| 133.4.a.2 | Unit | 15 | 1 | 8 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`,… |
| 133.5.a | Runes | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 133.7.a | Champion | 20 | 2 | 13 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RadianceBattlefieldsTest.php`,… |
| 133.7.b | Signature | 12 | 0 | 4 | 8 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 133.8 | Tags | 11 | 0 | 8 | 3 | `src/Plugin/Riftbound/Game/Play/OfferedAdditionalCost.php`, `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`,… |
| 133.8.a | Tags | 64 | 6 | 40 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 134 | Domain | 14 | 0 | 3 | 11 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 135 | Rules Text | 23 | 0 | 2 | 21 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 135.2.b | Instructions | 33 | 1 | 24 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-81-les-couts-en-resolution.md`,… |
| 135.2.b.5.a | — | 1 | 0 | 1 | 0 | `docs/getdesign.md` |
| 135.2.b.5.b | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 135.2.b.7 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 135.2.d.3 | — | 14 | 0 | 11 | 3 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`,… |
| 135.2.e.5 | — | 95 | 10 | 57 | 28 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.5.a | — | 10 | 0 | 7 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 135.2.e.5.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 135.2.e.6 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `src/Plugin/Riftbound/Game/Play/CardCost.php` |
| 135.2.e.6.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 135.2.e.6.c | — | 48 | 6 | 39 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/Play/CardCost.php`,… |
| 135.4 | — | 18 | 2 | 12 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 136 | Effect Text | 90 | 5 | 41 | 44 | `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.1 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Chain/AbilitySection.php`, `docs/tasks/task-20-effect-text-et-might-bonus.md`,… |
| 136.2 | — | 4 | 0 | 3 | 1 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php`,… |
| 136.2.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 136.2.b | — | 82 | 5 | 55 | 22 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 136.2.c | — | 60 | 5 | 47 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 136.2.d | — | 49 | 1 | 27 | 21 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 137 | Might Bonus | 87 | 4 | 52 | 31 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`,… |
| 137.1 | — | 25 | 1 | 19 | 5 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.2 | — | 34 | 2 | 27 | 5 | `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php`, `src/Plugin/Riftbound/Game/Layers/PrintedCharacteristics.php`,… |
| 137.3 | — | 57 | 2 | 42 | 13 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 137.3.a | — | 21 | 1 | 15 | 5 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 137.3.b | — | 8 | 0 | 5 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 138 | Flavor Text | 13 | 0 | 0 | 13 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 139 | Illustration | 18 | 0 | 0 | 18 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 140 | Units | 18 | 0 | 4 | 14 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 141 | Unit is | 16 | 0 | 3 | 13 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 141.1 | — | 57 | 7 | 47 | 3 | `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`, `src/Plugin/Riftbound/Game/Layers/FriendlyGrant.php`,… |
| 141.1.a.1 | Units | 243 | 13 | 183 | 47 | `docs/tasks/task-43-static.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 141.1.a.4 | Units | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 142 | Damage | 43 | 5 | 14 | 24 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 142.2 | Damage | 12 | 2 | 7 | 3 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 142.3 | Damage | 4 | 0 | 0 | 4 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`,… |
| 142.4 | Damage | 10 | 0 | 5 | 5 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.a | Lethal Damage | 3 | 0 | 2 | 1 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 142.4.b | Lethal Damage | 185 | 13 | 126 | 46 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 142.4.c | — | 34 | 2 | 28 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderPlayAndDamageTest.php`,… |
| 142.5 | Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 143 | Units | 45 | 3 | 5 | 37 | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md`,… |
| 143.1 | Tag | 17 | 3 | 10 | 4 | `tests/Api/GameSessionBattlefieldsTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/.agent/routing.md` |
| 143.2 | Might | 43 | 6 | 15 | 22 | `docs/tasks/phase-3/E3-evaluateur/1.2-les-lectures-par-lieu-statereading-scinde.md`, `src/Plugin/Riftbound/Game/Decision/Scoring/StateReading.php`,… |
| 143.2.a | — | 5 | 0 | 3 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 143.2.a.1 | — | 8 | 0 | 4 | 4 | `docs/tasks/phase-3/E3-evaluateur/1.1-publicfacts-porte-la-might-courante-et-l-etat-des-runes.md`,… |
| 143.2.b | — | 9 | 0 | 3 | 6 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 143.2.c | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 143.2.c.1 | — | 9 | 1 | 7 | 1 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php` |
| 143.3 | Units | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php` |
| 143.3.a | — | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 143.3.b | Damage | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php` |
| 143.3.b.2 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 143.4 | Units | 1 | 0 | 1 | 0 | `tests/Api/GameSessionShowdownTest.php` |
| 143.4.a | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 143.5 | Units | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 143.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 143.5.b | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 144 | Units | 164 | 22 | 98 | 44 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 144.1 | — | 19 | 2 | 13 | 4 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 144.1.a | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.b | — | 3 | 1 | 2 | 0 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.1.c | — | 17 | 0 | 12 | 5 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 144.2 | Exhausting | 55 | 3 | 34 | 18 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 144.3 | — | 95 | 8 | 48 | 39 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.3.a | — | 11 | 2 | 7 | 2 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`,… |
| 144.3.b | — | 5 | 0 | 3 | 2 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.3.c | — | 34 | 2 | 27 | 5 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.4 | — | 114 | 9 | 69 | 36 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 144.4.a | Units | 39 | 5 | 25 | 9 | `tests/Api/GameSessionMoveCompletedTest.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 144.4.a.1 | Units | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` |
| 144.4.b | Units | 30 | 4 | 19 | 7 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 144.4.c | Ganking | 2 | 0 | 1 | 1 | `docs/tasks/task-76-is-stunned-et-cant-move-it.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 144.4.c.1 | Units | 34 | 2 | 23 | 9 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 145 | Units | 16 | 0 | 1 | 15 | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 145.2 | — | 27 | 4 | 17 | 6 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 146 | Units | 11 | 0 | 0 | 11 | `docs/tasks/cyberpunk/E11-moteur-rust/2.1-les-faits-et-leur-application.md`,… |
| 146.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 147 | Gear | 9 | 0 | 0 | 9 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 148 | Gear | 29 | 1 | 3 | 25 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 148.1.a.1 | Gear | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php`,… |
| 148.1.a.2 | Gear | 6 | 0 | 4 | 2 | `src/Plugin/Riftbound/Game/Decision/Belief/SeatPublicFacts.php`,… |
| 148.1.a.4 | Gear | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 148.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` |
| 149 | Gear | 14 | 0 | 3 | 11 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 149.1 | Gear | 19 | 3 | 10 | 6 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 149.2 | Gear | 59 | 8 | 39 | 12 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 149.3 | — | 69 | 6 | 31 | 32 | `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md`,… |
| 150 | Gear | 51 | 4 | 11 | 36 | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`,… |
| 150.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php` |
| 150.2 | Equipment | 153 | 13 | 120 | 20 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 150.3 | Equipment | 4 | 2 | 0 | 2 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 150.4 | Equipment | 16 | 2 | 12 | 2 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 151 | Gear | 39 | 0 | 2 | 37 | `docs/tasks/journal-plans-24-a-34.md`,… |
| 151.1 | Activated Abilities | 1 | 0 | 0 | 1 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` |
| 151.2 | — | 22 | 2 | 14 | 6 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 152 | Gear | 11 | 0 | 0 | 11 | `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md`, `docs/tasks/cyberpunk/E11-moteur-rust/3.21-les-verbes-de-zone.md`,… |
| 152.1 | — | 6 | 0 | 4 | 2 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Game/Battlefield.php`,… |
| 152.2 | Non-Unit Gear | 20 | 3 | 7 | 10 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 153 | Spells | 7 | 1 | 1 | 5 | `docs/tasks/journal-plans-24-a-34.md`, `src/Plugin/Riftbound/Ast/Index/Classification/Cadence.php`,… |
| 154 | — | 15 | 0 | 2 | 13 | `docs/tasks/journal-plans-24-a-34.md`,… |
| 155 | — | 19 | 0 | 1 | 18 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`,… |
| 156 | — | 14 | 0 | 0 | 14 | `docs/tasks/journal-plans-24-a-34.md`,… |
| 157 | — | 25 | 0 | 0 | 25 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 158 | — | 19 | 0 | 0 | 19 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-41-empower.md`, `docs/tasks/task-43-static.md` |
| 158.2 | — | 26 | 1 | 19 | 6 | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md` |
| 159 | — | 21 | 0 | 0 | 21 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 159.2.a | Action | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.a.1 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b | Reaction | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 159.2.b.3 | — | 1 | 1 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json` |
| 160 | Runes | 41 | 0 | 2 | 39 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 161 | Rune | 28 | 0 | 1 | 27 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 161.1.a | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Ast/Index/Classification/ResourceDurability.php`, `src/Plugin/Riftbound/Ast/Index/Classification/ResourceSource.php`,… |
| 161.2.b | — | 19 | 0 | 10 | 9 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 162 | Runes | 22 | 0 | 0 | 22 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 163 | Runes | 41 | 2 | 20 | 19 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 163.1 | Energy | 43 | 5 | 32 | 6 | `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 163.1.a | Energy | 22 | 2 | 17 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `docs/tasks/task-66-filtre-multi-domaines.md`, `docs/getdesign.md` |
| 163.2 | Power | 32 | 3 | 23 | 6 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`, `tests/Api/GameSessionActivateTest.php`,… |
| 163.2.a | Power | 36 | 1 | 29 | 6 | `src/Plugin/Riftbound/Game/Action/AddAbility.php`, `src/Plugin/Riftbound/Ast/Index/Classification/ResourceForm.php`,… |
| 163.2.a.1 | Power | 1 | 0 | 0 | 1 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` |
| 163.2.b | — | 111 | 5 | 66 | 40 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `tests/Plugin/Riftbound/Game/UniversalPowerTest.php`,… |
| 164 | Basic Runes | 43 | 0 | 5 | 38 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 164.1 | — | 49 | 4 | 17 | 28 | `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 164.2 | — | 138 | 1 | 100 | 37 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md`,… |
| 164.2.a | — | 145 | 22 | 102 | 21 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 164.2.b | — | 183 | 16 | 116 | 51 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 164.2.b.1 | — | 28 | 6 | 20 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php`, `tests/Plugin/Riftbound/Game/Play/PaymentSolverTest.php`,… |
| 165 | — | 40 | 0 | 3 | 37 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 166 | — | 51 | 0 | 12 | 39 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 166.1 | — | 19 | 1 | 18 | 0 | `docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md`, `docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md`,… |
| 166.2 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`, `docs/getdesign.md`,… |
| 166.3 | Energy | 25 | 2 | 21 | 2 | `src/Plugin/Riftbound/.agent/routing.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 167 | — | 48 | 1 | 25 | 22 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 167.1 | — | 8 | 3 | 4 | 1 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/tasks/phase-3/E3-evaluateur/1.14-linecostvector-et-linecostdimension.md`,… |
| 168 | — | 31 | 1 | 5 | 25 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 169 | Battlefields | 29 | 0 | 3 | 26 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 170 | Battlefields | 41 | 0 | 0 | 41 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 170.2.b | Battlefields | 10 | 3 | 7 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md`,… |
| 170.4 | Battlefields | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 170.11 | Battlefields | 4 | 0 | 2 | 2 | `docs/tasks/task-122-trois-formes-de-passive.md`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 170.11.a | Battlefields | 74 | 8 | 55 | 11 | `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 170.11.b | Battlefields | 22 | 2 | 15 | 5 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`, `src/Plugin/Riftbound/Game/Trigger/EventFact.php`,… |
| 170.11.c | Battlefields | 65 | 10 | 42 | 13 | `src/Plugin/Riftbound/Game/Effect/Condition/AnOpenBattlefieldExists.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 171 | Battlefields | 77 | 1 | 2 | 74 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 172 | — | 22 | 0 | 7 | 15 | `docs/tasks/task-173-designer-partout.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 173 | Legends | 11 | 0 | 1 | 10 | `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`,… |
| 174 | Legends | 12 | 0 | 2 | 10 | `docs/tasks/task-172-le-panneau-des-reponses.md`, `docs/etude/fiches/06-bilan.md`,… |
| 174.2 | Legends | 21 | 0 | 21 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.2.a | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.2.b | Legends | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 174.3 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.4 | Legends | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md` |
| 174.5 | Legends | 2 | 0 | 0 | 2 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` |
| 174.6 | Legends | 12 | 1 | 5 | 6 | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`,… |
| 174.7 | Legends | 4 | 0 | 0 | 4 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`,… |
| 174.8 | — | 17 | 2 | 5 | 10 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 175 | Legends | 13 | 0 | 0 | 13 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 176 | Legends | 7 | 0 | 1 | 6 | `docs/tasks/task-178-les-retours-du-test-en-live.md`,… |
| 177 | — | 12 | 0 | 0 | 12 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/cyberpunk/E6-design-de-l-analyse/README.md`, `docs/tasks/task-172-le-panneau-des-reponses.md` |
| 178 | Game Objects | 8 | 0 | 1 | 7 | `docs/adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md`, `docs/tasks/cyberpunk/E11-moteur-rust/3.22-les-verbes-du-terrain.md`,… |
| 178.1.a.1 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceEntryFactsTest.php` |
| 178.1.a.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 179 | Tokens | 69 | 0 | 18 | 51 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 180 | Tokens | 38 | 0 | 7 | 31 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 181 | — | 32 | 0 | 0 | 32 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 182 | — | 35 | 1 | 4 | 30 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 183 | — | 34 | 1 | 5 | 28 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 184 | — | 21 | 0 | 0 | 21 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 184.1 | — | 45 | 5 | 19 | 21 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `tests/Plugin/Riftbound/Game/Action/CreateTokenTest.php` |
| 184.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 184.3 | — | 11 | 1 | 8 | 2 | `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`, `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 185 | — | 29 | 1 | 7 | 21 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 185.1 | — | 61 | 10 | 42 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 185.1.a | — | 11 | 2 | 7 | 2 | `docs/tasks/phase-3/E3-evaluateur/1.1.1-un-jeton-en-base-est-une-unite-pour-les-faits-publics.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 185.1.b | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php` |
| 185.2.a | — | 20 | 3 | 11 | 6 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-140-un-sort-remise-son-propre-cout.md`,… |
| 185.2.b | — | 8 | 0 | 7 | 1 | `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php`,… |
| 185.2.d | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Command/RiftboundReportAstGapsCommand.php`,… |
| 185.2.e | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Action/Recycle.php` |
| 185.3.a | — | 5 | 0 | 3 | 2 | `docs/tasks/task-55-create-token.md`, `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/Action/CreateToken.php` |
| 185.3.a.1 | — | 9 | 1 | 5 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 185.3.a.2 | — | 6 | 1 | 3 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundCreateTokenTest.php`,… |
| 185.3.b | — | 2 | 0 | 1 | 1 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php` |
| 186 | — | 35 | 1 | 10 | 24 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 186.1 | — | 108 | 8 | 75 | 25 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`,… |
| 187 | — | 104 | 2 | 46 | 56 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 187.1 | — | 51 | 8 | 21 | 22 | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md`,… |
| 187.2 | — | 10 | 2 | 5 | 3 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 187.3 | — | 4 | 1 | 0 | 3 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 187.4 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` |
| 187.5 | — | 37 | 5 | 17 | 15 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 187.6 | — | 29 | 5 | 17 | 7 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 187.7 | — | 14 | 4 | 7 | 3 | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 187.8 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.9 | — | 29 | 3 | 23 | 3 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksHundredFortyFourToHundredSixtyThreeTest.php`,… |
| 187.10 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/CARDAST.md`, `tests/Plugin/Riftbound/Ast/SemanticCompletenessTest.php` |
| 187.11 | — | 8 | 3 | 0 | 5 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `tests/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommandTest.php`,… |
| 187.12 | — | 60 | 8 | 33 | 19 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 188 | Control | 34 | 1 | 23 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 189 | Control | 139 | 21 | 88 | 30 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 190 | Battlefields | 34 | 0 | 10 | 24 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 190.1 | Control | 3 | 0 | 0 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` |
| 190.2 | Control | 65 | 13 | 37 | 15 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 190.2.a | — | 5 | 0 | 1 | 4 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 190.2.b | — | 83 | 11 | 55 | 17 | `src/Plugin/Riftbound/Game/Decision/Belief/PublicFacts.php`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 190.3 | Control | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/tasks/task-31-card-scorer.md`,… |
| 190.3.a | Contested | 16 | 1 | 12 | 3 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-130-le-controle-qui-change.md`,… |
| 190.3.a.1 | Units | 68 | 9 | 44 | 15 | `docs/tasks/task-31-card-scorer.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md` |
| 190.3.a.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 190.3.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 190.4 | Control | 16 | 0 | 11 | 5 | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 190.4.a | — | 35 | 5 | 24 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RadianceGroupTriggerAndControlTest.php`,… |
| 190.4.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php` |
| 190.4.c | — | 32 | 3 | 20 | 9 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 190.5 | Control | 16 | 0 | 12 | 4 | `docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md`,… |
| 190.6 | Control | 50 | 10 | 20 | 20 | `tests/Plugin/Riftbound/Service/GameSetup/VendettaBattlefieldsTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 190.6.a | — | 54 | 7 | 30 | 17 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 190.6.b | — | 33 | 3 | 12 | 18 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 190.6.c | — | 119 | 17 | 67 | 35 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 190.6.d | — | 52 | 8 | 27 | 17 | `src/Plugin/Riftbound/Game/Effect/Condition/ThisBattlefieldIsControlled.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 191 | Everything Else | 15 | 0 | 2 | 13 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 191.1 | — | 7 | 0 | 2 | 5 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`,… |
| 191.2 | — | 14 | 3 | 6 | 5 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`,… |
| 191.3 | — | 20 | 3 | 13 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Plugin/Riftbound/Service/GameSetup/MysticReversalNewChoicesTest.php`,… |
| 191.3.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.3.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.3.c | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.4 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 191.4.a | — | 4 | 0 | 1 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md`,… |
| 191.4.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.4.c | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.4.d | — | 3 | 0 | 1 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/rules-diff-2026-10-09.md` |
| 191.5 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 191.5.a | — | 4 | 1 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 191.5.a.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 191.5.a.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 191.5.b | — | 5 | 0 | 4 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 191.5.c | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 191.5.d | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 191.5.e | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 192 | — | 17 | 0 | 0 | 17 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 193 | Winning | 14 | 0 | 0 | 14 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 194 | — | 92 | 11 | 20 | 61 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 194.1.a | Holding | 5 | 0 | 3 | 2 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `docs/rules-diff-2026-10-09.md`,… |
| 194.1.b | Conquering | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReader.php` |
| 194.1.c | Spells, Triggered Abilities | 74 | 14 | 32 | 28 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 194.1.d | — | 5 | 2 | 2 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`,… |
| 194.2 | — | 28 | 6 | 17 | 5 | `docs/getdesign.md`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 194.2.a | — | 3 | 0 | 3 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.2.b | — | 8 | 0 | 8 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/document/boardgame.md` |
| 194.3 | — | 36 | 2 | 24 | 10 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md`,… |
| 194.3.a | — | 40 | 2 | 32 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldPassivesTest.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 194.4 | — | 9 | 0 | 6 | 3 | `docs/tasks/phase-3/E2-chaine-offline/1.6.1-publicfacts-porte-le-tour-le-score-et-le-tenant-d-un-champ-de-bataille.md`,… |
| 195 | — | 43 | 5 | 15 | 23 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 196 | — | 20 | 2 | 2 | 16 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 197 | Locations | 22 | 1 | 7 | 14 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 198 | Locations | 21 | 0 | 2 | 19 | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 198.1 | Locations | 39 | 5 | 27 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 198.2 | — | 19 | 6 | 13 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/ZoneAsPerimeterTest.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 199 | — | 27 | 0 | 1 | 26 | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 199.1 | — | 58 | 2 | 45 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 200 | Locations | 37 | 0 | 0 | 37 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 201 | Costs | 30 | 0 | 4 | 26 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 202 | — | 8 | 0 | 0 | 8 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 203 | Costs | 11 | 1 | 3 | 7 | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md`, `src/Plugin/Riftbound/Game/Decision/Chain/LineCostDimension.php`,… |
| 203.3 | — | 9 | 1 | 4 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 204 | Costs | 16 | 0 | 1 | 15 | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md`,… |
| 204.1 | Base Costs | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`,… |
| 204.1.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 204.1.c | — | 12 | 1 | 8 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 204.2 | Additional Costs | 77 | 7 | 46 | 24 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 204.2.a | Additional Costs | 23 | 2 | 6 | 15 | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md`,… |
| 204.3 | Costs within Instructions | 39 | 1 | 23 | 15 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 204.3.a | — | 86 | 20 | 54 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 204.4 | Applied Costs | 33 | 0 | 24 | 9 | `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`,… |
| 204.4.a | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`,… |
| 204.4.b | Applied Costs | 35 | 8 | 23 | 4 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`,… |
| 204.4.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 204.4.c | — | 35 | 10 | 19 | 6 | `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`,… |
| 205 | — | 16 | 0 | 2 | 14 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 206 | — | 108 | 19 | 40 | 49 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 206.1 | — | 63 | 11 | 35 | 17 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 302 | — | 16 | 4 | 10 | 2 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`, `src/Plugin/Riftbound/Game/Decision/Belief/PublicTurn.php`,… |
| 303 | — | 57 | 8 | 33 | 16 | `tests/Api/GameSessionShowdownGustTest.php`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/ReplaysSession303.php` |
| 303.2.a | — | 83 | 8 | 57 | 18 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 304 | — | 58 | 13 | 39 | 6 | `src/Plugin/Riftbound/Game/Effect/Condition/PhaseIs.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 305 | — | 139 | 29 | 78 | 32 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`,… |
| 306 | — | 14 | 3 | 6 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 307 | — | 6 | 1 | 3 | 2 | `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`, `docs/getdesign.md`,… |
| 308 | — | 16 | 1 | 11 | 4 | `src/Plugin/Riftbound/Game/Play/PurposeClause.php`, `docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md`,… |
| 308.1 | — | 51 | 2 | 31 | 18 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 308.1.a | — | 71 | 9 | 43 | 19 | `tests/Api/GameSessionShowdownTest.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 308.2 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 309 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`,… |
| 309.1 | — | 18 | 4 | 14 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 309.1.a | — | 35 | 3 | 16 | 16 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 309.2 | — | 5 | 2 | 3 | 0 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/TurnState.php` |
| 310 | — | 36 | 2 | 21 | 13 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-11-ux-plateau-v1.md` |
| 310.1 | Neutral Open | 17 | 8 | 7 | 2 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionPlayCardTest.php` |
| 310.1.a | — | 8 | 0 | 5 | 3 | `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`, `docs/tasks/phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md`,… |
| 310.2 | Neutral Closed | 25 | 5 | 16 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundModeChoice.php`, `docs/tasks/task-04-effets-et-triggers.md`,… |
| 310.3 | Showdown Open | 6 | 3 | 3 | 0 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Api/GameSessionShowdownTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 310.4 | Showdown Closed | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/TurnState.php`, `tests/Plugin/Riftbound/Game/BoardgameSerializationTest.php`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 311 | — | 12 | 0 | 6 | 6 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312 | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/getdesign.md`,… |
| 312.1 | Priority | 21 | 7 | 13 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`,… |
| 312.1.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.1.b | — | 59 | 5 | 31 | 23 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 312.1.b.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 312.2.a | — | 21 | 3 | 16 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`,… |
| 312.2.b | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 312.2.c | — | 10 | 2 | 7 | 1 | `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `docs/tasks/journal-plans-24-a-34.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 312.2.d | — | 5 | 1 | 3 | 1 | `docs/getdesign.md`, `docs/PROJECT_GUIDELINES.md`,… |
| 312.3 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313 | — | 9 | 0 | 4 | 5 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 313.1 | Focus | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php` |
| 313.2 | — | 19 | 3 | 14 | 2 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 313.3 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.4 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 313.5 | — | 33 | 3 | 21 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/PriorityAndFocus.php`, `tests/Plugin/Riftbound/Game/PriorityAndFocusTest.php` |
| 314 | — | 14 | 4 | 6 | 4 | `docs/tasks/phase-3/E2-chaine-offline/1.6.1-publicfacts-porte-le-tour-le-score-et-le-tenant-d-un-champ-de-bataille.md`,… |
| 315 | Start of Turn | 36 | 7 | 27 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/getdesign.md`,… |
| 315.1 | — | 7 | 1 | 4 | 2 | `tests/Api/GameSessionAdvanceControllerTest.php`, `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 315.1.b | — | 32 | 4 | 21 | 7 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/phase-3/E3-evaluateur/2.3-expectedincomereader.md`,… |
| 315.2 | — | 27 | 4 | 17 | 6 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 315.2.a | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 315.2.a.1 | — | 28 | 1 | 12 | 15 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `tests/Api/GameSessionTemporaryTest.php` |
| 315.2.b | — | 7 | 0 | 4 | 3 | `docs/getdesign.md`, `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md`,… |
| 315.2.b.2 | — | 16 | 1 | 7 | 8 | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 315.2.b.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 315.3 | — | 10 | 1 | 9 | 0 | `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` |
| 315.3.b | — | 86 | 10 | 64 | 12 | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md`, `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 315.3.b.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundAnalysisWindow.php`, `src/Plugin/Riftbound/document/deck-analyse/verification.md`,… |
| 315.4 | — | 15 | 1 | 7 | 7 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 315.4.b | — | 28 | 2 | 20 | 6 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 315.4.b.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 315.4.b.2 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/tasks/phase-3/E1-etage-information/3.8-beliefservice-extend-et-rebuild.md`,… |
| 316 | Main Phase | 8 | 2 | 1 | 5 | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md`, `docs/tasks/phase-3/E3-evaluateur/1.7-positionphase.md`,… |
| 316.1 | — | 1 | 1 | 0 | 0 | `tests/Api/GameSessionAdvanceControllerTest.php` |
| 316.2 | — | 28 | 0 | 20 | 8 | `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 316.3 | — | 124 | 8 | 84 | 32 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 316.4 | — | 23 | 1 | 8 | 14 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 316.5 | — | 12 | 1 | 9 | 2 | `docs/getdesign.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 316.5.a | — | 22 | 3 | 15 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php`,… |
| 316.5.b | — | 42 | 11 | 26 | 5 | `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 316.6 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md` |
| 316.7 | Combat | 3 | 0 | 1 | 2 | `docs/getdesign.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 316.7.d | — | 5 | 0 | 1 | 4 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/rules-diff-2026-10-09.md`,… |
| 316.7.e | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 316.8 | Showdowns | 1 | 0 | 0 | 1 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` |
| 317 | Ending Phase | 27 | 2 | 22 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`,… |
| 317.1 | — | 27 | 2 | 9 | 16 | `docs/tasks/task-60-emetteurs-de-phase.md`, `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 317.1.a | — | 43 | 2 | 18 | 23 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`, `docs/tasks/task-130-le-controle-qui-change.md` |
| 317.2 | — | 11 | 2 | 7 | 2 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Turn/TurnTaskId.php`,… |
| 317.2.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 317.2.b | — | 26 | 0 | 19 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 317.2.c | — | 187 | 12 | 121 | 54 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 317.2.d | — | 41 | 2 | 36 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`, `docs/getdesign.md` |
| 317.2.e | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php` |
| 317.2.f | — | 9 | 0 | 4 | 5 | `src/Plugin/Riftbound/Game/Action/ExpireTurn.php`, `docs/tasks/task-05-cleanup.md`, `docs/tasks/task-43-static.md` |
| 317.3 | — | 20 | 3 | 14 | 3 | `src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php`,… |
| 318 | Cleanups | 46 | 2 | 30 | 14 | `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/getdesign.md`, `docs/tasks/task-05-cleanup.md` |
| 319 | — | 44 | 2 | 31 | 11 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/getdesign.md` |
| 319.1 | — | 23 | 3 | 18 | 2 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/getdesign.md` |
| 319.2 | — | 19 | 3 | 15 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`,… |
| 319.3 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.4 | — | 9 | 2 | 6 | 1 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.5 | — | 17 | 2 | 12 | 3 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `docs/tasks/task-05-cleanup.md` |
| 319.6 | — | 65 | 7 | 47 | 11 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 319.7 | — | 42 | 3 | 31 | 8 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`,… |
| 319.8 | — | 25 | 1 | 15 | 9 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `docs/tasks/task-37-move-completed.md`,… |
| 320 | — | 13 | 2 | 6 | 5 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 320.1 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 321 | — | 69 | 3 | 50 | 16 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 321.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTimingTest.php` |
| 322 | — | 91 | 9 | 58 | 24 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/CleanupReport.php`,… |
| 322.1 | — | 15 | 1 | 12 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/GameScenarioRunner.php`,… |
| 323 | — | 29 | 0 | 17 | 12 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md` |
| 323.1 | — | 27 | 2 | 16 | 9 | `docs/tasks/task-05-cleanup.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 323.2 | — | 144 | 3 | 95 | 46 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.2.a | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 323.2.b | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.2.c | — | 10 | 1 | 8 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`,… |
| 323.3 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md`,… |
| 323.4 | — | 121 | 7 | 96 | 18 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 323.5 | — | 87 | 2 | 26 | 59 | `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 323.6 | — | 63 | 3 | 36 | 24 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php` |
| 323.6.a | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/phase-3/E3-evaluateur/2.1-stockreader.md`,… |
| 323.7 | — | 53 | 2 | 28 | 23 | `docs/tasks/task-38-jouer-un-gear.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.7.a | — | 12 | 0 | 11 | 1 | `src/Plugin/Riftbound/Game/Battlefield.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.8 | — | 37 | 1 | 25 | 11 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 323.9 | — | 26 | 0 | 13 | 13 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 323.10 | — | 24 | 2 | 15 | 7 | `docs/tasks/task-06-move-combat-showdown.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `src/Plugin/Riftbound/Game/Battlefield.php` |
| 323.10.a | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/rules-diff-2026-10-09.md` |
| 323.11 | — | 37 | 0 | 30 | 7 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 323.12 | — | 39 | 2 | 23 | 14 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 323.13 | — | 43 | 2 | 16 | 25 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 324 | Special Cleanups | 23 | 0 | 13 | 10 | `docs/tasks/task-05-cleanup.md`, `docs/adr/0016-le-cleanup-n-est-pas-un-case-de-phase.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.1 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 324.2 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php`,… |
| 325 | Chains and Showdowns | 13 | 0 | 7 | 6 | `docs/tasks/task-02-chain-priority-focus.md`, `docs/tasks/task-03-process-of-play-et-couts.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 327 | Chains | 6 | 0 | 5 | 1 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 328 | — | 100 | 15 | 65 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 328.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemKind.php` |
| 329 | — | 34 | 0 | 24 | 10 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 329.1 | Pending Items | 4 | 2 | 1 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 329.2 | Chain Items | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`,… |
| 329.3 | — | 41 | 6 | 28 | 7 | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`, `docs/tasks/task-111-legion.md`,… |
| 330 | — | 16 | 5 | 8 | 3 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 330.1 | — | 24 | 1 | 19 | 4 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 330.2 | — | 11 | 3 | 6 | 2 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 331 | — | 10 | 0 | 8 | 2 | `docs/etude/fiches/06-4-7-sequences-et-couts.md`, `docs/etude/fiches/06-bilan.md`, `docs/etude/variables.md` |
| 331.1 | — | 3 | 1 | 1 | 1 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChainView.php`,… |
| 331.1.a | — | 15 | 2 | 8 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 332 | — | 1 | 0 | 0 | 1 | `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md` |
| 333 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 333.1 | Tasks | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 334 | — | 5 | 0 | 1 | 4 | `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`,… |
| 335 | — | 21 | 2 | 15 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 335.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 336 | — | 31 | 4 | 17 | 10 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-29-capacites-activees.md` |
| 337 | Step 1: Finalize | 13 | 0 | 10 | 3 | `docs/tasks/task-02-chain-priority-focus.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.1 | — | 173 | 33 | 124 | 16 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 337.1.a | — | 13 | 3 | 9 | 1 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 337.1.b | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.2 | — | 168 | 14 | 109 | 45 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 337.3 | — | 20 | 3 | 15 | 2 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`,… |
| 337.4 | — | 46 | 10 | 27 | 9 | `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 338 | Step 2: Execute | 3 | 1 | 1 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`,… |
| 338.1 | — | 146 | 17 | 80 | 49 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `tests/Api/GameSessionCpuReactionTest.php` |
| 338.1.a | Play | 123 | 19 | 59 | 45 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`,… |
| 338.1.a.2 | — | 69 | 10 | 44 | 15 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 338.1.a.3 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-12-ux-chaine-reactions.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 338.1.a.4 | — | 22 | 4 | 11 | 7 | `docs/tasks/task-12-ux-chaine-reactions.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 338.1.a.6 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 338.1.a.7 | — | 5 | 1 | 4 | 0 | `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 338.1.b | Pass Priority | 90 | 19 | 51 | 20 | `tests/Api/GameSessionPlaySpellTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 338.1.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Chain/Chain.php` |
| 339 | Step 3: Pass | 34 | 0 | 20 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 339.1 | — | 46 | 5 | 34 | 7 | `src/Plugin/Riftbound/Game/Chain/Chain.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 339.2 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Api/GameSessionPlaySpellTest.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340 | Step 4: Resolve | 33 | 3 | 20 | 10 | `docs/tasks/task-02-chain-priority-focus.md`,… |
| 340.1 | — | 240 | 48 | 159 | 33 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 340.2 | — | 40 | 9 | 22 | 9 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 340.2.a | — | 9 | 0 | 2 | 7 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-02-chain-priority-focus.md` |
| 340.3 | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `tests/Plugin/Riftbound/Game/Chain/ChainProcessTest.php` |
| 340.4 | — | 24 | 4 | 15 | 5 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 341 | Showdowns | 22 | 2 | 10 | 10 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 342 | — | 1 | 0 | 0 | 1 | `docs/tasks/one-piece/E8-graphe-d-interaction/2.1-onepieceinteractionindex.md` |
| 342.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/TurnState.php` |
| 343 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 343.1 | — | 14 | 1 | 7 | 6 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `docs/tasks/task-24-smart-pass-showdown.md`,… |
| 343.1.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 343.1.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-24-smart-pass-showdown.md` |
| 344 | — | 23 | 4 | 11 | 8 | `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 344.1 | — | 21 | 1 | 17 | 3 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceIsInShowdown.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 344.2 | — | 9 | 2 | 7 | 0 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 345 | — | 14 | 3 | 8 | 3 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 346 | — | 14 | 1 | 4 | 9 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 346.1 | — | 34 | 1 | 15 | 18 | `src/Plugin/Riftbound/Game/Chain/ChainProcess.php`, `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-24-smart-pass-showdown.md` |
| 347 | — | 73 | 6 | 48 | 19 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Decision/Showdown/ShowdownActionKind.php`,… |
| 347.1 | Play | 139 | 29 | 55 | 55 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.a | — | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 347.1.b | — | 18 | 1 | 11 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowdownAction.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 347.2 | — | 120 | 26 | 46 | 48 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 347.2.a | — | 36 | 2 | 25 | 9 | `docs/tasks/task-24-smart-pass-showdown.md`, `src/Plugin/Riftbound/Game/Combat/Showdown.php`,… |
| 347.2.b | — | 14 | 2 | 7 | 5 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 348 | — | 26 | 2 | 14 | 10 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 348.1 | — | 13 | 2 | 10 | 1 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 348.2 | — | 28 | 7 | 19 | 2 | `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 348.2.a | — | 14 | 2 | 7 | 5 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 348.2.a.1 | — | 22 | 4 | 9 | 9 | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 349 | Playing Cards | 19 | 1 | 11 | 7 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 350 | — | 3 | 0 | 0 | 3 | `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`,… |
| 350.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 350.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php` |
| 351 | — | 13 | 1 | 9 | 3 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/UnplayableReason.php`,… |
| 351.1 | Permanents | 45 | 17 | 14 | 14 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 351.2 | Spells | 54 | 2 | 27 | 25 | `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md`, `src/Plugin/Riftbound/Ast/Index/ReplayRoute.php`,… |
| 352 | — | 4 | 0 | 0 | 4 | `docs/tasks/ecrans/E2-fiche-de-deck/0.1-ce-que-l-analyse-dans-la-vue-du-deck-demande.md`,… |
| 353 | The Process of Play | 122 | 30 | 68 | 24 | `tests/Plugin/Riftbound/Game/Decision/Scoring/BestScorePolicyTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 354 | — | 55 | 12 | 31 | 12 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 354.1 | — | 35 | 7 | 16 | 12 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`,… |
| 354.2 | — | 21 | 6 | 10 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `tests/Api/GameSessionPlayCardTest.php`, `docs/getdesign.md` |
| 355 | — | 89 | 5 | 51 | 33 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `docs/tasks/task-58-les-choix-de-letape-2.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 355.1 | — | 37 | 1 | 15 | 21 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`,… |
| 355.1.a | — | 24 | 1 | 16 | 7 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 355.2 | — | 177 | 15 | 117 | 45 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/getdesign.md` |
| 355.2.a | — | 249 | 23 | 173 | 53 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 355.2.b | — | 215 | 22 | 148 | 45 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 355.3 | — | 359 | 47 | 221 | 91 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.4 | — | 18 | 0 | 8 | 10 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.4.a | — | 6 | 1 | 3 | 2 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 355.5 | — | 265 | 28 | 162 | 75 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 355.5.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.5.b | — | 105 | 8 | 59 | 38 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`,… |
| 355.6 | Targeting | 40 | 2 | 27 | 11 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 355.7 | — | 27 | 2 | 13 | 12 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Game/Effect/DesignationInstruction.php`,… |
| 355.8 | — | 686 | 82 | 411 | 193 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.9 | — | 216 | 31 | 148 | 37 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 355.9.a | — | 233 | 26 | 166 | 41 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.1 | — | 51 | 5 | 35 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.9.a.2 | — | 108 | 14 | 66 | 28 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.9.a.4 | — | 12 | 1 | 8 | 3 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 355.9.b | — | 231 | 26 | 159 | 46 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`,… |
| 355.9.c | — | 22 | 2 | 13 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 355.10 | — | 16 | 0 | 14 | 2 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` |
| 355.10.a | — | 69 | 4 | 34 | 31 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 355.10.a.1 | — | 2 | 0 | 2 | 0 | `docs/etude/notes/2026-10-21-decouverte-de-jeux-et-bibliotheque-de-plays.md`, `src/Plugin/Riftbound/Game/Decision/Evaluation/ExpectedIncomeReader.php` |
| 355.10.b | — | 140 | 15 | 91 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 355.10.c | — | 62 | 3 | 51 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.10.c.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/task-26-spend-buff.md`,… |
| 355.10.d | — | 223 | 21 | 153 | 49 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.10.d.1 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md`, `docs/tasks/task-56-determiners-self-et-each.md` |
| 355.10.d.2 | — | 178 | 16 | 102 | 60 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionTargetTest.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 355.10.e | — | 78 | 5 | 54 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md`,… |
| 355.10.g | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 355.11 | — | 73 | 13 | 47 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.11.a | — | 7 | 1 | 4 | 2 | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 355.11.b | — | 91 | 18 | 40 | 33 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 355.11.b.1 | — | 36 | 10 | 17 | 9 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`,… |
| 355.12 | — | 129 | 5 | 84 | 40 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 355.13 | — | 344 | 36 | 219 | 89 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 355.14 | Splitting | 51 | 6 | 28 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 355.14.a | — | 6 | 0 | 3 | 3 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.b | — | 13 | 0 | 11 | 2 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.c | — | 31 | 4 | 20 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.e | — | 79 | 19 | 50 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 355.14.f | — | 12 | 4 | 7 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 355.14.g | — | 16 | 1 | 14 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSplitChoice.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h | — | 19 | 1 | 12 | 6 | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.h.1 | — | 7 | 1 | 6 | 0 | `docs/adr/0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.14.i | — | 1 | 0 | 0 | 1 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md` |
| 355.15 | — | 442 | 19 | 354 | 69 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 355.16 | — | 150 | 16 | 77 | 57 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 355.17 | — | 7 | 0 | 2 | 5 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 355.17.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 355.17.b | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 355.18 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 356 | — | 134 | 7 | 93 | 34 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.1 | — | 49 | 0 | 25 | 24 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `docs/tasks/task-88-play-en-resolution.md`, `docs/tasks/task-94-banish-puis-rejouer.md` |
| 356.1.a | — | 55 | 2 | 51 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 356.1.b | — | 73 | 6 | 49 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/CostResolver.php`,… |
| 356.1.b.1 | — | 71 | 9 | 25 | 37 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-94-banish-puis-rejouer.md`,… |
| 356.1.b.2 | — | 47 | 11 | 23 | 13 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 356.1.b.3 | — | 6 | 0 | 2 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 356.1.c | — | 11 | 3 | 3 | 5 | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md`,… |
| 356.2 | — | 147 | 9 | 94 | 44 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a | Mandatory Additional Costs | 4 | 0 | 1 | 3 | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 356.2.a.1 | — | 63 | 3 | 42 | 18 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 356.2.a.2 | — | 73 | 1 | 43 | 29 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 356.2.b | Optional Additional Costs | 93 | 6 | 51 | 36 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md` |
| 356.2.b.1 | — | 179 | 29 | 124 | 26 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 356.3 | — | 85 | 9 | 46 | 30 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4 | — | 210 | 23 | 115 | 72 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.4.a | — | 224 | 29 | 141 | 54 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 356.4.b | — | 84 | 11 | 42 | 31 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 356.4.c | — | 41 | 5 | 17 | 19 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/Game/Play/CostModifier.php`,… |
| 356.4.c.1 | — | 11 | 1 | 6 | 4 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Play/CostResolver.php`,… |
| 356.4.c.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 356.4.d | — | 12 | 1 | 6 | 5 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 356.4.e | — | 53 | 7 | 25 | 21 | `docs/tasks/task-59-remises-et-surcouts-statiques.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 356.4.f | — | 76 | 10 | 54 | 12 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 356.4.f.1 | — | 127 | 12 | 75 | 40 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md`,… |
| 356.4.g | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 356.5 | — | 43 | 2 | 15 | 26 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 356.5.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-94-banish-puis-rejouer.md` |
| 356.6 | — | 67 | 7 | 37 | 23 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `docs/tasks/task-59-remises-et-surcouts-statiques.md`,… |
| 356.7 | Costs | 116 | 4 | 94 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 357 | — | 47 | 3 | 34 | 10 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 357.1 | — | 45 | 15 | 25 | 5 | `src/Plugin/Riftbound/Game/Play/ActivationCosts.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Api/GameSessionPaymentTapTest.php` |
| 357.1.a | — | 30 | 2 | 21 | 7 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 357.2 | — | 405 | 27 | 253 | 125 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 357.2.a | — | 12 | 0 | 5 | 7 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 358 | — | 20 | 3 | 7 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 358.1 | — | 4 | 0 | 3 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 358.2 | — | 121 | 23 | 88 | 10 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 358.3 | — | 3 | 0 | 2 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 358.3.b | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 358.4 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 358.5 | — | 166 | 18 | 97 | 51 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359 | — | 17 | 2 | 9 | 6 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 359.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Cleanup/CleanupTrigger.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2 | — | 38 | 8 | 19 | 11 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-04-effets-et-triggers.md` |
| 359.2.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-16-cibler-355-8.md`, `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 359.2.b | — | 25 | 2 | 18 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/CardAdditionalCost.php`,… |
| 359.2.c | — | 190 | 42 | 116 | 32 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.2.d | — | 135 | 11 | 97 | 27 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-38-jouer-un-gear.md`,… |
| 359.3 | — | 100 | 12 | 67 | 21 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-88-play-en-resolution.md` |
| 359.3.c | — | 116 | 7 | 77 | 32 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionPlaySpellTest.php` |
| 359.3.d | — | 259 | 38 | 161 | 60 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 359.3.e | — | 66 | 7 | 35 | 24 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-52-les-you-may.md`,… |
| 359.3.e.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` |
| 359.3.e.2 | — | 53 | 2 | 46 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.2.a | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 359.3.e.5 | — | 32 | 4 | 23 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.e.6 | — | 348 | 29 | 243 | 76 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 359.3.e.7 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-52-les-you-may.md` |
| 359.3.e.9 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-52-les-you-may.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-27-en-garde-then-an-additional.md` |
| 359.3.e.9.a | — | 21 | 2 | 12 | 7 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`,… |
| 359.3.e.11 | — | 68 | 8 | 37 | 23 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`,… |
| 359.3.e.12 | — | 41 | 0 | 29 | 12 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 359.3.e.13 | — | 54 | 2 | 33 | 19 | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md`,… |
| 359.3.e.14 | — | 335 | 29 | 245 | 61 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.e.14.a | — | 78 | 6 | 59 | 13 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 359.3.e.14.b | — | 24 | 4 | 14 | 6 | `src/Plugin/Riftbound/Game/Effect/InstructionOutcome.php`, `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`,… |
| 359.3.e.16 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f | — | 1 | 0 | 0 | 1 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` |
| 359.3.f.1 | — | 465 | 62 | 360 | 43 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 359.3.f.2 | — | 38 | 2 | 22 | 14 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 359.3.f.2.a | — | 47 | 4 | 40 | 3 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 359.3.f.3 | — | 36 | 3 | 23 | 10 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 359.3.f.3.a | — | 8 | 0 | 6 | 2 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.3.b | — | 21 | 1 | 15 | 5 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 359.3.f.4 | — | 154 | 13 | 108 | 33 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 360 | Abilities | 4 | 0 | 0 | 4 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 361 | — | 3 | 0 | 0 | 3 | `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`,… |
| 361.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Index/Classification/Cadence.php` |
| 363 | — | 362 | 22 | 277 | 63 | `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 364 | — | 8 | 0 | 0 | 8 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 364.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`,… |
| 364.3 | Passive Abilities | 5 | 1 | 2 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksEightyThreeToHundredEightTest.php`, `docs/adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md`,… |
| 364.3.a | Conditional Passive Abilities | 80 | 7 | 44 | 29 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php`,… |
| 365 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` |
| 365.1 | — | 7 | 0 | 4 | 3 | `docs/tasks/phase-3/E3-evaluateur/2.3-expectedincomereader.md`, `src/Plugin/Riftbound/Game/Decision/Evaluation/ExpectedIncomeReader.php`,… |
| 366 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 366.1 | Passive Abilities | 52 | 3 | 31 | 18 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/OptionalPlayShape.php`,… |
| 366.2 | Passive Abilities | 10 | 0 | 0 | 10 | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 366.2.a | — | 76 | 1 | 38 | 37 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 367 | — | 9 | 0 | 6 | 3 | `tests/Plugin/Riftbound/Ast/ReplacementInsteadTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 368 | — | 2 | 0 | 0 | 2 | `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`,… |
| 368.1 | Passive Abilities | 2 | 0 | 1 | 1 | `docs/tasks/phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md`, `src/Plugin/Riftbound/Ast/Index/Classification/Cadence.php` |
| 369 | Replacement Effects | 7 | 0 | 0 | 7 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 369.1 | — | 117 | 2 | 76 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 369.3 | Replacement Effects | 110 | 12 | 59 | 39 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 370 | — | 95 | 1 | 50 | 44 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-85-l-etat-d-entree.md`, `docs/tasks/task-90-le-declencheur-retarde.md` |
| 370.1 | Replacement Effects | 11 | 0 | 7 | 4 | `docs/adr/0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md`, `docs/tasks/task-120-le-replacement-would-die-instead.md`,… |
| 370.1.a | — | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Game/Replacement/ReplacementObject.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 370.1.a.1 | — | 24 | 3 | 9 | 12 | `tests/Plugin/Riftbound/Game/Replacement/DelayedDeathReplacementTest.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 370.1.a.2 | — | 32 | 5 | 23 | 4 | `src/Plugin/Riftbound/Game/Effect/Condition/ActOfAtLeast.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php`,… |
| 370.1.b | — | 201 | 20 | 142 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 370.1.b.1 | — | 6 | 0 | 0 | 6 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 370.1.c | Replacement Effects | 133 | 16 | 83 | 34 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 370.1.c.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 370.2 | — | 107 | 9 | 58 | 40 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Play/EntryStateResolver.php`,… |
| 370.3 | — | 23 | 1 | 9 | 13 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 370.4 | — | 23 | 2 | 14 | 7 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 371 | — | 13 | 0 | 5 | 8 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `src/Plugin/Riftbound/Service/GameSetup/DeathReplacementShape.php`,… |
| 371.1 | — | 60 | 6 | 33 | 21 | `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`, `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 371.2 | — | 89 | 7 | 54 | 28 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`,… |
| 371.2.a | — | 155 | 34 | 101 | 20 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`,… |
| 371.2.b | — | 47 | 10 | 15 | 22 | `tests/Plugin/Riftbound/Service/GameSetup/ZileanAndIascyllaTest.php`,… |
| 372 | — | 75 | 13 | 36 | 26 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php`, `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`,… |
| 372.1 | — | 11 | 0 | 7 | 4 | `docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md`, `src/Plugin/Riftbound/Game/Replacement/LookBeforeReveal.php`,… |
| 373 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md`,… |
| 373.1 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md` |
| 373.2 | — | 9 | 0 | 4 | 5 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 374 | — | 24 | 6 | 12 | 6 | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md`,… |
| 375 | — | 6 | 1 | 3 | 2 | `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 376 | — | 22 | 3 | 12 | 7 | `src/Plugin/Riftbound/Ast/Index/Classification/ResourceTrigger.php`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 377 | Activated Abilities | 83 | 19 | 46 | 18 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 377.1 | Activated Abilities | 24 | 5 | 12 | 7 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 377.2 | — | 8 | 1 | 5 | 2 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`,… |
| 377.2.a | — | 44 | 8 | 24 | 12 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 377.2.b | — | 307 | 25 | 202 | 80 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`,… |
| 377.3.a | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 377.3.a.1 | — | 61 | 9 | 42 | 10 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 377.3.b.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 378 | — | 38 | 0 | 24 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-69-un-siege-cpu-qui-active.md`,… |
| 378.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 378.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 379 | — | 2 | 0 | 1 | 1 | `docs/adr/0005-le-smart-pass.md`, `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md` |
| 380 | — | 32 | 4 | 20 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivations.php`,… |
| 381 | — | 57 | 11 | 31 | 15 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 381.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 381.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 381.3 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 382 | — | 30 | 6 | 11 | 13 | `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Game/AwaitingKind.php` |
| 383 | Triggered Abilities | 46 | 2 | 29 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 383.1 | Triggered Abilities | 209 | 18 | 146 | 45 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.1.b | — | 114 | 6 | 68 | 40 | `docs/tasks/task-75-les-compteurs-par-tour.md`, `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php`,… |
| 383.2 | Triggered Abilities | 16 | 0 | 8 | 8 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 383.2.a | — | 95 | 5 | 72 | 18 | `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.a.1 | — | 119 | 11 | 60 | 48 | `src/Plugin/Riftbound/Service/GameSetup/TriggerEventConditionShape.php`,… |
| 383.2.c | — | 18 | 0 | 12 | 6 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.2.c.1 | — | 58 | 2 | 39 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `src/Plugin/Riftbound/Service/GameSetup/TriggerListener.php`,… |
| 383.2.c.2 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md` |
| 383.2.c.3 | — | 24 | 7 | 9 | 8 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md`,… |
| 383.2.c.3.a | Triggered Abilities | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.2.c.3.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.3 | — | 140 | 24 | 93 | 23 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 383.3.a | — | 320 | 29 | 186 | 105 | `docs/tasks/task-52-les-you-may.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.a.1 | — | 7 | 0 | 0 | 7 | `docs/tasks/task-52-les-you-may.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 383.3.a.2 | — | 129 | 13 | 75 | 41 | `docs/tasks/task-52-les-you-may.md`, `tests/Api/GameSessionOptionalCostTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 383.3.a.3 | — | 416 | 70 | 232 | 114 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.b | — | 205 | 13 | 124 | 68 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-39-cout-de-base-declenchee.md`,… |
| 383.3.b.1 | — | 132 | 12 | 83 | 37 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 383.3.c | Triggered Abilities | 4 | 0 | 1 | 3 | `docs/tasks/task-37-move-completed.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 383.3.d | — | 219 | 14 | 137 | 68 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 383.3.d.1 | — | 43 | 4 | 28 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.3.e | — | 62 | 7 | 24 | 31 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.1 | — | 31 | 3 | 5 | 23 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 383.3.e.2 | — | 9 | 1 | 6 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.3.e.2.a | — | 18 | 1 | 13 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 383.3.e.2.b | — | 8 | 1 | 5 | 2 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`,… |
| 383.4 | — | 18 | 1 | 10 | 7 | `docs/tasks/task-137-a-player-et-your-second-card.md`, `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md`,… |
| 383.4.a | Play Effects | 254 | 28 | 184 | 42 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.4.a.1 | — | 8 | 0 | 4 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.a.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 383.4.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 383.4.a.4 | — | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`, `docs/tasks/task-04-effets-et-triggers.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php` |
| 383.4.b | Targeting Effects | 8 | 1 | 2 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.b.2 | — | 3 | 0 | 1 | 2 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`, `docs/rules-diff-2026-10-09.md` |
| 383.4.b.3 | — | 24 | 2 | 16 | 6 | `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.c | Conquer Effects | 42 | 1 | 17 | 24 | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md`,… |
| 383.4.c.1 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md` |
| 383.4.c.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php` |
| 383.4.c.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.c.2.c | — | 10 | 0 | 5 | 5 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.d | Hold Effects | 30 | 3 | 14 | 13 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 383.4.d.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.d.2 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `tests/Plugin/Riftbound/Ast/TriggerSubjectTest.php`,… |
| 383.4.d.2.b | — | 22 | 4 | 8 | 10 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 383.4.d.2.c | — | 10 | 1 | 6 | 3 | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 383.4.e | Attack Triggers | 45 | 3 | 19 | 23 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `docs/tasks/task-40-emetteurs-de-combat.md`,… |
| 383.4.e.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md`, `docs/rules-diff-2026-10-09.md`,… |
| 383.4.e.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.e.2.a | — | 45 | 5 | 30 | 10 | `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md`,… |
| 383.4.f | Defend Triggers | 10 | 1 | 5 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-40-emetteurs-de-combat.md` |
| 383.4.f.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 383.4.g | — | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`, `docs/tasks/task-159-les-neuf-battlefields-dogn.md`,… |
| 383.4.g.1 | — | 25 | 3 | 18 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/Effect/ActivatedTriggersInstruction.php`,… |
| 383.4.g.2 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 384 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`, `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` |
| 384.2 | Triggered Abilities | 3 | 0 | 1 | 2 | `docs/tasks/phase-3/E3-evaluateur/2.3-expectedincomereader.md`, `docs/tasks/task-90-le-declencheur-retarde.md`,… |
| 385 | — | 1 | 0 | 0 | 1 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md` |
| 385.1 | Triggered Abilities | 4 | 0 | 2 | 2 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 385.2 | Triggered Abilities | 27 | 2 | 17 | 8 | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md`,… |
| 386 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-217-accompagner-rup5.md`, `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`,… |
| 386.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 386.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 386.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 386.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 386.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 386.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 387 | — | 8 | 0 | 1 | 7 | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md`,… |
| 388 | Reflexive Triggers | 11 | 1 | 7 | 3 | `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 388.1 | Reflexive Triggers | 71 | 2 | 43 | 26 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 388.1.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 388.1.b | — | 29 | 5 | 24 | 0 | `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 388.2 | Reflexive Triggers | 26 | 4 | 18 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 388.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 388.4 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 389 | Reflexive Triggers | 3 | 0 | 0 | 3 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 389.1 | — | 66 | 11 | 55 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php`,… |
| 389.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 390 | — | 17 | 0 | 5 | 12 | `docs/adr/0051-schema-1-38-les-capacites-retardees.md`, `docs/tasks/task-86-les-capacites-retardees.md`,… |
| 391 | Delayed Abilities | 49 | 2 | 43 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 391.1 | Delayed Abilities | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Index/Classification/Cadence.php` |
| 391.2 | Delayed Triggers | 153 | 27 | 104 | 22 | `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`, `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`,… |
| 391.3 | Delayed Replacements | 50 | 1 | 49 | 0 | `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php`,… |
| 391.3.a | — | 13 | 3 | 10 | 0 | `src/Plugin/Riftbound/Game/Effect/Condition/LimitedPlayWasMade.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 391.4 | Delayed Passive Abilities | 122 | 18 | 92 | 12 | `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 391.5 | Delayed Linked Abilities | 38 | 6 | 31 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php`,… |
| 391.5.a | — | 18 | 4 | 14 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ReflexiveTriggerInstruction.php`,… |
| 391.5.b | — | 18 | 3 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 391.5.c | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRemainderChosenPlacesTest.php` |
| 391.5.c.1 | — | 9 | 0 | 9 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/database.md`,… |
| 391.5.c.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 392 | Delayed Abilities | 38 | 0 | 14 | 24 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md`,… |
| 393 | Delayed Abilities | 89 | 17 | 68 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Service/GameSetup/DelayedAbilityShape.php`,… |
| 394 | — | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md` |
| 395 | Linked Abilities | 2 | 0 | 1 | 1 | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md`, `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md` |
| 395.1 | Component Abilities | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 396 | — | 7 | 0 | 1 | 6 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 397 | Linked Abilities | 4 | 0 | 0 | 4 | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md`,… |
| 398 | — | 12 | 0 | 2 | 10 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 399 | — | 10 | 0 | 3 | 7 | `docs/tasks/task-29-capacites-activees.md`,… |
| 400 | — | 36 | 0 | 24 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `docs/adr/0013-chain-items-source.md`, `docs/tasks/task-52-les-you-may.md` |
| 401 | Abilities | 39 | 3 | 28 | 8 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Layers/PermissionGrants.php`,… |
| 401.1 | — | 10 | 1 | 7 | 2 | `docs/adr/0034-schema-1-21-awaitscontroller.md`, `docs/tasks/task-29-capacites-activees.md`, `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` |
| 401.2 | — | 14 | 0 | 11 | 3 | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md`, `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`,… |
| 402 | — | 8 | 0 | 7 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 402.1 | — | 54 | 10 | 43 | 1 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 402.2 | — | 21 | 0 | 10 | 11 | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`, `docs/tasks/task-58-les-choix-de-letape-2.md`,… |
| 403 | — | 16 | 1 | 4 | 11 | `docs/tasks/cyberpunk/E4-construction-de-deck/3.4-cyberpunkdeckmutator.md`, `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md`,… |
| 403.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 403.1.a | — | 7 | 0 | 2 | 5 | `docs/tasks/task-29-capacites-activees.md`, `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md`, `docs/rules-diff-2026-10-09.md` |
| 403.2 | — | 37 | 2 | 27 | 8 | `tests/Api/GameSessionActivateTest.php`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 403.3 | — | 104 | 17 | 83 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 403.4 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 403.4.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 404 | — | 30 | 0 | 22 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 404.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 404.1.a | Activated Abilities | 26 | 0 | 26 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 404.1.b | Triggered Abilities | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 404.1.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 404.2 | — | 9 | 0 | 6 | 3 | `docs/tasks/task-29-capacites-activees.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/rules-diff-2026-10-09.md` |
| 404.3 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 405 | — | 18 | 2 | 14 | 2 | `tests/Api/GameSessionActivateTest.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 405.1 | — | 11 | 2 | 9 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Api/GameSessionEmpowerTest.php`,… |
| 405.2 | — | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Api/GameSessionActivateTest.php`, `docs/rules-diff-2026-10-09.md` |
| 405.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 406 | — | 11 | 1 | 2 | 8 | `docs/tasks/task-29-capacites-activees.md`, `.agent/mesures.md`,… |
| 406.1 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCost.php` |
| 406.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 407 | — | 14 | 0 | 10 | 4 | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 407.1 | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 407.2 | — | 13 | 8 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 407.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 407.4 | — | 25 | 4 | 21 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 407.5 | — | 22 | 5 | 17 | 0 | `tests/Api/GameSessionActivateTest.php`, `tests/Api/GameSessionEmpowerTest.php`, `tests/Api/GameSessionEquipTest.php` |
| 408 | Game Actions | 15 | 0 | 6 | 9 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`, `docs/CARDAST.md` |
| 409 | Game Actions | 26 | 2 | 19 | 5 | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 410 | — | 4 | 0 | 0 | 4 | `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`,… |
| 411 | — | 12 | 0 | 0 | 12 | `docs/tasks/task-94-banish-puis-rejouer.md`, `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 411.1 | Discretionary Actions | 171 | 19 | 57 | 95 | `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 411.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.1.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.1.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.1.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.1.b.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.2 | Limited Actions | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.2.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 411.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412 | Responsibility | 13 | 1 | 2 | 10 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 412.1 | Game Actions | 398 | 75 | 306 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 412.2 | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412.4 | — | 14 | 2 | 12 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 412.5 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412.6 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 412.6.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 413 | — | 23 | 0 | 3 | 20 | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md` |
| 414 | Draw | 77 | 24 | 28 | 25 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Api/GameSessionPlaySpellTest.php`, `docs/tasks/task-29-capacites-activees.md` |
| 414.1 | Drawing | 127 | 24 | 87 | 16 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Action/Draw.php`,… |
| 414.1.a | — | 26 | 5 | 20 | 1 | `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md`, `src/Plugin/Riftbound/Game/Effect/EachPlayerRevealsInstruction.php`,… |
| 414.2 | — | 12 | 0 | 2 | 10 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 414.2.a | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Trigger/EventProducer.php` |
| 414.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 414.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 414.4 | — | 31 | 0 | 21 | 10 | `src/Plugin/Riftbound/Game/Action/TurnDraw.php`,… |
| 414.4.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 414.4.b | — | 11 | 1 | 8 | 2 | `src/Plugin/Riftbound/Game/Decision/OptionalCost/DrawsUnlessItBurnsOutPolicy.php`,… |
| 414.4.c | — | 4 | 1 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php` |
| 415 | Exhaust | 82 | 24 | 26 | 32 | `docs/tasks/task-60-emetteurs-de-phase.md`,… |
| 415.1 | Exhausting | 73 | 11 | 51 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 415.1.a | — | 6 | 0 | 1 | 5 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-11-ux-plateau-v1.md` |
| 415.1.b | — | 16 | 3 | 12 | 1 | `src/Plugin/Riftbound/Game/Play/ActivationExhaust.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/rules-diff-2026-10-09.md` |
| 415.1.c | — | 21 | 6 | 11 | 4 | `src/Plugin/Riftbound/Game/Action/Exhaust.php`,… |
| 415.2 | "Exhausted" | 31 | 5 | 18 | 8 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Decision/Belief/SeatPublicFacts.php`,… |
| 415.3.a | — | 35 | 2 | 16 | 17 | `docs/tasks/task-28-ganking-ambush.md`, `docs/tasks/task-60-emetteurs-de-phase.md`, `src/Plugin/Riftbound/Game/Action/Exhaust.php` |
| 415.4 | — | 81 | 17 | 63 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 415.5 | — | 12 | 2 | 10 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 416 | Ready | 75 | 14 | 35 | 26 | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md`, `src/Plugin/Riftbound/Game/Action/AddAbilities.php`,… |
| 416.1 | Readying | 52 | 12 | 37 | 3 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`, `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` |
| 416.1.a | — | 16 | 2 | 10 | 4 | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`, `docs/getdesign.md`,… |
| 416.1.b | — | 20 | 2 | 3 | 15 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`,… |
| 416.1.c | — | 28 | 3 | 14 | 11 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/Action/Ready.php`,… |
| 416.2 | "Ready" | 32 | 4 | 23 | 5 | `src/Plugin/Riftbound/Game/Decision/Belief/SeatPublicFacts.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 416.3 | — | 29 | 0 | 4 | 25 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 416.3.a | — | 36 | 6 | 30 | 0 | `src/Plugin/Riftbound/Game/Action/Ready.php`, `tests/Plugin/Riftbound/Game/Action/ReadyAllTest.php`,… |
| 416.3.b | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/PermissionModifierParser.php`,… |
| 417 | Recycle | 90 | 23 | 56 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 417.1 | Recycling | 92 | 22 | 58 | 12 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 417.1.a | Main Deck | 19 | 4 | 11 | 4 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 417.1.b | Runes | 82 | 9 | 67 | 6 | `src/Plugin/Riftbound/Game/Action/AddAbilities.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 417.1.c | — | 63 | 12 | 40 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 417.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 417.3 | — | 98 | 25 | 73 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php`,… |
| 417.4 | — | 23 | 4 | 8 | 11 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 417.5 | — | 81 | 7 | 57 | 17 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 417.5.a | — | 38 | 13 | 25 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/SuspensionStage.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 417.6 | — | 130 | 23 | 103 | 4 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/ActivationRecycle.php`,… |
| 418 | Deal | 48 | 11 | 31 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDamageSourceTest.php`,… |
| 418.1 | — | 15 | 4 | 9 | 2 | `src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php`,… |
| 418.1.b | — | 30 | 3 | 27 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 418.1.c | Damage | 12 | 1 | 11 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php`,… |
| 418.1.d | Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.1.e | Valid Damage | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 418.1.e.1 | — | 15 | 4 | 11 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php`,… |
| 418.3 | Dealing Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.4 | Dealing | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/ReplayOnTheChainShape.php` |
| 418.5 | Bonus Damage | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.6 | Deal | 15 | 2 | 13 | 0 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 418.6.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.6.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 418.6.b.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.6.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.6.b.2.a | — | 4 | 1 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php`,… |
| 418.6.b.3 | — | 9 | 3 | 2 | 4 | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md`,… |
| 418.6.b.4 | — | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 418.6.c | Damage Dealt | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.6.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.7 | Deal | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 418.8 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 419 | Heal | 12 | 3 | 7 | 2 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Replacement/ReplacementVerb.php`,… |
| 419.1 | Damage | 29 | 7 | 14 | 8 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 419.1.a | — | 91 | 2 | 19 | 70 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`,… |
| 419.3 | Healing | 137 | 0 | 20 | 117 | `docs/tasks/task-81-les-couts-en-resolution.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 419.3.a | — | 6 | 0 | 3 | 3 | `docs/tasks/task-88-play-en-resolution.md`, `docs/rules-diff-2026-10-09.md`, `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md` |
| 420 | Play | 31 | 3 | 11 | 17 | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 420.1 | — | 57 | 1 | 14 | 42 | `docs/tasks/journal-plans-24-a-34.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 420.1.a | — | 310 | 44 | 264 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 420.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-73-move-vers-une-location-choisie.md` |
| 420.2.a | — | 18 | 0 | 3 | 15 | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`, `docs/adr/0049-schema-1-36-la-permission-retiree.md`,… |
| 420.3 | — | 312 | 31 | 264 | 17 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 420.3.a | — | 18 | 1 | 14 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 420.3.b | — | 55 | 5 | 43 | 7 | `src/Plugin/Riftbound/Service/GameSetup/PlayEffectShape.php`, `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md`,… |
| 420.3.b.1 | — | 10 | 1 | 2 | 7 | `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`,… |
| 420.3.b.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 420.3.c | — | 86 | 10 | 73 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md`,… |
| 420.4 | — | 4 | 1 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 420.4.a | — | 80 | 10 | 67 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Chain/ChainItem.php` |
| 420.4.a.1 | — | 16 | 3 | 13 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 420.4.b | — | 53 | 7 | 39 | 7 | `src/Plugin/Riftbound/Game/Play/CostResolver.php`, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md`,… |
| 420.5 | — | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 421 | Move | 30 | 4 | 14 | 12 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md`,… |
| 421.1 | Moving | 121 | 25 | 91 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 421.2 | Moving | 3 | 0 | 2 | 1 | `docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md`, `docs/tasks/task-134-cacher-une-carte.md`,… |
| 421.2.a | — | 25 | 1 | 13 | 11 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 421.2.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` |
| 421.3 | — | 11 | 0 | 8 | 3 | `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 421.3.a | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Index/ChainCeiling.php` |
| 421.3.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 422 | Hide | 82 | 10 | 38 | 34 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md`,… |
| 422.1 | Hiding | 29 | 4 | 14 | 11 | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 422.2 | Hiding | 12 | 0 | 12 | 0 | `src/Plugin/Riftbound/Game/Action/Hide.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Action/HideTest.php` |
| 422.2.a | — | 42 | 8 | 28 | 6 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 422.3 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`,… |
| 422.4 | — | 36 | 3 | 24 | 9 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md`,… |
| 423 | Discard | 69 | 11 | 41 | 17 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 423.1 | Discarding | 101 | 20 | 73 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 423.1.a | — | 408 | 54 | 316 | 38 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 423.1.b | — | 43 | 6 | 26 | 11 | `src/Plugin/Riftbound/Game/Action/Discard.php`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 423.2 | Discarding | 1 | 0 | 0 | 1 | `docs/tasks/task-70-stun.md` |
| 423.2.a | — | 7 | 0 | 5 | 2 | `docs/adr/0040-le-grain-d-un-refus-est-l-action.md`, `docs/tasks/phase-3/E1-etage-information/2.10-declaredchoicepolicy.md`,… |
| 423.3 | — | 7 | 1 | 5 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/BoneSkewerDecreeAndDeceiverTest.php`, `docs/rules-diff-2026-10-09.md`,… |
| 423.4 | — | 88 | 11 | 62 | 15 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 423.5 | — | 79 | 15 | 63 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 424 | Stun | 62 | 9 | 29 | 24 | `docs/tasks/task-72-counter-reveal-gain-point.md`, `docs/tasks/task-99-reveler-une-main-un-regard.md`, `src/Plugin/Riftbound/Game/Action/Stun.php` |
| 424.1 | Stunning | 72 | 10 | 31 | 31 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`,… |
| 424.1.a | Stunned | 67 | 8 | 59 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 424.1.a.1 | — | 37 | 7 | 29 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php` |
| 424.1.a.2 | Stunned Units | 45 | 4 | 25 | 16 | `tests/Plugin/Riftbound/Game/Cleanup/CleanupTest.php`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 424.1.b | — | 27 | 3 | 15 | 9 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 424.1.c | — | 25 | 4 | 21 | 0 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 424.2 | Stunning | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Stun.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 424.2.a | — | 11 | 1 | 10 | 0 | `tests/Plugin/Riftbound/Game/Action/StunTest.php`, `src/Plugin/Riftbound/Game/Action/Stun.php`,… |
| 425 | Reveal | 114 | 10 | 77 | 27 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `docs/tasks/task-72-counter-reveal-gain-point.md` |
| 425.1 | Revealing | 136 | 17 | 92 | 27 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Boardgame.php`,… |
| 425.1.a | Revealed | 8 | 0 | 0 | 8 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 425.1.a.1 | — | 15 | 0 | 8 | 7 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 425.1.a.2 | — | 76 | 9 | 62 | 5 | `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 425.1.a.3 | — | 8 | 0 | 6 | 2 | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 425.1.b | — | 17 | 1 | 11 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `docs/tasks/task-72-counter-reveal-gain-point.md`,… |
| 425.2 | Revealing | 3 | 0 | 2 | 1 | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 425.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Trigger/EventProducer.php`,… |
| 425.2.b | — | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/etude/fiches/06-4-1-valeur-information.md`, `docs/etude/fiches/06-bilan.md` |
| 425.3 | — | 20 | 5 | 15 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 425.3.a | — | 81 | 6 | 75 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 425.3.a.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 425.4 | Game Effects | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 425.4.a | — | 51 | 4 | 47 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 426 | Counter | 55 | 5 | 34 | 16 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 426.1 | Countering | 34 | 5 | 29 | 0 | `src/Plugin/Riftbound/Game/Action/Counter.php`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`,… |
| 426.1.a | — | 22 | 7 | 15 | 0 | `tests/Api/GameSessionCounterTest.php`, `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `src/Plugin/Riftbound/Game/Action/Counter.php` |
| 426.1.a.1 | — | 28 | 5 | 23 | 0 | `tests/Plugin/Riftbound/Game/Action/CounterTest.php`, `src/Plugin/Riftbound/Game/Action/Counter.php`,… |
| 426.1.b | — | 16 | 2 | 11 | 3 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/Counter.php`,… |
| 426.1.c | Countering | 18 | 1 | 4 | 13 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 426.1.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 426.2 | — | 3 | 0 | 2 | 1 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Action/Counter.php` |
| 426.2.a | — | 2 | 0 | 1 | 1 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-26-spend-buff.md` |
| 426.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 427 | Buff | 73 | 10 | 32 | 31 | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 427.1 | Buffing | 31 | 1 | 7 | 23 | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md`,… |
| 427.1.a | — | 4 | 0 | 4 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 427.1.b | — | 14 | 2 | 12 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 427.1.b.1 | — | 21 | 1 | 20 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 427.1.b.2 | — | 22 | 3 | 19 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 427.1.c | — | 23 | 4 | 19 | 0 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `src/Plugin/Riftbound/Game/Action/Buff.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 427.2 | Buffing | 8 | 0 | 3 | 5 | `docs/tasks/task-94-banish-puis-rejouer.md`, `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md`,… |
| 427.2.a | — | 18 | 1 | 14 | 3 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-94-banish-puis-rejouer.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 427.3 | — | 24 | 0 | 9 | 15 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 428 | Banish | 92 | 14 | 47 | 31 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 428.1 | Banishing | 84 | 19 | 60 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceBanishmentOriginTest.php`,… |
| 428.2 | — | 30 | 5 | 21 | 4 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 428.2.a | — | 16 | 3 | 13 | 0 | `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`, `src/Plugin/Riftbound/Game/Action/Banish.php`,… |
| 428.2.b | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 428.3 | — | 72 | 12 | 54 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md`,… |
| 428.3.a | — | 14 | 4 | 6 | 4 | `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 428.4 | Banishing | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 428.4.a | — | 16 | 0 | 16 | 0 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 428.5 | — | 13 | 1 | 11 | 1 | `src/Plugin/Riftbound/Game/Action/Banish.php`, `src/Plugin/Riftbound/Game/Effect/BanishFromDeckTopInstruction.php`,… |
| 429 | Kill | 84 | 34 | 33 | 17 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-51-add-resource.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 429.1 | Killing | 41 | 5 | 13 | 23 | `docs/tasks/task-33-offre-add-ready.md`, `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 429.1.a | — | 46 | 6 | 40 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/MalzaharKillCostTest.php`, `src/Plugin/Riftbound/Game/Action/Kill.php`,… |
| 429.1.a.1 | Active Kill | 42 | 4 | 38 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Game/Play/ActivationCost.php`, `tests/Api/GameSessionTargetTest.php` |
| 429.1.a.1.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.1.a.1.b | — | 16 | 2 | 13 | 1 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 429.1.a.2 | Passive Kill | 5 | 0 | 5 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/Kill.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 429.2 | — | 126 | 15 | 24 | 87 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-51-add-resource.md`, `docs/tasks/task-02-chain-priority-focus.md` |
| 429.2.a | — | 27 | 1 | 14 | 12 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `docs/tasks/task-178-les-retours-du-test-en-live.md`, `docs/tasks/task-51-add-resource.md` |
| 429.2.b | — | 8 | 0 | 4 | 4 | `docs/tasks/task-03-process-of-play-et-couts.md`, `docs/tasks/task-51-add-resource.md`, `src/Plugin/Riftbound/Game/Action/Kill.php` |
| 429.3 | Killing | 12 | 0 | 0 | 12 | `docs/tasks/task-178-les-retours-du-test-en-live.md`, `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 429.3.a | — | 5 | 0 | 0 | 5 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 429.4 | Killing | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 429.5 | Killing | 4 | 0 | 1 | 3 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md`,… |
| 429.5.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5.c.1 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5.c.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 429.5.d | Abilities | 4 | 2 | 1 | 1 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `docs/rules-diff-2026-10-09.md`,… |
| 429.6 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/rules-diff-2026-10-09.md`,… |
| 430 | Add | 24 | 3 | 9 | 12 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 430.1 | Adding | 99 | 17 | 68 | 14 | `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 430.2 | — | 177 | 21 | 134 | 22 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 430.2.a | Priority | 47 | 8 | 35 | 4 | `tests/Plugin/Riftbound/Game/Chain/ChainTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 430.2.b | — | 7 | 0 | 7 | 0 | `tests/Api/GameSessionPlayCardTest.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` |
| 430.3 | — | 45 | 0 | 35 | 10 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`, `docs/tasks/task-107-qui-channel-et-dans-quel-etat.md`,… |
| 430.4 | Adding | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 430.4.a | — | 1 | 0 | 1 | 0 | `docs/adr/0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md` |
| 430.5 | — | 21 | 3 | 14 | 4 | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 431 | Channel | 49 | 12 | 31 | 6 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Game/Action/Channel.php` |
| 431.1 | Channeling | 46 | 8 | 37 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 431.2 | — | 68 | 12 | 42 | 14 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 431.2.a | — | 24 | 4 | 17 | 3 | `src/Plugin/Riftbound/Ast/Index/Classification/ResourceForm.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 431.3 | — | 33 | 5 | 22 | 6 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`,… |
| 431.4 | Channeling | 2 | 0 | 2 | 0 | `docs/CLAUDE_CODE_HANDOFF.md`, `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` |
| 431.4.a | — | 23 | 3 | 13 | 7 | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md`, `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`,… |
| 431.4.b | — | 14 | 1 | 10 | 3 | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`, `src/Plugin/Riftbound/Game/Action/Channel.php`,… |
| 431.5 | — | 23 | 5 | 17 | 1 | `src/Plugin/Riftbound/Game/Effect/ShortfallInstruction.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 432 | Burn Out | 45 | 6 | 22 | 17 | `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 432.1 | Burning Out | 19 | 4 | 4 | 11 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 432.1.a | — | 21 | 0 | 1 | 20 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 432.1.b | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` |
| 432.1.c | — | 21 | 3 | 18 | 0 | `src/Plugin/Riftbound/Game/Effect/PoolSelection.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 432.1.c.1 | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 432.2 | — | 27 | 5 | 21 | 1 | `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php`,… |
| 432.2.a | — | 5 | 1 | 3 | 1 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 432.2.b | — | 18 | 4 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php`, `src/Plugin/Riftbound/Game/Action/BurnOut.php` |
| 432.2.c | — | 26 | 5 | 21 | 0 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/Burn.php`,… |
| 432.2.d | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 432.3 | — | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` |
| 432.3.a | — | 14 | 3 | 11 | 0 | `tests/Plugin/Riftbound/Game/Action/BurnTest.php`, `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `src/Plugin/Riftbound/Game/Action/TurnDraw.php` |
| 432.3.b | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 432.3.c | — | 5 | 0 | 5 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/Action/BurnOut.php` |
| 432.3.c.1 | — | 14 | 0 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/BurnOut.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 432.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 433 | Double | 28 | 2 | 12 | 14 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 433.1 | Doubling | 50 | 11 | 38 | 1 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 433.1.a | — | 21 | 1 | 18 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 433.1.b | — | 3 | 0 | 0 | 3 | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 433.2 | Doubling | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 434 | Swap | 29 | 3 | 10 | 16 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 434.1 | Swapping | 4 | 4 | 0 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 434.1.a | Swapping | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 434.1.b | — | 15 | 2 | 5 | 8 | `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 434.1.c | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 434.1.d | — | 5 | 0 | 0 | 5 | `docs/tasks/task-20-effect-text-et-might-bonus.md`, `docs/tasks/task-217-accompagner-rup5.md`, `docs/tasks/task-29-capacites-activees.md` |
| 434.2 | Swapping | 3 | 0 | 1 | 2 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 434.2.a | — | 2 | 0 | 0 | 2 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 435 | Attach | 60 | 13 | 33 | 14 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md`,… |
| 435.1 | — | 10 | 5 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 435.1.a | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `tests/Plugin/Riftbound/Ast/EquipKeywordAbilityTest.php`,… |
| 435.1.a.1 | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Ast/Grammar/TriggerSubjectClassifier.php`, `docs/CARDAST.md`,… |
| 435.1.b | — | 16 | 2 | 14 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 435.1.b.1 | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 435.1.d | — | 10 | 0 | 10 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 435.1.f | Attaching | 12 | 2 | 10 | 0 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`,… |
| 435.1.g | Attaching | 16 | 2 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Api/GameSessionEquipTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php` |
| 435.1.h | Units | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 435.1.i | — | 7 | 1 | 5 | 1 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`,… |
| 435.2 | Attaching | 4 | 1 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 435.2.a | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 435.3 | Attaching | 7 | 1 | 3 | 3 | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md`,… |
| 435.4 | — | 16 | 2 | 14 | 0 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Service/GameSetup/EffectTextPassive.php`, `tests/Api/GameSessionEquipTest.php` |
| 435.4.a | — | 11 | 1 | 7 | 3 | `src/Plugin/Riftbound/Game/Action/Attach.php`, `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md`,… |
| 435.5 | Attaching | 6 | 1 | 5 | 0 | `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `src/Plugin/Riftbound/Game/Action/Attach.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 436 | Detach | 35 | 8 | 11 | 16 | `tests/Plugin/Riftbound/Service/GameSetup/BoundObjectMatchesTest.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 436.1 | Detaching | 45 | 5 | 6 | 34 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-136-choisir-dans-un-lot-regarde.md`, `docs/tasks/task-176-un-cpu-qui-joue-tout.md` |
| 436.1.a | Detaching | 23 | 0 | 2 | 21 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-132-deux-formes-de-ciblage.md`, `docs/tasks/task-172-le-panneau-des-reponses.md` |
| 436.1.a.1 | — | 6 | 0 | 6 | 0 | `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 436.2 | Detaching | 2 | 0 | 0 | 2 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 436.3 | Detaching | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`,… |
| 436.4 | — | 3 | 0 | 2 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 436.4.a | — | 4 | 0 | 3 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`,… |
| 437 | Predict | 34 | 6 | 12 | 16 | `tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php`,… |
| 437.1 | Predicting | 208 | 43 | 160 | 5 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 437.1.a | — | 67 | 10 | 51 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPredictChoiceTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundChoiceActions.php`,… |
| 437.2 | Predicting | 10 | 1 | 5 | 4 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php`,… |
| 437.2.a | Players | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 437.3 | — | 5 | 0 | 4 | 1 | `docs/adr/0093-schema-1-62-le-prevent-value.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 437.3.a | — | 23 | 2 | 20 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 437.4 | — | 9 | 0 | 5 | 4 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 437.4.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 438 | Prevent | 34 | 7 | 16 | 11 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 438.1 | Preventing | 4 | 2 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`,… |
| 438.1.a | Prevent | 5 | 0 | 2 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md` |
| 438.1.a.1 | Prevent | 7 | 0 | 7 | 0 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/.agent/database.md`,… |
| 438.1.b | Prevent | 12 | 0 | 12 | 0 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php`,… |
| 438.1.b.1 | Prevent | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 438.1.b.1.a | — | 4 | 1 | 3 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `src/Plugin/Riftbound/Game/Effect/DelayedInstruction.php`,… |
| 438.1.b.1.b | — | 19 | 4 | 15 | 0 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Service/GameSetup/SpellDamagePreventionShape.php`,… |
| 438.1.b.2 | Prevent | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 438.2 | — | 6 | 2 | 3 | 1 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php`,… |
| 438.2.a | — | 3 | 1 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`,… |
| 438.3 | — | 17 | 3 | 13 | 1 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/.agent/plateau.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 438.3.a | — | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/.agent/database.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 438.3.b | — | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Game/Damage/DamagePreventionTest.php` |
| 438.4 | — | 14 | 1 | 12 | 1 | `src/Plugin/Riftbound/Game/Damage/DamagePrevention.php`, `src/Plugin/Riftbound/Game/Effect/Condition/SourceDamagedThisTurn.php`,… |
| 438.5 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 438.5.a | — | 10 | 1 | 7 | 2 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 438.5.b | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneNinetyOneToTwoHundredSixTest.php`,… |
| 438.6 | Prevent | 2 | 0 | 1 | 1 | `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` |
| 438.6.a | Players | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 438.7 | Prevent | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 439 | Replace | 28 | 3 | 7 | 18 | `docs/tasks/task-55-create-token.md`, `src/Plugin/Riftbound/Game/Action/Replace.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 439.1 | Replacing | 6 | 2 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`,… |
| 439.1.a | — | 13 | 5 | 8 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 439.2 | Replacing | 11 | 0 | 5 | 6 | `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`, `docs/adr/README.md` |
| 439.3 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 439.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 439.3.b.1 | — | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php` |
| 439.4 | Replacing | 10 | 0 | 4 | 6 | `docs/tasks/task-97-choisir-un-joueur.md`, `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`, `src/Plugin/Riftbound/Game/Action/Replace.php` |
| 439.5 | — | 4 | 1 | 3 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`, `src/Plugin/Riftbound/Game/Action/Replace.php`,… |
| 439.5.a | — | 9 | 1 | 8 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/.agent/database.md`,… |
| 439.6 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` |
| 439.7 | — | 6 | 1 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 439.7.b | — | 14 | 2 | 12 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`,… |
| 439.7.c | — | 6 | 2 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/Replace.php`, `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThreeToTwentyFiveTest.php`,… |
| 440 | Create | 51 | 8 | 24 | 19 | `docs/tasks/task-79-burn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 440.1 | Creating | 42 | 5 | 22 | 15 | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 440.2 | — | 94 | 11 | 76 | 7 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTokenIdentity.php`,… |
| 440.2.a | — | 3 | 0 | 2 | 1 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `docs/tasks/task-79-burn.md` |
| 440.2.b | — | 10 | 1 | 9 | 0 | `src/Plugin/Riftbound/Game/Action/CreateToken.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 440.2.b.1 | — | 54 | 7 | 42 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 440.2.c | — | 20 | 3 | 17 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 440.3 | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectStep.php`, `src/Plugin/Riftbound/Game/Effect/CreatedToken.php`,… |
| 440.3.a | — | 6 | 0 | 3 | 3 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`, `docs/tasks/task-79-burn.md` |
| 440.3.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 440.4 | — | 19 | 0 | 5 | 14 | `docs/tasks/task-79-burn.md`, `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md`,… |
| 440.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 440.6.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 441 | Burn | 59 | 8 | 33 | 18 | `docs/tasks/task-41-empower.md`, `docs/adr/0028-schema-1-26-empowered.md`,… |
| 441.1 | — | 58 | 8 | 35 | 15 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php`,… |
| 441.1.a | — | 45 | 3 | 21 | 21 | `docs/tasks/task-41-empower.md`, `docs/adr/0028-schema-1-26-empowered.md`, `docs/adr/0126-schema-1-88-plusieurs-empowerments.md` |
| 441.2 | — | 36 | 1 | 22 | 13 | `docs/adr/0028-schema-1-26-empowered.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php` |
| 441.2.a | — | 13 | 0 | 5 | 8 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `.agent/mesures.md` |
| 441.3 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Burn.php` |
| 441.3.a | — | 10 | 0 | 9 | 1 | `docs/adr/0028-schema-1-26-empowered.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-41-empower.md` |
| 441.4 | — | 26 | 2 | 24 | 0 | `src/Plugin/Riftbound/Game/Action/Burn.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Action/BurnTest.php` |
| 442 | Empower | 55 | 5 | 27 | 23 | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`, `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php` |
| 442.1 | Empowering | 40 | 5 | 23 | 12 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 442.1.a | Empowered | 51 | 3 | 44 | 4 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 442.1.b | — | 23 | 1 | 22 | 0 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/Layers/PermissionGrants.php` |
| 442.1.c | — | 23 | 2 | 21 | 0 | `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`, `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 442.1.c.1 | — | 51 | 7 | 43 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`,… |
| 442.2 | “Empowered” | 76 | 9 | 66 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Play/TargetState.php`,… |
| 442.2.a | — | 30 | 8 | 22 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`,… |
| 442.3 | Empowering | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/Empower.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 442.3.a | — | 14 | 1 | 13 | 0 | `src/Plugin/Riftbound/Game/Action/Empower.php`, `tests/Plugin/Riftbound/Game/Action/EmpowerTest.php`,… |
| 443 | Disempower | 33 | 4 | 26 | 3 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 443.1 | Disempowering | 30 | 8 | 17 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationCostTest.php`,… |
| 443.1.a | Disempowering | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 443.1.a.1 | — | 24 | 3 | 20 | 1 | `src/Plugin/Riftbound/Game/Action/Disempower.php`, `src/Plugin/Riftbound/Game/Play/ActivationCost.php`,… |
| 443.1.b | Disempowering | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 443.2 | Disempowering | 8 | 0 | 2 | 6 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`,… |
| 443.2.a | — | 11 | 0 | 3 | 8 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 444 | Skip | 108 | 2 | 8 | 98 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-178-les-retours-du-test-en-live.md` |
| 444.1 | Skipping | 28 | 2 | 10 | 16 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-131-deux-conditions-de-passive.md`,… |
| 444.1.a | Skip | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`,… |
| 444.1.b | Skip | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php` |
| 444.2 | — | 28 | 3 | 12 | 13 | `docs/adr/0139-cardast-2-181-deux-faits-nommes-et-trois-lectures-du-cout-dans-l-instruction.md`, `docs/tasks/task-172-le-panneau-des-reponses.md`,… |
| 444.2.a | — | 85 | 2 | 17 | 66 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-52-les-you-may.md` |
| 444.3 | Skip | 2 | 0 | 1 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 444.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 444.4 | Skip | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/AbilityShapeClassifier.php`, `src/Plugin/Riftbound/Ast/Grammar/ReplacementAbilityParser.php`,… |
| 445 | Pay | 210 | 22 | 169 | 19 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`,… |
| 445.1 | Paying | 181 | 49 | 130 | 2 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`,… |
| 445.1.a | Pay | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 445.1.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 445.2 | — | 30 | 4 | 21 | 5 | `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 445.2.a | — | 87 | 9 | 75 | 3 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPaymentAction.php`,… |
| 445.2.b | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 445.2.c | — | 137 | 16 | 117 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php`,… |
| 445.3 | Pay | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php` |
| 445.3.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 446 | Copy | 7 | 0 | 1 | 6 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-06-move-combat-showdown.md`,… |
| 446.1 | Copying | 20 | 0 | 4 | 16 | `docs/tasks/task-73-move-vers-une-location-choisie.md`, `docs/adr/0046-schema-1-34-location-en-resolution.md`,… |
| 446.2 | Copy Effects | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 446.3 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 447 | Movement | 8 | 0 | 4 | 4 | `src/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommand.php`, `docs/CARDAST.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 448 | Moving | 10 | 1 | 4 | 5 | `docs/adr/0046-schema-1-34-location-en-resolution.md`,… |
| 448.1 | — | 128 | 21 | 105 | 2 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 448.2 | — | 7 | 5 | 2 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json`,… |
| 448.3 | Moving | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 448.3.a | — | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php` |
| 448.3.c | Moving | 7 | 2 | 5 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 449 | Moving | 34 | 0 | 14 | 20 | `docs/tasks/task-53-return-et-move-d-effet.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md` |
| 449.1 | — | 81 | 3 | 13 | 65 | `docs/tasks/task-73-move-vers-une-location-choisie.md`, `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 449.2 | — | 10 | 0 | 7 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-73-move-vers-une-location-choisie.md`,… |
| 449.2.a | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 449.2.b | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/rules-diff-2026-10-09.md` |
| 449.2.c | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 450 | — | 16 | 0 | 1 | 15 | `docs/tasks/task-53-return-et-move-d-effet.md`, `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`,… |
| 451 | Spells | 41 | 3 | 31 | 7 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/document/deck-analyse/roadmap.md`,… |
| 451.1 | — | 203 | 37 | 164 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectStep.php`,… |
| 451.2 | Units | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` |
| 452 | — | 53 | 7 | 36 | 10 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 453 | Units | 42 | 1 | 12 | 29 | `docs/tasks/task-37-move-completed.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/task-53-return-et-move-d-effet.md` |
| 454 | Units | 23 | 0 | 10 | 13 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 455 | — | 110 | 14 | 74 | 22 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 456 | — | 43 | 8 | 29 | 6 | `src/Plugin/Riftbound/Game/Action/Kill.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php`,… |
| 457 | — | 45 | 22 | 22 | 1 | `src/Plugin/Riftbound/Game/Action/Recall.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 458 | Recalls | 41 | 6 | 20 | 15 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-130-le-controle-qui-change.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 458.1 | — | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`, `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md`,… |
| 458.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Action/Recall.php` |
| 458.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 459 | — | 14 | 0 | 1 | 13 | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 459.1 | — | 18 | 2 | 8 | 8 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`,… |
| 460 | — | 34 | 3 | 26 | 5 | `src/Plugin/Riftbound/Game/Action/Recall.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 460.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 461 | Combat | 7 | 0 | 3 | 4 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 462 | — | 12 | 2 | 3 | 7 | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`,… |
| 462.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 463 | Combat | 16 | 2 | 10 | 4 | `src/Plugin/Riftbound/Game/Battlefield.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `docs/tasks/task-06-move-combat-showdown.md` |
| 463.1 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 463.2 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatOpening.php` |
| 463.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 464 | Combat | 11 | 0 | 5 | 6 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-06-move-combat-showdown.md`, `docs/tasks/task-125-un-move-optionnel.md` |
| 464.1 | — | 13 | 0 | 0 | 13 | `docs/tasks/task-60-emetteurs-de-phase.md`, `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`,… |
| 464.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 464.2.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Play/PlayLocation.php` |
| 464.2.b | — | 3 | 0 | 2 | 1 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php` |
| 465 | The Steps of Combat | 25 | 1 | 16 | 8 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`,… |
| 466 | Step 1: The Combat Showdown Step | 29 | 2 | 14 | 13 | `docs/tasks/task-06-move-combat-showdown.md`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 466.1 | Combat | 55 | 7 | 24 | 24 | `docs/tasks/task-124-la-pile-de-continuations.md`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 466.2 | — | 10 | 2 | 5 | 3 | `docs/tasks/task-24-smart-pass-showdown.md`, `docs/rules-diff-2026-10-09.md`, `docs/tasks/task-217-accompagner-rup5.md` |
| 466.2.a | — | 2 | 1 | 1 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Resources/Knowledge/EventDictionary.json` |
| 466.2.b | — | 7 | 1 | 3 | 3 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 466.2.c | — | 67 | 9 | 57 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 466.2.c.1 | — | 47 | 8 | 37 | 2 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 466.2.c.1.a | — | 17 | 1 | 7 | 9 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 466.2.c.1.b | — | 14 | 1 | 6 | 7 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 466.2.c.2 | — | 12 | 4 | 8 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatOpening.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 466.2.c.3 | — | 71 | 11 | 60 | 0 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 466.2.c.3.a | — | 18 | 1 | 17 | 0 | `tests/Plugin/Riftbound/Game/Cleanup/CombatDesignationsTest.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/rules-diff-2026-10-09.md` |
| 466.2.d | — | 11 | 1 | 3 | 7 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`,… |
| 466.2.d.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 466.2.e | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 466.2.e.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 466.2.f | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 467 | Step 2: The Combat Damage Step | 18 | 3 | 9 | 6 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 467.1 | — | 13 | 1 | 12 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Api/GameSessionShowdownTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php` |
| 467.2 | — | 15 | 0 | 15 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 467.2.a | — | 27 | 3 | 24 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 467.2.b | — | 8 | 4 | 4 | 0 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 467.2.c | — | 24 | 1 | 23 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 467.2.c.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 467.2.c.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 467.2.c.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/rules-diff-2026-10-09.md` |
| 467.2.c.3 | Units | 9 | 1 | 7 | 1 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 467.2.c.4 | Units | 49 | 5 | 44 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 467.2.c.4.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`,… |
| 467.2.c.5 | — | 11 | 0 | 11 | 0 | `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 467.2.c.6 | — | 13 | 0 | 13 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`,… |
| 467.2.c.8 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md`,… |
| 467.2.c.9 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Segmentation/LongFormNormalizer.php` |
| 467.2.c.10 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 467.2.d | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 467.3 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Combat/Showdown.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468 | Step 3: The Resolution Step | 26 | 3 | 15 | 8 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Combat/CombatStep.php`,… |
| 468.1 | — | 32 | 3 | 20 | 9 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468.1.a | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Cleanup/SpecialCleanup.php` |
| 468.1.a.1 | — | 8 | 1 | 7 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `tests/Plugin/Riftbound/Game/Replacement/DeathReplacementTest.php`, `docs/rules-diff-2026-10-09.md` |
| 468.1.a.2 | — | 34 | 3 | 31 | 0 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Service/GameSetup/CombatTieReplacementShape.php`,… |
| 468.2 | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Ast/Grammar/TriggerVerbMap.php` |
| 468.3 | — | 27 | 2 | 24 | 1 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468.3.a | — | 9 | 0 | 9 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Api/GameSessionOrderTriggersTest.php` |
| 468.3.b | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php`, `docs/rules-diff-2026-10-09.md` |
| 468.3.c | Units | 20 | 1 | 18 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php`,… |
| 468.3.d | — | 17 | 3 | 14 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 468.5 | — | 15 | 1 | 14 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 468.5.a | — | 7 | 1 | 6 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Battlefield.php`, `src/Plugin/Riftbound/Game/Combat/Showdown.php` |
| 468.5.b | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 468.5.c | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Action/ZoneTransfer.php`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 468.5.d | Establishing Control | 10 | 2 | 8 | 0 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468.5.e | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 468.7 | — | 24 | 5 | 19 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468.7.a | — | 19 | 2 | 17 | 0 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`,… |
| 468.7.b | — | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`,… |
| 468.7.c | — | 16 | 2 | 14 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/BattlefieldTriggersTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 469 | Scoring | 26 | 2 | 4 | 20 | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md`,… |
| 470 | Scoring | 30 | 1 | 17 | 12 | `docs/tasks/task-06-move-combat-showdown.md`, `docs/PROJECT_GUIDELINES.md`, `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` |
| 470.1 | Scoring | 28 | 5 | 16 | 7 | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, `src/Plugin/Riftbound/Game/Layers/ReplacedProcedure.php`,… |
| 470.2 | — | 11 | 1 | 6 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 470.3 | — | 8 | 1 | 3 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 471 | — | 17 | 3 | 10 | 4 | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`,… |
| 471.1 | Conquer | 116 | 10 | 96 | 10 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 471.1.b | — | 9 | 0 | 0 | 9 | `docs/tasks/task-40-emetteurs-de-combat.md`, `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-06-move-combat-showdown.md` |
| 471.2 | Hold | 81 | 6 | 60 | 15 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 472 | — | 67 | 14 | 42 | 11 | `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedBattlefieldsTest.php`,… |
| 473 | — | 25 | 0 | 14 | 11 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`,… |
| 473.1 | — | 28 | 5 | 23 | 0 | `src/Plugin/Riftbound/.agent/moteur/13-permissions.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 473.1.a.1 | — | 3 | 0 | 2 | 1 | `docs/tasks/phase-3/E3-evaluateur/3.5-terminalsweep.md`, `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 473.1.b | — | 52 | 5 | 33 | 14 | `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `docs/tasks/phase-3/E3-evaluateur/1.12-gate-et-gateresult.md`,… |
| 473.1.b.1 | — | 18 | 0 | 10 | 8 | `docs/tasks/phase-3/E3-evaluateur/3.5.2-la-porte-1-restreint-son-but-au-lieu-qui-peut-scorer.md`,… |
| 473.2 | — | 8 | 1 | 6 | 1 | `src/Plugin/Riftbound/Game/Action/ScoreHolds.php`,… |
| 473.2.a | Conquer abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 473.2.b | Hold abilities | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` |
| 473.2.c | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 474 | — | 34 | 6 | 23 | 5 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md`,… |
| 475 | Layers | 62 | 0 | 55 | 7 | `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 476 | — | 66 | 0 | 4 | 62 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-101-les-nombres-derives.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 477 | — | 17 | 0 | 5 | 12 | `docs/PROJECT_GUIDELINES.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/adr/0045-schema-1-33-stunned.md` |
| 477.1 | — | 27 | 0 | 5 | 22 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 478 | — | 162 | 4 | 132 | 26 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/RecordingCharacteristics.php`,… |
| 478.1 | — | 4 | 0 | 0 | 4 | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`,… |
| 478.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 478.3 | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 478.4 | — | 28 | 5 | 19 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/MightyNonRecruitAndSpentBuffsTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 479 | — | 93 | 5 | 62 | 26 | `docs/tasks/task-43-static.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 479.1 | — | 72 | 9 | 58 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 479.1.b | — | 8 | 0 | 5 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Service/GameSetup/CopyTextShape.php`,… |
| 479.1.b.1 | — | 14 | 3 | 9 | 2 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksFiftyThreeToEightyTwoTest.php`, `src/Plugin/Riftbound/Game/Layers/CopyOf.php`,… |
| 479.1.c | — | 13 | 2 | 9 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Layers/CopyOf.php`,… |
| 479.2 | — | 42 | 1 | 28 | 13 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 479.2.a | — | 87 | 11 | 64 | 12 | `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 479.2.b | — | 16 | 0 | 6 | 10 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 479.3 | — | 183 | 15 | 161 | 7 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 479.3.a | — | 88 | 16 | 67 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 479.3.b | — | 34 | 1 | 29 | 4 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 479.3.c | Abilities | 5 | 0 | 3 | 2 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Layers/TextCopies.php`,… |
| 479.4 | — | 139 | 17 | 114 | 8 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 479.4.a | — | 26 | 3 | 19 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`,… |
| 479.4.b | — | 102 | 12 | 85 | 5 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 479.4.c | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`,… |
| 479.4.d | Might Bonuses | 11 | 0 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/AttachedMightBonusShape.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 479.4.e | — | 30 | 2 | 27 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`,… |
| 479.4.e.1 | — | 6 | 1 | 4 | 1 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 479.4.e.1.a | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 479.4.e.1.b | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 479.4.e.2 | — | 11 | 3 | 7 | 1 | `src/Plugin/Riftbound/Game/Layers/ModifierOperation.php`, `tests/Api/GameSessionOptionalCostTest.php`,… |
| 479.4.e.2.a | — | 3 | 0 | 2 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 479.4.e.2.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 479.4.f | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 480 | — | 55 | 0 | 37 | 18 | `docs/adr/0021-schema-1-16-activeeffects.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 480.1 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 480.1.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/adr/0021-schema-1-16-activeeffects.md` |
| 480.1.b | — | 1 | 0 | 1 | 0 | `docs/adr/0021-schema-1-16-activeeffects.md` |
| 481 | — | 28 | 0 | 25 | 3 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Service/GameSetup/DerivedAmountShape.php`,… |
| 482 | — | 67 | 0 | 58 | 9 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Scenario/ReplayableScenarioTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 482.1 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`,… |
| 482.1.a | Timestamps | 11 | 0 | 11 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` |
| 482.1.b | Timestamps | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 482.2 | — | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 482.3 | — | 17 | 0 | 17 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php` |
| 483 | Modes of Play | 7 | 0 | 4 | 3 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/PROJECT_GUIDELINES.md`,… |
| 484 | — | 2 | 0 | 0 | 2 | `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`,… |
| 485 | — | 10 | 0 | 1 | 9 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 485.1 | Number of Players | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Game/Chain/ChainProcess.php` |
| 485.2.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 485.3 | Victory Score | 9 | 0 | 9 | 0 | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md`, `docs/etude/fiches/07-bilan.md`, `docs/etude/variables.md` |
| 485.4 | Battlefield Count | 12 | 0 | 5 | 7 | `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md`, `docs/tasks/task-55-create-token.md`,… |
| 485.4.a | — | 1 | 0 | 1 | 0 | `docs/adr/0041-l-ordre-d-affichage-des-battlefields.md` |
| 485.5 | Setup | 2 | 0 | 1 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/.agent/plateau.md` |
| 485.7 | First Turn Process | 21 | 1 | 8 | 12 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 486 | — | 1 | 1 | 0 | 0 | `tests/Plugin/Riftbound/Game/ModeParametersTest.php` |
| 487 | — | 24 | 1 | 21 | 2 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 487.1 | — | 2 | 0 | 2 | 0 | `docs/getdesign.md`, `docs/rules-diff-2026-10-09.md` |
| 487.3 | Victory Score | 10 | 1 | 8 | 1 | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md`, `docs/etude/fiches/07-bilan.md`, `docs/etude/variables.md` |
| 487.4 | Battlefield Count | 30 | 3 | 26 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 487.4.a | — | 23 | 4 | 19 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `tests/Plugin/Riftbound/Service/RiftboundDeckLegalityTest.php`, `docs/getdesign.md` |
| 487.5 | Setup | 60 | 6 | 43 | 11 | `docs/getdesign.md`, `tests/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyseTest.php`,… |
| 487.7 | First Turn Process | 77 | 3 | 70 | 4 | `docs/getdesign.md`, `src/Plugin/Riftbound/Game/Boardgame.php`, `tests/Plugin/Riftbound/Game/Turn/RiftboundTurnEngineTest.php` |
| 488 | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/document/deck-analyse/README.md`, `docs/tasks/phase-3/E1-etage-information/3.1-playgamecontextfactory.md`,… |
| 488.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 488.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 488.4.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 488.5 | Setup | 4 | 0 | 4 | 0 | `docs/rules-diff-2026-10-09.md`, `docs/getdesign.md`, `src/Plugin/Riftbound/document/deck-analyse/limits.md` |
| 488.6.a.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489 | — | 1 | 0 | 0 | 1 | `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md` |
| 489.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 489.4 | Battlefield Count | 3 | 0 | 3 | 0 | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md`, `docs/etude/fiches/07-bilan.md`, `docs/etude/variables.md` |
| 489.4.a | — | 2 | 0 | 2 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.5 | Setup | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 489.7 | First Turn Process | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 490.2 | — | 6 | 0 | 1 | 5 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md`,… |
| 490.3 | Victory Score | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/document/boardgame.md` |
| 490.4.a | — | 3 | 0 | 3 | 0 | `docs/rules-diff-2026-10-09.md` |
| 490.5 | Setup | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 490.7 | First Turn Process | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 491 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 491.5 | Setup | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.6.a.3 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.7 | First Turn Process | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md`, `src/Plugin/Riftbound/Game/GameMode.php`,… |
| 491.8 | Unique Rules | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.8.a | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.8.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 491.8.b.1 | Battlefields | 1 | 0 | 0 | 1 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` |
| 491.8.c | Control | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.8.f | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.8.g | — | 5 | 0 | 4 | 1 | `docs/rules-diff-2026-10-09.md`, `docs/adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md`,… |
| 491.8.g.2 | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 491.8.i | — | 1 | 0 | 1 | 0 | `docs/rules-diff-2026-10-09.md` |
| 649 | Conceding | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Boardgame.php` |
| 700 | Additional Rules | 1 | 0 | 0 | 1 | `docs/tasks/task-98-la-charge-utile-dun-fait.md` |
| 701 | Buffs | 14 | 0 | 3 | 11 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 702 | Buffs | 6 | 0 | 4 | 2 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 702.2 | Buffs | 8 | 0 | 4 | 4 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.2.a | — | 14 | 3 | 6 | 5 | `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/CardInstance.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectZoneMap.json` |
| 702.2.b | Spending | 195 | 34 | 122 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/SpendBuffAdditionalCostTest.php`,… |
| 702.2.b.1 | — | 72 | 10 | 48 | 14 | `docs/tasks/task-26-spend-buff.md`, `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`,… |
| 702.2.b.2 | — | 36 | 7 | 19 | 10 | `tests/Plugin/Riftbound/Game/Action/BuffTest.php`, `docs/tasks/task-26-spend-buff.md`, `src/Plugin/Riftbound/Game/Action/Buff.php` |
| 702.3 | — | 81 | 8 | 53 | 20 | `docs/adr/0022-schema-1-17-buffed.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 702.3.a | — | 8 | 0 | 5 | 3 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 703 | — | 43 | 4 | 28 | 11 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 704 | Buffs | 62 | 5 | 34 | 23 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 704.1 | Buffs | 13 | 0 | 9 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 705 | — | 49 | 4 | 34 | 11 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `docs/tasks/task-26-spend-buff.md` |
| 705.1 | Champions | 9 | 0 | 4 | 5 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `src/Plugin/Riftbound/Game/CardInstance.php`,… |
| 706 | Mighty | 8 | 3 | 4 | 1 | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php`, `docs/CLAUDE_CODE_HANDOFF.md`,… |
| 707 | Mighty | 22 | 1 | 12 | 9 | `src/Plugin/Riftbound/Game/Effect/Condition/SubjectIsMighty.php`,… |
| 708 | — | 84 | 13 | 54 | 17 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/MightBoundShape.php`,… |
| 709 | — | 111 | 6 | 67 | 38 | `docs/tasks/task-25-became-mighty.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php` |
| 710 | — | 108 | 12 | 75 | 21 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 711 | — | 86 | 6 | 56 | 24 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`,… |
| 712 | Bonus Damage | 22 | 0 | 10 | 12 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 713 | Bonus Damage | 75 | 7 | 52 | 16 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/BonusDamageShape.php`,… |
| 714 | — | 20 | 4 | 10 | 6 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`, `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`,… |
| 714.1 | — | 16 | 4 | 8 | 4 | `src/Plugin/Riftbound/Game/Damage/BonusDamageModifier.php`,… |
| 714.2 | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Damage/BonusDamage.php`,… |
| 715 | — | 18 | 0 | 9 | 9 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.1 | — | 10 | 1 | 7 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 715.2 | — | 14 | 2 | 8 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.3 | — | 17 | 0 | 10 | 7 | `docs/adr/0078-schema-1-55-la-repartition-dun-split.md`,… |
| 715.4 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 715.4.a | — | 4 | 0 | 0 | 4 | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md`,… |
| 716 | Attachment | 9 | 0 | 4 | 5 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-20-effect-text-et-might-bonus.md` |
| 718 | Attached | 51 | 3 | 39 | 9 | `src/Plugin/Riftbound/Ast/Grammar/TargetPhraseParser.php`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php`,… |
| 718.1 | — | 29 | 6 | 18 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 718.2 | — | 10 | 0 | 2 | 8 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 718.3 | — | 95 | 10 | 58 | 27 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 718.4 | — | 18 | 3 | 10 | 5 | `docs/tasks/journal-plans-24-a-34.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 718.5 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-130-le-controle-qui-change.md`,… |
| 718.5.a | — | 1 | 0 | 1 | 0 | `tests/Api/GameSessionBattlefieldsTest.php` |
| 718.5.c | — | 18 | 1 | 13 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`,… |
| 718.5.d | — | 9 | 1 | 7 | 1 | `src/Plugin/Riftbound/Game/CardInstance.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 718.5.e | — | 37 | 2 | 23 | 12 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundBattlefieldView.php`,… |
| 718.5.f | — | 16 | 1 | 11 | 4 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 718.6 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 718.6.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 719 | — | 34 | 1 | 20 | 13 | `docs/tasks/task-113-le-tag-dune-population-de-passive.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 719.1 | — | 6 | 0 | 5 | 1 | `src/Plugin/Riftbound/document/deck-analyse/limits.md`, `docs/tasks/task-30-attach-equipment-might-bonus.md`,… |
| 719.2 | — | 4 | 0 | 4 | 0 | `docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 719.3 | — | 54 | 3 | 39 | 12 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `tests/Api/GameSessionBattlefieldsTest.php`, `src/Plugin/Riftbound/Game/CardInstance.php` |
| 719.3.a | — | 35 | 1 | 18 | 16 | `docs/tasks/task-53-return-et-move-d-effet.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php`,… |
| 719.4 | — | 9 | 2 | 6 | 1 | `tests/Api/GameSessionBattlefieldsTest.php`, `tests/Plugin/Riftbound/Game/Action/AttachTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md` |
| 719.5 | — | 65 | 2 | 42 | 21 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 719.5.a | — | 4 | 0 | 1 | 3 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Boardgame.php` |
| 720 | Inactive | 4 | 0 | 0 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 721 | — | 4 | 0 | 1 | 3 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`,… |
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
| 727.1.c.1.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 728 | XP | 5 | 2 | 3 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `src/Plugin/Riftbound/Resources/Knowledge/GameStructure.json`,… |
| 729 | XP | 29 | 5 | 18 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 729.1 | — | 21 | 2 | 17 | 2 | `src/Plugin/Riftbound/Ast/Index/Classification/ResourceDurability.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 729.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 729.2 | — | 17 | 1 | 7 | 9 | `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 730 | XP | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 730.1 | — | 70 | 12 | 41 | 17 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Player.php` |
| 730.2 | — | 105 | 11 | 75 | 19 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 731 | XP | 28 | 0 | 21 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 733 | — | 5 | 1 | 4 | 0 | `src/Plugin/Riftbound/Game/Player.php`, `tests/Plugin/Riftbound/Game/Effect/ExecutableEffectTest.php`,… |
| 734 | Additional Turns | 5 | 2 | 2 | 1 | `docs/CLAUDE_CODE_HANDOFF.md`, `docs/tasks/phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md`,… |
| 735 | — | 36 | 8 | 22 | 6 | `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 736 | — | 13 | 2 | 10 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/adr/0084-schema-1-61-la-file-des-tours.md`,… |
| 737 | — | 10 | 2 | 7 | 1 | `src/Plugin/Riftbound/Game/Boardgame.php`, `src/Plugin/Riftbound/Resources/Knowledge/EffectEventMap.json`,… |
| 738 | — | 49 | 3 | 35 | 11 | `src/Plugin/Riftbound/Game/Boardgame.php`, `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`,… |
| 740 | — | 15 | 0 | 11 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-35-conditional-execute.md`, `.agent/mesures.md` |
| 740.1 | — | 12 | 1 | 10 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 740.1.a | — | 520 | 73 | 384 | 63 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php`,… |
| 740.1.b | — | 10 | 1 | 5 | 4 | `docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md`,… |
| 740.2 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md`,… |
| 740.2.a | — | 184 | 22 | 110 | 52 | `docs/tasks/task-35-conditional-execute.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 740.2.b | — | 13 | 2 | 9 | 2 | `src/Plugin/Riftbound/Game/Trigger/TriggerDesignation.php`,… |
| 740.2.c | — | 16 | 2 | 10 | 4 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 740.3.a | — | 25 | 2 | 18 | 5 | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-hel… |
| 740.4.a.1 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` |
| 740.4.a.2 | — | 3 | 0 | 0 | 3 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 742 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 742.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 745 | Counters | 1 | 0 | 0 | 1 | `docs/tasks/task-97-choisir-un-joueur.md` |
| 749 | Counters | 2 | 0 | 1 | 1 | `docs/adr/0025-schema-1-23-stage-de-la-suspension.md`, `docs/tasks/task-45-index-par-numero-de-regle.md` |
| 750 | Making New Choices | 4 | 0 | 2 | 2 | `docs/getdesign.md`, `docs/tasks/task-04-effets-et-triggers.md`, `docs/tasks/task-13-ux-combat-showdown-v15.md` |
| 751 | — | 40 | 9 | 19 | 12 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
| 752.1 | — | 48 | 5 | 23 | 20 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 752.2 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 753 | — | 38 | 8 | 14 | 16 | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`, `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`,… |
| 753.1 | — | 12 | 1 | 5 | 6 | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.2 | — | 49 | 2 | 31 | 16 | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`,… |
| 753.3 | — | 9 | 1 | 2 | 6 | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`, `tests/Plugin/Riftbound/Service/GameSetup/MysticReversalNewChoicesTest.php`,… |
| 754 | — | 29 | 5 | 14 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/MysticReversalNewChoicesTest.php`, `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`,… |
| 755 | — | 15 | 0 | 7 | 8 | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`, `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`,… |
| 756 | Untargetability | 2 | 0 | 0 | 2 | `docs/tasks/journal-plans-24-a-34.md`, `docs/tasks/task-76-is-stunned-et-cant-move-it.md` |
| 757 | — | 32 | 0 | 23 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 757.1 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`, `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`,… |
| 758 | — | 25 | 2 | 17 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md`,… |
| 758.1 | — | 36 | 1 | 19 | 16 | `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php`, `tests/Plugin/Riftbound/Game/Effect/EffectExecutorTest.php`,… |
| 758.2.a | — | 2 | 0 | 0 | 2 | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` |
| 759 | Naming Cards, Types, and Tags | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` |
| 760 | — | 18 | 5 | 12 | 1 | `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectHasNamedType.php`,… |
| 762 | — | 62 | 17 | 38 | 7 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 762.1 | — | 5 | 0 | 1 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 762.2 | — | 11 | 0 | 7 | 4 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763 | — | 17 | 5 | 7 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/NamedInResolutionCardsTest.php`, `src/Plugin/Riftbound/Game/Effect/NamingVocabulary.php`,… |
| 763.1 | — | 29 | 2 | 11 | 16 | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md`,… |
| 800 | Keywords | 6 | 0 | 4 | 2 | `docs/tasks/task-01-vocabulaire-et-contrats.md`, `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`,… |
| 801 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/RefusalCode.php` |
| 801.3.a | — | 6 | 0 | 2 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 801.3.a.3 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 802 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` |
| 803 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` |
| 805 | Accelerate | 61 | 4 | 32 | 25 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-47-impact-d-un-diff-de-regles.md`, `docs/tasks/task-85-l-etat-d-entree.md` |
| 805.1 | Accelerate | 5 | 0 | 0 | 5 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `docs/tasks/task-217-accompagner-rup5.md`,… |
| 805.1.a | Accelerate | 27 | 2 | 14 | 11 | `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`,… |
| 805.1.b | Accelerate | 46 | 6 | 36 | 4 | `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php` |
| 805.1.b.1 | — | 13 | 3 | 9 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `tests/Api/GameSessionAccelerateTest.php`,… |
| 805.1.b.2 | — | 4 | 0 | 3 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/rules-diff-2026-10-09.md`,… |
| 805.2 | Accelerate | 22 | 5 | 16 | 1 | `tests/Api/GameSessionAccelerateTest.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`,… |
| 805.2.a | Accelerate | 8 | 0 | 4 | 4 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md`,… |
| 805.2.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 805.3 | Accelerate | 9 | 0 | 7 | 2 | `docs/tasks/task-42-couts-additionnels.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`, `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` |
| 805.4 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCard.php` |
| 805.5 | Accelerate | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php` |
| 805.6 | Accelerate | 39 | 2 | 24 | 13 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `docs/tasks/task-85-l-etat-d-entree.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 805.6.a | Accelerate | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php` |
| 806 | Action | 21 | 4 | 11 | 6 | `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 806.1 | Action | 23 | 2 | 16 | 5 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 806.1.a | — | 8 | 0 | 8 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`, `src/Plugin/Riftbound/document/deck-analyse/kpi-permission.md`,… |
| 806.1.b | Action | 7 | 1 | 4 | 2 | `docs/tasks/phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md`, `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`,… |
| 806.1.c | Action | 1 | 0 | 0 | 1 | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` |
| 806.1.c.1 | — | 4 | 0 | 4 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 806.1.c.2 | — | 23 | 1 | 17 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 806.2 | — | 10 | 0 | 7 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md`,… |
| 806.3 | Action | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php` |
| 806.4 | — | 24 | 2 | 14 | 8 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Game/Layers/GrantedPermission.php`,… |
| 806.4.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Layers/PermissionGrants.php` |
| 806.4.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-29-capacites-activees.md`, `docs/tasks/task-33-offre-add-ready.md`, `src/Plugin/Riftbound/Game/Chain/ChainItemStatus.php` |
| 807 | Assault | 58 | 6 | 34 | 18 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1 | Assault | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 807.1.a | — | 11 | 3 | 8 | 0 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEmpoweredAbilityTest.php`, `src/Plugin/Riftbound/Game/Effect/ModifierInstruction.php`,… |
| 807.1.b | Assault | 22 | 3 | 15 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksOneTwentyNineToOneFiftyFourTest.php`,… |
| 807.1.b.2 | — | 15 | 1 | 11 | 3 | `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`,… |
| 807.1.b.3 | — | 45 | 3 | 38 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 807.1.c | — | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`, `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`,… |
| 807.1.d.1 | Assault | 32 | 3 | 21 | 8 | `tests/Api/GameSessionFriendlyPassiveTest.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.2 | — | 104 | 2 | 81 | 21 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`, `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`,… |
| 807.3 | Assault | 1 | 0 | 0 | 1 | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` |
| 808 | Deathknell | 19 | 3 | 6 | 10 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 808.1.b.1 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php`, `tests/Api/GameSessionTriggerTest.php` |
| 808.1.c | — | 28 | 3 | 16 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Trigger/TriggerAmplifier.php`,… |
| 808.1.c.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 808.1.d | — | 31 | 2 | 24 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerAmplifierTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 808.1.d.1 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 808.1.d.2 | — | 76 | 6 | 55 | 15 | `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`,… |
| 808.1.d.3 | — | 229 | 16 | 155 | 58 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 808.2 | — | 15 | 2 | 5 | 8 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceBombAndDeployReadersTest.php`,… |
| 808.2.a | — | 17 | 0 | 8 | 9 | `docs/tasks/task-40-emetteurs-de-combat.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php`,… |
| 809 | Deflect | 48 | 4 | 29 | 15 | `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php`, `docs/tasks/task-42-couts-additionnels.md`, `tests/Api/GameSessionTargetTest.php` |
| 809.1 | Deflect | 2 | 0 | 1 | 1 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.b | — | 3 | 0 | 1 | 2 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.b.2 | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 809.1.b.3 | — | 24 | 5 | 14 | 5 | `docs/tasks/task-91-deflect-accorde.md`, `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Layers/AdditionalCostKeyword.php` |
| 809.1.c | — | 137 | 8 | 98 | 31 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundDeflectCostTest.php`,… |
| 809.1.c.1 | — | 59 | 7 | 37 | 15 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/PaymentSolver.php`,… |
| 809.1.d | — | 8 | 0 | 4 | 4 | `docs/tasks/task-91-deflect-accorde.md`, `docs/adr/0055-schema-1-40-le-deflect-accorde.md`,… |
| 809.2 | — | 91 | 2 | 65 | 24 | `docs/tasks/task-91-deflect-accorde.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 809.3 | Deflect | 34 | 0 | 21 | 13 | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`, `docs/tasks/task-42-couts-additionnels.md`,… |
| 810 | Ganking | 53 | 8 | 27 | 18 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 810.1 | Ganking | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 810.1.b | — | 11 | 0 | 9 | 2 | `tests/Plugin/Riftbound/Game/Action/StandardMoveTest.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Action/StandardMove.php` |
| 810.1.c | — | 5 | 2 | 2 | 1 | `tests/Plugin/Riftbound/Game/Layers/LayersResolverTest.php`, `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`,… |
| 810.1.c.1 | — | 38 | 0 | 28 | 10 | `src/Plugin/Riftbound/Game/Action/StandardMove.php`, `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.1.c.2 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php` |
| 810.2 | — | 83 | 3 | 67 | 13 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 810.3 | Ganking | 16 | 0 | 14 | 2 | `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php`, `src/Plugin/Riftbound/Game/Layers/MoveKeyword.php`,… |
| 811 | Hidden | 81 | 9 | 35 | 37 | `docs/guideline-ia-coach.md`, `src/Plugin/Riftbound/Game/Trigger/TriggerOrigin.php`,… |
| 811.1 | Hidden | 3 | 0 | 1 | 2 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md`,… |
| 811.1.b | — | 211 | 19 | 153 | 39 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c | — | 16 | 0 | 8 | 8 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md`,… |
| 811.1.c.1 | — | 29 | 0 | 23 | 6 | `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php`,… |
| 811.1.c.2 | — | 15 | 2 | 10 | 3 | `tests/Plugin/Riftbound/Game/Action/HideTest.php`, `docs/tasks/task-134-cacher-une-carte.md`, `src/Plugin/Riftbound/Game/Action/Hide.php` |
| 811.1.c.3 | — | 10 | 0 | 4 | 6 | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md`,… |
| 811.1.d | — | 30 | 0 | 16 | 14 | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md`,… |
| 811.1.d.1 | — | 51 | 7 | 36 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.1.a | — | 16 | 1 | 11 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 811.1.d.2 | — | 65 | 4 | 37 | 24 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php`, `tests/Plugin/Riftbound/Service/GameSetup/PlayingFromFacedownTest.php`,… |
| 811.1.d.3 | — | 29 | 0 | 3 | 26 | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md`, `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md`,… |
| 811.1.d.4 | — | 12 | 1 | 8 | 3 | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md`, `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md`,… |
| 811.1.d.5 | — | 12 | 2 | 9 | 1 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Service/GameSetup/HiddenBattlefieldBoundTest.php`,… |
| 811.2 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` |
| 811.3 | — | 35 | 2 | 24 | 9 | `docs/tasks/task-134-cacher-une-carte.md`, `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`,… |
| 811.5 | Hidden | 50 | 1 | 33 | 16 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 811.5.a | — | 2 | 0 | 1 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` |
| 811.6 | — | 84 | 6 | 38 | 40 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 811.6.a | — | 7 | 0 | 5 | 2 | `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md`, `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`,… |
| 812 | Legion | 23 | 3 | 17 | 3 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1 | Legion | 15 | 0 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.b.1 | Legion | 39 | 5 | 28 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Service/GameSetup/LegionAbility.php`,… |
| 812.1.b.2 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-111-legion.md` |
| 812.1.c | — | 136 | 21 | 89 | 26 | `docs/tasks/task-111-legion.md`, `tests/Plugin/Riftbound/Service/GameSetup/LegionAndTurnHistoryTest.php`,… |
| 812.2 | — | 11 | 1 | 7 | 3 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 812.3 | Legion | 22 | 1 | 14 | 7 | `docs/tasks/task-111-legion.md`, `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md`,… |
| 813 | Reaction | 22 | 3 | 15 | 4 | `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`, `src/Plugin/Riftbound/Game/RefusalCode.php`,… |
| 813.1 | Reaction | 30 | 3 | 21 | 6 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.a | — | 5 | 0 | 5 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`, `src/Plugin/Riftbound/Kpi/RiftboundPermissionKpi.php`,… |
| 813.1.b | Reaction | 22 | 1 | 17 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationWindowsTest.php`, `docs/tasks/task-29-capacites-activees.md`,… |
| 813.1.c | Reaction | 5 | 0 | 4 | 1 | `src/Plugin/Riftbound/Ast/Index/Classification/Speed.php`, `docs/tasks/phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md`,… |
| 813.1.c.1 | — | 56 | 4 | 40 | 12 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 813.1.c.2 | — | 21 | 1 | 17 | 3 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.2 | — | 13 | 0 | 8 | 5 | `docs/tasks/task-29-capacites-activees.md`, `src/Plugin/Riftbound/Game/Play/ActivationPermission.php`,… |
| 813.3 | Reaction | 16 | 1 | 13 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 813.3.a | — | 8 | 0 | 5 | 3 | `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-12-ux-chaine-reactions.md`,… |
| 813.4 | — | 28 | 3 | 17 | 8 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceDisarmSecondTextsTest.php`,… |
| 813.4.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `src/Plugin/Riftbound/Service/GameSetup/ReactionGrantShape.php` |
| 813.4.b | — | 5 | 0 | 2 | 3 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `docs/tasks/task-33-offre-add-ready.md`,… |
| 814 | Shield | 46 | 2 | 25 | 19 | `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/MightKeyword.php`,… |
| 814.1 | Shield | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/MightKeyword.php` |
| 814.1.b | Shield | 7 | 0 | 5 | 2 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 814.1.b.2 | — | 19 | 0 | 11 | 8 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 814.1.b.3 | — | 14 | 1 | 11 | 2 | `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardProfile.php`, `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php`,… |
| 814.1.c | — | 10 | 1 | 5 | 4 | `docs/tasks/task-159-les-neuf-battlefields-dogn.md`, `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`,… |
| 814.2 | — | 52 | 2 | 31 | 19 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 814.3 | Shield | 3 | 0 | 2 | 1 | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`,… |
| 815 | Tank | 42 | 4 | 20 | 18 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-23-layers-resolver-la-might-derivee.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1 | Tank | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.a | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.b | — | 21 | 1 | 14 | 6 | `docs/tasks/task-54-tank.md`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` |
| 815.1.c | — | 23 | 1 | 18 | 4 | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`, `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`,… |
| 815.1.c.1 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php` |
| 815.1.c.2 | — | 14 | 1 | 8 | 5 | `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Combat/CombatProcess.php`, `tests/Plugin/Riftbound/Game/Combat/CombatProcessTest.php` |
| 815.2 | — | 24 | 1 | 18 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`,… |
| 815.3 | Tank | 15 | 0 | 10 | 5 | `src/Plugin/Riftbound/Game/Layers/AssignmentKeyword.php`, `docs/tasks/task-54-tank.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 816 | Temporary | 33 | 4 | 14 | 15 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 816.1 | Temporary | 11 | 0 | 3 | 8 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 816.1.a | — | 6 | 0 | 4 | 2 | `docs/tasks/task-57-temporary.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 816.1.b | — | 65 | 6 | 47 | 12 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `tests/Api/GameSessionTemporaryTest.php`, `docs/tasks/task-57-temporary.md` |
| 816.1.c | — | 29 | 2 | 21 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 816.2 | — | 27 | 1 | 20 | 6 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-57-temporary.md`,… |
| 816.3 | Temporary | 48 | 6 | 33 | 9 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-57-temporary.md`,… |
| 817 | Vision | 18 | 2 | 7 | 9 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 817.1 | Vision | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 817.1.b | — | 12 | 0 | 9 | 3 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.1.c | — | 7 | 0 | 2 | 5 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2 | — | 16 | 0 | 8 | 8 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 817.2.b | — | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 818 | Equip | 20 | 1 | 10 | 9 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1 | Equip | 16 | 2 | 6 | 8 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md`,… |
| 818.1.a | Equip | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 818.1.b | Equip | 35 | 1 | 23 | 11 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-133-deux-parcours-navigateur-rouges.md`,… |
| 818.1.b.1 | Equip’s | 33 | 3 | 23 | 7 | `tests/Api/GameSessionEquipTest.php`, `docs/tasks/task-30-attach-equipment-might-bonus.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php` |
| 818.1.b.2 | — | 7 | 0 | 6 | 1 | `src/Plugin/Riftbound/Ast/Index/ChainLink.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 818.1.c | Equip | 2 | 0 | 0 | 2 | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`,… |
| 818.1.c.2 | Equip | 33 | 2 | 22 | 9 | `tests/Api/GameSessionEquipTest.php`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`,… |
| 818.1.c.3 | Equip | 27 | 1 | 19 | 7 | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md`,… |
| 818.1.c.4 | Equip | 2 | 0 | 0 | 2 | `docs/tasks/task-64-level-et-xp-depense.md` |
| 818.2 | — | 5 | 0 | 3 | 2 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 818.2.a | — | 12 | 1 | 9 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 818.3 | Equipped | 27 | 4 | 19 | 4 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Effect/Condition/BoundObjectIsEquipped.php`,… |
| 818.3.b | — | 6 | 3 | 2 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/SpiritforgedRanksEightyEightToOneTwentyTwoTest.php`,… |
| 818.4 | — | 2 | 0 | 2 | 0 | `tests/Api/GameSessionEquipTest.php` |
| 818.5 | Equip | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 819 | Quick-Draw | 44 | 3 | 25 | 16 | `docs/tasks/task-30-attach-equipment-might-bonus.md`, `docs/tasks/task-38-jouer-un-gear.md`, `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 819.1 | — | 14 | 2 | 8 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.a | Quick-Draw | 2 | 0 | 1 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php` |
| 819.1.b | — | 26 | 2 | 16 | 8 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 819.1.c | Quick-Draw | 19 | 4 | 11 | 4 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompilerTest.php`,… |
| 819.1.d | Quick-Draw | 14 | 1 | 8 | 5 | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`,… |
| 819.2 | — | 12 | 0 | 8 | 4 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/task-61-hunt-quick-draw-vision.md`,… |
| 820 | Repeat | 44 | 1 | 26 | 17 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1 | Repeat | 13 | 2 | 6 | 5 | `docs/tasks/task-42-couts-additionnels.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.a | Repeat | 1 | 0 | 0 | 1 | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` |
| 820.1.b | Repeat | 4 | 1 | 2 | 1 | `docs/tasks/task-82-executer-n-fois.md`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.c | Repeat | 67 | 7 | 50 | 10 | `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundActionFeatures.php`,… |
| 820.1.c.1 | — | 26 | 4 | 14 | 8 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`, `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php`,… |
| 820.1.c.2 | — | 62 | 6 | 41 | 15 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`,… |
| 820.1.c.3 | — | 4 | 0 | 1 | 3 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`, `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`,… |
| 820.1.d | Repeat | 33 | 5 | 20 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `src/Plugin/Riftbound/Game/Play/AdditionalCost.php`,… |
| 820.1.d.1 | — | 7 | 0 | 1 | 6 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-42-couts-additionnels.md`, `docs/tasks/journal-plans-24-a-34.md` |
| 820.2 | — | 24 | 2 | 16 | 6 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 820.2.a | — | 66 | 6 | 35 | 25 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-82-executer-n-fois.md`,… |
| 820.3 | — | 53 | 2 | 29 | 22 | `docs/tasks/task-82-executer-n-fois.md`, `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 820.3.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md` |
| 820.4 | Repeat | 5 | 0 | 0 | 5 | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`,… |
| 821 | Weaponmaster | 63 | 5 | 30 | 28 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquipTest.php`,… |
| 821.1 | Weaponmaster | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 821.1.a | Weaponmaster | 1 | 0 | 0 | 1 | `docs/tasks/task-63-weaponmaster.md` |
| 821.1.b | Weaponmaster | 12 | 0 | 6 | 6 | `docs/tasks/task-63-weaponmaster.md`, `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 821.1.c | Weaponmaster | 74 | 14 | 53 | 7 | `tests/Api/GameSessionWeaponmasterTest.php`, `tests/Plugin/Riftbound/Game/Play/TargetRequirementTest.php`,… |
| 821.1.c.1 | Weaponmaster | 5 | 1 | 1 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 821.1.c.2 | — | 32 | 3 | 20 | 9 | `docs/tasks/task-63-weaponmaster.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php`,… |
| 821.1.c.2.a | — | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 821.1.c.3 | — | 9 | 1 | 4 | 4 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`,… |
| 821.1.c.4 | — | 10 | 0 | 5 | 5 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Service/GameSetup/WeaponmasterEquip.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 821.1.c.5 | — | 19 | 3 | 8 | 8 | `docs/tasks/task-63-weaponmaster.md`, `tests/Api/GameSessionWeaponmasterTest.php`,… |
| 821.1.c.6 | — | 21 | 0 | 13 | 8 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`, `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`,… |
| 821.1.c.7 | — | 7 | 0 | 4 | 3 | `docs/tasks/task-63-weaponmaster.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 821.2 | Weaponmaster | 7 | 0 | 2 | 5 | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`,… |
| 822 | Ambush | 27 | 2 | 15 | 10 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 822.1 | Ambush | 2 | 0 | 2 | 0 | `src/Plugin/Riftbound/Game/Layers/PlayKeyword.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 822.1.a | — | 10 | 0 | 9 | 1 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCards.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 822.1.b | — | 89 | 7 | 56 | 26 | `docs/tasks/task-28-ganking-ambush.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOfferTest.php`,… |
| 822.1.c | — | 9 | 1 | 3 | 5 | `docs/tasks/task-28-ganking-ambush.md`, `docs/tasks/journal-plans-24-a-34.md`,… |
| 822.1.d | Ambush | 18 | 0 | 12 | 6 | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md`, `src/Plugin/Riftbound/Game/Play/PlayPermissions.php`,… |
| 822.2 | — | 20 | 0 | 15 | 5 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `docs/tasks/task-28-ganking-ambush.md`,… |
| 822.3 | — | 51 | 3 | 32 | 16 | `docs/tasks/task-28-ganking-ambush.md`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `tests/Plugin/Riftbound/Game/Play/PlayCardTest.php` |
| 822.3.a | — | 30 | 3 | 23 | 4 | `src/Plugin/Riftbound/Game/Chain/ChainItem.php`, `src/Plugin/Riftbound/Game/Play/PlayCard.php`,… |
| 822.4 | Ambush | 7 | 0 | 6 | 1 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Layers/ContinuousGrant.php`, `src/Plugin/Riftbound/Game/Layers/KeywordsResolver.php` |
| 823 | Hunt | 19 | 4 | 5 | 10 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `docs/tasks/journal-plans-24-a-34.md` |
| 823.1 | Hunt | 1 | 0 | 0 | 1 | `docs/tasks/task-61-hunt-quick-draw-vision.md` |
| 823.1.b | Hunt | 6 | 1 | 4 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php`,… |
| 823.1.c | Hunt | 1 | 0 | 0 | 1 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` |
| 823.1.c.1 | Hunt | 22 | 2 | 19 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetectorTest.php`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 823.1.c.2 | — | 2 | 0 | 0 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` |
| 823.1.c.3 | — | 4 | 0 | 2 | 2 | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md`,… |
| 823.2 | — | 11 | 1 | 6 | 4 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 824 | Level | 35 | 1 | 17 | 17 | `docs/tasks/task-61-hunt-quick-draw-vision.md`, `docs/tasks/task-111-legion.md`, `docs/tasks/task-91-deflect-accorde.md` |
| 824.1 | Level | 2 | 0 | 1 | 1 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php` |
| 824.1.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`, `docs/tasks/task-64-level-et-xp-depense.md`,… |
| 824.1.b | — | 13 | 0 | 11 | 2 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md`,… |
| 824.1.b.1 | — | 76 | 8 | 61 | 7 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 824.1.b.2 | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`, `src/Plugin/Riftbound/Game/Layers/LevelGrant.php` |
| 824.1.c | — | 80 | 12 | 58 | 10 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`, `src/Plugin/Riftbound/Service/GameSetup/LevelAbility.php`,… |
| 824.1.c.1 | — | 23 | 2 | 16 | 5 | `docs/tasks/task-64-level-et-xp-depense.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 824.1.d | — | 30 | 6 | 17 | 7 | `tests/Plugin/Riftbound/Service/GameSetup/UnleashedRanksThirtyOneToFiftyOneTest.php`,… |
| 825 | Unique | 8 | 3 | 5 | 0 | `src/Plugin/Riftbound/Service/RiftboundDeckLegality.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 825.1 | Unique | 1 | 0 | 0 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` |
| 825.3 | Unique | 2 | 0 | 1 | 1 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.3.a | — | 4 | 0 | 2 | 2 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.4 | — | 13 | 1 | 5 | 7 | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`,… |
| 825.5 | Unique | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` |
| 826 | Backline | 26 | 7 | 11 | 8 | `tests/Plugin/Riftbound/Command/RiftboundLongFormKeywordsCommandTest.php`,… |
| 826.3 | — | 11 | 0 | 9 | 2 | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md`, `src/Plugin/Riftbound/Kpi/RiftboundBoardKpi.php`,… |
| 826.4 | — | 13 | 0 | 11 | 2 | `src/Plugin/Riftbound/Service/GameSetup/IgnoreAssignmentKeywordShape.php`, `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md`,… |
| 826.4.b | — | 5 | 1 | 2 | 2 | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`,… |
| 826.5 | — | 5 | 0 | 3 | 2 | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md`, `src/Plugin/Riftbound/Game/Cleanup/UnitMight.php`,… |
| 826.6 | — | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 827 | Empower | 47 | 6 | 24 | 17 | `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1 | Empower | 4 | 2 | 1 | 1 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `docs/tasks/task-41-empower.md`,… |
| 827.1.a | Empower | 7 | 0 | 5 | 2 | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php`, `tests/Api/GameSessionBattlefieldsTest.php`,… |
| 827.1.b | Empower | 3 | 1 | 2 | 0 | `src/Plugin/Riftbound/Game/Play/ActivationRestriction.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 827.1.b.1 | — | 48 | 2 | 31 | 15 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Effect/ExecutableEffect.php`,… |
| 827.1.c.1 | Empower | 85 | 15 | 46 | 24 | `docs/tasks/task-41-empower.md`, `tests/Plugin/Riftbound/Service/GameSetup/RiftboundUseRestrictionTest.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.1.c.2 | Empower | 15 | 1 | 2 | 12 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`, `docs/tasks/task-41-empower.md`,… |
| 827.1.c.3 | Empower | 33 | 6 | 16 | 11 | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md`,… |
| 827.1.c.5 | Game Objects | 1 | 0 | 0 | 1 | `docs/tasks/task-217-accompagner-rup5.md` |
| 827.2 | — | 2 | 1 | 1 | 0 | `src/Plugin/Riftbound/Game/Trigger/GameEvent.php`, `tests/Api/GameSessionEmpowerTest.php` |
| 827.2.a | — | 3 | 0 | 1 | 2 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` |
| 827.4 | Empower | 1 | 0 | 1 | 0 | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` |
| 828 | Empowered | 67 | 3 | 39 | 25 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPrintedCharacteristics.php`,… |
| 828.1 | Empowered | 5 | 1 | 2 | 2 | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md`, `docs/tasks/task-41-empower.md`,… |
| 828.1.a | — | 3 | 0 | 3 | 0 | `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php`, `src/Plugin/Riftbound/document/deck-analyse/limits.md`,… |
| 828.1.b | — | 6 | 0 | 0 | 6 | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`,… |
| 828.1.b.1 | — | 107 | 4 | 86 | 17 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 828.1.c | — | 79 | 6 | 57 | 16 | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 828.1.d | — | 35 | 1 | 20 | 14 | `docs/tasks/task-41-empower.md`, `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php`,… |
| 829 | Flow | 57 | 5 | 36 | 16 | `src/Plugin/Riftbound/Game/Layers/AlternateCostKeyword.php`, `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`,… |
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
| 830 | Deploy | 36 | 7 | 21 | 8 | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 830.1 | Deploy | 3 | 0 | 2 | 1 | `docs/adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 830.1.a | Deploy | 3 | 0 | 2 | 1 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Game/Play/PlayDestinations.php`,… |
| 830.1.b | Deploy | 55 | 11 | 31 | 13 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceDeployKeywordTest.php`,… |
| 830.1.b.1 | Deploy | 29 | 3 | 20 | 6 | `src/Plugin/Riftbound/Game/Decision/Playbook/Play/PreconditionVariable.php`,… |
| 830.1.b.2 | Gear | 5 | 1 | 2 | 2 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md`,… |
| 830.1.b.3 | Non-Unit Gear | 12 | 3 | 5 | 4 | `tests/Plugin/Riftbound/Service/GameSetup/RadianceDeployKeywordTest.php`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 830.2 | — | 12 | 2 | 6 | 4 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 830.3 | Deploy | 35 | 4 | 21 | 10 | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php`,… |
| 831 | Disarm | 13 | 4 | 6 | 3 | `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 831.1 | Disarm | 2 | 0 | 0 | 2 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` |
| 831.1.a | Disarm | 2 | 0 | 0 | 2 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` |
| 831.1.b | Disarm | 9 | 1 | 3 | 5 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md`,… |
| 831.1.c | Disarm | 6 | 2 | 2 | 2 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `src/Plugin/Riftbound/Game/Layers/TriggeredKeyword.php`,… |
| 831.1.c.1 | — | 1 | 0 | 0 | 1 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` |
| 831.1.c.2 | — | 2 | 0 | 1 | 1 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` |
| 831.1.c.3 | — | 10 | 2 | 4 | 4 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `src/Plugin/Riftbound/Game/Layers/LayersResolver.php`,… |
| 831.1.d | Disarm | 18 | 4 | 9 | 5 | `tests/Plugin/Riftbound/Service/GameSetup/RadianceDisarmKeywordTest.php`, `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`,… |
| 831.1.d.1 | — | 24 | 2 | 11 | 11 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceDisarmKeywordTest.php`,… |
| 831.2 | — | 41 | 5 | 20 | 16 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceDisarmKeywordTest.php`,… |
| 831.3 | Disarm | 10 | 1 | 2 | 7 | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceDisarmKeywordTest.php`,… |
| 832 | Show Off | 14 | 2 | 8 | 4 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json`,… |
| 832.1 | Show Off | 6 | 0 | 2 | 4 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `docs/CARDAST.md`,… |
| 832.1.b | Show Off | 9 | 1 | 5 | 3 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php`, `docs/CARDAST.md` |
| 832.1.b.1 | — | 7 | 0 | 2 | 5 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`,… |
| 832.1.c | Show Off | 36 | 7 | 21 | 8 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundShowOffChoice.php`,… |
| 832.1.c.1 | Showing Off | 15 | 0 | 11 | 4 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Game/Effect/Condition/ShowedOff.php`,… |
| 832.1.c.2 | — | 62 | 22 | 32 | 8 | `src/Plugin/Riftbound/Game/Play/PlayCard.php`, `src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php`,… |
| 832.1.c.3 | — | 5 | 0 | 2 | 3 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `docs/etude/fiches/06-4-1-valeur-information.md`,… |
| 832.1.c.4 | — | 10 | 0 | 7 | 3 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceShowOffKeywordTest.php`,… |
| 832.1.d | — | 14 | 1 | 10 | 3 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Game/Play/ShownOffNote.php`,… |
| 832.1.d.1 | — | 78 | 11 | 44 | 23 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceShowOffKeywordTest.php`,… |
| 832.2 | — | 22 | 3 | 11 | 8 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `tests/Plugin/Riftbound/Service/GameSetup/RadianceShowOffKeywordTest.php`,… |
| 832.2.a | — | 7 | 0 | 3 | 4 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `src/Plugin/Riftbound/Game/Effect/Condition/ShowedOff.php`,… |
| 832.3 | Show Off | 6 | 0 | 2 | 4 | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`, `docs/CARDAST.md`, `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` |

## Citations vers un numéro que le règlement ne porte pas

Une par ligne, avec son fichier : c'est la seule section de ce rapport où le numéro de ligne compte, parce qu'il faut aller voir.

| Règle citée | Nature | Fichier | Ligne | Contexte |
|---|---|---|---|---|
| 469.1 | documentaire | `.agent/mesures.md` | 151 | <a id="conquered-remesure"></a>**`#conquered-remesure`** (2026-08-26) →… |
| 466.3.d | documentaire | `.agent/mesures.md` | 175 | <a id="trois-fois-no-result"></a>**`#trois-fois-no-result`** (—) →… |
| 477.3 | documentaire | `.agent/mesures.md` | 273 | <a id="static-arithmetic-remesure"></a>**`#static-arithmetic-remesure`**… |
| 169.10.c | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 512 | \| « to an **occupied** … battlefield » (Maduli) \| `lacksNamedConditions:… |
| 472.1.a.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 810 | VALEUR" (rule 472.1.a.1 : assignation de Might, pas un delta arithmétique… |
| 472.2.a | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 831 | 2.39), rule 472.2.a. A aussi révélé un bug distinct : la boucle de fusion de… |
| 181.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 938 | 181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un… |
| 182.1.d | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 938 | 181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un… |
| 184.5 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 939 | UNIT entre EXHAUSTED par défaut), 149.1 (le Gear entre READY par défaut), 184.5… |
| 741.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 1142 | draw 1." Réutilise TEL QUEL le concept "alone" (rule 741.1, existence négée "no |
| 460.2.c.2 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 2079 | 460.2.c.2 pour une catégorie source/cible. |
| 741.1 | documentaire | `docs/CLAUDE_CODE_HANDOFF.md` | 2095 | 741.1 : pour un objet quantifié existentiellement, "alone" ⟺ un compte de 1… |
| 480.5 | documentaire | `docs/PROJECT_GUIDELINES.md` | 231 | 2. **Sélection du Battlefield en setup** (rule 480.5) — chaque joueur choisit |
| 431.2.c | documentaire | `docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md` | 12 | Sans combat, aucun battlefield ne changeait de mains et les points n'avaient… |
| 469.2 | documentaire | `docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md` | 26 | > un chemin qu'on n'attendait pas : sans combat, aucun battlefield ne change de… |
| 431.2.c | documentaire | `docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md` | 27 | > (Hold) n'accordait jamais rien et les points avaient **une seule source**, la… |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 7 | **Décideur** : tranché par la règle — 431.3.c.1 et 195 lues au règlement |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 16 | Il y en a deux, réelles et écrites : la 431.3.c.1 (Burn Out, victoire… |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 20 | - `BurnOut::forPlayer()` cite la 431.3.c.1 et gagne sans attendre un Cleanup. |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 35 | \| **431.3.c.1** \| « *The player wins immediately, without needing to wait for… |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 38 | La 431.3.c.1 n'était pas un cas de bord au moment de la task-05 : sans Combat,… |
| 431.2.c | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 39 | changeait de mains, donc les points avaient une source unique (431.2.c) et… |
| 469.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 43 | CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est… |
| 469.2 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 43 | CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est… |
| 431.3.c.1 | documentaire | `docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md` | 43 | CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est… |
| 464.2.c.1 | documentaire | `docs/adr/0017-schema-1-12-units-et-contestedby.md` | 7 | **Décideur** : tranché par les règles 141.1.a.1, 323.11 et 464.2.c.1 |
| 464.2.c.1 | documentaire | `docs/adr/0017-schema-1-12-units-et-contestedby.md` | 21 | - `contestedBy` sert deux règles pour le prix d'une : la 323.11 (de qui… |
| 464.2.c.1 | documentaire | `docs/adr/0017-schema-1-12-units-et-contestedby.md` | 34 | fait tomber le statut) et la 464.2.c.1, qui en fait l'**Attacker** d'un Combat. |
| 466.5.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 7 | **Décideur** : tranché par les règles 466.5.a, 466.7.a et 470 |
| 466.7.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 7 | **Décideur** : tranché par les règles 466.5.a, 466.7.a et 470 |
| 466.5.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 20 | - Le Showdown ne se redérive pas : la 466.5.a efface Contested au Step 3 alors… |
| 466.7.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 20 | - Le Showdown ne se redérive pas : la 466.5.a efface Contested au Step 3 alors… |
| 466.3 | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 20 | - Le Showdown ne se redérive pas : la 466.5.a efface Contested au Step 3 alors… |
| 466.5.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 29 | Attacker/Defender. Il ne se **redérive pas** : la 466.5.a efface Contested au… |
| 466.7.a | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 30 | 466.7.a ne retire les désignations qu'à la toute fin, et c'est précisément dans… |
| 466.3 | documentaire | `docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md` | 31 | la 466.3 s'en sert pour dire qui a gagné ; |
| 422.1.a | documentaire | `docs/adr/0020-schema-1-15-suspended.md` | 12 | La 422.1.a fait choisir les cartes à défausser à celui qui exécute, au milieu… |
| 422.1.a | documentaire | `docs/adr/0020-schema-1-15-suspended.md` | 27 | arrêtée pour demander** (419.3, 422.1.a) : quel item résout, quel siège doit… |
| 422.1.a | documentaire | `docs/adr/0020-schema-1-15-suspended.md` | 30 | `Discard`, dont la 422.1.a fait choisir les cartes à celui qui l'exécute. |
| 477.3.b | documentaire | `docs/adr/0021-schema-1-16-activeeffects.md` | 21 | - Ce qu'elle ne porte PAS : ni la Might résultante (elle se recalcule), ni… |
| 477.3 | documentaire | `docs/adr/0021-schema-1-16-activeeffects.md` | 29 | moteur sache exécuter (« *Give a unit +2 [M] this turn* », 477.3). |
| 480.3 | documentaire | `docs/adr/0021-schema-1-16-activeeffects.md` | 42 | d'application de la 480.3 sans perdre un seul champ. Un test de sérialisation… |
| 477.3.b | documentaire | `docs/adr/0021-schema-1-16-activeeffects.md` | 48 | stocké en est un par construction), ni la limitation de la 477.3.b (le… |
| 426.1.b.1 | documentaire | `docs/adr/0022-schema-1-17-buffed.md` | 31 | Buff on a Unit at a time* » — et que la 426.1.b.1 en fait une propriété du… |
| 426.1.b.2 | documentaire | `docs/adr/0022-schema-1-17-buffed.md` | 33 | règle ne connaît pas. La 426.1.b.2 nomme l'exception (« *Some effects may grant… |
| 477.3 | documentaire | `docs/adr/0022-schema-1-17-buffed.md` | 45 | calcul de la 477.3, comme `damage` (417.1.b) et `exhausted` (414). La frontière… |
| 477.2 | documentaire | `docs/adr/0023-schema-1-18-keyword-accorde.md` | 7 | **Décideur** : tranché par la règle 477.2 |
| 480.3 | documentaire | `docs/adr/0023-schema-1-18-keyword-accorde.md` | 20 | - `layer` dit déjà laquelle des deux couches est en jeu, et l'ordre d'une liste… |
| 477.2 | documentaire | `docs/adr/0023-schema-1-18-keyword-accorde.md` | 27 | le **mot-clef accordé** de la couche Ability (477.2), c'est-à-dire ce qu'un «… |
| 480.3 | documentaire | `docs/adr/0023-schema-1-18-keyword-accorde.md` | 33 | liste unique est le timestamp de la 480.3 pour tous les effets. Deux listes… |
| 422.1.a | documentaire | `docs/adr/0025-schema-1-23-stage-de-la-suspension.md` | 29 | base**, et la 383.3.b.1 exige qu'il soit payé *pour la finaliser* — donc un… |
| 441.1.b | documentaire | `docs/adr/0028-schema-1-26-empowered.md` | 37 | Empowered or it isn't.* » (441.1.a), que la 441.1.b redit du côté du geste.… |
| 441.1.c.1 | documentaire | `docs/adr/0028-schema-1-26-empowered.md` | 39 | la 702.3 (« *only one Buff at a time* »), un raisonnement d'un pas de plus. La… |
| 180.1 | documentaire | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` | 7 | **Décideur** : tranché par les règles 180.1, 186.1 et 119 |
| 180.1 | documentaire | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` | 30 | - **`CardInstance::$isToken`** — « *cet objet est un token* » (180.1). C'est un… |
| 439.2.b | documentaire | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` | 42 | lecture **EXACTE** plutôt qu'un défaut : la 439.2.b réserve la création aux… |
| 477.2 | documentaire | `docs/adr/0033-schema-1-20-ganking-accorde.md` | 27 | **vocabulaire** d'`activeEffects[].keyword`. La couche Ability (477.2) sait… |
| 469.1 | documentaire | `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` | 48 | \| **3 — hétéro-produit** \| le fait se produit et personne ne peut décliner ce… |
| 464.2.c | documentaire | `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` | 48 | \| **3 — hétéro-produit** \| le fait se produit et personne ne peut décliner ce… |
| 413.2.a | documentaire | `docs/adr/0040-le-grain-d-un-refus-est-l-action.md` | 48 | \| **3 — hétéro-produit** \| le fait se produit et personne ne peut décliner ce… |
| 410.1 | documentaire | `docs/adr/0044-le-defaut-de-main-phase-active.md` | 28 | politique que ce profil résout pour la 410.1 qui change. |
| 423.1.a.2 | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 21 | 423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of… |
| 423.1.c | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 23 | 423.1.c. A Stunned Unit must still have damage applied to it equal to, or… |
| 423.1.c | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 35 | - **Ce n'est PAS une couche de la 477**, et la 423.1.c le dit mot pour mot : la… |
| 465.2.a | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 38 | de la 465.2.a/b — un lecteur, jamais la valeur. |
| 423.1.a.2 | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 39 | - **Ce n'est pas non plus un `ActiveEffect` de durée** : la 423.1.a.2 nomme le… |
| 423.1.a.1 | documentaire | `docs/adr/0045-schema-1-33-stunned.md` | 41 | accepte deux entrées identiques là où la 423.1.a.1 en refuse une seconde. Le… |
| 422.5 | documentaire | `docs/adr/0046-schema-1-34-location-en-resolution.md` | 59 | résolution vient d'un « *Discard X* » (422.5) que la 449 n'écrit pas. Une… |
| 420.2.b | documentaire | `docs/adr/0046-schema-1-34-location-en-resolution.md` | 77 | la 810.1.c.1 ne parlant que du Standard Move. La 144.4 borne le Standard Move… |
| 447.2.a | documentaire | `docs/adr/0046-schema-1-34-location-en-resolution.md` | 79 | deux bornes qui vaudraient pour tous les Moves — 447.2.a, 447.2.b et 449.2 —… |
| 447.2.b | documentaire | `docs/adr/0046-schema-1-34-location-en-resolution.md` | 79 | deux bornes qui vaudraient pour tous les Moves — 447.2.a, 447.2.b et 449.2 —… |
| 465.2.c.8 | documentaire | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md` | 70 | - **Le règlement va plus loin que la décision sur une carte**, et il vaut… |
| 465.2.c.9 | documentaire | `docs/adr/0047-la-definition-lemporte-sur-la-forme.md` | 71 | et la 465.2.c.9 nomment `Caitlyn, Patrolling` **« *with the Backline ability*… |
| 477.3 | documentaire | `docs/adr/0049-schema-1-36-la-permission-retiree.md` | 47 | `ActiveEffect` portait deux sortes : l'arithmétique (477.3) et le mot-clef… |
| 477.2 | documentaire | `docs/adr/0049-schema-1-36-la-permission-retiree.md` | 47 | `ActiveEffect` portait deux sortes : l'arithmétique (477.3) et le mot-clef… |
| 423.1.a.2 | documentaire | `docs/adr/0049-schema-1-36-la-permission-retiree.md` | 62 | ### 3. Elle expire à la 317.2.c, et JAMAIS au 3d de la 423.1.a.2 |
| 423.1.a.2 | documentaire | `docs/adr/0049-schema-1-36-la-permission-retiree.md` | 65 | pourtant **deux règles** : le Stun tombe au 3d du ménage de fin de tour… |
| 444.2.c | documentaire | `docs/adr/0050-schema-1-37-le-cout-en-resolution.md` | 64 | ### 3. Le paiement se fait DEPUIS LES SOURCES, par la 444.2.c (⚖️ n°3, option A) |
| 390.4 | documentaire | `docs/adr/0051-schema-1-38-les-capacites-retardees.md` | 19 | 390.4. Delayed Passive Abilities are Passive Abilities that are applicable only… |
| 423.1.a.2 | documentaire | `docs/adr/0051-schema-1-38-les-capacites-retardees.md` | 61 | effets « *this turn* » (317.2.c) et que le Stun (423.1.a.2) — le règlement met… |
| 390.4 | documentaire | `docs/adr/0051-schema-1-38-les-capacites-retardees.md` | 86 | - **la 390 nomme trois sortes, cette tranche en écrit UNE** — la passive… |
| 390.2 | documentaire | `docs/adr/0051-schema-1-38-les-capacites-retardees.md` | 87 | déclencheur retardé (390.2) est refusé `delayed:trigger:{event}`, et un… |
| 390.3 | documentaire | `docs/adr/0051-schema-1-38-les-capacites-retardees.md` | 88 | (390.3) tombe **dans ce compte** faute d'un champ de grammaire qui enregistre… |
| 390.2 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 1 | # ADR 0053 — Schéma CardAst 2.158 — `replacesEvent`, le « *instead* » qui… |
| 390.3 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 1 | # ADR 0053 — Schéma CardAst 2.158 — `replacesEvent`, le « *instead* » qui… |
| 390.2 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 13 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 390.3 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 16 | 390.3. Delayed Replacements are Replacement Effects that can be recognized by… |
| 390.2 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 30 | La première est un déclencheur (390.2) : l'unité meurt, **puis** le token… |
| 390.3 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 31 | Replacement (390.3) : le rappel arrive **à la place** de la mort.… |
| 390.3 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 43 | marqueurs que la 390.3 nomme elle-même et sur eux seuls : un « *instead* » en… |
| 390.3 | documentaire | `docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md` | 89 | `DelayedAbilityShape` refuse `delayed:replacement` (370, 390.3) au lieu de… |
| 390.2 | documentaire | `docs/adr/0054-schema-1-39-un-chain-item-sans-source.md` | 1 | # ADR 0054 — Schéma Boardgame 1.39 — un Chain Item SANS source, la capacité… |
| 390.2 | documentaire | `docs/adr/0054-schema-1-39-un-chain-item-sans-source.md` | 13 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 390.4 | documentaire | `docs/adr/0054-schema-1-39-un-chain-item-sans-source.md` | 22 | La task-86 a écrit la **passive** retardée (390.4) et laissé le **déclencheur**… |
| 390.2 | documentaire | `docs/adr/0054-schema-1-39-un-chain-item-sans-source.md` | 22 | La task-86 a écrit la **passive** retardée (390.4) et laissé le **déclencheur**… |
| 477.2.a | documentaire | `docs/adr/0055-schema-1-40-le-deflect-accorde.md` | 21 | 477.2.a. This layer deals with non-Copy effects that grant, remove, or replace… |
| 427.4 | documentaire | `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md` | 15 | 427.4. Banishing is a Limited Action. |
| 427.4.a | documentaire | `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md` | 16 | 427.4.a. Players may only Banish cards or permanents when Game Effects direct… |
| 427.4.a | documentaire | `docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md` | 53 | n'ouvre le Bannissement à personne et la 427.4.a réserve le Banish aux Game… |
| 434.1.a.1 | documentaire | `docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md` | 18 | 434.1.a.1 One card will be designated as the one being Attached … The other… |
| 434.1.a.1 | documentaire | `docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md` | 71 | seule des sept à porter un objet, les six autres étant des mots. Le sujet est… |
| 465.2.c.4 | documentaire | `docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md` | 15 | 465.2.c.4 Units cannot have more damage assigned to them than the minimum… |
| 422.1.a | documentaire | `docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md` | 36 | et du `detail` de la 422.1.a. La différence est observable et ce n'est pas une… |
| 469.1 | documentaire | `docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md` | 37 | **sans Combat** (469.1, une unité qui entre sur un lieu vide) n'assigne aucun… |
| 465.2.c.4 | documentaire | `docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md` | 58 | \| `Showdown::$excessAssigned` \| 465.2.c.4 \| **deux pas de moteur** séparent… |
| 402.3 | documentaire | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md` | 14 | 402.3. If legal options are not available for an Activated Ability, it is not… |
| 416.6 | documentaire | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md` | 19 | 416.6. This action, when instructed, is sometimes formatted as "Recycle X from… |
| 402.3 | documentaire | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md` | 58 | offerte ; une activée a été **déclarée** par son contrôleur, et la 402.3 l'a… |
| 416.6 | documentaire | `docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md` | 69 | les questions de la 416.6, donc ce qui reste — refermer, puis finaliser si le… |
| 419.4.a | documentaire | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md` | 14 | 419.4.a. Any such triggered abilities trigger when the act of playing the card… |
| 419.4.a.1 | documentaire | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md` | 16 | 419.4.a.1. If a game effect prevents the resolution of the card—for example,… |
| 419.4.a | documentaire | `docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md` | 35 | **jamais** `card_played` — que la task-72 a déplacé à la résolution par la… |
| 444.2.c | documentaire | `docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md` | 56 | l'option B (laisser le contrôleur choisir, 444.2.c) aurait ajouté une attente… |
| 419.3.b | documentaire | `docs/adr/0070-schema-1-49-la-pile-de-continuations.md` | 17 | 419.3.b. Treat all steps of Play as normal, except as noted by the game effect… |
| 421.4 | documentaire | `docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md` | 15 | 421.4. If a facedown card would change zones or if the game ends, its owner… |
| 131.4 | documentaire | `docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md` | 89 | (131.4, la stance de `CostModifier` `#derive-jamais-stocke`), et un `CardCost`… |
| 422.1.b | documentaire | `docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md` | 92 | source et le siège qui cache, la forme d'un `card_discarded` (422.1.b), et… |
| 419.4.a | documentaire | `docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md` | 84 | `card_played` (419.4.a) doit dire d'où. `EmittedEvent::$playedFrom` le porte —… |
| 411.4 | documentaire | `docs/adr/0073-schema-1-52-lidentite-du-fait.md` | 15 | 411.4. If an ability triggers when "you" do something, it triggers when a Game… |
| 419.4.a | documentaire | `docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md` | 19 | 419.4.a. Any such triggered abilities trigger when the act of playing the card… |
| 419.4.a | documentaire | `docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md` | 35 | déclenchée de pose résout, et un sort crie `card_played` à sa résolution… |
| 419.4.a | documentaire | `docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md` | 93 | - le cri d'un **permanent** part à la pose (419.4.a) et porte le fait sans… |
| 428.1.a | documentaire | `docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md` | 32 | site unique du Kill (`Kill::announce()`, les DEUX causes de la 428.1.a) AVANT… |
| 421.4 | documentaire | `docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md` | 33 | stance du « *would* » de la 421.4 — sur le cri `permanent_killed`.… |
| 426.1.b.2 | documentaire | `docs/adr/0081-schema-1-58-plusieurs-buffs.md` | 1 | # ADR 0081 — Schéma 1.58 — plusieurs Buffs sur une unité (426.1.b.2, 703) |
| 426.1.b.2 | documentaire | `docs/adr/0081-schema-1-58-plusieurs-buffs.md` | 14 | 426.1.b.2. Some effects may grant a Game Object permission to be Buffed… |
| 441.1.c.1 | documentaire | `docs/adr/0081-schema-1-58-plusieurs-buffs.md` | 60 | - `be_empowered_again` (441.1.c.1) demanderait la même montée sur `$empowered`,… |
| 477.1.a.1 | documentaire | `docs/adr/0082-schema-1-59-la-couche-trait.md` | 15 | 477.1.a.1. … Example: A spell reads "A unit's Might becomes 4 this turn." The… |
| 477.3.b | documentaire | `docs/adr/0082-schema-1-59-la-couche-trait.md` | 43 | 477.3.b. Aucune recette n'est relue, donc le point fixe de la 476 n'est pas… |
| 477.1.b | documentaire | `docs/adr/0082-schema-1-59-la-couche-trait.md` | 60 | - `become_copy_of` (477.1.b) garde son refus par son nom… |
| 477.2 | documentaire | `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` | 1 | # ADR 0083 — Schéma 1.60 — les capacités EMPRUNTÉES (477.2) |
| 477.2.a | documentaire | `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` | 13 | 477.2.a. This layer deals with non-Copy effects that grant, remove, or replace… |
| 472.2.a | documentaire | `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` | 59 | - la citation « 472.2.a » de la grammaire est corrigée en 477.2.a… |
| 477.2.a | documentaire | `docs/adr/0083-schema-1-60-les-capacites-empruntees.md` | 59 | - la citation « 472.2.a » de la grammaire est corrigée en 477.2.a… |
| 437.1.a.1 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 13 | 437.1.a.1. Prevent includes any applied Bonus Damage when determining the total… |
| 437.1.b.1 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 14 | 437.1.b.1. Prevent actions are usually formatted as "Prevent the next X… |
| 437.5 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 21 | 437.5. … The damage dealt as a result of that assignment will be affected by… |
| 437.7 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 22 | 437.7. Prevent is a Delayed Replacement Effect. |
| 437.1.a.1 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 39 | \| le site des dégâts consomme les Prevent Values dans l'ordre de pose, AVANT… |
| 437.5 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 40 | \| les trois sites qui marquent des dégâts le lisent : un Deal, une répartition… |
| 437.5.a | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 40 | \| les trois sites qui marquent des dégâts le lisent : un Deal, une répartition… |
| 390.4 | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 41 | \| « *all spell and ability damage this turn* » est une passive RETARDÉE `each`… |
| 437.1.b.1.b | documentaire | `docs/adr/0093-schema-1-62-le-prevent-value.md` | 61 | - « *All* » comme Prevent Value (437.1.b.1.b) n'a aucun occupant et reste… |
| 402.3 | documentaire | `docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md` | 62 | - une capacité MODALE est désormais filtrée mode par mode (355.8, 402.3) —… |
| 416.6 | documentaire | `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md` | 45 | 416.6. This action, when instructed, is sometimes formatted as "Recycle X from… |
| 422.1.a | documentaire | `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md` | 52 | carte d'un Trash en résolution — la défausse de la 422.1.a demande dans une… |
| 416.6 | documentaire | `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md` | 54 | **`trash_choice`** (`SuspensionStage::TrashChoice`, règle 416.6), ouverte… |
| 416.4 | documentaire | `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md` | 55 | porte plus que le nombre (416.4 : sinon tout le Trash, sans question). Les deux… |
| 416.5 | documentaire | `docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md` | 72 | l'ordre aléatoire de la 416.5 — un écart nommé, qu'aucune carte ne relit ; |
| 417.1.e.1 | documentaire | `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md` | 16 | 417.1.e.1. Only Valid Damage is Dealt. |
| 390.2 | documentaire | `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md` | 17 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 465.2.d | documentaire | `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md` | 42 | Combat Damage Step (465.2.d) —, après le marquage et pour un dégât non nul… |
| 417.1.e.1 | documentaire | `docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md` | 42 | Combat Damage Step (465.2.d) —, après le marquage et pour un dégât non nul… |
| 466.7.c | documentaire | `docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md` | 13 | 466.7.c. All "this combat" effects expire simultaneously. |
| 103.2.a.3 | documentaire | `docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md` | 14 | 103.2.a.3. A player's Chosen Champion is both the specific card chosen for this… |
| 103.2.a.2 | documentaire | `docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md` | 31 | différents partageant le même tag de Legend (103.2.a.2) ; |
| 466.7.c | documentaire | `docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md` | 41 | 1. `activeEffects[].duration` gagne **`this_combat`**… |
| 103.2.a.3 | documentaire | `docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md` | 43 | 2. une `CardInstance` gagne la clef **`chosenChampion`**… |
| 387.1.b | documentaire | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md` | 15 | 387.1.b. "Do one of the following" can instead be "Do X of the following" or… |
| 191.2.a | documentaire | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md` | 36 | 191.2. For Spells, they are the Spell's Controller. 191.2.a. That player… |
| 419.4.a | documentaire | `docs/adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md` | 48 | (419.4.a, le `card_played` crié à la résolution). Un sort volé sépare les deux. |
| 204.3.b | documentaire | `docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md` | 24 | attente, plus **`amount: {min, max}`** quand un montant est offert (204.3.b). |
| 416.5.a | documentaire | `docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md` | 23 | 416.5.a. If 2 or more cards are Recycled to the Rune Deck simultaneously, they… |
| 416.5.a | documentaire | `docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md` | 38 | - **deux `stage` de résolution** — `subset` (355.11.b) et `rune_order`… |
| 424.1.a.3 | documentaire | `docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md` | 13 | 424.1.a.3. The state of being Revealed lasts for the duration specified by the… |
| 477.1.a | documentaire | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md` | 13 | 477.1.a. This layer deals with effects that grant, remove, or replace inherent… |
| 390.5.b | documentaire | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md` | 14 | 390.5.b. If the Delayed Linked Ability references the source of the abilities,… |
| 477.2.a | documentaire | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md` | 15 | 477.2.a. [Ability-Altering Effects] — effects that use the words "give",… |
| 477.1.a | documentaire | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md` | 20 | Equipment, attach it to me.* » Le contrôle est un TRAIT (477.1.a), et sa… |
| 390.5.b | documentaire | `docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md` | 20 | Equipment, attach it to me.* » Le contrôle est un TRAIT (477.1.a), et sa… |
| 427.3.a | documentaire | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md` | 14 | 427.3.a. Separate instances of an object or effect banishing cards do not… |
| 437.7 | documentaire | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md` | 18 | 437.7. Prevent is a Delayed Replacement Effect. |
| 427.3.a | documentaire | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md` | 23 | 427.3.a) — le Deathknell que l'Effect Text appose au porteur en fait partie, la… |
| 437.7 | documentaire | `docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md` | 31 | `Counter Strike` : « *The next time that unit would be dealt damage this turn,… |
| 438.7.b | documentaire | `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md` | 18 | 438.7.b. To Swap Back, the token stops existing and the original card is… |
| 438.7.c | documentaire | `docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md` | 20 | 438.7.c. If there is nothing in Banishment to swap back to then this object can… |
| 387.1.b | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 16 | 387.1.b. "Do the following" … The effect will specify which of the related… |
| 422.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 18 | 422.1.a. The player who is performing the discard chooses which card(s) … to… |
| 477.1.b.1 | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 20 | 477.1.b.1. When one Game Object becomes a copy of another, all copyable traits… |
| 477.1.b.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 22 | 477.1.b.1.a. Copyable traits are: Name Super Type Type Tags Cost Domain Rules… |
| 422.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 31 | La défausse en résolution (422.1.a) ne laissait aucune trace de LAQUELLE, et le… |
| 422.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 43 | la question de la 422.1.a a défaussée à ce rang, relue par le Reflexive Trigger… |
| 477.1.b.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 47 | copie, la marque garde ce que la 477.1.b.1.a ne copie pas (sa Might) et ce… |
| 477.1.b.1.a | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 62 | chemin qu'il lisait déjà. Seule la Might, que la 477.1.b.1.a ne copie pas, se… |
| 477.1.b.1.b | documentaire | `docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md` | 69 | - Une copie de copie copie les traits REÇUS (477.1.b.1.b) : le `cardId` déjà… |
| 477.1.a | documentaire | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md` | 17 | 477.1.a. This layer deals with effects that grant, remove, or replace inherent… |
| 390.5.a | documentaire | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md` | 19 | 390.5.a. If that Ability affects a Game Object, the Delayed Linked Ability's… |
| 390.5.c.1 | documentaire | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md` | 21 | 390.5.c.1. If the Linked Ability causes the affected Game Objects to change… |
| 390.5 | documentaire | `docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md` | 34 | I'm no longer on the board)* » : la capacité liée (390.5) dure tant que la… |
| 387.1 | documentaire | `docs/adr/0120-schema-1-84-la-liaison-de-pas.md` | 17 | 387.1. Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one… |
| 387.1 | documentaire | `docs/adr/0120-schema-1-84-la-liaison-de-pas.md` | 52 | (`PaidCostBinding`), et le drapeau `doThis` (387.1) sur un `conditional` ou un… |
| 465.2.c.5 | documentaire | `docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md` | 21 | 465.2.c.5. When assigning damage in this way, replacement effects that would… |
| 465.2.c.5 | documentaire | `docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md` | 47 | `LethalDamage` (142.4.b, 323.5) et l'assignation de Combat (465.2.c.5). Le… |
| 390.4 | documentaire | `docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md` | 13 | 390.4. Delayed Passive Abilities are Passive Abilities that are applicable only… |
| 387.1 | documentaire | `docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md` | 20 | 387.1. Reflexive Triggers … "When you do X, do Y" … |
| 387.1 | documentaire | `docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md` | 30 | to the burned card's Might this turn.* » Le Reflexive Trigger (387.1) est… |
| 387.1 | documentaire | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` | 17 | 387.1. Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one… |
| 387.2 | documentaire | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` | 18 | 387.2. … If no condition is present in the ability then the Reflexive Trigger… |
| 387.1 | documentaire | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` | 35 | Reflexive Trigger de la 387.1 d'une instruction résolue dans la capacité. |
| 387.1 | documentaire | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` | 48 | - **`OptionalEffectNode.reflexive: true`** — « *you may do this:* » (387.1).… |
| 441.1.b | documentaire | `docs/adr/0126-schema-1-88-plusieurs-empowerments.md` | 14 | 441.1.b. An Empowered Game Object can not be Empowered. |
| 441.1.c.1 | documentaire | `docs/adr/0126-schema-1-88-plusieurs-empowerments.md` | 15 | 441.1.c.1. Some effects may grant a Game Object permission to be Empowered… |
| 441.1.c.1 | documentaire | `docs/adr/0126-schema-1-88-plusieurs-empowerments.md` | 40 | Un payload 1.87 se lit « ***Empowered au plus une fois*** », lecture EXACTE :… |
| 419.3.c | documentaire | `docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md` | 19 | 419.3.c. If there are no eligible cards to Play when instructed to Play in this… |
| 419.3.c | documentaire | `docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md` | 34 | une zone d'où l'on joue (419.1.a), rien n'est éligible, rien ne se passe et la… |
| 390.3.a | documentaire | `docs/adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md` | 51 | rejouer aussitôt pour [A], un rejeu différé à la façon des « *then recycle it /… |
| 477.1.b | documentaire | `docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md` | 18 | 477.1.b. Copy effects are applied in this layer. |
| 477.1.b | documentaire | `docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md` | 42 | (477.1.b, 718.1). Le Cleanup rend l'objet à ce qu'il était dès que cet attaché… |
| 387.1 | documentaire | `docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md` | 16 | 387.1. Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one… |
| 387.2 | documentaire | `docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md` | 17 | 387.2. … If no condition is present in the ability then the Reflexive Trigger… |
| 387.2 | documentaire | `docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md` | 40 | - seul un Reflexive Trigger SANS condition (387.2) est lu sur un sort ; un sort… |
| 390.5 | documentaire | `docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md` | 14 | 390.5. Delayed Linked Abilities are Linked Abilities that are generated by… |
| 390.5 | documentaire | `docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md` | 25 | l'effet sur le jeu qu'il provoque (390.5) — un item de Chain à elle, et non une… |
| 464.2.c.3 | documentaire | `docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md` | 40 | candidate est dans le Combat en cours, et une unité du camp opposé de ce Combat… |
| 390.5 | documentaire | `docs/adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md` | 43 | `linkedTo` la liaison de la carte jouée (le champ 390.5 de la 2.116) — la forme… |
| 390.2 | documentaire | `docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md` | 29 | battlefield.* » — inscrit une capacité RETARDÉE (390.2) dont l'effet s'arrête… |
| 414.1.c | documentaire | `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md` | 15 | 414.1.c. If a Game Object is instructed to be Exhausted while it is already… |
| 414.3.a | documentaire | `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md` | 17 | 414.3.a. Most Exhaust actions will be costs for Activated Abilities or… |
| 390.2 | documentaire | `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md` | 18 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 414.1.c | documentaire | `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md` | 38 | (`Game/Action/Exhaust`, `#le-jumeau-de-ready`) sur la seule transition… |
| 204.3.b | documentaire | `docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md` | 59 | une porte imposée sur la SOURCE (204.3.b, 702.2.b.1 — `CostGatedInstruction`… |
| 414.1.c | documentaire | `docs/adr/0139-cardast-2-181-deux-faits-nommes-et-trois-lectures-du-cout-dans-l-instruction.md` | 49 | une source déjà épuisée ne paie rien (414.1.c) et la capacité est retirée ; |
| 212 | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 5 | **Décideur** : Raulnet (la date de la source officielle, 2026-10-09 ; la task… |
| 213 | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 5 | **Décideur** : Raulnet (la date de la source officielle, 2026-10-09 ; la task… |
| 323.9.a | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 33 | 323.4 (les déclenchements de mort, étape « 3a » du Cleanup) → **808.1.d.2**,… |
| 464.2.d | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 34 | 464.2.d (« *The Attacker gains Focus* ») → **466.2.c.1.a** ; 477.1.a.1 (la… |
| 477.1.a.1 | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 34 | 464.2.d (« *The Attacker gains Focus* ») → **466.2.c.1.a** ; 477.1.a.1 (la… |
| 751.1 | documentaire | `docs/adr/0140-la-revision-rup5-du-reglement-est-installee.md` | 35 | **479.2.a** ; 751.1 → **753**, qui dit le contraire. Le comportement du moteur… |
| 217 | documentaire | `docs/adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md` | 5 | **Décideur** : la task-222 (la première des trois tasks de mot-clef de la 217),… |
| 217 | documentaire | `docs/adr/0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md` | 5 | **Décideur** : la task-223 (la deuxième des trois tasks de mot-clef de la 217),… |
| 217 | documentaire | `docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md` | 5 | **Décideur** : la task-224 (la troisième des trois tasks de mot-clef de la… |
| 230 | documentaire | `docs/adr/0154-cardast-2-193-trois-grammaires-sur-des-mecaniques-pretes.md` | 5 | **Décideur** : la task-231 (deuxième du plan 34), sur trois ⚖️ tranchés A par… |
| 232 | documentaire | `docs/adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md` | 5 | **Décideur** : Raulnet — les cinq ⚖️ de la task-233 tranchés le 2026-10-15 au… |
| 233 | documentaire | `docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md` | 7 | de la task-234 tranchés d'avance au merge de la 233 sur les recommandations du… |
| 233 | documentaire | `docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md` | 12 | Le relevé de la 233, fait en parcourant les artefacts à la main, comptait 10… |
| 233 | documentaire | `docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md` | 63 | ## ⚖️ — tranchés d'AVANCE au lancement (2026-10-15, au merge de la 233) |
| 233 | documentaire | `docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md` | 85 | l'index inversé) pour que la 233 puisse le lire si elle en a besoin. |
| 235 | documentaire | `docs/adr/0161-une-task-vit-dans-le-dossier-de-son-etape.md` | 5 | **Décideur** : Raulnet (« *il faut mettre les tasks dans leur folder, exemple… |
| 236 | documentaire | `docs/adr/0162-make-db-analyse-les-decks-qu-il-importe.md` | 29 | Le ⚖️ tel que l'agent de la 236 l'a posé, mot pour mot : « *faut-il câbler… |
| 408.2 | documentaire | `docs/adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md` | 208 | **Alternatives écartées :** *une contrainte d'horizon sans phase nommée* (même… |
| 480.5 | documentaire | `docs/adr/0165-profondeur-1-par-defaut.md` | 39 | 2. **Sélection du Battlefield en setup** (rule 480.5) — chaque joueur choisit |
| 408.2.b | documentaire | `docs/adr/0169-le-decoupage-de-e3-est-valide-sur-ses-recommandations.md` | 46 | session ou l'option d'un scénario) ; le moteur compte le tour en cours puis… |
| 408.2 | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 11 | 408.2. If the time limit for a competition round is reached before a winner is… |
| 408.2.a | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 13 | 408.2.a. After that player's turn is complete, three additional turns are… |
| 408.2.b | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 14 | 408.2.b. If the game is incomplete at the end of the additional turns, a player… |
| 408.2 | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 32 | pendant le tour de quel siège le temps a été atteint, 408.2) et ce qu'il reste… |
| 408.2.a | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 32 | pendant le tour de quel siège le temps a été atteint, 408.2) et ce qu'il reste… |
| 408.2.b | documentaire | `docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md` | 54 | `afterTurnEnded()` à la fin de chaque tour, et la fin de partie de 408.2.b… |
| 408.2.b | documentaire | `docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md` | 12 | points d'écart, sinon nulle (408.2.b) ; sous la variante à élimination directe… |
| 408.4 | documentaire | `docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md` | 12 | points d'écart, sinon nulle (408.2.b) ; sous la variante à élimination directe… |
| 408.4.c.3 | documentaire | `docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md` | 13 | subite jusqu'au point suivant (408.4.c.3). Le schéma 1.107 (ADR 0170) ne porte,… |
| 408.2 | documentaire | `docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md` | 16 | - **la variante** sous laquelle le temps a été déclaré : rien dans l'état ne… |
| 408.4 | documentaire | `docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md` | 16 | - **la variante** sous laquelle le temps a été déclaré : rien dans l'état ne… |
| 604.2.a | documentaire | `docs/adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md` | 25 | cas, et le règlement de tournoi sanctionne le jeu lent (règlement de tournoi… |
| 703.2 | documentaire | `docs/adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md` | 25 | cas, et le règlement de tournoi sanctionne le jeu lent (règlement de tournoi… |
| 703.2.c | documentaire | `docs/adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md` | 25 | cas, et le règlement de tournoi sanctionne le jeu lent (règlement de tournoi… |
| 242 | documentaire | `docs/adr/0497-un-ordre-declare-peut-ne-fixer-que-le-dessus-du-deck-behaviour-garde-un-comportement-offert-la-task-242-releve-d-abord-les-reponses-cpu-apres-le-point.md` | 18 | 3. **Comment la task 242 prend le refus d'une réponse CPU après le point** — «… |
| 390.2 | documentaire | `docs/adr/README.md` | 62 | \| [0053](0053-schema-2-158-le-instead-d-un-retarde.md) \| 2026-09-07 \|… |
| 390.3 | documentaire | `docs/adr/README.md` | 62 | \| [0053](0053-schema-2-158-le-instead-d-un-retarde.md) \| 2026-09-07 \|… |
| 390.2 | documentaire | `docs/adr/README.md` | 63 | \| [0054](0054-schema-1-39-un-chain-item-sans-source.md) \| 2026-09-07 \|… |
| 426.1.b.2 | documentaire | `docs/adr/README.md` | 90 | \| [0081](0081-schema-1-58-plusieurs-buffs.md) \| 2026-09-23 \| acceptée \|… |
| 477.2 | documentaire | `docs/adr/README.md` | 92 | \| [0083](0083-schema-1-60-les-capacites-empruntees.md) \| 2026-09-23 \|… |
| 408.2 | documentaire | `docs/etude/dictionnaire-termes.md` | 147 | \| **Overtime** \| Phase dérivée de l'**horloge du mode**, qui l'emporte sur la… |
| 408.4 | documentaire | `docs/etude/dictionnaire-termes.md` | 147 | \| **Overtime** \| Phase dérivée de l'**horloge du mode**, qui l'emporte sur la… |
| 408.2 | documentaire | `docs/etude/fiches/04-2-2-decisions-locales-plans-globaux.md` | 85 | **Alternatives écartées :** *une contrainte d'horizon sans phase nommée* (même… |
| 408.2 | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 103 | **Trouvée dans le règlement de tournoi du plugin**… |
| 408.2 | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 105 | - **408.2** : si le temps de la ronde est atteint sans vainqueur, le joueur… |
| 408.2.a | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 106 | - **408.2.a** : puis **trois tours supplémentaires** sont joués, et la partie… |
| 408.2.b | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 107 | - **408.2.b** : si la partie n'est pas finie, le joueur qui a **au moins 2… |
| 408.2.c | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 108 | - **408.2.c** : les tours supplémentaires ne sont pas chronométrés. |
| 408.4 | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 109 | - **408.4** : variante pour l'élimination directe (le plus de points gagne,… |
| 408.4 | documentaire | `docs/etude/fiches/07-5-3-tempo-et-tempo-de-points.md` | 114 | 3. Les paramètres (tours accordés, seuil d'écart, issue, variante 408.4) sont… |
| 408.2 | documentaire | `docs/etude/fiches/07-bilan.md` | 57 | - **Q29 — tranchée (Q6 le 2026-10-31, complétée le 2026-11-01, Raulnet)** :… |
| 408.4 | documentaire | `docs/etude/fiches/07-bilan.md` | 57 | - **Q29 — tranchée (Q6 le 2026-10-31, complétée le 2026-11-01, Raulnet)** :… |
| 316.3.1 | documentaire | `docs/etude/fiches/10-8-5-refuser-l-echange-prepare.md` | 35 | 3. **Ce que « expirer » veut dire (règlement vérifié, 2026-10-23).** Le *Rune… |
| 316.3.1 | documentaire | `docs/etude/fiches/10-8-5-refuser-l-echange-prepare.md` | 62 | - Règle vérifiée : le Rune Pool se vide (règles 167, 316.3.1). |
| 316.3.1 | documentaire | `docs/etude/fiches/10-bilan.md` | 27 | - Le *Rune Pool* se vide au début de la phase principale de chaque joueur et à… |
| 602.4.a.5.b | documentaire | `docs/etude/fiches/12-9-17-cas-utrecht-jeu-de-test.md` | 81 | **Décision (Raulnet) : attendre le set qui les porte.** Le cas d'Utrecht reste… |
| 602.4 | documentaire | `docs/etude/fiches/12-9-17-cas-utrecht-jeu-de-test.md` | 94 | **Conséquence :** la décision du §8 (« attendre le set ») tombe, son motif… |
| 408.2 | documentaire | `docs/etude/variables.md` | 97 | \| *(ch. 5)* horloge du mode \| **globale à la partie** (Q29) : temps imparti,… |
| 408.4 | documentaire | `docs/etude/variables.md` | 97 | \| *(ch. 5)* horloge du mode \| **globale à la partie** (Q29) : temps imparti,… |
| 316.3.1 | documentaire | `docs/etude/variables.md` | 136 | \| *(ch. 8)* sort d'une ressource préservée \| convertie / non convertie /… |
| 408.2 | documentaire | `docs/guideline-ia-coach.md` | 240 | La **phase** se dérive de la position et de l'horloge, jamais du numéro de tour… |
| 408.4 | documentaire | `docs/guideline-ia-coach.md` | 240 | La **phase** se dérive de la position et de l'horloge, jamais du numéro de tour… |
| 103.1.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 22 | \| +1 \| 103.1 → 103.1.b.4 \| 103.2 → 103.2.b.4 \| 7 \| |
| 103.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 23 | \| +1 \| 103.2 → 103.4.c \| 103.3 → 103.5.c \| 22 \| |
| 143.2.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 26 | \| +1 \| 143.2.b.1 → 143.2.b.1 \| 143.2.c.1 → 143.2.c.1 \| 1 \| |
| 143.2.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 26 | \| +1 \| 143.2.b.1 → 143.2.b.1 \| 143.2.c.1 → 143.2.c.1 \| 1 \| |
| 191.4.e | documentaire | `docs/rules-diff-2026-10-09.md` | 27 | \| +1 \| 191.1 → 191.4.e \| 191.2 → 191.5.e \| 17 \| |
| 204.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 28 | \| -1 \| 204.3.b → 204.3.b \| 204.3.a → 204.3.a \| 1 \| |
| 204.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 28 | \| -1 \| 204.3.b → 204.3.b \| 204.3.a → 204.3.a \| 1 \| |
| 323.8.a | documentaire | `docs/rules-diff-2026-10-09.md` | 30 | \| -1 \| 323.8.a → 323.8.a \| 323.7.a → 323.7.a \| 1 \| |
| 323.8.a | documentaire | `docs/rules-diff-2026-10-09.md` | 30 | \| -1 \| 323.8.a → 323.8.a \| 323.7.a → 323.7.a \| 1 \| |
| 403.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 35 | \| +1 \| 396 → 403.1.b \| 397 → 404.1.b \| 22 \| |
| 411.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 38 | \| +1 \| 411.2 → 411.6.a \| 412.2 → 412.6.a \| 7 \| |
| 413.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 39 | \| +1 \| 413 → 413.4.a \| 414 → 414.4.a \| 9 \| |
| 413.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 40 | \| +1 \| 413.4.c → 415.2 \| 414.4.c → 416.2 \| 17 \| |
| 416.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 43 | \| +1 \| 416.2.a → 417.3 \| 417.2.a → 418.3 \| 16 \| |
| 419.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 44 | \| +1 \| 417.4 → 419.2.a \| 418.4 → 420.2.a \| 24 \| |
| 419.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 46 | \| +1 \| 419.3.c → 419.4.a \| 420.3.c → 420.4.a \| 3 \| |
| 419.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 46 | \| +1 \| 419.3.c → 419.4.a \| 420.3.c → 420.4.a \| 3 \| |
| 422.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 49 | \| +1 \| 422.5 → 423.1.a.2 \| 423.5 → 424.1.a.2 \| 6 \| |
| 423.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 49 | \| +1 \| 422.5 → 423.1.a.2 \| 423.5 → 424.1.a.2 \| 6 \| |
| 423.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 50 | \| +1 \| 423.1.c → 427.3 \| 424.1.c → 428.3 \| 44 \| |
| 431.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 53 | \| +1 \| 429.4 → 431.1.c \| 430.4 → 432.1.c \| 17 \| |
| 431.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 54 | \| +1 \| 431.2 → 431.3.b \| 432.2 → 432.3.b \| 8 \| |
| 431.3.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 55 | \| +1 \| 431.3.c.1 → 431.4.a \| 432.3.c.1 → 432.4.a \| 3 \| |
| 434.1.g | documentaire | `docs/rules-diff-2026-10-09.md` | 56 | \| +1 \| 432 → 434.1.g \| 433 → 435.1.g \| 23 \| |
| 437.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 57 | \| +1 \| 434.2 → 437.1.b.2 \| 435.2 → 438.1.b.2 \| 40 \| |
| 437.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 58 | \| +1 \| 437.2.a → 437.6.a \| 438.2.a → 438.6.a \| 11 \| |
| 439.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 59 | \| +1 \| 438 → 439.2.c \| 439 → 440.2.c \| 30 \| |
| 441.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 61 | \| +1 \| 441 → 441.1.c \| 442 → 442.1.c \| 5 \| |
| 444.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 63 | \| +1 \| 444.2.a → 444.2.b \| 445.2.a → 445.2.b \| 2 \| |
| 447.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 66 | \| +2 \| 446.2 → 447.2.b \| 448.2 → 449.2.b \| 10 \| |
| 464.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 73 | \| +2 \| 464.2.c → 464.2.c.3.a \| 466.2.c → 466.2.c.3.a \| 7 \| |
| 464.2.c.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 73 | \| +2 \| 464.2.c → 464.2.c.3.a \| 466.2.c → 466.2.c.3.a \| 7 \| |
| 465.2.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 74 | \| +2 \| 465 → 465.2.c.2 \| 467 → 467.2.c.2 \| 9 \| |
| 465.2.c.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 75 | \| +2 \| 465.2.c.4 → 465.2.c.4.a \| 467.2.c.4 → 467.2.c.4.a \| 2 \| |
| 465.2.c.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 75 | \| +2 \| 465.2.c.4 → 465.2.c.4.a \| 467.2.c.4 → 467.2.c.4.a \| 2 \| |
| 465.2.c.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 76 | \| +2 \| 465.2.c.6 → 466.1.a.1 \| 467.2.c.6 → 468.1.a.1 \| 11 \| |
| 466.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 76 | \| +2 \| 465.2.c.6 → 466.1.a.1 \| 467.2.c.6 → 468.1.a.1 \| 11 \| |
| 466.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 77 | \| +2 \| 466.2 → 466.3.b \| 468.2 → 468.3.b \| 4 \| |
| 466.3.d | documentaire | `docs/rules-diff-2026-10-09.md` | 78 | \| +2 \| 466.3.d → 466.5.c \| 468.3.d → 468.5.c \| 7 \| |
| 466.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 78 | \| +2 \| 466.3.d → 466.5.c \| 468.3.d → 468.5.c \| 7 \| |
| 466.5.e | documentaire | `docs/rules-diff-2026-10-09.md` | 79 | \| +2 \| 466.5.e → 466.7.c \| 468.5.e → 468.7.c \| 6 \| |
| 466.7.c | documentaire | `docs/rules-diff-2026-10-09.md` | 79 | \| +2 \| 466.5.e → 466.7.c \| 468.5.e → 468.7.c \| 6 \| |
| 471.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 80 | \| +2 \| 469 → 471.2.c \| 471 → 473.2.c \| 16 \| |
| 486.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 86 | \| +1 \| 486.1 → 486.4.a \| 487.1 → 487.4.a \| 5 \| |
| 486.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 86 | \| +1 \| 486.1 → 486.4.a \| 487.1 → 487.4.a \| 5 \| |
| 486.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 87 | \| +2 \| 486.5 → 486.6.a.2 \| 488.5 → 488.6.a.2 \| 6 \| |
| 486.6.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 87 | \| +2 \| 486.5 → 486.6.a.2 \| 488.5 → 488.6.a.2 \| 6 \| |
| 489.6.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 99 | \| +2 \| 489.5 → 489.6.a.3 \| 491.5 → 491.6.a.3 \| 12 \| |
| 489.8 | documentaire | `docs/rules-diff-2026-10-09.md` | 100 | \| +2 \| 489.8 → 489.8.a \| 491.8 → 491.8.a \| 2 \| |
| 489.8.a | documentaire | `docs/rules-diff-2026-10-09.md` | 100 | \| +2 \| 489.8 → 489.8.a \| 491.8 → 491.8.a \| 2 \| |
| 489.8.c | documentaire | `docs/rules-diff-2026-10-09.md` | 101 | \| +2 \| 489.8.c → 489.8.f \| 491.8.c → 491.8.f \| 9 \| |
| 489.8.f | documentaire | `docs/rules-diff-2026-10-09.md` | 101 | \| +2 \| 489.8.c → 489.8.f \| 491.8.c → 491.8.f \| 9 \| |
| 489.8.g | documentaire | `docs/rules-diff-2026-10-09.md` | 102 | \| +2 \| 489.8.g → 489.8.g \| 491.8.g → 491.8.g \| 1 \| |
| 489.8.g | documentaire | `docs/rules-diff-2026-10-09.md` | 102 | \| +2 \| 489.8.g → 489.8.g \| 491.8.g → 491.8.g \| 1 \| |
| 489.8.g.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 103 | \| +2 \| 489.8.g.2 → 489.8.i \| 491.8.g.2 → 491.8.i \| 3 \| |
| 489.8.i | documentaire | `docs/rules-diff-2026-10-09.md` | 103 | \| +2 \| 489.8.g.2 → 489.8.i \| 491.8.g.2 → 491.8.i \| 3 \| |
| 805.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 104 | \| +1 \| 805.1.a → 805.1.a.2 \| 805.1.b → 805.1.b.2 \| 3 \| |
| 103.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 318 | \| 103.1.a \| — \| This is placed in the **Legend Zone** at the start of the… |
| 103.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 319 | \| 103.1.b \| — \| This will dictate the **Domain Identity** of the deck. \| |
| 103.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 320 | \| 103.1.b.1 \| — \| Cards included in your deck must abide by your **Domain… |
| 103.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 321 | \| 103.1.b.2 \| — \| Your deck’s **Domain Identity** is dictated by the domains… |
| 103.1.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 322 | \| 103.1.b.3 \| — \| If a card has a single **Domain** , then that card is… |
| 103.1.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 323 | \| 103.1.b.4 \| — \| If a card has more than one **Domain** , then that card is… |
| 103.1.b.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 324 | \| 103.1.b.5 \| — \| Some **Game Effects** may allow a player to add cards to… |
| 103.2.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 325 | \| 103.2.a.1 \| — \| This will be placed in the **Champion Zone** at the start… |
| 103.2.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 326 | \| 103.2.a.2 \| — \| Must be a champion unit with a champion tag that matches… |
| 103.2.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 327 | \| 103.2.a.3 \| — \| A player’s **Chosen Champion** is both the specific card… |
| 103.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 328 | \| 103.2.c \| — \| Subject to **Domain Identity.** \| |
| 103.2.d | documentaire | `docs/rules-diff-2026-10-09.md` | 329 | \| 103.2.d \| — \| Your deck may only contain 3 _total_ **Signature** cards… |
| 103.2.d.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 330 | \| 103.2.d.1 \| — \| Regardless of name, a deck may only contain a sum total of… |
| 103.2.d.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 331 | \| 103.2.d.2 \| — \| All of the Signature cards must have the Champion tag that… |
| 103.2.d.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 332 | \| 103.2.d.3 \| — \| Signature cards are not Champion units and cannot be… |
| 103.2.e | documentaire | `docs/rules-diff-2026-10-09.md` | 333 | \| 103.2.e \| — \| Subject to card legality of the **Format** being played. \| |
| 103.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 334 | \| 103.4.c \| — \| Cannot include more than one of a **Battlefield** of the… |
| 143.2.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 335 | \| 143.2.b.1 \| — \| Although the unit’s Might is treated as 0, it is not 0.… |
| 191.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 336 | \| 191.2.a \| — \| That player chooses targets. \| |
| 191.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 337 | \| 191.2.b \| — \| That player chooses modes. \| |
| 191.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 338 | \| 191.2.c \| — \| That player pays costs. \| |
| 191.3.d | documentaire | `docs/rules-diff-2026-10-09.md` | 339 | \| 191.3.d \| — \| That player may make decisions about any game effects… |
| 191.4.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 340 | \| 191.4.a.1 \| — \| If an **Ability’s Source** is located in a **non-Board… |
| 191.4.e | documentaire | `docs/rules-diff-2026-10-09.md` | 341 | \| 191.4.e \| — \| That player pays costs. \| |
| 204.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 342 | \| 204.3.b \| — \| When **Costs within Instructions** appear in spells,… |
| 323.8.a | documentaire | `docs/rules-diff-2026-10-09.md` | 343 | \| 323.8.a \| — \| The **Showdown** remains **Staged** at that **Battlefield**… |
| 323.9.a | documentaire | `docs/rules-diff-2026-10-09.md` | 344 | \| 323.9.a \| — \| The **Combat** remains **Staged** at that **Battlefield** as… |
| 323.11.a | documentaire | `docs/rules-diff-2026-10-09.md` | 345 | \| 323.11.a \| — \| If as a result of the removal of **Contested** status there… |
| 323.14 | documentaire | `docs/rules-diff-2026-10-09.md` | 346 | \| 323.14 \| — \| 10a. If the current state is **Showdown Open State** and… |
| 387.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 347 | \| 387.1 \| Reflexive Triggers \| **Reflexive Triggers** can be recognized by… |
| 387.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 348 | \| 387.1.a \| — \| “Do this” can be followed by “N times.” The **Reflexive… |
| 387.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 349 | \| 387.1.b \| — \| “Do one of the following” can instead be “Do X of the… |
| 387.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 350 | \| 387.2 \| Reflexive Triggers \| **Reflexive Triggers** will be preceded by… |
| 387.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 351 | \| 387.3 \| — \| If present, the **Condition** of a **Reflexive Trigger** will… |
| 390.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 352 | \| 390.1 \| Delayed Abilities \| **Delayed Abilities** can be any other type of… |
| 390.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 353 | \| 390.2 \| Delayed Triggers \| **Delayed Triggers** are **Triggered… |
| 390.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 354 | \| 390.3 \| Delayed Replacements \| **Delayed Replacements** are **Replacement… |
| 390.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 355 | \| 390.3.a \| — \| Some **Delayed Replacements** take the form “then recycle… |
| 390.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 356 | \| 390.4 \| Delayed Passive Abilities \| **Delayed Passive Abilities** are… |
| 390.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 357 | \| 390.5 \| Delayed Linked Abilities \| **Delayed Linked Abilities** are… |
| 390.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 358 | \| 390.5.a \| — \| If that **Ability** affects a **Game Object** , the… |
| 390.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 359 | \| 390.5.b \| — \| If the **Delayed Linked Ability** references the source of… |
| 390.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 360 | \| 390.5.c \| — \| The appropriate zones for these **Delayed Linked Abilities**… |
| 390.5.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 361 | \| 390.5.c.1 \| — \| If the **Linked Ability** causes the affected **Game… |
| 390.5.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 362 | \| 390.5.c.2 \| — \| Otherwise, the appropriate zone is whatever zone the… |
| 394.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 363 | \| 394.1 \| Component Abilities \| **Component Abilities** can reference other… |
| 400.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 364 | \| 400.1 \| — \| When an **Ability** finishes the steps of playing it becomes a… |
| 400.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 365 | \| 400.2 \| — \| When an **Ability** with the [Add] action is finalized it… |
| 402.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 366 | \| 402.1.a \| — \| If they choose not to perform the **Triggered Ability** now,… |
| 402.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 367 | \| 402.3 \| — \| If legal options are not available for an **Activated… |
| 402.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 368 | \| 402.4 \| — \| If there are not enough options to make legal choices for a… |
| 402.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 369 | \| 402.4.a \| — \| This is not an **Ability** being countered. \| |
| 402.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 370 | \| 402.4.b \| — \| If there are legal options to choose, the ability’s… |
| 403.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 371 | \| 403.1.b \| Triggered Abilities \| **Triggered Abilities** will typically not… |
| 403.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 372 | \| 403.1.b.1 \| — \| If a **Triggered Ability** has a cost within instructions… |
| 404.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 373 | \| 404.2.a \| — \| This is not an **Ability** being countered. \| |
| 406.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 374 | \| 406.3 \| — \| If there are other **Pending Chain Items** on the Chain, their… |
| 406.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 375 | \| 406.4 \| — \| Other players have an opportunity to play **Reactions** before… |
| 406.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 376 | \| 406.5 \| — \| Otherwise, execute the **Ability** just like a **Spell** ,… |
| 410.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 377 | \| 410.1 \| Discretionary Actions \| **Discretionary Actions** \| |
| 410.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 378 | \| 410.1.a \| — \| A **Discretionary Action** is a **Game Action** that may be… |
| 410.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 379 | \| 410.1.b \| — \| A player may take any number of **Discretionary Actions**… |
| 410.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 380 | \| 410.1.b.1 \| — \| As long as any conditions, if applicable, are met. \| |
| 410.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 381 | \| 410.1.b.2 \| — \| As long as any costs, if applicable, are paid. \| |
| 410.1.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 382 | \| 410.1.b.3 \| — \| As long as it does not result in any forbidden action… |
| 410.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 383 | \| 410.2 \| Limited Actions \| **Limited Actions** \| |
| 410.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 384 | \| 410.2.a \| — \| A **Limited Action** is a game action that a spell, ability,… |
| 410.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 385 | \| 410.2.b \| — \| These actions can only be taken when a player is instructed… |
| 411.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 386 | \| 411.3 \| — \| Certain rules assign responsibility to players for **Game… |
| 411.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 387 | \| 411.4 \| — \| If an ability triggers when “you” do something, it triggers… |
| 411.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 388 | \| 411.5 \| — \| Note that certain **Game Actions** , specifically Kill, can be… |
| 411.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 389 | \| 411.5.a \| — \| Spells and abilities have attribution for game actions,… |
| 411.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 390 | \| 411.6 \| — \| Some Game Effects may check if a player has performed a **Game… |
| 411.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 391 | \| 411.6.a \| — \| Abilities granted via the effect text of a **Game Object**… |
| 413.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 392 | \| 413.1 \| Drawing \| **Drawing** a card takes a single card from a zone and… |
| 413.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 393 | \| 413.1.a \| — \| Unless specified otherwise, drawing takes cards from the top… |
| 413.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 394 | \| 413.2 \| — \| This is a **Limited Action.** \| |
| 413.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 395 | \| 413.2.a \| — \| Each player draws 1 during the **Draw Phase** on their turn.… |
| 413.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 396 | \| 413.2.b \| — \| The player may draw cards when instructed to do so by other… |
| 413.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 397 | \| 413.3 \| — \| This action, when instructed, is formatted as "Draw X." \| |
| 413.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 398 | \| 413.4 \| — \| If a player attempts to draw more cards than are available in… |
| 413.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 399 | \| 413.4.a \| — \| Draw as many as possible. \| |
| 413.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 400 | \| 413.4.b \| — \| Perform a **Burn Out.** _See_ **_rule 431. Burn Out_** _for… |
| 413.4.c | documentaire | `docs/rules-diff-2026-10-09.md` | 401 | \| 413.4.c \| — \| Draw the remaining cards needed to complete the **Draw**… |
| 414.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 402 | \| 414.1.b \| — \| A **Game Object** that is already **Exhausted** cannot be… |
| 414.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 403 | \| 414.1.c \| — \| If a **Game Object** is instructed to be **Exhausted** while… |
| 414.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 404 | \| 414.3.a \| — \| Most **Exhaust** actions will be costs for Activated… |
| 414.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 405 | \| 414.5 \| — \| In abilities, the **Exhaust symbol** represents the cost… |
| 415.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 406 | \| 415.3.b \| — \| Players may also **Ready Game Objects** on the board when… |
| 416.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 407 | \| 416.2.a \| — \| The player must **Recycle** cards from the specified zones… |
| 416.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 408 | \| 416.4 \| — \| When **Recycling** is part of an effect, a player must… |
| 416.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 409 | \| 416.5 \| — \| If 2 or more cards are **Recycled** to the **Main Deck**… |
| 416.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 410 | \| 416.5.a \| — \| If 2 or more cards are **Recycled** to the **Rune Deck**… |
| 416.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 411 | \| 416.6 \| — \| This action, when instructed, is sometimes formatted as "… |
| 417.1.d | documentaire | `docs/rules-diff-2026-10-09.md` | 412 | \| 417.1.d \| Damage \| **Damage** can be **Dealt** to more than one **Unit**… |
| 417.1.e | documentaire | `docs/rules-diff-2026-10-09.md` | 413 | \| 417.1.e \| Valid Damage \| **Valid Damage** is a positive integer amount,… |
| 417.1.e.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 414 | \| 417.1.e.1 \| — \| Only **Valid Damage** is **Dealt.** _Example:_ A unit… |
| 417.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 415 | \| 417.3.a \| — \| Assigning **Damage** causes **Damage** to be dealt outside… |
| 417.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 416 | \| 417.6.a \| — \| If a game effect does not specify a source, the game effect… |
| 417.6.b | documentaire | `docs/rules-diff-2026-10-09.md` | 417 | \| 417.6.b \| — \| If a game effect does specify a source, then that source is… |
| 417.6.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 418 | \| 417.6.b.1 \| — \| Units and Spells can be the source of **Damage** for… |
| 417.6.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 419 | \| 417.6.b.2 \| — \| Abilities can be the source of **Damage** for **Deal**… |
| 417.6.b.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 420 | \| 417.6.b.2.a \| — \| When an Ability is the source of **Damage** for a… |
| 417.6.b.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 421 | \| 417.6.b.3 \| — \| When a spell or ability specifies a Unit as the source of… |
| 417.6.b.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 422 | \| 417.6.b.4 \| — \| The controller of the source of a **Deal** action is… |
| 417.6.c | documentaire | `docs/rules-diff-2026-10-09.md` | 423 | \| 417.6.c \| Damage Dealt \| **Damage Dealt** as a result of being assigned… |
| 417.6.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 424 | \| 417.6.c.1 \| — \| The **Damage** assigned, and subsequently **Dealt** , to… |
| 417.7 | documentaire | `docs/rules-diff-2026-10-09.md` | 425 | \| 417.7 \| Deal \| **Deal** actions can distribute **Damage** as part of… |
| 419.2.a | documentaire | `docs/rules-diff-2026-10-09.md` | 426 | \| 419.2.a \| — \| As long as a player has the resources to pay the costs… |
| 419.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 427 | \| 419.3.b \| — \| Treat all steps of **Play** as normal, except as noted by… |
| 419.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 428 | \| 419.3.c \| — \| If there are no eligible cards to **Play** when instructed… |
| 419.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 429 | \| 419.4 \| — \| Some **Abilities** trigger when cards are played or otherwise… |
| 419.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 430 | \| 419.4.a \| — \| Any such triggered abilities trigger when the act of playing… |
| 419.4.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 431 | \| 419.4.a.1 \| — \| If a game effect prevents the resolution of the card—for… |
| 419.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 432 | \| 419.4.b \| — \| Non-triggered abilities that check cards being played do so… |
| 420.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 433 | \| 420.2.b \| — \| The **Standard Move** inherent to **Units** may also cause… |
| 421.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 434 | \| 421.4 \| — \| If a facedown card would change zones or if the game ends, its… |
| 422.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 435 | \| 422.1.a \| — \| The player who is performing the action chooses which cards… |
| 422.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 436 | \| 422.1.b \| — \| “When I am discarded” abilities or other **Triggered… |
| 422.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 437 | \| 422.5 \| — \| This action is formatted as "Discard X." \| |
| 423.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 438 | \| 423.1.a.1 \| — \| A **Stunned Unit** can not be **Stunned** again.… |
| 423.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 439 | \| 423.1.a.2 \| Stunned Units \| **Stunned Units** lose the **Stunned** status… |
| 423.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 440 | \| 423.1.c \| — \| A **Stunned Unit** must still have damage applied to it… |
| 424.1.a.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 441 | \| 424.1.a.3 \| — \| The state of being **Revealed** lasts for the duration… |
| 424.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 442 | \| 424.2.b \| — \| During the course of a game of **Riftbound** , a player may… |
| 424.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 443 | \| 424.3 \| — \| This action is formatted as "Reveal cards from [zone]." or… |
| 424.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 444 | \| 424.3.a \| — \| When the zone is instructed to be **Revealed** without… |
| 424.3.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 445 | \| 424.3.a.1 \| — \| The **Revealed** state is applied to those cards. Any… |
| 424.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 446 | \| 424.4 \| Game Effects \| **Game Effects** can manipulate or modify the cards… |
| 424.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 447 | \| 424.4.a \| — \| While cards are **Revealed** , those cards can be further… |
| 425.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 448 | \| 425.1.c \| Countering \| **Countering** does not refund any costs paid to… |
| 425.1.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 449 | \| 425.1.c.1 \| — \| This includes additional costs. \| |
| 426.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 450 | \| 426.1.b.1 \| — \| If the unit already has a **Buff Counter** on it, it does… |
| 426.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 451 | \| 426.1.b.2 \| — \| Some effects may grant a **Game Object** permission to be… |
| 427.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 452 | \| 427.2.b \| — \| Banish is not a subset of **Discard.** \| |
| 427.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 453 | \| 427.3.a \| — \| Separate instances of an object or effect banishing cards do… |
| 427.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 454 | \| 427.4 \| Banishing \| **Banishing** is a **Limited Action.** \| |
| 427.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 455 | \| 427.4.a \| — \| Players may only **Banish** cards or permanents when **Game… |
| 427.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 456 | \| 427.5 \| — \| This action is formatted as "Banish [one or more permanents or… |
| 428.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 457 | \| 428.1.a \| — \| This can be **Active** or **Passive.** \| |
| 428.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 458 | \| 428.1.a.1 \| Active Kill \| **Active Kill** is when the action is taken when… |
| 428.1.a.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 459 | \| 428.1.a.1.a \| — \| This is referred to as a **Kill Instruction.** \| |
| 428.1.a.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 460 | \| 428.1.a.1.b \| — \| When a unit with a **Deathknell** or other ability that… |
| 428.1.a.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 461 | \| 428.1.a.2 \| Passive Kill \| **Passive Kill** is when the action is taken as… |
| 428.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 462 | \| 428.5.a \| — \| The Killed **Unit** or **Gear** is said to be **Killed** by… |
| 428.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 463 | \| 428.5.b \| — \| A spell or ability that contains a **Kill** instruction is… |
| 428.5.c | documentaire | `docs/rules-diff-2026-10-09.md` | 464 | \| 428.5.c \| — \| When one or more **Units** is killed due to a **Cleanup** ,… |
| 428.5.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 465 | \| 428.5.c.1 \| — \| The player responsible for the deal action is responsible… |
| 428.5.c.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 466 | \| 428.5.c.2 \| — \| If the **Cleanup** that caused the units to be killed was… |
| 428.5.d | documentaire | `docs/rules-diff-2026-10-09.md` | 467 | \| 428.5.d \| Abilities \| **Abilities** originating from **Game Objects** that… |
| 428.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 468 | \| 428.6 \| — \| This action is formatted as "Kill [one or more permanents]."… |
| 429.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 469 | \| 429.4.a \| — \| Players may only **Add** resources when **Game Effects**… |
| 430.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 470 | \| 430.4.b \| — \| Players may also **Channel** runes when **Game Effects**… |
| 431.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 471 | \| 431.1.a \| — \| If a player must **Draw** cards in excess to the number of… |
| 431.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 472 | \| 431.1.b \| — \| If a player must put one or more cards from their **Main… |
| 431.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 473 | \| 431.1.c \| — \| If an instruction directs a player to look at or reveal… |
| 431.1.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 474 | \| 431.1.c.1 \| — \| If there are insufficient cards among the looked at or… |
| 431.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 475 | \| 431.2.b \| — \| Recycles their trash into their Main Deck. _Reminder:_ When… |
| 431.2.c | documentaire | `docs/rules-diff-2026-10-09.md` | 476 | \| 431.2.c \| — \| Chooses an opponent to gain 1 point. \| |
| 431.2.d | documentaire | `docs/rules-diff-2026-10-09.md` | 477 | \| 431.2.d \| — \| Completes the remainder of the action that caused them to… |
| 431.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 478 | \| 431.3.a \| — \| Unless some effect intervenes, this will result in them… |
| 431.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 479 | \| 431.3.b \| — \| Points gained after the first **Burn Out** being processed… |
| 431.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 480 | \| 431.3.c \| — \| Points gained after the first **Burn Out** being processed… |
| 431.3.c.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 481 | \| 431.3.c.1 \| — \| The player wins immediately, without needing to wait for a… |
| 433.1.c | documentaire | `docs/rules-diff-2026-10-09.md` | 482 | \| 433.1.c \| — \| If both attributes are the same numeric value, **Swapping**… |
| 434.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 483 | \| 434.1.a.1 \| — \| One card will be designated as the one being **Attached**… |
| 434.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 484 | \| 434.1.b.1 \| — \| In the situation where there is more than one card… |
| 434.1.e | documentaire | `docs/rules-diff-2026-10-09.md` | 485 | \| 434.1.e \| Attaching \| **Attaching** one or more cards will cause those… |
| 434.1.f | documentaire | `docs/rules-diff-2026-10-09.md` | 486 | \| 434.1.f \| Attaching \| **Attaching** a card to a new **Top-Most Card** will… |
| 434.1.g | documentaire | `docs/rules-diff-2026-10-09.md` | 487 | \| 434.1.g \| Attaching \| **Attaching** a card to its current **Top-Most… |
| 434.1.h | documentaire | `docs/rules-diff-2026-10-09.md` | 488 | \| 434.1.h \| — \| If a **Game Effect** instructs a player to **Attach** a card… |
| 434.3 | documentaire | `docs/rules-diff-2026-10-09.md` | 489 | \| 434.3 \| Attaching \| **Attaching** cards does not inherently choose or… |
| 434.4 | documentaire | `docs/rules-diff-2026-10-09.md` | 490 | \| 434.4 \| — \| When a card **Attaches** to a card, its location becomes the… |
| 434.4.a | documentaire | `docs/rules-diff-2026-10-09.md` | 491 | \| 434.4.a \| — \| This is not a **Move.** \| |
| 434.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 492 | \| 434.5 \| Attaching \| **Attaching** a card to another card does not modify… |
| 435.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 493 | \| 435.1.b.2 \| — \| If the **Top-Most Card** no longer has any cards… |
| 435.4.b | documentaire | `docs/rules-diff-2026-10-09.md` | 494 | \| 435.4.b \| — \| If the **Attached** card was **Detached** because the… |
| 436.3.a | documentaire | `docs/rules-diff-2026-10-09.md` | 495 | \| 436.3.a \| — \| If omitted, X is presumed to be 1. \| |
| 437.1.a.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 496 | \| 437.1.a.1 \| Prevent \| **Prevent** includes any applied **Bonus Damage**… |
| 437.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 497 | \| 437.1.b \| Prevent \| **Prevent** appears in statements that define an… |
| 437.1.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 498 | \| 437.1.b.1 \| Prevent \| **Prevent** actions are usually formatted as “… |
| 437.1.b.1.a | documentaire | `docs/rules-diff-2026-10-09.md` | 499 | \| 437.1.b.1.a \| — \| The X is referred to as the Prevent Value. \| |
| 437.1.b.1.b | documentaire | `docs/rules-diff-2026-10-09.md` | 500 | \| 437.1.b.1.b \| — \| X can be “All,” which specifies an infinite amount of… |
| 437.1.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 501 | \| 437.1.b.2 \| Prevent \| **Prevent** will always apply to the next damage… |
| 437.3.b | documentaire | `docs/rules-diff-2026-10-09.md` | 502 | \| 437.3.b \| — \| The reduced value is the newly tracked Prevent Value. \| |
| 437.3.c | documentaire | `docs/rules-diff-2026-10-09.md` | 503 | \| 437.3.c \| — \| If the Prevent Value is “All” then it remains “All.” \| |
| 437.5 | documentaire | `docs/rules-diff-2026-10-09.md` | 504 | \| 437.5 \| — \| Damage can still be assigned to **Units** in combat that are… |
| 437.5.a | documentaire | `docs/rules-diff-2026-10-09.md` | 505 | \| 437.5.a \| — \| Damage can be assigned to a Unit up to a value that would be… |
| 437.5.b | documentaire | `docs/rules-diff-2026-10-09.md` | 506 | \| 437.5.b \| — \| No amount of damage is ever considered lethal if the Prevent… |
| 437.6 | documentaire | `docs/rules-diff-2026-10-09.md` | 507 | \| 437.6 \| Prevent \| **Prevent** is a **Limited Action.** \| |
| 437.6.a | documentaire | `docs/rules-diff-2026-10-09.md` | 508 | \| 437.6.a \| Players \| **Players** may only **Prevent Damage** when directed… |
| 437.7 | documentaire | `docs/rules-diff-2026-10-09.md` | 509 | \| 437.7 \| Prevent \| **Prevent** is a **Delayed Replacement Effect.** _See_… |
| 438.3.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 510 | \| 438.3.b.1 \| — \| This will always specify a Token to create. \| |
| 438.7.a | documentaire | `docs/rules-diff-2026-10-09.md` | 511 | \| 438.7.a \| Swapping Back \| **Swapping Back** is an extension of the… |
| 438.7.b | documentaire | `docs/rules-diff-2026-10-09.md` | 512 | \| 438.7.b \| — \| To **Swap Back** , the token stops existing and the original… |
| 438.7.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 513 | \| 438.7.b.1 \| — \| Any card that has been **Replaced** by that token or any… |
| 438.7.c | documentaire | `docs/rules-diff-2026-10-09.md` | 514 | \| 438.7.c \| — \| If there is nothing in **Banishment** to swap back to then… |
| 439.2.b | documentaire | `docs/rules-diff-2026-10-09.md` | 515 | \| 439.2.b \| — \| If a zone is not specified by the effect, the **Game… |
| 439.2.b.1 | documentaire | `docs/rules-diff-2026-10-09.md` | 516 | \| 439.2.b.1 \| — \| Permanents will be Created at any location on the Board… |
| 439.2.b.2 | documentaire | `docs/rules-diff-2026-10-09.md` | 517 | \| 439.2.b.2 \| — \| Spells will be Created on the Chain. \| |
| 103.2.d | documentaire | `docs/rules-diff-2026-10-09.md` | 740 | \| 133.7.b \| 103.2.d \| |
| 408.2.b | historique | `docs/tasks/INDEX.md` | 944 | - [x]… |
| 619 | historique | `docs/tasks/cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md` | 126 | `11`), 680 lignes de genre règle (619 règles et 61 sous-titres numérotés), la… |
| 103.1.b | historique | `docs/tasks/cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md` | 61 | \| la place de l'identité de domaine dans l'en-tête, « dès qu'un Legend est… |
| 237 | historique | `docs/tasks/ecrans/E1-listes-paginees/README.md` | 38 | Aucun ⚖️ d'étape : la source est une spec déjà tranchée. Les ⚖️ de la 237… |
| 236 | historique | `docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md` | 5 | **Cadrée le 2026-11-01** (Raulnet, pendant la 236 : « *Et rajouter une… |
| 236 | historique | `docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md` | 7 | affectée à `opus-moteur` en worktree, **en file après la 236** (un seul agent à… |
| 236 | historique | `docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md` | 12 | Le fait qui la fonde : `/decks` rend **toute** la liste en une page — 38 decks… |
| 237 | historique | `docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md` | 95 | dit l'état des trois vues), ou la 237 reste sans en-tête, comptée.… |
| 235 | historique | `docs/tasks/ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md` | 96 | chantier hors phase 3, et la forme de la 235 vaut d'être exercée sur une… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 6 | ## Reporting — tenu à jour à chaque livraison (dernière mise à jour :… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 59 | **Mesuré — task-86 (2026-09-06)** : couverture 51/299/830 → **53/301/826**,… |
| 390.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 59 | **Mesuré — task-86 (2026-09-06)** : couverture 51/299/830 → **53/301/826**,… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 72 | \| 90 \| **LIVRÉE et mergée** (`5a8107ec`, 2026-09-07 — 58/328/794, 2 entrantes… |
| 390.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 72 | \| 90 \| **LIVRÉE et mergée** (`5a8107ec`, 2026-09-07 — 58/328/794, 2 entrantes… |
| 477.3.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 81 | \| 92 \| **LIVRÉE et mergée** (`561a9318`, 2026-09-07 — 60/347/773, les 10… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 92 | \| 96 \| **LIVRÉE et mergée** (`57f627ff`, 2026-09-07 — 68/370/742, les 14… |
| 439.2.b.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 92 | \| 96 \| **LIVRÉE et mergée** (`57f627ff`, 2026-09-07 — 68/370/742, les 14… |
| 472.2.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 104 | \| 149 \| **LIVRÉE et mergée** (`eca0c065`, 2026-09-23/24 — T1 `dd626af6` / T2… |
| 477.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 104 | \| 149 \| **LIVRÉE et mergée** (`eca0c065`, 2026-09-23/24 — T1 `dd626af6` / T2… |
| 387.1.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 116 | \| 154 \| **LIVRÉE et mergée** (`e8fc625f` après rebase sur `b42ac6dd`,… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 116 | \| 154 \| **LIVRÉE et mergée** (`e8fc625f` après rebase sur `b42ac6dd`,… |
| 477.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 126 | \| 159 \| **LIVRÉE et mergée** (`9df4f3e4`, 2026-09-25 — T1 `fc5fa205` / T2… |
| 416.5.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 129 | \| 162 \| **LIVRÉE et mergée** (`2cce5537`, 2026-09-29 — T1 `52bceb75` / T2… |
| 444.2.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 130 | \| 163 \| **LIVRÉE et mergée** (`aec5b251` + recensement `423f66d7`,… |
| 416.5.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 130 | \| 163 \| **LIVRÉE et mergée** (`aec5b251` + recensement `423f66d7`,… |
| 471.1.a.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 134 | \| 167 \| **LIVRÉE et mergée** (`354af25b`, 2026-10-01 — T1 `3a3d1c70` / T2… |
| 390.5.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 134 | \| 167 \| **LIVRÉE et mergée** (`354af25b`, 2026-10-01 — T1 `3a3d1c70` / T2… |
| 390.4 | historique | `docs/tasks/journal-plans-24-a-34.md` | 136 | \| 169 \| **LIVRÉE et mergée** (`c6f622c8`, 2026-10-01 — T1-T3 `ea173d4e` / gel… |
| 483.2.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 137 | \| 170 \| **LIVRÉE et mergée** (`8a58ec04`, 2026-10-01 — T1-T3 `24ae0698` /… |
| 477.1.b.1.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 150 | \| 181 \| UNL rangs 53-82 \|… |
| 416.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 151 | \| 182 \| UNL rangs 83-108 \|… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 151 | \| 182 \| UNL rangs 83-108 \|… |
| 390.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 154 | \| 185 \| UNL rangs 164-177 \|… |
| 419.3.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 154 | \| 185 \| UNL rangs 164-177 \|… |
| 419.4.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 155 | \| 186 \| UNL rangs 181-200 \|… |
| 387.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 155 | \| 186 \| UNL rangs 181-200 \|… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 158 | \| 192 \| **Reliquat d'UNL 2/3** — le lieu choisi, le choix enregistré, les… |
| 390.5.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 158 | \| 192 \| **Reliquat d'UNL 2/3** — le lieu choisi, le choix enregistré, les… |
| 465.2.c.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 159 | \| 193 \| **Reliquat d'UNL 3/3** — jouer hors du chemin, les Replacements et… |
| 465.2.c.4.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 159 | \| 193 \| **Reliquat d'UNL 3/3** — jouer hors du chemin, les Replacements et… |
| 419.3.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 159 | \| 193 \| **Reliquat d'UNL 3/3** — jouer hors du chemin, les Replacements et… |
| 390.3.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 159 | \| 193 \| **Reliquat d'UNL 3/3** — jouer hors du chemin, les Replacements et… |
| 477.1.b.1.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 162 | \| 190 \| **SFD à zéro, 2/2** — Svellsongur \|… |
| 469.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 173 | \| 197 \| VEN rangs 82-98 \|… |
| 483.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 173 | \| 197 \| VEN rangs 82-98 \|… |
| 387.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 175 | \| 199 \| VEN rangs 114-132 : la population exacte d'un lieu \|… |
| 441.1.c.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 176 | \| 200 \| VEN rangs 134-156 : les Legends et les Signatures \|… |
| 441.1.c.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 176 | \| 200 \| VEN rangs 134-156 : les Legends et les Signatures \|… |
| 209 | historique | `docs/tasks/journal-plans-24-a-34.md` | 187 | \| — \| Corpus : 29 cartes Radiance révélées après la 188 \| runbook… |
| 419.4.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 189 | \| 204 \| Nommer ou choisir en résolution, mémorisé sur l'instance \|… |
| 417.6.b.2.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 190 | \| 205 \| Les faits du tour que la grammaire perd \|… |
| 477.3.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 192 | \| 207 \| Mel et Wild Claw : les populations sous `[Empowered]`, et le… |
| 390.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 193 | \| 208 \| Bone Skewer, Decree of Focus et Deceiver \|… |
| 464.2.c.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 193 | \| 208 \| Bone Skewer, Decree of Focus et Deceiver \|… |
| 426.1.b.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 195 | \| 210 \| RAD, rangs 6 à 34 : de Scorched Earth à Hunker Down \|… |
| 210 | historique | `docs/tasks/journal-plans-24-a-34.md` | 195 | \| 210 \| RAD, rangs 6 à 34 : de Scorched Earth à Hunker Down \|… |
| 215 | historique | `docs/tasks/journal-plans-24-a-34.md` | 196 | \| 211 \| RAD, rangs 37 à 69 : de Watchful Curator à Zero Point Inflection \|… |
| 390.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 196 | \| 211 \| RAD, rangs 37 à 69 : de Watchful Curator à Zero Point Inflection \|… |
| 477.3.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 196 | \| 211 \| RAD, rangs 37 à 69 : de Watchful Curator à Zero Point Inflection \|… |
| 213 | historique | `docs/tasks/journal-plans-24-a-34.md` | 197 | \| 212 \| RAD, rangs 70 à 107 : de Hold 'Em à Bedeviling Stranger \|… |
| 323.9.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 464.2.d | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 477.1.a.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 751.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 103.2.d | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 422.1.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 198 | \| 216 \| Le règlement RUP5 : diff, impact, renumérotation, import — et les… |
| 131.4 | historique | `docs/tasks/journal-plans-24-a-34.md` | 203 | \| 219 \| Le reliquat de RAD (2/3) : l'offre à prix choisi, et le lot par… |
| 217 | historique | `docs/tasks/journal-plans-24-a-34.md` | 204 | \| 220 \| Le reliquat de RAD (3/3) : Lady of Clockwork, un type posé par un… |
| 217 | historique | `docs/tasks/journal-plans-24-a-34.md` | 205 | \| 221 \| Neeko, Blending In : trois légendes déclarées à la construction \|… |
| 223 | historique | `docs/tasks/journal-plans-24-a-34.md` | 208 | \| — \| Import corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 \|… |
| 224 | historique | `docs/tasks/journal-plans-24-a-34.md` | 208 | \| — \| Import corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 \|… |
| 217 | historique | `docs/tasks/journal-plans-24-a-34.md` | 209 | \| 224 \| Show Off : le choix de finalisation qui note ce qu'il montre \|… |
| 227 | historique | `docs/tasks/journal-plans-24-a-34.md` | 213 | \| 228 \| Les refus de Radiance (2/3) : des sources et des comptes \|… |
| 228 | historique | `docs/tasks/journal-plans-24-a-34.md` | 213 | \| 228 \| Les refus de Radiance (2/3) : des sources et des comptes \|… |
| 232 | historique | `docs/tasks/journal-plans-24-a-34.md` | 217 | \| 231 \| Les refus de Radiance (5/6) : trois grammaires sur des mécaniques… |
| 229 | historique | `docs/tasks/journal-plans-24-a-34.md` | 218 | \| 232 \| Les refus de Radiance (6/6) : deux gestes interceptés à leur site \|… |
| 234 | historique | `docs/tasks/journal-plans-24-a-34.md` | 219 | \| 233 \| Le rejeu d'une carte : un concept que le dériveur ne voit pas (main,… |
| 232 | historique | `docs/tasks/journal-plans-24-a-34.md` | 219 | \| 233 \| Le rejeu d'une carte : un concept que le dériveur ne voit pas (main,… |
| 232 | historique | `docs/tasks/journal-plans-24-a-34.md` | 219 | \| 233 \| Le rejeu d'une carte : un concept que le dériveur ne voit pas (main,… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 233 | historique | `docs/tasks/journal-plans-24-a-34.md` | 220 | \| 234 \| Le filtre par mécanique : l'index dérivé de l'AST, servi au deck… |
| 209 | historique | `docs/tasks/journal-plans-24-a-34.md` | 223 | **Plan 31 fermé le 2026-10-09** : 232/983/123 (1 338 cartes) → 245/1007/115 (1… |
| 422.1.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 236 | \| 173 \| désigner partout : une candidate se marque sur le Board sous… |
| 416.5.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 238 | \| 175 \| les cinq règles appliquées en partie : 372, 355.11.b, 752.1, 416.5.a,… |
| 416.5.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 238 | \| 175 \| les cinq règles appliquées en partie : 372, 355.11.b, 752.1, 416.5.a,… |
| 416.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 238 | \| 175 \| les cinq règles appliquées en partie : 372, 355.11.b, 752.1, 416.5.a,… |
| 416.6 | historique | `docs/tasks/journal-plans-24-a-34.md` | 238 | \| 175 \| les cinq règles appliquées en partie : 372, 355.11.b, 752.1, 416.5.a,… |
| 390.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 253 | \| 142 \| **LIVRÉE et mergée** (`d43cff51`, 2026-09-22, rebase sur `190d5676`… |
| 421.4 | historique | `docs/tasks/journal-plans-24-a-34.md` | 277 | \| 134 \| **LIVRÉE et mergée** (`dcf0619b`, 2026-09-16, ff sur `eb716e2b` ;… |
| 421.4 | historique | `docs/tasks/journal-plans-24-a-34.md` | 278 | \| 135 \| **LIVRÉE et mergée** (`748fca20`, 2026-09-16, ff sur `dcf0619b`) —… |
| 419.3.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 304 | \| 124 \| **LIVRÉE (T1) — T2 et T3 ARRÊTÉES sur mesure, mergée** (`702ce1ea`,… |
| 466.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 304 | \| 124 \| **LIVRÉE (T1) — T2 et T3 ARRÊTÉES sur mesure, mergée** (`702ce1ea`,… |
| 466.5 | historique | `docs/tasks/journal-plans-24-a-34.md` | 304 | \| 124 \| **LIVRÉE (T1) — T2 et T3 ARRÊTÉES sur mesure, mergée** (`702ce1ea`,… |
| 466.7 | historique | `docs/tasks/journal-plans-24-a-34.md` | 304 | \| 124 \| **LIVRÉE (T1) — T2 et T3 ARRÊTÉES sur mesure, mergée** (`702ce1ea`,… |
| 477.3.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 307 | \| 128 (cadrage) \| CADRÉE le 2026-09-15 (micro-task hors plan, trois ⚖️… |
| 422.1.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 309 | \| 127 \| **LIVRÉE et mergée** (`76300779`, 2026-09-15, ff sur `9618ab4f` ;… |
| 428.1.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 319 | \| 120 \| **LIVRÉE À MOITIÉ et mergée** (`02679330`, 2026-09-14, ff sur… |
| 466.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 319 | \| 120 \| **LIVRÉE À MOITIÉ et mergée** (`02679330`, 2026-09-14, ff sur… |
| 466.1.a.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 319 | \| 120 \| **LIVRÉE À MOITIÉ et mergée** (`02679330`, 2026-09-14, ff sur… |
| 390.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 348 | \| 114 \| **LIVRÉE et mergée** (`b3fdf58b`, 2026-09-14, ff sur `87b7b569`) —… |
| 466.3.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 411 | \| 14 \| task-40 émetteurs de Combat + cible d'une déclenchée + ordre 383.3.d… |
| 444.2.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 413 | \| 16 \| task-42 coûts additionnels 356.2 (Accelerate 805, Deflect 809,… |
| 444.2.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 413 | \| 16 \| task-42 coûts additionnels 356.2 (Accelerate 805, Deflect 809,… |
| 439.2.b | historique | `docs/tasks/journal-plans-24-a-34.md` | 419 | \| 24 \| task-55 `create_token` (180-187, 439) — plan 4 #5, DERNIÈRE du plan 4… |
| 183.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 421 | \| 26 \| task-57 `[Temporary]` (816) + émetteur `beginning_phase_started`… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 432 | \| 37 \| task-68 le rouge e2e de la Legend (`capacite-offerte`, 402.3) — plan 7… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 432 | \| 37 \| task-68 le rouge e2e de la Legend (`capacite-offerte`, 402.3) — plan 7… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 432 | \| 37 \| task-68 le rouge e2e de la Legend (`capacite-offerte`, 402.3) — plan 7… |
| 423.1.a.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 434 | \| 39 \| task-70 `Stun` (423) : état, effet, événement — plan 7 #3 \| ✅… |
| 423.1.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 434 | \| 39 \| task-70 `Stun` (423) : état, effet, événement — plan 7 #3 \| ✅… |
| 423.1.a.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 434 | \| 39 \| task-70 `Stun` (423) : état, effet, événement — plan 7 #3 \| ✅… |
| 306.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 435 | \| 40 \| task-71 le SUJET des déclenchements (66 cartes) — plan 7 #4, CardAst… |
| 419.4.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 436 | \| 41 \| task-72 handlers `gain_point` / `reveal` / `counter` — plan 7 #5 \| ✅… |
| 419.4.a | historique | `docs/tasks/journal-plans-24-a-34.md` | 436 | \| 41 \| task-72 handlers `gain_point` / `reveal` / `counter` — plan 7 #5 \| ✅… |
| 465.2.c.8 | historique | `docs/tasks/journal-plans-24-a-34.md` | 442 | \| 47 \| task-78 les FORMES LONGUES d'un mot-clef — CardAst, hors plan 8… |
| 431.3.c.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 443 | \| 48 \| task-79 `burn` (440) — plan 9 #1 \| ✅ **livrée et mergée** (ff… |
| 469.1 | historique | `docs/tasks/journal-plans-24-a-34.md` | 447 | \| 52 \| task-84 les CONDITIONS de plateau : compter, comparer, exister — plan… |
| 402.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 449 | \| 18 \| task-44 activations dans le score + second run \| ✅ **livrée** (2… |
| 465.2.c | historique | `docs/tasks/journal-plans-24-a-34.md` | 683 | un surcoût de cible 356.2.a.2 — task-29), `tank` (×20, une assignation 465.2.c… |
| 477.2 | historique | `docs/tasks/journal-plans-24-a-34.md` | 775 | **⚖️ n°1 — le Might Bonus est-il une couche ou une source ?** Il n'est ni un… |
| 477.3 | historique | `docs/tasks/journal-plans-24-a-34.md` | 776 | un effet à durée (477.3) : il vaut tant que l'attache tient (137.3.a), comme un… |
| 103.2.d | historique | `docs/tasks/one-piece/E0-reglement/1.3-rulereferenceextractorinterface-la-grammaire-des-renvois-appartient-au-plugin.md` | 72 | * 133.7.b cites 103.2.d |
| 100.1 | historique | `docs/tasks/one-piece/E0-reglement/2.1-onepiecerulebookparser.md` | 82 | `103.2` pend sous le titre `103`. Magic diffère (une règle `100.1` a… |
| 103.2.d | historique | `docs/tasks/one-piece/E0-reglement/4.1-onepiece-rules-import.md` | 89 | \| `riftbound:rules:import` \| 2 494 \| 211 / 1 (`133.7.b cites 103.2.d`) \|… |
| 100.1 | historique | `docs/tasks/one-piece/E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md` | 69 | \| 7 appels API Riftbound et Magic (`/api/rules/riftbound`, `…/103.2.b`,… |
| 100.1 | historique | `docs/tasks/one-piece/E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md` | 70 | \| 6 pages Riftbound et Magic (`/rules?game=1`, `&section=103`,… |
| 100.1 | historique | `docs/tasks/one-piece/E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md` | 121 | mis à `NULL` retombe sur `en_EN` ; pour Riftbound (`103.2.b`) et Magic… |
| 100.1 | historique | `docs/tasks/one-piece/E0-reglement/5.2-le-guide-de-recherche-du-plugin.md` | 121 | La seule entrée est `docs/tasks/one-piece/VALIDATION.md`… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 72 | \| La copie par worker (ADR 0494) \| l'outil de la 242 copie la session, ses… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 73 | \| `make db-e2e` \| la table renaît vide avec le schéma ; ce que le chargement… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 98 | Aucun numéro de version dans la ligne : la forme n'a qu'une version, et un… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 107 | rejoue la même suite, donc la même partie. Coût pour la 242 : une partie de… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 112 | une porte pour la changer, réservée à l'e2e, que le retour arrière ne restaure… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 162 | `session_decisions` (relevé de la 242) — **et sa ligne… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 164 | 174 octets pour la nulle de six tours passés) : l'outil de la 242 peut… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 175 | fixtures de la 242 y remet est à elle — et qui a le droit de l'écrire hors de… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 243 | - **Aucun numéro de version dans la forme sérialisée** : elle n'en a qu'une ;… |
| 242 | historique | `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md` | 256 | **création** (ADR 0498 : réservée à `test`) — le chargement des fixtures de la… |
| 100.1 | historique | `docs/tasks/one-piece/VALIDATION.md` | 105 | - Quand j'ouvre `/rules/100.1?game=3` |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 238 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/README.md` | 30 | La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md` | 129 | roadmap et de la guideline §14, table des tasks vide sauf `E0` qui porte la… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md` | 148 | L'en-tête est posé sur **la 235 elle-même**, seule task à en porter un à la… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md` | 235 | de la guideline §11.2. La 235 donne la forme ; la 236 sera la première à la… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md` | 235 | de la guideline §11.2. La 235 donne la forme ; la 236 sera la première à la… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md` | 258 | \| tasks avec / sans en-tête \| 0 / 235 \| 1 / 234 \| la 235 seule \| |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md` | 5 | **Cadrée le 2026-11-01** (Raulnet, au merge de la 235 : « *Cadre la 236, le… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md` | 5 | **Cadrée le 2026-11-01** (Raulnet, au merge de la 235 : « *Cadre la 236, le… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md` | 6 | de l'étape E0** à prendre la forme de la 235 : en-tête ligne 3, README d'étape |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md` | 316 | \| `make docs-check` \| — \| `context-check` vert (pire répertoire… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 5 | **Cadrée le 2026-11-01** (Raulnet, le soir de la livraison de la 235 : « *il… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 8 | d'OUTILLAGE DOCUMENTAIRE**, sœur de la 235 : zéro `src/`, zéro Docker,… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 9 | **à passer ENTRE la 236 et la 237** : après le merge de la 236, pour déplacer… |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 9 | **à passer ENTRE la 236 et la 237** : après le merge de la 236, pour déplacer… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 9 | **à passer ENTRE la 236 et la 237** : après le merge de la 236, pour déplacer… |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 10 | l'agent qui l'écrit ; avant la 237, pour que celle-ci naisse au bon endroit et… |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 13 | Le fait qui la fonde est dans l'ADR : la 235 avait laissé les tasks à plat pour… |
| 238 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 31 | cette 238 elle-même → `phase-3/E0-prealables/`. Liens entrants :… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 33 | renvois entre les tasks elles-mêmes (la 236 cite la 235, la 237 cite la 235). |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 33 | renvois entre les tasks elles-mêmes (la 236 cite la 235, la 237 cite la 235). |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 33 | renvois entre les tasks elles-mêmes (la 236 cite la 235, la 237 cite la 235). |
| 235 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 33 | renvois entre les tasks elles-mêmes (la 236 cite la 235, la 237 cite la 235). |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 60 | **Ordre** : T1 → T2, deux commits. **Prérequis matériel** : la 236 est mergée… |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 72 | montre `README.md` et la 237 ; `make tasks-check` refuse une task posée dans le… |
| 237 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 95 | \| `make tasks-check`, la 237 déplacée à la main dans `phase-3/E0-prealables/`… |
| 236 | historique | `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` | 108 | - **`.claude/SUIVI.md:14`** garde son lien vers l'ancien chemin de la 236 : le… |
| 239 | historique | `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` | 5 | **Cadrée le 2026-11-01** (Raulnet : « *Cadre la 239, les trois ADR de la… |
| 480.5 | historique | `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` | 195 | \| `docs/PROJECT_GUIDELINES.md` \| 22 règles (`115`, `116`, `124`, `187`,… |
| 480.5 | historique | `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` | 199 | **Zéro règle de `PROJECT_GUIDELINES.md` perdue** : les quatre de l'inventaire… |
| 408.2 | historique | `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` | 202 | citations recopiées par les trois ADR (15 + 2 + 3, des fiches qui citent… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.1-term-l-enveloppe-de-resultat-core.md` | 34 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.11-scenario-l-objet-valeur.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.12-knowledge-le-contenu-des-niveaux-1-et-2.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.13-planhypothesis-et-les-trois-familles-generiques.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.14-publichistory-l-historique-public-d-un-siege.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.2-playgameinterface.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.3-analysegameinterface.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.4-informationbox-et-informationlevel.md` | 50 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.4-informationbox-et-informationlevel.md` | 108 | \| `riftbound:game:measure` Lux/Garen, 30 graines \| référence de la 236 :… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.5-informationboxes-l-ensemble-valide.md` | 31 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.5-informationboxes-l-ensemble-valide.md` | 53 | 1 037 résolutions. Identique à la [ligne de la… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.6-playgamecontext.md` | 35 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.6-playgamecontext.md` | 57 | **12-18, 30/30 terminées, 21 614 pas, 1 284 cartes jouées** — identique à la… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.7-le-test-de-frontiere-rft-ia-001.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.8-randomoperations-le-contrat-des-operations-aleatoires.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/1.9-declaredanswers-les-reponses-declarees-nommees-par-leur-contenu.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.1-playgameservice.md` | 32 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.10-declaredchoicepolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.11-declaredordertriggerspolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.12-scenarioreader.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.13-seencardscounter.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.14-drawprobabilitycalculator.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.14-drawprobabilitycalculator.md` | 55 | \| `riftbound:game:measure --no-debug --runs=30` Lux/Garen (`-d… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.2-analysegameservice.md` | 32 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.3-seededrandomoperations.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.4-declaredrandomoperations.md` | 23 | **⚖️ B2 — les cartes d'un ordre déclaré se nomment par leur code** (`OGN-123`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.4-declaredrandomoperations.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.5-declareddiscretionarypolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.6-declaredpaymentpolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.7-declaredreactionpolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.8-declaredshowdownpolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/2.9-declaredtargetpolicy.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.1-playgamecontextfactory.md` | 33 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.1-playgamecontextfactory.md` | 60 | \| `riftbound:game:measure --no-debug --runs=30` Lux/Garen (`-d… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.1-playgamecontextfactory.md` | 61 | \| `riftbound:game:measure --no-debug --runs=30` Utrecht Rq 1 Azir / Utrecht Rq… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.10-scenariorunner-verdict-et-explication.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.2-riftboundplaygame.md` | 31 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.2-riftboundplaygame.md` | 58 | \| `riftbound:game:measure --no-debug --runs=30` Lux/Garen (`-d… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.2-riftboundplaygame.md` | 59 | \| `riftbound:game:measure --no-debug --runs=30` Utrecht Rq 1 Azir / Utrecht Rq… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.3-analysegamecontext.md` | 34 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.3-analysegamecontext.md` | 65 | \| `riftbound:game:measure --no-debug --runs=30` Lux/Garen (`-d… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.3-analysegamecontext.md` | 66 | \| `riftbound:game:measure --no-debug --runs=30` Utrecht Rq 1 Azir / Utrecht Rq… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.4-riftboundanalysegame.md` | 35 | - `make test` par suite avant/après, `make test-suites-check`, `make stan` sans… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.5-boardgame-delegue-ses-operations-aleatoires.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.6-la-graine-nulle-refusee-hors-test.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.7-publichistoryfactory.md` | 29 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.8-beliefservice-extend-et-rebuild.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/3.9-playgamecontextfactory-porte-la-connaissance.md` | 28 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/5.1-les-scenarios-joues-par-phpunit-et-le-premier-fichier.md` | 30 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/5.2-le-test-d-invariance.md` | 31 | - `make test` par suite avant/après, `make test-suites-check`, `make stan`,… |
| 237 | historique | `docs/tasks/phase-3/E1-etage-information/CADRAGE.md` | 3 | *Préparé le 2026-11-01 (Raulnet : « *On peut même déjà préparer l'étape 1 ?*… |
| 236 | historique | `docs/tasks/phase-3/E1-etage-information/CADRAGE.md` | 168 | `game:measure` Azir/Viktor 30 parties, la ligne zéro de la 236 (0-30) rejouée à… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 7 | Le fait qui la fonde : guideline §6.3 — l'overtime « *est celle du règlement de… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 7 | Le fait qui la fonde : guideline §6.3 — l'overtime « *est celle du règlement de… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.2.a | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.4.c | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.4.c.3 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.4.d | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 13 | - `src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md:268-270` —… |
| 408.4.c.3 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 21 | - `OvertimeRule` (enum string) : `standard_408_2` (le tour en cours puis… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 22 | - `ModeParameters` (`readonly`) : `victoryScore`, `battlefieldCount`,… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 22 | - `ModeParameters` (`readonly`) : `victoryScore`, `battlefieldCount`,… |
| 408.3 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 41 | L'horloge dans l'état (1.6) ; le compte des tours par le moteur et la fin de… |
| 408.4.c.3 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 50 | `suddenDeathWhenTied()` (faux / vrai, 408.4.c.3), `additionalTurnsInNewGame():… |
| 408.2.d | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 50 | `suddenDeathWhenTied()` (faux / vrai, 408.4.c.3), `additionalTurnsInNewGame():… |
| 408.4.d | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 51 | 408.4.d) et `rules()`, les numéros du règlement de tournoi qui les donnent. Le… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 61 | la variante 408.4 ; chaque nombre égal au mot de SA ligne du règlement de… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 65 | aucun fichier PHP du plugin hors `OvertimeRule.php` ne cite `408.2` / `408.4`… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 65 | aucun fichier PHP du plugin hors `OvertimeRule.php` ne cite `408.2` / `408.4`… |
| 303.x | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 87 | - **Le revenu de base cite 315.3.b / 431.4.a**, pas « 303.x / 107 » comme le… |
| 408.4.c.3 | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 93 | - **Deux méthodes de plus que la fiche sur `OvertimeRule`** :… |
| 408.4.d | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 94 | et `additionalTurnsInNewGame()` (408.4.d, le « cinq » que le brief demande de… |
| 408.4.d | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 95 | nombres n'auraient aucun endroit où s'écrire. 408.4.d vit dans un match (Bo3,… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/1.5-modeparameters.md` | 106 | 408.2.b. |
| 408.2.a | historique | `docs/tasks/phase-3/E3-evaluateur/1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md` | 56 | déclarant, 408.2.a) ; les suivants décrémentent jusqu'à zéro ; inerte ou… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md` | 131 | 408.2.b. |
| 303.x | historique | `docs/tasks/phase-3/E3-evaluateur/2.3-expectedincomereader.md` | 15 | - `src/Plugin/Riftbound/Game/GameMode.php:56` — `extraRuneOnTheDraw()` : la… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/2.4-pointtemporeader.md` | 66 | quatre clefs toujours présentes ; en overtime 408.2 écart atteint (6-4 → 0),… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/2.4-pointtemporeader.md` | 67 | −3) ; sous 408.4 `unavailable (no_winning_lead)` ; un état sans adversaire… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/2.4-pointtemporeader.md` | 121 | - **Sous 408.4, `unavailable (no_winning_lead)`** n'est rendu qu'en overtime ;… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 1 | # 3.3 — L'horloge dans le moteur : le temps atteint déclaré, le compte des… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 7 | Le fait qui la fonde : ⚖️ E3-4 (ADR 0169) — « *le temps atteint est un fait… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 22 | - Le moteur : à chaque fin de tour (316, `ending`), si l'horloge n'est pas… |
| 408.3 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 44 | Le front (consigné dans `.agent/plateau.md`) ; l'horloge murale ; le Bo3… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 61 | `>= winningLead()` (2 sous 408.2, 1 sous 408.4 qui n'exige pas d'écart) →… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 61 | `>= winningLead()` (2 sous 408.2, 1 sous 408.4 qui n'exige pas d'écart) →… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 124 | que la fiche prévoyait : la **variante** d'overtime n'est écrite nulle part… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 133 | - **Les refus portent le code existant `action_not_offered`**, avec la règle… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 133 | - **Les refus portent le code existant `action_not_offered`**, avec la règle… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 139 | - **Le siège de la déclaration est le Turn Player** (408.2 « *the player whose… |
| 408.3 | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 155 | - Le Bo3 (408.3, 408.4.a / c.2 / d) et l'horloge murale restent hors v1. |
| 408.4.a | historique | `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md` | 155 | - Le Bo3 (408.3, 408.4.a / c.2 / d) et l'horloge murale restent hors v1. |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/3.4-riftboundplaygame-terms-rend-les-termes-de-stateevaluator.md` | 211 | et non `of(mode)` seul : une partie déclarée sous 408.4 se lirait sinon sous… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/3.4-riftboundplaygame-terms-rend-les-termes-de-stateevaluator.md` | 211 | et non `of(mode)` seul : une partie déclarée sous 408.4 se lirait sinon sous… |
| 604.2.a | historique | `docs/tasks/phase-3/E3-evaluateur/3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md` | 7 | Le fait qui la fonde : la [mesure de la… |
| 703.2 | historique | `docs/tasks/phase-3/E3-evaluateur/3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md` | 7 | Le fait qui la fonde : la [mesure de la… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/4.2-riftbound-scenario-freeze.md` | 93 | (`RiftboundApplySessionAction::declareTime()`, 408.2) ; elle est recopiée avec… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 51 | \| les paramètres du mode \| `GameMode` : un cas `1v1_duel`, `victoryScore()`… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 51 | \| les paramètres du mode \| `GameMode` : un cas `1v1_duel`, `victoryScore()`… |
| 408.2 | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 104 | - **Les paramètres du mode** (§6.3, `07-5-3` §9) : Victory Score, nombre de… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 105 | en cours puis trois tours, victoire à **deux points d'écart**, sinon **nulle**… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 111 | et **termine la partie** en 408.2.b — une issue *nulle* que le Core ne connaît… |
| 408.4 | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 228 | \| V1 \| 1.5 \| `ModeParameters` — Victory Score, nombre de champs, overtime… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 263 | \| V3 \| 3.3 \| l'horloge dans le moteur : le temps atteint déclaré par une… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/CADRAGE.md` | 339 | d'un scénario), à partir de laquelle le moteur compte le tour en cours puis… |
| 408.2.b | historique | `docs/tasks/phase-3/E3-evaluateur/README.md` | 67 | \| [3.3](3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md)… |
| 408.2.b | historique | `docs/tasks/phase-3/INDEX.md` | 160 | - [x]… |
| 400.2 | historique | `docs/tasks/task-02-chain-priority-focus.md` | 21 | 400.2, 429.2 (ce qui NE passe PAS par la Chain). |
| 428.1.a.1 | historique | `docs/tasks/task-02-chain-priority-focus.md` | 191 | dépendances sont tombées avec la task-16** — le handler `kill` (428.1.a.1) et… |
| 422.1.a | historique | `docs/tasks/task-02-chain-priority-focus.md` | 201 | > s'ARRÊTER : une instruction qui fait choisir dans une main (422.1.a) rend son… |
| 464.2.d | historique | `docs/tasks/task-02-chain-priority-focus.md` | 224 | **Le Focus a désormais son producteur** (task-06 : 345/464.2.d,… |
| 410.1 | historique | `docs/tasks/task-03-process-of-play-et-couts.md` | 140 | - [x] `discretionary` (410.1) — la Main Phase attend le joueur actif, et sa… |
| 469.2 | historique | `docs/tasks/task-04-effets-et-triggers.md` | 395 | dont le fait se produit déjà — 353 et 469.2), le contrôle de représentabilité… |
| 469.2 | historique | `docs/tasks/task-04-effets-et-triggers.md` | 421 | (`PlayCard::begin()` pour la 353/419.1, `ScoreHolds` pour la 469.2),… |
| 422.1.a | historique | `docs/tasks/task-04-effets-et-triggers.md` | 465 | est ouverte : la 422.1.a (une carte de la main), la 383.3.b (un coût de base)… |
| 431.3.c.1 | historique | `docs/tasks/task-05-cleanup.md` | 17 | > **La 431.3.c.1 crée bel et bien une exception** : « *The player wins… |
| 431.2.c | historique | `docs/tasks/task-05-cleanup.md` | 19 | > points ont une source unique (431.2.c) et **toute** fin de partie de ce… |
| 323.14 | historique | `docs/tasks/task-05-cleanup.md` | 29 | > sous-étapes (323.1 à 323.14), pas dix. Le §1 ci-dessous garde sa liste… |
| 428.1.a.1 | historique | `docs/tasks/task-05-cleanup.md` | 58 | > Le handler d'effet `kill` (428.1.a.1, 15 cartes) n'est **pas** écrit : les… |
| 431.2.c | historique | `docs/tasks/task-05-cleanup.md` | 75 | par le chemin Burn Out), **808** (Deathknell), 431.2.c (le point du Burn Out). |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 5 | **Dépend de : 02, 03, 04, 05 — la dernière grande structure. Débloque : Conquer… |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 20 | Damage, Resolution), **341** (Showdowns), 467+ (Scoring), 469.1 (Conquer), 470… |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 22 | - `.agent/roadmap.md` : « 469.1 (Conquer) et la comptabilité de la 470 » —… |
| 469.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 31 | \| `Battlefield`, `ScoreHolds` (le Hold du Scoring Step, 469.2) \| **Conserver… |
| 323.14 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 35 | \| **Les neuf sous-étapes vides de `Cleanup`** (323.2, 323.6, 323.8 → 323.14)… |
| 323.11.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 50 | \| 323.11 \| retirer Contested (323.11.a compris) \| `isContested()` existe,… |
| 323.14 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 52 | \| 323.14 \| un Showdown devient un Combat Showdown \| l'état `Showdown Open`… |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 93 | - **Step 3 — Resolution** (466) : qui tient le Battlefield ; vainqueur →… |
| 464.2.c.3 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 138 | 3. **Les désignations Attacker/Defender** (464.2.c.3) et l'état « Combat en… |
| 464.2.c.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 151 | 464.2.c.1. The Attacker is the player whose unit(s) applied the Contested… |
| 464.2.c.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 153 | 464.2.c.2. The Defender is the player who did not apply the Contested status. |
| 464.2.c.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 161 | la 464.2.c.1 demande *qui*. C'est exactement le manque que la roadmap avait… |
| 464.2.c.3.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 167 | **La 464.2.c.3.a est la subtilité à ne pas perdre** : une unité qui arrive… |
| 446.3.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 176 | instantaneous* », 446.3.a : « *There is no state for Permanents between… |
| 446.3.c | historique | `docs/tasks/task-06-move-combat-showdown.md` | 176 | instantaneous* », 446.3.a : « *There is no state for Permanents between… |
| 465.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 187 | \| n+1 — les dégâts \| 465.2 \| personne (tâche) \| |
| 464.2.c.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 202 | \| `Battlefield::$contestedBy` — **qui** conteste (190.3.a.1, 464.2.c.1) \|… |
| 323.11.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 206 | \| 323.6 (perte de contrôle) et 323.11 + 323.11.a (Contested, et son rebond) \|… |
| 323.8.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 212 | 1. **Le staging ne se marque pas, il se dérive.** La 323.8 dit « marquer » et… |
| 461.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 215 | la 461.2 (« *stop being Staged … not resolved* ») et la 323.10 vraies sans une… |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 233 | \| `CombatProcess` — 464, 465, 466, 347/348, 469.1 \| `Game/Combat/` \| |
| 323.14 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 238 | \| 323.2, 323.14 écrites ; 323.12/323.13 délibérément vides \| voir ci-dessous… |
| 466.1.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 239 | \| `SpecialCleanup::Combat` — la 466.1.a et ses deux insertions \| le second… |
| 465.2.c.4 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 256 | 3. **Un Combat entre deux unités isolées tue toujours les deux camps.** La… |
| 466.7.b | historique | `docs/tasks/task-06-move-combat-showdown.md` | 265 | **Ce que la tranche 2 laisse ouvert, nommément :** 464.2.b et 466.7.b (les… |
| 464.2.e | historique | `docs/tasks/task-06-move-combat-showdown.md` | 266 | de Combat, aucun émetteur) ; 464.2.e/f (la Combat Chain, rien ne se déclenche… |
| 465.2.c.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 267 | 465.2.c.2→c.10 (l'**ordre** d'assignation des dégâts, qui suppose… |
| 471.1.b.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 268 | effects, aucun compilé) ; la pioche de remplacement de la 471.1.b.1, qui… |
| 469.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 332 | - [x] **469.1 (Conquer) et la comptabilité de la 470 — ÉCRITES (task-06,… |
| 466.5.d | historique | `docs/tasks/task-06-move-combat-showdown.md` | 333 | arrive par les deux chemins que le règlement lui donne : la Resolution d'un… |
| 464.2.c.1 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 358 | de quel siège l'absence compte, et la **464.2.c.1** en fait l'**Attacker** du… |
| 323.8.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 361 | 323.8 dit « marquer », la 323.8.a donne aussitôt la condition sous laquelle la… |
| 461.2 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 363 | pourrait contredire les unités présentes. Bénéfice mesurable : la 323.10 et la… |
| 464.2.c.3.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 393 | \| ~~323.2~~ \| **écrite (tranche 2)** — et elle est le **seul écrivain** des… |
| 323.11.a | historique | `docs/tasks/task-06-move-combat-showdown.md` | 396 | \| ~~323.11~~ \| **écrite (tranche 1)**, avec le rebond de la 323.11.a \| — \| |
| 323.14 | historique | `docs/tasks/task-06-move-combat-showdown.md` | 398 | \| ~~323.14~~ \| **écrite (tranche 2)** — un Showdown devient un Combat… |
| 431.3.c | historique | `docs/tasks/task-06-move-combat-showdown.md` | 420 | Un écart assumé, écrit plutôt que subi : la 431.3.c exempte les points gagnés… |
| 469.1 | historique | `docs/tasks/task-07-decisions-et-orchestration.md` | 197 | **source des points** : un Conquer (469.1) donne le contrôle d'un Battlefield,… |
| 469.2 | historique | `docs/tasks/task-07-decisions-et-orchestration.md` | 198 | score ensuite un point par tour au Scoring Step (469.2) — le premier Conquer… |
| 410.1 | historique | `docs/tasks/task-07-decisions-et-orchestration.md` | 250 | > `kind = discretionary` (410.1) et non plus `pay`, chaque tap porte dans son… |
| 410.1 | historique | `docs/tasks/task-07-decisions-et-orchestration.md` | 291 | mulligan (117), la Main Phase (410.1), le paiement (444), la fenêtre de… |
| 416.5 | historique | `docs/tasks/task-07-decisions-et-orchestration.md` | 320 | # not do, and why no snapshot written before it would have been replayable.… |
| 465.2.a | historique | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md` | 18 | \| `deal_combat_damage` \| 465.2.a/b \| Galio, Indefatigable `unl-171-219` ;… |
| 465.2.a | historique | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md` | 34 | 465.2.a. Sum the Might of all Attacking Units. 465.2.b. Sum the Might of all… |
| 465.2.b | historique | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md` | 34 | 465.2.a. Sum the Might of all Attacking Units. 465.2.b. Sum the Might of all… |
| 465.2.a | historique | `docs/tasks/task-100-les-droits-retires-seconde-moitie.md` | 179 | \| `Galio, Indefatigable` unl-171-219 \| **entrée** — « *I don't deal combat… |
| 477.3.a | historique | `docs/tasks/task-101-les-nombres-derives.md` | 29 | 477.3.a. This layer deals with the mathematics of increasing and decreasing the… |
| 131.4 | historique | `docs/tasks/task-101-les-nombres-derives.md` | 89 | Trash — l'imprimé suffit, 131.4) ; Riven compte les Equipment attachés à `self`… |
| 477.3 | historique | `docs/tasks/task-101-les-nombres-derives.md` | 92 | ### T3 — la passive (477.3, 476) |
| 422.1.a | historique | `docs/tasks/task-101-les-nombres-derives.md` | 248 | geste de la 422.1.a fige son choix comme la 355.15 fige une cible — une tranche… |
| 477.3.b | historique | `docs/tasks/task-101-les-nombres-derives.md` | 269 | du snapshot de la 477.3.b (⚖️ n°3 de la task-92, un snapshot par CIBLE). Ce… |
| 477.3.b | historique | `docs/tasks/task-101-les-nombres-derives.md` | 270 | la 477.3.b limite un effet *à sa cible*, la 359.3.f.4 lit une information *de… |
| 416.5 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 17 | \| **(a′) `recycle N from your trash` en COÛT** \| `activated_cost:recycle` — 5… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 17 | \| **(a′) `recycle N from your trash` en COÛT** \| `activated_cost:recycle` — 5… |
| 442.1.a.1 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 23 | 442.1. Disempowering is the act of removing the Empowered status … 442.1.a.1… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 27 | be paid. … 416.6. "Recycle X from [Zone]." … Such an instruction does not… |
| 402.3 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 33 | 402.3. If legal options are not available for an Activated Ability, it is not… |
| 402.3 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 75 | une Game Action `Disempower` jumelle d'`Empower`, et la garde de la 402.3 :… |
| 442.1.a.1 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 76 | la source est Empowered** (la 442.1.a.1 ferait « *nothing* » sinon, et un coût… |
| 422.5 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 83 | (`TargetRequirement::$zone` de la 88), `remaining: N` (422.5 lu pour la 416.6),… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 83 | (`TargetRequirement::$zone` de la 88), `remaining: N` (422.5 lu pour la 416.6),… |
| 402.3 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 87 | (416.3, 402.3) ; « *a unit from your trash* » (Assembly Rig) filtre les… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 89 | sans désigner : la 416.6 dit que le joueur choisit. |
| 442.1.a.1 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 160 | - `ActivationCost::Disempower` (`rule()` → 442.1.a.1), avec sa garde d'offre :… |
| 442.1.a.1 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 161 | la source est Empowered**. La 442.1.a.1 ferait « *nothing* » sinon, et un coût… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 166 | ### ⚖️ n°2 — `recycle N from your trash` en COÛT (416.3, 416.6), option A |
| 422.5 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 175 | fois** (422.5 lue pour la 416.6), donc le hasard de la 416.5 ne s'applique à… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 175 | fois** (422.5 lue pour la 416.6), donc le hasard de la 416.5 ne s'applique à… |
| 416.5 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 175 | fois** (422.5 lue pour la 416.6), donc le hasard de la 416.5 ne s'applique à… |
| 416.6 | historique | `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md` | 271 | item Pending ne porte l'arrêt de la 416.6. C'est le **premier occupant** d'une… |
| 103.1.b | historique | `docs/tasks/task-103-filtrer-les-cartes-par-deck.md` | 72 | usage, et elle ferait manquer la Legend et le Champion, c'est-à-dire l'identité… |
| 103.1.b | historique | `docs/tasks/task-103-filtrer-les-cartes-par-deck.md` | 152 | - **l'identité de deck** (103.1.b,… |
| 444.2.c | historique | `docs/tasks/task-104-les-poches-flechees-du-rune-pool.md` | 70 | 444.2.c, et le reste-à-payer servi dans `pay.detail` (`.agent/routing.md`,… |
| 402.3 | historique | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` | 54 | `Service/GameSetup/RiftboundActivations.php` — l'offre d'une activation (coût,… |
| 402.3 | historique | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` | 86 | légale rend le coût payable (402.3, une offre doit être vraie — le plafond est… |
| 131.4 | historique | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` | 125 | \| **T1** \| `ActivationDiscountShape` lit le `cost_modifier` d'une `activated`… |
| 402.3 | historique | `docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md` | 209 | cibles refuse d'énumérer*. Le plafond répond à la 402.3 (« un jeu de choix… |
| 434.1.b.1 | historique | `docs/tasks/task-11-ux-plateau-v1.md` | 343 | un compteur à un, la 434.1.b.1 ne borne pas les attachés. **Aucun pixel ne le… |
| 434.1.b.1 | historique | `docs/tasks/task-11-ux-plateau-v1.md` | 359 | mais un **empilement** dont deux bandes seulement dépassent. La 434.1.b.1… |
| 477.3 | historique | `docs/tasks/task-11-ux-plateau-v1.md` | 402 | quatrième producteur d'une Might qui bouge — après le `+2 [M] this turn`… |
| 419.4.a | historique | `docs/tasks/task-111-legion.md` | 55 | résolution d'un sort et à la POSE d'un permanent** (419.4.a, task-72), avec le… |
| 419.4.a | historique | `docs/tasks/task-111-legion.md` | 101 | (419.4.a, task-72) : un sort **contré** (425) a été finalisé, quitte la Chain… |
| 419.4.a | historique | `docs/tasks/task-111-legion.md` | 165 | `card_played` part à la **RÉSOLUTION** depuis la task-72 (419.4.a), donc un… |
| 444.2.c | historique | `docs/tasks/task-112-le-power-universel.md` | 82 | `coveredByPool()` la compte. **Option B** — laisser le contrôleur choisir… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 9 | 422.1.a, task-19), et ce qui reste à décider — quel énumérateur répond — se… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 28 | est la même question posée à la MAIN — et une main se MASQUE (108.7, 422.1.a). |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 32 | 422.1.a. The player performing the discard chooses which card(s)… may use… |
| 422.5 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 33 | 422.5. "Discard X" — X questions successives (remaining) |
| 402.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 45 | `RiftboundActivations` (`#ciblable`, la 402.3 lue à l'offre : un coût impayable… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 49 | `RiftboundDiscardChoice.php` (422.1.a, masqué par siège) ;… |
| 416.6 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 51 | - `.agent/routing.md` — la ligne `choice` (416.6) du tableau… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 53 | 422.1.a mot pour mot ; |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 68 | `discard` non encore payé → l'énumérateur de MAIN (masqué, 422.1.a), un… |
| 402.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 75 | 3. **⚖️ n°2 — la 402.3 et la MAIN** : **option A (recommandée)** — l'offre ne… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 84 | ABSENT pour l'autre siège (108.7), la forme de la 422.1.a ; `remaining` = le… |
| 422.5 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 84 | ABSENT pour l'autre siège (108.7), la forme de la 422.1.a ; `remaining` = le… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 131 | remaining > recycle.amount → la DÉFAUSSE (la main, 422.1.a) |
| 416.6 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 132 | sinon → le RECYCLAGE (le Trash, 416.6) |
| 402.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 146 | ### ⚖️ n°2 — la 402.3 lue à l'OFFRE |
| 402.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 150 | grisée. Le refus cite la **402.3** et non la 416.3 — le règlement n'écrit «… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 158 | 422.1.a mot pour mot. Les sept autres arrêts se masquent ou non par leur seul… |
| 416.6 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 169 | n'est pas dans la main (422.1), `recycleForCost()` refuse l'inverse (416.6).… |
| 422.5 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 177 | un montant de défausse supérieur à 1 : la convention d'ordre et la multiplicité… |
| 390.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 208 | **Replacement retardé** de la 390.3 + 370, que la task-90 nomme hors périmètre… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 244 | comme une défausse de résolution (422.1.a) : **c'est la même question, au même… |
| 422.1.a | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 251 | \| dont défausses de **résolution** (422.1.a) \| 177 \| 146 \| |
| 416.6 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 274 | DANS L'ÉNUMÉRATION* » devient **SEPT et TROIS** : la défausse (422) rejoint le… |
| 390.3 | historique | `docs/tasks/task-114-la-defausse-comme-cout-dactivation.md` | 288 | - le **Replacement retardé** d'`Unlicensed Armory` (390.3 + 370) : mesuré comme… |
| 464.2.c | historique | `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` | 132 | (190.3.a.1) et `in_combat` (464.2.c) décrivent déjà la circonstance d'un… |
| 477.3.b | historique | `docs/tasks/task-116-le-instead-a-condition.md` | 83 | Empire) : `ModifierInstruction` avec le snapshotting de la 92 (477.3.b) lit le… |
| 477.3 | historique | `docs/tasks/task-116-le-instead-a-condition.md` | 109 | (`static:conditional`), la même forme lue à la couche 477.3 — c'est la task-118. |
| 390.4 | historique | `docs/tasks/task-117-le-cout-optionnel-qui-designe.md` | 21 | \| `Jayce, Man of Progress` (ven-175-166, sfd-084-221) \| *When you play me,… |
| 402.3 | historique | `docs/tasks/task-117-le-cout-optionnel-qui-designe.md` | 52 | satisfiable()` (355.8) et `satisfiableAbility()` (402.3) ; |
| 390.4 | historique | `docs/tasks/task-117-le-cout-optionnel-qui-designe.md` | 77 | : c'est une passive RETARDÉE (390.4, `#une-capacite-retardee`) dont l'effet est… |
| 477.3 | historique | `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md` | 32 | \| `Rage Amplifier` (ven-018-166) \| *Your units have +1 [M]. If I'm… |
| 477.3 | historique | `docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md` | 74 | (la forme de la 116 lue à la 477.3, relue à chaque passe — Empowered n'est pas… |
| 477.3 | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 8 | `ActiveEffect` arithmétique (477.3) dont le montant est lu à l'application,… |
| 477.3.b | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 31 | l'application** — le snapshotting de la 477.3.b que la task-92 a écrit… |
| 477.3.b | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 53 | - `Game/Effect/ModifierInstruction.php`, `EffectExecutor::modify()` `#snapshot`… |
| 477.3 | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 73 | doublerait chaque unité de sa propre Might), et posé en `ActiveEffect`… |
| 419.4.a | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 104 | blesse que les ennemies de ce lieu ; Tibbers part à la pose (419.4.a) ;… |
| 419.4.a | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 155 | \| `Tibbers` (ogs-018-024) \| **entre** \| idem, à la pose (419.4.a) \| |
| 477.3.b | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 277 | -… |
| 477.3 | historique | `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` | 290 | - un `each` borné à un Battlefield porté par un `modifier` (477.3) et non par… |
| 410.1 | historique | `docs/tasks/task-12-ux-chaine-reactions.md` | 256 | (`legalActions`/`assertLegal` pour la 410.1,… |
| 390.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 20 | \| `Zhonya's Hourglass` (ogn-077-298) \| *The next time a friendly unit would… |
| 428.1.a.1 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 38 | distingue le Kill **actif** (428.1.a.1, une instruction, `EffectExecutor`) et… |
| 428.1.a.2 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 38 | distingue le Kill **actif** (428.1.a.1, une instruction, `EffectExecutor`) et… |
| 444.2.c | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 53 | (702.2.b), `Kill` — tous écrits ; `CostResolver` et les `add:*` (444.2.c) pour… |
| 428.1.a | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 95 | Replacement candidat (son adresse), la cause (active / passive — 428.1.a) pour… |
| 437.7 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 126 | Unyielding Spirit — 437 Prevent est un « *Delayed Replacement Effect* »,… |
| 466.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 161 | 466.3 $this->announceCombatResult(...); // lit les unités restantes |
| 466.5 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 162 | 466.5 $this->establishControl(...); // les lit aussi |
| 466.7 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 163 | 466.7 $this->announceCombatEnd(...); $this->clearDesignations(...); |
| 466.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 166 | Un arrêt au milieu de la 323.5 devrait reprendre **entre** la 466.1 et la… |
| 466.1.a.1 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 176 | mesure et non par un goût — dans `resolveCombat()`, le **3c de la 466.1.a.1… |
| 466.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 179 | changer le Combat Result (466.3) et le contrôle (466.5), tous deux déjà… |
| 466.5 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 179 | changer le Combat Result (466.3) et le contrôle (466.5), tous deux déjà… |
| 390.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 248 | Les **trois** Replacements RETARDÉS (390.3) gardent leur refus… |
| 390.3 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 291 | \| `Tactical Retreat` \| 2 (`Ambessa Fox And Wolf`, `Vi Champion Deck`) —… |
| 466.1.a.1 | historique | `docs/tasks/task-120-le-replacement-would-die-instead.md` | 311 | de la 322 — sauf dans un **Combat Cleanup**, dont le 3c (466.1.a.1) efface les… |
| 417.x | historique | `docs/tasks/task-121-la-source-des-degats.md` | 27 | 417.x (la source d'un dégât : ce qui l'inflige ; 465.2 pour le combat) |
| 465.2 | historique | `docs/tasks/task-121-la-source-des-degats.md` | 27 | 417.x (la source d'un dégât : ce qui l'inflige ; 465.2 pour le combat) |
| 469.2 | historique | `docs/tasks/task-122-trois-formes-de-passive.md` | 169 | \| `Blue Sentinel` (unl-087-219, unl-087a-219) \| *Your hold effects for… |
| 469.1 | historique | `docs/tasks/task-122-trois-formes-de-passive.md` | 170 | \| `Red Brambleback` (unl-029-219, unl-029a-219) \| *Your conquer effects for… |
| 466.1.a.1 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 22 | \| **un Replacement de mort OPTIONNEL à coût** (370, 371.2) \| `The Boss` ×3,… |
| 466.3 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 22 | \| **un Replacement de mort OPTIONNEL à coût** (370, 371.2) \| `The Boss` ×3,… |
| 419.3.b | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 33 | 419.3.b. Treat all steps of Play as normal, except as noted by the game effect… |
| 419.3.b | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 82 | suit le Process of Play (419.3.b) et reste finalisé sur la Chain ; la fenêtre… |
| 466.3 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 103 | puis les morts restantes, puis 3c/3d et la 466.3 depuis la frame. Le Cleanup… |
| 465.2 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 107 | (par exemple parce que la 465.2 recalcule le Combat Result APRÈS 3b), la T3… |
| 419.3.b | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 195 | > ⚖️ n°2, option A : « *le sort suit le Process of Play (419.3.b) et reste… |
| 390.2 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 201 | \| `Fizz, Trickster` \| sfd-140-221 \| `unsupported_node: delayed:scope:none` —… |
| 419.3.b | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 218 | carte** via `among()`. `ChainItem` porte `alternateCost` (829.1.c.1) et… |
| 466.3.d | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 241 | \| **où dans le Cleanup** \| `replaceDeaths()` vit dans `sequence()`, dans la… |
| 466.3 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 242 | \| **où dans l'appelant** \| `resolveCombat()` enchaîne 466.3 → 466.5 → 466.7… |
| 466.5 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 242 | \| **où dans l'appelant** \| `resolveCombat()` enchaîne 466.3 → 466.5 → 466.7… |
| 466.7 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 242 | \| **où dans l'appelant** \| `resolveCombat()` enchaîne 466.3 → 466.5 → 466.7… |
| 390.2 | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 279 | \| `Fizz, Trickster` \| sfd-140-221 \| refusée \| `optional:play:spell`, puis… |
| 422.1.a | historique | `docs/tasks/task-124-la-pile-de-continuations.md` | 307 | le jouent sans que sa capacité compile. Elle reste utile — **445 arrêts de… |
| 464.2.c | historique | `docs/tasks/task-125-un-move-optionnel.md` | 104 | \| `Loyal Pup` (sfd-126-221) \| *When you defend at a battlefield, you may move… |
| 439.2.b.1 | historique | `docs/tasks/task-125-un-move-optionnel.md` | 164 | \| `first_location` \| `Garen Proving Grounds`, rangs 0 à 3 \| 40 — toutes un… |
| 422.1.a | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 17 | \| `Jinx, Demolitionist` (ogn-030-298, -a, ven-168-166) \| *When you play me,… |
| 422.1.a | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 19 | \| `Invert Timelines` (ogn-201-298) \| *Each player discards their hand, then… |
| 422.1.a | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 44 | $performerRole` / `$byEachSeat` (97/107) ; `RiftboundDiscardChoice` (422.1.a,… |
| 422.5 | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 57 | ou CHAQUE joueur sous `byEachSeat`), `remaining` = le montant (422.5), l'arrêt… |
| 422.1.a | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 58 | masqué (422.1.a) — la forme exacte de « *They discard 1* » (97) sans joueur… |
| 422.1.a | historique | `docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md` | 190 | \| Choix (422.1.a) \| 346 \| **612** \| **+266** \| |
| 477.3.b | historique | `docs/tasks/task-128-les-plateaux-pre-montes-perimes.md` | 38 | # first bad commit: 0923e36d — Task-92 T1 — le SNAPSHOTTING de la 477.3.b : |
| 416.5 | historique | `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md` | 48 | (416, vers le FOND du deck, l'ordre aléatoire de la 416.5) ;… |
| 424.4.a | historique | `docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md` | 91 | COMPOSITION de la 99 (`#reveler-une-main-un-regard`, 424.4.a) avec `hand` au… |
| 390.4 | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 31 | - `Boardgame::$delayedAbilities` (schéma 1.38, `DelayedWindow::ThisTurn` =… |
| 464.2.c.3 | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 36 | (190.4.c — un lieu sans unité du contrôleur se perd) ; `CombatProcess`… |
| 464.2.c.3.a | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 50 | les désignations de Combat (464.2.c.3.a, « *becomes present* ») suivent sans… |
| 390.2 | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 56 | `delayed_ability` d'Hostile Takeover est celui de la 90 (390.2,… |
| 390.2 | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 111 | \| `sfd-202-221` — Hostile Takeover \| `unsupported_effect: gain_control` \|… |
| 390.2 | historique | `docs/tasks/task-130-le-controle-qui-change.md` | 168 | (390.2) exécute `lose_control` + `recall` sur l'objet que le **SORT** a désigné… |
| 464.2.c.3 | historique | `docs/tasks/task-131-deux-conditions-de-passive.md` | 39 | `negated`). « *defending* » est la désignation de la 464.2.c.3 / 323.2, que… |
| 419.4.a | historique | `docs/tasks/task-131-deux-conditions-de-passive.md` | 175 | permanent part à la **POSE** (419.4.a), avant que l'étape 4 n'ait payé quoi que… |
| 419.4.a | historique | `docs/tasks/task-131-deux-conditions-de-passive.md` | 177 | déplacer ou dédoubler le cri de la 419.4.a. |
| 422.5 | historique | `docs/tasks/task-132-deux-formes-de-ciblage.md` | 55 | ça OU keep* » (436.1.a, zéro est une réponse) ; `awaiting.detail {remaining}`… |
| 422.5 | historique | `docs/tasks/task-132-deux-formes-de-ciblage.md` | 75 | de la 422.5 servie dans `detail`), et l'offre porte **`target:{rang}:done`**… |
| 419.3.c | historique | `docs/tasks/task-132-deux-formes-de-ciblage.md` | 229 | l'exécution refusait — et la 419.3.c n'a aucun chemin pour un refus, elle dit «… |
| 421.4 | historique | `docs/tasks/task-134-cacher-une-carte.md` | 35 | 421.4. If a facedown card would change zones or if the game ends, its owner… |
| 421.4 | historique | `docs/tasks/task-134-cacher-une-carte.md` | 43 | \| le retrait au Cleanup quand on perd le lieu (107.3.d) \|… |
| 421.4 | historique | `docs/tasks/task-134-cacher-une-carte.md` | 109 | you hide a card, ready me* »). La 421.4 : le retrait du Cleanup (107.3.d) et… |
| 811.1.d.2.a | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 26 | 811.1.d.2.a. Each target is treated separately and individually when processing… |
| 811.1.d.2.a | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 90 | (811.1.d.2, par cible — 811.1.d.2.a) : `TargetRequirement` reçoit une borne de… |
| 421.4 | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 102 | gagne la branche (une reprise 444.2.a rend la carte à sa FacedownZone, 358.5).… |
| 419.4.a | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 105 | au cri de `card_played` (419.4.a), et `origin: not_hand` = toute origine sauf… |
| 421.4 | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 277 | carte de sa Facedown Zone **en la révélant** (421.4). Un plateau de test à… |
| 434.1.a.1 | historique | `docs/tasks/task-135-jouer-depuis-la-face-cachee.md` | 294 | un `participant` (434.1.a.1), ce qui reste illisible. |
| 424.4.a | historique | `docs/tasks/task-136-choisir-dans-un-lot-regarde.md` | 24 | then recycle the rest* » (424.4.a) — comme une **COMPOSITION** de deux arrêts… |
| 424.3.a | historique | `docs/tasks/task-136-choisir-dans-un-lot-regarde.md` | 43 | une main révélée ne se masque pas, 424.3.a) ; ADR 0065. |
| 424.3.a | historique | `docs/tasks/task-136-choisir-dans-un-lot-regarde.md` | 62 | candidates aux DEUX sièges — la stance de la main révélée (424.3.a, 99) — ;… |
| 419.3.b | historique | `docs/tasks/task-136-choisir-dans-un-lot-regarde.md` | 67 | 419.3.b que la 88 porte déjà** : **option A** — `costReduction` (356.4.a bornée… |
| 444.2.c | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 51 | `rescost:accept/decline`, payé depuis les sources 444.2.c du siège qui répond) ; |
| 413.1 | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 54 | `GameEvent::Draw` (par carte, 413.1), `GameEvent::Chosen` (à la finalisation),… |
| 419.4.a | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 55 | (419.4.a) ; |
| 413.1 | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 82 | 413.1), Darius et Astral Heron des `card_played` du siège. **Option B** — une… |
| 419.4.a | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 162 | (419.4.a) et `draw` (413.1) —, parce qu'une unité AMIE peut mourir de l'action… |
| 413.1 | historique | `docs/tasks/task-137-a-player-et-your-second-card.md` | 162 | (419.4.a) et `draw` (413.1) —, parce qu'une unité AMIE peut mourir de l'action… |
| 444.2.c | historique | `docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md` | 40 | nu et à coût (83, 126 — `rescost:accept/decline`, payé des sources 444.2.c du… |
| 477.3 | historique | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md` | 19 | \| `Trifarian War Camp` (ogn-294-298) \| *Units here have +1 [M]. (This… |
| 465.2.a | historique | `docs/tasks/task-139-une-passive-de-lieu-qui-vise-sa-garnison.md` | 65 | `CombatProcess::totalMight()` (465.2.a/b — `[Shield]` en défense, `[Assault]`… |
| 390.4 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 1 | # Task 140 — un sort REMISE son propre coût sous condition (356.4.a, 359.3.f.4,… |
| 390.4 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 25 | \| `Vaults of Helia` (unl-219-219, Battlefield) \| *When you hold here, your… |
| 131.4 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 43 | (131.4) ; `Service/GameSetup/CostModifierShape.php:49` (`READ_SCOPES =… |
| 469.2 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 55 | `GameEvent::Held` (469.2) ; |
| 390.4 | historique | `docs/tasks/task-140-un-sort-remise-son-propre-cout.md` | 78 | d'une déclenchée compile en une entrée `delayedAbilities` `each` / `ThisTurn`… |
| 390.3 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 1 | # Task 142 — OGS à ZÉRO : le Bonus Damage (712-715), « *ready N runes* » (415,… |
| 390.4 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 57 | \| `Ravenborn Tome` \| « *The next spell you play this turn* » \| `first`,… |
| 390.2 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 77 | ⚠️ à trancher en T1 sur le texte : « *The next spell you play* » se consomme au… |
| 390.3 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 121 | ## 3. Le Replacement RETARDÉ de la mort (390.3, 370) — un `DelayedAbility` que… |
| 390.3 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 124 | 390.3. Delayed Replacements are Replacement Effects that can be recognized by… |
| 428.1.a | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 135 | deux causes de la 428.1.a. Les verbes sont `ReplacementVerb` — `kill`,… |
| 390.2 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 140 | (le déclencheur 390.2, la passive 390.4) et **`delayed:replacement` est le… |
| 390.4 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 140 | (le déclencheur 390.2, la passive 390.4) et **`delayed:replacement` est le… |
| 469.1 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 169 | ## 4. « *if you have 4+ units at THAT battlefield* » (383.2.a, 469.1) — une… |
| 469.1 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 174 | 469.1. Conquer: A player gains Control of a Battlefield they did not yet Score… |
| 390.2 | historique | `docs/tasks/task-142-ogs-a-zero-bonus-damage-ready-n-runes-replacement-retarde-et-that-battlefield.md` | 297 | 390.2 (`delayed_ability`), donc son refus portait le préfixe de la capacité… |
| 402.3 | historique | `docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md` | 114 | 402.3 — `UnplayableReason::not_payable`, couche `not_payable`). `Heedless… |
| 390.3 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 49 | un Replacement RETARDÉ (390.3, la 142) au verbe `banish` — que… |
| 422.1.a | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 63 | la 355.15* ». **Elle la consigne depuis** : le `choice:{rang}:{instance}` d'une… |
| 131.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 86 | le relit à chaque calcul (131.4, `#derive-jamais-stocke`) ; une carte en MAIN… |
| 390.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 93 | deux existent, seule la condition manquait. `Sun Disc` pose une **passive… |
| 422.1.b | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 111 | (422.1.b) ; une défausse payée en coût d'activation (114, `discardForCost()`)… |
| 421.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 118 | La règle n'écrit « *reveal* » que pour la 421.4 (le changement de zone). Ce que… |
| 421.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 127 | - **Option A (recommandée)** : jouer depuis la face cachée, et rien d'autre —… |
| 421.4 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 130 | - Option B : interdire aussi la 421.4. Refusé : la règle rend la révélation… |
| 422.1.a | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 206 | \| **T1** \| le coût d'une carte DÉFAUSSÉE — la réponse de la 422.1.a fige la… |
| 390.3 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 207 | \| **T1** \| `Smite` relue par sa GRAMMAIRE en Replacement retardé… |
| 422.1.b | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 209 | \| **T2** \| « *If you've discarded a card this turn* » —… |
| 390.3 | historique | `docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md` | 382 | - **`moteur/07-etat-dentree-replacement-retardees.md`** gagne… |
| 464.2.c | historique | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md` | 261 | \| `.agent/ai.md` (11) \| 64 : 142.4.b, 355.9.b, 190.3.a.1 — 65 : 414.1,… |
| 464.2.c | historique | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md` | 261 | \| `.agent/ai.md` (11) \| 64 : 142.4.b, 355.9.b, 190.3.a.1 — 65 : 414.1,… |
| 103.1.b | historique | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md` | 262 | \| `.agent/routing.md` (8) \| 24 : 103.2.b — 44 : 103.1.b — 85 : 108.7, 128 —… |
| 103.2.a.3 | historique | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md` | 263 | \| `.agent/database.md` (6) \| 64 : 103.2.b, 103.2.a.3, 103.2.b.1 — 292 : 117 —… |
| 422.1.a | historique | `docs/tasks/task-146-la-doctrine-du-moteur-riftbound-demenage-dans-son-plugin.md` | 263 | \| `.agent/database.md` (6) \| 64 : 103.2.b, 103.2.a.3, 103.2.b.1 — 292 : 117 —… |
| 422.1.a | historique | `docs/tasks/task-147-deux-defauts-de-mesure-la-retardee-qui-cible-et-la-parole-non-rendue.md` | 71 | ## 2. Un lot ORDONNÉ dont l'un des items reprend après une défausse (383.3.d,… |
| 426.1.b.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 1 | # Task 148 — `[Backline]` (826, Caitlyn + neuf compagnes), les DEUX interdits… |
| 469.1 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 1 | # Task 148 — `[Backline]` (826, Caitlyn + neuf compagnes), les DEUX interdits… |
| 477.3.b | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 1 | # Task 148 — `[Backline]` (826, Caitlyn + neuf compagnes), les DEUX interdits… |
| 465.2.c | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 41 | 465.2.c.8-9 (l'exemple du règlement cite « Caitlyn, Patrolling with the… |
| 465.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 45 | `CombatProcess` (`:404-464`, 465.2.a-d) — dont le docblock `:65` dit en toutes… |
| 465.2.c.9 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 47 | la même famille à l'envers : Tank dit « moi d'abord », Backline « moi en… |
| 421.4 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 124 | la 421.4, « *would* ») sur le cri `permanent_killed`, ABSENT quand l'objet… |
| 426.1.b.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 129 | ## 5. Lee Sin, Ascetic — PLUSIEURS Buffs (426.1.b.2, 703, 704) |
| 426.1.b.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 132 | 426.1.b.2. Some effects may grant a Game Object permission to be Buffed… |
| 426.1.b.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 143 | `Buff` n'ajoute au-delà de un QUE si la permission est accordée à l'objet… |
| 469.1 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 148 | ## 6. Leona, Zealot — une condition d'entrée sur le SCORE, et une passive sur… |
| 477.3.b | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 148 | ## 6. Leona, Zealot — une condition d'entrée sur le SCORE, et une passive sur… |
| 477.3.b | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 159 | 477.3.b. When an arithmetic effect from a source that is not a passive ability… |
| 465.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 190 | - `Game/Combat/CombatProcess.php:65,404-464` (465.2, Tank lu, Backline nommé),… |
| 465.2.c.6 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 242 | \| 1 \| `[Backline]` (826) \| `AssignmentKeyword::Backline`,… |
| 465.2.c.8 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 242 | \| 1 \| `[Backline]` (826) \| `AssignmentKeyword::Backline`,… |
| 465.2.c.6 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 399 | - **`moteur/18-charge-utile-et-structure-du-tour.md`** gagne `#backline` (826,… |
| 477.3.b | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 400 | `#un-camp-ennemi-et-un-plancher` (740.1.a, 477.3.b) avant `#le-snapshotting`,… |
| 426.1.b.2 | historique | `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md` | 403 | (426.1.b.2, schéma 1.58) ; la phrase sur `activate_this_ability` renvoie à la… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 1 | # Task 149 — un mot-clef DÉCLENCHÉ accordé à une population (Gemcraft Seer,… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 1 | # Task 149 — un mot-clef DÉCLENCHÉ accordé à une population (Gemcraft Seer,… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 1 | # Task 149 — un mot-clef DÉCLENCHÉ accordé à une population (Gemcraft Seer,… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 14 | est l'exemple de la 477.2, `Dr. Mundo, Expert` celui de la 416.6. |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 14 | est l'exemple de la 477.2, `Dr. Mundo, Expert` celui de la 416.6. |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 29 | ## 1. Gemcraft Seer — un mot-clef DÉCLENCHÉ accordé à une POPULATION (477.2,… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 32 | 477.2. … Example: A permanent has the ability "Other friendly units have… |
| 477.1.a.1 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 81 | 477.1.a.1. … Example: A spell reads "A unit's Might becomes 4 this turn." The… |
| 477.3.b | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 88 | 477.3.b vaut pour un sort — `#le-snapshotting`), donc ce qui se stocke est un… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 99 | ## 5. Dr. Mundo — un COMPTE dans une zone hors Board (416.6, 108.2.d, 476) |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 102 | 416.6. … Example: Dr. Mundo, Expert has the ability "At the start of your… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 120 | la recycle depuis là (416.6, le Trash du contrôleur). `ActivationCost` refuse… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 127 | `determiner: self` — payé par `Recycle` de la carte source depuis le Trash… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 132 | ## 7. Heimerdinger — les capacités `[Exhaust]` EMPRUNTÉES (477.2, 400-406) |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 142 | **⚠️ La grammaire cite la « 472.2.a »**, un numéro d'une révision antérieure… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 143 | la 477.2 aujourd'hui ; à corriger dans le `$comment` du schéma CardAst et… |
| 428.1.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 154 | ## 8. Malzahar — un coût d'activation qui DÉSIGNE sur le Board (357.2, 402.2,… |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 211 | −8 textes OGN (10 impressions), deux schémas, le renvoi « 472.2.a » corrigé en… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 211 | −8 textes OGN (10 impressions), deux schémas, le renvoi « 472.2.a » corrigé en… |
| 472.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 221 | CSS**. La grammaire n'est touchée que par la citation corrigée (« 472.2.a » →… |
| 477.2.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 221 | CSS**. La grammaire n'est touchée que par la citation corrigée (« 472.2.a » →… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 228 | \| 1 \| `Gemcraft Seer` \| `LayersResolver::grantsKeywordFromAPassive()` — la… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 255 | ne l'est pas — `recycle.fromZone` — parce que la 416.6 fait CHOISIR les cartes… |
| 444.2.c | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 265 | cette classe liste les SOURCES DE PAIEMENT que le solveur tape à la 444.2.c, et… |
| 477.1.b | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 414 | \| `make moteur-check GAME=riftbound` \| l'index correspond (`MOTEUR_INDEX.md`… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 423 | - **`moteur/13-permissions.md`** gagne `#un-mot-clef-accorde-a-une-population`… |
| 416.6 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 430 | - **`moteur/12-montants-derives.md`** gagne `#un-compte-de-zone` (416.6,… |
| 428.1.a | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 432 | - **`moteur/02-couts-non-standard-et-origines.md`** gagne… |
| 477.2 | historique | `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md` | 434 | - **`moteur/03-fenetres-continuations-et-regards.md`** gagne… |
| 464.2.c.3 | historique | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md` | 104 | ## 5. Cannon Barrage — « *in combat* » comme FILTRE d'une population… |
| 464.2.c.3 | historique | `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md` | 111 | **⚖️ n°5 — Option A (recommandée)** : `TargetRequirement` gagne `inCombat`… |
| 437.7 | historique | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` | 62 | 437.7. Prevent is a Delayed Replacement Effect. |
| 390.4 | historique | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` | 69 | — une FENÊTRE (390.4, la passive retardée de la 86) lue au site des dégâts… |
| 437.1.a.1 | historique | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` | 75 | marque, 437.1.a.1 Bonus compris ; `0` retire l'effet) — pour Ki Barrier ;… |
| 437.5.a | historique | `docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md` | 199 | 5. **437.5.a écrit en passant** : le létal d'une assignation de combat compte… |
| 387.1.b | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 41 | ## 2. Udyr — « *one you've not chosen this turn* » : des modes à MÉMOIRE de… |
| 431.1.c | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 59 | ## 4. Dazzling Aurora — révéler JUSQU'À (431.1.c, 424, 419, 356.1.b.1, 416) |
| 431.1.c | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 63 | jusqu'au premier `unit`, borne dure = le deck (431.1.c : au-delà du deck, on… |
| 431.1.c | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 141 | (431.1.c, `PoolSelection::$untilCardTypeIds`, `PoolCandidates::sizeOf()`), la… |
| 402.3 | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 144 | mode par mode (355.8, 402.3 — `RiftboundTargetChoice::abilityModeIsOpen()`) ;… |
| 387.1.b | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 161 | 3. **Numéros de règle corrigés** (relus au `grep`) : **387.1.b** (cité pour… |
| 402.3 | historique | `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md` | 162 | déclenchements réflexifs « *Do one of the following* » — remplacé par **355.3 /… |
| 483.7 | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 56 | ## 5. Obelisk of Power et The Arena's Greatest — « *each player's FIRST… |
| 387.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 83 | ## 8. Twisted Fate — révéler le dessus du RUNE DECK, puis un mode par domaine… |
| 387.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 88 | (387.1.b : « Do one of the following » où le choix est fait par le jeu,… |
| 421.4 | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 130 | révélée en changeant de zone (421.4). |
| 483.7 | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 132 | sans registre (`hasChannelled()`, 115.2 / 483.7), « *each player's* » d'une… |
| 437.1.b.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 137 | 437.1.b.1.b / 437.5.a). `Whirlwind` : l'arrêt `each_seat_choice` de la 154 pour… |
| 437.5.a | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 137 | 437.1.b.1.b / 437.5.a). `Whirlwind` : l'arrêt `each_seat_choice` de la 154 pour… |
| 387.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 157 | « *create[s] one or more Chain Items* » (387, 387.1.b) : la branche n'est pas… |
| 387.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 161 | citait la 387.1.b pour « *choisi par le jeu* » sans en tirer le Chain Item.… |
| 387.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 183 | **387.1.b** (Twisted Fate — un Reflexive Trigger, voir n°2) ; **383.3.e.1**… |
| 437.1.b.1.b | historique | `docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md` | 184 | une DÉCLENCHÉE « *N times each turn* » — remplacé par **420.1** (le Move… |
| 402.3 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 109 | la carte n'est pas offerte sans unité amie (204.2.a, 402.3). Le namer du coût… |
| 416.6 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 118 | carte chez son propriétaire, 416.1.c), `Dr. Mundo, Expert` (l'arrêt… |
| 416.4 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 119 | complété ; tout le Trash sans question quand il en porte trois ou moins,… |
| 416.6 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 137 | de la **414.4** ; **416.6** (et non 359.3.e.11) est la règle de « *recycle 3… |
| 416.4 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 138 | exemple est `Dr. Mundo` —, avec **416.4** pour « *as many as possible* » et… |
| 416.5 | historique | `docs/tasks/task-156-back-to-back-cruel-patron-ledros-meditation-clockwork-keeper-forge-sigil-dr-mundo-et-hidden-blade.md` | 149 | 6. **« *Up to 4* » et « *recycle 3* » recyclent un par un** : la 416.5 place… |
| 466.1.a.2 | historique | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md` | 120 | (740.3.a), et la passive remplace le rappel des Attackers de la 466.1.a.2 par… |
| 466.1.a.2 | historique | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md` | 133 | **466.1.a.2** ; **383.2.a.1** (cité pour Peak Guardian et Solari Chief) parle… |
| 464.2.c | historique | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md` | 136 | Triggers — la désignation est la **464.2.c** ; **389** et **197** sont des… |
| 390.2 | historique | `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md` | 136 | Triggers — la désignation est la **464.2.c** ; **389** et **197** sont des… |
| 431.1.c | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 40 | ## 3. Baited Hook — un lot regardé, une borne RELATIVE (427, 431.1.c,… |
| 431.1.c | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 44 | rest.* » Un `PoolSelection` (150) sur 5 cartes regardées (431.1.c : moins si le… |
| 204.3.b | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 68 | ## 6. Bullet Time — « *Pay any amount of [C] to deal that much* » (444,… |
| 476.3 | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 123 | `#la-might-de-la-passe`) — l'exemple de la 476.3 mot pour mot. `Albus Ferros` :… |
| 390.2 | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 135 | « *the next time it takes damage this turn* » (`quantifier: first`, 390.2), qui… |
| 431.1.c | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 141 | et du tué (`PoolSelection::$mightBound`, 427 / 431.1.c / 711 / 356.1.b.1).… |
| 476.3 | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 154 | Keyword, que Fiora n'a pas — la règle est **476.3**, dont l'exemple est `Fiora,… |
| 390.2 | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 156 | règle est **383.3.a / 383.3.b** (et **204.3.a** pour la forme) ; **389** est un… |
| 204.3.b | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 158 | (les tags) et **187.1** ; **444** (Bullet Time) ramené à **444.1 / 444.2**,… |
| 204.3.b | historique | `docs/tasks/task-158-albus-ferros-fiora-relentless-storm-baited-hook-viktor-super-mega-death-rocket-monastery-bullet-time-et-noxian-guillotine.md` | 175 | to [Add] that much Energy* », l'autre exemple de la 204.3.b) entre avec la… |
| 477.2 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 27 | ## 1. Trifarian War Camp et Windswept Hillock — une passive de battlefield sur… |
| 477.2 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 32 | recalcule à chaque lecture (`LayersResolver`, couche 477.1 pour la Might, 477.2… |
| 466.7.c | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 67 | ## 5. Fortified Position — « *It gains [Shield 2] this combat* » (466.7.c,… |
| 466.7.c | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 71 | effects expire simultaneously* » à la fin du combat (466.7.c). `DelayedWindow`… |
| 477.3 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 137 | arithmétique (477.3), `[Ganking]` à la couche Ability (477.2). `Aspirant's… |
| 477.2 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 137 | arithmétique (477.3), `[Ganking]` à la couche Ability (477.2). `Aspirant's… |
| 431.3.c.1 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 139 | (472 / 194.2, `Cleanup::victoryScore()`), le Final Point (471.1.b), la… |
| 469.1 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 140 | « *near victory* » (469.1) et la projection. `Bandle Tree` :… |
| 103.2.a.3 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 148 | `#chosen-champion`, `TargetState::ChosenChampion`, 103.2.a.3), et le « *you… |
| 466.7.c | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 151 | (466.7.c) ; le Shield accordé se somme (814.2). Schéma **1.66**, [ADR… |
| 477.3 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 163 | couche Trait — un accord de Might est la couche Arithmetic, **477.3** ;… |
| 466.7.c | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 167 | autres (199.1, 190.6, 194.2-194.3.a, 195, 383.4.f, 466.7.c, 814.1.c, 814.2,… |
| 103.2.a.2 | historique | `docs/tasks/task-159-les-neuf-battlefields-dogn.md` | 172 | 103.2.a.2), et le lieu d'un choix passé ne l'est pas non plus. |
| 428.1.a | historique | `docs/tasks/task-16-cibler-355-8.md` | 101 | **Il n'est pas écrit deux fois**, ce qui était l'autre condition. La 428.1.a… |
| 428.1.a.2 | historique | `docs/tasks/task-16-cibler-355-8.md` | 102 | causes et un seul geste : le Passif (428.1.a.2, une unité à Lethal Damage que… |
| 428.1.a.1 | historique | `docs/tasks/task-16-cibler-355-8.md` | 103 | l'Actif (428.1.a.1, une Kill Instruction d'un texte de carte).… |
| 428.1.a.1.b | historique | `docs/tasks/task-16-cibler-355-8.md` | 105 | qu'on perd sans s'en apercevoir — l'annonce de la 428.1.a.1.b, sans laquelle un… |
| 428.1.a | historique | `docs/tasks/task-16-cibler-355-8.md` | 319 | porte l'unique implémentation des deux causes de la 428.1.a — le Passif… |
| 428.1.a.2 | historique | `docs/tasks/task-16-cibler-355-8.md` | 319 | porte l'unique implémentation des deux causes de la 428.1.a — le Passif… |
| 428.1.a.1 | historique | `docs/tasks/task-16-cibler-355-8.md` | 320 | unité à Lethal Damage que le ménage emporte) et l'Actif (428.1.a.1, une Kill… |
| 428.1.a.1.b | historique | `docs/tasks/task-16-cibler-355-8.md` | 322 | la moitié qu'on perd sans s'en apercevoir : l'annonce de la 428.1.a.1.b, sans… |
| 464.2.c.1 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 21 | ## 1. Nine-Tailed Fox — « *When an enemy unit attacks a battlefield you… |
| 464.2.c.3 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 21 | ## 1. Nine-Tailed Fox — « *When an enemy unit attacks a battlefield you… |
| 464.2.c.3 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 27 | (464.2.c.3). L'effet « -1 Might this turn, to a minimum of 1 » est écrit… |
| 464.2.c | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 73 | Attacker, 464.2.c) ; |
| 464.2.c.3 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 108 | contrôleur de la source au moment de la désignation Attacker (190.2.b,… |
| 444.2.c | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 118 | `RiftboundReplacementChoice` : `replace:accept` / `replace:decline`, les taps… |
| 464.2.c.1 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 129 | **464.2.c.1** restent justes mais la lecture se fait à la **464.2.c.3**. Pour… |
| 464.2.c.3 | historique | `docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md` | 129 | **464.2.c.1** restent justes mais la lecture se fait à la **464.2.c.3**. Pour… |
| 419.3.c | historique | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md` | 46 | la 88 « bannir puis rejouer »). 419.3.c : rien d'éligible → rien. Le refus… |
| 390.4 | historique | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md` | 97 | RETARDÉE du tour posée au siège du contrôleur… |
| 419.3.c | historique | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md` | 124 | 419.3.c) ; les termes de la 419.3.b se REDÉRIVENT de la frame qui attend le sort |
| 419.3.b | historique | `docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md` | 124 | 419.3.c) ; les termes de la 419.3.b se REDÉRIVENT de la frame qui attend le sort |
| 387.1 | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 36 | ## 2. Twisted Fate — « *Do one of the following based on its domain* » (387,… |
| 387.1.b | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 36 | ## 2. Twisted Fate — « *Do one of the following based on its domain* » (387,… |
| 387.2 | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 36 | ## 2. Twisted Fate — « *Do one of the following based on its domain* » (387,… |
| 387.1.b | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 39 | 387.1.b : « *Do one of the following* » et l'effet dit **lequel** ; 388.1 :… |
| 416.5 | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 100 | propriétaire (416.5, `#le-reste-ensemble`). **Générique** : `Cataclysmic Duel`… |
| 387.1.b | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 102 | - **T2** — `Twisted Fate, Gambler` : un **Reflexive Trigger** (387, 387.1.b,… |
| 419.4.a | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 114 | siège qui l'a JOUÉ reste celui du `card_played` de sa résolution (`playedBy`,… |
| 416.5.a | historique | `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md` | 137 | 4. **Plusieurs runes recyclées ensemble rentrent dans l'ordre de la Base** : la… |
| 103.1.b.4 | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 25 | ## La règle (135.2.e.6, 135.2.e.6.c, 163, 166.2, 357.2, 103.1.b.4) |
| 103.1.b.4 | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 29 | ses domaines. 103.1.b.4 : une carte à plusieurs domaines n'est permise que dans… |
| 103.1.b | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 43 | - `Service/DeckBuild/RiftboundDomainIdentity.php` (103.1.b) ; les vues d'offre |
| 805.1.a.1 | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 75 | (`BaseCostWaiver`), `[Accelerate]` (805.1.a.1, l'exemple `Tibbers` que la règle… |
| 444.2.c | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 95 | la **444.2.c** — c'est en activant une rune que le siège choisit son domaine.… |
| 416.5.a | historique | `docs/tasks/task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md` | 140 | sous-ensemble de `Fox-Fire`), 752.1 (le mode refait par `Mystic Reversal`),… |
| 477.3.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 30 | ## 1. Against the Odds — « *Give a friendly unit at a battlefield +2 [M] this… |
| 477.3.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 35 | `atLocationOfStep`), pas celui de la source — un sort n'a pas de lieu. 477.3.b… |
| 434.1.f | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 39 | ## 2. Angle Shot — « *Choose a unit and an Equipment with the same controller.… |
| 434.3 | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 39 | ## 2. Angle Shot — « *Choose a unit and an Equipment with the same controller.… |
| 419.4.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 51 | ## 3. Battering Ram — « *I cost [1] less for each card you've played this turn,… |
| 419.4.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 54 | du tour** (`TurnLedger`, la 75). 419.4.b : une capacité NON déclenchée qui… |
| 419.3.c | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 94 | à la source (le handler du n°2). 419.3.c : rien d'éligible, rien. La main est… |
| 417.6.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 108 | ## 9. Lucian, Gunslinger — « *When I attack, deal damage equal to my [Assault]… |
| 477.3.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 165 | l'exécution) ; le nombre est retenu à l'application (477.3.b). La liaison que… |
| 419.4.b | historique | `docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md` | 171 | paramètre (`CostModifierShape` `#compter-des-faits` : `card_played` →… |
| 414.1.b | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 39 | ## 2. Royal Entourage — « *When you play me, ready or exhaust a legend* »… |
| 414.1.c | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 44 | `ready` / `exhaust` s'y appliquer (414.1 : un Game Object non-sort sur le… |
| 434.3 | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 70 | ## 6. Aphelios, Exalted — « *When you attach an Equipment to me, choose one… |
| 426.1.b.1 | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 70 | ## 6. Aphelios, Exalted — « *When you attach an Equipment to me, choose one… |
| 434.1.f | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 79 | ## 7. Azir, Ascendant — « *[C]: [Action] — Choose a unit you control. Move me… |
| 469.2 | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 93 | ## 9. Needlessly Large Yordle — « *I cost [2][C] less for each point you scored… |
| 469.2 | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 96 | (469.2) ce tour. La remise porte sur l'Énergie **et** la Power (356.6 : ni… |
| 477.1.b | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 99 | ## 10. Svellsongur — « *As this is attached to a unit, copy that unit's text to… |
| 477.2.c | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 99 | ## 10. Svellsongur — « *As this is attached to a unit, copy that unit's text to… |
| 477.2.c | historique | `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md` | 103 | 477.2.c) : l'unité a donc ses capacités **deux fois**. **⚖️ n°2** — **A**,… |
| 466.5 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 33 | contrôle du battlefield s'établit quand même (466.5) et les Conquer / Hold… |
| 477.3 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 46 | ## 3. Frostcoat Cub — « *You may pay [G] as an additional cost to play me. When… |
| 477.3.d | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 52 | ## 4. Gearhead — « *Each Equipment attached to me gives double its base Might… |
| 477.3.d | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 55 | Might bonus » : la valeur imprimée (137.1), pas une valeur déjà modifiée.… |
| 390.4 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 78 | ## 7. Temporal Portal — « *[A], [E]: Give the next spell you play this turn… |
| 390.4 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 80 | Une **Delayed Passive** (390.4, l'exemple de Ravenborn Tome en 391) : le… |
| 390.4 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 104 | ## 10. Jayce, Man of Progress — « *When you play me, you may kill a friendly… |
| 390.4 | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 109 | ainsi, avant la fin du tour (390.4). `BaseCostWaiver` et `GrantedPermission`… |
| 477.3.d | historique | `docs/tasks/task-166-tianna-crownguard-bubble-bot-frostcoat-cub-et-les-sept-suivantes-de-sfd.md` | 154 | `#le-facteur`, sur le seul terme des Might Bonus (137.1, 477.3.d). |
| 427.3.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 36 | ## 2. The Zero Drive — « *[3][G], Banish this: Play all units banished with… |
| 427.3.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 41 | 427.3 : les cartes bannies **par ce même objet** (427.3.a : pas par un autre… |
| 417.6.b.3 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 54 | ## 4. Strike Down — « *Choose an equipped friendly unit. It deals damage equal… |
| 417.6.b.3 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 58 | l'**unité** (417.6.b.3), pas le sort — `DamageSource` le porte (Challenge).… |
| 477.1.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 62 | ## 5. Akshan, Mischievous — « *When you play me, if you paid the additional… |
| 390.5.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 62 | ## 5. Akshan, Mischievous — « *When you play me, if you paid the additional… |
| 390.5.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 66 | Un **changement de contrôle** borné par la présence de la source sur le Board… |
| 477.1.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 67 | Linked Ability ; 477.1.a : le Contrôleur est un trait de la couche 1, écrite… |
| 477.2.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 72 | ## 6. Kato the Arm — « *When I move to a battlefield, give a friendly unit my… |
| 477.3.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 72 | ## 6. Kato the Arm — « *When I move to a battlefield, give a friendly unit my… |
| 477.1.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 74 | La grammaire lit `become_copy_of` : c'est faux, ce n'est **pas** une copie… |
| 477.2.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 75 | effets : un octroi des **mots-clefs** de la source (couche 2, 477.2.a), et un… |
| 477.3.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 76 | égal à la Might courante de la source (couche 3, mémorisé à l'application,… |
| 204.3.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 81 | ## 7. Ancient Henge — « *[E]: [Reaction] — Pay any amount of Energy to [Add]… |
| 204.3.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 83 | L'exemple même de la 204.3.b : un coût **dans l'instruction**, payé à la… |
| 465.2.c.3 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 96 | ## 9. Sivir, Ambitious — « *When I conquer after an attack, if you assigned 5… |
| 465.2.c.4 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 96 | ## 9. Sivir, Ambitious — « *When I conquer after an attack, if you assigned 5… |
| 465.2.c.4 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 101 | (465.2.c.4 — on ne peut dépasser le létal que s'il ne reste aucune unité à qui… |
| 424.2.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 106 | ## 10. Called Shot — « *Look at the top 2 cards of your Main Deck. Draw one and… |
| 424.2.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 109 | « Look » n'est pas « Reveal » (424.2.b par analogie : l'information reste… |
| 413.1 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 155 | une pioche de la carte désignée (`#piocher-dans-un-lot`, 413.1). |
| 417.6.b.3 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 157 | (`TargetRequirement::$equipped`, 818.3), l'unité frappe de sa Might (417.6.b.3,… |
| 477.1.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 159 | `grant_keywords_of` remplace `become_copy_of`/`keywords_only` (477.1.b contre… |
| 477.2.a | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 159 | `grant_keywords_of` remplace `become_copy_of`/`keywords_only` (477.1.b contre… |
| 471.1.a.1 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 172 | (`PassivePermission::ScorePoints`, 166) ne l'interdit pas et la 471.1.a.1… |
| 390.5.b | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 183 | borné par la présence de la source (390.5.b, un champ d'état), et la grammaire… |
| 465.2.c.4 | historique | `docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md` | 185 | 5. **`Sivir, Ambitious` ×2 garde `optional:deal_damage`** — ⚖️ n°3 tranché en… |
| 447.2 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 28 | ## 1. Temptation — « *Move an enemy unit to a location where there's a unit… |
| 477.2.a | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 35 | ## 2. Ancient Warmonger — « *I have [Assault] equal to the number of enemy… |
| 477.3.b | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 38 | source), recalculé à chaque lecture — c'est une passive (364.2), donc **pas**… |
| 447.1 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Harpoon Squad — « *When I move from a battlefield, give me +2 [M] this… |
| 456.1 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Harpoon Squad — « *When I move from a battlefield, give me +2 [M] this… |
| 447.1 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 52 | Un déclencheur sur l'**Origine** d'un Move (447.1) : quitter un battlefield,… |
| 456.1 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 53 | un autre battlefield. Un Recall ne déclenche pas (456.1). L'émetteur `moved`… |
| 390.3.a | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 56 | ## 5. Fizz, Trickster — « *When you play me, you may play a spell from your… |
| 390.3.a | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 58 | La forme de Kai'Sa (161) avec une borne **fixe** : attendue écrite. 390.3.a : «… |
| 433.1.c | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 77 | ## 8. Switcheroo — « *Swap the Might of two units at the same battlefield this… |
| 477.3 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 77 | ## 8. Switcheroo — « *Swap the Might of two units at the same battlefield this… |
| 477.3.b | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 81 | (477.3.b) — **aucun schéma** : `ActiveEffect::$amount` porte déjà un montant.… |
| 439.2.c | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 91 | ## 10. Guards! — « *Play a 2 [M] Sand Soldier unit token. You may pay [Y] to… |
| 204.3.b | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 91 | ## 10. Guards! — « *Play a 2 [M] Sand Soldier unit token. You may pay [Y] to… |
| 204.3.b | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 93 | Un jeton créé par le sort, puis un coût dans l'instruction (204.3.b, payé à la… |
| 390.3.a | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 136 | sur l'item qui résout — `PlayCard` `#note-le-jeu`, `RiftboundEffectCompiler`… |
| 447.1 | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 145 | (`#depuis-un-battlefield`, 447.1). `Ancient Warmonger` : le X d'`[Assault]` est… |
| 390.3.a | historique | `docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md` | 166 | sortie du sort, qui va au Trash (359.3.d) puis en est recyclé — le même état… |
| 204.3.b | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 34 | ## 2. Deathgrip — « *Kill a friendly unit to give +[M] equal to its Might to… |
| 477.3.b | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 34 | ## 2. Deathgrip — « *Kill a friendly unit to give +[M] equal to its Might to… |
| 390.2 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 42 | ## 3. Rally the Troops — « *When a friendly unit is played this turn, buff it.… |
| 419.4.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 42 | ## 3. Rally the Troops — « *When a friendly unit is played this turn, buff it.… |
| 390.2 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 44 | Un **Delayed Trigger** (390.2) créé par le sort, actif jusqu'à la fin du tour,… |
| 419.4.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 46 | pas la source (`determiner:self`, mauvaise lecture). 419.4.a : déclenché quand… |
| 465.2.c.6 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 54 | ## 5. Soraka, Wanderer — « *I must be assigned combat damage last. — If another… |
| 465.2.c.7 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 54 | ## 5. Soraka, Wanderer — « *I must be assigned combat damage last. — If another… |
| 465.2.c.6 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 56 | Deux capacités. La première est une contrainte d'assignation (465.2.c.6) :… |
| 477.3.b | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 78 | ## 8. Danger Zone — « *Give your Mechs +1 [M] this turn* » (355.10.d, 477.3.b,… |
| 390.4 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 84 | ## 9. Relentless Pursuit — « *Move a friendly unit. You may attach an Equipment… |
| 477.2.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 84 | ## 9. Relentless Pursuit — « *Move a friendly unit. You may attach an Equipment… |
| 477.2.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 89 | (477.2.a, couche 2). `BorrowedAbilitiesShape` / `ContinuousGrant` portent des… |
| 390.2 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 150 | nu d'un déclencheur retardé (`{role: event_param}` sans `eventParam`) est… |
| 477.1.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 154 | borné par la présence d'Akshan sur le Board (`#tant-que-la-source`, 477.1.a,… |
| 390.5.b | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 154 | borné par la présence d'Akshan sur le Board (`#tant-que-la-source`, 477.1.a,… |
| 477.2.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 162 | la capacité déclenchée accordée pour le tour (`#accordee`, 477.2.a) — un effet… |
| 390.4 | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 171 | 1. **Numéros** : relus au `grep -nE "^NNN\."`. La **390.4** citée pour… |
| 477.2.a | historique | `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md` | 172 | Ability ; « *This turn, that unit has "…"* » est un effet de la couche Ability… |
| 434.1.f | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 42 | ## 3. Grandmaster at Arms — « *[1], [E]: Attach a detached Equipment you… |
| 434.1.g | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 42 | ## 3. Grandmaster at Arms — « *[1], [E]: Attach a detached Equipment you… |
| 434.3 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 42 | ## 3. Grandmaster at Arms — « *[1], [E]: Attach a detached Equipment you… |
| 434.1.f | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 45 | l'une, attaché pour l'autre (718.1). Deux cibles (l'Equipment, l'unité).… |
| 434.1.g | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 46 | Equipment attaché le détache de son Top-Most courant ; 434.1.g : l'attacher à… |
| 437.1.b.1.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Counter Strike — « *Choose a unit. The next time that unit would be dealt… |
| 437.7 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Counter Strike — « *Choose a unit. The next time that unit would be dealt… |
| 390.3 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Counter Strike — « *Choose a unit. The next time that unit would be dealt… |
| 465.2.c.5 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 50 | ## 4. Counter Strike — « *Choose a unit. The next time that unit would be dealt… |
| 437.1.b.1.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 52 | Un **Prevent** (437) de valeur « All » (437.1.b.1.b) sur le prochain dégât,… |
| 437.7 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 53 | Delayed Replacement (437.7, 390.3) attachée à l'unité ciblée. 437.4 : un dégât… |
| 390.3 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 53 | Delayed Replacement (437.7, 390.3) attachée à l'unité ciblée. 437.4 : un dégât… |
| 417.1.e.1 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 54 | n'est pas considéré comme infligé (417.1.e.1 : les « when I take damage » ne… |
| 465.2.c.5 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 54 | n'est pas considéré comme infligé (417.1.e.1 : les « when I take damage » ne… |
| 437.5.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 55 | et 437.5.b : à l'assignation de Combat, aucune quantité n'est létale pour cette… |
| 419.4.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 70 | ## 6. Emperor of the Sands — « *Your Sand Soldiers have [Weaponmaster]. — [1],… |
| 419.4.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 75 | restriction d'usage est une condition sur le registre du tour (419.4.b :… |
| 439.2.c | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 78 | ## 7. Arise! — « *Play a 2 [M] Sand Soldier unit token for each Equipment you… |
| 477.3.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 101 | ## 10. Riposte — « *Choose a friendly unit and a spell. Counter that spell and… |
| 434.4 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 144 | écoute OU est une passive appliquée sous attachement (`EffectTextPassive`… |
| 434.3 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 148 | décrits (434.3), le Top-Most désigné à un rang propre, l'Equipment par son état… |
| 434.1.f | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 149 | / `Detached`, 718.1 ; 434.1.f par `Attach`). |
| 419.4.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 151 | registre du tour (`ActivationRestriction::TurnHistory`, 377.2.b ; une carte… |
| 483.2.a | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 154 | (`#n-des-tokens-crees`, 359.3.e.14). `Chem-Baroness` : « *you or an ally* » se… |
| 437.7 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 162 | — 437.7, 437.1.b.2, 437.4, 437.5.b), Prevent Value entière ou All. `The Zero… |
| 437.1.b.2 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 162 | — 437.7, 437.1.b.2, 437.4, 437.5.b), Prevent Value entière ou All. `The Zero… |
| 437.5.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 162 | — 437.7, 437.1.b.2, 437.4, 437.5.b), Prevent Value entière ou All. `The Zero… |
| 427.3.a | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 163 | provenance d'un bannissement (`CardInstance` `#banni-par`, 427.3, 427.3.a, 395,… |
| 465.2.c.4 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 166 | Ambitious` (⚖️ n°3 de la 167 en A) : « *that much* » est l'excédent noté au… |
| 483.2.a | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 177 | contenu d'un deck) : la règle est la **483.2.a** (« *if a player is alone or on… |
| 419.4.b | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 180 | écrit cite la **377.2.b** et la **419.4.b** ; l'existant est **nommé et non… |
| 439.2.b.1 | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 197 | 7. **`Arise!`** : une seule case pour les N tokens (la 439.2.b.1 en pose une… |
| 434.1.g | historique | `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md` | 200 | aucun. **Le CPU rejoue un `[Equip]` sans effet** (434.1.g, l'Equipment déjà sur… |
| 477.2.a | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 35 | ## 1. Forge of the Fluft — « *While you control this battlefield, friendly… |
| 477.2.a | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 37 | Un octroi de **capacité activée** au Legend du contrôleur (477.2.a, couche 2).… |
| 466.5 | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 45 | joueur compte ses propres tours. Le contrôle s'établit quand même (466.5) ;… |
| 419.4.b | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 58 | ## 4. Ornn's Forge — « *While you control this battlefield, the first friendly… |
| 419.4.b | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 61 | registre du tour (la 75, `ordinal`), lu au calcul du Total Cost. 419.4.b : «… |
| 471.2.a | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 64 | ## 5. Seat of Power — « *When you conquer here, draw 1 for each other… |
| 419.4.b | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 131 | finalisé du tour (419.4.b, 185.1, `CostModifier::$firstEachTurn` /… |
| 483.2.a | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 132 | Power` : `PlayerStat::OtherBattlefieldsControlled` (190.2) — « *or allies* »… |
| 477.2.a | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 137 | (477.2.a, 174.8) — `GrantedActivationShape`, offerte au Legend du contrôleur et… |
| 204.3.b | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 143 | adversaire. `Ancient Henge` : le geste `add:amount:{X}:{instance}` (204.3.b,… |
| 466.5 | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 155 | 3. **Numéros** : relus au `grep -nE "^NNN\."`, tous justes à la relecture — la… |
| 466.5.d | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 156 | la 466.5.d en fait un Conquer), la **470** (scoré une fois par lieu et par… |
| 477.2.c | historique | `docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md` | 199 | \| `Svellsongur` \| 59 \| `unsupported_ability` `copy_text:effect_text` \| Le… |
| 204.3.b | historique | `docs/tasks/task-172-le-panneau-des-reponses.md` | 72 | \| `amount` \| `rescost:amount:{X}:{source}` \| « pay any amount » \| 204.3.b… |
| 204.3.b | historique | `docs/tasks/task-172-le-panneau-des-reponses.md` | 185 | \| `amount` / `decline` \| `rescost:amount:{X}:{source}` /… |
| 422.5 | historique | `docs/tasks/task-173-designer-partout.md` | 51 | - **combien il en reste** : `remaining` est servi et décroît d'une question à… |
| 422.1.a | historique | `docs/tasks/task-173-designer-partout.md` | 120 | \| une unité ou un gear du Board, sous `choice` \| `choice` (422.1.a) \|… |
| 422.1.a | historique | `docs/tasks/task-173-designer-partout.md` | 123 | \| une carte du Trash \| `choice` (422.1.a) ; `target` (355.8, `location:… |
| 422.1.a | historique | `docs/tasks/task-173-designer-partout.md` | 124 | \| le dessus d'un deck, un lot regardé ou révélé \| `choice` (422.1.a), servi… |
| 422.1.a | historique | `docs/tasks/task-173-designer-partout.md` | 125 | \| la main sous `choice` hors défausse \| `choice` (422.1.a) \| idem \|… |
| 422.1.a | historique | `docs/tasks/task-173-designer-partout.md` | 131 | 1. **`awaiting.rule` vaut `422.1.a` sous TOUT `choice` à candidates** — kill… |
| 416.6 | historique | `docs/tasks/task-173-designer-partout.md` | 132 | (411.1), recyclage (416.6), lot (436.1) : c'est la règle du GENRE… |
| 477.2 | historique | `docs/tasks/task-174-la-facedown-zone-et-la-capacite-empruntee.md` | 42 | ## 2. La capacité empruntée (477.2) |
| 477.2 | historique | `docs/tasks/task-174-la-facedown-zone-et-la-capacite-empruntee.md` | 119 | \| activer une capacité empruntée \| 477.2 \| — \| « Activer — capacité de … »… |
| 416.5 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 56 | ## 4. L'ordre des runes recyclées (416.5, 416.5.a) |
| 416.5.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 56 | ## 4. L'ordre des runes recyclées (416.5, 416.5.a) |
| 416.5 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 58 | 416.5 : deux cartes ou plus recyclées **au Main Deck** en même temps y entrent… |
| 416.5.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 60 | 416.5.a : au **Rune Deck**, l'ordre est **au choix du propriétaire**. C'est une… |
| 419.3.b | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 66 | ## 5. Jouer un sort d'un lot (419.3, 419.3.b, 424.4.a, 356.1.b.1) |
| 424.4.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 66 | ## 5. Jouer un sort d'un lot (419.3, 419.3.b, 424.4.a, 356.1.b.1) |
| 416.5.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 120 | \| 4 \| 416.5.a — l'ordre des runes recyclées \| T1 : `stage` `rune_order`,… |
| 416.5 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 129 | sous son Rune Deck ; d'un seul domaine, aucune question (⚖️ n°2, A —… |
| 416.6 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 182 | 7. **416.6 (`Dr. Mundo, Expert`, « *recycle 3 from your trash* »)** recycle… |
| 416.5 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 183 | désigné, et non en un acte aléatoire (416.5) : les cartes quittent le Trash au… |
| 416.5 | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 244 | - **416.5 — `Forge of the Future`** (« *Recycle up to 4 cards from trashes* »,… |
| 416.5.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 259 | \| 416.5.a, l'ordre des runes \| `awaiting.kind = choice`, `detail.candidates`… |
| 416.5.a | historique | `docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md` | 282 | remplace « un sort du lot n'est jamais offert » ; `#chaque-siege-garde` :… |
| 422.1.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 126 | (436.1, `keep` compris), le choix de carte (422.1.a, 416.5.a, 419.3), la cible… |
| 416.5.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 126 | (436.1, `keep` compris), le choix de carte (422.1.a, 416.5.a, 419.3), la cible… |
| 422.1.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 189 | \| choix de carte (422.1.a, 416.5.a l'ordre des runes, 419.3 un sort d'un lot)… |
| 416.5.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 189 | \| choix de carte (422.1.a, 416.5.a l'ordre des runes, 419.3 un sort d'un lot)… |
| 422.1.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 279 | \| choix de carte (422.1.a, 416.5.a, 419.3) \| 793 / 0 \| 859 / **94** \| |
| 416.5.a | historique | `docs/tasks/task-176-un-cpu-qui-joue-tout.md` | 279 | \| choix de carte (422.1.a, 416.5.a, 419.3) \| 793 / 0 \| 859 / **94** \| |
| 477.3 | historique | `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md` | 21 | \| renforcée \| `might` seule \| `data-might` \| 477.3, 807.1.d.1 \| |
| 426.1.b.2 | historique | `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md` | 180 | \| compteur \| `buffed` booléen à la garnison — **pas à la Base**, **pas le… |
| 419.3.b | historique | `docs/tasks/task-178-les-retours-du-test-en-live.md` | 74 | 3. **« *pay [Fury] to play me* » : le coût de base EST le prix du Play**… |
| 422.1.a | historique | `docs/tasks/task-178-les-retours-du-test-en-live.md` | 448 | \| 483 \| `choice:0:p1:ogn-024-298:1` — la défausse désigne `Void Seeker`… |
| 444.2.c | historique | `docs/tasks/task-178-les-retours-du-test-en-live.md` | 466 | standard se paient à l'étape 4), 422.1 (la défausse part de la main), 444 /… |
| 422.1.a | historique | `docs/tasks/task-178-les-retours-du-test-en-live.md` | 483 | \| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Jinx Champion… |
| 439.2.b.1 | historique | `docs/tasks/task-178-les-retours-du-test-en-live.md` | 538 | 439.2.b.1 n'a plus qu'une case à offrir au jeton. Shadow Assassin et Morgana,… |
| 438.7.b | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 36 | ## 1. Brush — « *Bird, Cat, Dog, Poro, and Ivern units here have +1 [M]. — When… |
| 438.7.c | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 36 | ## 1. Brush — « *Bird, Cat, Dog, Poro, and Ivern units here have +1 [M]. — When… |
| 438.7.b | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 42 | à sa place en héritant des effets et statuts courants (438.7.b) ; rien en… |
| 438.7.c | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 43 | (438.7.c). |
| 477.3.b | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 76 | (`DerivedAmount::ofBoundStat()`, 121), snapshotté à l'application (477.3.b, la… |
| 483.2.a | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 86 | ## 6. Right of Conquest — « *Draw 1, then draw 1 for each battlefield you or… |
| 390.3.a | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 112 | à établir par le texte et la règle des sorts joués par un effet, 390.3.a). |
| 438.7.b | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 178 | (438.7.b), rien à échanger ne fait rien (438.7.c), un jeton remplacé cesse… |
| 438.7.c | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 178 | (438.7.b), rien à échanger ne fait rien (438.7.c), un jeton remplacé cesse… |
| 390.3.a | historique | `docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md` | 206 | Damage* »), la substance est 713-715 ; la 390.3.a parle des « *then… |
| 469.2 | historique | `docs/tasks/task-18-emetteurs-evenements-combat.md` | 19 | (353) et `ScoreHolds` (469.2) : `EmittedEvent` + la file transitoire de… |
| 423.1.a.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 67 | ## 3. Skyward Strike — « *Move an enemy unit. [Level 6][>] [Stun] an enemy… |
| 390.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 113 | ## 9. Iascylla — « *When I hold, at the start of your next Main Phase, you may… |
| 390.2 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 113 | ## 9. Iascylla — « *When I hold, at the start of your next Main Phase, you may… |
| 390.2 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 115 | Un Hold Effect (383.4.d) qui pose un **Delayed Trigger** (390.2) : au début de… |
| 390.5.c | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 117 | celui où Iascylla a tenu, noté quand l'effet est posé ; relire 390.5.c pour ce… |
| 416.5 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 126 | ## 10. Ivern, Nurturer — « *When you play me or when I hold, look at the top 3… |
| 387.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 126 | ## 10. Ivern, Nurturer — « *When you play me or when I hold, look at the top 3… |
| 387.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 130 | rien de plus), et « *do this:* » est un **Reflexive Trigger** (387.1) : une… |
| 416.5 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 133 | (426.1.c). Le reste recyclé à plusieurs va sous le deck dans un ordre aléatoire… |
| 390.5.c | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 204 | (`#sans-source`). Il faudrait en plus noter « *this battlefield* » à… |
| 387.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 210 | `pool_selection_1`), et elle n'écrit pas le « *do this:* » (387.1) — le Buff… |
| 387.1 | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 213 | la carte choisie, le Reflexive Trigger 387.1 / 388.1) et une seconde forme de… |
| 447.2.a | historique | `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md` | 226 | est 446-448 (une destination de Move imposé n'y est bornée que par la… |
| 477.1.b | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 13 | 187.6), et deux font d'une Reflection une **copie** (477.1.b). |
| 424.3.a | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 32 | ## 1. Scuttle Crab — « *(Units with 0 [M] can conquer and hold.) When you play… |
| 483.2.a | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 46 | suffit à la satisfaire (un seul adversaire, 483.2.a) : la nommer comme… |
| 416.5 | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 57 | ## 4. Fate Weaver — « *When you play me, look at the top 4 cards of your Main… |
| 387.1.b | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 85 | ## 8. Hwei, Brooding Painter — « *When I move, draw 1, then discard 1. Then, do… |
| 387.1.b | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 87 | Un **branchement par type** sur la carte défaussée : la 387.1.b (« *Do the… |
| 477.1.b | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 92 | ## 9. Keeper of Masks — « *[Hidden]. [Temporary]. When you play me, play two… |
| 477.1.b | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 95 | (477.1.b, couche 1) : une Reflection qui devient une copie prend le nom, les… |
| 483.2.a | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 185 | toutes les Facedown Zones. En Duel l'adversaire choisi est le seul (483.2.a) ;… |
| 477.1.b.1.a | historique | `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md` | 187 | 3. **La Might ne se copie pas** : le cadrage disait que la copie prend « *la… |
| 811.1.d.2.a | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 28 | ## 1. Smoke and Mirrors — « *[Hidden]. [Action]. Choose a unit you control and… |
| 811.1.d.2.a | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 34 | d'un mot-clef sur l'une des deux. La 811.1.d.2.a cite cette carte : jouée… |
| 477.1.b | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 43 | additionnelle » est un **second jeton de la même définition**, pas une copie au… |
| 390.2 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 45 | ## 3. Gutter Palace — « *At the start of your Beginning Phase, if you have… |
| 477.2.a | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 66 | une capacité déclenchée à une population (477.2.a, « *removing rules text* »),… |
| 416.5 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 78 | ## 7. Disposal Order — « *[Reaction]. Choose one — Choose up to 3 cards from… |
| 416.5 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 81 | des cibles) ; « up to 3 » (355.13), recyclées par leur propriétaire (416.5,… |
| 477.2 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 111 | - `LayersResolver` (couche 2, 477.2), `KeywordsResolver` ; |
| 416.5 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 152 | recycle them* » redit les cartes du rang lié, toutes ensemble (416.5). |
| 390.2 | historique | `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md` | 190 | 6. **Les numéros relus** : 390.2 (cité pour `Gutter Palace`) nomme les Delayed… |
| 465.2.c.5 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 31 | ## 1. Elder Dragon — « *Any amount of your damage is enough to kill enemy… |
| 465.2.c.5 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 35 | (142.4 à la lecture, 323.5 au Cleanup, 465.2.c.5 à l'assignation de Combat —… |
| 423.1.a.1 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 54 | ## 4. Existential Dread — « *[Action]. [Repeat] [2]. [Stun] an attacking enemy… |
| 423.1.a.1 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 56 | Un « instead » sur l'**état** de la cible (déjà Stunned, 423.1.a.1 : un Stun… |
| 424.3.a | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 62 | ## 5. Insightful Investigator — « *When you play me, choose an opponent. They… |
| 424.3.a | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 76 | ## 7. Bone Skewer — « *[Hidden]. Choose a battlefield. An opponent reveals… |
| 390.5 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 81 | qui joue (`playedBy`, 162). « When they do » : un déclencheur lié à ce jeu… |
| 423.1.a.1 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 161 | entre deux instructions par l'état de la cible, lu AVANT l'instruction… |
| 465.2.c.5 | historique | `docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md` | 173 | de Combat (465.2.c.5 : 1 dégât suffit à assigner le létal) — et, derrière, son… |
| 477.2.a | historique | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md` | 50 | ## 3. Syndra, Transcendent — « *While I'm in a showdown, your spells have… |
| 464.2.c | historique | `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md` | 153 | with another unit* » s'écrit `is_attacker` sur la source ET une existence d'une… |
| 477.2.a | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 39 | ## 2. Shadow's Call — « *Choose a friendly unit without [Temporary]. Give it… |
| 424.3.a | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 66 | ## 6. Ashe, Focused — « *When you play me, choose an opponent. They reveal… |
| 390.5 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 66 | ## 6. Ashe, Focused — « *When you play me, choose an opponent. They reveal… |
| 390.5 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 70 | **déclencheur retardé lié** (390.5) sur le prochain Hold de cet adversaire… |
| 477.1.a | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 95 | ## 10. Ivern, Friend to All — « *As you play me, choose Bird, Cat, Dog, or… |
| 477.1.a | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 97 | Un **choix d'option au jeu** (148) dont l'effet est un **tag accordé à la… |
| 390.5 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 159 | liée « *When they hold, return it to their hand* » est INSCRITE par sa… |
| 464.2.c.2 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 180 | 3. **« *the defender* » est l'adversaire.** La grammaire écrit `source:… |
| 464.2.c.2 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 195 | `Stalking Wolf` ; la **356.4.c** (une remise par composante) et la **462 /… |
| 390.5.a | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 195 | `Stalking Wolf` ; la **356.4.c** (une remise par composante) et la **462 /… |
| 390.5.c.1 | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 196 | 390.5.c.1** pour `Ashe`. La 148 du cadrage d'`Ivern` est `Gear` : c'est le… |
| 419.3.c | historique | `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md` | 203 | (204.2.a / 419.3.c, `RiftboundLimitedSpellReader`), la garde que l'offre de la… |
| 419.4.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 31 | ## 1. Virtuoso — « *When you play a spell, if you spent [4] or more, you may… |
| 419.4.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 34 | (Jhin, 182), un Banish optionnel du sort **en résolution** (419.4.a : la… |
| 390.3.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 36 | la 390.3.a « then banish it »), et une condition sur **le compte des cartes… |
| 390.3.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 54 | carte étant ce sort même, déjà au Trash au moment où l'offre se fait (390.3.a).… |
| 387.1.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 65 | ## 5. Alpha Strike — « *Choose a friendly unit. It deals damage equal to its… |
| 387.1.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 70 | cette carte). Puis un Reflexive Trigger **N fois** (387.1.a : « do this » par… |
| 477.1.b | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 94 | ## 8. Deceiver — « *When you conquer or hold, you may discard 1 and exhaust me… |
| 477.1.b | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 101 | ## 9. Mirror Image — « *Choose a unit. Play a ready Reflection unit token to… |
| 419.4.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 148 | sort a RÉSOLU (419.4.a), donc « *you may banish it* » bannit depuis le Trash ;… |
| 387.1 | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 195 | 8. **« *For each unit this kills, do this* » n'est pas posé en Reflexive… |
| 419.4.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 198 | **413** (Draw) et non la 412 (« *Types of Actions* ») pour `Virtuoso` ; la… |
| 390.3.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 199 | `Virtuoso` part à la RÉSOLUTION du sort, donc la 390.3.a (« *then banish it* »)… |
| 387.1 | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 200 | **387.1 / 387.1.a** pour « *do this* ». 182, 42, 171, 148, 101, 179, 161, 170,… |
| 387.1.a | historique | `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md` | 200 | **387.1 / 387.1.a** pour « *do this* ». 182, 42, 171, 148, 101, 179, 161, 170,… |
| 419.4.a | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 40 | ## 1. Abandoned Hall — « *When a player plays a spell, they may give a unit… |
| 477.2.a | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 53 | ## 3. Black Flame Altar — « *Units here with [Temporary] have [Shield].* »… |
| 477.2.a | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 72 | ## 6. Gardens of Becoming — « *Units here have "[E]: Gain 1 XP."* » (477.2.a,… |
| 387.1 | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 340 | \| `Ivern, Nurturer` ×2 (51) \| `unsupported_node:… |
| 387.1 | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 340 | \| `Ivern, Nurturer` ×2 (51) \| `unsupported_node:… |
| 390.5.c | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 348 | \| `Iascylla` (50) \| `unsupported_node: delayed:applied:suspends:move` \| 180… |
| 465.2.c.5 | historique | `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md` | 364 | \| `Elder Dragon` ×2 (118) \| `unsupported_ability:… |
| 103.2.a.2 | historique | `docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md` | 319 | \| `superTypes` \| 5 Legends perdent `champion` \| **5** (`ogn-247`, `249`,… |
| 424.3.a | historique | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md` | 190 | \| `EffectExecutor::revealHand()` \| une main (424.3.a) \| hors périmètre — pas… |
| 421.4 | historique | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md` | 191 | \| `PlayCard` (421.4 au play), `ReturnToHand`, `Cleanup` \| une carte face… |
| 421.4 | historique | `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md` | 191 | \| `PlayCard` (421.4 au play), `ReturnToHand`, `Cleanup` \| une carte face… |
| 103.1.b.2 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 145 | Le second est par **domaine** et jamais en total : 103.1.b.2 fait de l'identité… |
| 416.5 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 214 | qui dit ce qui arrive aux écartées : **Recyclées au fond du deck** (117.3,… |
| 410.1 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 447 | un joueur (410.1), donc la passer finit le tour pour de bon — l'Ending Phase et… |
| 400.2 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 575 | 429.2.a, 400.2, 337.2) : c'est ce qui permet à ce geste d'exister avant que la… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 876 | \| \| le pool **ne couvre pas** → la carte reste Pending, **grisée** ; rien… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 877 | \| **4a. tape encore des runes** \| 444.2.c mot pour mot : « *Players may… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 877 | \| **4a. tape encore des runes** \| 444.2.c mot pour mot : « *Players may… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 917 | \| **5.1.2** — **livrée** \| **L'attente `pay` accepte les `add:*` du… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 932 | (444.2.c, 164.2), par les mêmes Commands qu'un humain, si bien que le Rune Pool… |
| 410.1 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 977 | `kind` = `discretionary` (410.1), `decided_by` = `most_runes_ready`,… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1103 | l'attente `pay` accepte désormais les quatre Commands de la 164.2 (444.2.c)… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1122 | exact de ce que le serveur offrait et faux de ce que la 444.2.c autorise.… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1129 | \| `RiftboundTurnActions` \| `forPayment()` (444.2.c) et `addActions()`,… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1135 | **Le `type` d'un tap vaut `pay` et non `discretionary`**, et la règle citée est… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1141 | la 444.2.c leur prêterait une règle. |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1186 | la 444.2.c aurait créé une seconde façon de jouer une carte. |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1208 | \| `GameSessionPaymentTapTest::…offers_both_the_taps_and_the_ranks` \| les huit… |
| 103.2.a.2 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1526 | ordre, et rien d'autre ne change dans la cascade — le Chosen Champion est une… |
| 103.2.a.3 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1576 | coup qu'un siège a joué son champion et non une copie de sa main (103.2.a.3 :… |
| 103.2.a.3 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 1635 | Champion » de la 103.2.a.3 (une copie au main deck compte aussi) — aucune règle… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 3217 | `RiftboundSessionProjection::legalActions()` et ses cinq branches (cibles… |
| 410.1 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 3218 | Reactions 338.1, Showdown 347, Main Phase 410.1) restent : elles nourrissent… |
| 410.1 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 3299 | \| `RiftboundSessionProjection::legalActions()` \| **son nom** —… |
| 464.2.d | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 3570 | **Focus est au siège humain** (`grantFocus($contester)`, 345 / 464.2.d). |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4299 | qui l'exécute — ce que la 422.1.a fait explicitement (« *The player who is… |
| 422.1.b | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4307 | le règlement qui le dit deux fois : la 422.1.b (« *executed **after**… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4318 | producteur et cite désormais la **422.1.a** au lieu de la 355.3 (dont les modes… |
| 422.5 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4319 | producteur). Le `detail` suit la forme de la 7a plus une clef que la 422.5… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4415 | 422.1.a. Le jour où une seconde instruction fera choisir, c'est le… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 4498 | Depuis la 7b, un item **Finalized** peut être en résolution **arrêtée** (419.3,… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5094 | > (2026-08-17, sous-tranche 5.1.2 de la task-19).** La 444.2.c le dit mot pour… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5128 | > avec sa règle propre — la 444.2.a autorise à renoncer, la 444.2.c à taper, et… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5171 | aucune carte exécutable du corpus n'en porte. Ce qui la produit est la 422.1.a,… |
| 422.5 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5196 | pas, et la 422.5 l'impose — « *Discard X* » pose X questions successives. |
| 410.1 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5389 | attende un joueur (410.1), donc la passer termine ce qui restait à décider. Il… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5428 | **La tranche 7b (2026-08-24) donne au plateau son TROISIÈME glissé** — la… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5434 | 2026-08-22) : les candidates sont une main (108.7), et la 422.1.a dit « *may… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5624 | (444.2.c, 164.2), donc elle répond en Main Phase et ses lignes portent `kind =… |
| 444.2.c | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5650 | et il achève son paiement par la 444.2.c, comme un humain depuis la 5.1.2. |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5718 | (422.1.a — le contrôleur d'une résolution désigne une carte de sa main à… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5724 | des objets du Board, et la 422.1.a le dit mot pour mot : « *may use **Private… |
| 422.5 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5729 | - **`remaining` est la quatrième clef que la 355.8 n'a pas**, et la 422.5… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5756 | s'est **arrêtée pour demander** (419.3, 422.1.a). Quatre choses, et un test… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5762 | pose pas » sont la même chose, à l'inverse du `detail` de la 422.1.a, qui se… |
| 422.5 | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5765 | *ce qu'il tient* ne l'est pas. `remaining` l'est au même titre — le « *Discard… |
| 422.1.a | historique | `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md` | 5866 | - [x] `choice` (**422.1.a**, la 383.3.b et la 355.3 — trois questions sous un… |
| 477.1.b | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 21 | ## La règle (136.2.b, 136.2.c, 136.2.d, 718.2, 718.3, 477.1.b, 477.2.c, 476,… |
| 477.2.c | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 21 | ## La règle (136.2.b, 136.2.c, 136.2.d, 718.2, 718.3, 477.1.b, 477.2.c, 476,… |
| 477.1.b | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 29 | - **Les couches** : une copie s'applique en couche 1 (477.1.b), l'ajout de… |
| 477.2.c | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 30 | 2 (477.2.c), et les couches se réappliquent jusqu'à stabilité (476). **Ce que… |
| 477.1.b | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 70 | - **A** : ce que les règles disent à la relecture (477.1.b, 477.2.c, 476),… |
| 477.2.c | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 70 | - **A** : ce que les règles disent à la relecture (477.1.b, 477.2.c, 476),… |
| 477.1.b.1.b | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 121 | est le texte IMPRIMÉ du porteur (477.1.b.1.b, « *By default, those are the… |
| 477.2.c | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 122 | couche 1, l'Effect Text d'un autre attaché n'est appendu qu'en couche 2… |
| 477.3 | historique | `docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md` | 188 | \| `LayersResolver` \| `friendlyGrants`, `empoweredGrants`, `levelGrants`,… |
| 387.1 | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 34 | ## 1. Les liaisons entre pas (groupe 3 de la 187) — 355.16, 357.2, 387.1,… |
| 387.1 | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 50 | - **Ivern, Nurturer** (424.1, 387.1, 388.1, 426.1.c) : la condition sur la… |
| 390.3.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 56 | - **Death from Below** (355.9.b, 359.3.f.4, 390.3.a, 366.1) : la Might notée… |
| 390.3.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 57 | this from your trash for [A]* » — le sort est encore sur la Chain quand l'offre… |
| 387.1 | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 122 | (CardAst 2.169), « *do this:* » est marqué `doThis` (387.1), et le corps… |
| 390.3.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 145 | et le sort est alors sur la Chain — il n'est placé au Trash qu'une fois exécuté… |
| 424.4.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 173 | unit from among them and draw it* » dans un seul pas (`amongRequirement`,… |
| 387.1 | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 176 | **357.2.a** ; la **355.10.c** ; la **414.4** ; la **387.1**, **387.2** et… |
| 387.2 | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 176 | **357.2.a** ; la **355.10.c** ; la **414.4** ; la **387.1**, **387.2** et… |
| 424.4.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 176 | **357.2.a** ; la **355.10.c** ; la **414.4** ; la **387.1**, **387.2** et… |
| 390.3.a | historique | `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md` | 179 | 357.2. La **390.3.a** ne dit pas où va un sort en fin de résolution (écart… |
| 390.5.c | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 27 | \| Iascylla \| 50 \| `delayed:applied:suspends:move` \| 180 \| **une task avec… |
| 811.1.d.2.a | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 46 | ## 2. La contrainte entre deux choix (355.5, 355.16, 811.1.d.2.a) |
| 811.1.d.2.a | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 52 | Jouée depuis la face cachée, la 811.1.d.2.a cite la carte : la première au lieu… |
| 390.5.c | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 62 | ## 4. Les arrêts en résolution (383.3.a.3, 392, 390.5.c) |
| 390.2 | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 69 | - **Iascylla** : une **capacité retardée** (390.2) qui s'arrête pour son « you… |
| 390.5.c | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 71 | « this battlefield » noté à l'inscription (390.5.c). **Une identité d'item pour… |
| 811.1.d.2.a | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 134 | seconde n'est pas bornée au Battlefield caché (`admitsALocationBound()`, la… |
| 390.5.c | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 167 | noter quand la retardée est générée. La **390.5.c** que le cadrage cite porte… |
| 390.5 | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 167 | noter quand la retardée est générée. La **390.5.c** que le cadrage cite porte… |
| 390.2 | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 168 | ce que cette carte n'est pas : c'est une Delayed Trigger (390.2). Coût inchangé… |
| 811.1.d.2.a | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 171 | **355.5**, la **355.10.e**, la **355.16** et la **411.1** ; la **811.1.d.2.a**… |
| 390.2 | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 172 | la **420.1** et la **816.3** ; la **355.1**, la **763** et la **763.1** ; la… |
| 811.1.d.2.a | historique | `docs/tasks/task-192-le-reliquat-d-unl-2-le-lieu-choisi-le-choix-et-les-arrets.md` | 314 | 811.1.d.2.a) ; `MOTEUR_INDEX.md` régénéré. |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 27 | \| Elder Dragon ×2 \| 118 \| `static:lethal_damage_override` \| 183 \| la… |
| 390.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 45 | it » : un déclencheur lié à ce jeu (390.5) ; |
| 390.3.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 50 | 390.3.a, 359.3 et ce que la règle dit d'un sort rejoué avant d'avoir quitté la… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 54 | ## 2. Les Replacements et les dégâts (369, 370, 371, 142.4, 323.5, 465.2.c.5,… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 60 | l'ordre Prevent / Double sur un même dégât, et 465.2.c.5 pour l'assignation de… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 69 | 465.2.c.5 à l'assignation (le modèle du Prevent, 170) ; puis le Play Effect «… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 120 | Cleanup 323.5 et à « *if this kills it* »), l'assignation de Combat (465.2.c.5,… |
| 465.2.c.4.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 125 | l'assignation de Combat (465.2.c.4.a). |
| 390.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 151 | « *When they do, [Stun] it* » — un déclencheur lié à ce jeu (390.5), que la… |
| 390.3.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 164 | c'est l'item lui-même, et la 390.3.a ne parle que des « *then recycle / banish… |
| 427.3.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 168 | 6. **Les numéros relus** : 427.1, 427.2, 427.3, 427.3.a, 108.6, 108.2.b ;… |
| 465.2.c.3 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 168 | 6. **Les numéros relus** : 427.1, 427.2, 427.3, 427.3.a, 108.6, 108.2.b ;… |
| 465.2.c.4 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 169 | 465.2.c.4, 465.2.c.4.a, 465.2.c.5 ; 369.1, 370.1.b, 370.2, 371.1, 371.2,… |
| 465.2.c.4.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 169 | 465.2.c.4, 465.2.c.4.a, 465.2.c.5 ; 369.1, 370.1.b, 370.2, 371.1, 371.2,… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 169 | 465.2.c.4, 465.2.c.4.a, 465.2.c.5 ; 369.1, 370.1.b, 370.2, 371.1, 371.2,… |
| 437.5.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 169 | 465.2.c.4, 465.2.c.4.a, 465.2.c.5 ; 369.1, 370.1.b, 370.2, 371.1, 371.2,… |
| 419.3.b | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 170 | 141.1.a.1 ; 366.2, 366.2.a ; 411.1, 419.1.a, 419.3, 419.3.b ; 351.2, 359.3.d,… |
| 390.3.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 170 | 141.1.a.1 ; 366.2, 366.2.a ; 411.1, 419.1.a, 419.3, 419.3.b ; 351.2, 359.3.d,… |
| 465.2.c.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 176 | l'ordre ; la 465.2.c.5 en donne les deux issues (2 ou 4 dégâts). Prévenir… |
| 465.2.c.4 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 179 | un soin retire ; seul un retour à zéro la vide. Et l'excédent d'assignation… |
| 390.5 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 295 | \| `Bone Skewer` (139) \| `unsupported_field:… |
| 390.2 | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 302 | \| `Iascylla` (50) \| `unsupported_node: delayed:applied:suspends:move` \| 192… |
| 419.3.c | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 317 | a rien à jouer « *from your trash* », et l'instruction est ignorée (359.3.e.6,… |
| 390.3.a | historique | `docs/tasks/task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md` | 321 | « *then recycle it / banish it* » de la 390.3.a, dont le texte ne parle… |
| 390.2 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 34 | ## 1. Sona, Harmonious — « *At the end of your turn, if I'm at a battlefield,… |
| 465.2.c | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 42 | ## 2. Dune Surfer — « *You ignore [Tank] while assigning combat damage here.* »… |
| 465.2.c | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 45 | assigne) pour le contrôleur, à son lieu. Le `PaymentSolver` du Combat… |
| 437.1.b | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 106 | ## 9. Esteemed Hierophant — « *While you control 7 or more runes, prevent all… |
| 437.1.b | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 108 | Un Prevent **permanent et conditionnel** (437.1.b : montant « all », source «… |
| 419.2.a | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 113 | ## 10. Ol' Poro — « *I can't be played on your first, second, or third turns.*… |
| 437.1.a.1 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 167 | du Board, compté par le Prevent (437.1.a.1). |
| 466.7 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 172 | d'une condition (`Not`, 740) lue par `logicalPredicate()`. Le déclencheur… |
| 465.2.c.6 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 182 | (`LayersResolver` `#ignorer-a-lassignation`, 815.1.c, 826.4, 465.2.c.6) ; «… |
| 437.1.b | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 185 | `#le-prevent-permanent`, 437.1.b, 437.1.b.1.b, 364.3.a) — relu à chaque dégât,… |
| 437.1.b.1.b | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 185 | `#le-prevent-permanent`, 437.1.b, 437.1.b.1.b, 364.3.a) — relu à chaque dégât,… |
| 390.2 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 203 | 2. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 383.1,… |
| 465.2.c.6 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 204 | 815.1.b, 815.1.c, 826.3, 826.4, 465.2.c.6 ; 713, 714.1, 715, 715.1, 437.1.a.1 ;… |
| 437.1.a.1 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 204 | 815.1.b, 815.1.c, 826.3, 826.4, 465.2.c.6 ; 713, 714.1, 715, 715.1, 437.1.a.1 ;… |
| 417.1.e.1 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 205 | 425.1, 425.1.a, 164.1 ; 822, 417.1, 417.1.b, 417.1.c, 417.1.e.1, 417.6 ; 427,… |
| 466.7 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 206 | 419.1.a, 369.1, 370.1.b ; 459, 466.7 ; 437, 437.1.b, 437.4, 364.3.a ; 366.1,… |
| 437.1.b | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 206 | 419.1.a, 369.1, 370.1.b ; 459, 466.7 ; 437, 437.1.b, 437.4, 364.3.a ; 366.1,… |
| 419.2.a | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 206 | 419.1.a, 369.1, 370.1.b ; 459, 466.7 ; 437, 437.1.b, 437.4, 364.3.a ; 366.1,… |
| 390.2 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 208 | (323) ; la **390.2** ne s'applique pas — « *At the end of your turn* » est une… |
| 417.6.b.1 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 230 | sûr. Le Combat n'est pas « *spells and abilities* » (417.6.b.1 : une unité est… |
| 427.5 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 259 | 1. **Bannir une population ENTIÈRE de zone** (427.1, 427.5 — « *Banish 2 cards… |
| 443.4 | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 263 | 2. **Skip your Draw Phase** (443.1, 443.2, 443.2.a, 443.4, 315.4) : le moteur… |
| 466.5.c | historique | `docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md` | 281 | - `Cleanup` (le retrait des cartes cachées, 466.5.c) — qui pose la carte… |
| 390.2 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 41 | ## 2. Sanction — « *[Reaction]. Choose one — Empower a unit. Disempower it at… |
| 390.2 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 44 | Delayed Trigger 390.2 sur « at end of turn » — le même événement que Sona, 194… |
| 419.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 65 | ## 5. Crumbling Sands — « *[Reaction]. Counter a spell if an opponent has… |
| 390.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 78 | ## 7. Astral Heron — « *When you play your first card each turn, if I'm at a… |
| 390.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 81 | lieu de la source, dont l'effet est une **remise retardée** (390.4 : une… |
| 442.1.a.1 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 159 | - **`Sanction`** : l'effet `Disempower` (`ExecutableEffect::Disempower`, 442.1… |
| 390.2 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 160 | disempower()`) ; l'inverse retardé « *at end of turn* » passe par la capacité… |
| 390.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 166 | - **`Astral Heron`** : la remise retardée sans borne de temps… |
| 419.4.b | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 185 | excluded* ») — c'est faux pour ce moteur : un sort sur la Chain est… |
| 419.3.c | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 217 | un jeu limité d'un sort à coût obligatoire qui désigne (419.3.c — MOINS que la… |
| 441.1.c | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 223 | 441.1.c, 442.1, 442.1.a.1, 356.4.b, 356.4.e, 356.5, 135.2.e.5, 369.1, 370.1.b,… |
| 442.1.a.1 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 223 | 441.1.c, 442.1, 442.1.a.1, 356.4.b, 356.4.e, 356.5, 135.2.e.5, 369.1, 370.1.b,… |
| 390.2 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 223 | 441.1.c, 442.1, 442.1.a.1, 356.4.b, 356.4.e, 356.5, 135.2.e.5, 369.1, 370.1.b,… |
| 390.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 223 | 441.1.c, 442.1, 442.1.a.1, 356.4.b, 356.4.e, 356.5, 135.2.e.5, 369.1, 370.1.b,… |
| 419.4 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 224 | 355.9, 359.3.e.6, 359.3.e.14.a, 383.1, 383.2.a.1, 383.4.a, 419.1, 419.4, 425.1,… |
| 413.1 | historique | `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md` | 224 | 355.9, 359.3.e.6, 359.3.e.14.a, 383.1, 383.2.a.1, 383.4.a, 419.1, 419.4, 425.1,… |
| 419.4 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 52 | ## 4. Swain, Visionary — « *[Vision]. When I conquer, if you've played a… |
| 390.2 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 59 | ## 5. Bottled Constellation — « *At the start of your Main Phase, you may kill… |
| 390.2 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 61 | Un déclencheur « at the start of your Main Phase » (390.2 — relever l'événement… |
| 419.4.b | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 156 | `#un-fait-du-tour-dans-un-effet`, 383.1.b, 419.4.b), « *non-token* » relu sur… |
| 419.4 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 206 | 383.1.b, 383.4.a, 383.4.c, 419.4, 419.4.b, 185.1, 206, 710, 355.9.b, 355.12,… |
| 419.4.b | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 206 | 383.1.b, 383.4.a, 383.4.c, 419.4, 419.4.b, 185.1, 206, 710, 355.9.b, 355.12,… |
| 390.2 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 206 | 383.1.b, 383.4.a, 383.4.c, 419.4, 419.4.b, 185.1, 206, 710, 355.9.b, 355.12,… |
| 390.2 | historique | `docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md` | 208 | par effet est la **194.1.c** (167 est un numéro de TASK) ; `Bottled… |
| 424.3.a | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 46 | ## 3. Decree of Strength — « *Choose an opponent. They reveal their hand and… |
| 387.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 59 | ## 5. Wild Claw — « *Look at the top 5 cards of your Main Deck. You may banish… |
| 387.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 64 | Reflexive Trigger optionnel (387.1, 162) qui Empower la carte jouée… |
| 483.3 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 67 | ## 6. Corrupted Dragon — « *If your score is not within 3 points of the Victory… |
| 483.3 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 70 | contrôleur par rapport au Victory Score (194.3 : 8 par défaut ; 483.3 : par… |
| 442.1.a.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 149 | unité, gear, rune, Legend), privé de l'état au paiement ; un objet qui l'a… |
| 483.3 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 165 | `#une-condition-niee`, 369.3, 194.3, 483.3) ; le Move « *any number* » borné… |
| 387.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 181 | remise et le recyclage du reste. Ce qui manque est « *Then you may DO THIS:… |
| 442.1.a.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 196 | 6. **`Profiteer` ne désigne qu'un objet EMPOWERED** : 442.1.a.1 fait d'un… |
| 442.1.a.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 208 | 442.1.a.1, 441.1, 441.2, 355.12, 383.3.a, 440.1, 440.3.a, 440.4, 369.1,… |
| 424.3.a | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 209 | 355.15, 356.2.b, 356.4.f.1, 417, 411.1, 416, 424.3.a, 164.1, 369.3, 194.3,… |
| 483.3 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 209 | 355.15, 356.2.b, 356.4.f.1, 417, 411.1, 416, 424.3.a, 164.1, 369.3, 194.3,… |
| 387.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 209 | 355.15, 356.2.b, 356.4.f.1, 417, 411.1, 416, 424.3.a, 164.1, 369.3, 194.3,… |
| 469.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 210 | 356.4.b, 356.4.e, 366.2.a, 419.3. **Corrigés** : la négation de… |
| 483.3 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 211 | Conquer — « *within N points of the Victory Score* » se lit sur la 194.3 /… |
| 469.1 | historique | `docs/tasks/task-197-ven-rangs-82-a-98-de-profiteer-a-stargazer.md` | 212 | citation 469.1 du lecteur existant n'est pas réécrite ici, elle est nommée) ;… |
| 390.2 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 31 | ## 1. Tornado Warrior — « *[Hidden]. When you play me from face down, you may… |
| 440.1.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 69 | ## 7. Forgotten Relic — « *When you play this or at the start of your Beginning… |
| 387.1 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 69 | ## 7. Forgotten Relic — « *When you play this or at the start of your Beginning… |
| 440.1.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 73 | you burn a unit this way » : la carte brûlée **par cette résolution**, 440.1.a… |
| 477.2.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 92 | ## 10. Kennen, Storm of Shuriken — « *When you play me, [Burn 2]. When I… |
| 422.1.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 163 | la MAIN de chaque siège (422.1.a, 411.1, 303.2.a), question masquée à l'autre… |
| 387.1 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 169 | burned card's Might this turn* » — un Reflexive Trigger (387.1, 388.1) posé par… |
| 442.1.a.1 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 205 | 383.3.a, 383.3.b, 383.3.b.1, 807.1.c, 807.2, 441.1, 441.2, 442.1, 442.1.a.1,… |
| 477.2.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 206 | 124.1, 477.2.a, 710, 711, 758.1, 359.3.e.6, 359.3.e.12, 359.3.e.14, 355.9.a,… |
| 390.2 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 206 | 124.1, 477.2.a, 710, 711, 758.1, 359.3.e.6, 359.3.e.12, 359.3.e.14, 355.9.a,… |
| 422.1.a | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 206 | 124.1, 477.2.a, 710, 711, 758.1, 359.3.e.6, 359.3.e.12, 359.3.e.14, 355.9.a,… |
| 387.1 | historique | `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md` | 207 | 303.2.a, 420.1, 433, 187.11, 383.4.c, 440.1, 387.1, 388.1, 315.2. **Corrigés**… |
| 387.1 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 32 | ## 1. Kharox — « *[Empower] [6][Chaos][Chaos]. When I become [Empowered],… |
| 387.1 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 35 | l'adversaire** (411.1), puis un Reflexive Trigger optionnel (387.1, 162) qui… |
| 465.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 77 | ## 7. Sacred Protector — « *I don't deal combat damage unless I'm at a… |
| 465.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 79 | Une passive qui **retire la contribution de la source aux dégâts de Combat**… |
| 477.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 84 | ## 8. Aurok General — « *[Empower] [3][Order]. [Empowered][>] Your units that… |
| 419.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 94 | ## 10. Fallen Feline — « *When you play me, name a spell. While I'm at a… |
| 465.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 151 | `deal_combat_damage` conditionnel (465.2.a). |
| 387.1 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 161 | est un Reflexive Trigger (387.1, `OptionalEffectNode.reflexive`, CardAst 2.174)… |
| 387.2 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 161 | est un Reflexive Trigger (387.1, `OptionalEffectNode.reflexive`, CardAst 2.174)… |
| 465.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 207 | 190.2.b, 170.11.a, 170.11.c, 198.1, 465.2.a, 423.1.b, 355.2.b, 377.2.b,… |
| 387.1 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 207 | 190.2.b, 170.11.a, 170.11.c, 198.1, 465.2.a, 423.1.b, 355.2.b, 377.2.b,… |
| 387.2 | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 207 | 190.2.b, 170.11.a, 170.11.c, 198.1, 465.2.a, 423.1.b, 355.2.b, 377.2.b,… |
| 419.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 208 | 419.2.a, 419.3, 355.10.a, 108.2.d, 411.1, 441.1, 442.1, 758.1, 827, 828.1,… |
| 477.2.a | historique | `docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md` | 208 | 419.2.a, 419.3, 355.10.a, 108.2.d, 411.1, 441.1, 442.1, 758.1, 827, 828.1,… |
| 441.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 13 | **plusieurs fois**, ce que la 441.1.b interdit par défaut (426.1.b.2 en est… |
| 426.1.b.2 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 13 | **plusieurs fois**, ce que la 441.1.b interdit par défaut (426.1.b.2 en est… |
| 441.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 32 | ## 1. Kayle, Justified — « *[Empower] [3]. I can be [Empowered] up to three… |
| 441.1.c | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 32 | ## 1. Kayle, Justified — « *[Empower] [3]. I can be [Empowered] up to three… |
| 426.1.b.2 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 32 | ## 1. Kayle, Justified — « *[Empower] [3]. I can be [Empowered] up to three… |
| 441.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 34 | Empowered est un état **binaire** (441.1.a) et un objet Empowered ne peut plus… |
| 426.1.b.2 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 35 | la carte accorde une **permission** de l'être jusqu'à trois fois — la 426.1.b.2… |
| 477.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 43 | ## 2. Shady Spectacles — « *[Equip] [1][Order]. As this is attached to a unit,… |
| 477.2.a | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 59 | ## 4. Dominus — « *This turn, double a unit's Might and give it "[A][A]: Ready… |
| 477.3.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 63 | 477.3.b) et l'**octroi d'une activée** à une unité pour le tour… |
| 419.4.a | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 74 | ## 6. Curator of the Sands — « *When you play a unit, gear, or activated… |
| 441.1.c.1 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 152 | - **`Kayle, Justified`** ×2 : « *I can be [Empowered] up to three times* » est… |
| 477.2.a | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 167 | - **`Dominus`** : l'activée accordée « *"[A][A]: Ready me."* » pour le tour… |
| 477.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 196 | RÉVOCABLE (477.1.b, la copie de `CopyOf` dérivée tant que c'est attaché, jamais… |
| 441.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 212 | 9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 441.1.a,… |
| 441.1.c | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 212 | 9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 441.1.a,… |
| 441.1.c.1 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 212 | 9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 441.1.a,… |
| 477.2.a | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 213 | 828.1.b.1, 828.1.c, 364.3.a, 127.1, 304, 306, 308.1, 344.1, 420, 449, 455, 456,… |
| 413.1 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 213 | 828.1.b.1, 828.1.c, 364.3.a, 127.1, 304, 306, 308.1, 344.1, 420, 449, 455, 456,… |
| 441.1.c.1 | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 215 | est la **441.1.c.1**, pas la 441.1.b (qui est l'interdiction qu'elle lève) ; «… |
| 441.1.b | historique | `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md` | 215 | est la **441.1.c.1**, pas la 441.1.b (qui est l'interdiction qu'elle lève) ; «… |
| 477.2.a | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 53 | ## 3. Kinkou Temple — « *Units here with [Tank] have +1 [M].* » (815, 477.2.a) |
| 419.4.b | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 194 | 419.1.a, 419.4.b, 429.1, 459, 460, 464.1, 477.2.a, 809.1.c, 811.6, 815,… |
| 477.2.a | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 194 | 419.1.a, 419.4.b, 429.1, 459, 460, 464.1, 477.2.a, 809.1.c, 811.6, 815,… |
| 419.4.b | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 234 | \| 39 \| `Crumbling Sands` \| `unsupported_node:… |
| 387.1 | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 237 | \| 89 \| `Wild Claw` \| `targeting_effect: empower:determiner:self` \| 197… |
| 477.1.b | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 239 | \| 137 \| `Shady Spectacles` \| `unsupported_ability: static:choose` \| 200… |
| 387.1 | historique | `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md` | 254 | rang de capacité relu sur un sort résolu (387.1, 388.1) ; aucun schéma attendu. |
| 427.5 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 30 | 1. **Bannir une population ENTIÈRE de zone** (427.1, 427.5) —… |
| 443.4 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 33 | 2. **Skip your Draw Phase** (443.1, 443.2, 443.2.a, 443.4, 315.4) — aucun… |
| 466.5.c | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 48 | - `Cleanup` (le retrait des cartes cachées, 466.5.c) — qui pose la carte… |
| 466.5.c | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 100 | - `9451ae79` : `LeaveChain` (359.3.d, 425.1.a.1) et le retrait des cartes… |
| 427.5 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 117 | 427.5) ; la main du contrôleur devient une origine du Banish sous cette seule… |
| 422.1.b | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 132 | `card_discarded` (422.1.b), un Kill reste annoncé `permanent_killed`, et le… |
| 422.1.b | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 154 | 370.1.b, 370.1.c, 370.2, 370.4, 372, 419.1.a, 422.1, 422.1.b, 425.1.a.1, 427.1,… |
| 427.5 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 154 | 370.1.b, 370.1.c, 370.2, 370.4, 372, 419.1.a, 422.1, 422.1.b, 425.1.a.1, 427.1,… |
| 443.4 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 155 | 440.1, 443.1, 443.1.a, 443.2, 443.2.a, 443.4, 444.2.a, 466.5.c, 808.1.d,… |
| 466.5.c | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 155 | 440.1, 443.1, 443.1.a, 443.2, 443.2.a, 443.4, 444.2.a, 466.5.c, 808.1.d,… |
| 443.4 | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 156 | faux ; 179, 189, 193, 194, 195, 198 sont des numéros de TASK. Le règlement… |
| 466.5.c | historique | `docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md` | 186 | \| `Cleanup::recallMisplaced()` (les cartes cachées) \| **à la main** \|… |
| 419.3.c | historique | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md` | 32 | ignorée (359.3.e.6, 419.3.c). Pour **Dancing Grenade**, le sort n'est dans… |
| 419.3.c | historique | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md` | 103 | 419.1.a, 419.3.c, 359.3.e.6), que l'exécuteur ne fait pas… |
| 419.3.c | historique | `docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md` | 160 | 419.1.a, 419.3, 419.3.c, 428.1, 710, 713, 808.1.d.3 — tous présents au texte ;… |
| 477.1.b | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 47 | de la valeur nommée, tant que l'attache tient (477.1.b) ; le détachement rend… |
| 477.1.b | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 123 | plus attachée (`Cleanup` `#la-copie-qui-ne-tient-plus`, 718.1, 477.1.b).… |
| 419.4.a | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 138 | `OptionChoiceShape` `#le-moment`), et un permanent résout à sa finalisation… |
| 434.1.g | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 145 | 821, « *attach it* ») ne pose pas la question. Une ré-attache au même porteur… |
| 477.1.b.1.b | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 151 | imprimé, pas à sa copie précédente : la marque ne garde qu'une origine… |
| 419.4.a | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 161 | la 364.3.a. Relus aussi : 107.1.d, 108.2.d, 124.1, 132.1, 355.1, 355.5,… |
| 477.1.b | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 162 | 477.1.b, 477.1.b.1, 477.1.b.1.b, 710, 718, 718.1, 740.1.a, 762, 762.1, 762.2,… |
| 477.1.b.1 | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 162 | 477.1.b, 477.1.b.1, 477.1.b.1.b, 710, 718, 718.1, 740.1.a, 762, 762.1, 762.2,… |
| 477.1.b.1.b | historique | `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md` | 162 | 477.1.b, 477.1.b.1, 477.1.b.1.b, 710, 718, 718.1, 740.1.a, 762, 762.1, 762.2,… |
| 419.4.b | historique | `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md` | 28 | 1. **Crumbling Sands** — « *another spell* » : un sort sur la Chain est… |
| 419.4.b | historique | `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md` | 117 | 359.3.e.14, 377.2, 377.2.a, 383.2.a, 411.1, 419.4.b, 425.1, 425.1.a, 740.1.a. |
| 417.6.b.2.a | historique | `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md` | 119 | `tryParseExpensiveCardOrAbilityTrigger` citait 417.6.b.2.a (la source d'un… |
| 207 | historique | `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md` | 276 | ## Le relevé des 10 restantes — ce sur quoi la 207 se cadre (`main` + task-206) |
| 387.1 | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 34 | (387.1, 388.1) ; la 199 l'écrit depuis une DÉCLENCHÉE… |
| 477.3.b | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 82 | est arrêté pour une unité que l'item a CHOISIE (355.9), avant le snapshotting… |
| 477.3.b | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 116 | posé (370.1.c : avant que l'instruction n'agisse) — le snapshotting de la… |
| 387.1 | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 117 | Relus : 054.1, 355.9, 355.9.a.2, 359.3.e.6, 359.3.e.14, 369.1, 370.1.b,… |
| 387.2 | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 117 | Relus : 054.1, 355.9, 355.9.a.2, 359.3.e.6, 359.3.e.14, 369.1, 370.1.b,… |
| 477.3.b | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 118 | 388.1, 401.2, 425.1, 425.1.a, 441.1, 477.3.b, 828.1.b.1, 828.1.c. |
| 208 | historique | `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md` | 224 | ## Le relevé des 7 restantes — ce sur quoi la 208 se cadre (`main` + task-207) |
| 390.5 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 29 | trash » de la 199), « *When they do* » en **déclencheur lié** (390.5 — un… |
| 390.5 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 50 | Loyalty — 205) ; `Stun` ; le déclencheur lié (390.5) ; |
| 390.5 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 89 | décider (ADR 0065) ; « *When they do, [Stun] it* » est une déclenchée ENGENDRÉE… |
| 390.5.a | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 92 | `#quand-ils-le-font`) — un item Pending dont l'objet est la carte jouée… |
| 464.2.c.3 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 98 | Battlefield (459, 464.2.c.3, 462), ou désignée par un sort de la Chain (355.6,… |
| 422.1.a | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 102 | le oui épuise la Legend, la défausse de la 422.1.a suit… |
| 390.5 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 132 | `#you-may-discard` (task-158) étendue à un coût composé. « *390.5 — un… |
| 390.5.a | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 134 | — le jeu se faisant pendant la résolution, la fenêtre de la 390.5.a ne lui… |
| 464.2.c.3 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 135 | section Combat : l'appariement est la 464.2.c.3 (les désignations) et la 462… |
| 390.5 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 138 | 383.4.d, 383.4.d.2.b, 387, 388, 390.5, 390.5.a–c, 411.1, 419.3, 422, 422.3,… |
| 390.5.a | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 138 | 383.4.d, 383.4.d.2.b, 387, 388, 390.5, 390.5.a–c, 411.1, 419.3, 422, 422.3,… |
| 424.3.a | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 138 | 383.4.d, 383.4.d.2.b, 387, 388, 390.5, 390.5.a–c, 411.1, 419.3, 422, 422.3,… |
| 464.2.c | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 138 | 383.4.d, 383.4.d.2.b, 387, 388, 390.5, 390.5.a–c, 411.1, 419.3, 422, 422.3,… |
| 477.1.b | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 139 | 477.1.b, 485, 740.1.a, 811.1.d, 816. |
| 390.2 | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 270 | \| `unl-050-219` \| Iascylla \| `unsupported_node` \|… |
| 390.5.c | historique | `docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md` | 270 | \| `unl-050-219` \| Iascylla \| `unsupported_node` \|… |
| 390.2 | historique | `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md` | 34 | (390.2, 392 : un déclencheur créé par un effet, qui attend un moment) ; ce… |
| 390.2 | historique | `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md` | 46 | - les retardées (`delayed`, 192, 390.2, 392), `RiftboundTriggerDetector`, le… |
| 390.2 | historique | `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md` | 119 | 374, 383.3.a.3, 383.4.c, 390, 390.2, 392, 420, 420.2.a, 439.2.c, 469.2. |
| 439.2.c | historique | `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md` | 119 | 374, 383.3.a.3, 383.4.c, 390, 390.2, 392, 420, 420.2.a, 439.2.c, 469.2. |
| 469.2 | historique | `docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md` | 119 | 374, 383.3.a.3, 383.4.c, 390, 390.2, 392, 420, 420.2.a, 439.2.c, 469.2. |
| 214 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 36 | plan 29). Deux noms de la 214 portent une question que seul le règlement… |
| 214 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 39 | les 149.3 et 152.2 nomment déjà) — elles seront tranchées à l'écriture de la… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 68 | \| Rally for War \| 7 \| gear \| `targeting_effect` \| `choose:filter:no_type`… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 80 | `GameSessionPlaySpellTest` et de `RiftboundPlayableCardsTest::…2378` (posé par… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 81 | changent de témoin — un sort RAD qui attend le règlement (`Primordial Roar`,… |
| 208 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 131 | **chez son propriétaire** (416.1.c). En Duel « *each opponent* » est l'unique… |
| 209 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 158 | (371 : un Replacement optionnel pose une question à son site — la 209 a écrit… |
| 426.1.b.1 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 164 | ## 10. Iridescent Avian — « *[exhaust]: [Buff] a unit. If it's already buffed,… |
| 426.1.b.1 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 166 | Un Buff (426 ; l'unité qui en a déjà un n'en reçoit pas un second, 426.1.b.1)… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 211 | **relevé des 50 RAD restantes au vocabulaire connu, par rang**, pour la 211 (et… |
| 439.2.c | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 248 | - **T3 — le Split situé, le choix de zone, le reste** (355.14, 355.11.b,… |
| 426.1.b.1 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 249 | 430.2, 426.1.b.1). `Scorched Earth` : « *split among units at a single… |
| 426.1.b.1 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 272 | pour `Iridescent Avian` : la 432 est le Double — le Buff est la 426.1.b.1, et… |
| 413.1.a | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 276 | 371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1,… |
| 415.3.b | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 276 | 371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1,… |
| 426.1.b.1 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 276 | 371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1,… |
| 427.5 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 276 | 371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1,… |
| 439.2.c | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 276 | 371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1,… |
| 209 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 289 | aucune carte de Radiance et rend la référence de la 209 graine par graine. Le… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 295 | 10. **Le relevé pour la 211 compte 51 noms** (64 impressions), pas 50… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 393 | ## Le relevé pour la 211 — les 64 impressions RAD restantes au vocabulaire… |
| 211 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 465 | La 211 prend les rangs 37-69 du plan ([`#plan-32`](#plan-32)) : `Watchful… |
| 213 | historique | `docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md` | 468 | Inflection` — et `Seraphine, Not Alone` (rad-sp5-005, l'impression spéciale du… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 6 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 10 | dans le texte** au `grep -nE "^NNN\."` (la 210 en a relu cinq autrement — ce… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 14 | ## Le fait — RELEVÉ (main `a14a4c8b`, la 210 mergée ; à refaire au lancement) |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 26 | \| Clocktower Guardian \| 67 \| unité \| `unsupported_effect` \|… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 34 | `Ahri` (rad-038-167), le geste de la 210 pour Hunker Down. |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 45 | ## 2. Riven, Broken Blade — « *When I become exhausted, choose one that hasn't… |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 48 | état que les effets référencent ; 414.3.a : la plupart des Exhaust sont des… |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 68 | ## 4. Resplendent Rostrum — « *[exhaust]: Draw 1 and channel 1 rune exhausted.… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 70 | L'activée est lue et jouable depuis la 210 (`channel 1 rune exhausted`, 430.2).… |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 71 | exhausted* » (n°2) — ici c'est **le coût de sa propre activée qui le… |
| 390.2 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 74 | ## 5. Fanfare — « *The next three times you play a unit this turn, draw 1.* »… |
| 390.2 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 76 | Une **capacité retardée à N déclenchements** (390.2 : un déclencheur cadré dans… |
| 477.1.a.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 98 | ## 8. Piltovan Guidebot — « *When you play a card, you may have my base Might… |
| 477.1.c | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 98 | ## 8. Piltovan Guidebot — « *When you play a card, you may have my base Might… |
| 477.1.a.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 100 | Un **« *becomes* » de Might** (477.1.a.1 : « *A unit's Might becomes 4 this… |
| 477.1.a.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 105 | « Might » (710 : l'évaluation courante ; la 477.1.a.1 pose l'assignation dans… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 110 | Deathknell (808). Le Banish du dessus est lu depuis la 210 ; ce qui reste est… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 113 | du jeu optionnel n'est pas inscrite — la 210 a écrit la permission bornée («… |
| 413.2.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 127 | ## 11. Zero Point Inflection — « *When you play a card, draw 2. / When you draw… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 169 | des **40 noms / 50 impressions** RAD restantes au vocabulaire connu, par rang,… |
| 414.1.c | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 190 | - **T1 — les déclencheurs et le registre du tour** (414.1, 414.1.c, 414.2,… |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 190 | - **T1 — les déclencheurs et le registre du tour** (414.1, 414.1.c, 414.2,… |
| 204.3.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 190 | - **T1 — les déclencheurs et le registre du tour** (414.1, 414.1.c, 414.2,… |
| 390.2 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 190 | - **T1 — les déclencheurs et le registre du tour** (414.1, 414.1.c, 414.2,… |
| 477.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 198 | - **T2 — les montants dérivés et les couches** (477.3.a, 477.3.b, 206,… |
| 477.3.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 198 | - **T2 — les montants dérivés et les couches** (477.3.a, 477.3.b, 206,… |
| 477.1.a.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 198 | - **T2 — les montants dérivés et les couches** (477.3.a, 477.3.b, 206,… |
| 477.1.c | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 198 | - **T2 — les montants dérivés et les couches** (477.3.a, 477.3.b, 206,… |
| 413.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 227 | manques, relevés et non écrits : (a) **la pioche crie par CARTE** (413.1,… |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 234 | 3. **Deux textes de tasks suivantes entrent avec la 211** : `Lulu, Whimsical`… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 237 | et une passive déjà lisible. Le relevé de la 212 compte donc **40 noms / 49… |
| 390.2 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 241 | RETARDÉE qui s'épuise ensuite — la 390.2 seule. « *432.1.a* » et « *710* » pour… |
| 477.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 242 | baisse est la couche Arithmetic (477.3.a), le montant arrêté à l'application… |
| 477.3.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 242 | baisse est la couche Arithmetic (477.3.a), le montant arrêté à l'application… |
| 204.3.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 245 | voir l'écart n°2. Relus : 133.4.a.2, 194.1.c, 204.3.b, 206, 355.5, 356.1.b.2,… |
| 390.2 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 246 | 383.3.e, 383.3.e.1, 383.4.a, 390.2, 413.1, 414.1, 414.1.c, 414.2, 414.3.a,… |
| 413.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 246 | 383.3.e, 383.3.e.1, 383.4.a, 390.2, 413.1, 414.1, 414.1.c, 414.2, 414.3.a,… |
| 414.1.c | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 246 | 383.3.e, 383.3.e.1, 383.4.a, 390.2, 413.1, 414.1, 414.1.c, 414.2, 414.3.a,… |
| 414.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 246 | 383.3.e, 383.3.e.1, 383.4.a, 390.2, 413.1, 414.1, 414.1.c, 414.2, 414.3.a,… |
| 477.1.a.1 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 247 | 444.2.a, 477.1.a.1, 477.1.c, 477.3.a, 477.3.b, 702.2.b, 702.2.b.1, 807.1.b.2,… |
| 477.1.c | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 247 | 444.2.a, 477.1.a.1, 477.1.c, 477.3.a, 477.3.b, 702.2.b, 702.2.b.1, 807.1.b.2,… |
| 477.3.a | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 247 | 444.2.a, 477.1.a.1, 477.1.c, 477.3.a, 477.3.b, 702.2.b, 702.2.b.1, 807.1.b.2,… |
| 477.3.b | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 247 | 444.2.a, 477.1.a.1, 477.1.c, 477.3.a, 477.3.b, 702.2.b, 702.2.b.1, 807.1.b.2,… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 266 | partie lise. Elle rend la référence de la 210 graine par graine. |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 269 | 11. **Aucun rendu ne manque à l'écran** qui soit propre à la 211 :… |
| 210 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 339 | \| Lux Proving Grounds / Garen Proving Grounds \| 12-18, 21 614, 1 284 \|… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 362 | ## Le relevé pour la 212 — les 49 impressions RAD restantes au vocabulaire… |
| 212 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 419 | La 212 prend les rangs 70-110 du plan (dossier 210, `#plan-32`) : `Hold 'Em`,… |
| 211 | historique | `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md` | 421 | « *Pay [C] to draw 1* »), `Bedeviling Stranger` — `Lulu` est entrée avec la… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 6 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 215 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 14 | **Le reliquat du plan 32 se cadre après la 215**, pas ici : `Orianna,… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 19 | entrée avec la 211. |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 21 | ## Le fait — RELEVÉ (main `4e4b703f`, la 211 mergée ; à refaire au lancement) |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 33 | \| Reckless Innovator \| 105 \| unité \| `unsupported_node` \|… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 62 | ## 4. Titanic Shrine — « *When you play a unit with Might greater than each… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 68 | comparaison de stat du sujet, à une constante ou à une population). Puis un… |
| 210 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 95 | épuisée / prête : `EntryState`), puis un `instead` conditionnel (le… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 101 | ## 9. Reckless Innovator — « *[Accelerate]. When I become exhausted, choose one… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 103 | Le déclencheur se lit depuis la 211 (`unit_exhausted`) ; ce qui reste est un… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 104 | — un coût de ressource dans l'instruction (204.3.b : payé en résolution, 444 :… |
| 210 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 111 | Le **choix d'un Battlefield comme liaison** existe depuis la 210 (`Rally for… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 145 | des **30 noms / 39 impressions** RAD restantes au vocabulaire connu, par rang,… |
| 414.1.c | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 165 | 414.1.c, 811, 419.1.a). `Hold 'Em` : « *you've played a unit or gear to a… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 180 | - **T3 — le coût de ressource dans l'instruction** (444.2, 204.3.b, 383.3.a.3,… |
| 212 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 193 | 2. **`Meticulous Restorationist` (rad-120-167, task-213) entre avec la 212** :… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 195 | lisait. Le relevé de la 213 compte donc **29 noms / 38 impressions** reliquat… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 200 | 4. **`Titanic Shrine` paie à la FINALISATION, pas en résolution** : le cadrage… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 218 | 708. « *204.3.b* » pour `Titanic Shrine` : la 204.3.a (écart n°4). « *445* »… |
| 204.3.b | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 221 | 204.3.b, 304, 355.3, 355.5, 356.4, 356.4.a, 356.4.b, 364.3.a, 366.1, 383.1,… |
| 390.2 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 222 | 383.3.b, 383.3.b.1, 390.2, 411.1, 413.1, 414.2, 416.1.a, 417.1, 419.1.a, 420.1,… |
| 413.1 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 222 | 383.3.b, 383.3.b.1, 390.2, 411.1, 413.1, 414.2, 416.1.a, 417.1, 419.1.a, 420.1,… |
| 212 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 233 | 13. **Aucun rendu ne manque à l'écran** qui soit propre à la 212 : le coût de… |
| 211 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 299 | \| Lux Proving Grounds / Garen Proving Grounds \| 12-18, 21 614, 1 284 \|… |
| 213 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 324 | ## Le relevé pour la 213 — les 35 impressions RAD restantes au vocabulaire… |
| 215 | historique | `docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md` | 327 | 3 impressions : `Orianna, Mechanical Marvel` ×2, `Zero Point Inflection` —… |
| 212 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 4 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 216 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 10 | correspondance est dans la 216… |
| 215 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 17 | jamais ici — et le reliquat (Orianna ×2, Zero Point Inflection), cadré après la… |
| 216 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 20 | ## Le fait — RELEVÉ (main après la 216 ; à refaire au lancement) |
| 212 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 24 | \| **Elnuk Herd** \| 81 \| unité \| *exécutable* — **un défaut, pas un refus**… |
| 212 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 42 | « *consommer sans représenter transforme une perte visible en perte invisible*… |
| 384.3.e | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 56 | ## 2. Riven, Deserter — « *When another friendly unit becomes exhausted, give… |
| 211 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 58 | Le déclencheur se lit depuis la 211 (`unit_exhausted`, sur une AUTRE unité amie… |
| 384.3.e | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 61 | limite d'usage d'une activée (la forme de la 384.3.e, lue sur une activée — le… |
| 208 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 84 | coût optionnel en résolution (« *you may pay [1] to* », 445 — la question de la… |
| 209 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 91 | Un **Replacement optionnel de création de jeton** — le site de la 209… |
| 211 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 111 | 210, `#la-source-bannie` / la liaison bannie de la 211) par **son… |
| 214 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 154 | des **17 noms / 21 impressions** RAD restantes au vocabulaire connu, par rang,… |
| 214 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 222 | lit que sur la source). Elle entre au relevé de la 214. |
| 384.3.e | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 234 | 10. **Trois numéros du cadrage sont relus autrement.** « *384.3.e* » pour la… |
| 214 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 328 | ## Le relevé pour la 214 — les 23 impressions RAD restantes au vocabulaire… |
| 213 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 330 | Après la 213 (`var/set-coverage.php`) : **18 noms, 23 impressions** au… |
| 213 | historique | `docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md` | 332 | **6 noms, 8 impressions** : `Orianna, Mechanical Marvel` ×2, `Zero Point… |
| 213 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 4 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 215 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 6 | 23 impressions RAD au vocabulaire connu, dont les **huit battlefields de la… |
| 213 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 10 | raison et son coût et rejoint le reliquat (6 noms / 8 impressions après la… |
| 217 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 11 | `riftbound:playbook:derive` rejoué en T5. Les 30 noms à mot-clef neuf attendent… |
| 213 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 13 | ## Le fait — RELEVÉ (main après la 213 ; à refaire au lancement) |
| 213 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 19 | \| Ntofo Strikes \| 148 \| sort \| `unsupported_node` \|… |
| 212 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 23 | \| Agony's Embrace \| 153 (et 175) \| légende \| `unsupported_node` \|… |
| 208 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 32 | Un déclencheur au début de la Main Phase, un coût optionnel en résolution (445,… |
| 213 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 43 | Un **accord de texte** à une unité (la forme que la 213 a laissée pour Boy Who… |
| 211 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 46 | 814.2 — la 211 a écrit le Double d'un mot-clef à valeur ; ici c'est une valeur… |
| 211 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 68 | quantité), pour −2 Energy sur le sort joué. L'offre doit présenter la forme… |
| 210 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 77 | regard sur deux avec draw 1 + recycle 1). Le refus `choose:filter:no_type` est… |
| 212 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 83 | `was_played_from_facedown` de la 212, ici sur l'objet du fait et non sur la… |
| 212 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 111 | une unité ennemie **dans une Base** (le filtre « *in bases* » de la 212, au… |
| 215 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 137 | des **huit battlefields** pour la 215, et le **reliquat à jour** (noms, refus,… |
| 209 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 207 | 8. **Agony's Embrace n'a pas eu besoin de sa propre grammaire** : « *Once each… |
| 215 | historique | `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md` | 292 | ## Le relevé pour la 215 — les huit battlefields RAD au vocabulaire connu (9… |
| 214 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 4 | attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)),… |
| 217 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 10 | JS, `riftbound:playbook:derive` rejoué en T5. Les 30 noms à mot-clef neuf… |
| 210 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 12 | **Cette task publie le bilan du plan 32** : RAD par rang, de la 210 à la 215,… |
| 215 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 12 | **Cette task publie le bilan du plan 32** : RAD par rang, de la 210 à la 215,… |
| 217 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 13 | porte, et ce que la 217 ouvre — la sœur du [bilan des cinq Sets de la… |
| 209 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 13 | porte, et ce que la 217 ouvre — la sœur du [bilan des cinq Sets de la… |
| 214 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 23 | ## Le fait — RELEVÉ (main après la 214 ; à refaire au lancement) |
| 213 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 42 | contrôle ; 377.2.b : la condition d'usage — « *once on their turn* » = sur son… |
| 211 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 54 | la **première** unité ou gear jouée ici ce tour coûte 1 de moins (356.4.a : une… |
| 211 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 62 | zone vide : `BoardPopulation` / un compte de zone), et **marquer un point par… |
| 214 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 67 | Un déclencheur sur le Conquer (348.2.a.1 ; le fait `conquered` de la 214), puis… |
| 210 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 82 | défausse (423) et le channel épuisé (431.2 — lu depuis la 210). Le refus… |
| 217 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 127 | refusées sont désormais exactement les deux populations nommées : les 30 noms à… |
| 210 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 281 | ## Le bilan du plan 32 — Radiance au vocabulaire connu, de la 210 à la 215 |
| 215 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 281 | ## Le bilan du plan 32 — Radiance au vocabulaire connu, de la 210 à la 215 |
| 210 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 283 | Le plan 32 ([la… |
| 217 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 286 | 53 qui restent sont exactement le reliquat (15) et la population de la 217 (38). |
| 216 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 297 | (La 216 — le règlement RUP5, ADR 0140 — s'est intercalée entre la 212 et la 213… |
| 212 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 297 | (La 216 — le règlement RUP5, ADR 0140 — s'est intercalée entre la 212 et la 213… |
| 213 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 297 | (La 216 — le règlement RUP5, ADR 0140 — s'est intercalée entre la 212 et la 213… |
| 217 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 299 | **Ce que la 217 ouvre** : les 30 noms à mot-clef neuf (38 impressions —… |
| 210 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 307 | l'offre (écart n°2) ; et ceux que les tasks précédentes ont nommés dans leurs… |
| 214 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 307 | l'offre (écart n°2) ; et ceux que les tasks précédentes ont nommés dans leurs… |
| 214 | historique | `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md` | 312 | ## Le reliquat à jour — 11 noms, 15 impressions (inchangé depuis la 214) |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 3 | **Cadrée le 2026-10-09**, hors de la série par rang du plan 32 et **insérée… |
| 213 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 3 | **Cadrée le 2026-10-09**, hors de la série par rang du plan 32 et **insérée… |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 4 | 2026-10-09 : « *après la 212, avant la 213* »). Raulnet a déposé le 2026-10-09… |
| 213 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 4 | 2026-10-09 : « *après la 212, avant la 213* »). Raulnet a déposé le 2026-10-09… |
| 103.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 34 | → « Exhausted »), 1 453 inchangés ; 211 renvois résolus, 1 cassé** (133.7.b… |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 37 | **196 se retrouvent au même texte sous un autre numéro et quatre seulement… |
| 413.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 37 | **196 se retrouvent au même texte sous un autre numéro et quatre seulement… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 37 | **196 se retrouvent au même texte sous un autre numéro et quatre seulement… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 38 | 419.4.b) — la renumérotation est mécanique pour l'essentiel. |
| 422.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 53 | 40 règles retirées encore citées (422.1.a : 473 citations ; 477.2 : 221 ;… |
| 477.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 53 | 40 règles retirées encore citées (422.1.a : 473 citations ; 477.2 : 221 ;… |
| 444.2.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 53 | 40 règles retirées encore citées (422.1.a : 473 citations ; 477.2 : 221 ;… |
| 390.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 53 | 40 règles retirées encore citées (422.1.a : 473 citations ; 477.2 : 221 ;… |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 73 | (323.9.a, 413.4.b, 419.3.b, 419.4.b) — ce que le code en faisait, et par quoi… |
| 413.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 73 | (323.9.a, 413.4.b, 419.3.b, 419.4.b) — ce que le code en faisait, et par quoi… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 73 | (323.9.a, 413.4.b, 419.3.b, 419.4.b) — ce que le code en faisait, et par quoi… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 73 | (323.9.a, 413.4.b, 419.3.b, 419.4.b) — ce que le code en faisait, et par quoi… |
| 211 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 74 | → « Exhausted » (la section renommée, à relire avec `Exhaust` de la 211) ; les… |
| 103.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 83 | 103.2.d sera le **1 cassé** attendu, à nommer, pas à corriger dans le… |
| 217 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 122 | - **T6** — la batterie, Lux / Garen identique, la documentation, le cadrage de… |
| 212 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 126 | Aucune carte n'entre ; RAD reste à son compte de refusées (18 · 72 · 87 au… |
| 413.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 192 | 4. **Cinq disparues, pas quatre** — `#les-disparues` : 413.4.b, 419.3.b et… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 192 | 4. **Cinq disparues, pas quatre** — `#les-disparues` : 413.4.b, 419.3.b et… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 192 | 4. **Cinq disparues, pas quatre** — `#les-disparues` : 413.4.b, 419.3.b et… |
| 464.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 193 | 464.2.d, 477.1.a.1 et 751.1 disparaissent en plus de la 323.9.a. La 415.2 «… |
| 477.1.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 193 | 464.2.d, 477.1.a.1 et 751.1 disparaissent en plus de la 323.9.a. La 415.2 «… |
| 751.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 193 | 464.2.d, 477.1.a.1 et 751.1 disparaissent en plus de la 323.9.a. La 415.2 «… |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 193 | 464.2.d, 477.1.a.1 et 751.1 disparaissent en plus de la 323.9.a. La 415.2 «… |
| 103.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 194 | 5. **Le renvoi cassé n'est pas seul** : outre 133.7.b → 103.2.d (le cassé… |
| 477.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 231 | \| 477.2.a → 479.3.a \| 14 \| ne change pas \| « *effect text* » rejoint la… |
| 477.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 233 | \| 477.3 → 479.4 \| 11 \| ne change pas \| la couche devient la **quatrième**… |
| 477.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 235 | \| 477.1.b → 479.1 \| 9 \| **change** \| la **copie** devient une couche à… |
| 441.1.c.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 237 | \| 441.1.c.1 → 442.1.c.1 \| 7 \| ne change pas \| « *Empowered* » devient un… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 241 | \| 419.4.b → 420.4.b \| 6 \| ne change pas \| « *and conditional clauses* » :… |
| 477.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 244 | \| 477.1.a → 479.2.a \| 5 \| ne change pas \| « *Base Might* » et « *Base Might… |
| 217 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 245 | \| 476 → 478 \| 4 \| ne change pas \| « *on an object* » ; la 478.1 (nouvelle)… |
| 477.1.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 250 | \| 477.1.a.1 → 479.2.a \| 3 \| ne change pas \| disparue, redirigée vers la… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 255 | \| 419.3.b → 420.3.b \| 3 \| ne change pas \| « *instructing* » au lieu de «… |
| 477.1.b.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 257 | \| 477.1.b.1.a → 479.1.b.1 \| 3 \| **change** \| les traits copiables… |
| 477.1.b.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 268 | \| 477.1.b.1.b → 479.1.c \| 2 \| **change** \| les traits copiables sont… |
| 464.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 277 | \| 464.2.d → 466.2.c.1.a \| 1 \| **change** \| disparue : l'Attacker ne «… |
| 465.2.c.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 280 | \| 465.2.c.3 → 467.2.c.3 \| 1 \| ne change pas \| un exemple reformulé \| — \| |
| 466.3.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 281 | \| 466.3.c → 468.3.c \| 1 \| ne change pas \| un point final \| — \| |
| 811.1.d.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 287 | \| 811.1.d.2.a → 811.1.d.4 \| 1 \| ne change pas \| devenue 811.1.d.4, «… |
| 422.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 294 | `'444'` → 445), `context-menu.js` (`'422.1.a'` → 423.1.a), `mulligan.js`… |
| 416.5 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 294 | `'444'` → 445), `context-menu.js` (`'422.1.a'` → 423.1.a), `mulligan.js`… |
| 422.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 297 | JS de plateau, donc corrigées (décision Raulnet, 2026-10-10) :… |
| 410.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 299 | `session-reading.spec.js:87` `424.1` → `425.1`, `session-turn.spec.js:49`… |
| 216 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 319 | \| \| `ae634962` (révision 2026-07-16 suivie) \| après la 216 (révision… |
| 217 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 323 | \| vers un numéro inexistant \| **1 006** \| **2 360** : **1 770 historiques**… |
| 103.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 335 | 4 parties, 45 sections, 2 445 règles —, **211 renvois résolus, 1 cassé**… |
| 422.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 398 | que la règle de tête ET toutes ses sous-règles suivent (`422.1.a` → `423.1.a`)… |
| 422.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 400 | et non sur les seuls blocs décalés du diff : `422.1.a` (473 citations) est «… |
| 103.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b.4 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.1.b.5 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.a.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.a.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.d.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.d.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.d.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.2.e | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 103.4.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 406 | \| 103 \| — \| 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 →… |
| 143.2.b.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 408 | \| 143 \| — \| 143.2.a → 143.2.b, 143.2.b → 143.2.c, 143.2.b.1 → 143.2.c.1 \| |
| 191.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 191.2.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 191.2.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 191.3.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 191.4.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 191.4.e | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 409 | \| 191 \| — \| 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b →… |
| 204.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 410 | \| 204 \| — \| 204.3.a → 204.1.c, 204.3.b → 204.3.a \| |
| 323.8.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 411 | \| 323 \| — \| 323.4 → 808.1.d.2 *(disparue)*, 323.5 → 323.4, 323.6 → 323.5,… |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 411 | \| 323 \| — \| 323.4 → 808.1.d.2 *(disparue)*, 323.5 → 323.4, 323.6 → 323.5,… |
| 323.11.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 411 | \| 323 \| — \| 323.4 → 808.1.d.2 *(disparue)*, 323.5 → 323.4, 323.6 → 323.5,… |
| 323.14 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 411 | \| 323 \| — \| 323.4 → 808.1.d.2 *(disparue)*, 323.5 → 323.4, 323.6 → 323.5,… |
| 434.1.h | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 461 | \| 434.* \| 435.* \| 434.1.h → 435.1.i \| |
| 464.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 464.2.e | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 464.2.e.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 464.2.f | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 464.2.f.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 464.2.g | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 491 | \| 464.* \| 466.* \| 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d,… |
| 477.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.b.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.b.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.b.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.b.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.1.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.2.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.2.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.c | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.1.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.1.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 477.3.e.2.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 504 | \| 477.* \| 479.* \| 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a… |
| 489.8.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 516 | \| 489.* \| 491.* \| 489.8.b → 491.8.b.1 \| |
| 751.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 517 | \| 751 \| — \| 751.1 → 753 *(disparue)* \| |
| 805.1.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 518 | \| 805 \| — \| 805.1 → 805.1.a, 805.1.a → 805.1.b, 805.1.a.1 → 805.1.b.1,… |
| 805.1.a.2 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 518 | \| 805 \| — \| 805.1 → 805.1.a, 805.1.a → 805.1.b, 805.1.a.1 → 805.1.b.1,… |
| 811.1.d.2.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 519 | \| 811 \| — \| 811.1.d.2.a → 811.1.d.4, 811.1.d.3 → 811.1.d.5 \| |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 524 | `make rules-diff` en nommait quatre (323.9.a, 413.4.b, 419.3.b, 419.4.b) parce… |
| 413.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 524 | `make rules-diff` en nommait quatre (323.9.a, 413.4.b, 419.3.b, 419.4.b) parce… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 524 | `make rules-diff` en nommait quatre (323.9.a, 413.4.b, 419.3.b, 419.4.b) parce… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 524 | `make rules-diff` en nommait quatre (323.9.a, 413.4.b, 419.3.b, 419.4.b) parce… |
| 413.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 525 | identique. L'alignement par texte en trouve **cinq autres** pour trois des… |
| 419.3.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 525 | identique. L'alignement par texte en trouve **cinq autres** pour trois des… |
| 419.4.b | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 525 | identique. L'alignement par texte en trouve **cinq autres** pour trois des… |
| 323.9.a | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 532 | \| 323.9.a \| « *The Combat remains Staged … as long as there are Units present… |
| 464.2.d | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 533 | \| 464.2.d \| « *3. The Attacker gains Focus.* » \| l'étape disparaît ; la… |
| 477.1.a.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 534 | \| 477.1.a.1 \| « *Assignment of Might is dealt with in this layer* » (couche… |
| 751.1 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 535 | \| 751.1 \| « *Making new choices … requires a player to choose … that were… |
| 211 | historique | `docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md` | 539 | chacun sous sa section d'action — `Exhaust` (415, la 211) et `Ready` (416).… |
| 216 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 6 | [`docs/rules-impact-2026-10-09.md`](../rules-impact-2026-10-09.md), relu sur la… |
| 216 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 17 | ## Le fait (main après la 216) |
| 216 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 25 | `Disposal Expert`, `Overloaded Traveler`) — relevé complet au dossier de la 216… |
| 216 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 35 | ## Les textes changés que le code cite — chaque « change » de la 216, une… |
| 464.2.d | historique | `docs/tasks/task-217-accompagner-rup5.md` | 39 | \| <a id="t3-focus"></a>`#t3-focus` \| 466.2 (ex-464.2), 464.2.d disparue,… |
| 751.1 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 40 | \| <a id="t4-nouveaux-choix"></a>`#t4-nouveaux-choix` \| 751–753 (751.1… |
| 216 | historique | `docs/tasks/task-217-accompagner-rup5.md` | 65 | `src/Plugin/Riftbound/.agent/plateau.md#les-etiquettes-de-regle-en-dur` ; les… |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 3 | **Cadrée le 2026-10-10**, sur le cadrage d'entrée que la 215 a publié |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 7 | 191 → 193 pour UNL) ; part au merge de la 215. Numérotation **RUP5** partout… |
| 217 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 10 | 30 noms à mot-clef neuf (38 impressions) restent à la 217 ; aucun n'entre ici. |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 16 | \| Task \| Groupes de la 215 \| Cartes (impressions) \| Ce qui les réunit \| |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 22 | Cette task prend les deux groupes que la 215 donne comme les plus courts… |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 38 | Cinq textes, six impressions. Aucune liste de référence n'en joue une (le… |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 43 | **Une forme, deux cartes, et le site écrit par la 215** : « *the next unit you… |
| 219 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 72 | **Ce que le groupe laisse à la 219** : rien ; mais la lecture à l'offre d'une… |
| 215 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 73 | rester UNE, à trois charges utiles (mot-clef, permission, remise) — si la 215… |
| 211 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 99 | 383.2.a.1, 423, 429, 194.1.c). Trois manques relevés par la 211 : (a) la pioche… |
| 219 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 133 | reliquat à jour (ce qui reste pour la 219 et la 220, avec les coûts relus) ;… |
| 220 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 133 | reliquat à jour (ce qui reste pour la 219 et la 220, avec les coûts relus) ;… |
| 219 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 142 | morceau coûte plus que la task reste au reliquat avec son refus nommé et son… |
| 220 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 142 | morceau coûte plus que la task reste au reliquat avec son refus nommé et son… |
| 219 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 172 | location* ») ou sa Base. Quatre morceaux dont deux écrivent l'état, et un aveu… |
| 217 | historique | `docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md` | 286 | Les 38 autres refus de RAD sont les 30 noms à mot-clef neuf de la 217. |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 3 | **Cadrée le 2026-10-10**, sur le reliquat que la 218 a rendu |
| 215 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 7 | cadrage d'entrée de la 215 |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 9 | plus `Chronobreak` que la 218 lui a passé (son X est une forme de l'offre).… |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 9 | plus `Chronobreak` que la 218 lui a passé (son X est une forme de l'offre).… |
| 215 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 16 | **Une correction au cadrage d'entrée de la 215** : `Dragon Roost` (VEN 157) y… |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 32 | Cinq textes, sept impressions. Aucune liste de référence n'en joue une (la 218… |
| 211 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 68 | `#les-capacites-utilisees`, clefé par la source — la 383.3.e lue sur une… |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 89 | Quatre morceaux, relus par la 218 : (a) « *pay any amount of Power* » comme… |
| 220 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 135 | remontée d'écran de chaque nouvelle forme dans `plateau.md` ; le reliquat à… |
| 220 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 144 | dont un morceau coûte plus que la task reste au reliquat avec son refus nommé… |
| 220 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 150 | **258 / 1067 / 42** ([`#couverture-219`](#couverture-219)). `Chronobreak` garde… |
| 220 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 193 | `LimitedPlayDestination::BoundOrigin` ou sa Base ; un aveu CPU pour X. Au… |
| 218 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 205 | de mode ; une déclenchée exécutable compte « sans effet », comme `Zero Point… |
| 131.4 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 215 | — la remise d'Orianna est une passive, lue par la 383.3.e (« *once each turn*… |
| 217 | historique | `docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md` | 297 | Les 38 autres refus de RAD sont les 30 noms à mot-clef neuf de la 217. |
| 215 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 5 | la 215… |
| 218 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 6 | **plus `Chronobreak`**, que la 218 puis la 219 ont laissé avec son coût relu… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 6 | **plus `Chronobreak`**, que la 218 puis la 219 ont laissé avec son coût relu… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 8 | de la 219 (`main` `492f340d` : 258 / 1067 / 42, **RAD 25 · 110 · 42**) ; relevé… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 25 | Deux textes, trois impressions. Aucune liste de référence n'en joue une (la 219… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 41 | une durée liée à un fait de la source. CardAst **2.186 ou 2.187** selon ce que… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 78 | `AdditionalCost` `#declare-jamais-derive` tient — la 219 a tenu sans schéma… |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 92 | - pour Chronobreak : `CostClauseParser`, `AdditionalCost`… |
| 221 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 107 | - **T4** — la documentation : Livrée (écarts nommés ; **Neeko refusée par… |
| 217 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 109 | et les 30 noms de la 217) ; ligne de `database.md` si le schéma monte. |
| 217 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 117 | (Neeko, 221) et les 38 impressions de la 217. |
| 219 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 186 | mode compilé SANS choix. `Lady of Clockwork` est une déclenchée (la stance de… |
| 218 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 277 | Le reliquat de RAD comptait **11 noms, 15 impressions** au cadrage de la 218.… |
| 217 | historique | `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md` | 292 | Les **38 autres refus** de RAD sont les **30 noms à mot-clef neuf** de la 217… |
| 217 | historique | `docs/tasks/task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md` | 68 | ADR (la décision du format), CardAst +1 (la règle de construction classée). À… |
| 220 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 6 | Part au merge de la 220 (`main` `ff0a7070` : 258 / 1070 / 39, **RAD 25 · 113 ·… |
| 216 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 14 | **Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au… |
| 218 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 39 | une permission de pose pour un GEAR (`GrantedPermission::PlayToAnyBattlefield`… |
| 220 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 46 | deploy* ») : la 220 vient d'élargir le rappel de la 323.6 à tout gear non-unité… |
| 220 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 47 | (`Cleanup` `#le-gear-qui-cesse-detre-une-unite`, écart n°7 de la 220) —… |
| 209 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 51 | ADVERSAIRE à sa Location (`GameEvent::Held` crie depuis la 209 ; le sujet est «… |
| 220 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 80 | \| The Ball \| 146 \| gear \| `deploy` \| « *[Ganking] (While this is a unit… |
| 220 | historique | `docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md` | 318 | dans le worktree de la task, sur `aa8d2956` et avant toute écriture ; il égale… |
| 222 | historique | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` | 5 | puis Disarm, puis Show Off). Part au merge de la 222 (`main` `318a1168` : 260 /… |
| 216 | historique | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` | 12 | **Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au… |
| 222 | historique | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` | 74 | 5. **La caractéristique** (831.3) : `hasKeywordIds` lit déjà tout mot-clef… |
| 222 | historique | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` | 78 | ## Le fait — RELEVÉ (main `318a1168`, publié par la 222 ; à refaire au… |
| 222 | historique | `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md` | 324 | « avant » est pris dans le worktree sur `9c51fad5`, avant toute écriture, et… |
| 223 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 5 | Disarm — [223](task-223-disarm-l-attack-trigger-a-valeur-sommee.md) —, puis… |
| 216 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 14 | **Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au… |
| 223 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 93 | ## Le fait — RELEVÉ (main `a8ab4a7e`, publié par la 223 `#releve-show-off` ; à… |
| 223 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 119 | une tolérance de grammaire (un mot sans sens n'a pas de forme à tolérer, à… |
| 223 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 121 | 4. **Les deux tests témoins changent de carte** (la stance de l'écart 10 de la… |
| 222 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 123 | spell, 2 E 1 P, `unparsed_context:kill`, refus nommé de la 222)** la remplace —… |
| 224 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 294 | 16. **La 224 a été REBASÉE sur l'import de 15 cartes Radiance** (`main`… |
| 224 | historique | `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md` | 386 | la 224 : leur raison est relue sur la carte, et leur coût n'est qu'une… |
| 216 | historique | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md` | 12 | **Ce n'est pas une task de carte, c'est une task de RÈGLE.** La 216 a installé… |
| 216 | historique | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md` | 20 | qui cite encore l'ancien texte ou un numéro d'avant la 216. Code générique, ADR… |
| 464.2.d | historique | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md` | 39 | **Le fait, relu.** La 464.2.d (« *The Attacker gains Focus* ») a disparu ;… |
| 223 | historique | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md` | 46 | façon depuis la 223 : « *rien ne se déclenche sur une désignation* » —… |
| 216 | historique | `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md` | 182 | avec la mesure qui le prouve ; les docblocks sans un numéro d'avant la 216 ;… |
| 225 | historique | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md` | 11 | **C'est une task de RÈGLE, comme la 225** : même discipline (relire, un test… |
| 751.1 | historique | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md` | 38 | remake* » ; elle dit désormais le **contraire** — tout se refait, même à… |
| 225 | historique | `docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md` | 40 | **niée** (l'issue de la 225, `InstructionOutcome::Negated`), là où le moteur «… |
| 221 | historique | `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md` | 394 | ils restent valides tant que la 221 n'est pas livrée. |
| 477.3.d | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 41 | \| Might Bonus des Equipment (137, 477.3.d) \| 40 cartes, schéma 2.151… |
| 477.3.e | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 56 | hausses avant les baisses, 477.3.e), 476 le point fixe (« *applied repeatedly… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 57 | 477.3.b le **snapshotting** d'une limitation, 478-479 la **dépendance**, 480 le… |
| 480.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 58 | (« *not rote values* », relatif, perdu quand le texte devient Inactive — 480.2). |
| 477.3.d | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 64 | - **137 / 477.3.d** Might Bonus, appliqué dans Arithmetic tant qu'attaché. |
| 464.2.c.3.a | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 68 | écrivain (464.2.c.3.a). |
| 480.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 148 | la 480, qui « *n'est pas une valeur* » mais un ordre : l'ordre de la liste… |
| 477.3.e | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 149 | résolveur le lit dans l'ordre de la 477.3.e (hausses puis baisses). **Schéma… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 153 | **limitation** (« *to a max* », « *to a min* » — le snapshotting 477.3.b lève,… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 164 | ### Tranche 4 — `grant_keyword` (couche Ability, 477.2) et le point fixe de la… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 261 | - une limitation (477.3.b) **lève** ; un test daté le verrouille ; |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 267 | - la dépendance (478-479) et le snapshotting (477.3.b) — sans producteur, ils… |
| 477.3.d | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 270 | - le Might Bonus des Equipment (137, 477.3.d) — derrière le handler `attach`… |
| 464.2.c.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 430 | \| **464.2.c.3** — les unités présentes sont désignées à l'ouverture du Combat… |
| 464.2.c.3.a | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 442 | - **`CombatProcess::open()` lisait la 464.2.c.3.a comme si elle couvrait tout… |
| 464.2.c.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 443 | défaut le plus intéressant de la tranche. La 464.2.c.3 dit que les unités… |
| 465.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 446 | Step, donc la 465.2 sommait la Might d'unités **sans désignation**. |
| 465.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 450 | était donc juste **à un moment près** — et la 465.2 dit « *using their current… |
| 477.3.e | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 477 | - **l'ordre de la 477.3.e est LU alors qu'il ne trie rien.** Assault et Shield… |
| 465.2.c | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 553 | (465.2.c) et non le Might. Vingt cartes du corpus le portent, il est désormais… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 557 | Ability de la 477.2, elle arrive à la tranche 4, et `unsupported_node:… |
| 477.3.e | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 594 | \| `EffectLayer` (477), `ModifierOperation` (477.3.e), `EffectDuration`… |
| 477.3.e | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 600 | \| `LayersResolver` applique les deux sous-couches de la 477.3.e, et **borne à… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 620 | soit une Game Action `4xx`, alors que celle d'un modificateur est la 477.3. D'où |
| 143.2.b.1 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 623 | - **La 143.2.b et la 143.2.b.1 disent deux choses opposées, et il faut les… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 630 | - **La limitation de la 477.3.b EST représentable au corpus, et c'est une… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 734 | - **le snapshotting (477.3.b), la dépendance (478-479), le point fixe (476) et… |
| 480.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 735 | (480.2)** — les quatre sont sans producteur, aucun n'a de branche dans le… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 745 | - **la couche Trait (477.1) et la couche Ability (477.2)** restent refusées par… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 819 | donc une **entrée** du calcul de la 477.3, au même titre que `damage` (417.1.b)… |
| 426.1.b.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 902 | - **la 426.1.b.2** (« *Some effects may grant a Game Object permission to be… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 927 | **`grant_keyword` (couche Ability, 477.2) et le point fixe de la 476.** La… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 928 | première dont le résolveur lise **deux** couches dans l'ordre du règlement : la… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 929 | mots-clefs un objet **a**, la 477.3 les somme à la désignation qui les rend… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 937 | \| `EffectLayer::Ability` (477.2) — la seconde couche, et l'ordre des `case`… |
| 480.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 958 | alors que la 480.3 en veut un pour tous les effets. Ce qui sépare les deux… |
| 476.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 965 | couche Ability a bougé entre les deux, ce qui est exactement ce que la 476.3… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1083 | - **Le snapshotting (477.3.b), la dépendance (478-479), la couche Trait (477.1)… |
| 480.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1084 | perdu (480.2)** — les quatre sont sans producteur et n'ont **aucune branche**… |
| 465.2.c | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1091 | (465.2.c), un Kill de fin de tour (816), une seconde résolution ; |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1093 | - **`restrict_permission` (54 nœuds) et `ignore_keyword`** — la 477.2 nomme… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1122 | \| **ce qu'elle livre** \| la couture, vide \| Assault / Shield (807, 814) \|… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1122 | \| **ce qu'elle livre** \| la couture, vide \| Assault / Shield (807, 814) \|… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1156 | \| une limitation (477.3.b) **lève** ; un test daté le verrouille \| tranche 2… |
| 476.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1162 | passages. Ce qui reste non écrit est ce que la 476.2 suppose (une couche qui… |
| 477.3.b | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1173 | \| le **snapshotting** (477.3.b) \| `modifier:limited`, 16 nœuds \| lire la… |
| 477.3.d | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1176 | \| le **Might Bonus** des Equipment (137, 477.3.d) \|… |
| 465.2.c | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1209 | nommément, parce qu'il change l'**assignation** des dégâts (465.2.c) et non le… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1217 | arithmétique à durée (477.3). C'est la **première** fois depuis la task-16 que… |
| 477.3.e.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1228 | \| `Moonlight Affliction` (unl-066-219) \| `-10 [M] this turn` — la **première… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1303 | (477.2) et le point fixe de la 476. **Une seule carte entre**, huit changent de… |
| 422.1.a | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1585 | `awaiting.detail` est **absent** chez lui (108.7, 422.1.a). C'est la première… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1632 | **écrits le même jour** (`LayersResolver` `#ability`, `#point-fixe`) : la… |
| 464.2.c.1 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1651 | son contrôleur, **qui le conteste** (190.3.a.1 / 464.2.c.1 — l'index et pas un… |
| 477.3 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1674 | 477.3), donc la **Might servie change** —… |
| 477.2 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1684 | remontée.** Un mot-clef accordé (« *Give a unit [Assault 3] this turn* »,… |
| 464.2.c.1 | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1747 | - **`contestedBy` est l'index du siège et pas un booléen** : la 464.2.c.1 en… |
| 422.1.a | historique | `docs/tasks/task-23-layers-resolver-la-might-derivee.md` | 1753 | `detail` de la 422.1.a, qui se tait devant un siège parce que ses candidates… |
| 228 | historique | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md` | 200 | colonnes « avec effet » / « sans effet » se lisent au relevé, comme la 228 et… |
| 229 | historique | `docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md` | 200 | colonnes « avec effet » / « sans effet » se lisent au relevé, comme la 228 et… |
| 230 | historique | `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` | 5 | refait au lancement**, sur ce que la 230 aura rendu (attendu : RAD à 7… |
| 230 | historique | `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` | 6 | libres après la 230 (mergée `cd7649ba`, 2026-10-14, qui a pris le schéma 1.106)… |
| 230 | historique | `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` | 9 | si elle doit survivre à un snapshot) ; l'ADR 0154 les porte. **Les trois ⚖️… |
| 228 | historique | `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` | 110 | de la 228, la file des jeux limités de `limitedPlayEachBanished()`), rien ne… |
| 229 | historique | `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md` | 241 | payeur reste celle de la 229 ⚖️ n°2. Deflect (809) : vérifié présent à… |
| 231 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 5 | d'entrée se refait au lancement**, sur ce que la 231 aura rendu (attendu : RAD… |
| 231 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 6 | numéros libres après la 231 : **ADR 0155, schéma d'état 1.107 si la 231 ne l'a… |
| 231 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 6 | numéros libres après la 231 : **ADR 0155, schéma d'état 1.107 si la 231 ne l'a… |
| 230 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 6 | numéros libres après la 231 : **ADR 0155, schéma d'état 1.107 si la 231 ne l'a… |
| 231 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 10 | (Raulnet, 2026-10-15, pendant la 231 — `#arbitrages-232`) : n°1 **A** (la 144.3… |
| 232 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 171 | (« 232 bis »), auquel cas la 232 livre T1, T3, T4 et nomme B. |
| 232 | historique | `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md` | 184 | `AppliesOptionalEntryStatePolicy`. Mécanisme et décision découplés (ADR 0065) :… |
| 232 | historique | `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md` | 12 | zéro JS), affectée à `opus-moteur` en worktree, **lancée au merge de la 232**… |
| 232 | historique | `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md` | 250 | ## ⚖️ — les cinq tranchés (Raulnet, 2026-10-15, au merge de la 232) |
| 233 | historique | `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md` | 492 | référence de la task-171 (0-30 / 22 127) n'est plus celle de main, qui rend 22… |
| 234 | historique | `docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md` | 499 | que le parcours du cadrage ne voyait pas (le fait fondateur de la 234). Les… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 3 | **Cadrée le 2026-10-14** (Raulnet, le soir même du cadrage de la 233 : « *la… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 8 | de filtre, un écran), affectée à `opus-moteur` en worktree, **en file APRÈS la… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 9 | premier « avant » : le relevé de la 233 est fait, et l'outil est plus complet… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 10 | la facette expose alors aussi la famille `replay:` et les `alternatives` que la… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 12 | inchangé** ; **aucun schéma d'état**. La 233 garde **ADR 0156** et l'index… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 14 | Le fait qui la fonde est arrivé deux fois le même soir : le relevé de la 233,… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 25 | `EffectZoneMap`) : **82 clefs `provides`, 64 `requires`** depuis la 233 (index… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 26 | cadrage), plus le champ `selfReplays` (29 cartes qui se déplacent elles-mêmes,… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 88 | **Lignes relevées au cadrage, AVANT la 233** : `InteractionIndexBuilder` a… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 123 | Anvil → `listen:left_board` (les `alternatives`, que la 233 a mises dans… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 126 | Wonders → `verb:replay` sur la route main, tel que la 233 l'a écrit (la famille… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 145 | `fills:` (égalité attendue verbe par verbe, un écart nommé) ; le relevé que la… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 147 | et les comptes de `replay:` tels que la 233 les a livrés : `replay:hand:self`… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 155 | ## ⚖️ — tranchés d'AVANCE au lancement (2026-10-15, au merge de la 233) |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 177 | l'index inversé) pour que la 233 puisse le lire si elle en a besoin. |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 183 | libellée (`/cards` seulement si le ⚖️ n°2 est rouvert) ; le relevé publié par… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 334 | ### T4 — le relevé de la 233 rejoué PAR LE FILTRE |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 342 | \| Relevé de la 233 \| Critères \| Le filtre (impressions / noms) \|… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 357 | **Lu contre le relevé de la 233 (`#releve-dentree-233`)** : |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 365 | `card_played` est une `alternative` (« *or I'm played from [Hidden]* ») que la… |
| 233 | historique | `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md` | 369 | Herd en effet), égal au « *dont 2 sur SOI* » de la 233. |
| 464.2.c.1.a | historique | `docs/tasks/task-24-smart-pass-showdown.md` | 53 | - 463-466 (les Steps de Combat ; 464.2.c.1.a / 464.2.d le Focus de l'Attaquant)… |
| 464.2.d | historique | `docs/tasks/task-24-smart-pass-showdown.md` | 53 | - 463-466 (les Steps de Combat ; 464.2.c.1.a / 464.2.d le Focus de l'Attaquant)… |
| 464.2.d | historique | `docs/tasks/task-24-smart-pass-showdown.md` | 158 | donné à l'Attaquant (464.2.d) puis tourne entre deux tâches imposées. |
| 465.1 | historique | `docs/tasks/task-24-smart-pass-showdown.md` | 277 | fenêtre. Les Steps 2 et 3 n'y tombent jamais — la 465.1 et la 466.2 en font des… |
| 465.1 | historique | `docs/tasks/task-24-smart-pass-showdown.md` | 535 | Combat, 60 Combats sur 30 parties CPU vs CPU. Les Steps 2 et 3 n'y tombent… |
| 297.00 | historique | `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md` | 471 | `memory-limit.ini` non touché) : 3 539 tests, « Memory: 297.00 MB », 4 min 2 s,… |
| 477.3 | historique | `docs/tasks/task-25-became-mighty.md` | 36 | active un `[Assault X]` — 807.1.d.1), la résolution d'un `modifier` (477.3), la… |
| 477.2 | historique | `docs/tasks/task-25-became-mighty.md` | 37 | (703) et un mot-clef accordé (477.2). `#became-mighty-relu` le dit en toutes… |
| 323.14 | historique | `docs/tasks/task-25-became-mighty.md` | 107 | 323.14. Deux raisons de règle : la 323.2 pose les désignations qui activent un… |
| 466.7.a | historique | `docs/tasks/task-25-became-mighty.md` | 141 | la 323.2 (elle passe à 5), et ne crie pas au Step suivant ; à la fin du Combat… |
| 476.3 | historique | `docs/tasks/task-25-became-mighty.md` | 222 | - **« *is Mighty* » comme condition** (708, `Fiora, Victorious` de la 476.3 : «… |
| 464.2.c.3.a | historique | `docs/tasks/task-25-became-mighty.md` | 330 | `Showdown::ATTACKER` à la main : la 323.2 est le **seul** écrivain des… |
| 476.3 | historique | `docs/tasks/task-25-became-mighty.md` | 430 | 476.3) reste `unsupported_ability: static` ; |
| 426.1.b.2 | historique | `docs/tasks/task-26-spend-buff.md` | 94 | - la 426.1.b.2 (plusieurs Buffs) — sans producteur, le booléen reste ; |
| 426.1.b.2 | historique | `docs/tasks/task-26-spend-buff.md` | 289 | - **la 426.1.b.2** (« *permission to be Buffed multiple times* ») — sans… |
| 477.3 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 35 | - Règlement : 355.9.b (« *here* »), 477.3 (le `modifier`), 143.2 (Might). |
| 464.2.c.3 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 348 | # `gains_attacker_designation` et `gains_defender_designation` (464.2.c.3) sur… |
| 469.1 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 367 | # (2026-08-26) : `conquered` (469.1) et `combat_won` (466.3) — les douzième et… |
| 466.3 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 367 | # (2026-08-26) : `conquered` (469.1) et `combat_won` (466.3) — les douzième et… |
| 466.3.c | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 378 | # LOCALITÉ (466.3.c : ce sont les objets qui HÉRITENT du fait), les… |
| 444.2.c | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 675 | # — même genre, même `detail` {energy, power}, mêmes `add:` de la 444.2.c —… |
| 465.2.c | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 751 | # `[Tank]` (815) CHANGE L'ASSIGNATION DES DÉGÂTS (465.2.c) ET NON LE MIGHT, la… |
| 439.2.b | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 779 | # 439.2.b dit qu'un objet créé « is not played », donc ni Chain ni Process of… |
| 477.3 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 909 | # (« Give a unit +2 [M] this turn », 477.3), donc CINQ sorts entrent (12 → 17,… |
| 477.2 | historique | `docs/tasks/task-27-en-garde-then-an-additional.md` | 1004 | # task-23 (2026-08-25) : le nœud `modifier` de la couche **Ability** (477.2, «… |
| 465.2.c | historique | `docs/tasks/task-28-ganking-ambush.md` | 146 | 356.2.a.2 — task-29), `tank` (×20, une assignation 465.2.c — chantier Combat),… |
| 810.1.d | historique | `docs/tasks/task-28-ganking-ambush.md` | 262 | - **La 810.1.d et la 810.3 comme *référence*** : « *whether or not a unit has… |
| 406.4 | historique | `docs/tasks/task-29-capacites-activees.md` | 206 | `ChainProcess::finalize()` ouvre la fenêtre de la 406.4, et… |
| 402.3 | historique | `docs/tasks/task-29-capacites-activees.md` | 268 | - **la 402.3** — « *If legal options are not available for an **Activated… |
| 410.1 | historique | `docs/tasks/task-29-capacites-activees.md` | 339 | la 410.1 ne sépare pas. L'aveu est écrit sur `FirstPlayThenFirstMovePolicy`… |
| 402.3 | historique | `docs/tasks/task-29-capacites-activees.md` | 351 | - **la 402.3** (aucune option légale → l'activation n'est pas légale) — écrite… |
| 428.1.a.1 | historique | `docs/tasks/task-29-capacites-activees.md` | 374 | `exhaust` (414), `kill` (428.1.a.1) et `spend_buff` (702.2.b) — et la frontière… |
| 422.1.a | historique | `docs/tasks/task-29-capacites-activees.md` | 387 | est avant le paiement, la 422.1.a pendant une *résolution*). |
| 414.1.b | historique | `docs/tasks/task-29-capacites-activees.md` | 406 | n'est offerte **qu'une fois par tour** — 414.1.b la refuse une seconde fois, et… |
| 406.4 | historique | `docs/tasks/task-29-capacites-activees.md` | 591 | donc le paiement (404), la fenêtre qui suit (406.4), la résolution et la… |
| 477.3 | historique | `docs/tasks/task-29-capacites-activees.md` | 848 | C'est la première entrée du calcul de la 477.3 qui ne se lise pas sur l'objet… |
| 434.4.a | historique | `docs/tasks/task-29-capacites-activees.md` | 878 | 434.4.a que le changement de location d'une attache « *is not a Move* », donc… |
| 428.1.a.1 | historique | `docs/tasks/task-29-capacites-activees.md` | 1065 | `exhaust` (414), `kill` (428.1.a.1), `spend_buff` (702.2.b) — en **identifiants… |
| 422.1.a | historique | `docs/tasks/task-29-capacites-activees.md` | 1070 | pour une carte, dont le coût n'a que des ressources. C'est la stance du… |
| 477.2 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 79 | Il n'est ni un mot-clef (477.2) ni un effet à durée (477.3) : il vaut tant que… |
| 477.3 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 79 | Il n'est ni un mot-clef (477.2) ni un effet à durée (477.3) : il vaut tant que… |
| 477.3.e | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 146 | **Aucun négatif** : le rangement par signe de la 477.3.e est écrit quand même… |
| 434.1.f | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 248 | 434.1.f (« *Attaching a card to a new Top-Most Card will cause it to Detach* »)… |
| 434.4.a | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 260 | la 434.4.a que ce changement de location « *is not a Move* ». |
| 477.3.e | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 264 | seule qui ait besoin du plateau ; rangée par **signe** entre les deux… |
| 355.2.a.1 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 289 | rien n'attachait : une unité peut entrer à sa Base (355.2.a.1) et y être… |
| 434.1.g | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 349 | commit** (`#grain-action`). Elle rend un **booléen** : la 434.1.g et la 434.1.h… |
| 434.1.h | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 349 | commit** (`#grain-action`). Elle rend un **booléen** : la 434.1.g et la 434.1.h… |
| 434.4 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 353 | - **La 434.4 sans passer par `StandardMove`** — « *its location becomes the… |
| 434.4.a | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 354 | Top-Most Card* », suivi de « *This is not a Move* » (434.4.a). Aucun… |
| 477.3 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 380 | `RiftboundBattlefieldView` `#might` le fait depuis la task-23. Un `+2 [M] this… |
| 477.3 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 645 | turn` (477.3) ou un compteur de Buff (703) posés sur une unité **à sa Base**… |
| 355.2.a.1 | historique | `docs/tasks/task-30-attach-equipment-might-bonus.md` | 755 | entrer à sa Base (355.2.a.1) et y être équipée, donc la question s'y pose à… |
| 464.2.c | historique | `docs/tasks/task-31-card-scorer.md` | 119 | `contested_battlefield` (190.3.a.1), `exhausted` (414.1), `in_combat` (464.2.c), |
| 410.1 | historique | `docs/tasks/task-31-card-scorer.md` | 123 | **Trois politiques qui notent**, une par genre — `BestScoreMainPhasePolicy`… |
| 422.1.a | historique | `docs/tasks/task-31-card-scorer.md` | 124 | `BestScoreTargetPolicy` (355.8), `BestScoreChoicePolicy` (422.1.a) — derrière… |
| 464.2.c | historique | `docs/tasks/task-31-card-scorer.md` | 298 | \| `attack_threshold` \| `in_combat` (464.2.c) \| le seuil au-delà duquel le… |
| 422.1.a | historique | `docs/tasks/task-31-card-scorer.md` | 618 | du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`),… |
| 464.2.c | historique | `docs/tasks/task-31-card-scorer.md` | 664 | > `exhausted` (414.1), `in_combat` (464.2.c), `energy_cost` (163.1), — depuis… |
| 464.2.c | historique | `docs/tasks/task-31-card-scorer.md` | 711 | > **deux seulement sont des nombres** : `attack_threshold` est posé sur… |
| 422.1.a | historique | `docs/tasks/task-31-card-scorer.md` | 758 | du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`) ; |
| 464.2.c | historique | `docs/tasks/task-31-card-scorer.md` | 814 | `attack_threshold` est posé sur `in_combat` (464.2.c, « à quel point ce profil… |
| 422.1.a | historique | `docs/tasks/task-32-plateau-activer-equiper.md` | 98 | Battlefield), défausser quand une question de la 422.1.a est ouverte, reprendre… |
| 434.1.b.1 | historique | `docs/tasks/task-32-plateau-activer-equiper.md` | 300 | 702.3 borne un compteur à un, la 434.1.b.1 ne borne pas le nombre d'attachés («… |
| 805.1.a.1 | historique | `docs/tasks/task-32-plateau-activer-equiper.md` | 568 | pour celui-là. Et la seconde entrée n'existe **que si le pool peut payer le… |
| 422.1.a | historique | `docs/tasks/task-32-plateau-activer-equiper.md` | 581 | **Et `choice` (422.1.a) n'y figure jamais**, ce qui n'est pas un oubli : les… |
| 422.1.a | historique | `docs/tasks/task-35-conditional-execute.md` | 267 | - **une branche qui fait choisir dans une main** (422.1.a) — une suspension… |
| 422.1.a | historique | `docs/tasks/task-37-move-completed.md` | 8 | écoute son propre déplacement cesse d'être retenu, la question de la 422.1.a… |
| 422.1.a | historique | `docs/tasks/task-37-move-completed.md` | 24 | exécuter **entièrement** depuis la 7b (le `discard` suspend et pose la question… |
| 434.4.a | historique | `docs/tasks/task-37-move-completed.md` | 148 | origine, pas une sorte de Move), un **gear emporté qui ne crie PAS** (719.3.a,… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 20 | 422.1.a. (discard : the performing player chooses, may use Private Information) |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 39 | contrôleur (422.1.a) et non un geste de la source. |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 59 | quels ; **`discard N`** pose la question de la 422.1.a (l'attente `choice`,… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 130 | la question de la 422.1.a, posée au même siège et répondue par la même action… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 242 | \| \| demi-tours \| victoires \| cartes \| taps \| pas \| choix 422.1.a \|… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 407 | \| \| demi-tours \| victoires \| cartes \| taps \| pas \| choix 422.1.a \|… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 450 | **Rien d'autre n'a bougé, et c'est le résultat de forme** : même règle citée… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 494 | > de CSS : la question du coût de base est celle de la 422.1.a, donc… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 505 | bouge, sa capacité pose la question de la 422.1.a, on y répond par le glissé… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 532 | c'est la même question, posée au même siège, par la même règle 422.1.a. Ce qui… |
| 422.1.a | historique | `docs/tasks/task-39-cout-de-base-declenchee.md` | 540 | **Le vocabulaire d'`unplayable` gagne un motif avec elle** : `awaiting_choice`… |
| 464.2.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1 | # Task 40 — les émetteurs de COMBAT (464.2.c, 466.3, 469.1) et la cible d'une… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1 | # Task 40 — les émetteurs de COMBAT (464.2.c, 466.3, 469.1) et la cible d'une… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1 | # Task 40 — les émetteurs de COMBAT (464.2.c, 466.3, 469.1) et la cible d'une… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 15 | 464.2.c.3. The attacker and defender gain the Attacker or Defender designation… |
| 464.2.c.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 18 | 464.2.c.3.a. If a Unit … becomes present at this Battlefield after this moment,… |
| 466.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 24 | 466.3.a. A Player has won a combat if they received either the attacker or… |
| 466.3.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 26 | 466.3.c. Units at this battlefield inherit the same combat result as their… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 27 | 466.3.d. There is "No Result" if units were recalled during step 3d …, if both… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 29 | 469.1. Conquer: A player gains Control of a Battlefield they did not yet Score… |
| 466.5.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 30 | 466.5.d. Establishing Control results in a Conquer… 348.2.a.1 : le même Conquer… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 38 | résultat de la 466.3 depuis les unités restantes, et `conquer()` est le point… |
| 466.5.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 39 | chemins (466.5.d et 348.2.a.1). Aucun ne **crie**. C'est le cas 1 de… |
| 464.2.c.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 41 | l'adversaire attaque, 464.2.c.1), donc elles sont **refusées** aujourd'hui, pas… |
| 466.3.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 54 | \| `combat_won` \| **11** \| `any/any`+`controller` 5 (« *When you win a… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 70 | un fait de JOUEUR.** La 469.1 parle d'un player, la 466.3.c dit que « *Units at… |
| 466.3.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 70 | un fait de JOUEUR.** La 469.1 parle d'un player, la 466.3.c dit que « *Units at… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 88 | après), `Game/Combat/CombatProcess.php` (`open()` 464.2.c.3 pour les *joueurs*,… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 89 | 466.3 → `establishControl()` 466.5 → `conquer()` 469.1, `closeShowdown()`… |
| 466.5 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 89 | 466.3 → `establishControl()` 466.5 → `conquer()` 469.1, `closeShowdown()`… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 89 | 466.3 → `establishControl()` 466.5 → `conquer()` 469.1, `closeShowdown()`… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 101 | question de la 422.1.a — `SuspensionStage`, schéma 1.23 : le précédent exact de… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 109 | ### Tranche 1 — `gains_attacker_designation` et `gains_defender_designation`… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 114 | **Le joueur aussi** gagne la désignation (464.2.c.3, 383.4.e « *a Unit **or… |
| 464.2.c.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 131 | suivant ne recrie pas ; une unité posée au Battlefield **pendant** le Combat,… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 137 | ### Tranche 2 — `conquered` (469.1) et `combat_won` (466.3) |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 137 | ### Tranche 2 — `conquered` (469.1) et `combat_won` (466.3) |
| 466.5.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 139 | 1. **`conquered`** émis dans `CombatProcess::conquer()` — le point unique des… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 141 | Final Point est-il encore un Conquer ? la 469.1 dit « *gains Control* », pas «… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 145 | 2. **`combat_won`** émis dans `resolveCombat()` à l'étape 466.3, donc **après**… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 146 | (les morts et les rappelés de 3d ne participent pas, 466.3.d) et **avant** la… |
| 466.5 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 146 | (les morts et les rappelés de 3d ne participent pas, 466.3.d) et **avant** la… |
| 466.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 146 | (les morts et les rappelés de 3d ne participent pas, 466.3.d) et **avant** la… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 149 | « No Result » de la 466.3.d ne crie rien ; `combat_lost` n'a aucune écoutante… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 150 | 3. **Ordre dans la file** (383.3.d.1) : `combat_won` avant `conquered` (466.3… |
| 466.5 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 150 | 3. **Ordre dans la file** (383.3.d.1) : `combat_won` avant `conquered` (466.3… |
| 465.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 185 | le Combat Damage Step (336, 465.1 attend une Chain vide — l'agent le vérifie… |
| 466.3.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 236 | objets qui *héritent* du fait, 466.3.c) ; `sourceInstanceId` reste la localité… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 240 | les participants sont lus à l'instant du fait (une unité rappelée en 3d n'y est… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 423 | **`conquered` (469.1) et `combat_won` (466.3) ont leur émetteur** — les… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 423 | **`conquered` (469.1) et `combat_won` (466.3) ont leur émetteur** — les… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 474 | \| 470 / 469.1 — déjà scoré ce tour \| « *a Battlefield they did not yet… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 480 | `establishControl()` a posé le contrôleur —, donc le fait de la 469.1 est… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 485 | La 466.3.d : « *There is "No Result" if **units were recalled during step 3d of… |
| 466.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 490 | **Et la 466.3.a se lit sur le `Showdown` et jamais sur les unités** : le camp… |
| 464.2.c.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 493 | les porte (464.2.c.1 → 466.7) est exactement celui où la 466.3 les demande. |
| 466.7 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 493 | les porte (464.2.c.1 → 466.7) est exactement celui où la 466.3 les demande. |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 493 | les porte (464.2.c.1 → 466.7) est exactement celui où la 466.3 les demande. |
| 466.3.b | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 495 | ### ⚠️ `combat_lost` (466.3.b) n'est PAS écrit, et c'est une décision |
| 466.3.b | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 500 | dans deux vocabulaires fermés. La 466.3.b est le complément exact de la… |
| 464.2.c.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 520 | un renfort qui arrive après l'ouverture (464.2.c.3.a) est un **second** lot… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 551 | 422.1.a, pour deux graines de longueur différente et aucun changement de… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 603 | \| aux deux sièges ? \| **oui** — ce qui a déclenché est public (328), à… |
| 465.2 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 641 | un contre un, la 465.2 fait se tuer mutuellement les deux unités et la 466.3.d… |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 641 | un contre un, la 465.2 fait se tuer mutuellement les deux unités et la 466.3.d… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 687 | même identifiant composé. C'est le mouvement que la task-39 avait fait pour… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 828 | → le Cleanup désigne (464.2.c.3) → la capacité est **Pending** →… |
| 465.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 841 | `CombatProcess::outstanding()` se tait tant qu'un item est sur la Chain (336,… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1094 | \| `Jinx Champion Deck Origin` / `Garen Proving Grounds` \| 30 \| **12… |
| 465.2 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1115 | \| **2+ Deathknell qui meurent ensemble** (`Watchful Sentry`, `Ruined Rex`,… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1192 | (464.2.c.3, 383.4.e/f).** `Cleanup::assignCombatDesignations()` crie quand une… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1258 | **ET 19 ET 94 DEPUIS LE 2026-08-26 — task-40, tranche 2, `conquered` (469.1) et… |
| 466.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1259 | (466.3).** Ce sont les douzième et treizième émetteurs de `GameEvent`, et à la… |
| 466.3.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1288 | `#participants` porte : la source reste la **localité** (466.3.c dit que ce… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1302 | \| 470 / 469.1 — déjà scoré ce tour \| « *a Battlefield they did not yet… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1308 | est appelée, donc le fait de la 469.1 est accompli dans les deux branches |
| 466.3.d | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1312 | **⚠️ ET « NO RESULT » A TROIS CAUSES ET NON DEUX** (466.3.d) : « *if **units… |
| 466.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1316 | premier** pour ça. Et la 466.3.a se lit sur le `Showdown` (schéma 1.13) et… |
| 466.3.b | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1319 | **`combat_lost` (466.3.b) n'est PAS écrit**, et c'est une décision : aucune… |
| 464.2.c.3.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1334 | dérivation : un renfort qui arrive après l'ouverture (464.2.c.3.a) est un… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1419 | 0 Burn Out, 0 choix de la 422.1.a. |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1453 | 30 Conquers sur 30 parties, donc le cri de la 469.1 **part** trente fois — et… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1463 | 0 Burn Out, 0 choix de la 422.1.a. |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1476 | \| `Zed Champion Deck` / `Garen Proving Grounds` \| demi-tours \| victoires \|… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1481 | **VINGT-DEUX pioches de plus, et vingt-deux questions de la 422.1.a avec… |
| 469.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1487 | **L'écart porte DEUX causes indissociables, et c'est nommé plutôt que masqué**… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1569 | même (`first_legal_target`). C'est le mouvement que la task-39 a fait pour… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1632 | sièges : ce qui a déclenché est public (328), à l'inverse du `detail` de la… |
| 464.2.c | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1659 | **désignations 464.2.c** ont leur émetteur, donc elles ne sont plus un cas 3… |
| 464.2.c.1 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1661 | lisible des trois — « *on défend parce que l'adversaire attaque* » (464.2.c.1)… |
| 464.2.c.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1704 | d'une carte jouée en Main Phase ; celle-ci naît d'une désignation d'Attacker… |
| 422.1.a | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1845 | - **il est servi aux DEUX sièges**, comme `chain` et à l'inverse du `detail` de… |
| 402.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1880 | ### La 402.3 n'avait aucun producteur, et c'est un PLANTAGE qui l'a dit… |
| 402.3 | historique | `docs/tasks/task-40-emetteurs-de-combat.md` | 1883 | 402.3. If legal options are not available for an Activated Ability, it is not… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 16 | 441.1.c. If a Game Object is instructed to be Empowered when it is already… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 31 | (441.1.a ↔ 702.3), un geste qui ne fait rien s'il est déjà posé (441.1.c ↔… |
| 441.1.c.1 | historique | `docs/tasks/task-41-empower.md` | 33 | producteur (441.1.c.1 ↔ 426.1.b.2). Ce qu'il a en plus : le geste est une… |
| 426.1.b.2 | historique | `docs/tasks/task-41-empower.md` | 33 | producteur (441.1.c.1 ↔ 426.1.b.2). Ce qu'il a en plus : le geste est une… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 72 | sinon (441.1.c) ; le handler d'effet `empower` (`unsupported_effect: empower` →… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 80 | 5. Tests : le geste, l'idempotence (441.1.c), le cri qui suit le geste, la… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 120 | et 441.1.c serait intenable (une liste accepte deux entrées). |
| 441.1.c.1 | historique | `docs/tasks/task-41-empower.md` | 140 | journal de tour, le ⚖️ n°2 de la task-35 rouvert un jour), la 441.1.c.1… |
| 441.1.b | historique | `docs/tasks/task-41-empower.md` | 160 | \| `CardInstance::empower()` \| 441.1.b, 441.1.c \| pose le statut, et **dit**… |
| 441.1.c | historique | `docs/tasks/task-41-empower.md` | 160 | \| `CardInstance::empower()` \| 441.1.b, 441.1.c \| pose le statut, et **dit**… |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 249 | de la 422.1.a). Le « avant » est pris sur le même commit, `src/` et `public/`… |
| 441.1.c.1 | historique | `docs/tasks/task-41-empower.md` | 262 | - **la 441.1.c.1** (Empower multiple) : nommée sur le champ, sans producteur.… |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 544 | \| `arithmetic:increase:might:self:permanent:constant` \| **15** \| oui (477.3)… |
| 477.2 | historique | `docs/tasks/task-41-empower.md` | 626 | \| `Shadow Fiend` (ven-014-166) \| « *I have [Assault 3]* » \| 477.2 \| |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 629 | \| `Ambessa, The Wolf` (ven-084-166, ven-084a-166) \| « *I have +3 [M]* » ⚠️… |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 631 | \| `Solari Sunhawk` (ven-122-166) \| « *I have +1 [M]* » ⚠️ artefact incomplet… |
| 477.2 | historique | `docs/tasks/task-41-empower.md` | 927 | \| `Shadow Fiend` (ven-014-166) \| « *I have [Assault 3]* » \| 477.2 \| |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 930 | \| `Ambessa, The Wolf` (ven-084-166, ven-084a-166) \| « *I have +3 [M]* » \|… |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 932 | \| `Solari Sunhawk` (ven-122-166) \| « *I have +1 [M]* » \| 477.3 \| |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 943 | » (477.3) **et** « *[Ganking]* » (477.2), et c'est le **type** qui les sépare —… |
| 477.2 | historique | `docs/tasks/task-41-empower.md` | 943 | » (477.3) **et** « *[Ganking]* » (477.2), et c'est le **type** qui les sépare —… |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 980 | \| `Zed Champion Deck` / `Garen Proving Grounds` \| demi-tours \| victoires \|… |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 1015 | 0 Burn Out, 0 choix de la 422.1.a. |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 1059 | 0 Burn Out, 0 choix de la 422.1.a. |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 1067 | \| `Zed Champion Deck` / `Garen Proving Grounds` \| demi-tours \| **victoires**… |
| 422.1.a | historique | `docs/tasks/task-41-empower.md` | 1081 | **⚠️ ET CE QUE LA MESURE NE MONTRE PAS EST L'ESSENTIEL DE LA TRANCHE.** Les 79… |
| 477.3 | historique | `docs/tasks/task-41-empower.md` | 1110 | (477.3) et « *[Ganking]* » (477.2), et c'est le **type** qui les sépare (⚖️ n°1… |
| 477.2 | historique | `docs/tasks/task-41-empower.md` | 1110 | (477.3) et « *[Ganking]* » (477.2), et c'est le **type** qui les sépare (⚖️ n°1… |
| 805.1.a.1 | historique | `docs/tasks/task-42-couts-additionnels.md` | 70 | **peut** couvrir le surcoût (`PaymentSolver` sur le coût total, 805.1.a.1 : le… |
| 805.1.a.2 | historique | `docs/tasks/task-42-couts-additionnels.md` | 71 | de l'unité, 805.1.a.2 : universel si sans domaine — le Power universel n'a… |
| 805.1.a.1 | historique | `docs/tasks/task-42-couts-additionnels.md` | 114 | que les runes Mind du balayage produisent (164.2.a). Le Power Fury de la… |
| 805.1.a.2 | historique | `docs/tasks/task-42-couts-additionnels.md` | 147 | `[Accelerate]` sont **toutes** des unités à **exactement un** domaine. Ni la… |
| 805.1.a.2 | historique | `docs/tasks/task-42-couts-additionnels.md` | 204 | Le Power **universel** comme source (163.2.b — sans producteur, donc la… |
| 477.2 | historique | `docs/tasks/task-42-couts-additionnels.md` | 255 | Ability (477.2) de porter un mot-clef que `GrantableKeywords` ne connaît pas —… |
| 444.2.c | historique | `docs/tasks/task-42-couts-additionnels.md` | 309 | - une cible qu'un **tap** rendrait payable **reste offerte**, parce que la… |
| 444.2.c | historique | `docs/tasks/task-42-couts-additionnels.md` | 335 | \| que le budget se borne au **pool** \| un humain perdrait une cible que la… |
| 422.1.a | historique | `docs/tasks/task-42-couts-additionnels.md` | 450 | \| `additional_cost:optional:discard` \| 4 \| 357.2 — un coût qui fait choisir… |
| 805.1.a.2 | historique | `docs/tasks/task-42-couts-additionnels.md` | 770 | **exactement un** domaine. Ni la 805.1.a.2 (« *If I have no domain … [A]* »,… |
| 444.2.c | historique | `docs/tasks/task-42-couts-additionnels.md` | 851 | cible qu'un **tap** rendrait payable reste offerte — la 444.2.c laisse taper au… |
| 422.1.a | historique | `docs/tasks/task-42-couts-additionnels.md` | 884 | 0 Burn Out, 0 choix de la 422.1.a. |
| 805.1.a.1 | historique | `docs/tasks/task-42-couts-additionnels.md` | 1144 | > Mind produisent (164.2.a) — le Power Fury de la 805.1.a.1 ne décide pas de la… |
| 805.1.a.1 | historique | `docs/tasks/task-42-couts-additionnels.md` | 1266 | peut couvrir le total (805.1.a.1), donc il n'y a pas de verdict à imprimer : «… |
| 363.x | historique | `docs/tasks/task-43-static.md` | 15 | 363. Passive Abilities … (363.x : apply as long as the source is on the board… |
| 477.2 | historique | `docs/tasks/task-43-static.md` | 17 | 477. Layers (477.1 Trait, 477.2 Ability, 477.3 Arithmetic). |
| 477.3 | historique | `docs/tasks/task-43-static.md` | 17 | 477. Layers (477.1 Trait, 477.2 Ability, 477.3 Arithmetic). |
| 477.3 | historique | `docs/tasks/task-43-static.md` | 24 | (807/814), les `ActiveEffect` à durée (477.3, 1.16), le Buff (703), le Might… |
| 477.3 | historique | `docs/tasks/task-43-static.md` | 61 | - 363, 477.3, 478-480, 141.1.a.1 (« *here* » = la Location), 740.2.a. |
| 477.3 | historique | `docs/tasks/task-43-static.md` | 210 | ### Tranche 2 — la source ARITHMETIC continue (477.3, 363) — **LIVRÉE… |
| 422.1.a | historique | `docs/tasks/task-43-static.md` | 404 | \| `Garen Proving Grounds` / `Zed Champion Deck` \| demi-tours \| victoires \|… |
| 477.2 | historique | `docs/tasks/task-43-static.md` | 425 | ### Tranche 3 — la couche ABILITY continue (477.2) — **LIVRÉE (2026-08-30)** |
| 464.2.c | historique | `docs/tasks/task-43-static.md` | 584 | côté, parce qu'**aucune unité de Base ne porte jamais l'attacker designation**… |
| 477.3.b | historique | `docs/tasks/task-43-static.md` | 694 | (**13** occurrences), les montants dérivés (« *for each* », 479), le… |
| 477.3 | historique | `docs/tasks/task-43-static.md` | 768 | **ET 19 ET 124 DEPUIS LE 2026-08-30 — task-43, tranche 2, la passive AMIE (363,… |
| 477.2 | historique | `docs/tasks/task-43-static.md` | 860 | amie (477.2, 363).** C'est la **même** sixième source, qui gagne la moitié… |
| 422.1.a | historique | `docs/tasks/task-43-static.md` | 1073 | \| `Garen Proving Grounds` / `Zed Champion Deck` \| demi-tours \| victoires \|… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 145 | **Le vrai trou est la 402.3**, qui n'avait aucun producteur : un `[Equip]`… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 155 | \| `RiftboundTargetChoice` \| `satisfiableAbility()` /… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 156 | \| `RiftboundActivations` \| consulte la 402.3 **après** le coût et le moment,… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 165 | identique. C'est exact plutôt qu'étonnant : la 402.3 est une garde d'**offre**… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 187 | derrière un même code (355.8 et 402.3), ce que `RefusalCodeTest` autorise… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 192 | - **la portée de la 402.3 est l'OFFRE**, pas un contrôle continu : une cible… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 256 | qui ne développe pas n'a jamais d'unité amie quand un `[Equip]` se propose,… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 319 | l'offre (402.3, ci-dessous) ne touche que les `alternatives` du journal — pas… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 344 | activation sur trente parties une fois la 402.3 écrite, et la cause se lit dans… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 459 | 402.3. Après lui, `uniform` prend **zéro** activation — ce qui confirme l'écart… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 464 | unité amie n'est là quand un `[Equip]` se propose, donc la 402.3 le retire de… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 515 | ### La 402.3 n'avait aucun producteur — déménagé de `.agent/moteur.md` |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 549 | **402.3** et rend le code fermé `no_legal_target` : deux règles derrière un… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 552 | **Ce qu'il ne referme PAS, et c'est nommé** : la 402.3 est désormais lue **à… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 575 | ### ⚠️ La 402.3 a rendu un plateau pré-monté PÉRIMÉ, et personne ne l'a vu… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 588 | « *la portée de la 402.3 est l'OFFRE* » ci-dessus la décrit exactement. Ce qui… |
| 402.3 | historique | `docs/tasks/task-44-activer-dans-le-score.md` | 595 | qui redeviendrait périmé rougisse en nommant la 402.3. Détail : |
| 165.1 | historique | `docs/tasks/task-45-index-par-numero-de-regle.md` | 143 | `165. Rune Pools` n'a même pas de `165.1.`, donc sa ligne emprunte le `166.` —… |
| 431.2.c | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 20 | \| Docblocks du plugin (`src/Plugin/Riftbound/`) \| `rule 431.2`, `(363)`,… |
| 477.3 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 22 | \| `docs/tasks/task-*.md` (44 fichiers) \| tableau « Le fait », sections «… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 96 | le `.md` actuel où il insère une règle `431.6`, renumérote `432–435` en… |
| 422.1.a | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 179 | \| 2 \| **422.1.a** \| **220** \| le contrôleur désigne les cartes à défausser… |
| 472.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 235 | \| `472.x` \| **20** \| les **couches** — 473-480 aujourd'hui, 472 étant la… |
| 741.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 236 | \| `741.x` \| **12** \| « alone » / « in combat » — 740.2.a et 741 les portent… |
| 464.1.b | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 271 | définisse** (`mighty`, `return`). Un test garde le seul écart connu… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 310 | qu'un Set produit — insérer `431.6`, renuméroter `432-435` → `433-436`,… |
| 431.6 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 321 | \| **ajoutée** \| **225** numéros, dont **431.6**, en §5 « à tarifer » \| |
| 472.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 371 | numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée — `472.x`… |
| 741.x | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 372 | (20 occurrences, elles sont en 473-480 aujourd'hui), `741.x` pour « *alone* »… |
| 181.1 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 373 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 182.1.d | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 373 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 184.5 | historique | `docs/tasks/task-47-impact-d-un-diff-de-regles.md` | 373 | (12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 130 | genre, même `detail` `{energy, power}`, mêmes `add:` de la 444.2.c — plus… |
| 422.1.a | historique | `docs/tasks/task-52-les-you-may.md` | 339 | \| `choice` (422.1.a) \| des candidates **de la main** \| il n'y a aucune carte… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 346 | coût en **ressources**. Il y a alors un reste-à-payer réel, les `add:` de la… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 524 | **`pay`** — même genre, même `detail` `{energy, power}`, mêmes `add:` de la… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 560 | à la même question — « quelles runes taper » (444.2.c) contre « veux-tu payer… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 563 | `only_legal_action` : `basecost:pay:` n'est alors pas offert, mais les **taps**… |
| 444.2.c | historique | `docs/tasks/task-52-les-you-may.md` | 574 | porte un reste-à-payer, et les `add:` de la 444.2.c y répondent déjà. |
| 469.1 | historique | `docs/tasks/task-53-return-et-move-d-effet.md` | 403 | **ET `conquered` (469.1) A SUIVI LE MÊME JOUR** (tranche 2) : les **trois**… |
| 413.2.a | historique | `docs/tasks/task-53-return-et-move-d-effet.md` | 404 | citait ont désormais deux émetteurs sur trois, et il ne lui reste que la… |
| 465.2.c | historique | `docs/tasks/task-54-tank.md` | 25 | l'ASSIGNATION, 465.2.c, et non le Might »), et `CombatProcess` `#ecarte`… |
| 465.2.c | historique | `docs/tasks/task-54-tank.md` | 25 | l'ASSIGNATION, 465.2.c, et non le Might »), et `CombatProcess` `#ecarte`… |
| 465.2.c.4 | historique | `docs/tasks/task-54-tank.md` | 33 | - **L'assignation vit dans `CombatProcess::assign()`** (465.2.c.4, le létal… |
| 465.2 | historique | `docs/tasks/task-54-tank.md` | 44 | d'Assault/Shield), `UnitMight`. Règles par `grep` : 815, 465.2, 142.4.b,… |
| 465.2.c.5 | historique | `docs/tasks/task-54-tank.md` | 84 | l'ordre (465.2.c.5+) ; l'Effect Text (136) ; `[Temporary]` (816, le voisin de… |
| 465.2.c.2 | historique | `docs/tasks/task-54-tank.md` | 233 | son `#ecarte` (déjà repris dans le code : la 465.2.c.2 n'est plus écartée, la… |
| 815.1.c.5 | historique | `docs/tasks/task-54-tank.md` | 233 | son `#ecarte` (déjà repris dans le code : la 465.2.c.2 n'est plus écartée, la… |
| 465.2.c.2 | historique | `docs/tasks/task-54-tank.md` | 239 | 465.2.c.2 à c.10, 815.1.c.2, 815.2, 815.3, 142.4.b). |
| 465.2.c.6 | historique | `docs/tasks/task-54-tank.md` | 244 | ne l'offre) ; `Backline` (465.2.c.6) ; les replacement effects de l'ordre… |
| 465.2.c.5 | historique | `docs/tasks/task-54-tank.md` | 244 | ne l'offre) ; `Backline` (465.2.c.6) ; les replacement effects de l'ordre… |
| 180.1 | historique | `docs/tasks/task-55-create-token.md` | 246 | celle-ci fait naître un Game Object que rien n'a joué et que personne ne tient… |
| 439.2.b | historique | `docs/tasks/task-55-create-token.md` | 246 | celle-ci fait naître un Game Object que rien n'a joué et que personne ne tient… |
| 439.2.b | historique | `docs/tasks/task-55-create-token.md` | 270 | `CompiledInstruction`. La 439.2.b dit qu'un objet créé « *is not played* » — il… |
| 422.1.a | historique | `docs/tasks/task-56-determiners-self-et-each.md` | 347 | \| `Teemo Turbo Tempo` / `Zed Champion Deck` \| demi-tours \| victoires \|… |
| 428.1.a.1 | historique | `docs/tasks/task-57-temporary.md` | 76 | `Game/Action/Kill` (428.1.a.1, l'unique implémentation — jamais une seconde), |
| 428.1.a.1 | historique | `docs/tasks/task-57-temporary.md` | 101 | parties vides). Le Kill emprunte `Game/Action/Kill` — 428.1.a.1,… |
| 183.1 | historique | `docs/tasks/task-57-temporary.md` | 188 | 4. **Un numéro de règle a été inventé puis corrigé** : la première rédaction… |
| 422.1.a | historique | `docs/tasks/task-58-les-choix-de-letape-2.md` | 161 | DEUX sièges** (la carte est face visible sur la Chain, 328 — à l'inverse de la… |
| 422.1.a | historique | `docs/tasks/task-58-les-choix-de-letape-2.md` | 418 | \| Choix (422.1.a) \| 0 \| **identique** \| |
| 422.1.a | historique | `docs/tasks/task-58-les-choix-de-letape-2.md` | 452 | visible, donc il n'y a rien à masquer — l'inverse du `detail` de la 422.1.a ; |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 38 | sources, « *the card being played* » et « *any other card or effect* », et la… |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 100 | T3 : « *qui écrit le montant* »). Règles : 356 entière, 131.4, 363, 740.1.a,… |
| 131.4 | historique | `docs/tasks/task-59-remises-et-surcouts-statiques.md` | 194 | (131.4) exactement comme un accord continu (`ContinuousGrant`… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 24 | 466.7. 1. Combat ends. |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 52 | \| `combat_ended` \| 2 (`Affectionate Poro`, `Mournful Witness`, `self`) \| 2… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 56 | producteur nommé (318, 415 — « *ReadyAll et le handler `ready`* », 316, 344,… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 68 | (344/464.1, le `asCombat`) et sa Resolution (466.7, `closeShowdown()`),… |
| 466.3.c | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 69 | $participantInstanceIds` (466.3.c, task-40 T2 — « *a combat that I was in* »),… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 76 | Règles : 316.2-316.4, 317.1, 318-319, 344, 415, 464.1, 466.7, 383.4.e. |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 119 | 6. **`combat_ended`** (466.7) est crié à la Resolution du Combat, avec les… |
| 466.3.c | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 120 | `participantInstanceIds` (466.3.c, la forme de `combat_won`) — « *a combat that… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 199 | \| `combat_ended` (466.7) \| **2** \| **1 ENTRANTE** (`ven-028-166`),… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 208 | \| `ven-028-166` **Mournful Witness** \| « *when a combat that I was in ends* »… |
| 469.1 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 392 | \| `conquered` (469.1) \| 194 \| 6,5 \| |
| 469.2 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 394 | \| `held` (469.2) \| 166 \| 5,5 \| |
| 466.3 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 398 | \| `combat_won` (466.3) \| 107 \| 3,6 \| |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 399 | \| **`combat_ended`** (466.7) \| 107 \| 3,6 \| |
| 466.3 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 416 | le second une fois par Combat qui a un vainqueur (466.3). Les deux coïncident… |
| 466.3.a | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 417 | gagné laisse un seul camp debout — c'est même la définition de la 466.3.a — et… |
| 466.7 | historique | `docs/tasks/task-60-emetteurs-de-phase.md` | 460 | 466.7 — toutes des règles que le règlement **porte**. Le recensement est… |
| 436.3.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 53 | toujours nu (13, `value: null`) — X vaut 1 quand il est omis (436.3.a, et le… |
| 469.1 | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 59 | (la pioche). Les émetteurs `conquered` (469.1) et `held` (469.2) existent… |
| 469.2 | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 59 | (la pioche). Les émetteurs `conquered` (469.1) et `held` (469.2) existent… |
| 466.3.c | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 60 | `conquered` porte des **participants** (466.3.c), `held` — à MESURER. |
| 469.2 | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 70 | `ScoreHolds` (469.2, l'émetteur `held`), `AwaitingKind::Choice` et… |
| 422.1.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 71 | question masquée de la 422.1.a — la forme que Predict emprunte),… |
| 469.2 | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 87 | présentes au Battlefield tenu, 469.2), les lui donner — zéro schéma, la file… |
| 436.3.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 131 | omis (436.3.a). 817.2 : chaque instance part |
| 422.1.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 137 | dessus de SON deck). C'est la forme exacte de la 422.1.a —… |
| 422.5 | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 144 | sur celles qui restent tant que `remaining > 0` (422.5 pour la troisième fois)… |
| 466.3.c | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 202 | \| T1 — `[Hunt]` (823) \| `0d50db9` \| `TriggeredKeyword::Hunt`, l'oreille sur… |
| 466.3.c | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 209 | ne pas confondre** : `[Hunt]` écoute un **participant** du fait (466.3.c — ce… |
| 422.1.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 223 | \| \| 422.1.a — la défausse \| 436.1 — la prédiction \| |
| 422.1.a | historique | `docs/tasks/task-61-hunt-quick-draw-vision.md` | 372 | \| décisions `choice` (422.1.a **et** 436.1) \| **100** \| |
| 434.1.f | historique | `docs/tasks/task-63-weaponmaster.md` | 42 | 434.1.f (Attach détache automatiquement du Top-Most précédent) 434.1.g/h (déjà… |
| 434.1.g | historique | `docs/tasks/task-63-weaponmaster.md` | 42 | 434.1.f (Attach détache automatiquement du Top-Most précédent) 434.1.g/h (déjà… |
| 434.1.f | historique | `docs/tasks/task-63-weaponmaster.md` | 108 | artefact), `Game/Action/Attach::perform()` (434.1.f/g, émet `attach`),… |
| 434.1.f | historique | `docs/tasks/task-63-weaponmaster.md` | 130 | Battlefield, ou ATTACHÉES à une autre unité (« *even if it's already attached*… |
| 431.3.c | historique | `docs/tasks/task-63-weaponmaster.md` | 168 | résultat, et c'est la stance datée de la 431.3.c. Les 3 coûts non standard (xp,… |
| 434.1.f | historique | `docs/tasks/task-63-weaponmaster.md` | 171 | 8. **Résolution** : `Attach::perform(board, seat, equipment, unit)` — 434.1.f… |
| 434.1.g | historique | `docs/tasks/task-63-weaponmaster.md` | 172 | précédent, 434.1.g rend `false` si déjà attaché à cette unité (rien ne se… |
| 434.1.f | historique | `docs/tasks/task-63-weaponmaster.md` | 229 | 5. **Attache** (434.1.f/g) — à la résolution, avec le Might Bonus qui suit par… |
| 131.4 | historique | `docs/tasks/task-64-level-et-xp-depense.md` | 89 | `CostModifier`/`CostResolver` (131.4, dérivé jamais stocké),… |
| 131.4 | historique | `docs/tasks/task-64-level-et-xp-depense.md` | 112 | Le résolveur relit à chaque calcul (131.4), donc un XP gagné entre l'offre et… |
| 444.2.c | historique | `docs/tasks/task-65-flow-et-le-trash-comme-origine.md` | 505 | \| `add:exhaust:` × 2 \| 444.2.c — le chemin humain tape avant de poser \| |
| 103.1.b | historique | `docs/tasks/task-66-filtre-multi-domaines.md` | 139 | hors-périmètre : elle est **écrite**, sous… |
| 103.1.b | historique | `docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md` | 241 | écran qui liste les domaines en hérite. L'autre lecture, l'**identité de deck**… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 26 | 2026-08-30) a donné un producteur à la **402.3** : |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 29 | 402.3. If legal options are not available for an Activated Ability, it is not… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 55 | `satisfiableAbility()`, la garde d'offre de la 402.3… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 68 | moteur applique la 402.3, donc affirmer qu'une activation sans cible est… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 100 | `docs/tasks/task-44-activations-dans-le-score.md` (ou son nom réel) sous «… |
| 410.1 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 122 | tour 2, Main Phase, siège 0, `awaiting: {kind: discretionary, seat: 0, rule:… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 126 | \| `seats.0.legend.gestures` \| **`[]`** — la 402.3 refuse, et c'est le rouge \| |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 165 | (`:92`) n'aurait plus rien à taper, et la 402.3 n'est pas le seul mur.… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 202 | qui en dépendent (`:58` et `:92`), avec un message qui nomme la 402.3 et… |
| 402.3 | historique | `docs/tasks/task-68-le-rouge-e2e-de-la-legend.md` | 261 | `src/Plugin/Riftbound/Game/` et `src/Plugin/Riftbound/Service/` (la garde de la… |
| 402.3 | historique | `docs/tasks/task-69-un-siege-cpu-qui-active.md` | 22 | `best_score:*` avec un vecteur complet, et a posé la garde de la 402.3 que son… |
| 402.3 | historique | `docs/tasks/task-69-un-siege-cpu-qui-active.md` | 53 | - `docs/tasks/task-44-*.md` — `Activate` notée depuis la 29, la 402.3, les runs… |
| 402.3 | historique | `docs/tasks/task-69-un-siege-cpu-qui-active.md` | 104 | 3. **Ce qu'une activation coûte est déjà vérifié par l'offre** (402.3, le coût,… |
| 423.1.a.1 | historique | `docs/tasks/task-70-stun.md` | 22 | 423.1.a.1. A Stunned Unit can not be Stunned again. [Eclipse Herald : elle ne… |
| 423.1.a.2 | historique | `docs/tasks/task-70-stun.md` | 23 | 423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of… |
| 423.1.c | historique | `docs/tasks/task-70-stun.md` | 25 | 423.1.c. A Stunned Unit must still have damage applied to it equal to, or… |
| 423.1.c | historique | `docs/tasks/task-70-stun.md` | 31 | (423.1.c : la Might reste entière pour mourir), ni le Move, ni l'épuisement.… |
| 465.2.a | historique | `docs/tasks/task-70-stun.md` | 49 | - `src/Plugin/Riftbound/Game/Combat/CombatProcess.php:787-795` —… |
| 423.1.a.2 | historique | `docs/tasks/task-70-stun.md` | 64 | `unit`, « *cleared at the beginning of the next Ending Step* » — **à corriger**… |
| 423.1.a.2 | historique | `docs/tasks/task-70-stun.md` | 82 | de chaque unité (423.1.a.2) — dans le **même** pas, parce que la règle nomme le… |
| 423.1.c | historique | `docs/tasks/task-70-stun.md` | 87 | (423.1.c), c'est la **somme** qui l'ignore. Test dans les deux sens : une unité… |
| 423.1.a.1 | historique | `docs/tasks/task-70-stun.md` | 97 | Stunned est LÉGAL et ne fait rien** (423.1.a.1, l'exemple d'Eclipse Herald) :… |
| 411.4 | historique | `docs/tasks/task-70-stun.md` | 100 | (non-Stunned → Stunned), avec le siège responsable (« *When **you** stun* »,… |
| 464.2.c.3 | historique | `docs/tasks/task-70-stun.md` | 165 | \| auditeurs des deux désignations (464.2.c.3) \| 8 \| **13** \| |
| 464.2.c | historique | `docs/tasks/task-71-le-sujet-des-declenchements.md` | 185 | \| **E — désignation** \| enregistré (`alone`/`one_on_one`), refus nommé \| le… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 7 | livrable et mesurée seule. **Le ⚖️ de règle sur `counter` est CONFIRMÉ par… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 27 | 419.4.a. Any such triggered abilities trigger when the act of playing the card… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 50 | règlement** : la 419.4.a fait déclencher à la **résolution**, et la 425.1.b dit… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 98 | ### T3 — `counter` (425), et la 419.4.a |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 105 | d'avant. C'est ce que la 419.4.a écrit, et le commentaire de `PlayCard.php:253`… |
| 419.4.b | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 107 | écoutantes l'ignorent — une seconde vérité sur « joué », et un chemin que la… |
| 425.1.c | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 117 | ça) ; ses coûts ne sont pas rendus (425.1.c) ; ses cibles et choix sont oubliés… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 139 | Chain » ; « Ce que la Chain attend » : 425 écrite ; les déclenchements :… |
| 422.1.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 149 | `ogn-192` : une zone privée d'en face, un `choice` masqué — la forme de la… |
| 419.4.a | historique | `docs/tasks/task-72-counter-reveal-gain-point.md` | 376 | Chain », 355.9.a.2) ; la 419.4.a rejoint les déclenchements ; `reveal` quitte… |
| 446.3.c | historique | `docs/tasks/task-73-move-vers-une-location-choisie.md` | 39 | 446.3.c. Moving does not use the Chain, nor is it able to be Reacted to. |
| 420.2.b | historique | `docs/tasks/task-73-move-vers-une-location-choisie.md` | 51 | Battlefield → Base) borne le **Standard Move** (420.2.b, 448), pas un Move par… |
| 422.1.a | historique | `docs/tasks/task-73-move-vers-une-location-choisie.md` | 98 | - `.agent/routing.md` § `awaiting.detail` — `choice` a QUATRE sources (422.1.a,… |
| 447.2.a | historique | `docs/tasks/task-73-move-vers-une-location-choisie.md` | 126 | deux bornes écrites : la 447.2.a/b est vide en Duel, et la 449.2 aussi. Ce que… |
| 422.1.b | historique | `docs/tasks/task-73-move-vers-une-location-choisie.md` | 334 | **Ce qui distingue la défausse** : la 422.1.b crie **sans** rendre de Cleanup… |
| 410.1 | historique | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` | 243 | genres à la fois (410.1, 355.8, 422.1.a, 338.1), donc son 0/30 dit ce que des… |
| 422.1.a | historique | `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` | 243 | genres à la fois (410.1, 355.8, 422.1.a, 338.1), donc son 0/30 dit ce que des… |
| 423.1.a.2 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 39 | 423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of… |
| 477.3 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 76 | (arithmétique 477.3, mot-clef accordé 477.2, `expireThisTurn`) ;… |
| 477.2 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 76 | (arithmétique 477.3, mot-clef accordé 477.2, `expireThisTurn`) ;… |
| 423.1.a.2 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 123 | deux règles (423.1.a.2 contre 317.2.c), et les confondre ferait tomber l'une… |
| 477.3 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 151 | filtrées par état : le plancher est la 477.3 avec une borne que… |
| 477.3 | historique | `docs/tasks/task-76-is-stunned-et-cant-move-it.md` | 176 | - **le plancher** de `Leona` (477.3 avec borne) ; |
| 465.2.c.8 | historique | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md` | 199 | **Un fait du règlement que le cadrage n'avait pas** : la **465.2.c.8** et la… |
| 465.2.c.9 | historique | `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md` | 199 | **Un fait du règlement que le cadrage n'avait pas** : la **465.2.c.8** et la… |
| 440.1.a | historique | `docs/tasks/task-79-burn.md` | 35 | 440.1.a. "When you burn" abilities or other Triggered Abilities that trigger on… |
| 431.1.b | historique | `docs/tasks/task-79-burn.md` | 42 | 431.1.b. If a player must put one or more cards from their Main Deck in any… |
| 431.2.b | historique | `docs/tasks/task-79-burn.md` | 49 | **La subtilité est la 440.4 lue avec la 431.2.b**, et il faut l'écrire avant le… |
| 431.2.b | historique | `docs/tasks/task-79-burn.md` | 67 | - `src/Plugin/Riftbound/Game/Action/BurnOut.php:33-80` — `forPlayer(Boardgame,… |
| 431.2.c | historique | `docs/tasks/task-79-burn.md` | 68 | (le trash part au Main Deck par `Recycle::toMainDeck()`, flux `burn_out`),… |
| 431.3.c.1 | historique | `docs/tasks/task-79-burn.md` | 69 | l'adversaire — en Duel, « *chooses an opponent* » n'a qu'une réponse),… |
| 431.1.a | historique | `docs/tasks/task-79-burn.md` | 71 | - `src/Plugin/Riftbound/Game/Action/Draw.php`, `TurnDraw.php` — la 431.1.a… |
| 431.2.b | historique | `docs/tasks/task-79-burn.md` | 98 | reconstitué (qui contient les cartes qu'on vient de brûler, 431.2.b : le… |
| 431.2.d | historique | `docs/tasks/task-79-burn.md` | 99 | et l'exemple de la 431.2.d le confirme pour la pioche) ; un deck vide **et** un… |
| 440.1.a | historique | `docs/tasks/task-79-burn.md` | 114 | ### T2 — l'événement `burn` (440.1.a) et ce qu'il porte |
| 440.1.a | historique | `docs/tasks/task-79-burn.md` | 117 | (440.1.a « *after burning has occurred* ») — **un cri par Burn, pas par carte**… |
| 431.3.c.1 | historique | `docs/tasks/task-79-burn.md` | 138 | combien de tours ?), et si une partie se termine par la 431.3.c.1 sur un Burn.… |
| 469.2 | historique | `docs/tasks/task-79-burn.md` | 234 | **Les trente Burn sont trente `Shadow Temple`** (« *When you hold here, [Burn… |
| 431.3.c.1 | historique | `docs/tasks/task-79-burn.md` | 241 | **gagnée par le siège qui brûlait**. **Aucune partie ne se termine par la… |
| 444.2.c | historique | `docs/tasks/task-81-les-couts-en-resolution.md` | 119 | paie **depuis les sources** par la 444.2.c (les `add:*` restent offerts pendant… |
| 805.1.a.1 | historique | `docs/tasks/task-82-executer-n-fois.md` | 95 | si le pool peut payer le total** (805.1.a.1 lue pour la 820) ;… |
| 439.2.b.1 | historique | `docs/tasks/task-82-executer-n-fois.md` | 177 | \| `create_token:destination:choice` (439.2.b.1) \| `Recruit the Vanguard`… |
| 439.2.b.1 | historique | `docs/tasks/task-82-executer-n-fois.md` | 191 | est un **Move**. Un token n'existe pas encore, et la 439.2.b.1 énumère « *any… |
| 422.1.a | historique | `docs/tasks/task-83-you-may-en-resolution.md` | 250 | dont le pas s'arrête déjà pour sa propre question (une main 422.1.a, une case… |
| 465.2 | historique | `docs/tasks/task-84-les-conditions-de-plateau.md` | 33 | 465.2. [la Combat Damage Step — l'excess damage y est assigné] |
| 465.2 | historique | `docs/tasks/task-84-les-conditions-de-plateau.md` | 65 | - `src/Plugin/Riftbound/Game/Combat/CombatProcess.php` — l'excess damage… |
| 390.4 | historique | `docs/tasks/task-85-l-etat-d-entree.md` | 47 | \| une **fenêtre** \| un sort résolu plus tôt (390.4) \| « *Units you play this… |
| 390.4 | historique | `docs/tasks/task-85-l-etat-d-entree.md` | 171 | périmètre, task-86 — la quatrième source, une **fenêtre** (390.4) ; |
| 390.3 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 14 | \| `unsupported_node: delayed` \| 12 \| 12 \| `delayed {eventId, filter,… |
| 390.1 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 20 | 390.1. Delayed Abilities can be any other type of Ability, and contain all of… |
| 390.2 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 22 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 390.3 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 24 | 390.3. Delayed Replacements are Replacement Effects that … specify the effect… |
| 390.4 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 26 | 390.4. Delayed Passive Abilities are Passive Abilities that are applicable only… |
| 390.4 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 80 | 2. **Tranché par la règle** : le pas `delayed` d'une résolution **pose**… |
| 390.3 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 125 | - **les Replacements retardés** (390.3 — 2 cartes) avec les Replacements (370) ; |
| 390.3 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 184 | \| `ogs-020-024` Highlander \| « *The next time it dies this turn, recall it… |
| 390.2 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 257 | - **le déclencheur retardé (390.2)**, cinq cartes. Il demande un Chain Item… |
| 390.3 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 262 | - les **Replacements retardés** (390.3) avec la 370, et ils ne sont pas… |
| 390.2 | historique | `docs/tasks/task-86-les-capacites-retardees.md` | 275 | concernées gardent un refus **nommé par leur événement**, et la 390.2 est ce… |
| 416.5 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 37 | 416.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they… |
| 416.6 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 39 | 416.6. … "Recycle X from [Zone]." … Such an instruction does not target the… |
| 413.1 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 40 | 413.1. Drawing a card takes a single card from a zone and adds it to the… |
| 413.4 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 41 | 413.4. If a player attempts to draw more cards than are available in their Main… |
| 413.4.a | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 41 | 413.4. If a player attempts to draw more cards than are available in their Main… |
| 413.4.b | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 42 | Draw as many as possible. 413.4.b Perform a Burn Out. 413.4.c Draw the… |
| 413.4.c | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 42 | Draw as many as possible. 413.4.b Perform a Burn Out. 413.4.c Draw the… |
| 431.2.b | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 43 | 431.2.b. [Burn Out] Recycles their trash into their Main Deck. |
| 469.1 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 46 | **Le règlement ne DATE pas « chosen »** comme il date « Conquer » (469.1) ou «… |
| 440.1.a | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 69 | (« *after burning has occurred* », 440.1.a — l'action bas niveau ne crie pas,… |
| 431.2.b | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 81 | `:39-64`, 117.3) et le Burn Out (`BurnOut::forPlayer()` `:47-81`, 431.2.b) —… |
| 413.4 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 86 | Mulligan must not burn out mid-Setup* », `TurnDraw.php:22-24`). `TurnDraw`… |
| 431.2.b | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 134 | plutôt que supposé (aucun listener sur un Board vide). Le Burn Out de la… |
| 413.1 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 137 | `Draw::fromMainDeck()`, `participants = [la carte]` : la 413.1 écrit « *a… |
| 413.4 | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 143 | écoutante) ; un Burn Out au milieu d'un « *Draw 3* » (413.4) crie carte par… |
| 416.5.a | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 172 | - **`toRuneDeck()` et l'ordre choisi de la 416.5.a** — une rune à la fois… |
| 431.2.b | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 263 | 117.3) ; un Burn Out crie **un** recyclage pour tout le Trash (431.2.b) ; |
| 416.5.a | historique | `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md` | 279 | `reference.role: any_player`, `Recycle::toRuneDeck()` et l'ordre choisi de la… |
| 419.3.b | historique | `docs/tasks/task-88-play-en-resolution.md` | 38 | 419.3.b. Treat all steps of Play as normal, except as noted by the game effect… |
| 419.3.c | historique | `docs/tasks/task-88-play-en-resolution.md` | 40 | 419.3.c. If there are no eligible cards to Play when instructed to Play in this… |
| 422.1.a | historique | `docs/tasks/task-88-play-en-resolution.md` | 140 | pour l'autre siège, la forme de la 422.1.a mot pour mot ; celles du Trash sont… |
| 444.2.c | historique | `docs/tasks/task-88-play-en-resolution.md` | 142 | les sources (444.2.c — le pool est vide en résolution, la stance de la 81) : le… |
| 419.3.c | historique | `docs/tasks/task-88-play-en-resolution.md` | 144 | pour un « *you may* », le pas est sauté — et pour The Harrowing la 419.3.c dit… |
| 439.2.b.1 | historique | `docs/tasks/task-88-play-en-resolution.md` | 154 | un lecteur de plus pour la 439.2.b.1, à mesurer, pas à promettre. |
| 444.2.c | historique | `docs/tasks/task-88-play-en-resolution.md` | 156 | à l'exécution du pas (444.2.c), sans question : les runes prêtes du contrôleur,… |
| 444.2.c | historique | `docs/tasks/task-88-play-en-resolution.md` | 159 | sait composer, et le pool vide fait de la 444.2.c la seule réponse. `Flame… |
| 419.4.a | historique | `docs/tasks/task-88-play-en-resolution.md` | 162 | 8. **Ce que ça rend vrai sans une ligne** : `card_played` crié à la pose du… |
| 465.2.a | historique | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` | 30 | \| **`deal_combat_damage`** \| Galio `unl-171-219` (`self`), Sacred Protector… |
| 465.2.a | historique | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` | 103 | - le site de la SOMME de Combat que `stunned` retire (`CombatProcess`,… |
| 469.1 | historique | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` | 149 | seconde lit le registre du tour (`GameEvent::Conquer`, 469.1) — et la 054.2 («… |
| 465.2.a | historique | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` | 153 | de la 465.2.a/b, exactement comme `stunned` (423.1.b) : la Might servie ne… |
| 465.2.a | historique | `docs/tasks/task-89-les-passives-qui-retirent-un-droit.md` | 263 | \| `static:permission:deal_combat_damage` \| 3 \| la somme de la 465.2.a/b, le… |
| 390.2 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 1 | # Task 90 — le DÉCLENCHEUR RETARDÉ (390.2, 392) : « *When it dies this turn,… |
| 390.4 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 13 | La task-86 a écrit la passive retardée (390.4) et laissé les deux autres sortes… |
| 390.2 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 27 | 390.2. Delayed Triggers are Triggered Abilities that can be recognized by… |
| 390.3 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 30 | 390.3. Delayed Replacements are Replacement Effects that can be recognized by… |
| 390.3 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 57 | grammaire n'enregistre nulle part le « *instead* » de la 390.3… |
| 390.3 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 113 | ### T1 — GRAMMAIRE : le « *instead* » de la 390.3 s'enregistre |
| 390.2 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 116 | (390.2 déclencheur / 390.3 Replacement), posé par la grammaire sur « *instead*… |
| 390.3 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 116 | (390.2 déclencheur / 390.3 Replacement), posé par la grammaire sur « *instead*… |
| 390.3.a | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 124 | « *instead* » / « *would* » (attendu : Highlander, Tactical Retreat — et les… |
| 390.2 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 129 | `DelayedAbilityShape` (eventId, filtre, `boundTo`, fenêtre, quantificateur), la… |
| 400.1 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 172 | finalise (400.1), les cibles et les coûts de base passent par les arrêts… |
| 390.3 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 206 | - **le Replacement retardé** (390.3 — Highlander, Tactical Retreat) : avec les… |
| 390.4 | historique | `docs/tasks/task-90-le-declencheur-retarde.md` | 300 | **0 / 0 / 0**, et les 46 et 44 `delayed` de la colonne de droite sont des… |
| 477.2.a | historique | `docs/tasks/task-91-deflect-accorde.md` | 41 | 477.2.a. This layer deals with non-Copy effects that grant, remove, or replace… |
| 477.2 | historique | `docs/tasks/task-91-deflect-accorde.md` | 49 | bien une caractéristique accordable de la couche 477.2 ; ce qui la distingue de… |
| 477.2 | historique | `docs/tasks/task-91-deflect-accorde.md` | 85 | ### T1 — la famille (809.3, 477.2) |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 1 | # Task 92 — « *-X [M] this turn, to a minimum of 1* » : le SNAPSHOTTING de la… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 26 | 477.3.b. When an arithmetic effect from a source that is not a passive ability… |
| 477.3.e.2.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 31 | 477.3.e.2.b If there is a restriction or limitation to this decrease and it… |
| 477.3.c | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 33 | 477.3.c. Players cannot increase a numeric attribute by a negative amount. If… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 39 | carte, et la 477.3.b dit exactement quoi en faire : le limiter **à… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 42 | **Aucune des six n'est une passive** — la borne de la 477.3.b est vide au… |
| 477.3.e.1 | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 62 | `:382` `applyLayers()`, `:772`/`:922` hausses avant baisses (477.3.e.1/e.2) ; |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 70 | ### T1 — le snapshot (477.3.b) |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 76 | le minimum et re-limiter à chaque lecture : ce n'est PAS un snapshot (la… |
| 477.3.c | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 79 | avec `amount = 0` : le fait a eu lieu (la carte a résolu sur elle, la 477.3.c… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 84 | 3. **La compilation garde son refus pour une PASSIVE** (477.3.b, « *not a… |
| 477.3.e.1.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 92 | maximum`) — une hausse plafonnée est la 477.3.e.1.b, même mécanisme, aucun… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 97 | (Stupefy entre) ; deux tests sur plateau monté : l'exemple de la 477.3.b (2… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 100 | 7. Documentation : ce dossier ; `.agent/moteur.md` (« *le snapshotting… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 112 | - **une passive limitée** (477.3.b, « *not a passive* » — relue, jamais… |
| 477.3.e.1.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 194 | `modifier:limited:maximum` (477.3.e.1.b, une hausse plafonnée),… |
| 477.3.b | historique | `docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md` | 197 | 477.3.b dit « *not a passive ability* », et c'est la couche où le montant se… |
| 426.1.b.2 | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 23 | \| (c) empiler des buffs (426.1.b.2) \| `multiple_buffs` \| Lee Sin, Ascetic… |
| 441.1.c.1 | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 26 | \| (compteur) \| `be_empowered_again` (amount 3) \| Kayle, Justified… |
| 464.2.c | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 108 | (464.2.c, une Combat en cours — `Battlefield::combatIsStaged()` et les… |
| 426.1.b.2 | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 143 | - **`multiple_buffs`** (Lee Sin, 426.1.b.2) et **`be_empowered_again`** (Kayle,… |
| 441.1.c.1 | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 143 | - **`multiple_buffs`** (Lee Sin, 426.1.b.2) et **`be_empowered_again`** (Kayle,… |
| 464.2.c.1 | historique | `docs/tasks/task-93-les-passives-qui-accordent-un-droit.md` | 229 | permission est éprouvée en unitaire (464.2.c.1) ; ce qui l'observerait en… |
| 427.2.b | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 37 | 427.2.a. Banish is not a subset of Kill. 427.2.b. Banish is not a subset of… |
| 427.4 | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 38 | 427.4. Banishing is a Limited Action. 427.4.a Players may only Banish cards or… |
| 427.4.a | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 38 | 427.4. Banishing is a Limited Action. 427.4.a Players may only Banish cards or… |
| 427.5 | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 94 | `GameEvent::Banish` par carte (427.5 énumère « *one or more* » mais un Kill… |
| 427.4 | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 117 | personne (427.4) ; **option B** — rejouer « depuis nulle part » avec `origin:… |
| 444.2.c | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 123 | en résolution : ce qui reste dû se paie depuis les sources (444.2.c, la stance… |
| 439.2.b.1 | historique | `docs/tasks/task-94-banish-puis-rejouer.md` | 138 | et c'est exactement le second énumérateur que `create_token:destination:choice`… |
| 434.1.a.1 | historique | `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md` | 33 | 434.1.a.1 One card will be designated as the one being Attached … The other… |
| 434.1.a.1 | historique | `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md` | 95 | « me » que le fait atteint, 434.1.a.1 : le Top-Most) et une restriction de… |
| 434.1.a.1 | historique | `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md` | 254 | la forme que le ⚖️ a tranchée (option A, 434.1.a.1) et le moteur la **refuse… |
| 439.2.b.1 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 1 | # Task 96 — la DESTINATION d'un token (439.2.b.1) : « *to your base or to… |
| 439.2.b.1 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 16 | \| `create_token:destination:choice` — **8** \| Herald of the Arcane (Legend… |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 16 | \| `create_token:destination:choice` — **8** \| Herald of the Arcane (Legend… |
| 439.2.b | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 25 | 439.2.b. If a zone is not specified by the effect, the Game Object will be… |
| 439.2.b.1 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 27 | 439.2.b.1 Permanents will be Created at any location on the Board that they can… |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 28 | 439.2.c. The zone a Game Object is created to can be specified implicitly by… |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 42 | réemploie. Celle-ci le réemploie une troisième fois. **La 439.2.c prend pour… |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 44 | est celle de la 355.2.a, et c'est le contrôleur qui choisit (439.2.c, 439.4). |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 57 | 439.2.c, `#ni-un-play-ni-un-transfert` (185.2.a, task-55) ; |
| 439.2.b.1 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 75 | ### T1 — les deux formes (439.2.b.1, 359.3.f.1) |
| 439.2.c | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 99 | `#ni-un-play-ni-un-transfert`) — la 439.2.c dit « *implicitly by the Game… |
| 439.2.b.2 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 122 | - **un token créé sur la Chain** (439.2.b.2, un sort-token — zéro occupant) ; |
| 402.3 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 214 | **C'est le défaut de la 402.3 une couche plus bas** (`RiftboundTargetChoice` |
| 402.3 | historique | `docs/tasks/task-96-la-destination-dun-token.md` | 230 | sens comme son voisin de la 402.3. |
| 424.3.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 1 | # Task 97 — CHOISIR UN JOUEUR (355.9.a), puis une carte de sa main RÉVÉLÉE… |
| 422.1.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 20 | \| **un acte du joueur choisi** (`source: target_binding`) \| Bewitching Spirit… |
| 428.1.a.1.b | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 20 | \| **un acte du joueur choisi** (`source: target_binding`) \| Bewitching Spirit… |
| 204.3.b | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 21 | \| **sa main révélée, puis une carte** \| Decree of Strength `ven-085-166` («… |
| 424.3.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 36 | 424.3.a. … A card reads "Choose an opponent and reveal your hand. That player… |
| 422.1.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 42 | 422.1.a. The player who is performing the action chooses which cards to send to… |
| 424.3.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 50 | deux réponses. **La 424.3.a couvre une main** ; c'est `revealCount()` qui ne… |
| 422.1.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 67 | - les énumérateurs `choice` : `RiftboundDiscardChoice` (422.1.a, SA main),… |
| 424.3.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 87 | ### T2 — le joueur (355.9.a) et sa main (424.3.a) |
| 424.3.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 101 | la forme `fromZone: hand` du binding (424.3.a), le handler crie `Reveal` avec… |
| 424.1.a.3 | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 105 | (424.1, « *to all players* ») pour la durée de la résolution (424.1.a.3), donc… |
| 422.1.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 109 | 422.1.a **au siège choisi** (il choisit sa carte, avec son information privée),… |
| 422.1.a | historique | `docs/tasks/task-97-choisir-un-joueur.md` | 112 | réemployer) ; **option B** — le contrôleur agit pour eux : la 422.1.a… |
| 465.2.c.4 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 20 | \| **un NOMBRE du fait** \| `comparison: excess_damage_assigned` \| Piltover… |
| 465.2.c | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 26 | 465.2.c. Starting with the Attacker, each player assigns an amount of damage… |
| 465.2.c.4 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 28 | 465.2.c.4 Units cannot have more damage assigned to them than the minimum… |
| 419.4.a | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 60 | ; `CardPlayed` crié `PlayCard.php:288` et `:751` (419.4.a) ; |
| 465.2.c.4 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 62 | min($amount, $needed)`, le reliquat au-delà de `$needed` sur la dernière cible… |
| 422.1.a | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 78 | « non mesuré »**, jamais `0` ni `false` — la stance de `paidWith` et du… |
| 465.2.c.4 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 90 | ### T2 — les quatre émetteurs (356.7, 465.2.c.4, 355.9.a.2, 464) |
| 465.2.c.4 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 99 | le reliquat (la somme de ce qui dépasse le létal, 465.2.c.4) au lieu de le… |
| 464.2.c | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 111 | désignation ATTAQUANT, 464.2.c — un Conquer sans Combat, 469.1 sur un lieu… |
| 469.1 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 111 | désignation ATTAQUANT, 464.2.c — un Conquer sans Combat, 469.1 sur un lieu… |
| 439.2.b.1 | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 202 | choix du contrôleur (439.2.b.1) : `execute()` s'arrête devant un pas qui… |
| 465.2.c | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 232 | Son `excess_damage_assigned` écrit un `to: {each, enemy unit}` que la… |
| 419.4.a | historique | `docs/tasks/task-98-la-charge-utile-dun-fait.md` | 241 | 5. **Le cri d'un PERMANENT ne porte pas d'`energy_spent`** (419.4.a : il part à… |
| 424.3.a | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 28 | 424.3.a. … "Choose an opponent and reveal your hand. That player picks a card… |
| 424.4.a | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 30 | 424.4.a. … "Reveal 2 cards from the top of your Main Deck. Put one into your… |
| 413.1 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 37 | 413.1. Drawing a card takes a single card from a zone and adds it to the… |
| 416.5 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 38 | 416.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they… |
| 416.5 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 64 | (87 : par acte, 416.5 ordre aléatoire par `randomizerFor`). |
| 424.3.a | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 68 | ### T1 — la main d'un autre (424.3.a) |
| 424.1.a.3 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 75 | durée de la résolution (424.1.a.3), et la clef `detail` est servie aux deux… |
| 424.4.a | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 84 | ### T2 — un regard, un « you may », une carte (436.1, 383.3.a.3, 424.4.a) |
| 413.1 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 100 | `draw` de CETTE carte (413.1 — « *takes a single card from a zone* », pas le… |
| 416.5 | historique | `docs/tasks/task-99-reveler-une-main-un-regard.md` | 101 | du reste (416.5, ordre aléatoire) ; **la politique CPU… |
| 408.2 | documentaire | `src/Plugin/Riftbound/.agent/database.md` | 221 | \| **1.107** \| 2026-11-10 \| E3/1.6 \| **aucune horloge** — une clef de… |
| 408.2 | documentaire | `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md` | 97 | **LE TEMPS ATTEINT SE DÉCLARE, ET LE MOTEUR TERMINE LA PARTIE EN OVERTIME**… |
| 408.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md` | 97 | **LE TEMPS ATTEINT SE DÉCLARE, ET LE MOTEUR TERMINE LA PARTIE EN OVERTIME**… |
| 408.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md` | 98 | Sous la variante 408.4, le plus de points gagne et une égalité passe en mort… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md` | 39 | stocké** : une `Swift Scout` qui meurt entre l'offre et le geste fait… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` | 139 | **RIEN N'EST STOCKÉ, TOUT EST RELU** (131.4, `CostModifier`… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` | 193 | courant, et une rune dépensée entre l'offre et le paiement fait remonter le… |
| 131.4 | documentaire | `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` | 156 | \| un modificateur de coût (356.4.a) \| `Noxus Hopeful` (« *[Legion] — I cost… |
| 422.1.a | documentaire | `src/Plugin/Riftbound/.agent/plateau.md` | 945 | décision ne les lit) : `public/js/session/chain.js` (`'419.3'` → 420.3, `'444'`… |
| 416.5 | documentaire | `src/Plugin/Riftbound/.agent/plateau.md` | 946 | → 423.1.a), `mulligan.js` (`'485.5'` → 487.5, `'416.5'` → 417.5), `reading.js`… |
| 408.2 | documentaire | `src/Plugin/Riftbound/.agent/plateau.md` | 1043 | **L'horloge du mode et la nulle** (408.2 / 408.4 — E3/3.3) : `GET /state` sert… |
| 408.4 | documentaire | `src/Plugin/Riftbound/.agent/plateau.md` | 1043 | **L'horloge du mode et la nulle** (408.2 / 408.4 — E3/3.3) : `GET /state` sert… |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 24 | * 472.1.c/472.2.b), a structurally different node. Not handled here. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1797 | // couldn't..." - rule 181.1's trailing STATE modifier on the object |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1928 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1928 | // rule 181.1/182.1.d: a token unit defaults to entering |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 1968 | // "Shadow Clone", "Gold" - rule 184.5's own Gold gear token) - joined |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2043 | // on the token (rule 181.1), not a separate grant effect. |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2121 | // "exhausted" as a trailing state override (rule 181.1) - Gold gear |
| 184.5 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2122 | // tokens (rule 184.5) are the only corpus case, since Gear defaults |
| 169.10.c | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php` | 2434 | // "play me TO AN OPEN battlefield" (rule 169.10.c: "Battlefields can |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` | 1947 | * replacement shape, rule 182.1.d/391.3), just reached from a different |
| 464.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php` | 79 | // 359.3.f.4, rule 464.1.b for battlefields). |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 556 | // unit." (Convergent Mutation) - rule 472.1.a.1: assigning Might is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 625 | // 472.1.a.1's own worked example is literally "A unit's Might becomes |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 847 | // "becomes a copy of <target>" (rule 472.1.b) - the pronoun subject |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/EffectWrapperParser.php` | 1982 | // 182.1.d), just phrased with "enter ready" directly after the |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 431 | // already builds for Isolate (unl-124-219, rule 741.1: alone means no |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1288 | // Rule 741.1: "A unit is alone when there are no other |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1312 | // 741.1 "alone" predicate as the attacking/defending case just |
| 459.2.b.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1383 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 461.7.a | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1383 | // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1509 | // phrasing) - rule 741.3: "A unit is in combat if it is occupying |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` | 1526 | // 741.3), modeled as its own NamedConditionId since the card text |
| 182.1.d | documentaire | `src/Plugin/Riftbound/Ast/Grammar/ModifierGrantParser.php` | 206 | // (rule 182.1.d/391.3: a unit's default entry state), not a second |
| 181.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/PlayCostAbilityParser.php` | 567 | // ready/exhausted" (rule 181.1's entry-state override) is |
| 472.1.a.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 795 | // friendly unit." (Convergent Mutation) - rule 472.1.a.1: Might |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 4620 | * "at the same location" for "alone", rule 741.1). Every option after |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/SequenceEffectParser.php` | 5615 | * "EXACTLY ONE enemy unit [at that location]" (rule 741.1: alone means |
| 460.2.c.2 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 1958 | // shape) - overrides rule 460.2.c.2's Lethal Damage threshold for a |
| 472.1.b | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 2086 | // Consequently this is a FULL rule 472.1.b copy, so no copyScope - |
| 741.1 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/StaticAbilityParser.php` | 2242 | // rule 741.1 for 'alone': no other friendly units - the 'at the same |
| 741.3 | documentaire | `src/Plugin/Riftbound/Ast/Grammar/TriggerClauseParser.php` | 700 | * defender designations as the combat ends, so the predicate rule 741.3 |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/Lexer.php` | 40 | * - A new MODIFIER type for the Layer-identifying verbs rules 472.1.c/472.2.b |
| 472.1.c | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 472.2.b | documentaire | `src/Plugin/Riftbound/Ast/Lexing/LexicalTokenType.php` | 15 | * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly |
| 103.2.d | documentaire | `src/Plugin/Riftbound/CLAUDE.md` | 172 | dans les deux sens, 1 cassé : 133.7.b cite 103.2.d, un défaut du document… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/Boardgame.php` | 3856 | // 408.4.c.3 (task 3.3) — en mort subite, le point suivant gagne : le premier… |
| 408.2 | documentaire | `src/Plugin/Riftbound/Game/Clock/ModeClock.php` | 17 | * de quel siège, la limite de temps de la ronde a été atteinte (règlement de… |
| 408.2.a | documentaire | `src/Plugin/Riftbound/Game/Clock/ModeClock.php` | 26 | * jouent (408.2.a) — leur nombre est `ModeParameters::additionalTurns()`, lu au… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/Clock/ModeClock.php` | 110 | * 408.4.c.3 — les tours supplémentaires sont épuisés, rien n'a terminé la… |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReader.php` | 30 | * \| `point_tempo:overtime_lead` \| `points` \| en overtime, mon écart de… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReader.php` | 51 | * (408.4, `winningLead() === null`), il est `unavailable (no_winning_lead)`.… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReader.php` | 70 | /** En overtime sous une règle qui n'exige aucun écart, 408.4 (`#overtime`). */ |
| 428.1.b | documentaire | `src/Plugin/Riftbound/Game/Effect/Condition/EventOccurredThisTurn.php` | 24 | * 428.1.b. [Killing] is an event that can be referenced by other Game Effects. |
| 408.2 | documentaire | `src/Plugin/Riftbound/Game/ModeParameters.php` | 15 | * `of(GameMode::Duel1v1)` rend la règle standard 408.2 par défaut : `GameMode`… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/ModeParameters.php` | 15 | * `of(GameMode::Duel1v1)` rend la règle standard 408.2 par défaut : `GameMode`… |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/ModeParameters.php` | 20 | * des tours par le moteur et la fin 408.2.b (3.3). |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/ModeParameters.php` | 42 | /** `null` sous 408.4, qui n'exige aucun écart. */ |
| 408.2 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 15 | * - `standard_408_2` — 408.2 : le joueur dont c'est le tour le finit ; 408.2.a… |
| 408.2.a | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 15 | * - `standard_408_2` — 408.2 : le joueur dont c'est le tour le finit ; 408.2.a… |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 16 | * 408.2.b : à leur terme, une avance de **deux** points ou plus gagne, sinon la… |
| 408.2.d | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 16 | * 408.2.b : à leur terme, une avance de **deux** points ou plus gagne, sinon la… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 18 | * - `single_elimination_408_4` — 408.4 : la variante **optionnelle** (« *can be… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 19 | * directe chronométrées ; 408.4.b-c : le tour en cours puis **trois** tours ;… |
| 408.4.c.1 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 19 | * directe chronométrées ; 408.4.b-c : le tour en cours puis **trois** tours ;… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 20 | * **sans écart** requis ; 408.4.c.3 : à égalité, on joue jusqu'au point suivant… |
| 408.4.d | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 20 | * **sans écart** requis ; 408.4.c.3 : à égalité, on joue jusqu'au point suivant… |
| 408.3 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 24 | * nombre par motif sur sa ligne. Le Bo3 (408.3) est hors v1 ;… |
| 408.4.d | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 25 | * moteur, et il est écrit ici pour que le nombre de 408.4.d n'ait pas, lui non… |
| 408.2.a | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 32 | /** 408.2.a « three additional turns » ; 408.4.c « three additional turns ». */ |
| 408.4.c | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 32 | /** 408.2.a « three additional turns » ; 408.4.c « three additional turns ». */ |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 40 | /** 408.2.b « a point lead of two or more » ; 408.4.c.1 « the most points » —… |
| 408.4.c.1 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 40 | /** 408.2.b « a point lead of two or more » ; 408.4.c.1 « the most points » —… |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 49 | /** 408.2.b « the game is a draw » ; 408.4.c.3 : l'égalité ne finit pas, elle… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 49 | /** 408.2.b « the game is a draw » ; 408.4.c.3 : l'égalité ne finit pas, elle… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 58 | /** 408.4.c.3 « players continue to play until the next point is scored ». */ |
| 408.2.d | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 67 | /** 408.2.d « no new game is started » (`null`) ; 408.4.d « five additional… |
| 408.4.d | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 67 | /** 408.2.d « no new game is started » (`null`) ; 408.4.d « five additional… |
| 408.2.b | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 77 | * Le fait de fin d'une partie que l'overtime termine **au terme des tours… |
| 408.4.c.1 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 78 | * (une avance de deux points, sinon la nulle) ; 408.4.c.1 (le plus de points).… |
| 408.4.c.3 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 89 | /** 408.4.c.3 — le fait de fin d'une partie que le point suivant a tranchée en… |
| 408.2 | documentaire | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 89 | /** 408.4.c.3 — le fait de fin d'une partie que le point suivant a tranchée en… |
| 408.2 | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 106 | self::Standard408_2 => ['408.2', '408.2.a', '408.2.b', '408.2.d'], |
| 408.2.a | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 106 | self::Standard408_2 => ['408.2', '408.2.a', '408.2.b', '408.2.d'], |
| 408.2.b | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 106 | self::Standard408_2 => ['408.2', '408.2.a', '408.2.b', '408.2.d'], |
| 408.2.d | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 106 | self::Standard408_2 => ['408.2', '408.2.a', '408.2.b', '408.2.d'], |
| 408.4 | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 107 | self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3',… |
| 408.4.c | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 107 | self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3',… |
| 408.4.c.1 | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 107 | self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3',… |
| 408.4.c.3 | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 107 | self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3',… |
| 408.4.d | structurelle | `src/Plugin/Riftbound/Game/OvertimeRule.php` | 107 | self::SingleElimination408_4 => ['408.4', '408.4.c', '408.4.c.1', '408.4.c.3',… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 19 | * 131.4. … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 27 | * n'expire pas à la 317.2.c, et la 131.4 la fait réévaluer *à chaque fois qu'un… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 79 | * @param BoardPredicate\|null $condition ce que la passive exige de sa SOURCE… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostModifier.php` | 295 | * à chaque calcul comme toute condition (131.4). Un modificateur déjà… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 44 | * n'est stocké, tout est relu (`CostModifier` `#derive-jamais-stocke`, 131.4). |
| 131.4 | structurelle | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 285 | * ActivationDiscountShape} et traverse **`reaches()`**, donc sa condition… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 327 | // condition sur la source (131.4) et compte la population du « *for each* »… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 684 | * relue (131.4). Un carton de Battlefield en est une source pour son CONTRÔLEUR |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 892 | * la source est sur le Board, sa condition est vraie (131.4 — « *while I'm at a… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Play/CostResolver.php` | 1172 | // 131.4 — la condition de la passive se relit ICI, sur sa source, à chaque… |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Game/Play/PlayLocation.php` | 107 | * Le rang du Battlefield visé, ou `null` pour la Base (355.2.a.1). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Game/Turn/ProcedureReplacements.php` | 128 | // 131.4 — « *While I'm at a battlefield* » : relu sur la SOURCE. |
| 464.1.b | structurelle | `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` | 1004 | "description": "Changes an object's controller to the acting player (rule 189,… |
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
| 408.2 | documentaire | `src/Plugin/Riftbound/Scenario/ScenarioFreezer.php` | 32 | * Player réel, 408.2). Le gabarit n'écrit donc **jamais** l'option `clock` du… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ActivationDiscountShape.php` | 39 | * \| où vit la condition \| sur la **capacité** (131.4) \| sur le **pas**, ce… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ActivationDiscountShape.php` | 356 | * 131.4 — ce que la remise exige du Board, relu **à chaque calcul de coût**. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ConditionalPassiveShape.php` | 13 | * 131.4 … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 45 | * La **condition** de la capacité d'abord (131.4 — c'est elle qui vaut pour… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1264 | * 131.4 — ce que la passive exige de sa SOURCE **ou de son contrôleur**,… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1370 | // coût comme toute remise (131.4, `#derive-jamais-stocke`). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php` | 1379 | // 131.4 / 359.3.f.1 — le dictionnaire des conditions qui interrogent la SOURCE… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php` | 76 | * 131.4, donc la remise est relue à chaque calcul). Les natures qu'aucun… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/EmpoweredAbility.php` | 198 | * toute condition de passive de coût (131.4, `SourceConditionShape`) et que… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/HideCostShape.php` | 32 | * **Rien n'est stocké** : le coût se relit de l'artefact à chaque question… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/ProcedureReplacementShape.php` | 90 | // 131.4 — « *While I'm at a battlefield* » : l'état de la SOURCE, relu à la… |
| 355.2.a.1 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundBaseView.php` | 301 | * Une unité peut entrer à sa Base (355.2.a.1) et y être équipée : la 719.3 met… |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` | 3148 | // passives : `CostResolver` relit l'artefact à chaque calcul de coût (131.4, |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` | 3247 | // `#rien-nest-stocke` relit l'artefact à chaque question de coût (131.4). |
| 131.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundHiddenCards.php` | 49 | * geste fait remonter le prix au `[A]` de la règle (131.4, 358.2), donc le… |
| 408.2 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php` | 334 | // 408.2 / 408.4 (task 3.3) — l'horloge du mode, publique et identique aux deux… |
| 408.4 | documentaire | `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php` | 334 | // 408.2 / 408.4 (task 3.3) — l'horloge du mode, publique et identique aux deux… |
| 233 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/limits.md` | 2188 | elle et `47340691`, d'autres tasks ont déplacé le compte de pas — l'écart est… |
| 118.1.a | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 98 | départ (le mulligan de 118.1.a), et le rune deck. |
| 101.2 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 101.4 | documentaire | `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` | 132 | les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en… |
| 501 | structurelle | `tests/Api/GameSessionCyberpunkEngineFailureTest.php` | 153 | yield '501' => [ |
| 500 | structurelle | `tests/Api/GameSessionCyberpunkEngineFailureTest.php` | 159 | yield '500' => [ |
| 222 | documentaire | `tests/Api/GameSessionPlaySpellTest.php` | 98 | * of friendly Bomb tokens* », `unparsed_context: kill`, refus nommé de la 222.… |
| 100.1 | structurelle | `tests/Api/RulebookLocaleTest.php` | 129 | foreach (['riftbound' => '103.2.b', 'magic' => '100.1'] as $slug => $index) { |
| 100.1 | structurelle | `tests/Api/RulebookLocaleTest.php` | 138 | $this->raw(sprintf('/rules/100.1?game=%d', $magic->getId())), |
| 472.x | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 101 | * révision antérieure du règlement numérotait les couches en `472.x` et le «… |
| 741.1 | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 102 | * `741.1`, et ces numéros ont bougé sans que rien ne rougisse. Les reprendre… |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 113 | // « *Changes an object's controller … rule 464.1.b for battlefields* ». La 466… |
| 464.1.b | structurelle | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 116 | 'gain_control' => ['464.1.b'], |
| 464.1.b | documentaire | `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | 299 | * Un desserrage nommé se garde des deux côtés : le jour où une révision recrée… |
| 233 | documentaire | `tests/Plugin/Riftbound/Ast/MechanicFacetTest.php` | 24 | * Deux familles de tests, et la seconde est celle qui fonde la task : le relevé… |
| 233 | documentaire | `tests/Plugin/Riftbound/Ast/MechanicFacetTest.php` | 83 | // La famille `replay:` est un VERBE de la facette, tel que la 233 l'a écrit —… |
| 233 | documentaire | `tests/Plugin/Riftbound/Ast/MechanicFacetTest.php` | 106 | /** Les `alternatives` d'un déclencheur, lues par `TriggerListening` comme… |
| 999 | structurelle | `tests/Plugin/Riftbound/Command/RiftboundScenarioFreezeCommandTest.php` | 144 | $tester = $this->freeze($this->playedSession(3), ['--name' => 'nowhere',… |
| 408.2 | documentaire | `tests/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReaderTest.php` | 101 | /** En overtime 408.2 : mon écart moins l'écart requis — atteint (≥ 0) ou non… |
| 408.4 | documentaire | `tests/Plugin/Riftbound/Game/Decision/Evaluation/PointTempoReaderTest.php` | 124 | /** Sous 408.4, aucun écart n'est exigé : `unavailable (no_winning_lead)`. */ |
| 487.x | documentaire | `tests/Plugin/Riftbound/Game/ModeParametersTest.php` | 101 | * 315.3.b, 431.4.a et 487.x sont des lignes du règlement de JEU : celles-là se… |
| 408.2 | documentaire | `tests/Plugin/Riftbound/Game/ModeParametersTest.php` | 116 | * nomme une règle d'overtime ni ne cite `408.2` / `408.4` hors commentaire —… |
| 408.4 | documentaire | `tests/Plugin/Riftbound/Game/ModeParametersTest.php` | 116 | * nomme une règle d'overtime ni ne cite `408.2` / `408.4` hors commentaire —… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Game/Play/CostResolverTest.php` | 193 | * **131.4 — la condition de la passive est relue à CHAQUE calcul, sur sa… |
| 408.2 | documentaire | `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` | 363 | // 408.2 / 408.4 (task 3.3) — le temps déclaré : hors d'une partie en cours, ou… |
| 408.4 | documentaire | `tests/Plugin/Riftbound/Game/RefusalCodeTest.php` | 363 | // 408.2 / 408.4 (task 3.3) — le temps déclaré : hors d'une partie en cours, ou… |
| 118.1.a | documentaire | `tests/Plugin/Riftbound/Kpi/RiftboundDrawablePopulationTest.php` | 120 | // the mulligan of KPI 11 digs into what the hand left behind (rule 118.1.a),… |
| 131.4 | structurelle | `tests/Plugin/Riftbound/Service/GameSetup/RadianceRemainderOfferedFormsTest.php` | 73 | self::assertSame([],… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 33 | * 131.4. … re-evaluated whenever the cost is computed. |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 113 | * **131.4 / 358.2 — le prix REMONTE** (`#rien-nest-fige`) : la même capacité,… |
| 131.4 | structurelle | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 128 | 'rule 131.4 : une remise se réévalue à chaque calcul, elle n’est jamais figée', |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 158 | // Une constante sous CONDITION (131.4) |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundActivationDiscountTest.php` | 161 | /** **131.4** — « *[3] less if you control 4 or fewer runes* » : la condition… |
| 131.4 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundHideViewTest.php` | 180 | * **131.4 / 358.2 — rien n'est stocké**, donc une `Swift Scout` qui meurt fait… |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 213 | 'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 214 | 'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 215 | 'rad-133-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 216 | 'rad-133a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 929 | 'rad-030-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 959 | 'rad-077-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 976 | 'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 977 | 'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 1703 | 'rad-030-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 1742 | 'rad-077-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 1762 | 'rad-112-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 223 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 1763 | 'rad-112a-167', // corpus 2026-10-11 : 15 cartes Radiance révélées après la 223 |
| 222 | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php` | 2527 | * refus nommé de la 222). Même couche `not_executable`, un prix (2 Energy, 1… |
| 408.2.b | documentaire | `tests/Plugin/Riftbound/Service/GameSetup/RiftboundTimeDeclarationTest.php` | 21 | * déclaré au tour 5 du siège 0, le siège 0 finit, trois tours supplémentaires,… |
| 900 | documentaire | `tests/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParserTest.php` | 92 | #### 900. Glossary |

## Ce que la grammaire ne sait pas classer

Un nombre de trois chiffres qui **tombe dans la plage du règlement** mais qu'aucune preuve n'accompagne — ni segment, ni mot annonceur, ni parenthèse de citation. C'est presque toujours un compte de mesure ; le lister plutôt que le jeter est ce qui permet d'en juger. Groupé par nombre, les dix plus fréquents en tête.

| Nombre | Occurrences | Un exemple |
|---|---|---|
| 422 | 384 | `.agent/database.md` — tout identifiant hors de la liste fermée est refusé en `422` |
| 200 | 343 | `CLAUDE.md` — # written there and served, as POST /cyberpunk_tcg/{advance,answer,legal-actions,play}: `200`,… |
| 155 | 337 | `docs/tasks/cyberpunk/E11-moteur-rust/3.26-les-remplacements.md` — action of the `order_replacements`… |
| 150 | 289 | `docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md` — `create_token:undescribed_types:{nom}` (150,… |
| 154 | 280 | `docs/adr/0507-quatre-reponses-sur-le-corpus-cyberpunk-spend-nom-francais-absent-rarete-sets-beta.md` — La… |
| 108 | 264 | `docs/CLAUDE_CODE_HANDOFF.md` — **Traité cette session : les 3 mots-clés Vendetta** (108 des 239 diagnostics,… |
| 429 | 260 | `docs/rules-diff-2026-10-09.md` — \| 141.1.a.4 \| **Units** can be **Killed.** _See_ **_rule 428. Kill_**… \|… |
| 100 | 257 | `docs/CLAUDE_CODE_HANDOFF.md` — 100+) ressort comme "différent", noyant les vrais changements sémantiques. Si… |
| 117 | 255 | `docs/CLAUDE_CODE_HANDOFF.md` — **Résultat mesuré** : 239 → **153 diagnostics**, 145 → **117 cartes**. Les 108 |
| 101 | 233 | `docs/etude/dictionnaire-termes.md` — \| Terminal state \| état terminal \| Un état où le résultat est fixé :… |
| 107 | 217 | `docs/adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md` — Les 146 refus d'OGS + OGN (125 textes… |
| 119 | 215 | `docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md` — **Décideur** : tranché par les règles 180.1, 186.1… |
| 102 | 208 | `docs/CARDAST.md` — « here » **postnominal** (102 artefacts), et que le moteur lit depuis la task-40 tranche… |
| 124 | 193 | `.agent/mesures.md` — <a id="static-arithmetic-remesure"></a>**`#static-arithmetic-remesure`** (2026-08-30) →… |
| 103 | 192 | `.agent/mesures.md` — <a id="cible-declenchee-remesure"></a>**`#cible-declenchee-remesure`** (2026-08-27) →… |
| 115 | 182 | `docs/getdesign.md` — \| 115 \| Ordre du tour \| **Aléatoire** \| Modale de révélation \| |
| 120 | 181 | `.agent/ai.md` — (méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10 |
| 136 | 181 | `.agent/mesures.md` — <a id="une-seule-ecoute"></a>**`#une-seule-ecoute`** (—) →… |
| 404 | 178 | `.agent/plugin.md` — \| `GameSessionScreenlessInterface` \| qu'un jeu qui sait démarrer une partie n'a pas… |
| 206 | 177 | `docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md` — `.agent/moteur.md` (lignes 206–211), au commit… |
| 110 | 170 | `.agent/mesures.md` — <a id="empowered-ability-remesure"></a>**`#empowered-ability-remesure`** (2026-08-27) →… |
| 363 | 163 | `docs/adr/0055-schema-1-40-le-deflect-accorde.md` — Onze cartes du corpus l'accordent, toutes par une passive… |
| 144 | 155 | `.agent/mesures.md` — <a id="return-et-move-remesure"></a>**`#return-et-move-remesure`** (2026-08-31) →… |
| 118 | 154 | `docs/getdesign.md` — \| 118 \| Début \| Automatique \| Récapitulatif, un bouton \| |
| 114 | 149 | `docs/adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md` — **Décideur** : la task-199 (plan 30,… |

## Le `CLAUDE.md` racine ne doit citer aucun numéro

C'est une règle du dépôt, écrite dans ce fichier même : « *le moment où la racine explique ce que fait telle règle numérotée, un second jeu hérite d'une affirmation qui est fausse pour lui* ».

**7 écarts**, listés et **non corrigés ici** — les reprendre est un travail de rédaction, pas de recensement.

| Ligne | Règle | Contexte |
|---|---|---|
| 491 | 340.1 | `EffectExecutor` (task-04, rule 340.1 — it resolves a Chain Item's instructions and, since |
| 493 | 475 | 475-482 — an object's current Might, recomputed on every read from printed characteristics, |
| 493 | 482 | 475-482 — an object's current Might, recomputed on every read from printed characteristics, |
| 500 | 480 | dependency (480-481) has no producer and no branch — the Trait layer (479.2) is written since |
| 500 | 481 | dependency (480-481) has no producer and no branch — the Trait layer (479.2) is written since |
| 500 | 479.2 | dependency (480-481) has no producer and no branch — the Trait layer (479.2) is written since |
| 502 | 479.4.b | cost. Snapshotting (479.4.b) is written since task-92 and moves no schema: what the rule remembers |
