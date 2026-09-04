# Task 67 — `/cards` : le filtre de domaine devient une LISTE DÉROULANTE à cases, dans l'ordre de la 164.1 (micro-task)

**Cadrée le 2026-09-05 (retour Raulnet sur la task-66, le soir même de sa livraison) — micro-task,
affectée à OPUS** (`opus-moteur`, effort medium). **Les deux ⚖️ sont tranchés** : le n°1 par Raulnet
(la liste déroulante à cases à cocher, choisie parmi trois formes), le n°2 par Fable (la colonne
`position`, une décision de rangement que le règlement fonde). **Zéro `src/Plugin/Riftbound/Game/`,
zéro `.agent/` sauf une ligne de `routing.md` si la 66 y a laissé une phrase fausse.** Discipline de
contexte : commandes groupées, `make test SUITE=core` pour reboucler.

## Le fait

La task-66 (`546a41a`) a livré le filtre multi-domaines de `/cards` sous la forme que `getdesign.md`
§10.2 prescrit — six badges en bouton-bascule `aria-pressed`, une entrée cachée `domain[]` posée par
`public/js/card-filters.js`. Raulnet l'a essayé et a tranché autrement : « *ça fonctionne bien, mais
j'aurais préféré un sélecteur* ». Deux choses changent, et une seule contredit le design :

1. **la forme du contrôle** — une **liste déroulante à cases à cocher** : un `dropdown` Bootstrap
   fermé par défaut, une ligne par domaine avec sa case, son symbole et sa couleur. C'est un
   **revirement de la spécification §10.2** (« *pas un `<select multiple>`* ») : la forme retenue
   n'est pas un `<select multiple>` non plus, elle garde le symbole et la couleur du badge, mais
   elle range les six valeurs derrière un bouton là où §10.2 les voulait à plat. Le revirement est
   daté ici et remonté au design (`.agent/frontend.md` : « *se remonte à la spécification pour être
   corrigé à la source* ») ;
2. **l'ordre des domaines** — alphabétique aujourd'hui (`DomainRepository::findAllOrderedByName()`,
   Body, Calm, Chaos, Fury, Mind, Order, Sans couleur), là où le jeu les énumère **Fury, Calm, Mind,
   Body, Chaos, Order** :

   ```
   164.1. There are six Basic Runes, each with a Domain corresponding to its name:
          Fury Rune Calm Rune Mind Rune Body Rune Chaos Rune Order Rune
   ```

   Cet ordre n'est pas un goût : c'est celui du règlement, et il vaut pour **tout écran** qui liste
   les domaines — le deckbuilder (`templates/deck/build.html.twig:148-157`) lit le même
   `findAllOrderedByName()` et hérite donc de la correction sans une ligne.

## Ce qui existe, `fichier:ligne`

- `templates/card/index.html.twig:165-211` — le `<fieldset>` de la 66, six `<button class="rb-domain">`
  + `<input type="hidden" name="domain[]">`, et le `<script type="module" src="/js/card-filters.js">`
  du bloc `javascripts` (`:6-13`) ;
- `public/js/card-filters.js` (85 l.) et `tests/js/unit/card-filters.test.js` (147 l.) — le module
  de bascule de la 66. **Il n'a plus de raison d'être** : une case à cocher `name="domain[]"` se
  soumet toute seule ;
- `src/Core/Game/Entity/Domain.php` — `id`, `originId`, `name`, `cards`. **Pas de `game_id`**, et
  c'est voulu (`DomainRepository:22-25` : un vocabulaire partagé) ; pas de colonne d'ordre ;
- `src/Repository/DomainRepository.php:28-34` — `findAllOrderedByName()`, `orderBy('d.name')`,
  appelé par `CardController:50` et `DeckController:226` ;
- `src/Plugin/Riftbound/Service/CardImport/RiftboundCardImporter.php:205-234` —
  `resolveDomain()`, le **seul** écrivain de `domain` (idempotent, rejoué par `make db`) ; il pose
  `originId` et `name`, rien d'autre ;
