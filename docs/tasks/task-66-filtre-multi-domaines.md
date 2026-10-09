# Task 66 — `/cards` : filtrer sur PLUSIEURS domaines, avec le symbole de chacun (micro-task)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-04 (demande Raulnet du soir même) — micro-task, affectée à OPUS**
(`opus-moteur`, effort medium). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-04 (l'union ;
le bouton `aria-pressed` + JS). Lancée le soir même, en parallèle de la 64** : elle ne touche ni `src/Plugin/`, ni le
moteur, ni les tests JS e2e du plateau. **Discipline de contexte** : commandes groupées, fichiers lus
par tranches, `make test SUITE=core` pour reboucler. **Zéro `src/Plugin/`, zéro `.agent/`.**

## Le fait

`GET /cards` filtre par `?domain={id}` — UN domaine, dans un `<select>` sans symbole
(`templates/card/index.html.twig:156-167`). Raulnet veut en cocher plusieurs et voir l'icône de
chaque domaine dans le sélecteur.

**Le design l'a déjà tranché, et le composant existe** :

- `docs/getdesign.md` §10.2 : « **Filtre de domaine = les badges de §2.4 en mode bouton-bascule**,
  pas un `<select multiple>`. Six valeurs fermées, symbole + couleur déjà définis : le multi-select
  est un downgrade » ; et §10.2 encore : « Filtres actifs affichés en chips supprimables » ;
- `public/css/rb-domain.css` § 3 « Mode filtre (§10.2) » : `button.rb-domain[aria-pressed]` (l'état
  vit dans `aria-pressed`, « jamais dans une classe seule »), et § 4 `.rb-domain-filter` (le groupe,
  `flex-wrap`, `gap: 8px`). **Aucune ligne de CSS à écrire** — et `.agent/frontend.md` interdit de
  toute façon de redire ce que le thème dit ;
- `templates/card/_domains.html.twig` : le badge (`rb-domain rb-domain--{originId}`, symbole SVG
  `<use href="#rb-domain-{originId}">` depuis le sprite inliné par `base.html.twig`, libellé
  toujours écrit — §17.2, la couleur ne porte jamais seule l'information) ; `colorless` n'a ni
  symbole ni couleur, par règle (163.1.a « no domain »), et garde son libellé seul.

## Ce qui existe, `fichier:ligne`

- `src/Core/Card/Query/CardListFilter.php:68` `?int $domainId`, lu par `identifier($query['domain'])`
  (`:100`), rendu par `toQuery()` (`:139`, un `int|string|null` par clef), `isActive()` (`:116`) ;
- `src/Repository/CardRepository.php:93-96` : `innerJoin('c.domains', 'fdom')->andWhere('fdom.id =
  :domainId')` — un alias DISTINCT du join d'affichage (`:64-67` explique pourquoi : sinon une carte
  bi-domaine reviendrait mono-domaine) ;
- `src/Core/Card/Query/CardFilterChip.php:54` : UNE puce `Domain : Fury`, retirée par
  `without($query, 'domain')` qui efface la CLEF entière ;
- `src/Controller/CardController.php:50,64,74` : `domains` (toutes, ordonnées par nom) et les
  libellés `[id => nom]` pour les puces ;
- `templates/_pagination.html.twig` rejoue `filter.toQuery()` — un tableau sous `domain` doit y
  survivre (`path()` sérialise `domain[0]=1&domain[1]=2`) ;
