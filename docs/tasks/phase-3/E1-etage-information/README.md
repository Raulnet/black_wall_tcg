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

*Aucune task cadrée : l'étape se cadre avec Raulnet au moment de la démarrer.*

Le découpage est **proposé** dans [`CADRAGE.md`](CADRAGE.md) (2026-11-01) : cinq tasks A → E, deux ⚖️ de la guideline et quatre de plus, à valider par Raulnet avant que la première soit cadrée.

## Vagues

- **V0** décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** noyau pur — rien de cadré
- **V3** lecture de l'état — rien de cadré
- **V4** exposition — rien de cadré
- **V5** écran et scénario — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

6. **La forme de l'enveloppe de résultat Core** (nom du terme, valeur, échelle, statut, raison en clé) et le nom des contrats `PlayGame` / `AnalyseGame` (étape 1).
7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).

Le n° 7 couvre les étapes 1 à 3 : chacune tranche le nom et le découpage des services qu'elle livre.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
