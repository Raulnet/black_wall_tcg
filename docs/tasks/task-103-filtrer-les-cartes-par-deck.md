# Task 103 — `/cards` : un filtre « Deck », la liste d'une carte comme critère de catalogue (micro-task)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

---

## Livrée — 2026-09-07

Trois commits, deux tranches et la documentation. **Zéro JS, zéro CSS, zéro
`src/Plugin/Riftbound/Game/`, aucun schéma, aucune migration** — le périmètre est tenu au
caractère près.

### T1 — le critère (`93b4e823`)

- `CardListFilter` porte un **dixième** critère, `deckId`, clef `deck`, lu par le même
  `identifier()` que `set`, sérialisé par `toQuery()`, compté par `isActive()` ;
- **⚖️ n°1, option A** : toutes les sections. Le docblock du paramètre porte le motif —
  la population qui écarte legend, champion et battlefields est celle d'une **pioche** ;
- `CardRepository::applyFilters()` joint `DeckCard` **par l'entité** et non par une
  association : `Card` ne porte pas l'inverse de `DeckCard::$card`, le Core pointant vers la
  racine CTI sans se faire pointer en retour. C'est l'« équivalent » que le point 3 du
  cadrage prévoyait ;
- `CardFilterChip` gagne le triplet `['deck', 'Deck', …]` entre `set` et `q` ;
- `CardListFilterTest` (+1 test, `deck=12` / `0` / `abc`, aller-retour) et un jumeau
  `CardListDeckTest` (4 tests) sur le corpus.

### T2 — le contrôle, le jeu impliqué, le lien entrant (`0173f1aa`)

- `DeckRepository::findAllGroupedByGame()`, miroir de celui de `CardSetRepository` ;
- **⚖️ n°2, option A** : tous les decks, importés et construits ;
- le `<select>` groupé par jeu, entre le set et le jeu, `<option value="">All decks</option>` ;
- `resolveGame()` rend `$fromCardSet ?? $fromDeck` — un deck bascule le contexte comme un set ;
- le bouton de la fiche de deck porte `deck=` et s'appelle « Browse this deck's cards » ;
- `CardListPageTest` (+4 tests) et `DeckShowPageTest` (nouveau fichier, 1 test).

## Mesures

### Les comptes

| Mesure | Avant | Après | Écart |
|---|---|---|---|
| `make test` | 2 986 tests, 55 242 assertions | **2 996**, 55 302 | +10 tests, +60 assertions |
| `make test SUITE=core` | 122 tests, 15 236 assertions | **131**, 15 287 | +9 tests |
| `make test-suites-check` | 2 991 = 2102+263+499+127 | **2 996 = 2102+263+500+131** | +1 `deck`, +4 `core` |
| `make stan` | `No errors` | `No errors` | aucun |
| `make cs` | `Fixed 0 of 959` | `Fixed 0 of 960` | le fichier de test neuf |
| `make rules-check` | OK | OK | aucun |

**`CardListPageTest` a bien TOURNÉ et non sauté** : 11 tests, 52 assertions, sur une base
reconstruite par `make db-test`. Un vert sans base ne prouverait rien — c'est le garde que le
cadrage demandait de vérifier.

### Le rendu contrôlé — `/cards?deck=21`, le 37e deck

`Ornn Fire Below The Mountain` (id 21), **30 lignes de `deck_card` pour 29 cartes
distinctes** : `Guardian Angel` y est en `main` ET en `sideboard`, le cas que la contrainte
unique `(deck, card, section)` rend possible.

| Ce qui est vérifié | Rendu |
|---|---|
| le compteur d'en-tête | `29 of 1181` — des **cartes** distinctes, jamais des exemplaires |
| la grille | **29** vignettes (`href="/cards/…"`), `1–29 of 29 · page 1 of 1` |
| la puce | `Deck` / `Ornn Fire Below The Mountain`, croix vers `/cards` |
| l'en-tête au jeu | `<span class="rb-label">Riftbound</span>` — le contexte a basculé |
| le `<select>` | un `<optgroup label="Riftbound">`, 38 `<option>` (37 decks + « All decks »), `value="21" selected` |
| l'intersection | `deck=21&q=Ornn` → **2** ; `deck=999` → **0** avec sa puce `#999` |
| la fiche de deck | `href="/cards?game=1&deck=21"`, libellé « Browse this deck's cards » |

