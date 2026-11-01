# Task 237 — La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions`

**Étape :** ecrans/E1 · **Statut :** cadrée · **Dépend de :** — · **Vague :** V5

**Cadrée le 2026-11-01** (Raulnet, pendant la 236 : « *Et rajouter une pagination dans la vue /decks* »). **Task
d'ÉCRAN**, Core et Twig, zéro plugin, zéro JS (la pagination est une navigation GET, comme le tri de la même page) ;
affectée à `opus-moteur` en worktree, **en file après la 236** (un seul agent à la fois). Première task du chantier
`ecrans`, étape [E1 — les vues collection paginées](ecrans/E1-listes-paginees/README.md). Aucun ADR : la décision
« pagination classique, pas de défilement infini, `N–M sur T` toujours affiché » est écrite dans le design
(`.local/design/getdesign.md` §10.5) et `/cards` l'applique déjà.

Le fait qui la fonde : `/decks` rend **toute** la liste en une page — 38 decks aujourd'hui, **46** au merge de la 236, et
chaque deck d'un joueur s'y ajoute. `/cards` (1 409 impressions) et `/sessions` sont paginés depuis longtemps sur une
mécanique générique que `/decks` n'a jamais reçue ; `.agent/routing.md` dit déjà que « la pagination
(`templates/_pagination.html.twig`) rejoue ces mêmes paramètres » en parlant de `/decks`, ce qui est faux tant que la
page n'en a pas.

<a id="fichiers-237"></a>
## Ce qui existe, `fichier:ligne`

- `src/Core/Query/ResultPage.php` — la page générique : `items`, `total`, `page`, `perPage`, `pageCount`, `hasPrevious`,
  `hasNext`, `window` ; `CardPage` et `SessionPage` en héritent **sans une ligne de calcul**. `DeckPage` fera de même.
- `templates/_pagination.html.twig` — le partial : `pager`, `route`, `params`, `label` (défaut « Card » — **le passer**,
  le docblock le dit : « a default that lies about the content is worse than a generic one ») ; ne s'affiche que si
  `pageCount > 1`.
- `public/css/theme-neon-rift.css:902-918` — `.pagination` thématisée et `.rb-pagination-range` (mono, muted) pour le
  `N–M sur T`. **Rien à ajouter au thème.**
- `src/Core/Card/Query/CardListFilter.php:59-166` — le modèle : `PER_PAGES` (liste blanche), `page` et `perPage` lus de
  `page` / `per`, `toQuery()` **sans `page`** (« the caller always sets it »), `isActive()` compte un `per` non défaut.
- `src/Repository/CardRepository.php:26-62` — **compter avant de décaler** pour qu'un `?page=99` périmé soit ramené à la
  dernière page au lieu de rendre vide ; là, Doctrine `Paginator` parce que la requête fetch-joint des to-many.
- `src/Repository/DeckRepository.php:42-96` — `search()` : `GROUP BY d.id`, un agrégat `HIDDEN copies` pour le tri
  `cards` / `cards_desc`, `leftJoin('d.deckCards')` **sans `addSelect`** : une ligne SQL = un deck. Rend `Deck[]`.
- `src/Core/Deck/Query/DeckListFilter.php` — cinq critères, `toQuery()`, `isActive()`, et le relevé de fraîcheur
  (`needsFreshnessSurvey()`, ids résolus par le contrôleur, `restrictToIds` au repository — `[]` ≠ `null`).
- `src/Controller/DeckController.php:46-90` — `index()` : filtre, `search()`, `summarizeDecks($decks)` (les sections par
  deck — **sur la page seulement**, une fois paginé, ce qui est un gain), `games`, `game`.
- `templates/deck/index.html.twig:13-16` — `.rb-pagehead__count` affiche `decks|length` : **devient le total** ;
  `:32-103` le formulaire (le modèle `card/index.html.twig:110` : « `page` is deliberately not a field — submitting the
  form must land on page 1 ») ; `:118-130` les liens de tri `filter.toQuery|merge({ sort })` — un tri **repart en page 1**
  par construction puisque `toQuery()` ne porte pas `page`.
- `tests/Controller/CardListPageTest.php`, `tests/Core/Deck/Query/DeckListFilterTest.php` — les deux modèles de test.
- `tests/js/e2e/_game.js:447` — l'e2e lit `/decks?game=0&q=<nom>` pour trouver un id : un nom, un résultat, une page ;
  **inchangé**.

<a id="tranches-237"></a>
## Tranches

