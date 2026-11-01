# Task 237 — La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions`

**Étape :** ecrans/E1 · **Statut :** livrée · **Dépend de :** — · **Vague :** V5

**Cadrée le 2026-11-01** (Raulnet, pendant la 236 : « *Et rajouter une pagination dans la vue /decks* »). **Task
d'ÉCRAN**, Core et Twig, zéro plugin, zéro JS (la pagination est une navigation GET, comme le tri de la même page) ;
affectée à `opus-moteur` en worktree, **en file après la 236** (un seul agent à la fois). Première task du chantier
`ecrans`, étape [E1 — les vues collection paginées](README.md). Aucun ADR : la décision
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

Rejouées le 2026-11-01 dans la stack du worktree (projet compose `agent-a32077b3aa9e9f182`, ports éphémères, base de
dev et base de test à lui), « avant » = `main` `4f425da7`, « après » = les trois tranches. La base de test a reçu
`riftbound:decks:import` en `APP_ENV=test` (46 listes) : `make db-test` n'importe aucune liste, et sans elles les tests
de pagination **sautent** au lieu de garder.

<a id="tests-237"></a>
### `make test`

| | avant | après |
|---|---|---|
| total (`--list-tests`) | 4 658 (déduit : après − 14) | **4 672** (+14) |
| `deck` (où vivent `tests/Core/Deck/` et `tests/Controller/Deck*`) | 551 (déduit) | **565** (+14) |
| `core` | 137 | **137** (0 : aucun des tests de la task n'y est rangé) |
| `engine` / `cardast` | 3 644 / 326 | 3 644 / 326 |
| passage complet | 4 657 exécutés, 3 rouges (voir dessous) | **vert**, 4 672 tests, 1 sauté (corrigé ensuite, voir dessous) |

**Le passage « avant » n'est pas propre** : il a tourné pendant que T1-T2 s'écrivaient dans l'arbre, d'où un de ses
trois rouges (`HomeConsoleTest`, `summarizeDecks(null)` sur un contrôleur à moitié édité) et le total « avant » déduit
plutôt que relu. Après le dernier changement de test, `make test SUITE=deck` a été rejoué (565, vert, 0 sauté) ;
le passage complet ne l'a pas été une seconde fois.

Les +14 : 4 dans `DeckListFilterTest` (lecture, valeurs forgées, `toQuery`, `isActive`), 5 dans
`DeckListPaginationTest` (repository), 5 dans `DeckListPageTest` (gabarit). `make test-suites-check` : chaque test dans
exactement une suite.

**Deux écarts vus pendant la mesure, aucun dû à la task.** (1) Le passage « avant » a rendu
`GameSessionControllerTest::test_the_journal_names_the_policy_a_cpu_seat_actually_used` et
`…test_creation_stops_at_setup_and_a_cpu_seat_decides_on_the_next_step` rouges (« *Card "ogn-007-298" is in hand but
not in the Main Deck composition it was drawn from* », `MulliganViewFactory:84`) **avec les 46 listes en base de
test** ; base reconstruite sans listes, le fichier passe deux fois de suite (16/16), et le passage « après », listes
en base, est vert — un rouge intermittent que la présence des listes rend possible, à instruire hors de cette task.
(2) Le passage complet laisse en base de test des decks créés par d'autres tests (**56** decks après un passage, pour
46 importés) : le test « page unique » sautait au défaut de 50 ; il lit désormais la page de 100.

<a id="requetes-237"></a>
### Requêtes SQL de `/decks` (profiler Doctrine, base de test, 46 decks)

| URL | avant | après |
|---|---|---|
| `/decks?game=0` | 3 requêtes, 46 lignes | **4** requêtes, 46 lignes |
| `/decks?game=0&per=25&sort=cards_desc&page=2` | 3 requêtes, 46 lignes (paramètres ignorés) | **4** requêtes, **21** lignes (rangs 26-46) |

La requête de plus est le `COUNT(DISTINCT d.id)` ; `summarizeDecks` reste **une** requête mais sur les ids de la page
seule (21 au lieu de 46 en page 2).

<a id="paginator-237"></a>
### ⚖️ n°2 rejoué contre `Paginator`

`DeckListPaginationTest` (dont « `cards_desc`, page 2 = tranche 11-20 de la liste entière ») **passe aussi** avec un
`Doctrine\ORM\Tools\Pagination\Paginator(fetchJoinCollection: true)` substitué à `setFirstResult`/`setMaxResults`
(5/5, essai jetable, non commité). La raison donnée en T2 ne se vérifie donc pas sur ce corpus ; la livraison reste sans
`Paginator`, comme tranché — c'est à Fable de dire si la recommandation tombe.

<a id="outils-237"></a>
### Outils

`make stan` : aucune erreur, `phpstan-baseline.neon` inchangé. `make cs-check` : 0 fichier à corriger. `make docs-check`
: vert sur les trois tranches et le commit de l'ADR 0162 (3 051 ancres, 0 cassée ; `INDEX.md` à jour) ; **rouge sur
`tasks-check` seul une fois cet en-tête passé à `livrée`**, parce que `INDEX.md` compte alors E1 à 1/1 et non 0/1 —
`make tasks-index` ne change que cette cellule, et l'index est tenu par Fable. `make effects-coverage` (préalable du worktree, inchangé par la
task, qui ne touche aucun moteur) : 1 409 cartes, 269 jouables avec effet, 1 139 exécutables sans effet, 1 refusée.

<a id="adr-0162-237"></a>
### Le commit séparé de l'ADR 0162

`make deck-analyse` : « *46 decks analysed* » (base de dev). `make context-size`, répertoire racine : 62 018 →
**62 231** octets (15 504 → **15 558** tokens), la phrase ajoutée à `.agent/database.md`.

## Journal des .agent

Aucun fichier importé n'a changé pour la task : `.agent/routing.md` disait déjà que la pagination de `/decks` rejoue
les critères, c'est désormais vrai. Le seul `.agent/` touché sur la branche l'est par le commit séparé de
l'[ADR 0162](../../../adr/0162-make-db-analyse-les-decks-qu-il-importe.md) (`.agent/database.md`, une phrase).

Livré :

- **T1** — `DeckListFilter` lit `page` / `per` (`PER_PAGES = [25, 50, 100]`, `DEFAULT_PER_PAGE = 50`) ; `toQuery()`
  porte `per` hors défaut et jamais `page` ; `isActive()` compte un `per` non défaut ; `DeckPage extends
  ResultPage<Deck>`, vide.
- **T2** — `DeckRepository::search()` rend une `DeckPage` : `COUNT(DISTINCT d.id)` puis tranche, par un `criteria()`
  partagé ; la page est bornée avant le décalage ; `restrictToIds === []` rend une page vide à total 0. **Écart nommé :
  chaque tri finit sur `d.id`** (le cadrage ne le demandait pas) — une tranche d'un ordre à égalités n'est pas
  reproductible, deux decks de même nom pourraient changer de page d'une requête à l'autre.
- **T3** — `/decks` : compteur d'en-tête au total, ligne `N–M of T` toujours affichée (`data-deck-range`), paginateur
  `label: 'Deck'`, sélecteur `per` dans le formulaire, aucun champ `page`. Le libellé suit `/cards` et `/sessions`
  (« of », la page est en anglais), là où le cadrage écrit « sur ».
