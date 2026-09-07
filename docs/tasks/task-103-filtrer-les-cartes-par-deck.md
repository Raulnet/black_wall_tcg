# Task 103 — `/cards` : un filtre « Deck », la liste d'une carte comme critère de catalogue (micro-task)

**Cadrée le 2026-09-07 (demande Raulnet, le jour même) — micro-task, affectée à OPUS**
(`opus-moteur`, effort medium, en worktree, un seul agent, une commande à la fois). **Les deux ⚖️ sont
CONFIRMÉS par Raulnet le 2026-09-07 (options A, les recommandations).** Zéro
`src/Plugin/Riftbound/Game/`, zéro JS, zéro CSS, aucun schéma : c'est un critère de plus sur un objet
de filtre qui en porte déjà neuf, et il suit **au caractère près** la forme du critère `set` — un
identifiant d'entité, un `<select>` groupé par jeu, une puce supprimable, et le jeu que l'entité
implique. Discipline de contexte : commandes groupées, `make test SUITE=core` pour reboucler.

## Le fait

`/cards` sait filtrer par jeu, set, nom, identifiant imprimé, domaine (union, task-66/67), type et
légalité (`CardListFilter`, neuf critères). Il ne sait pas répondre à la question que pose chaque
liste du corpus une fois importée : **« montre-moi les cartes de CE deck »**. Aujourd'hui la seule
façon de voir les cartes d'une liste est sa fiche (`/decks/{id}`), qui les rend en lignes de texte,
et le bouton « Browse cards » de cette fiche envoie vers `/cards?game=N` — le catalogue **entier** du
jeu, pas celui du deck.

Le 37e deck (`ornn_fire_below_the_mountain`, déposé le 2026-09-07) est le cas d'usage immédiat : une
liste neuve se relit en grille, images sous les yeux, avant de lire son analyse.

## Ce qui existe, `fichier:ligne`

- `src/Core/Card/Query/CardListFilter.php` — neuf critères, `fromQuery()` :92-113 (`identifier()`
  pour un id, `identifiers()` pour un tableau), `isActive()`, `toQuery()` :139-155 ; **`set` est le
  modèle** : `cardSetId`, lu par `identifier($query['set'])`, sérialisé `'set' => $this->cardSetId` ;
- `src/Repository/CardRepository.php` — `search()` :35-60 (`Paginator`, `fetchJoinCollection: true`,
  donc un `DISTINCT` sur la requête d'identifiants), `applyFilters()` :62-113 (`cs.id = :cardSetId`
  pour le set ; `innerJoin('c.domains', 'fdom')` + `IN` pour le domaine — **le patron d'un critère
  qui joint une collection**) ;
- `src/Core/Card/Query/CardFilterChip.php` — `fromFilter()` :51-91, un triplet
  `[paramètre, libellé, valeur]` par critère, `label()` (un id sans libellé s'affiche `#id` plutôt
  que de disparaître), `without()` ;
- `src/Controller/CardController.php` — `index()` :33-79 : le `<select>` des sets vient de
  `CardSetRepository::findAllGroupedByGame()` :30-47 (`[nom du jeu => [sets]]`), les libellés des
  puces de `labels()`, et **`resolveGame()` :150-161 : un set implique son jeu** quand l'URL n'en
  nomme aucun, et `CurrentGame::remember()` le mémorise ;
- `templates/card/index.html.twig` — le formulaire GET :113-290, le `<select>` des sets :129-142 avec
  ses `<optgroup>` par jeu ; les puces :85-95 ;
- `src/Core/Deck/Entity/Deck.php` — `name`, `game`, `owner` (nul pour une liste importée), `imported`,
  `deckCards` ; `src/Core/Deck/Entity/DeckCard.php` — `card`, `quantity`, `section` (chaîne libre côté
  Core, six valeurs côté Riftbound : `RiftboundDeckListParser::SECTIONS` :26, `EXPORT_ORDER` :67) ;
  contrainte unique `(deck, card, section)` :20 — **une carte peut figurer deux fois dans une
  liste** (main **et** sideboard : `Guardian Angel` dans le 37e deck) ;