- tests : `tests/Core/Card/Query/CardListFilterTest.php` (`:43,55,91,97,153` — un id, un `abc`,
  l'aller-retour `toQuery()`), `tests/Core/Card/Query/CardFilterChipTest.php`,
  `tests/Api/CardCatalogControllerTest.php` (l'API, non concernée), et les tests JS unitaires
  (`make js-test`, `tests/js/`) pour tout module de `public/js/`.

## Spécification — trois tranches, un commit chacune

### T1 — le filtre et la requête (PHP, `SUITE=core`)

1. `CardListFilter::$domainId` devient **`array $domainIds`** (`int[]`, vide = pas de filtre, trié et
   dédoublonné). `fromQuery()` accepte `domain=4` (une chaîne — les URL existantes et les liens de
   `/games/{id}` restent valides) ET `domain[]=4&domain[]=6` (un tableau), chaque valeur passée par
   `identifier()` — un `abc` ou un `0` est ignoré, jamais une 500. `toQuery()` rend `'domain' =>
   [4, 6]` (le type de retour s'élargit à `int|string|array<int>`), et il est ABSENT quand vide ;
   `isActive()` lit `!== []`.
2. **⚖️ n°1 — la sémantique de plusieurs domaines. Recommandation : l'UNION** (« au moins un des
   domaines cochés »), `fdom.id IN (:domainIds)` — c'est ce que « filtrer sur Fury et Calm » veut
   dire pour qui parcourt le catalogue, et c'est ce que les puces disent (`Domain : Fury`,
   `Domain : Calm`, chacune retirable). L'autre lecture — l'IDENTITÉ de deck, « les cartes dont TOUS
   les domaines sont dans ma paire » (exclut une bi-domaine Fury/Mind quand on coche Fury + Calm) —
   est celle d'un deckbuilder, pas d'un catalogue ; elle se nomme ici et se cadrera le jour où
   `/deck` filtre le catalogue depuis une identité. **Une carte bi-domaine qui matche DEUX domaines
   cochés doit sortir UNE fois** : `->distinct()` sur l'entité racine (ou un `EXISTS`), et un test
   sur fixtures qui coche les deux domaines d'une bi-domaine et compte 1.
3. **Une puce PAR domaine coché**, et sa croix ne retire QUE ce domaine : `CardFilterChip::without()`
   apprend à retirer une valeur d'un tableau et non la clef (`domain: [4, 6]` moins `4` → `[6]` ;
   moins le dernier → clef absente). Le libellé d'une puce reste `Domain : {nom}`.

### T2 — le gabarit : les badges en bouton-bascule, avec le symbole