- `public/css/theme-neon-rift.css:602-610` — `.dropdown-menu` sous le thème, ses variables
  `--bs-dropdown-*` ; `:388-395` et `:1184` — `.form-check-input` et son état coché ; `:492-513` —
  `.rb-domain` et ses six couleurs ; `:869-870` — l'état `aria-pressed`, qui ne servira plus ici ;
- `templates/card/_domains.html.twig` — le badge de description, sprite `#rb-domain-{originId}`,
  repris au caractère près par la 66 ;
- `tests/Controller/CardListPageTest.php` (176 l.) — compte les badges pressés, les entrées
  cachées, les symboles ; `tests/Core/Card/Query/CardListDomainUnionTest.php` — l'union et la
  bi-domaine comptée une fois. **Le filtre, la requête, les puces et l'URL ne bougent pas** :
  `CardListFilter::$domainIds`, `IN (:domainIds)`, `CardFilterChip::withoutValue()` restent tels
  quels, et c'est ce qui rend cette task petite.

## Spécification — deux tranches, un commit chacune

### T1 — l'ordre de la 164.1 (Core + importeur, `SUITE=core`)

1. **⚖️ n°2 — où vit l'ordre. Tranché : une colonne `domain.position` (`int`, nullable), écrite par
   l'importeur du plugin depuis une liste fermée du plugin, et le Core trie dessus.** Les deux autres
   formes sont écartées : un tri codé dans le Core nommerait six domaines d'un jeu là où le Core ne
   doit en connaître aucun ; un ordre lu dans le gabarit serait à recopier dans chaque écran, et le
   deckbuilder l'oublierait. C'est la forme de `game_rules.position` (`.agent/database.md` : « *la
   numérotation ne trie pas, l'ordre du document, si* »). `null` est une réponse — « ce domaine n'a
   pas de rang dans ce jeu » — et se trie **en dernier** : `Sans couleur` (`colorless`) n'est pas
   dans la 164.1.
2. **Migration** Doctrine pour la colonne ; **`RiftboundCardImporter::resolveDomain()`** pose la
   position depuis une constante fermée du plugin (`['fury' => 1, 'calm' => 2, 'mind' => 3,
   'body' => 4, 'chaos' => 5, 'order' => 6]`, docblock citant la 164.1), `null` pour tout `originId`
   absent de la liste. Comme `name`, elle est **réécrite à chaque passage** — c'est une donnée
   dérivée, l'inverse de `banned` (`.agent/database.md`), et un test le tient : deux imports rendent
   les mêmes rangs, et un domaine hors liste reste à `null`.
3. **`DomainRepository::findAllOrderedByName()` devient `findAllOrdered()`** (renommer, pas
   doubler : deux méthodes d'ordre seraient deux vérités) — `ORDER BY position ASC NULLS LAST,
   name ASC` (DQL ne connaît pas `NULLS LAST` : trier par `CASE WHEN d.position IS NULL THEN 1 ELSE 0
   END`, puis `position`, puis `name`, ou l'équivalent que le QueryBuilder accepte). Les deux
   appelants suivent. Un test de repository sur fixtures : sept domaines, l'ordre rendu est
   Fury, Calm, Mind, Body, Chaos, Order, Sans couleur.

### T2 — la liste déroulante à cases (gabarit, `SUITE=core` + `make js`)

4. **⚖️ n°1 — la forme. Tranché par Raulnet : un `dropdown` Bootstrap à cases à cocher.** Le
   `<fieldset>` de la 66 est remplacé par :
   - un `<button class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown"
     data-bs-auto-close="outside" aria-expanded="false">` — `auto-close="outside"` pour que cocher
     ne referme pas la liste ; son libellé est **rendu par Twig** : « Domain » quand rien n'est
     coché, sinon les symboles des domaines cochés dans l'ordre de T1 (le sprite
     `#rb-domain-{originId}`, `aria-hidden`, plus un texte `N domains` lisible au lecteur d'écran).
     **Aucun JS ne le met à jour avant la soumission** — voir « Hors périmètre » ;
   - un `<div class="dropdown-menu">` portant, par domaine et dans l'ordre de T1, un
     `<label class="dropdown-item form-check">` avec `<input class="form-check-input"
     type="checkbox" name="domain[]" value="{id}" {checked}>`, le symbole (le même `<svg>` que
     `_domains.html.twig`, pour les six domaines qui en ont un) et le nom, colorés par
     `rb-domain--{originId}` sur le libellé. **Un `<label>` et non un `<a>`** : le geste est
     « cocher », pas « naviguer », et la case entière devient cliquable sans JS.
   - **ZÉRO ligne de CSS, zéro `style=""`** : `.dropdown-menu`, `.form-check-input` et
     `.rb-domain--*` sont stylés par le thème. Si un alignement manque (le symbole dans un
     `dropdown-item`), il se **nomme** comme remontée au design dans ce dossier et ne se corrige pas
     dans `app.css`, sauf une propriété sans laquelle la liste est illisible — commentée.
5. **La case à cocher est le seul canal**, et elle se soumet seule : **`public/js/card-filters.js`
   et `tests/js/unit/card-filters.test.js` sont SUPPRIMÉS**, le bloc `javascripts` du gabarit avec
   eux. Le `dropdown` est celui du bundle Bootstrap déjà chargé (`.agent/frontend.md`), aucun
   script de plus. Sans JS du tout, la liste reste ouvrable ? **Non** — un `dropdown` Bootstrap
   demande son JS ; c'est un écart par rapport à la 66 (qui marchait sans JS) et il est nommé,
   pas corrigé : c'est le prix de la forme choisie.
6. **Ce qui ne bouge pas, et un test le tient** : `?domain=4`, `?domain[]=4&domain[]=6`, l'union,
   la bi-domaine comptée une fois, une puce par domaine dont la croix ne retire que lui, la
   pagination qui rejoue `domain[0]=…`. `CardListPageTest` est **réécrit** pour la nouvelle forme
   (sept cases, deux cochées, six symboles, libellé du bouton), pas seulement rapiécé.
7. **Le deckbuilder n'est PAS touché** (`deck/build.html.twig`) : ses badges-bascules sont un
   autre écran, pilotés par son propre JS, et le retour de Raulnet porte sur `/cards`. Il hérite
   de l'ordre par T1, et c'est tout.

### Mesures de fin

`make test SUITE=core` avant/après (115 → N), `make test`, `make js` (239 → 239 − le test supprimé),
`make stan`, `make cs-check`, `make test-suites-check`, `make rules-check`. `make db` puis contrôle
à l'écran sur la stack du worktree (`/cards?domain[]=6&domain[]=5`) : l'ordre rendu, deux cases
cochées, le libellé du bouton, deux puces, le compteur `N of 1181`, page 2 qui garde les deux
domaines ; `?game=1&domain=4` → 213 cartes comme à la 66. Le diff de `git grep -nE
"#[0-9A-Fa-f]{3,8}" -- templates public/css` inchangé. Dossier : chiffres, la remontée au design
(§10.2 contredit, dater), et la ligne de `.agent/routing.md` § « Les vues collection » si elle
nomme encore « le groupe de badges-bascules de §10.2 » pour `/cards` — elle le fait (`:38-43`) :
remplacer par « la liste déroulante à cases (task-67) » en une phrase, au présent.

## Hors périmètre — nommé

- **Mettre à jour le libellé du bouton en direct** (les symboles cochés avant soumission). Un
  module de quinze lignes le ferait ; il est refusé ici pour tenir « zéro JS neuf » et parce que
  le formulaire se soumet par son bouton — la liste reste ouverte (`auto-close="outside"`), donc
  on voit ce qu'on coche. Ce qui le débloque : Raulnet le demandant à l'écran.
- **Le deckbuilder** (`deck/build.html.twig`) et son symbole `{{ domain.name|first }}` — un autre
  écran, un autre JS.
- **Un `game_id` sur `domain`** : `position` est écrite par l'import de Riftbound sur une table
  partagée. Le jour où un second jeu importe des domaines, deux ordres se disputeront la même
  colonne — c'est le ⚖️ que ce vocabulaire partagé porte depuis `DomainRepository:22`, pas celui de
  cette task.
- **Le design** : §10.2 doit être relu par la spécification ; ce dossier date le revirement, il
  ne réécrit pas `getdesign.md`, qui est un livrable resynchronisé (`.agent/frontend.md`).
