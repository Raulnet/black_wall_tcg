# One Piece — E2 : Construction de deck

**Chantier :** one-piece · **Étape :** E2 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E2, [ADR 0178](../../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de One Piece Card Game se construit à l'écran ou s'importe d'une liste, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `DeckLegalityInterface` est implémentée par le plugin et chaque refus cite la règle qui le fonde ; un deck se compose depuis le navigateur de cartes avec les sections du jeu ; une liste s'importe par commande, de façon idempotente.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

**Palier A livré le 2026-11-15** : les huit tasks sont mergées. Sur `main` : suite `core` 618 tests verts, suite `deck`
824 verts, `make stan` vert, `make rules-check` vert ; les deux decks de démonstration s'importent et passent les
contrôles de construction. **L'étape n'est pas fermée** : son critère de sortie demande aussi de composer un deck
depuis le navigateur (palier B), que Raulnet décide ; restent aussi à Raulnet le contrôle de format sans règle à citer
(3.1), une liste réelle pour le format (E2-3), et les scénarios 12 à 14 de [`VALIDATION.md`](../VALIDATION.md).

Huit tasks cadrées par Fable le 2026-11-15 ([ADR 0193](../../../adr/0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) : le **palier A** de [`CADRAGE.md`](CADRAGE.md) — un deck
s'importe d'une liste, se lit et se dit légal, sans toucher au constructeur de Riftbound. Le palier B (composer à
l'écran) n'est pas ouvert : il se décide après avoir vu celui-ci. Toutes attendent le merge de
[E1/3.1.1](../E1-corpus-et-mots-clefs/3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md) (une ligne par
impression).

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-la-legalite-d-un-deck-se-resout-par-jeu.md) | La légalité d'un deck se résout par jeu | V1 |
| [1.2](1.2-les-sections-d-un-deck-one-piece-et-son-format-de-liste.md) | Les sections d'un deck One Piece, son format de liste | V1 |
| [1.3](1.3-les-cartes-qui-modifient-la-construction.md) | Les cartes qui modifient la construction, en liste suivie | V1 |
| [2.1](2.1-onepiecedecklistparser.md) | `OnePieceDeckListParser` | V2 |
| [3.1](3.1-onepiecedecklegality.md) | `OnePieceDeckLegality` | V3 |
| [3.2](3.2-onepiecedeckimporter.md) | `OnePieceDeckImporter` | V3 |
| [4.1](4.1-onepiece-decks-import.md) | `onepiece:decks:import` | V4 |
| [5.1](5.1-decks-et-la-page-d-un-deck-pour-one-piece.md) | `/decks` lit un deck One Piece | V5 |

**Ordre de lancement** : 1.1 ‖ 1.2 ; puis 1.3 ‖ 2.1 ; puis 3.1 ‖ 3.2 ; puis 4.1 ; puis 5.1.

## Vagues

- **V0** questions ouvertes et décisions — tranchées par l'ADR 0193, sans fiche
- **V1** contrats — 1.1, 1.2, 1.3
- **V2** services logiques — 2.1
- **V3** services métier — 3.1, 3.2
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-11-15 sur les recommandations de [`CADRAGE.md`](CADRAGE.md) ([ADR 0193](../../../adr/0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) : **E2-1** palier A seul ;
**E2-2** la section `don` ne porte pas de cartes ; **E2-3** `4xOP16-001` ou `4 OP16-001`, sans liste réelle fournie ;
**E2-4** les cartes qui modifient la construction sont signalées depuis une liste suivie ; **E2-5** deux listes de
démonstration composées depuis le corpus ; **E2-6** l'étape livre le moyen de lire la légalité, pas la liste.

## Hors périmètre

Toute mesure du deck (E3, non ouverte) ; les chaînes d'un deck ; le constructeur de deck à l'écran (palier B, non ouvert).