4. Le `<select>` est remplacé par un `<fieldset class="rb-domain-filter">` avec une `<legend>`
   « Domain » (le `<label for>` n'a plus de cible unique), et **un badge par domaine** au format
   exact de `_domains.html.twig` (même symbole, même ordre de classes, `aria-hidden` sur le SVG,
   libellé écrit) — en `<button type="button" class="rb-domain rb-domain--{originId}"
   aria-pressed="true|false" data-domain-id="{id}">`, plus **un `<input type="hidden"
   name="domain[]" value="{id}">` par domaine PRESSÉ**. Le symbole vient du sprite déjà inliné ; le
   `colorless` est un badge sans symbole, comme partout.
   **⚖️ n°2 — la forme du contrôle. Recommandation : le bouton `aria-pressed` + entrées cachées,
   piloté par `public/js/card-filters.js`** (une vingtaine de lignes : au clic, bascule
   `aria-pressed` et ajoute/retire l'entrée cachée ; rien d'autre — le formulaire reste un GET
   ordinaire, soumis par son bouton). C'est LA forme que `rb-domain.css` § 3 stylise et que §10.2
   nomme ; l'alternative « `<input type="checkbox" class="btn-check">` + `<label class="rb-domain">` »
   tiendrait sans JS mais demanderait une surcharge `app.css` pour l'état coché (`:checked +
   .rb-domain`), c'est-à-dire redire ce que le thème dit autrement — ce que `.agent/frontend.md`
   interdit. Le module est chargé par le bloc `javascripts` de `card/index.html.twig` seul, et il
   **ne décide rien** : il rend un état et le formulaire l'envoie.
5. Un test JS unitaire du module (`tests/js/`, `make js-test`) : presser ajoute une entrée cachée,
   dépresser la retire, l'état initial vient d'`aria-pressed` servi par Twig. Un test de page PHP
   (celui qui couvre déjà `/cards` — le trouver, sinon `tests/Controller/`) : `?domain[]=A&domain[]=B`
   rend deux boutons `aria-pressed="true"`, deux entrées cachées, deux puces, et le compteur « N of
   TOTAL » ; `?domain=A` (l'ancienne forme) rend la même chose pour A.
6. **La croix d'une puce et « Clear all » gardent `game: 0`** (`.agent/routing.md`, le contexte de jeu
   en session) — ne rien y changer, un test le tient déjà.

### T3 — la mesure et la relecture

7. `make test` complet (attendu : le compte de tests monte, zéro rouge), `make js`, `make stan`,
   `make cs`, `make test-suites-check`. Contrôle des couleurs littérales : `git grep -nE
   "#[0-9A-Fa-f]{3,8}" -- templates public/css` ne doit remonter que `theme-neon-rift.css`. Aucun
   `style=""` inline. Vérifier à l'écran (`make start`, `/cards`) : les six symboles se dessinent,
   le badge pressé est teinté à 22 %, le focus clavier est visible, la pagination garde les
   domaines cochés en page 2, et un lien `/cards?game=1&domain=4` d'une fiche de jeu marche encore.
8. Documentation : ce dossier (`## LIVRÉE`, `## Journal`) ; `.agent/routing.md` § « Les vues
   collection filtrent par la query string » gagne UNE ligne (`domain` accepte un tableau) —
   c'est la seule doctrine qui bouge.

## Hors périmètre — nommé

L'identité de deck (⚖️ n°1, l'autre lecture) ; les filtres de coût et de Might (§10.2, un groupe
de boutons `0 1 2 … 6+`) et le filtre de mot-clef (autocomplétion) — trois autres lignes de la même
section, chacune une micro-task ; le `debounce` de la recherche (§10.3) ; l'API `/api/cards` ; le
deckbuilder ; tout `src/Plugin/`.

---

## LIVRÉE — 2026-09-04, trois tranches, trois commits

| Tranche | Ce qui est livré |
|---|---|
| **T1** | `CardListFilter::$domainId` → `$domainIds` (`list<int>`, trié, dédoublonné) ; `IN (:domainIds)` au repository ; une puce par domaine, dont la croix ne retire QUE ce domaine |
| **T2** | le `<select>` → `<fieldset class="rb-domain-filter">` et six badges-bascules `aria-pressed` + entrées cachées, pilotés par `public/js/card-filters.js` |
| **T3** | la mesure, le contrôle à l'écran, cette section et la ligne de `.agent/routing.md` |

**Les deux ⚖️ sont livrés tels que Raulnet les a confirmés** : l'UNION (n°1) et le bouton
`aria-pressed` + JS (n°2). Aucun n'a été rouvert.

### Ce que la spécification n'avait pas prévu, et qui a été suivi plutôt qu'improvisé

