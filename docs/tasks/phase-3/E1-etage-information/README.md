# Phase 3 — E1 : Étage information

**Chantier :** phase-3 · **Étape :** E1 · **Source :** [`.agent/roadmap.md`](../../../../.agent/roadmap.md#phase-3--ia-riftbound) case 1, [guideline §14](../../../guideline-ia-coach.md#14-ordre-de-construction) point 1

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> **1. Étage information** — `PlayGame` / `AnalyseGame`, les cases, le service de croyance et ses trois familles génériques, la source de pioche et la politique déclarée d'actions (graine `null`, tests seulement), le test d'invariance, Utrecht-A et Utrecht-B en scénarios (§2, §3.1, §9)

*Recopié mot pour mot de la case de la roadmap, retours à la ligne joints.*

## Critère de sortie

> Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.
>
> 1. **Étage information** : `PlayGame` / `AnalyseGame` comme contrats, les cases, le service de croyance avec les trois familles génériques, la source de pioche et la politique déclarée d'actions, le test d'invariance, Utrecht-A et Utrecht-B en scénarios.

*Recopié mot pour mot de la guideline §14 : sa phrase d'ouverture, puis le point de l'étape.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-l-index-lit-la-numerotation-par-vague.md) | L'index des tasks lit la numérotation par vague | V0 |
| [1.1](1.1-term-l-enveloppe-de-resultat-core.md) | `Term`, l'enveloppe de résultat Core | V1 |
| [1.2](1.2-playgameinterface.md) | `PlayGameInterface`, le contrat du contexte de jeu | V1 |
| [1.3](1.3-analysegameinterface.md) | `AnalyseGameInterface`, le contrat du contexte d'analyse | V1 |
| [1.4](1.4-informationbox-et-informationlevel.md) | `InformationBox` et `InformationLevel`, le vocabulaire des cases et ses préréglages | V1 |
| [1.5](1.5-informationboxes-l-ensemble-valide.md) | `InformationBoxes`, l'ensemble coché validé | V1 |
| [1.6](1.6-playgamecontext.md) | `PlayGameContext`, avec `Knowledge` et `Projection` vides | V1 |
| [1.7](1.7-le-test-de-frontiere-rft-ia-001.md) | Le test de frontière RFT-IA-001 | V1 |
| [2.1](2.1-playgameservice.md) | `PlayGameService`, le résolveur du contexte de jeu | V2 |
| [2.2](2.2-analysegameservice.md) | `AnalyseGameService`, le résolveur du contexte d'analyse | V2 |
| [3.1](3.1-playgamecontextfactory.md) | `PlayGameContextFactory`, le contexte d'un siège depuis un snapshot | V3 |
| [3.2](3.2-riftboundplaygame.md) | `RiftboundPlayGame`, l'implémentation du contrat de jeu | V3 |
| [3.3](3.3-analysegamecontext.md) | `AnalyseGameContext`, l'état complet et la vue de siège par composition | V3 |
| [3.4](3.4-riftboundanalysegame.md) | `RiftboundAnalyseGame`, l'implémentation du contrat d'analyse (A) | V3 |
| [1.8](1.8-randomoperations-le-contrat-des-operations-aleatoires.md) | `RandomOperations`, le contrat des opérations aléatoires du moteur (B) | V1 |
| [1.9](1.9-declaredanswers-les-reponses-declarees-nommees-par-leur-contenu.md) | `DeclaredAnswers`, les réponses déclarées d'un siège, nommées par leur contenu (B) | V1 |
| [1.10](1.10-scenario-schema-json.md) | `Scenario.schema.json`, le format d'un scénario scripté (C) | V1 |
| [1.11](1.11-scenario-l-objet-valeur.md) | `Scenario`, l'objet valeur d'un scénario lu (C) | V1 |
| [1.12](1.12-knowledge-le-contenu-des-niveaux-1-et-2.md) | `Knowledge`, le contenu de la Connaissance aux niveaux 1 et 2 (D) | V1 |
| [1.13](1.13-planhypothesis-et-les-trois-familles-generiques.md) | `PlanHypothesis` et `OpponentPlanFamily`, les trois familles génériques (D) | V1 |
| [1.14](1.14-publichistory-l-historique-public-d-un-siege.md) | `PublicHistory`, l'historique public tel qu'un siège l'a vu (D) | V1 |
| [2.3](2.3-seededrandomoperations.md) | `SeededRandomOperations`, le hasard d'aujourd'hui derrière le contrat (B) | V2 |
| [2.4](2.4-declaredrandomoperations.md) | `DeclaredRandomOperations`, la source de pioche déclarée (B) | V2 |
| [2.5](2.5-declareddiscretionarypolicy.md) | `DeclaredMainPhasePolicy` (B) | V2 |
| [2.6](2.6-declaredpaymentpolicy.md) | `DeclaredPaymentPolicy` (B) | V2 |
| [2.7](2.7-declaredreactionpolicy.md) | `DeclaredReactionPolicy` (B) | V2 |
| [2.8](2.8-declaredshowdownpolicy.md) | `DeclaredShowdownPolicy` (B) | V2 |
| [2.9](2.9-declaredtargetpolicy.md) | `DeclaredTargetPolicy` (B) | V2 |
| [2.10](2.10-declaredchoicepolicy.md) | `DeclaredChoicePolicy` (B) | V2 |
| [2.11](2.11-declaredordertriggerspolicy.md) | `DeclaredOrderTriggersPolicy` (B) | V2 |
| [2.12](2.12-scenarioreader.md) | `ScenarioReader`, le lecteur qui valide un fichier de scénario (C) | V2 |
| [2.13](2.13-seencardscounter.md) | `SeenCardsCounter`, le comptage des cartes adverses vues (D) | V2 |
| [2.14](2.14-drawprobabilitycalculator.md) | `DrawProbabilityCalculator`, les probabilités de pioche (D) | V2 |
| [3.5](3.5-boardgame-delegue-ses-operations-aleatoires.md) | `Boardgame` et la mise en place délèguent leurs opérations aléatoires au contrat (B) | V3 |
| [3.6](3.6-la-graine-nulle-refusee-hors-test.md) | La graine `null` : exigée déclarée, refusée hors test et sur le chemin de session (B) | V3 |
| [3.7](3.7-publichistoryfactory.md) | `PublicHistoryFactory`, l'historique public d'un siège depuis une session (D) | V3 |
| [3.8](3.8-beliefservice-extend-et-rebuild.md) | `BeliefService`, la Connaissance par `extend` et `rebuild`, et leur égalité (D) | V3 |
| [3.9](3.9-playgamecontextfactory-porte-la-connaissance.md) | `PlayGameContextFactory` porte la Connaissance (D) — ferme E1 | V3 |
| [3.10](3.10-scenariorunner-verdict-et-explication.md) | `ScenarioRunner`, le coureur à deux niveaux : verdict et explication (C) | V3 |
| [5.1](5.1-les-scenarios-joues-par-phpunit-et-le-premier-fichier.md) | Les scénarios joués par PHPUnit, et le premier fichier (C) | V5 |
| [5.2](5.2-le-test-d-invariance.md) | Le test d'invariance : mêmes faits publics, mains cachées différentes, même décision (C) | V5 |

