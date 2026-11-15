# One Piece — E2 : cadrage proposé

**Statut :** validé par Raulnet le 2026-11-15 sur ses recommandations ([ADR 0193](../../../adr/0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) ; les fiches du palier A sont dans le [README](README.md).
**Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E2 (« si possible la construction d'un deck »), le recensement de la
[E1/0.2](../E1-corpus-et-mots-clefs/0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md#mesures-e1-0-2)
(colonne B : ce qui gêne la construction de deck), le chapitre 5 des Règles complètes.

## Ce que E1 a rendu possible, et ce qu'il n'a pas changé

- Les 1 647 cartes sont en base, navigables et filtrables ; un Leader porte ses couleurs ; la légalité a ses trois
  états au Core (bannie, restreinte, paire interdite), **vides** pour ce jeu tant que personne ne saisit la liste.
- `DeckCard::$section` est une chaîne opaque côté Core : les sections d'un deck One Piece s'y rangent sans rien
  changer. `DeckLegalityInterface` est un contrat prêt.
- **Le constructeur de deck à l'écran est entièrement celui de Riftbound**, et le recensement le mesure : quinze
  lignes de code commun le supposent — `DeckController::BUILDABLE_GAME`, `CardCatalogController::SUPPORTED`,
  `DeckBuildController` (mutateur, sérialiseur, revue d'import, `instanceof CardRiftbound`), le gabarit
  `deck/build.html.twig`, et **cinq fichiers JS** (`catalog.js`, `deckpanel.js`, `filters.js`, `index.js`,
  `importer.js`) qui portent en dur les sections `legend` / `champion` / `battlefield` / `rune`, les colonnes
  `Cost, Type, Domains, Might` et l'identité de domaine du Legend.

## Ce que le règlement demande à un deck (chapitre 5)

- Exactement **1 carte Leader**, un **deck de 50 cartes**, un **deck DON!! de 10 cartes** (5.1.2).
- Le deck ne contient que des Personnages, des Événements et des Lieux (5.1.2.1).
- **Seules les couleurs du Leader** sont admises (5.1.2.2).
- **Au plus 4 cartes d'un même numéro** (5.1.2.3) — par numéro de carte, pas par nom.
- Un effet de carte peut **remplacer** ces règles (5.1.2.4) : aucun compilateur de texte n'existe (E4), donc ces
  cartes-là ne peuvent être qu'une **liste nommée**, pas une règle déduite.
- La source ne liste **aucune carte DON!!** : le deck DON!! de 10 ne peut pas être composé de cartes du corpus.

## Deux paliers, et ma recommandation

### Palier A — importer un deck et le dire légal (sans toucher au constructeur)

Un deck One Piece existe, se lit et se vérifie, par les écrans de **lecture** déjà communs.

| Task (grain d'un contrat ou d'un service) | Vague |
|---|---|
| Les sections d'un deck One Piece (`leader`, `main`, `don`) et son format de liste texte | V1 |
| `OnePieceDeckListParser` : une liste texte → des lignes (numéro, quantité, section), ce qu'il ne lit pas rapporté | V2 |
| `OnePieceDeckLegality` (`DeckLegalityInterface`) : un Leader, cinquante cartes, couleurs du Leader, quatre par numéro, catégories admises, cartes bannies / restreintes / paires — chaque contrôle cite sa règle | V3 |
| `OnePieceDeckImporter` : une liste → `Deck` + `DeckCard`, idempotent | V3 |
| `onepiece:decks:import` (un dossier de listes suivies) et son câblage dans `make db` | V4 |
| `/decks` et la page d'un deck pour One Piece : composition par section, checklist de légalité, gabarit du plugin | V5 |

Ce palier ne modifie **aucune ligne** du constructeur de Riftbound. Il corrige au passage les deux messages d'état
vide qui nomment `riftbound:decks:import`.

### Palier B — construire un deck dans le navigateur

Le constructeur devient celui de deux jeux. C'est un chantier d'écran, pas de plugin : il faut rendre génériques
`DeckBuildController`, `CardCatalogController`, `DeckController` (créer, ouvrir), le gabarit et les cinq fichiers JS,
par des contrats que **Riftbound devra implémenter lui aussi** — donc son constructeur change de code, avec le
risque de régression que cela porte, et des tests navigateur à écrire pour les deux jeux.

Ordre de grandeur : le palier A est de la taille de E1 après ses contrats (six à huit tasks, aucune sur du JS) ; le
palier B est plus gros que E0 et E1 réunis en surface de code commun touchée, et c'est le premier de ce chantier à
réécrire du JS de Riftbound.

**Recommandation : ouvrir le palier A maintenant, et décider du palier B après l'avoir vu.** « Si possible » se lit
alors ainsi : un deck One Piece s'importe d'une liste, s'affiche et se dit légal ; le composer à la souris vient
ensuite, par une décision à part.

## ⚖️ à trancher

- **E2-1 — Le palier.** A seul (recommandé), A puis B dans la foulée, ou B directement.
- **E2-2 — Le deck DON!!.** La source ne liste aucune carte DON!!. Recommandation : la section `don` ne porte **pas de
  cartes** ; la légalité vérifie seulement ce que le règlement fixe (dix cartes DON!!, 5.1.2) comme un fait du jeu,
  sans ligne à composer — un deck importé est légal sans que la liste nomme ses DON!!.
- **E2-3 — Le format de liste.** Recommandation : une ligne par carte, `4xOP16-001` ou `4 OP16-001`, le Leader en
  tête ; c'est la forme que les outils de la communauté exportent — **à confirmer par Raulnet avec une liste réelle**
  avant d'écrire le parseur (comme les listes d'Utrecht pour Riftbound).
- **E2-4 — Les cartes qui changent les règles de construction** (5.1.2.4). Recommandation : la légalité les
  **signale** (« ce deck contient une carte dont le texte modifie la construction : à vérifier à la main ») à partir
  d'une liste suivie de numéros, relevée dans le corpus par une recherche de texte et relue ; elle n'applique pas
  leur effet.
- **E2-5 — Les listes de test.** Quels decks importer : Raulnet en fournit deux ou trois (un deck de démarrage
  officiel se reconstitue depuis le corpus : les Sets `ST-xx`).
- **E2-6 — La liste officielle des cartes bannies, limitées et des paires.** Sa saisie est un geste de Raulnet
  (E1-6). Recommandation : l'étape livre le **moyen** de la saisir et de la lire, pas la liste.

## Hors périmètre proposé

Toute mesure du deck (E3) ; les chaînes d'un deck ; un format de tournoi au-delà du standard ; la rotation par blocs.
