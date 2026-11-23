# One Piece — E3 : Analyse de deck

**Chantier :** one-piece · **Étape :** E3 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E3, [ADR 0204](../../../adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck se mesure par des KPI hypergéométriques propres au plugin, situés dans une ligne de base de corpus suivie (`resources/deck-baseline/one_piece.json`).

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `DeckAnalyseInterface` implémentée ; `make db` analyse les decks qu'il importe (ADR 0162) ; chaque KPI cite la règle qui le fonde, dans `src/Plugin/OnePieceCardGame/document/deck-analyse/`.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

**Étape fermée le 2026-11-16** : 13 tasks livrées, aucune abandonnée ; le palier A est entier — un deck One Piece se
mesure par quatorze KPI, se stocke et se situe, sans écran ni compilateur. Vérification de clôture sur `main`
(`e731b621`) : suite `core` 899 tests verts, suite `deck` 853 verts (7 sautés), `make stan` et `make cs-check` verts,
`make test-suites-check` 7 094 tests, `make rules-check` vert, `make js` 313 verts, `js-e2e-full` 100/101 — seul rouge
`session-drag` « les marques retombent » (`session-drag.spec.js:305`), connu et étranger à l'étape. Deux défauts
trouvés en chemin et corrigés : la page d'un deck One Piece offrait l'analyse de Riftbound dès que le jeu a su
analyser (4.1) ; `CorpusPositionReader` rangeait une valeur brute contre des observations arrondies (4.2). Restent à
Raulnet : les scénarios 21 à 23 de [`VALIDATION.md`](../VALIDATION.md), et le palier B (l'écran d'analyse), à décider.
La seconde vague de KPI — pioche, recherche, retrait par effet — attend l'index des effets de
[E4](../E4-compilateur/README.md).

Treize tasks cadrées par Fable le 2026-11-15 ([ADR 0204](../../../adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)) : le **palier A** de [`CADRAGE.md`](CADRAGE.md) — un deck se
mesure, se stocke et se situe, **sans compilateur et sans écran**. Quatorze KPI en cinq familles, aucun ne lit un
texte d'effet ; E4 (compilateur) vient après, et les KPI d'effet avec lui.

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-deckanalyseresult-payloads-le-champ-opaque-d-un-second-jeu.md) | `DeckAnalyseResult::$payloads`, le champ opaque d'un second jeu | V1 |
| [1.2](1.2-le-modele-de-jeu-de-l-analyse.md) | Le modèle de jeu de l'analyse | V1 |
| [2.1](2.1-onepiecedeckpopulation.md) | `OnePieceDeckPopulation` | V2 |
| [2.2](2.2-onepieceturnmodel.md) | `OnePieceTurnModel` | V2 |
| [2.3](2.3-onepiecedrawkpi.md) | `OnePieceDrawKpi` | V2 |
| [2.4](2.4-onepiecedonkpi.md) | `OnePieceDonKpi` | V2 |
| [2.5](2.5-onepiecedefensekpi.md) | `OnePieceDefenseKpi` | V2 |
| [2.6](2.6-onepiecelifekpi.md) | `OnePieceLifeKpi` | V2 |
| [2.7](2.7-onepiececompositionkpi.md) | `OnePieceCompositionKpi` | V2 |
| [3.1](3.1-onepiecedeckanalyse.md) | `OnePieceDeckAnalyse` | V3 |
| [4.1](4.1-make-db-analyse-les-decks-one-piece.md) | `make db` analyse les decks One Piece | V4 |
| [4.2](4.2-la-ligne-de-base-de-corpus-de-one-piece.md) | La ligne de base de corpus de One Piece | V4 |
| [5.1](5.1-les-limites-de-l-analyse.md) | Les limites de l'analyse | V5 |
| [2.8](2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md) | Les KPI qui lisent l'effet compilé, premier lot | V2 |
| [2.9](2.9-les-kpi-qui-lisent-l-effet-compile-second-lot.md) | Les KPI qui lisent l'effet compilé, second lot | V2 |
| [2.10](2.10-les-trois-corrections-de-l-analyse-par-l-effet.md) | Les trois corrections de l'analyse par l'effet | V2 |

**Ordre de lancement** : 1.1 ‖ 1.2 ; puis 2.1 ‖ 2.2 ; puis 2.3 ‖ 2.4 ; 2.5 ‖ 2.6 ; 2.7 ; puis 3.1 ; 4.1 ; 4.2 ; 5.1.

## Vagues

- **V0** questions ouvertes et décisions — tranchées par l'ADR 0204, sans fiche
- **V1** contrats — 1.1, 1.2
- **V2** services logiques — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10
- **V3** services métier — 3.1
- **V4** exposants — 4.1, 4.2
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Pris le 2026-11-15 sur les recommandations de [`CADRAGE.md`](CADRAGE.md) ([ADR 0204](../../../adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)) : **E3-1** un champ opaque
`payloads` au Core, Riftbound intouché ; **E3-2** palier A seul ; **E3-3** la ligne de base écrite sur six decks ;
**E3-4** les groupes sont ceux du corpus, aucun rôle inventé ; **E3-5** tours 1 à 10, les deux sièges ; **E3-6** un
test à valeur exacte par KPI, pas de remesure ; **E3-7** un Leader sans Vie en base fait refuser le deck.

## Hors périmètre

Tout KPI qui lit un effet compilé (E4) ; l'écran d'analyse (palier B) ; les chaînes d'un deck ; un plan de deck ; la
migration des 27 colonnes de Riftbound.