Les tasks **A, B, C et D** du CADRAGE sont **quarante tasks** d'un contrat ou d'un service chacune (`1.1` → `5.2`, [ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)), cadrées le 2026-11-07 ; les sept ⚖️ de B, C et D (B1, B2, C1, C2, C3, D1, D2) sont confirmés par Raulnet le 2026-11-07, chacun sur sa recommandation, dans leurs fiches. Le découpage de [`CADRAGE.md`](CADRAGE.md) est **validé** le 2026-11-06 ([ADR 0166](../../../adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md)) : quatre tasks A → B → C → D, les ⚖️ n°6 à n°10 tranchés sur leur recommandation. **La task E (Utrecht-A et Utrecht-B en scénarios) est en pause** : reconstruire une position précise depuis la VOD coûte trop, l'étape se ferme sur D et ce point de l'objectif est livré en partie.

**Étape fermée le 2026-11-08** : 41 tasks livrées sur 41 (`0.1` → `5.2`), la dernière mergée en `e8bbdafb` ; mesure de clôture dans la [fiche 5.2](5.2-le-test-d-invariance.md#mesures-5-2) (core 137 → 155, engine 3 644 → 3 983, les deux `game:measure` nuls graine par graine : E1 n'a déplacé aucune partie à graine entière). Signal de fin d'étape sur `main` : suite `engine` **3 983 OK** en un processus (19 min 27 s) ; `make js-e2e-full` **98 / 99**, le seul rouge est `session-drag` « taper puis poser sur sa Base joue la carte, et les marques retombent », rouge pour la troisième fois de suite sans qu'aucun fichier front ait bougé — à instruire hors task, consigné dans `SUIVI.md`. Utrecht-A et Utrecht-B restent en pause ([ADR 0166](../../../adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md)) : ce point de l'objectif est livré en partie.

## Vagues

- **V0** questions ouvertes et décisions — 0.1 **livrée** (`780bc5ab`)
- **V1** contrats — `1.1` → `1.7` (A), `1.8`, `1.9` (B), `1.10`, `1.11` (C), `1.12` → `1.14` (D) — **toutes livrées** le 2026-11-08
- **V2** services logiques — `2.1`, `2.2` (A), `2.3` → `2.11` (B), `2.12` (C), `2.13`, `2.14` (D) — **toutes livrées** le 2026-11-08
- **V3** services métier — `3.1` → `3.4` (A, **livrées** le 2026-11-08 : **la task A est fermée**, mesure de clôture dans la [fiche 3.4](3.4-riftboundanalysegame.md#mesures-3-4), rien des treize tasks ne change une décision prise), `3.5`, `3.6` (B, **livrées** le 2026-11-08 : **la task B est fermée**, une partie à graine entière n'a pas bougé d'un pas, voir la [fiche 3.6](3.6-la-graine-nulle-refusee-hors-test.md#mesures-3-6)), `3.7` → `3.9` (D, **livrées** le 2026-11-08 : **la task D est fermée**, la Connaissance d'un siège est produite depuis son historique public, voir la [fiche 3.9](3.9-playgamecontextfactory-porte-la-connaissance.md#mesures-3-9)), `3.10` (C, **livrée** le 2026-11-08) — **V3 complète** le 2026-11-08
- **V4** exposants — rien à livrer : le coureur de scénario est un test, pas une commande (CADRAGE, task C)
- **V5** consommateurs — `5.1`, `5.2` (C)

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

6. **La forme de l'enveloppe de résultat Core** (nom du terme, valeur, échelle, statut, raison en clé) et le nom des contrats `PlayGame` / `AnalyseGame` (étape 1).
7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).

Le n° 7 couvre les étapes 1 à 3 : chacune tranche le nom et le découpage des services qu'elle livre.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
