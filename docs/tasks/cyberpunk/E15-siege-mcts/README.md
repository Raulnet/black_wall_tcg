# Cyberpunk — E15 : Siège MCTS

**Chantier :** cyberpunk · **Étape :** E15 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E15, [la proposition d'E14](../E14-simulations/README.md#e15), [ADR 0896](../../../adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md), [ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

**Proposée et non cadrée** : aucune fiche n'existe. L'objectif et le critère ci-dessous sont une proposition de Fable, à reprendre avec Raulnet au cadrage.

## Objectif

> un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> le comportement `mcts` se choisit dans une configuration et à la création d'une partie ; la recherche ne lit que ce que la vue de son siège permet, prouvé ; la même graine rend la même partie ; la synthèse porte les comptes de la recherche et les combos ; payer ou non un effet optionnel se compare ; un humain joue contre lui au plateau, son délai mesuré ; les trois scénarios sont publiés.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Aucune task cadrée. Les neuf fiches proposées, vague par vague, sont dans [la proposition d'E14](../E14-simulations/README.md#e15).

| Task | Titre | Vague |
|---|---|---|

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Rien de tranché. Ce que la proposition range en V0 : le budget de la recherche, l'adversaire imaginé, ce qu'on publie. S'y ajoute l'ordre avec [E16](../E16-values/README.md) : ses values donnent à la recherche de quoi comparer deux façons de jouer.

## Hors périmètre

Un MCTS guidé par un plan de jeu et un playbook : il attend les plans d'E10 (ADR 0887). La chaîne à quatre étages (E10).
