# Phase 3 — E4 : Plans

**Chantier :** phase-3 · **Étape :** E4 · **Source :** [`.agent/roadmap.md`](../../../../.agent/roadmap.md#phase-3--ia-riftbound) case 4, [guideline §14](../../../guideline-ia-coach.md#14-ordre-de-construction) point 4

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> **4. Plans** — portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour (§3.3, §5)

*Recopié mot pour mot de la case de la roadmap, retours à la ligne joints.*

## Critère de sortie

> Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.
>
> 4. **Plans** : le portefeuille, les réservations, les liens et l'horizon, le frein, la composition du tour.

*Recopié mot pour mot de la guideline §14 : sa phrase d'ouverture, puis le point de l'étape.*

## Tasks

Les **trente-deux** tasks (cadrées le 2026-11-13) sont les six blocs A → F du [`CADRAGE.md`](CADRAGE.md), validé le 2026-11-13 ([ADR 0176](../../../adr/0176-le-decoupage-de-e4-est-valide-sur-ses-recommandations.md)) ; la lettre entre parenthèses rappelle le bloc. **E4 commence après la tranche de moteur d'après E3** (⚖️ E4-0 : paiement en une étape, Final Point par Conquer, `WINDOWS`), cadrée à part, qui publie la ligne de base d'entrée de E4.

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-planviability-les-quatre-classes-d-un-plan-et-leurs-conditions-nommees.md) | `PlanViability`, les quatre classes d'un plan et leurs conditions nommées (A) | V1 |
| [1.2](1.2-playprogressstatus-et-playprogress-un-play-en-cours-son-etape-son-statut-et-sa-condition-d.md) | `PlayProgressStatus` et `PlayProgress`, un Play en cours, son étape, son statut et sa condition de reprise (A) | V1 |
| [1.3](1.3-planrigidity-les-trois-classes-de-rigidite-d-un-deck-lues-du-playbook-ou-avouees.md) | `PlanRigidity`, les trois classes de rigidité d'un deck, lues du Playbook ou avouées (A) | V1 |
| [1.4](1.4-pressureclass-les-quatre-classes-de-07-5-2-et-le-terme-pressure-rendu-sur-cette-echelle.md) | `PressureClass`, les quatre classes de `07-5-2`, et le terme `pressure` rendu sur cette échelle (A) | V1 |
| [1.5](1.5-switchcause-la-cause-evenement-nommee-d-une-bascule-de-plan-un-vocabulaire-ferme.md) | `SwitchCause`, la cause-événement nommée d'une bascule de plan, un vocabulaire fermé (A) | V1 |
| [1.6](1.6-planinprogress-et-portfolio-un-plan-avec-son-role-sa-viabilite-et-ses-plays-en-cours-la-li.md) | `PlanInProgress` et `Portfolio`, un plan avec son rôle, sa viabilité et ses Plays en cours ; la liste ordonnée (A) | V1 |
| [1.7](1.7-affordabilityclass-et-budget-le-vecteur-b-s-sur-les-quatre-dimensions-de-reservation.md) | `AffordabilityClass` et `Budget`, le vecteur `B(S)` sur les quatre dimensions de `Reservation` (B) | V1 |
| [1.8](1.8-playlinks-les-exclusions-et-habilitations-lues-du-play-et-resolues-contre-le-magasin.md) | `PlayLinks`, les exclusions et habilitations lues du Play et résolues contre le magasin (B) | V1 |
| [1.9](1.9-portfolioversions-ce-que-detail-versions-gagne-la-version-du-portefeuille-et-du-deriveur-d.md) | `PortfolioVersions`, ce que `detail.versions` gagne : la version du portefeuille et du dériveur de prior (A) | V1 |
| [2.1](2.1-reservationledger-le-budget-b-s-depuis-les-etapes-a-venir-du-play-actif-et-les-plans-viabl.md) | `ReservationLedger`, le budget `B(S)` depuis les étapes à venir du Play actif et les plans viables (B) | V2 |
| [2.2](2.2-affordabilityreader-le-vecteur-de-cout-d-une-option-rapporte-au-budget-dimension-par-dimen.md) | `AffordabilityReader`, le vecteur de coût d'une option rapporté au budget, dimension par dimension (B) | V2 |
| [2.3](2.3-planhorizonreader-un-play-dont-l-horizon-ne-tient-pas-dans-l-horloge-est-caduc.md) | `PlanHorizonReader`, un Play dont l'horizon ne tient pas dans l'horloge est caduc (B) | V2 |
| [2.4](2.4-preconditionrevalidator-les-preconditions-de-l-etape-courante-revalidees-a-chaque-evenemen.md) | `PreconditionRevalidator`, les préconditions de l'étape courante revalidées à chaque événement et à la reprise (C) | V2 |
| [2.5](2.5-portfolioprior-l-etat-initial-du-portefeuille-depuis-planprior-du-playbook-et-la-main-gard.md) | `PortfolioPrior`, l'état initial du portefeuille depuis `planPrior` du Playbook et la main gardée (C) | V2 |
| [2.6](2.6-portfoliorebuilder-l-etat-courant-du-portefeuille-rebati-depuis-l-historique-public-et-le.md) | `PortfolioRebuilder`, l'état courant du portefeuille rebâti depuis l'historique public et le journal du siège (C) | V2 |
| [2.7](2.7-portfoliostate-implements-planstate-le-portefeuille-a-la-place-de-servedplaysstate-par-ins.md) | `PortfolioState implements PlanState`, le portefeuille à la place de `ServedPlaysState`, par insertion (C) | V2 |
| [2.8](2.8-switchguard-la-bascule-de-plan-cause-exigee-classe-haute-franchie-retour-a-la-classe-basse.md) | `SwitchGuard`, la bascule de plan : cause exigée, classe haute franchie, retour à la classe basse et reprise revalidée (D) | V2 |
| [2.9](2.9-turncomposer-la-composition-du-tour-dans-l-ordre-des-plans-viables.md) | `TurnComposer`, la composition du tour dans l'ordre des plans viables (E) | V2 |
| [2.10](2.10-portfolioreading-la-lecture-7-3-derouler-promouvoir-temporiser-critique.md) | `PortfolioReading`, la lecture §7.3 : dérouler, promouvoir, temporiser, critique (E) | V2 |
| [2.11](2.11-alignmentstage-etendu-il-compte-les-plays-qu-une-option-sert-dans-la-composition.md) | `AlignmentStage` étendu : il compte les Plays qu'une option sert dans la composition (E) | V2 |
| [3.1](3.1-portfoliofactory-cote-arbitre-le-portefeuille-d-une-decision-et-chainview-qui-le-porte.md) | `PortfolioFactory` côté arbitre : le portefeuille d'une décision, et `ChainView` qui le porte (E) | V3 |
| [3.2](3.2-chainmainphasepolicy-lit-le-portefeuille-la-lecture-7-3-dans-la-decision-le-repli-critique.md) | `ChainMainPhasePolicy` lit le portefeuille : la lecture §7.3 dans la décision, le repli critique nommé, `detail.portfolio` (E) | V3 |
| [3.3](3.3-le-frein-dans-la-politique-une-bascule-de-plan-passe-par-switchguard-une-refusee-garde-le.md) | Le frein dans la politique : une bascule de plan passe par `SwitchGuard`, une refusée garde le plan et le dit (D) | V3 |
| [3.4](3.4-les-trois-plays-communs-valides-raulnet-relit-early-pressure-first-entrant-punish-score-le.md) | Les trois Plays communs validés : Raulnet relit `early-pressure`, `first-entrant-punish`, `score-lead-hold-retake` (F) | V3 |
| [3.5](3.5-le-deriveur-ecrit-planprior-les-roles-des-plays-communs-par-deck-derives-de-la-ligne-de-ba.md) | Le dériveur écrit `planPrior` : les rôles des Plays communs par deck, dérivés de la ligne de base de corpus (F) | V3 |
| [4.1](4.1-les-34-playbooks-reecrits-avec-plays-et-planprior-les-34-index-recompiles-le-deck-index-ch.md) | Les 34 Playbooks réécrits avec `plays` et `planPrior` ; les 34 index recompilés, le `deck-index-check` qui bouge, dit (F) | V4 |
| [4.2](4.2-game-measure-imprime-la-lecture-du-portefeuille-bascules-detours-compositions-lectures-cri.md) | `game:measure` imprime la lecture du portefeuille : bascules, détours, compositions, lectures critiques (E) | V4 |
| [4.3](4.3-riftbound-scenario-freeze-et-scenario-agreement-portent-le-portefeuille-un-scenario-v2-acc.md) | `riftbound:scenario:freeze` et `scenario:agreement` portent le portefeuille ; un scénario v2 accepte un `portfolio` déclaré (F) | V4 |
| [5.1](5.1-un-triplet-de-scenarios-par-famille-la-meme-position-avec-la-reponse-propre-genee-punitive.md) | Un triplet de scénarios par famille : la même position avec la réponse propre, gênée, punitive (F) | V5 |
| [5.2](5.2-le-detour-et-l-oscillation-en-scenarios-bascule-avec-cause-acceptee-sans-cause-refusee-ret.md) | Le détour et l'oscillation en scénarios : bascule avec cause acceptée, sans cause refusée, retour trop tôt refusé, détour complet (D) | V5 |
| [5.3](5.3-la-composition-a-deux-plays-en-scenario-deux-qui-tiennent-dans-le-budget-deux-qui-s-exclue.md) | La composition à deux Plays en scénario : deux qui tiennent dans le budget, deux qui s'excluent, une habilitation (E) | V5 |
| [5.4](5.4-la-mesure-de-cloture-de-e4-a-f-avant-apres-la-ligne-chain-uniform-avec-portefeuille-et-le.md) | La mesure de clôture de E4 (A → F, avant/après), la ligne `chain:uniform` avec portefeuille, et le `js-e2e-full` de fin d'étape (—) | V5 |

