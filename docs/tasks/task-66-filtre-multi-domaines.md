# Task 66 — `/cards` : filtrer sur PLUSIEURS domaines, avec le symbole de chacun (micro-task)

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