- `src/Repository/DeckRepository.php` — `findByGameOrderedByName()` :168-179, `countGroupedByGame()`
  :203 (« *la seule requête non filtrée par jeu, légale parce qu'elle ne mélange aucune donnée* ») ;
  **pas de `findAllGroupedByGame()`** ;
- `templates/deck/show.html.twig:74-76` — le bouton « Browse cards » vers `/cards?game=N` ;
- `templates/game/show.html.twig:89` — le lien d'un set vers `/cards?game=1&set=3`, le précédent qui
  pré-sélectionne un critère depuis une autre page ;
- `.agent/routing.md` § « Les vues collection filtrent par la query string » :33-45 — la doctrine des
  filtres de `/cards`, et « *le jeu résolu repasse ensuite par l'objet de filtre* » ;
- `tests/Core/Card/Query/CardListFilterTest.php` (lecture de la query string),
  `tests/Core/Card/Query/CardListDomainUnionTest.php` (le résultat, sur le corpus, **saute** sans
  base), `tests/Controller/CardListPageTest.php` (le câblage du gabarit, saute sans base).

## Spécification — deux tranches, un commit chacune

### T1 — le critère (Core, requête, puce)

1. `CardListFilter` gagne **`deckId: ?int`**, clef de query string **`deck`**, lu par `identifier()`,
   sérialisé par `toQuery()`, compté par `isActive()`. Dixième critère, même forme que `set`.
2. **⚖️ n°1 — QUELLES cartes une liste contient** : **option A (recommandée)** — **toutes ses
   sections** : Legend, Champion, main deck, Battlefields, runes et sideboard. Un catalogue montre
   la liste telle qu'elle est écrite ; la population qui exclut legend, champion et battlefields
   (`document/deck-analyse/limits.md#decisions`) est celle d'une **pioche**, une question de KPI et
   jamais une question de catalogue — le sideboard y est autant « ses cartes » que le reste ;
   **option B** — le main deck seul : c'est la lecture que `providerCopies` fait pour un autre
   usage, et elle ferait manquer la Legend et le Champion, c'est-à-dire l'identité du deck (103.1.b).
3. `CardRepository::applyFilters()` gagne la clause, **sur le patron du domaine** :
   `innerJoin('c.deckCards', 'fdc')` (ou l'équivalent si `Card` ne porte pas l'inverse — alors un
   `innerJoin(DeckCard::class, 'fdc', WITH, 'fdc.card = c')`) `->andWhere('fdc.deck = :deckId')`.
   **Une carte présente dans deux sections satisfait la jointure deux fois et sort UNE fois**, par le
   `DISTINCT` du `Paginator` — la propriété que `CardListDomainUnionTest` tient déjà pour le domaine,
   et qui gagne ici son second occupant. **Le compteur d'en-tête « N of 1181 » compte des CARTES
   distinctes, jamais des exemplaires** : un deck de 40 lignes à 3 exemplaires affiche le nombre de
   cartes différentes.
4. `CardFilterChip::fromFilter()` gagne le triplet `['deck', 'Deck', label(deck)]`, entre `set` et
   `q` — l'ordre du formulaire. Un id sans libellé s'affiche `#id`, comme les autres.
5. Tests : `CardListFilterTest` (lecture `deck=12`, `deck=0`, `deck=abc`, aller-retour `toQuery()`,
   `isActive()`) ; `CardListDomainUnionTest` ou un jumeau `CardListDeckTest` sur le corpus — une
   carte présente en main **et** sideboard d'une liste importée sort une fois (la trouver par requête,
   `SELECT deck_id, card_id FROM deck_cards GROUP BY 1, 2 HAVING COUNT(*) > 1`, plutôt que la
   supposer), le total d'un deck égale son nombre de cartes distinctes, et `deck` **s'intersecte**
   avec `domain` et `q` (« les Fury de ce deck »).

### T2 — le contrôle, le jeu impliqué, et le lien depuis la fiche

6. `DeckRepository` gagne **`findAllGroupedByGame(): array<string, list<Deck>>`**, le miroir exact de
   `CardSetRepository::findAllGroupedByGame()` :30-47 (jeu par nom, decks par nom). **Légale au sens
   de `.agent/database.md`** pour la raison que `countGroupedByGame()` donne déjà : elle groupe par
   jeu et ne mélange rien.

   **⚖️ n°2 — QUELS decks le `<select>` propose** : **option A (recommandée)** — **tous les decks**,
   importés et construits, groupés par jeu : un deck du builder est un deck, et `/decks` a posé que
   « *le filtre `?user=` est un critère, jamais une garde* ». Le nom seul suffit — un deck importé n'a
   pas de suffixe, un deck construit non plus ; **option B** — les listes importées seules : ce serait
   une garde silencieuse, et le jour où Raulnet construit une liste dans le builder, il ne la
   trouverait pas ici sans savoir pourquoi.