## Écarts au cadrage — nommés

1. **Le corpus de test ne porte AUCUNE liste importée**, contrairement à ce que le lancement
   annonçait : `make db-test` charge les fixtures, le corpus de cartes, le règlement et les
   profils d'IA, et son commentaire dit en toutes lettres que « *les listes de decks ne sont
   pas importées — les tests créent les leurs* ». La requête que le point 5 recommandait
   (`GROUP BY 1, 2 HAVING COUNT(*) > 1`) rend donc un ensemble **vide** sur `app_test`.
   `CardListDeckTest` et les tests de page **construisent** leurs listes et les retirent en
   `tearDown()` — c'est ce que le cadrage demandait de faire plutôt que de supposer, appliqué
   une couche plus loin. La carte à deux sections est en revanche bien mesurée sur la base de
   **développement**, et c'est elle que le rendu contrôlé ci-dessus rapporte.
2. **La contradiction `game` × `deck` n'est PAS observable aujourd'hui**, et ce n'est pas le
   code qui l'empêche : la base ne porte qu'**un** jeu, et `CurrentGame::applyToQuery()`
   **écarte** un identifiant de jeu inconnu — `?game=2` rend donc 1 181 cartes, avant même que
   ce filtre existe. La clause est bien un `AND` comme celle d'un set ; ce qui manque pour la
   voir est un second jeu à corpus, pas une ligne. Aucun test ne l'affirme, plutôt qu'un test
   qui passerait pour une raison qui n'est pas la sienne.
3. **`phpunit.dist.xml` a bougé**, comme la 66 l'avait dû : le préfixe `DeckAnalyse` de la
   suite `deck` devient `Deck`, sans quoi `DeckShowPageTest` tomberait dans zéro suite.
   `CardListDeckTest` et les quatre tests de `CardListPageTest`, eux, n'ont rien demandé —
   `tests/Core/Card` et le préfixe `CardList` étaient déjà là.
4. **Trois artefacts manquaient au worktree** et faisaient rougir 243 tests avant toute
   ligne écrite : `InteractionIndex.json` (`ast:generate` puis `index:build`) et
   `var/effects-coverage-run.json` (`make effects-coverage`, que `HomeConsoleTest` lit).
   Ce sont des mesures régénérées, jamais suivies ; aucun code n'était en cause.
5. **La croix de la puce `Deck` laisse la puce `Game`**, et c'est le comportement juste : la
   première requête a fait basculer le contexte sur le jeu du deck (§8.2), donc la liste
   suivante l'applique et le **dit**. Le test le nomme au lieu de le contourner.

## Hors périmètre — inchangé

La quantité, le filtre par section, l'identité de deck, le deckbuilder, `?deck=` sur
`/api/cards`, tout JS et tout CSS : rien de tout cela n'a été touché.

## Journal des .agent

`.agent/routing.md` § « Les vues collection filtrent par la query string » — une phrase au
présent après le paragraphe de `domain` : `deck` est un critère d'identifiant qui implique son
jeu comme `set`, toutes sections comprises, une carte de deux sections sortant une fois, et la
fiche d'un deck y envoie. **Rien d'autre dans `.agent/`, et aucune ligne dans
`getdesign.md`** — livrable resynchronisé hors dépôt.

### Depuis `.agent/routing.md` (task-152, 2026-09-24) — `deck` sur `/cards`

**`deck` sur `/cards` est un critère d'identifiant qui IMPLIQUE SON JEU**, comme `set` : il rend
les cartes d'une liste, **toutes sections comprises** — Legend, Champion, main deck,
Battlefields, runes et sideboard (la population qui les écarte est celle d'une *pioche*, une
question de KPI), une carte présente dans deux sections sortant **une** fois. Le contrôle est un
`<select>` à un `<optgroup>` par jeu, et la fiche d'un deck y envoie
(`path('app_card_index', { game: …, deck: … })`).