- **Le précédent existait déjà, une couche plus loin.** `RiftboundCatalogFilter` (le catalogue du
  deckbuilder, `/api/cards`) portait DÉJÀ `domainIds` en `list<int>`, son `identifiers()` lisant les
  deux formes d'URL, et son `RiftboundCardCatalog` le `fdom.id IN (:domainIds)` avec son commentaire
  « *OR within a criterion, AND between criteria* ». Le Core a donc été aligné sur lui plutôt
  qu'écrit à côté — même nom de champ, même contrat de lecture, même sémantique — et le hors-périmètre
  du cadrage (« l'API `/api/cards` ») est resté intact : pas une ligne du plugin n'a bougé.
- **⚖️ n°1, la lecture écartée A UN PORTEUR.** L'« identité de deck » n'est pas seulement nommée en
  hors-périmètre : elle est **écrite**, sous `RiftboundCatalogFilter::$identityDomainIds` (103.1.b),
  et son `toQuery()` l'omet volontairement parce qu'elle se dérive d'une Legend. Les docblocks des
  deux classes se renvoient l'un à l'autre — l'union est un critère du **catalogue**, l'identité un
  critère du **deck**, et le dépôt les distingue déjà.
- **Le point 2 du cadrage demandait un `->distinct()` : il n'a PAS été ajouté, et c'est mesuré.**
  Une carte bi-domaine qui satisfait le `IN` deux fois ne sort déjà qu'une fois, parce que
  `CardRepository::search()` pagine par `Paginator(fetchJoinCollection: true)`, dont la requête
  d'identifiants porte son propre `SELECT DISTINCT`. Ajouter un `distinct()` aurait été du code qui
  ne change rien et que personne n'aurait pu retirer sans crainte. Ce qui est ajouté à la place est
  **le test que le cadrage demandait** (`CardListDomainUnionTest`, `ogn-247-298` Fury+Mind
  → `total: 1`), plus le commentaire qui dit d'où vient la déduplication : c'est une propriété du
  **mécanisme de pagination** et non du filtre, donc rien dans `CardRepository` ne la rappellerait
  le jour où la pagination changerait.
- **T1 a touché le gabarit alors que c'était T2.** Un commit ne doit pas laisser la page en 500 :
  T1 a donc passé le `<select>` en `multiple` (deux lignes), que T2 a remplacé par les badges.
- **`phpunit.dist.xml` a dû bouger.** `tests/Controller/` n'est ramassé par les suites que par
  préfixe ; sans `<directory prefix="CardList">` le nouveau fichier était dans **zéro** suite —
  exactement ce que `make test-suites-check` existe pour rougir.
- **Le test JS unitaire a un FAUX DOM**, écrit dans le fichier de test. `make js-test` interdit
  jsdom dans sa propre cible, et ce module n'a pas de moitié pure à extraire : sa décision **est**
  l'écriture (basculer `aria-pressed`, poser ou retirer l'entrée cachée), donc en sortir un booléen
  à tester aurait produit un test qui vérifie `!x`. Le faux implémente exactement les six choses
  que le module touche et lèvera à la septième — la stance de `card-foil.test.js`.

## Mesures

<a id="mesures-66"></a>

### `make effects-coverage` — avant / après

Rejouée dans le worktree avant la première ligne de code et après la dernière.

| | jouables avec effet | exécutables sans effet | refusées | dont déclencheur inerte |
|---|---|---|---|---|
| avant | 34 | 205 | 941 | 7 |
| après | 34 | 205 | 941 | 7 |

**L'écart est nul, et il est nommé plutôt que tu** : cette task ne touche ni `src/Plugin/`, ni le
moteur, ni un artefact CardAst — un chiffre qui aurait bougé aurait été le défaut.

### Les tests

**T0 est MESURÉ et non déduit** : les cinq fichiers modifiés ont été remis à leur version de
`b346e24` et les quatre fichiers ajoutés écartés, puis les trois commandes rejouées.

| Commande | Avant (T0, mesuré) | Après (T3) |
|---|---|---|
| `make test` | 2 351 tests, 43 515 assertions, **15 échecs** | **2 365** tests, 43 564 assertions, **les 15 mêmes** |
| `make test SUITE=core` | 101 | **115** |
| `make js-test` | 234 | **239** |
| `make test-suites-check` | OK | **OK** — 2 365 = 1533 + 218 + 499 + 115 |
| `make stan` | OK | **OK**, rien de gelé |
| `make cs` | 0 réécrit | **0 réécrit** (812 fichiers) |

**+14 tests PHP** — 3 `CardListDomainUnionTest`, 5 `CardListPageTest`, 3 dans `CardListFilterTest`,
3 dans `CardFilterChipTest` — et **+5 tests JS**. Le `core` à 101 avant est celui que le `CLAUDE.md`
racine publie, ce qui confirme que rien d'autre n'avait bougé dans ce worktree.