**T1 — le filtre et la page** (Core, pur).
Livre : `DeckListFilter` gagne `page` (≥ 1) et `perPage` (liste blanche `PER_PAGES`, [⚖️ n°1](#arbitrages-237)), lus de
`page` / `per` par `fromQuery()` — un `?page=abc` ou un `?per=7` retombe sur le défaut, jamais un 500 ; `toQuery()`
porte `per` hors défaut et **jamais `page`** ; `isActive()` compte un `per` non défaut ; `src/Core/Deck/Query/DeckPage`
`extends ResultPage<Deck>`, vide comme `CardPage`. Tests : `DeckListFilterTest` étendu (lecture, bornes, `toQuery`).

**T2 — le repository compte, puis décale** (Core).
Livre : `DeckRepository::search()` rend `DeckPage`. **Sans `Paginator`**, et la raison est dans la forme de la requête :
aucune collection to-many n'est sélectionnée (`deckCards` est joint pour l'agrégat, pas chargé), donc une ligne SQL est
un deck et `setMaxResults` / `setFirstResult` sont exacts ; un `Paginator` sur un `GROUP BY` avec `ORDER BY` sur un alias
`HIDDEN` est le cas où son sous-select réordonne mal, et le tri `cards_desc` doit rester juste en page 2. Le total est une
**seconde requête** `COUNT(DISTINCT d.id)` construite par le **même** jeu de `andWhere` (une méthode privée
`criteria()` partagée, pour que le compte et la page ne puissent pas diverger) ; le compte précède le décalage et
**borne la page** comme `CardRepository:53-60` ; `restrictToIds === []` rend une page vide à total 0. Tests sur la base de
test (38 decks, ou 46 selon l'ordre de merge) : `per=10&page=2` rend les decks 11-20 du tri demandé ; `page=99` est
ramené à la dernière ; `sort=cards_desc&per=10&page=2` est la tranche 11-20 de la liste complète triée (le test
calcule la liste entière et compare) ; `restrictToIds=[]` → total 0.

**T3 — la vue** (Twig).
Livre : `DeckController::index()` lit `page` / `per`, passe `decks` (la `DeckPage`) et appelle `summarizeDecks()` sur
`decks.items` ; `deck/index.html.twig` : le compteur de `.rb-pagehead__count` devient `decks.total` ; sous la table, une
ligne `.rb-pagination-range` « `N–M sur T` » **toujours affichée** (§10.5 : sans le total on ne sait pas si on a tout vu)
et l'include `_pagination.html.twig` avec `pager: decks, route: 'app_deck_index', params: filter.toQuery, label: 'Deck'` ;
un sélecteur `per` dans le formulaire de filtres (les valeurs de `PER_PAGES`, comme `/cards`), **pas de champ `page`** ;
le bouton Reset et les liens de tri ne changent pas (ils repartent en page 1 par construction). L'état vide garde ses
deux cas (§10.7) : « aucun deck » et « le filtre ne renvoie rien » — la pagination n'en ajoute pas un troisième, une
page hors bornes étant ramenée en T2. `.agent/routing.md` : la phrase sur la pagination devient vraie, **rien à y
écrire**. Tests : `DeckListPageTest` sur le modèle de `CardListPageTest` — la ligne de plage sur une page unique, les
liens de page qui portent `game`, `q`, `ownership`, `sort`, `per` et jamais deux fois `page`, le compteur d'en-tête =
total et non taille de page, `?page=99` rend la dernière page.

**Ordre** : T1 → T2 → T3, un commit par tranche. `make js-e2e` (court) est joué par Fable au merge, pas par l'agent.

<a id="arbitrages-237"></a>
## ⚖️ — posés avec recommandation, à confirmer par Raulnet avant lancement

1. **La taille de page.** Le design (§10.5) dit **50 en table** ; `/cards` offre `[36, 72, 108]` parce que sa grille a
   douze colonnes. **Recommandation : `PER_PAGES = [25, 50, 100]`, défaut 50**, le chiffre du design — avec 46 decks la
   liste tient en une page et le `N–M sur T` le dit ; `per=25` est là pour qui veut une page courte, et la croissance
   (decks de joueurs) fait apparaître la seconde page sans qu'on y touche. Un défaut à 25 contredirait le design pour
   montrer un paginateur un jour plus tôt.
2. **Compter sans `Paginator`** (T2), ou réutiliser le `Paginator` de `CardRepository` par symétrie. **Recommandation :
   sans**, pour la raison écrite en T2 — l'agrégat `HIDDEN` trié ; la symétrie de surface coûterait une exactitude de
   tri. Si le test « `cards_desc`, page 2 » passe aussi avec `Paginator`, l'agent le dit dans son rapport et la
   recommandation tombe — mais il ne change pas la livraison sans Fable.
3. **Le chantier `ecrans`** et son étape E1 « les vues collection paginées » : créés par cette task (c'est son README qui
   dit l'état des trois vues), ou la 237 reste sans en-tête, comptée. **Recommandation : créer** — c'est le premier
   chantier hors phase 3, et la forme de la 235 vaut d'être exercée sur une feature d'écran tout de suite.

<a id="sortie-237"></a>
## Sortie attendue

`/decks?per=25&sort=cards_desc&page=2` montre les decks 26-50 par nombre de cartes décroissant, la ligne « 26–50 sur
N », le compteur d'en-tête à N, et chaque lien de page garde `per`, `sort` et le jeu courant ; `/decks` sans paramètre
reste identique à aujourd'hui tant que N ≤ 50, à la ligne de plage près.

## Hors périmètre — nommé

- **`/sessions` et `/cards`** : déjà paginés, non touchés ; le README de E1 les liste comme faits.
- **La sélection multiple et la barre groupée** (§10.6), **l'état « échec de chargement »** (§10.7 troisième cas) : pas
  demandés.
- **Un tri qui conserve la page** : un tri change l'ordre, donc la page 2 d'avant n'est pas la page 2 d'après ; repartir
  en page 1 est le comportement de `/cards` et il est gardé.
- **Du JS** : aucun. La pagination est GET.
- **Le compteur « N of TOTAL » de la puce de jeu** (§8.2) : il affiche déjà ce qu'il doit.

## Mesures

*À remplir par la livraison : `make test` avant/après (total, suite `core`) ; nombre de requêtes SQL de `/decks` avant/après
(profiler : la page paginée appelle `summarizeDecks` sur moins de lignes) ; `make stan`, `make cs-check`, `make docs-check`.*

## Journal des .agent

*Aucun fichier importé n'est attendu : `.agent/routing.md` dit déjà ce que la task rend vrai. Le README de E1 est tenu par
Fable.*
