# Cyberpunk — E15 : Siège MCTS

**Chantier :** cyberpunk · **Étape :** E15 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E15, [la proposition d'E14](../E14-simulations/README.md#e15), [ADR 0896](../../../adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md), [ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md), [ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

**Ses douze tasks sont livrées le 2026-12-27** ; [l'étude des trois scénarios](../../../../src/Plugin/CyberpunkTCG/document/study/search/README.md) n'est pas jouée, elle se livre sur trois parties d'essai ([ADR 0922](../../../adr/0922-l-etude-du-siege-mcts-a-32-parties-par-paire-par-defaut-reglables-et-se-livre-sur-trois-parties.md)). **Cadrée le 2026-12-26** par Fable, sur les trois décisions de Raulnet ([ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)).

## Objectif

> un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> le comportement `mcts` se choisit dans une configuration et à la création d'une partie ; la recherche ne lit que ce que la vue de son siège permet, prouvé ; la même graine rend la même partie ; la synthèse porte les comptes de la recherche et les combos ; payer ou non un effet optionnel se compare ; un humain joue contre lui au plateau, son délai mesuré ; les trois scénarios sont publiés.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Dix tasks, cadrées le 2026-12-26, et deux que la mesure du budget a ouvertes (4.3, 4.4). Elles reprennent les neuf fiches de [la proposition d'E14](../E14-simulations/README.md#e15) ; « les décisions » sont devenues l'ADR 0912, et deux fiches s'ajoutent : le contrat des combos avant leur comptage, et la mesure du budget.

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
| [4.3](4.3-une-legend-face-cachee-n-a-pas-de-classification.md) | Une Legend face cachée n'a pas de classification | V4 |
| [4.4](4.4-les-exemplaires-reunis-et-les-budgets-retenus.md) | Les exemplaires réunis et les budgets retenus | V4 |
| [5.1](5.1-les-trois-scenarios.md) | Les trois scénarios publiés | V5 |

**Ordre de lancement** : 1.1 ; 2.1 ; 2.2 ; 3.1 ; 4.1 ; 4.3 ; 4.4 ; 3.2 ; 1.2 ; 3.3 ; 4.2 ; 5.1. Une seule fiche tourne à la fois. La 4.1 passe avant toute campagne MCTS : c'est elle qui dit ce qu'une partie coûte. La 1.2 ne touche aucun code et peut se relire à tout moment.

**Ce qui attend Raulnet en route** : la relecture de la définition d'une combo et la limite de ses suites (1.2) ; le volume de l'étude (5.1).

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré : les trois décisions sont dans l'ADR 0912
- **V1** contrats — 1.1, 1.2
- **V2** logique — 2.1, 2.2
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.2, 4.3, 4.4
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

**Tranché par Raulnet le 2026-12-26** ([ADR 0912](../../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)) : l'adversaire imaginé cherche aussi ; un tirage se joue jusqu'à la fin de la partie et ne compte que son résultat ; les trois scénarios mettent `baseline` à la place du siège à plan.

**L'ordre avec [E16](../E16-values/README.md)** ne se pose plus : E16 est livrée, et ses values ne notent pas la recherche.

**Tranché par Raulnet le 2026-12-26, une question à la fois** ([ADR 0913](../../../adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)) : aucune mémoire du siège ; tirage uniforme de ce qui est caché ; UCB1, l'action la plus essayée, un seul arbre partagé, une nulle pour une demi-victoire ; la carte d'un effet en cours se lit ; deux budgets, mesurés à 50, 200, 1 000 et 5 000 tirages ; une combo est une suite de cartes jouées, comptée depuis le graphe et parmi les plus jouées, sous tout comportement, avec quatre mesures et son tour moyen.

**Tranché par Raulnet le 2026-12-26, à la livraison de la 1.2** ([ADR 0914](../../../adr/0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)) : un tour d'une suite s'écrit en entier ; les suites du graphe ont la même limite que les autres, 100 par signature, position et longueur.

**Décidé par Raulnet le 2026-12-26** ([ADR 0915](../../../adr/0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)) : une combo appartient à ses cartes, tout deck qui les a y a accès ; son identité est ses cartes liées, les tours entiers n'étant que ses façons d'être jouée. Le contrat de la 1.2 est repris avant la 3.3.

**Tranché par Raulnet le 2026-12-26** ([ADR 0916](../../../adr/0916-l-ecart-entre-deux-cartes-ne-change-pas-une-combo.md)) : l'écart entre deux cartes liées ne change pas une combo, tant que tout tient dans quatre tours.

**Validé par Raulnet le 2026-12-26** ([ADR 0917](../../../adr/0917-les-cinq-lectures-du-contrat-des-combos-sont-validees.md)) : les cinq lectures du contrat des combos, dont un exemplaire pour l'accès et 100 lignes par siège.

**Décidé par Raulnet le 2026-12-26** ([ADR 0918](../../../adr/0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md)) : les 100 combos gardées sont celles qui creusent le plus de value sur la campagne, la fois retenue dans une partie est celle qui en génère le plus, et deux cartes liées du même tour font une combo. Le contrat de la 1.2 est repris une fois de plus avant la 3.3.

**Tranché par Raulnet le 2026-12-27** ([ADR 0919](../../../../docs/adr/0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md)) : la value d'une combo se compte en points d'avance, 5 par €$, carte et Gig, 1 par Power, l'adversaire relevé après sa réponse.

**Tranché par Raulnet le 2026-12-27** ([ADR 0921](../../../adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md)) : 1 000 tirages au plateau, 200 en campagne, les exemplaires d'une même carte en main réunis, et une Legend face cachée sans classification.

**Restent ouverts** : le volume de l'étude (5.1) ; la lecture d'une Legend face cachée qu'un effet vient de faire regarder ([4.3](4.3-une-legend-face-cachee-n-a-pas-de-classification.md#question)).

## Hors périmètre

Un MCTS guidé par un plan de jeu et un playbook : il attend le playbook d'E17 et les plans d'E18 (ADR 0887, ADR 0926). La chaîne à quatre étages (E10). Une recherche notée par les values. La mémoire de ce qu'un siège a vu puis ne voit plus. La recherche d'une décision sur plusieurs fils. La courbe de values d'un combo.