**Les 15 échecs sont présents AVANT la première ligne de cette task**, au même compte et dans le
même fichier : c'est la mesure qui les disqualifie comme régression, pas un raisonnement.

### Le rendu, mesuré sur la page réelle

`GET /cards?domain[]=6&domain[]=3` sur le serveur du worktree :

| Ce qui est rendu | Compté |
|---|---|
| badges `button.rb-domain` | **7** (six domaines + `colorless`) |
| `aria-pressed="true"` | **2** |
| `input[name="domain[]"]` | **2** |
| `<use href="#rb-domain-…">` | **6** — `colorless` n'a pas de symbole (163.1.a) |
| puces supprimables | **2** |
| compteur d'en-tête | `412 of 1181` |
| lien « page 2 » | `/cards?domain[0]=3&domain[1]=6&page=2` — les domaines survivent |

Et les trois URL qui devaient rester valides :

| URL | Résultat |
|---|---|
| `/cards?game=1&domain=4` (le lien d'une fiche de jeu) | 1 badge pressé, 2 puces, **213** cartes |
| `/cards?domain=abc` | 0 pressé, 0 puce, **1 181** — jamais une 500 |
| `/cards?domain[]=0&domain[]=4` | 1 pressé, **213** — le `0` est ignoré sans emporter le `4` |

## Écarts au cadrage — nommés

- **`->distinct()` non ajouté** : voir ci-dessus. Le test demandé est écrit, l'ajout ne l'est pas
  parce qu'il ne changeait rien de mesurable.
- **Aucun `make js-e2e` lancé** : il n'existe aucun parcours Playwright qui ouvre `/cards`
  (`tests/js/e2e/` ne porte que `deck-graph.spec.js` et les vingt spécifications de la vue de
  partie). En écrire un pour cette micro-task aurait été un chantier à part — le rendu est gardé
  par `CardListPageTest`, sur la page réelle.
- **15 échecs PRÉEXISTANTS dans `tests/Api/DeckChainsControllerTest`**, dans ce worktree, et ils ne
  sont pas de cette task : la mesure T0 ci-dessous les compte **déjà, au même nombre et dans le même
  fichier**, sur un arbre remis à `b346e24`. `make db-test` rejoué avec les artefacts CardAst en
  place ne les change pas (`plan.carried` rend `false`). C'est un état d'environnement du worktree —
  les artefacts `Resources/Knowledge/CardAst/` y sont une **copie** de ceux du dépôt principal, ce
  dossier étant gitignoré — à reconfronter sur `main`.
- **`public/css/_tokens-extract.css` porte 33 couleurs littérales** et remonte donc dans le contrôle
  `git grep -nE "#[0-9A-Fa-f]{3,8}" -- templates public/css`, que `.agent/frontend.md` décrit comme
  ne devant rendre que `theme-neon-rift.css`. Préexistant, pas touché ici, et nommé plutôt que passé
  sous silence. **Aucune ligne de CSS n'a été écrite par cette task**, et aucun `style=""`.

## Hors périmètre — inchangé

L'identité de deck (⚖️ n°1, l'autre lecture) ; les filtres de coût, de Might et de mot-clef de
§10.2 ; le `debounce` de la recherche (§10.3) ; l'API `/api/cards` ; le deckbuilder ; tout
`src/Plugin/`.

## Journal des .agent

`.agent/routing.md` § « Les vues collection filtrent par la query string » gagne un paragraphe :
`domain` accepte un tableau sur `/cards`, plusieurs domaines sont une **union**, le contrôle est le
groupe de badges de §10.2, et l'identité de deck est nommée avec son porteur. C'est la seule
doctrine qui bouge — aucun ⚖️ n'est tranché ici, donc aucun ADR.
