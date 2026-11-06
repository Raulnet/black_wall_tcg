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
| E1 | **1. Étage information** — `PlayGame` / `AnalyseGame`, les cases, le service de croyance et ses trois familles génériques, la source de pioche et la politique déclarée d'actions (graine `null`, tests seulement), le test d'invariance, Utrecht-A et Utrecht-B en scénarios (§2, §3.1, §9) | 0/1 | [README](phase-3/E1-etage-information/README.md) |
| E2 | **2. Chaîne offline** — l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck suivi dans git, les versions de classification (§4, §5) | 0/0 | [README](phase-3/E2-chaine-offline/README.md) |
| E3 | **3. Évaluateur** — lectures par lieu (scission d'`on_board`), flux, termes de système, horloge du mode et paramètres du mode, phase ; portes et `D(S)` ; comparaison en cinq étages et tirage à graine (§6, §7). **Q17** se tranche ici, avant le test d'accord sur les bandes : les positions de référence au-delà d'Utrecht | 0/0 | [README](phase-3/E3-evaluateur/README.md) |
| E4 | **4. Plans** — portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour (§3.3, §5) | 0/0 | [README](phase-3/E4-plans/README.md) |
| E5 | **5. Snapshot de l'IA et coach** — Projection conservée, modèle adverse, bluff en deux formes, gabarit de sortie et profil de qualité, revue, cas d'étude ; magasin des Plays et découverte ; mémoire du deck en dernier (§3, §8). **Q12** se tranche ici : durée de conservation du modèle d'un adversaire humain et données personnelles | 0/0 | [README](phase-3/E5-snapshot-et-coach/README.md) |

### Phase 3 — E0 : Préalables

- [x] [task-235](phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md) — Le workflow de la phase 3 : des dossiers d'étape, un index généré, une validation à la main, le suivi dans le dépôt · V0
- [x] [task-236](phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md) — Le convertisseur riftbound.gg → format du dépôt, et les huit listes d'Utrecht dans le corpus · V2
- [x] [task-238](phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md) — Les tasks dans le dossier de leur étape : le déplacement, l'index qui le vérifie, les liens réécrits · V0
- [x] [task-239](phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md) — Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent · V0

### Phase 3 — E1 : Étage information

- [ ] [task-240](phase-3/E1-etage-information/task-240-les-deux-contextes-d-evaluation-et-les-cases-d-information.md) — Les deux contextes d'évaluation (`PlayGame` / `AnalyseGame`), l'enveloppe `Term` et les cases d'information · V1

### Phase 3 — E2 : Chaîne offline

*Aucune task cadrée.*

### Phase 3 — E3 : Évaluateur

*Aucune task cadrée.*

### Phase 3 — E4 : Plans

*Aucune task cadrée.*

### Phase 3 — E5 : Snapshot de l'IA et coach

*Aucune task cadrée.*

---

**234 tasks sans en-tête** — celles d'avant la forme, comptées sans être listées ([ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), ⚖️ n°2).
