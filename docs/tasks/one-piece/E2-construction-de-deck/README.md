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

**Étape fermée le 2026-11-15** : 21 tasks livrées (paliers A et B), aucune abandonnée. Vérification de clôture sur
`main` (`326368b3`) : suite `core` 833 tests verts, suite `deck` 843 verts (7 sautés), `make stan` vert,
`make rules-check` vert, `make js` 313 verts, `js-e2e-full` 100/101 — seul rouge `session-drag` « les marques
retombent » (`session-drag.spec.js:305`), connu et étranger à l'étape. Restent à Raulnet : le contrôle de format sans
règle à citer (3.1), et les scénarios 12 à 20 de [`VALIDATION.md`](../VALIDATION.md).

**Palier A livré le 2026-11-15** : les huit tasks sont mergées. Sur `main` : suite `core` 618 tests verts, suite `deck`
824 verts, `make stan` vert, `make rules-check` vert ; les deux decks de démonstration s'importent et passent les
contrôles de construction. Le critère de sortie demandait aussi de composer un deck depuis le navigateur : c'est le palier B, ouvert le même
jour, ci-dessous.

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
| [2.1.1](2.1.1-le-format-de-liste-de-onepiecetopdecks.md) | Le format de liste de onepiecetopdecks | V2 |
| [3.1](3.1-onepiecedecklegality.md) | `OnePieceDeckLegality` | V3 |
| [3.2](3.2-onepiecedeckimporter.md) | `OnePieceDeckImporter` | V3 |
| [4.1](4.1-onepiece-decks-import.md) | `onepiece:decks:import` | V4 |
| [5.1](5.1-decks-et-la-page-d-un-deck-pour-one-piece.md) | `/decks` lit un deck One Piece | V5 |
| [1.4](1.4-deckbuilderinterface-le-constructeur-de-deck-d-un-jeu.md) | `DeckBuilderInterface`, le constructeur de deck d'un jeu | V1 |
| [1.5](1.5-la-feuille-du-constructeur-one-piece-entre-dans-le-depot.md) | La feuille du constructeur One Piece entre dans le dépôt | V1 |
| [2.2](2.2-onepiececopylimit.md) | `OnePieceCopyLimit` | V2 |
| [2.3](2.3-onepiecedeckverdict.md) | `OnePieceDeckVerdict` | V2 |
| [3.3](3.3-onepiecebuildcatalog.md) | `OnePieceBuildCatalog` | V3 |
| [3.4](3.4-onepiecedeckmutator.md) | `OnePieceDeckMutator` | V3 |
| [3.5](3.5-onepiecedeckserializer.md) | `OnePieceDeckSerializer` | V3 |
| [3.6](3.6-onepieceimportreview.md) | `OnePieceImportReview` | V3 |
| [4.2](4.2-l-api-du-constructeur-one-piece.md) | L'API du constructeur One Piece | V4 |
| [5.2](5.2-l-ecran-du-constructeur-one-piece.md) | L'écran du constructeur One Piece | V5 |
| [5.2.1](5.2.1-les-listes-set-et-mot-clef-du-constructeur.md) | Les listes Set et mot-clef du constructeur | V5 |
| [5.3](5.3-l-import-d-une-liste-dans-le-constructeur.md) | L'import d'une liste dans le constructeur | V5 |

**Ordre de lancement** : 1.1 ‖ 1.2 ; puis 1.3 ‖ 2.1 ; puis 3.1 ‖ 3.2 ; puis 4.1 ; puis 5.1.

**Palier B ouvert le 2026-11-15** ([ADR 0196](../../../adr/0196-le-palier-b-de-e2-one-piece-est-ouvert-un-constructeur-de-deck-propre-au-jeu.md)) : Raulnet a déposé le design de l'écran dans
`.local/design/onepiece/` (`getdesign-onepiece-deckbuilder.md`, `deck-build-op.css`, `op-deck-build.html`). Onze
tasks : un constructeur **propre à One Piece** — son gabarit, son module JS, son API —, le constructeur de Riftbound
n'étant pas modifié. Ordre : 1.4 ‖ 1.5 ; 2.2 ‖ 2.3 ; 3.3 ‖ 3.4 ; 3.5 ‖ 3.6 ; 4.2 ; 5.2 ; 5.3.

## Vagues

- **V0** questions ouvertes et décisions — tranchées par l'ADR 0193, sans fiche
- **V1** contrats — 1.1, 1.2, 1.3, 1.4, 1.5
- **V2** services logiques — 2.1, 2.1.1, 2.2, 2.3
- **V3** services métier — 3.1, 3.2, 3.3, 3.4, 3.5, 3.6
- **V4** exposants — 4.1, 4.2
- **V5** consommateurs — 5.1, 5.2, 5.2.1, 5.3

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-11-15 sur les recommandations de [`CADRAGE.md`](CADRAGE.md) ([ADR 0193](../../../adr/0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) : **E2-1** palier A seul ;
**E2-2** la section `don` ne porte pas de cartes ; **E2-3** `4xOP16-001` ou `4 OP16-001`, sans liste réelle fournie ;
**E2-4** les cartes qui modifient la construction sont signalées depuis une liste suivie ; **E2-5** deux listes de
démonstration composées depuis le corpus ; **E2-6** l'étape livre le moyen de lire la légalité, pas la liste.

## Hors périmètre

Toute mesure du deck (E3, non ouverte) ; les chaînes d'un deck.
