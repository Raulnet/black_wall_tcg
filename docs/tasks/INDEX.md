# Index des tasks — par chantier et par étape

Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans `make docs-check`. La forme est dans [`.claude/DECOUPAGE.md`](../../.claude/DECOUPAGE.md) : d'une task, seul son en-tête d'une ligne est lu.

## ecrans

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E1 | Toutes les vues collection du site (`/cards`, `/sessions`, `/decks`) sont paginées de la même façon : pagination classique, pas de défilement infini, `N–M sur T` toujours affiché, les critères rejoués d'une page à l'autre. | 1/1 | [README](ecrans/E1-listes-paginees/README.md) |

### Écrans — E1 : Les vues collection paginées

- [x] [task-237](ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md) — La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions` · V5

## phase-3

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | **0. Préalables** — le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht (§9.4 ; ⚖️ champion choisi, ⚖️ `Resources/Decks/` ou dossier de test) ; les trois ADR de §11.2 et la réécriture au présent de `.agent/ai.md` et de `docs/PROJECT_GUIDELINES.md` §6-8 | 4/4 | [README](phase-3/E0-prealables/README.md) |
| E1 | **1. Étage information** — `PlayGame` / `AnalyseGame`, les cases, le service de croyance et ses trois familles génériques, la source de pioche et la politique déclarée d'actions (graine `null`, tests seulement), le test d'invariance, Utrecht-A et Utrecht-B en scénarios (§2, §3.1, §9) | 41/41 | [README](phase-3/E1-etage-information/README.md) |
| E2 | **2. Chaîne offline** — l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck suivi dans git, les versions de classification (§4, §5) | 21/34 | [README](phase-3/E2-chaine-offline/README.md) |
| E3 | **3. Évaluateur** — lectures par lieu (scission d'`on_board`), flux, termes de système, horloge du mode et paramètres du mode, phase ; portes et `D(S)` ; comparaison en cinq étages et tirage à graine (§6, §7). **Q17** se tranche ici, avant le test d'accord sur les bandes : les positions de référence au-delà d'Utrecht | 0/0 | [README](phase-3/E3-evaluateur/README.md) |
| E4 | **4. Plans** — portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour (§3.3, §5) | 0/0 | [README](phase-3/E4-plans/README.md) |
| E5 | **5. Snapshot de l'IA et coach** — Projection conservée, modèle adverse, bluff en deux formes, gabarit de sortie et profil de qualité, revue, cas d'étude ; magasin des Plays et découverte ; mémoire du deck en dernier (§3, §8). **Q12** se tranche ici : durée de conservation du modèle d'un adversaire humain et données personnelles | 0/0 | [README](phase-3/E5-snapshot-et-coach/README.md) |

### Phase 3 — E0 : Préalables

- [x] [task-235](phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md) — Le workflow de la phase 3 : des dossiers d'étape, un index généré, une validation à la main, le suivi dans le dépôt · V0
- [x] [task-236](phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md) — Le convertisseur riftbound.gg → format du dépôt, et les huit listes d'Utrecht dans le corpus · V2
- [x] [task-238](phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md) — Les tasks dans le dossier de leur étape : le déplacement, l'index qui le vérifie, les liens réécrits · V0
- [x] [task-239](phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md) — Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent · V0

### Phase 3 — E1 : Étage information

- [x] [0.1](phase-3/E1-etage-information/0.1-l-index-lit-la-numerotation-par-vague.md) — L'index des tasks lit la numérotation par vague · V0
- [x] [1.1](phase-3/E1-etage-information/1.1-term-l-enveloppe-de-resultat-core.md) — `Term`, l'enveloppe de résultat Core · V1
- [x] [1.2](phase-3/E1-etage-information/1.2-playgameinterface.md) — `PlayGameInterface`, le contrat du contexte de jeu · V1
- [x] [1.3](phase-3/E1-etage-information/1.3-analysegameinterface.md) — `AnalyseGameInterface`, le contrat du contexte d'analyse · V1
- [x] [1.4](phase-3/E1-etage-information/1.4-informationbox-et-informationlevel.md) — `InformationBox` et `InformationLevel`, le vocabulaire des cases et ses préréglages · V1
- [x] [1.5](phase-3/E1-etage-information/1.5-informationboxes-l-ensemble-valide.md) — `InformationBoxes`, l'ensemble coché validé · V1
- [x] [1.6](phase-3/E1-etage-information/1.6-playgamecontext.md) — `PlayGameContext`, avec `Knowledge` et `Projection` vides · V1
- [x] [1.7](phase-3/E1-etage-information/1.7-le-test-de-frontiere-rft-ia-001.md) — Le test de frontière RFT-IA-001 · V1
- [x] [1.8](phase-3/E1-etage-information/1.8-randomoperations-le-contrat-des-operations-aleatoires.md) — `RandomOperations`, le contrat des opérations aléatoires du moteur · V1
- [x] [1.9](phase-3/E1-etage-information/1.9-declaredanswers-les-reponses-declarees-nommees-par-leur-contenu.md) — `DeclaredAnswers`, les réponses déclarées d'un siège, nommées par leur contenu · V1
- [x] [1.10](phase-3/E1-etage-information/1.10-scenario-schema-json.md) — `Scenario.schema.json`, le format d'un scénario scripté · V1
- [x] [1.11](phase-3/E1-etage-information/1.11-scenario-l-objet-valeur.md) — `Scenario`, l'objet valeur d'un scénario lu · V1
- [x] [1.12](phase-3/E1-etage-information/1.12-knowledge-le-contenu-des-niveaux-1-et-2.md) — `Knowledge`, le contenu de la Connaissance aux niveaux 1 et 2 · V1
- [x] [1.13](phase-3/E1-etage-information/1.13-planhypothesis-et-les-trois-familles-generiques.md) — `PlanHypothesis` et `OpponentPlanFamily`, les trois familles génériques du plan adverse · V1
- [x] [1.14](phase-3/E1-etage-information/1.14-publichistory-l-historique-public-d-un-siege.md) — `PublicHistory`, l'historique public tel qu'un siège l'a vu · V1
- [x] [2.1](phase-3/E1-etage-information/2.1-playgameservice.md) — `PlayGameService`, le résolveur du contexte de jeu · V2
- [x] [2.2](phase-3/E1-etage-information/2.2-analysegameservice.md) — `AnalyseGameService`, le résolveur du contexte d'analyse · V2
- [x] [2.3](phase-3/E1-etage-information/2.3-seededrandomoperations.md) — `SeededRandomOperations`, le hasard d'aujourd'hui derrière le contrat · V2
- [x] [2.4](phase-3/E1-etage-information/2.4-declaredrandomoperations.md) — `DeclaredRandomOperations`, la source de pioche déclarée · V2
- [x] [2.5](phase-3/E1-etage-information/2.5-declareddiscretionarypolicy.md) — `DeclaredMainPhasePolicy`, la politique déclarée pour la Main Phase (411.1) · V2
- [x] [2.6](phase-3/E1-etage-information/2.6-declaredpaymentpolicy.md) — `DeclaredPaymentPolicy`, la politique déclarée pour le paiement (445) · V2
- [x] [2.7](phase-3/E1-etage-information/2.7-declaredreactionpolicy.md) — `DeclaredReactionPolicy`, la politique déclarée pour la Reaction (359.3.c) · V2
- [x] [2.8](phase-3/E1-etage-information/2.8-declaredshowdownpolicy.md) — `DeclaredShowdownPolicy`, la politique déclarée pour le Showdown · V2
- [x] [2.9](phase-3/E1-etage-information/2.9-declaredtargetpolicy.md) — `DeclaredTargetPolicy`, la politique déclarée pour le ciblage · V2
- [x] [2.10](phase-3/E1-etage-information/2.10-declaredchoicepolicy.md) — `DeclaredChoicePolicy`, la politique déclarée pour le choix (355, 423.1.a) · V2
- [x] [2.11](phase-3/E1-etage-information/2.11-declaredordertriggerspolicy.md) — `DeclaredOrderTriggersPolicy`, la politique déclarée pour l'ordre des déclenchées · V2
- [x] [2.12](phase-3/E1-etage-information/2.12-scenarioreader.md) — `ScenarioReader`, le lecteur qui valide un fichier de scénario · V2
- [x] [2.13](phase-3/E1-etage-information/2.13-seencardscounter.md) — `SeenCardsCounter`, le comptage des cartes adverses vues · V2
- [x] [2.14](phase-3/E1-etage-information/2.14-drawprobabilitycalculator.md) — `DrawProbabilityCalculator`, les probabilités de pioche par `Hypergeometric` · V2
- [x] [3.1](phase-3/E1-etage-information/3.1-playgamecontextfactory.md) — `PlayGameContextFactory`, le contexte d'un siège depuis un snapshot · V3
- [x] [3.2](phase-3/E1-etage-information/3.2-riftboundplaygame.md) — `RiftboundPlayGame`, l'implémentation du contrat de jeu · V3
- [x] [3.3](phase-3/E1-etage-information/3.3-analysegamecontext.md) — `AnalyseGameContext`, l'état complet et la vue de siège par composition · V3
- [x] [3.4](phase-3/E1-etage-information/3.4-riftboundanalysegame.md) — `RiftboundAnalyseGame`, l'implémentation du contrat d'analyse · V3
- [x] [3.5](phase-3/E1-etage-information/3.5-boardgame-delegue-ses-operations-aleatoires.md) — `Boardgame` et la mise en place délèguent leurs opérations aléatoires au contrat · V3
- [x] [3.6](phase-3/E1-etage-information/3.6-la-graine-nulle-refusee-hors-test.md) — La graine `null` : exigée déclarée, refusée hors test et sur le chemin de session · V3
- [x] [3.7](phase-3/E1-etage-information/3.7-publichistoryfactory.md) — `PublicHistoryFactory`, l'historique public d'un siège depuis une session · V3
- [x] [3.8](phase-3/E1-etage-information/3.8-beliefservice-extend-et-rebuild.md) — `BeliefService`, la Connaissance par `extend` et `rebuild`, et leur égalité · V3
- [x] [3.9](phase-3/E1-etage-information/3.9-playgamecontextfactory-porte-la-connaissance.md) — `PlayGameContextFactory` porte la Connaissance · V3
- [x] [3.10](phase-3/E1-etage-information/3.10-scenariorunner-verdict-et-explication.md) — `ScenarioRunner`, le coureur à deux niveaux : verdict et explication · V3
- [x] [5.1](phase-3/E1-etage-information/5.1-les-scenarios-joues-par-phpunit-et-le-premier-fichier.md) — Les scénarios joués par PHPUnit, et le premier fichier · V5
- [x] [5.2](phase-3/E1-etage-information/5.2-le-test-d-invariance.md) — Le test d'invariance : mêmes faits publics, mains cachées différentes, même décision · V5

### Phase 3 — E2 : Chaîne offline

- [x] [1.1](phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md) — Les enums fermés de la classification : `EffectFamily`, `Cadence`, `Side`, `Speed` · V1
- [x] [1.2](phase-3/E2-chaine-offline/1.2-resourcesource.md) — `ResourceSource`, une source de ressources et ses cinq propriétés · V1
- [x] [1.3](phase-3/E2-chaine-offline/1.3-cardclassification.md) — `CardClassification`, ce que l'index général dit d'une carte seule · V1
- [x] [1.4](phase-3/E2-chaine-offline/1.4-classificationversion.md) — `ClassificationVersion`, ce qu'une décision enregistrera de la classification · V1
- [x] [1.5](phase-3/E2-chaine-offline/1.5-la-section-classification-de-l-index-general.md) — La section `classification` de l'index général : schéma 1.2 → 1.3 et son lecteur · V1
- [x] [1.6](phase-3/E2-chaine-offline/1.6-preconditionvariable.md) — `PreconditionVariable`, le vocabulaire fermé des préconditions d'un Play · V1
- [x] [1.6.1](phase-3/E2-chaine-offline/1.6.1-publicfacts-porte-le-tour-le-score-et-le-tenant-d-un-champ-de-bataille.md) — `PublicFacts` porte le tour, le score et le tenant de chaque champ de bataille · V1
- [x] [1.6.2](phase-3/E2-chaine-offline/1.6.2-preconditionvariable-lit-le-tour-le-score-et-les-champs-tenus.md) — `PreconditionVariable` lit le tour, le score et les champs de bataille tenus · V1
- [x] [1.7](phase-3/E2-chaine-offline/1.7-reservation.md) — `Reservation`, le vecteur d'une étape sur les dimensions du coût · V1
- [x] [1.8](phase-3/E2-chaine-offline/1.8-play-schema-json.md) — `Play.schema.json`, le schéma fermé d'un Play, et le README du magasin · V1
- [x] [1.9](phase-3/E2-chaine-offline/1.9-play-l-objet-valeur.md) — `Play` et ses parties, l'objet valeur d'un Play · V1
- [x] [1.10](phase-3/E2-chaine-offline/1.10-les-trois-plays-des-familles-de-08-6-4.md) — Les trois Plays des familles de `08-6-4`, écrits à la main · V1
- [x] [1.11](phase-3/E2-chaine-offline/1.11-playbook-schema-json-v2.md) — `Playbook.schema.json`, la v2 qui englobe la v1 · V1
- [x] [1.12](phase-3/E2-chaine-offline/1.12-deckplaybook-v2-les-objets-valeur.md) — `DeckPlaybook` v2 : `PlayReference` et `DeckValues` · V1
- [x] [1.13](phase-3/E2-chaine-offline/1.13-deckindex-schema-json.md) — `DeckIndex.schema.json`, ce qu'un index de deck porte · V1
- [x] [1.14](phase-3/E2-chaine-offline/1.14-deckindex-les-objets-valeur.md) — `DeckIndex`, `CardUsage`, `DeckIndexVersion`, l'index du deck en objets · V1
- [x] [2.1](phase-3/E2-chaine-offline/2.1-resourcesourcereader.md) — `ResourceSourceReader`, les sources de ressources d'une carte depuis son AST · V2
- [x] [2.2](phase-3/E2-chaine-offline/2.2-replaceablepowerreader.md) — `ReplaceablePowerReader`, la puissance remplaçable d'une carte · V2
- [x] [2.3](phase-3/E2-chaine-offline/2.3-cardclassifier.md) — `CardClassifier`, de l'AST et des dictionnaires à `CardClassification` · V2
- [x] [2.4](phase-3/E2-chaine-offline/2.4-playreader.md) — `PlayReader`, le lecteur qui valide un fichier de Play · V2
- [x] [2.5](phase-3/E2-chaine-offline/2.5-preconditionboxchecker.md) — `PreconditionBoxChecker`, une précondition contre des cases d'information · V2
- [ ] [2.6](phase-3/E2-chaine-offline/2.6-deckplaybookloader-lit-la-v2.md) — `DeckPlaybookLoader` lit la v2, et toujours la v1 · V2
- [ ] [2.7](phase-3/E2-chaine-offline/2.7-riftboundplaybookwriter-ecrit-la-v2.md) — `RiftboundPlaybookWriter` écrit la v2 avec ses aveux · V2
- [ ] [2.8](phase-3/E2-chaine-offline/2.8-usagecompiler.md) — `UsageCompiler`, du Playbook et de la classification aux usages d'une carte · V2
- [ ] [2.9](phase-3/E2-chaine-offline/2.9-deckindexreader.md) — `DeckIndexReader`, le lecteur d'un index de deck et sa fraîcheur · V2
- [ ] [3.1](phase-3/E2-chaine-offline/3.1-interactionindexbuilder-elargi.md) — `InteractionIndexBuilder` élargi : la section `classification` et le schéma 1.3 · V3
- [ ] [3.2](phase-3/E2-chaine-offline/3.2-playstore.md) — `PlayStore`, le magasin des Plays et ce qui sert en partie · V3
- [ ] [3.3](phase-3/E2-chaine-offline/3.3-riftboundplaybookderiver-ecrit-la-v2.md) — `RiftboundPlaybookDeriver` écrit la v2 : références vides, données en aveux · V3
- [ ] [3.4](phase-3/E2-chaine-offline/3.4-deckindexcompiler.md) — `DeckIndexCompiler`, du Playbook d'un deck à son `index.json` · V3
- [ ] [4.1](phase-3/E2-chaine-offline/4.1-index-build-publie-la-classification.md) — `riftbound:index:build` publie la classification · V4
- [ ] [4.2](phase-3/E2-chaine-offline/4.2-playbook-derive-ecrit-la-v2-des-34-listes.md) — `riftbound:playbook:derive` écrit la v2 pour les 34 listes · V4
- [ ] [4.3](phase-3/E2-chaine-offline/4.3-deck-index-build.md) — `riftbound:deck-index:build` et les 34 index de deck suivis · V4
- [ ] [5.1](phase-3/E2-chaine-offline/5.1-deck-index-check.md) — `make deck-index-check`, le garde qui recompile et rougit sur un diff · V5
- [ ] [5.2](phase-3/E2-chaine-offline/5.2-la-mesure-de-cloture-de-e2.md) — La mesure de clôture de E2 · V5

### Phase 3 — E3 : Évaluateur

*Aucune task cadrée.*

### Phase 3 — E4 : Plans

*Aucune task cadrée.*

### Phase 3 — E5 : Snapshot de l'IA et coach

*Aucune task cadrée.*

---

**234 tasks sans en-tête** — celles d'avant la forme, comptées sans être listées ([ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), ⚖️ n°2).