## Vagues

- **V0** décisions — rien à livrer : les ⚖️ se tranchent à la validation, en un ADR (0176) écrit par Fable
- **V1** contrats — `1.1` → `1.9`
- **V2** services logiques — `2.1` → `2.11`
- **V3** services métier — `3.1` → `3.5`
- **V4** exposants — `4.1`, `4.2`, `4.3`
- **V5** consommateurs — `5.1`, `5.2`, `5.3`, `5.4`

## ⚖️ à trancher au cadrage de l'étape

Aucun ⚖️ de la guideline §15 ne tombe dans cette étape (le n°9, la profondeur 2, vient après E5).

**Tranchés le 2026-11-13** ([ADR 0176](../../../adr/0176-le-decoupage-de-e4-est-valide-sur-ses-recommandations.md)) sur la recommandation du [`CADRAGE.md`](CADRAGE.md#arbitrages-e4), les neuf ⚖️ `E4-0` → `E4-9` que le découpage a fait apparaître : la tranche de moteur avant E4 ; l'état du portefeuille dans le journal seul ; la pression du frein est le terme `pressure` de E3 ; sans rigidité le frein est le plus strict et le dit ; les rôles du prior dérivés de la ligne de base de corpus ; le balayage ne réserve jamais ; réservations strictes en v1, passivité mesurée ; l'abordabilité sur les quatre dimensions communes ; le mulligan inchangé ; `detail.portfolio` entier.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