7. `templates/card/index.html.twig` gagne un `<select class="form-select" id="filter-deck"
   name="deck">` **entre le set et le jeu**, `<option value="">All decks</option>` puis un
   `<optgroup>` par jeu — la forme du `<select>` des sets **au caractère près**, zéro CSS, zéro
   script. Pas de recherche dans la liste : 37 decks, et §10.2 ne réserve l'autocomplétion qu'aux
   vocabulaires de 25 entrées sans groupe.
8. **Un deck implique son jeu, comme un set** : `CardController::index()` charge le deck quand
   `deckId` est posé, passe son nom aux libellés des puces (`'deck' => labels(decks)`), et
   `resolveGame()` rend `$fromCardSet ?? $fromDeck` quand l'URL ne nomme aucun jeu — donc arriver par
   `/cards?deck=12` **bascule le contexte** sur le jeu du deck, comme `/cards?set=3` le fait
   aujourd'hui (§8.2). **Un `game` qui contredit le deck n'est pas arbitré** : les deux clauses
   s'appliquent en `AND` comme pour un set d'un autre jeu, la liste est vide et **les deux puces
   l'expliquent** — c'est le contrat de §10.2, jamais une liste vide sans raison.
9. `templates/deck/show.html.twig:74-76` — le bouton « Browse cards » de la fiche envoie vers
   `path('app_card_index', { game: game.id, deck: deck.id })` : la même forme que le lien d'un set
   sur la fiche d'un jeu (`templates/game/show.html.twig:89`), et le seul lien entrant écrit par
   cette task. Son libellé devient « Browse this deck's cards » ou l'équivalent — un bouton qui
   filtre ne doit pas s'appeler comme celui qui ne filtrait pas.
10. Tests : `CardListPageTest` — le `<select>` rend un `<optgroup>` par jeu et une `<option>` par
    deck, `selected` quand l'URL le dit ; `/cards?deck=N` rend la puce « Deck : {nom} », le compteur
    « N of TOTAL » et **l'en-tête au nom du jeu** (le contexte a basculé) ; la croix de la puce
    retire `deck` et rien d'autre ; la page 2 garde `deck` (pagination) ; `deck=999` rend une liste
    vide **avec** la puce `#999`. Un test de la fiche de deck vérifie que le bouton porte `deck=`.

### Documentation

11. Ce dossier — sections « Livrée », « Mesures » (comptes `make test` et `SUITE=core` avant/après,
    le rendu contrôlé sur `/cards?deck=N` avec le 37e deck si son intégration est passée, sinon sur
    `Zed Champion Deck`), et les écarts nommés.
12. `.agent/routing.md` § « Les vues collection filtrent par la query string » : **une phrase au
    présent** après le paragraphe de `domain` — `deck` sur `/cards` est un critère d'identifiant qui
    **implique son jeu** comme `set`, toutes sections comprises, et la fiche d'un deck y envoie.
    Rien d'autre dans `.agent/` ; **pas de ligne dans `getdesign.md`** (livrable resynchronisé hors
    dépôt, `.agent/frontend.md`) — §10.2 ne décrit pas ce filtre, et le `<select>` groupé est la
    forme que la page emploie déjà pour les sets.

### Mesures de fin

`make test` avant/après (le compte exact), `SUITE=core` avant/après, `make stan` et `make cs` propres,
`make test-suites-check` (un fichier de test neuf doit tomber dans exactement une suite — la 66 a
dû ajouter un `prefix` à `phpunit.dist.xml`), rendu contrôlé à l'écran sur un deck du corpus.

## Hors périmètre — nommé

- **la quantité** : la grille rend l'image imprimée et rien d'autre (`card/_grid.html.twig`), donc
  « 3 exemplaires » n'a nulle part où s'écrire — c'est la fiche du deck qui le dit, et une pastille
  serait une remontée au design (`.agent/plateau.md`, la doctrine des remontées) ;
- **filtrer par SECTION** (`deck=12&section=sideboard`) : `section` est une chaîne libre côté Core
  (`DeckCard.php:14-17`) dont la liste fermée appartient au plugin, donc un `<select>` de sections
  demanderait au Core d'énumérer celles de tous les jeux — le même refus que `behaviour` et `kind` ;
- **l'identité de deck** (103.1.b, `RiftboundCatalogFilter::$identityDomainIds`) : un critère dérivé
  d'une Legend, déjà écarté par la 66 ;
- **le deckbuilder** (`/decks/{id}/build`) : son catalogue a son propre filtre
  (`RiftboundCatalogFilter`) et la question « les cartes de ce deck » y est la liste elle-même ;
- **le filtre `?deck=` sur `/api/cards`** : la route n'existe pas (roadmap 1.5) ;
- tout JS, tout CSS.
