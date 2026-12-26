# Cyberpunk — E15 : Siège MCTS

**Chantier :** cyberpunk · **Étape :** E15 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E15, [la proposition d'E14](../E14-simulations/README.md#e15), [ADR 0896](../../../adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md), [ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md), [ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

**Cadrée le 2026-12-26** par Fable, sur les trois décisions de Raulnet ([ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)).

## Objectif

> un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> le comportement `mcts` se choisit dans une configuration et à la création d'une partie ; la recherche ne lit que ce que la vue de son siège permet, prouvé ; la même graine rend la même partie ; la synthèse porte les comptes de la recherche et les combos ; payer ou non un effet optionnel se compare ; un humain joue contre lui au plateau, son délai mesuré ; les trois scénarios sont publiés.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Dix tasks, cadrées le 2026-12-26. Elles reprennent les neuf fiches de [la proposition d'E14](../E14-simulations/README.md#e15) ; « les décisions » sont devenues l'ADR 0912, et deux fiches s'ajoutent : le contrat des combos avant leur comptage, et la mesure du budget.

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-la-vue-de-siege-de-la-recherche.md) | La vue de siège de la recherche | V1 |
| [1.2](1.2-le-contrat-des-combos.md) | Le contrat des combos | V1 |
| [2.1](2.1-le-tirage-de-ce-qui-est-cache.md) | Le tirage de ce qui est caché | V2 |
| [2.2](2.2-la-recherche.md) | La recherche : un MCTS sans plan, déterministe par sa graine | V2 |
| [3.1](3.1-le-comportement-mcts.md) | Le comportement `mcts` | V3 |
| [3.2](3.2-les-comptes-de-la-recherche.md) | Les comptes de la recherche dans la synthèse | V3 |
| [3.3](3.3-les-combos-comptees.md) | Les combos comptées par la campagne | V3 |
| [4.1](4.1-le-budget-mesure.md) | Le budget de la recherche, mesuré | V4 |
| [4.2](4.2-un-humain-contre-le-mcts.md) | Un humain contre le MCTS au plateau | V4 |
| [5.1](5.1-les-trois-scenarios.md) | Les trois scénarios publiés | V5 |

**Ordre de lancement** : 1.1 ; 2.1 ; 2.2 ; 3.1 ; 4.1 ; 3.2 ; 1.2 ; 3.3 ; 4.2 ; 5.1. Une seule fiche tourne à la fois. La 4.1 passe avant toute campagne MCTS : c'est elle qui dit ce qu'une partie coûte. La 1.2 ne touche aucun code et peut se relire à tout moment.

**Ce qui attend Raulnet en route** : le volume de la mesure du budget et les deux budgets retenus (4.1) ; les quatre ⚖️ de la définition d'une combo (1.2) ; le volume de l'étude (5.1).

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré : les trois décisions sont dans l'ADR 0912
- **V1** contrats — 1.1, 1.2
- **V2** logique — 2.1, 2.2
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.2
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

**Tranché par Raulnet le 2026-12-26** ([ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)) : l'adversaire imaginé cherche aussi ; un tirage se joue jusqu'à la fin de la partie et ne compte que son résultat ; les trois scénarios mettent `baseline` à la place du siège à plan.

**L'ordre avec [E16](../E16-values/README.md)** ne se pose plus : E16 est livrée, et ses values ne notent pas la recherche.

**Restent ouverts, chacun dans sa fiche** : la règle de descente et sa constante (2.2) ; les budgets (4.1) ; le grain d'une action dans une suite, les suites hors du graphe, les values d'un combo (1.2) ; les volumes (4.1, 5.1).

## Hors périmètre

Un MCTS guidé par un plan de jeu et un playbook : il attend les plans d'E10 (ADR 0887). La chaîne à quatre étages (E10). Une recherche notée par les values. La mémoire de ce qu'un siège a vu puis ne voit plus. La recherche d'une décision sur plusieurs fils. La courbe de values d'un combo.
