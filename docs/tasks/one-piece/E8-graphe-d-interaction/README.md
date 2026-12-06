# One Piece — E8 : Graphe d'interaction

**Chantier :** one-piece · **Étape :** E8 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0604](../../../adr/0604-one-piece-recoit-son-graphe-d-interaction.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de One Piece Card Game a son graphe d'interaction : les cartes qui fournissent une chose, celles qui la demandent, et la clef qui les relie.

*Écrit par Fable sur la demande de Raulnet : la roadmap du chantier ne décrit pas cette étape.*

## Critère de sortie

> les decks de référence de One Piece ont chacun leur graphe d'interaction, lisible à l'écran.

*Écrit par Fable ; l'écran qui le porte se tranche après le relevé de la 0.1.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md) | Ce que le graphe d'interaction d'un deck One Piece demande | V0 |

**Ordre de lancement** : 0.1 ; les fiches de code s'écrivent après les réponses de Raulnet à son relevé.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Les questions sortent du relevé de la 0.1 et se posent à Raulnet une par une.

## Hors périmètre

- Le moteur, le plateau et l'IA de One Piece (E5, E6, E7).
- L'analyse de deck elle-même (E3, et son tiroir en E2/5.4).
- Le graphe de Cyberpunk et celui de Riftbound : aucune de leurs classes ne se reprend ([ADR 0064](../../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
