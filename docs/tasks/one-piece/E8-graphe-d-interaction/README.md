# One Piece — E8 : Graphe d'interaction

**Chantier :** one-piece · **Étape :** E8 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0604](../../../adr/0604-one-piece-recoit-son-graphe-d-interaction.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de One Piece Card Game a son graphe d'interaction : les cartes qui fournissent une chose, celles qui la demandent, et la clef qui les relie.

*Écrit par Fable sur la demande de Raulnet : la roadmap du chantier ne décrit pas cette étape.*

## Critère de sortie

> les decks de référence de One Piece ont chacun leur graphe d'interaction, lisible à l'écran.

*Écrit par Fable ; l'écran est le tiroir d'analyse du constructeur One Piece (ADR 0608).*

**Étape fermée le 2026-12-07** : 10 tasks livrées sur 10. `make js-e2e-full` rejoué sur `main` à `7bcfe76a8`, après `make db-e2e` : 275 verts, 1 rouge en 1,4 h — `session-drag.spec.js:272` (Riftbound, « taper puis poser sur sa Base joue la carte »), le rouge connu, qui précède l'étape. Non rejoués sur `main` : `make test ARGS=tests/Api` en entier et la suite engine. Restent à Raulnet : le doute sur les descriptions sans propriétaire (Teach, ST27-005), le dessin en SVG et le seuil de repli à confirmer sur l'écran, l'aperçu de carte du constructeur, le regroupement des onglets du tiroir (ADR 0620).

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md) | Ce que le graphe d'interaction d'un deck One Piece demande | V0 |
| [1.1](1.1-le-vocabulaire-des-clefs-d-interaction-one-piece.md) | Le vocabulaire des clefs d'interaction One Piece | V1 |
| [2.1](2.1-onepieceinteractionindex.md) | `OnePieceInteractionIndex` | V2 |
| [2.2](2.2-onepiece-interactions-report.md) | `onepiece:interactions:report` | V2 |
| [2.3](2.3-onepiecedeckinteractions.md) | `OnePieceDeckInteractions` | V2 |
| [3.1](3.1-le-service-du-graphe-d-interaction-one-piece.md) | Le service du graphe d'interaction One Piece | V3 |
| [4.1](4.1-l-api-du-graphe-d-interaction-one-piece.md) | L'API du graphe d'interaction One Piece | V4 |
| [5.1](5.1-les-onglets-du-tiroir-d-analyse-one-piece.md) | Les onglets du tiroir d'analyse du constructeur One Piece | V5 |
| [5.2](5.2-l-onglet-interactions-du-tiroir-one-piece.md) | L'onglet « Interactions » du tiroir One Piece | V5 |
| [5.3](5.3-les-limites-et-la-verification-du-graphe-one-piece.md) | Les limites et la vérification du graphe d'interaction One Piece | V5 |

**Ordre de lancement** : 0.1 ; puis 1.1 ‖ 5.1 ; puis 2.1 ; puis 2.2 ‖ 2.3 ; puis 3.1 ‖ 5.3 ; puis 4.1 ; puis 5.2.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1
- **V2** logique — 2.1, 2.2, 2.3
- **V3** métier — 3.1
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1, 5.2, 5.3

## ⚖️ à trancher au cadrage de l'étape

Tranchées le 2026-12-06, les douze questions du relevé de la 0.1 (ADR 0608 à 0619) : le graphe dans le constructeur One Piece à côté de son analyse, servi par une route du plugin ; la règle, les caractéristiques imprimées et le Leader fournissent ; une clef par description complète ; les conditions de Leader au graphe ; une carte qui se nourrit elle-même reliée à la règle ; une famille « contre l'adversaire » ; une marque sur une description sans côté ; le graphe calculé à chaque ouverture ; un index par clef à côté de `effect_chains` ; retirer sa propre Vie fournit la clef « Vie basse ». Restent à confirmer sur l'écran : le dessin en SVG et le seuil de repli.

## Hors périmètre

- Le moteur, le plateau et l'IA de One Piece (E5, E6, E7).
- L'analyse de deck elle-même (E3, et son tiroir en E2/5.4).
- Le graphe de Cyberpunk et celui de Riftbound : aucune de leurs classes ne se reprend ([ADR 0064](../../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
