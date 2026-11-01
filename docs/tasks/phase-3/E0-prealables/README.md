# Phase 3 — E0 : Préalables

**Chantier :** phase-3 · **Étape :** E0 · **Source :** [`.agent/roadmap.md`](../../../../.agent/roadmap.md#phase-3--ia-riftbound) case 0, [guideline §14](../../../guideline-ia-coach.md#14-ordre-de-construction) point 0

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> **0. Préalables** — le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht (§9.4 ; ⚖️ champion choisi, ⚖️ `Resources/Decks/` ou dossier de test) ; les trois ADR de §11.2 et la réécriture au présent de `.agent/ai.md` et de `docs/PROJECT_GUIDELINES.md` §6-8

*Recopié mot pour mot de la case de la roadmap, retours à la ligne joints.*

## Critère de sortie

> Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.
>
> 0. **Préalables** : le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht (§9.4) ; les trois ADR de §11.2 et la réécriture au présent de `.agent/ai.md` et de `PROJECT_GUIDELINES.md` §6-8.

*Recopié mot pour mot de la guideline §14 : sa phrase d'ouverture, puis le point de l'étape.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [task-235](task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md) | Le workflow de la phase 3 : des dossiers d'étape, un index généré, une validation à la main, le suivi dans le dépôt | V0 |
| [task-236](task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md) | Le convertisseur riftbound.gg → format du dépôt, et les huit listes d'Utrecht dans le corpus | V2 |
| [task-238](task-238-les-tasks-dans-le-dossier-de-leur-etape.md) | Les tasks dans le dossier de leur étape : le déplacement, l'index qui le vérifie, les liens réécrits | V0 |
| [task-239](task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md) | Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent | V0 |

La 235 donne la forme et ne cadre aucune task de l'étape ; la 236 est la première à la prendre. La 238 corrige un point de la 235 (ADR 0161) et passe entre la 236 et la 237.

## Vagues

- **V0** décisions — task-235, task-238, task-239 (la dernière de l'étape)
- **V1** contrats — rien de cadré
- **V2** noyau pur — task-236 (le lecteur et le convertisseur ; sa commande est V4, ses listes et sa mesure V4)
- **V3** lecture de l'état — rien de cadré
- **V4** exposition — rien de cadré
- **V5** écran et scénario — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

3. **Les huit listes d'Utrecht dans `Resources/Decks/`** ou dans un dossier de test à part : la ligne de base et le dériveur les liraient (étape 0).
4. **Le champion choisi** quand deux unités du deck principal portent le tag de la légende (étape 0).
5. **Les trois ADR de §11.2** et la forme de la réécriture de `.agent/ai.md` (étape 0).

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
