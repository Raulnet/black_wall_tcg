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
| [3.4](3.4-riftboundanalysegame.md) | `RiftboundAnalyseGame`, l'implémentation du contrat d'analyse | V3 |

La task **A** du CADRAGE est treize tasks d'un service chacune (`1.1` → `3.4`, [ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)), cadrées le 2026-11-07, lues par l'index à la livraison de la `0.1`. Le découpage de [`CADRAGE.md`](CADRAGE.md) est **validé** le 2026-11-06 ([ADR 0166](../../../adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md)) : quatre tasks A → B → C → D, les ⚖️ n°6 à n°10 tranchés sur leur recommandation. **La task E (Utrecht-A et Utrecht-B en scénarios) est en pause** : reconstruire une position précise depuis la VOD coûte trop, l'étape se ferme sur D et ce point de l'objectif est livré en partie.

## Vagues

- **V0** questions ouvertes et décisions — 0.1 (l'outil d'index lit la forme de l'ADR 0167)
- **V1** contrats — `1.1` → `1.7` (la task A : `Term`, les deux interfaces, les cases, l'ensemble validé, `PlayGameContext`, le test de frontière)
- **V2** services logiques — `2.1`, `2.2` (les deux résolveurs)
- **V3** services métier — `3.1` → `3.4` (la fabrique, `RiftboundPlayGame`, `AnalyseGameContext`, `RiftboundAnalyseGame`)
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

6. **La forme de l'enveloppe de résultat Core** (nom du terme, valeur, échelle, statut, raison en clé) et le nom des contrats `PlayGame` / `AnalyseGame` (étape 1).
7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).

Le n° 7 couvre les étapes 1 à 3 : chacune tranche le nom et le découpage des services qu'elle livre.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
