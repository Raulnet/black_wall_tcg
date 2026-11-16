# Recensement des formes du texte anglais One Piece

Ce document publie ce que le texte **anglais** des cartes imprime, famille par famille, avant qu'aucun dictionnaire du
compilateur ne soit écrit : c'est de lui que part la première version des dictionnaires (⚖️ E4-7 : aucun verbe n'y
entre sans une carte qui l'imprime). Il est produit par [la fiche E4/0.2](../../../../../docs/tasks/one-piece/E4-compilateur/0.2-le-recensement-des-formes-du-texte-anglais.md).

**Il se reproduit par une commande, et ses tables ne se corrigent pas à la main** :

```bash
make onepiece-ast-census ARGS="--format=markdown --limit=15 --output=var/onepiece-ast-census.md"
# la même chose, et ce que la commande sait faire de plus :
php bin/console onepiece:ast:census --format=markdown --limit=15        # ces tables
php bin/console onepiece:ast:census --family=verbs --limit=0            # une famille, toutes ses formes
php bin/console onepiece:ast:census --format=json --limit=0             # tout, en JSON
php bin/console onepiece:ast:census --card=OP01-003                     # ce qu'il lit dans une carte
```

La partie sous « Sortie de la commande » est la sortie de la première ligne, recopiée telle quelle. Elle lit la liste
anglaise **entière** depuis son cache (`var/onepiece/onepiece-cardlist-cache-en/`, 62 pages, rempli par
`onepiece:cards:fetch --fetch-en-all`), sans réseau ni base : une page absente du cache fait échouer la commande.

## Ce qu'il lit

**Une carte par numéro** ([ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) : le texte et le `[Trigger]` de l'impression
de base du numéro (le bloc dont l'identifiant est le numéro, `OP01-001` et non `OP01-001_p1`), sinon de sa première
impression dans l'ordre du sélecteur. Les 27 numéros dont les impressions n'impriment pas le même texte sont comptés
et listés en fin de document, l'impression retenue nommée : aucune n'est choisie en silence.

Chaque section est coupée en lignes ; chaque ligne en un **en-tête** (les crochets qui l'ouvrent) et un **corps**.
Dix-neuf familles lisent chaque ligne. Chacune **range** les formes qu'elle reconnaît, **refuse** ce qu'elle rencontre
sans le reconnaître (« Non rangé »), et marque les octets qu'elle a lus ; ce qu'aucune n'a marqué est le **résidu**,
famille à part. Une forme est le texte imprimé, **normalisé** : un entier devient `N`, un type entre accolades `{T}`,
un texte entre guillemets `"Q"`, un attribut `<A>`, un nom de carte entre crochets `[NAME]`, un chiffre cerclé
`DON(N)`, une couleur `COLOR`, les quatre signes moins imprimés `−`. Rien d'autre n'est replié — ni la casse, ni le
pluriel, ni l'ordre des mots : deux formes qui diffèrent là restent deux formes.

La **courbe de couverture** d'une famille dit, pour les N formes les plus fréquentes, la part des occurrences et la
part des **cartes** qu'elles couvrent ; une carte n'est couverte que si **toutes** ses occurrences de la famille sont
parmi ces N formes et qu'elle n'en a aucune non rangée. C'est la part des cartes qui dimensionne un dictionnaire.

## Ce qu'il ne voit pas

**C'est une lecture par motifs, pas une grammaire.** Chaque motif est écrit sur la classe qui le porte
(`Ast/Census/Reader/`) ; ce qu'ils manquent, mesuré quand on le sait :

- **Une note entre parenthèses n'est lue que par la famille des parenthèses** (2.8.4.1) : les autres familles lisent
  la ligne notes effacées. Une parenthèse à l'intérieur d'un nom (`[Mr.3(Galdino)]`) reste au nom.
- **Le sujet d'une phrase déclarative est le sélecteur qui l'ouvre.** Quand le motif du sélecteur s'arrête trop tôt
  (`Your Leader with the {Cross Guild} type or a type including "…"`, `Up to 1 of your Characters with no base
  effect`), le verbe est refusé avec son contexte : c'est l'essentiel des **260** verbes non rangés. Une dizaine
  d'occurrences déclaratives sont rangées à tort (`either`, `… without`, `… colors`, `… placed`, `… played` :
  9 occurrences sur 7 045).
- **` and ` n'ouvre une clause que devant un verbe déjà lu en tête de clause ailleurs** : une clause liée par `and`
  dont le verbe n'ouvre jamais de phrase ailleurs est lue comme une liste.
- **Une condition (`If …, ` / `When …, `) s'arrête à sa première virgule** : une condition qui contient une virgule
  est coupée trop tôt.
- **Les sélecteurs et les zones se recouvrent** : `your Life cards` est à la fois un sélecteur et le complément d'une
  zone (`to the top of your Life cards`) ; les deux familles le comptent. `your opponent's` seul (191 occurrences) est
  le possessif d'un joueur devant ce que la liste des catégories ne connaît pas (`turn`, `hand`, `next End Phase`).
  `N or less Life cards` (109) est le compte d'une condition, pas une sélection.
- **La quantité `N` d'un sélecteur ne dit pas si elle borne un choix** : `up to N` (4.8) et `N` sont deux formes, mais
  `Draw 2 cards` et `trash 1 card` tombent dans la même `N card(s)`.
- **Les familles `zones`, `modifiers`** et la lecture de `in any order` (rangée avec les zones) **ne sont pas dans la
  liste de la fiche** : elles sont là parce que le résidu en était fait. Les connecteurs n'ont **aucun témoin** de ce
  qu'ils manquent : un `and` que le motif ne voit pas n'est pas un connecteur qu'il sache distinguer d'un mot.
- **Ce que le résidu garde** : des participes (`K.O.'d by`, `removed`, `rested`), des comparaisons (`is equal to`,
  `less than the number of`), des phases (`next Refresh Phase`), les sujets que la liste des catégories ignore
  (`there is`, `the number of DON!! cards`). **94,7 %** des octets de mots sont rangés ; **1 461** numéros à texte sur
  2 674 n'ont aucun résidu.

## Ce que cela dit des dictionnaires

| famille | formes rangées | occurrences rangées | non rangées (occ.) | 10 premières : occ. · cartes | 20 premières : occ. · cartes |
|---|---|---|---|---|---|
| `headers` | 18 | 4 153 | 12 | 90,5 % · 85,2 % | 99,7 % · 99,5 % |
| `header_combinations` | 50 | 3 638 | 0 | 83,9 % · 78,5 % | 94,8 % · 92,7 % |
| `inline_brackets` | 218 | 873 | 15 | 47,2 % · 43,7 % | 57,7 % · 54,2 % |
| `types` | 73 | 1 133 | 1 | 42,9 % · 41,6 % | 66,9 % · 65,5 % |
| `type_forms` | 12 | 1 060 | 0 | 99,8 % · 99,8 % | 100 % · 100 % |
| `don_symbols` | 7 | 243 | 0 | 100 % · 100 % | 100 % · 100 % |
| `costs` | 170 | 964 | 2 | 61,4 % · 60,4 % | 71,1 % · 70,2 % |
| `verbs` | 80 | 7 045 | 260 | 66,6 % · 38,3 % | 89,8 % · 76,2 % |
| `selectors` | 577 | 8 392 | 13 | 47,6 % · 11 % | 62,4 % · 24 % |
| `selector_quantities` | 18 | 8 392 | 0 | 99,4 % · 98,1 % | 100 % · 100 % |
| `selector_owners` | 18 | 8 392 | 0 | 99,5 % · 98,8 % | 100 % · 100 % |
| `selector_categories` | 35 | 8 392 | 0 | 85,4 % · 62,1 % | 99,1 % · 97,1 % |
| `selector_filters` | 42 | 2 464 | 0 | 86 % · 79,9 % | 97,2 % · 95,9 % |
| `zones` | 62 | 3 382 | 25 | 76,7 % · 61,8 % | 92,4 % · 87 % |
| `durations` | 7 | 929 | 6 | 99,4 % · 99,3 % | 99,4 % · 99,3 % |
| `modifiers` | 5 | 901 | 0 | 100 % · 100 % | 100 % · 100 % |
| `connectors` | 19 | 5 489 | 0 | 94,7 % · 89,6 % | 100 % · 100 % |
| `parentheses` | 9 | 532 | 1 | 99,8 % · 99,8 % | 99,8 % · 99,8 % |

- **Les en-têtes sont presque fermés** : 18 crochets rangés, **deux que le dictionnaire ne connaît pas en anglais** —
  `[Rush: Character]` (8 cartes) et `[Unblockable]` (4 en en-tête, 11 dans le corps), les entrées `rush_character`
  (10.1.6) et `unblockable` (10.1.7) dont la forme anglaise est `null` dans `keywords.json`. Aucun
  `[End of Your Opponent's Turn]` n'est imprimé. Les 50 combinaisons se construisent de ces 18 crochets.
- **Les verbes sont peu nombreux** : 24 formes impératives couvrent 4 884 occurrences, et 20 formes en tout couvrent
  89,8 % des occurrences et 76,2 % des cartes. La longue traîne est déclarative (`… cannot attack`, `… will not`).
- **Un sélecteur entier ne se dictionnarise pas, ses parties si** : 577 formes entières (24 % des cartes à 20 formes),
  mais 18 quantités, 18 déterminants, 35 catégories et 42 filtres, chaque partie à plus de 95 % des cartes à 20
  formes. La grammaire du sélecteur est une composition, pas une liste.
- **Un coût entier non plus** (170 formes, 70 % des cartes à 20) : ce sont des clauses (`You may trash N card from your
  hand`), qui se lisent avec les verbes, sélecteurs et zones, plus `DON!! −N` et le chiffre cerclé.
- **Les noms et les types se résolvent contre le corpus, pas contre un dictionnaire** (⚖️ E4-6) : 206 noms entre
  crochets distincts et 73 types ; un seul type n'est porté par aucune carte (`{Sugar}`).
- **Les notes entre parenthèses sont neuf formes** (huit textes, l'un imprimé une fois sans son point), chacune la note d'un mot-clef ou du symbole cerclé ; le symbole
  n'a pas d'entrée au dictionnaire (44 notes), ni `[Rush: Character]` et `[Unblockable]` (18). Seul `card(s)` n'est la
  note de rien.

---

# Sortie de la commande

## Synthèse

|  |  |
|---|---|
| numéros de carte (liste anglaise) | 2969 |
| impressions lues | 5078 |
| blocs rapportés par la lecture de page | 1 (ST14-010_r1) |
| numéros avec un texte | 2629 |
| numéros avec un `[Trigger]` | 537 |
| numéros sans aucun texte | 295 |
| textes distincts | 2500 |
| numéros aux impressions divergentes | 27 |
| lignes lues (texte et `[Trigger]`) | 4108 |
| lignes à en-tête / sans en-tête | 3638 / 470 |
| lignes recollées après une parenthèse | 2 |
| longueur d'un texte (moyenne, médiane, max) | 173.6 · 173 · 375 |
| longueur d'un `[Trigger]` (moyenne, médiane, max) | 70.6 · 70 · 182 |
| octets de mots rangés par une famille | 367350 / 387857 (94.7 %) |
| numéros à texte sans aucun résidu | 1461 |

**Effets par carte** (lignes à en-tête du texte, `[Trigger]` à part) :

| lignes à en-tête dans le texte | numéros |
|---|---|
| 0 | 110 |
| 1 | 1937 |
| 2 | 582 |

## En-têtes entre crochets, un par un — `headers`

Rangées : **4153** occurrences, 2573 cartes, **18 formes**. Non rangées : **12** occurrences, 12 cartes, 2 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 62.1 % | 90.5 % | 99.7 % | 99.7 % | 99.7 % |
| part des cartes | 50.5 % | 85.2 % | 99.5 % | 99.5 % | 99.5 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `[On Play]` | 1008 | 1008 | mot-clef on_play (10.2.6, keyword) | EB01-002, EB01-012, EB01-015 |
| `[Trigger]` | 538 | 538 | mot-clef trigger (10.1.5, effect_keyword) | EB01-010, EB01-020, EB01-028 |
| `[Activate: Main]` | 398 | 398 | mot-clef activate_main (10.2.2, keyword) | EB01-007, EB01-011, EB01-013 |
| `[Once Per Turn]` | 335 | 327 | mot-clef once_per_turn (10.2.13, keyword) | EB01-007, EB01-008, EB01-034 |
| `[Main]` | 307 | 307 | mot-clef main (10.2.3, keyword) | EB01-020, EB01-039, EB01-051 |
| `[Blocker]` | 292 | 292 | mot-clef blocker (10.1.4, effect_keyword) | EB01-006, EB01-017, EB01-034 |
| `[When Attacking]` | 265 | 265 | mot-clef when_attacking (10.2.5, keyword) | EB01-001, EB01-003, EB01-004 |
| `[DON!! xN]` | 229 | 229 | mot-clef don_x (10.2.9, keyword) | EB01-001, EB01-006, EB01-014 |
| `[Counter]` | 217 | 217 | mot-clef counter (10.2.4, keyword) | EB01-009, EB01-010, EB01-019 |
| `[On K.O.]` | 182 | 182 | mot-clef on_ko (10.2.17, keyword) | EB01-036, EB02-036, EB02-048 |
| `[Your Turn]` | 114 | 114 | mot-clef your_turn (10.2.11, keyword) | EB01-014, EB01-058, EB02-005 |
| `[Opponent's Turn]` | 85 | 85 | mot-clef opponents_turn (10.2.12, keyword) | EB02-003, EB02-005, EB03-004 |
| `[On Your Opponent's Attack]` | 63 | 63 | mot-clef on_opponents_attack (10.2.16, keyword) | EB01-034, EB01-037, EB04-034 |
| `[End of Your Turn]` | 59 | 59 | mot-clef end_of_your_turn (10.2.7, keyword) | EB01-021, EB01-022, EB03-018 |
| `[Rush]` | 25 | 25 | mot-clef rush (10.1.1, effect_keyword) | EB01-003, EB01-036, EB03-062 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `[Rush: Character]` | 8 | 8 | ni mot-clef ni nom | EB04-011, OP16-089, OP17-003 |
| `[Unblockable]` | 4 | 4 | ni mot-clef ni nom | OP16-032, OP16-033, OP16-096 |

## En-têtes composés (la suite des crochets qui ouvre une ligne) — `header_combinations`

Rangées : **3638** occurrences, 2575 cartes, **50 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 63.1 % | 83.9 % | 94.8 % | 100 % | 100 % |
| part des cartes | 51.9 % | 78.5 % | 92.7 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `[On Play]` | 955 | 955 | 1 crochet(s) | EB01-002, EB01-015, EB01-023 |
| `[Trigger]` | 538 | 538 | 1 crochet(s) | EB01-010, EB01-020, EB01-028 |
| `[Main]` | 296 | 296 | 1 crochet(s) | EB01-020, EB01-039, EB01-051 |
| `[Blocker]` | 292 | 292 | 1 crochet(s) | EB01-006, EB01-017, EB01-034 |
| `[Activate: Main]` | 214 | 214 | 1 crochet(s) | EB01-011, EB01-013, EB01-016 |
| `[Counter]` | 206 | 206 | 1 crochet(s) | EB01-009, EB01-010, EB01-019 |
| `[Activate: Main] [Once Per Turn]` | 171 | 171 | 2 crochet(s) | EB01-007, EB01-040, EB02-006 |
| `[On K.O.]` | 160 | 160 | 1 crochet(s) | EB01-036, EB02-036, EB02-048 |
| `[When Attacking]` | 131 | 131 | 1 crochet(s) | EB01-003, EB01-004, EB01-061 |
| `[DON!! xN] [When Attacking]` | 91 | 91 | 2 crochet(s) | EB01-001, EB01-006, EB01-026 |
| `[DON!! xN]` | 67 | 67 | 1 crochet(s) | EB04-057, OP01-021, OP01-024 |
| `[End of Your Turn]` | 56 | 56 | 1 crochet(s) | EB01-021, EB01-022, EB03-018 |
| `[Opponent's Turn]` | 54 | 54 | 1 crochet(s) | EB02-005, EB03-004, EB03-018 |
| `[Once Per Turn]` | 46 | 46 | 1 crochet(s) | EB01-008, EB01-047, EB03-001 |
| `[Your Turn]` | 34 | 34 | 1 crochet(s) | EB02-005, EB04-017, OP01-068 |

## Crochets dans le corps d'une ligne (renvois à un mot-clef, noms de carte) — `inline_brackets`

Rangées : **873** occurrences, 708 cartes, **218 formes**. Non rangées : **15** occurrences, 15 cartes, 2 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 36.5 % | 47.2 % | 57.7 % | 73.6 % | 98.3 % |
| part des cartes | 33.9 % | 43.7 % | 54.2 % | 70.9 % | 97.9 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `[Blocker]` | 101 | 100 | mot-clef blocker (10.1.4, effect_keyword) | EB02-012, EB02-033, EB03-018 |
| `[Rush]` | 83 | 83 | mot-clef rush (10.1.1, effect_keyword) | EB01-045, EB02-006, EB02-052 |
| `[Main]` | 59 | 59 | mot-clef main (10.2.3, keyword) | EB01-020, EB01-051, EB02-008 |
| `[Trigger]` | 41 | 40 | mot-clef trigger (10.1.5, effect_keyword) | EB03-059, EB04-027, EB05-005 |
| `[Monkey.D.Luffy]` | 40 | 40 | nom de carte | EB03-059, OP05-100, OP07-033 |
| `[Double Attack]` | 24 | 24 | mot-clef double_attack (10.1.2, effect_keyword) | EB02-018, EB03-050, OP01-068 |
| `[Sanji]` | 20 | 16 | nom de carte | EB02-059, EB03-031, EB04-029 |
| `[Banish]` | 19 | 19 | mot-clef banish (10.1.3, effect_keyword) | OP02-095, OP03-059, OP04-108 |
| `[Portgas.D.Ace]` | 17 | 15 | nom de carte | EB02-006, OP03-016, OP03-020 |
| `[Shirahoshi]` | 15 | 14 | nom de carte | EB03-052, EB05-011, EB05-020 |
| `[Uta]` | 12 | 12 | nom de carte | EB03-003, OP01-005, OP06-011 |
| `[On Play]` | 12 | 11 | mot-clef on_play (10.2.6, keyword) | EB05-025, EB05-050, OP06-013 |
| `[Nami]` | 11 | 11 | nom de carte | EB02-017, EB03-060, EB05-030 |
| `[Buggy]` | 9 | 9 | nom de carte | EB02-018, OP02-058, OP09-045 |
| `[Trafalgar Law]` | 9 | 8 | nom de carte | EB03-062, EB04-038, OP09-030 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `[Unblockable]` | 11 | 11 | ni mot-clef ni nom | EB04-024, OP15-047, OP15-070 |
| `[Rush: Character]` | 4 | 4 | ni mot-clef ni nom | EB04-007, OP15-093, OP18-077 |

## Types entre accolades et textes entre guillemets — `types`

Rangées : **1133** occurrences, 948 cartes, **73 formes**. Non rangées : **1** occurrences, 1 cartes, 1 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 25.2 % | 42.9 % | 66.9 % | 95.9 % | 99.9 % |
| part des cartes | 24.2 % | 41.6 % | 65.5 % | 95.3 % | 99.9 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `{Straw Hat Crew}` | 83 | 78 | type du corpus | EB02-003, EB02-009, EB02-010 |
| `"Whitebeard Pirates"` | 58 | 52 | inclus dans un type du corpus | EB02-028, OP02-008, OP02-009 |
| `{Navy}` | 50 | 46 | type du corpus | EB02-044, EB03-041, EB04-003 |
| `{Revolutionary Army}` | 48 | 40 | type du corpus | EB02-002, EB03-042, EB04-045 |
| `{Land of Wano}` | 47 | 41 | type du corpus | EB01-001, EB01-002, EB01-013 |
| `{Dressrosa}` | 46 | 40 | type du corpus | EB01-042, EB03-048, OP04-039 |
| `{Supernovas}` | 43 | 39 | type du corpus | EB01-012, EB01-020, EB03-017 |
| `"Baroque Works"` | 38 | 34 | inclus dans un type du corpus | EB01-027, EB01-034, EB01-035 |
| `"CP"` | 37 | 30 | inclus dans un type du corpus | EB01-043, EB02-047, EB03-043 |
| `{Thriller Bark Pirates}` | 36 | 30 | type du corpus | EB03-045, EB03-049, EB05-049 |
| `{Fish-Man}` | 35 | 32 | type du corpus | EB02-011, EB02-055, EB03-015 |
| `{FILM}` | 32 | 30 | type du corpus | EB03-020, EB03-061, OP02-036 |
| `{Impel Down}` | 31 | 30 | type du corpus | EB01-021, EB01-028, EB01-036 |
| `{Big Mom Pirates}` | 30 | 28 | type du corpus | EB03-033, EB05-054, EB05-059 |
| `{Donquixote Pirates}` | 28 | 28 | type du corpus | EB01-019, EB03-005, EB05-040 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `{Sugar}` | 1 | 1 | type absent du corpus | OP18-071 |

## Formes d'un type (« {T} type », « a type including "Q" »…) — `type_forms`

Rangées : **1060** occurrences, 948 cartes, **12 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 97.5 % | 99.8 % | 100 % | 100 % | 100 % |
| part des cartes | 97.3 % | 99.8 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `{T} type` | 536 | 504 |  | EB01-001, EB01-009, EB01-013 |
| `has the {T} type` | 277 | 273 |  | EB01-012, EB01-020, EB01-028 |
| `a type including "Q"` | 111 | 102 |  | EB01-043, EB02-047, EB03-038 |
| `type includes "Q"` | 56 | 56 |  | EB01-027, EB01-034, EB01-035 |
| `{T} or {T} type` | 54 | 54 |  | EB03-012, EB03-015, EB03-024 |
| `has the {T} or {T} type` | 13 | 13 |  | EB01-002, EB02-011, EB02-055 |
| `the {T} type` | 5 | 5 |  | EB05-059, OP09-017, OP18-047 |
| `both the {T} and {T} types` | 3 | 3 |  | OP18-001, OP18-011, OP18-012 |
| `{T}, {T}, or {T} type` | 2 | 2 |  | OP05-076, OP11-117 |
| `both the {T} type` | 1 | 1 |  | EB05-005 |
| `card name includes "Q"` | 1 | 1 |  | OP16-015 |
| `{T}` | 1 | 1 |  | OP18-071 |

## Symboles de coût en DON!! (chiffres cerclés, « DON!! −N ») — `don_symbols`

Rangées : **243** occurrences, 234 cartes, **7 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 98.4 % | 100 % | 100 % | 100 % | 100 % |
| part des cartes | 98.3 % | 100 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `DON!! −N` | 196 | 189 | DON!! −N | EB01-031, EB01-033, EB01-034 |
| `➀` | 19 | 19 | chiffre cerclé U+2780 | OP01-041, OP01-060, OP02-035 |
| `➁` | 13 | 13 | chiffre cerclé U+2780 | OP01-002, OP03-066, OP04-001 |
| `①` | 6 | 6 | chiffre cerclé U+2460 | OP01-093, OP03-022, OP05-032 |
| `③` | 5 | 5 | chiffre cerclé U+2460 | OP01-042, OP02-030, OP03-021 |
| `②` | 3 | 3 | chiffre cerclé U+2460 | OP02-032, OP03-020, OP03-077 |
| `➃` | 1 | 1 | chiffre cerclé U+2780 | OP01-003 |

## Coûts (ce qui précède les deux points d'un effet) — `costs`

Rangées : **964** occurrences, 928 cartes, **170 formes**. Non rangées : **2** occurrences, 2 cartes, 2 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 49.9 % | 61.4 % | 71.1 % | 84.2 % | 99.8 % |
| part des cartes | 48.8 % | 60.4 % | 70.2 % | 83.7 % | 99.8 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `DON!! −N` | 173 | 168 | DON!! −N | EB01-031, EB01-033, EB01-034 |
| `You may trash N card from your hand` | 129 | 129 | optionnel | EB02-052, EB03-021, EB03-025 |
| `You may rest this Character` | 64 | 64 | optionnel | EB01-016, EB01-044, EB01-048 |
| `You may rest N of your DON!! cards` | 61 | 61 | optionnel | EB03-029, EB03-038, EB03-049 |
| `You may trash this Character` | 55 | 55 | optionnel | EB01-013, EB01-042, EB03-016 |
| `DON(N)` | 31 | 30 | symbole DON!! | OP01-002, OP01-003, OP01-042 |
| `You may add N card from the top or bottom of your Life cards to your hand` | 30 | 30 | optionnel | EB01-056, EB02-057, EB04-060 |
| `You may trash N cards from your hand` | 19 | 19 | optionnel | EB04-022, OP02-062, OP02-066 |
| `You may rest this Stage` | 17 | 17 | optionnel | EB02-009, EB02-041, OP02-070 |
| `You may add N card from the top of your Life cards to your hand` | 14 | 14 | optionnel | EB05-006, OP05-060, OP06-017 |
| `You may trash N {T} type card from your hand` | 14 | 14 | optionnel | EB03-041, EB04-032, OP01-059 |
| `You may trash N card with a [Trigger] from your hand` | 13 | 13 | optionnel | EB05-056, OP03-105, OP03-115 |
| `You may rest N of your cards` | 12 | 11 | optionnel | EB04-015, EB04-019, EB05-019 |
| `You may turn N card from the top of your Life cards face-up` | 11 | 11 | optionnel | EB01-040, EB03-053, EB03-056 |
| `You may place N cards from your trash at the bottom of your deck in any order` | 8 | 8 | optionnel | EB02-045, OP05-093, OP07-093 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `Place N of your opponent's Characters with a cost of N or less at the top or bottom of your opponent's Life cards face-up` | 1 | 1 |  | OP09-101 |
| `You can trash N {T} type card from your hand` | 1 | 1 |  | OP01-031 |

## Verbes qui ouvrent une clause — `verbs`

Rangées : **7045** occurrences, 2604 cartes, **80 formes**. Non rangées : **260** occurrences, 244 cartes, 83 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 39.3 % | 66.6 % | 89.8 % | 95.8 % | 96.4 % |
| part des cartes | 12.8 % | 38.3 % | 76.2 % | 89.2 % | 90.7 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `… gains` | 670 | 621 | déclaratif | EB01-001, EB01-003, EB01-014 |
| `trash` | 617 | 572 | impératif | EB01-008, EB01-013, EB01-027 |
| `add` | 608 | 561 | impératif | EB01-019, EB01-021, EB01-031 |
| `rest` | 525 | 471 | impératif | EB01-011, EB01-015, EB01-016 |
| `play` | 453 | 441 | impératif | EB01-009, EB01-013, EB01-020 |
| `draw` | 452 | 440 | impératif | EB01-011, EB01-013, EB01-022 |
| `… has` | 398 | 382 | condition | EB01-002, EB01-003, EB01-012 |
| `give` | 390 | 366 | impératif | EB01-002, EB01-004, EB01-006 |
| `place` | 384 | 366 | impératif | EB01-009, EB01-011, EB01-019 |
| `… have` | 371 | 361 | condition / déclaratif | EB01-001, EB01-022, EB01-024 |
| `K.O.` | 344 | 325 | impératif | EB01-010, EB01-016, EB01-037 |
| `reveal` | 266 | 266 | impératif | EB01-019, EB01-029, EB02-008 |
| `look at` | 257 | 256 | impératif | EB01-009, EB01-019, EB01-052 |
| `set … as active` | 238 | 223 | impératif | EB01-012, EB01-021, EB01-034 |
| `… is` | 177 | 173 | condition / déclaratif | EB01-047, EB01-057, EB02-023 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `Up to N of` | 34 | 34 |  | EB03-009, EB04-009, EB05-005 |
| `there is a Character` | 30 | 27 | condition | EB03-046, OP02-093, OP02-095 |
| `the number of DON!!` | 24 | 24 | condition | EB02-035, EB02-039, EB02-041 |
| `a DON!! card on` | 17 | 17 | condition | EB03-033, EB04-035, OP02-071 |
| `Under the rules of` | 10 | 10 |  | EB04-038, OP01-075, OP08-072 |
| `up to N of` | 9 | 9 |  | EB05-008, OP14-021, OP16-106 |
| `Also treat this card's` | 8 | 8 |  | EB02-016, EB02-024, OP01-121 |
| `the revealed card has` | 8 | 8 | condition | EB01-029, OP11-066, OP11-071 |
| `one of your Characters` | 6 | 6 | condition | EB05-010, EB05-061, OP16-014 |
| `the only Characters on` | 6 | 6 | condition | EB02-010, OP05-084, OP05-092 |
| `you and your opponent` | 5 | 4 | condition | OP04-116, OP05-058, OP09-114 |
| `All of your [NAME]` | 5 | 3 |  | OP15-070, OP15-071, ST30-001 |
| `Your Leader and all` | 4 | 4 |  | OP02-120, OP13-064, OP14-080 |
| `the number of your` | 4 | 4 | condition | OP10-098, OP10-114, OP13-102 |
| `N or more DON!!` | 3 | 3 | condition | EB02-035, OP09-061, P-077 |

## Sélecteurs, le groupe nominal entier — `selectors`

Rangées : **8392** occurrences, 2621 cartes, **577 formes**. Non rangées : **13** occurrences, 13 cartes, 10 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 33.4 % | 47.6 % | 62.4 % | 79.1 % | 99.8 % |
| part des cartes | 4 % | 11 % | 24 % | 48.6 % | 99.5 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `N card` | 778 | 664 |  | EB01-002, EB01-011, EB01-013 |
| `N cards` | 580 | 521 |  | EB01-009, EB01-019, EB01-022 |
| `this Character` | 568 | 532 |  | EB01-003, EB01-008, EB01-013 |
| `your Leader` | 507 | 484 |  | EB01-002, EB01-007, EB01-012 |
| `it` | 377 | 357 |  | EB01-019, EB01-021, EB01-034 |
| `up to N of your opponent's Characters with a cost of N or less` | 314 | 288 |  | EB01-015, EB01-037, EB01-039 |
| `up to N of your opponent's Characters` | 233 | 230 |  | EB01-004, EB01-006, EB01-042 |
| `the rest` | 231 | 231 |  | EB01-009, EB01-019, EB02-008 |
| `your Life cards` | 220 | 193 |  | EB01-040, EB01-050, EB01-056 |
| `your opponent's` | 191 | 183 |  | EB02-010, EB02-011, EB02-015 |
| `your opponent` | 187 | 160 |  | EB01-003, EB01-028, EB01-045 |
| `this card` | 165 | 164 |  | EB01-011, EB01-030, EB01-035 |
| `up to N DON!! card` | 152 | 144 |  | EB01-021, EB01-034, EB01-036 |
| `This Character` | 148 | 147 |  | EB01-014, EB02-003, EB02-005 |
| `Up to N of your Leader or Character cards` | 119 | 111 |  | EB01-019, EB02-059, EB03-020 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `up to N additional DON!! card and` | 4 | 4 |  | EB04-031, OP09-061, OP16-073 |
| `Up to N of your attribute Characters` | 1 | 1 |  | OP04-042 |
| `up to N additional DON!! cards and` | 1 | 1 |  | OP15-058 |
| `up to N each of [NAME], [NAME],` | 1 | 1 |  | ST13-006 |
| `up to N each of your opponent's` | 1 | 1 |  | OP07-075 |
| `up to N of each of your` | 1 | 1 |  | OP10-098 |
| `up to N of your attribute Characters` | 1 | 1 |  | OP06-026 |
| `up to N of your currently given` | 1 | 1 |  | EB02-009 |
| `up to N total of your currently` | 1 | 1 |  | OP07-001 |
| `up to N {T} type or` | 1 | 1 |  | ST12-003 |

## Sélecteurs — la quantité — `selector_quantities`

Rangées : **8392** occurrences, 2621 cartes, **18 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 90 % | 99.4 % | 100 % | 100 % | 100 % |
| part des cartes | 71.5 % | 98.1 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `—` | 3638 | 1936 |  | EB01-001, EB01-002, EB01-003 |
| `N` | 1543 | 1171 |  | EB01-002, EB01-004, EB01-008 |
| `up to N` | 1041 | 937 |  | EB01-002, EB01-007, EB01-009 |
| `up to N of` | 1032 | 884 |  | EB01-002, EB01-004, EB01-006 |
| `Up to N of` | 301 | 286 |  | EB01-019, EB01-044, EB02-002 |
| `N of` | 300 | 287 |  | EB01-002, EB01-007, EB01-011 |
| `N or more` | 200 | 195 |  | EB01-050, EB02-013, EB02-019 |
| `N or less` | 177 | 173 |  | EB01-003, EB01-022, EB01-024 |
| `all of` | 69 | 64 |  | EB01-024, EB01-052, EB03-037 |
| `All of` | 38 | 36 |  | EB01-001, EB03-041, EB04-010 |
| `all` | 19 | 17 |  | OP01-094, OP02-024, OP04-048 |
| `any number of` | 13 | 13 |  | OP01-075, OP03-001, OP06-014 |
| `each of` | 7 | 7 |  | EB04-011, OP04-004, OP07-075 |
| `up to a total of N of` | 5 | 5 |  | EB01-053, OP02-089, OP06-035 |
| `up to a total of N` | 4 | 4 |  | EB05-014, OP15-101, OP18-061 |

## Sélecteurs — le déterminant ou le propriétaire — `selector_owners`

Rangées : **8392** occurrences, 2621 cartes, **18 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 93.1 % | 99.5 % | 100 % | 100 % | 100 % |
| part des cartes | 81.1 % | 98.8 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `—` | 3419 | 1801 |  | EB01-002, EB01-003, EB01-004 |
| `your` | 2105 | 1448 |  | EB01-001, EB01-002, EB01-003 |
| `your opponent's` | 1089 | 935 |  | EB01-002, EB01-004, EB01-006 |
| `this` | 932 | 853 |  | EB01-001, EB01-003, EB01-008 |
| `the` | 266 | 261 |  | EB01-009, EB01-019, EB02-008 |
| `This` | 181 | 178 |  | EB01-014, EB01-061, EB02-003 |
| `a` | 172 | 165 |  | EB01-001, EB01-045, EB01-047 |
| `Your` | 117 | 112 |  | EB03-038, EB03-049, EB04-003 |
| `that` | 51 | 41 |  | EB03-020, OP01-029, OP01-038 |
| `an` | 22 | 22 |  | EB01-008, OP01-004, OP01-062 |
| `their` | 18 | 18 |  | EB01-028, OP05-096, OP05-099 |
| `the owner's` | 9 | 8 |  | OP03-123, OP06-103, OP06-107 |
| `its owner's` | 5 | 5 |  | OP15-003, OP15-010, OP15-012 |
| `Your opponent's` | 2 | 2 |  | OP09-081, PRB02-017 |
| `That` | 1 | 1 |  | OP10-099 |

## Sélecteurs — la catégorie — `selector_categories`

Rangées : **8392** occurrences, 2621 cartes, **35 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 63.3 % | 85.4 % | 99.1 % | 100 % | 100 % |
| part des cartes | 33.4 % | 62.1 % | 97.1 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `card` | 1404 | 1062 | qualifiée | EB01-002, EB01-011, EB01-013 |
| `Characters` | 1243 | 1068 | qualifiée | EB01-002, EB01-004, EB01-006 |
| `Character` | 1050 | 879 | qualifiée | EB01-001, EB01-003, EB01-008 |
| `cards` | 814 | 701 | qualifiée | EB01-009, EB01-019, EB01-022 |
| `Leader` | 800 | 721 | qualifiée | EB01-001, EB01-002, EB01-004 |
| `Life cards` | 451 | 343 | qualifiée | EB01-003, EB01-040, EB01-050 |
| `opponent` | 425 | 367 |  | EB01-003, EB01-028, EB01-045 |
| `it` | 377 | 357 |  | EB01-019, EB01-021, EB01-034 |
| `DON!! cards` | 314 | 293 | qualifiée | EB01-012, EB01-014, EB02-010 |
| `Character card` | 285 | 271 | qualifiée | EB01-009, EB01-013, EB01-019 |
| `DON!! card` | 266 | 249 | qualifiée | EB01-002, EB01-007, EB01-021 |
| `rest` | 231 | 231 |  | EB01-009, EB01-019, EB02-008 |
| `Leader or Character cards` | 224 | 201 | qualifiée | EB01-002, EB01-019, EB01-028 |
| `[NAME]` | 131 | 118 | qualifiée | EB01-060, EB02-012, EB02-013 |
| `effect` | 112 | 106 | qualifiée | EB01-008, EB01-057, EB02-023 |

## Sélecteurs — les filtres — `selector_filters`

Rangées : **2464** occurrences, 1618 cartes, **42 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 69.1 % | 86 % | 97.2 % | 100 % | 100 % |
| part des cartes | 59.6 % | 79.9 % | 95.9 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `with a cost of N or less` | 708 | 636 |  | EB01-009, EB01-013, EB01-015 |
| `{T} type` | 513 | 482 | adjectif | EB01-001, EB01-009, EB01-013 |
| `rested` | 231 | 218 | adjectif | EB01-002, EB01-007, EB01-014 |
| `with N power or less` | 129 | 121 |  | EB02-007, EB02-022, EB02-027 |
| `other than [NAME]` | 121 | 121 |  | EB01-013, EB01-033, EB01-042 |
| `with a type including "Q"` | 98 | 89 |  | EB01-043, EB02-047, EB03-043 |
| `with a cost of N` | 86 | 82 |  | EB01-033, EB01-040, EB01-045 |
| `with a cost of N or more` | 82 | 78 |  | EB01-001, EB01-021, EB02-008 |
| `COLOR` | 78 | 77 | adjectif | EB02-044, EB02-059, EB04-015 |
| `[NAME]` | 73 | 70 | adjectif | EB01-044, EB03-029, EB03-032 |
| `{T} or {T} type` | 52 | 52 | adjectif | EB03-015, EB03-024, EB03-029 |
| `with N base power or less` | 45 | 42 |  | EB01-010, EB03-021, EB04-033 |
| `with a base cost of N or less` | 36 | 35 |  | EB03-021, EB03-036, EB03-056 |
| `active` | 32 | 32 | adjectif | EB01-004, EB01-028, EB02-061 |
| `with N power or more` | 26 | 26 |  | EB02-022, EB04-007, OP03-012 |

## Zones (« from your hand », « at the bottom of the owner's deck »…) — `zones`

Rangées : **3382** occurrences, 1655 cartes, **62 formes**. Non rangées : **25** occurrences, 21 cartes, 13 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 57.6 % | 76.7 % | 92.4 % | 98.9 % | 99.3 % |
| part des cartes | 37.9 % | 61.8 % | 87 % | 98.1 % | 98.7 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `from your hand` | 709 | 669 |  | EB01-002, EB01-008, EB01-013 |
| `from the top of your deck` | 390 | 385 |  | EB01-009, EB01-019, EB01-029 |
| `to your hand` | 341 | 340 |  | EB01-019, EB01-031, EB01-056 |
| `in any order` | 278 | 278 | ordre | EB01-009, EB01-019, EB01-030 |
| `at the bottom of your deck` | 246 | 243 |  | EB01-009, EB01-011, EB01-019 |
| `from your DON!! deck` | 165 | 156 |  | EB01-021, EB01-034, EB01-036 |
| `from your trash` | 152 | 143 |  | EB01-031, EB01-043, EB02-039 |
| `to the owner's hand` | 124 | 112 |  | EB01-020, EB01-021, EB01-026 |
| `on your field` | 119 | 116 |  | EB02-010, EB02-013, EB02-032 |
| `to the top of your Life cards` | 88 | 87 |  | EB01-050, EB01-057, EB02-052 |
| `from the top of your Life cards` | 81 | 80 |  | EB01-040, EB01-059, EB01-060 |
| `in your hand` | 81 | 80 |  | EB01-022, EB01-024, EB01-026 |
| `at the bottom of the owner's deck` | 79 | 71 |  | EB02-027, EB03-021, EB03-022 |
| `from the field` | 65 | 65 |  | EB04-044, EB04-057, EB05-061 |
| `in your trash` | 53 | 50 |  | EB01-027, EB01-050, EB03-031 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `shuffle your deck.` | 7 | 7 |  | OP01-069, OP01-098, OP02-030 |
| `your opponent's Life, you may trash` | 6 | 6 |  | OP03-040, OP03-041, OP03-043 |
| `shuffle your deck. Then, draw cards` | 2 | 2 |  | OP04-048, P-002 |
| `When your deck is reduced to` | 1 | 1 |  | OP03-040 |
| `from your Life, this Character gains` | 1 | 1 |  | OP05-107 |
| `if your deck has N cards,` | 1 | 1 |  | OP15-022 |
| `leave the field, you may trash` | 1 | 1 |  | OP05-100 |
| `of their deck.` | 1 | 1 |  | OP04-043 |
| `reveals their hand. Then, your opponent` | 1 | 1 |  | OP07-090 |
| `shuffles their deck. Then, your opponent` | 1 | 1 |  | OP06-047 |
| `when your deck has N cards.` | 1 | 1 |  | OP15-022 |
| `when your deck is reduced to` | 1 | 1 |  | P-117 |
| `which your deck becomes N cards.` | 1 | 1 |  | OP15-022 |

## Durées — `durations`

Rangées : **929** occurrences, 808 cartes, **7 formes**. Non rangées : **6** occurrences, 6 cartes, 5 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 98.9 % | 99.4 % | 99.4 % | 99.4 % | 99.4 % |
| part des cartes | 98.8 % | 99.3 % | 99.3 % | 99.3 % | 99.3 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `during this turn` | 568 | 519 |  | EB01-002, EB01-003, EB01-004 |
| `during this battle` | 239 | 231 |  | EB01-019, EB01-028, EB02-059 |
| `until the end of your opponent's next End Phase` | 58 | 55 |  | EB03-017, EB03-037, EB04-004 |
| `until the end of your opponent's next turn` | 42 | 42 |  | EB02-010, EB02-011, EB02-041 |
| `until the start of your next turn` | 18 | 18 |  | EB01-001, OP02-004, OP02-120 |
| `until the end of your next turn` | 3 | 3 |  | OP07-018, OP07-099, ST10-016 |
| `during your opponent's turn` | 1 | 1 |  | OP15-092 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `Life cards until you have N` | 2 | 2 |  | EB01-059, EB01-060 |
| `DON!! deck until you have the` | 1 | 1 |  | OP08-074 |
| `card placed during your DON!! Phase` | 1 | 1 |  | OP13-003 |
| `your hand until you have N` | 1 | 1 |  | OP14-054 |
| `your hands until you each have` | 1 | 1 |  | OP05-058 |

## Modificateurs signés (« +N power », « −N cost ») — `modifiers`

Rangées : **901** occurrences, 797 cartes, **5 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 100 % | 100 % | 100 % | 100 % | 100 % |
| part des cartes | 100 % | 100 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `+N power` | 565 | 529 |  | EB01-001, EB01-003, EB01-014 |
| `−N power` | 185 | 176 |  | EB01-002, EB01-004, EB01-006 |
| `−N cost` | 87 | 86 |  | EB01-042, EB01-046, EB01-048 |
| `+N cost` | 59 | 59 |  | EB02-041, EB03-042, EB04-046 |
| `+N` | 5 | 5 |  | EB01-001, OP16-118, OP17-063 |

## Connecteurs et structures — `connectors`

Rangées : **5489** occurrences, 2235 cartes, **19 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 75.6 % | 94.7 % | 100 % | 100 % | 100 % |
| part des cartes | 58.5 % | 89.6 % | 100 % | 100 % | 100 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `If` | 1095 | 1015 | condition | EB01-001, EB01-002, EB01-003 |
| `: (coût)` | 966 | 930 | coût | EB01-002, EB01-004, EB01-011 |
| `You may` | 761 | 738 | option | EB01-002, EB01-004, EB01-011 |
| `and (clause)` | 706 | 638 | clause | EB01-009, EB01-011, EB01-019 |
| `Then,` | 622 | 618 | phrase | EB01-009, EB01-013, EB01-019 |
| `or (liste)` | 368 | 332 | coordination | EB01-002, EB01-007, EB01-029 |
| `and (liste)` | 279 | 259 | coordination | EB01-012, EB01-030, EB01-059 |
| `cannot` | 156 | 153 | interdiction | EB02-011, EB03-017, EB03-018 |
| `you may` | 139 | 136 | option | EB01-008, EB02-030, EB03-001 |
| `if` | 106 | 106 | condition | EB02-056, EB02-059, EB03-020 |
| `When` | 92 | 90 | déclencheur | EB01-047, EB01-057, EB02-023 |
| `instead` | 87 | 87 | remplacement | EB01-008, EB02-030, EB03-001 |
| `•` | 55 | 26 | choix | EB01-052, EB02-045, EB02-051 |
| `when` | 17 | 16 | déclencheur | OP01-004, OP07-038, OP09-001 |
| `, then` | 15 | 15 | clause | EB05-002, EB05-035, OP01-069 |

## Parenthèses — `parentheses`

Rangées : **532** occurrences, 509 cartes, **9 formes**. Non rangées : **1** occurrences, 1 cartes, 1 formes.

| N premières formes | 5 | 10 | 20 | 50 | toutes |
|---|---|---|---|---|---|
| part des occurrences | 92.3 % | 99.8 % | 99.8 % | 99.8 % | 99.8 % |
| part des cartes | 92 % | 99.8 % | 99.8 % | 99.8 % | 99.8 % |

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `(After your opponent declares an attack, you may rest this card to make it the new target of the attack.)` | 245 | 245 | note du mot-clef blocker / note du mot-clef blocker (à distance) | EB01-006, EB01-017, EB01-034 |
| `(You may return the specified number of DON!! cards from your field to your DON!! deck.)` | 112 | 112 | note du mot-clef don_minus_x | EB01-031, EB01-033, EB01-034 |
| `(This card can attack on the turn in which it is played.)` | 66 | 66 | note du mot-clef rush / note du mot-clef rush (à distance) | EB01-003, EB01-036, EB01-045 |
| `(You may rest the specified number of DON!! cards in your cost area.)` | 44 | 43 | note d'un symbole de DON!! (hors dictionnaire) | OP01-002, OP01-003, OP01-042 |
| `(This card deals N damage.)` | 25 | 25 | note du mot-clef double_attack / note du mot-clef double_attack (à distance) | EB03-050, EB04-023, OP01-068 |
| `(When this card deals damage, the target card is trashed without activating its Trigger.)` | 21 | 21 | note du mot-clef banish / note du mot-clef banish (à distance) | OP01-067, OP01-121, OP02-095 |
| `(This card cannot be blocked.)` | 11 | 11 | note d'un crochet hors dictionnaire [Unblockable] (à distance) / note d'un crochet hors dictionnaire [Unblockable] | EB04-024, OP15-047, OP15-070 |
| `(This card can attack Characters on the turn in which it is played.)` | 7 | 7 | note d'un crochet hors dictionnaire [Rush: Character] | EB04-011, OP16-089, OP17-027 |
| `(You may rest the specified number of DON!! cards in your cost area)` | 1 | 1 | note d'un symbole de DON!! (hors dictionnaire) | OP01-041 |

**Non rangé** :

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `(s)` | 1 | 1 | ne suit aucun mot-clef | OP02-051 |

## Résidu : ce qu'aucune famille n'a rangé — `residue`

Rangées : **2023** occurrences, 1213 cartes, **403 formes**. Non rangées : **0** occurrences, 0 cartes, 0 formes.

| forme | occ. | cartes | lue comme | exemples |
|---|---|---|---|---|
| `to` | 110 | 106 |  | EB01-002, EB01-007, EB02-003 |
| `effect` | 87 | 87 |  | EB01-020, EB01-051, EB02-008 |
| `rested` | 72 | 70 |  | EB01-042, EB01-043, EB02-011 |
| `by` | 70 | 70 |  | EB02-023, EB03-033, EB04-057 |
| `removed` | 54 | 54 |  | EB04-057, OP02-027, OP07-029 |
| `face-up` | 51 | 50 |  | EB01-040, EB01-053, EB02-057 |
| `gains` | 46 | 46 |  | EB03-001, EB03-018, EB04-009 |
| `more` | 40 | 38 |  | EB01-029, EB03-004, EB03-046 |
| `trash` | 38 | 34 |  | EB01-002, EB01-033, EB01-060 |
| `less` | 33 | 33 |  | EB02-059, EB03-012, EB03-061 |
| `K.O.'d` | 31 | 31 |  | EB01-047, EB03-001, EB04-030 |
| `there is` | 31 | 28 |  | EB03-046, OP02-093, OP02-095 |
| `is equal to` | 30 | 30 |  | EB02-035, EB02-037, EB02-039 |
| `the number of DON!! cards` | 29 | 29 |  | EB02-035, EB02-037, EB02-039 |
| `next Refresh Phase` | 28 | 28 |  | EB02-015, EB05-018, OP04-031 |

## Numéros aux impressions divergentes

| numéro | retenue | impressions | texte (90 premiers caractères) |
|---|---|---|---|
| OP05-091 | OP05-091 | OP05-091_r1, OP05-091_p4, OP05-091, OP05-091_p1, OP05-091_p3 | [Blocker] ⏎ [On Play] Add up to 1 black Character card with a cost of 3 to 7 other than [R |
| OP05-091 | OP05-091 | OP05-091_p2 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP06-118 | OP06-118 | OP06-118_r2, OP06-118_p4 | [When Attacking] [Once Per Turn] You may rest 1 of your DON!! cards: Set this Character as |
| OP06-118 | OP06-118 | OP06-118_r1, OP06-118, OP06-118_p1, OP06-118_p2 | [When Attacking] [Once Per Turn] ➀ (You may rest the specified number of DON!! cards in yo |
| OP07-040 | OP07-040 | OP07-040_p2, OP07-040_p3, OP07-040_r1 | [On Play] You may rest 1 of your DON!! cards: Return up to 1 Character with a cost of 2 or |
| OP07-040 | OP07-040 | OP07-040, OP07-040_p1, OP07-040_p4 | [On Play] ① (You may rest the specified number of DON!! cards in your cost area.): Return  |
| ST02-007 | ST02-007 | ST02-007_p3, ST02-007_r1 | [Activate: Main] You may rest 1 of your DON!! cards and this Character: Look at 5 cards fr |
| ST02-007 | ST02-007 | ST02-007_p2, ST02-007, ST02-007_p1 | [Activate: Main] ➀ (You may rest the specified number of DON!! cards in your cost area.) Y |
| EB01-006 | EB01-006 | EB01-006_r1, EB01-006_p3 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| EB01-006 | EB01-006 | EB01-006, EB01-006_p1, EB01-006_p2 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP01-024 | OP01-024 | OP01-024_p3, OP01-024_r1 | [DON!! x2] This Character cannot be K.O.'d in battle by <Strike> attribute Characters. ⏎ [ |
| OP01-024 | OP01-024 | OP01-024, OP01-024_p1 | [DON!! x2] This Character cannot be K.O.'d in battle by ＜Strike＞ attribute Characters. ⏎ [ |
| OP01-041 | OP01-041 | OP01-041_p3, OP01-041_p4, OP01-041_p5, OP01-041_r1 | [Activate: Main] ➀ (You may rest the specified number of DON!! cards in your cost area.) Y |
| OP01-041 | OP01-041 | OP01-041, OP01-041_p1 | [Activate: Main] ➀ (You may rest the specified number of DON!! cards in your cost area) Yo |
| OP01-047 | OP01-047 | OP01-047_p4, OP01-047_r1, OP01-047_p2 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP01-047 | OP01-047 | OP01-047, OP01-047_p1 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP05-074 | OP05-074 | OP05-074_p5, OP05-074_r1, OP05-074_r2, OP05-074_p3 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP05-074 | OP05-074 | OP05-074, OP05-074_p1, OP05-074_p2 | [Blocker] ⏎ [Your Turn] [Once Per Turn] When a DON!! card on your field is returned to you |
| OP05-119 | OP05-119 | OP05-119_p4, OP05-119_r1, OP05-119_r2 | [On Play] DON!! −10: Place all of your Characters except this Character at the bottom of y |
| OP05-119 | OP05-119 | OP05-119_p7, OP05-119_p8, OP05-119_p6 | [On Play] DON!! −10: Place all of your Characters except this Character at the bottom of y |
| OP05-119 | OP05-119 | OP05-119, OP05-119_p1, OP05-119_p2 | [On Play] DON!! −10: Place all of your Characters except this Character at the bottom of y |
| ST10-010 | ST10-010 | ST10-010_p4, ST10-010_r1, ST10-010, ST10-010_p1 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| ST10-010 | ST10-010 | ST10-010_p2 | [Blocker] (After your opponent declares an attack, you may rest this card to make it the n |
| OP06-080 | OP06-080 | OP06-080_p2 | [DON!! x1] [When Attacking] You may rest 2 of your DON!! cards and trash 1 card from your  |
| OP06-080 | OP06-080 | OP06-080, OP06-080_p1 | [DON!! x1] [When Attacking] ➁ (You may rest the specified number of DON!! cards in your co |
| OP07-019 | OP07-019 | OP07-019_p2, OP07-019_p3 | [On Your Opponent's Attack] [Once Per Turn] You may rest 1 of your DON!! cards: Rest up to |
| OP07-019 | OP07-019 | OP07-019, OP07-019_p1 | [On Your Opponent's Attack] [Once Per Turn] ➀ (You may rest the specified number of DON!!  |
| OP07-059 | OP07-059 | OP07-059_p2 | [When Attacking] DON!! −3 (You may return the specified number of DON!! cards from your fi |
| OP07-059 | OP07-059 | OP07-059, OP07-059_p1 | [When Attacking] DON!! −3 (You may return the specified number of DON!! cards from your fi |
| OP07-097 | OP07-097 | OP07-097_p2 | This Leader cannot attack. ⏎ [Activate: Main] [Once Per Turn] You may rest 1 of your DON!! |
| OP07-097 | OP07-097 | OP07-097, OP07-097_p1 | This Leader cannot attack. ⏎ [Activate: Main] [Once Per Turn] ① (You may rest the specifie |
| EB01-003 | EB01-003 | EB01-003, EB01-003_p1 | [Rush] (This card can attack on the turn in which it is played.)[When Attacking] If your o |
| EB01-003 | EB01-003 | EB01-003_p5, EB01-003_p2, EB01-003_p3, EB01-003_p4 | [Rush] (This card can attack on the turn in which it is played.) ⏎ [When Attacking] If you |
| ST32-002 | ST32-002 | ST32-002_p1 | [On Play] Draw 1 card, and up to 1 of your opponent's Characters with a base cost of 6 or  |
| ST32-002 | ST32-002 | ST32-002 | [On Play] Draw 1 card and up to 1 of your opponent's Characters with a base cost of 6 or l |
| OP10-065 | OP10-065 | OP10-065_p1 | [Activate: Main] Rest 1 of your DON!! cards and you may rest this Character: Look at 5 car |
| OP10-065 | OP10-065 | OP10-065 | [Activate: Main] You may rest 1 of your DON!! cards and this Character: Look at 5 cards fr |
| OP12-027 | OP12-027 | OP12-027 | If your <Slash> attribute Character with a cost of 5 or less other than this Character wou |
| OP12-027 | OP12-027 | OP12-027_r1 | If your  attribute Character with a cost of 5 or less other than this Character would be K |
| OP12-028 | OP12-028 | OP12-028 | [Activate: Main] You may rest 1 of your DON!! cards and this Character: If your Leader is  |
| OP12-028 | OP12-028 | OP12-028_r1, OP12-028_p1, OP12-028_p2 | [Activate: Main] You may rest 1 of your DON!! cards and this Character: If your Leader is  |
| OP12-034 | OP12-034 | OP12-034, OP12-034_p1 | [On Play] If your Leader has the <Slash> attribute, look at 5 cards from the top of your d |
| OP12-034 | OP12-034 | OP12-034_p2 | [On Play] If your Leader has the  attribute, look at 5 cards from the top of your deck; re |
| OP09-089 | OP09-089 | OP09-089, OP09-089_p1, OP09-089_p2, OP09-089_p3 | [Activate: Main] You may trash 1 card from your hand and trash this Character: If your Lea |
| OP09-089 | OP09-089 | OP09-089_r1 | [Activate: Main] You may trash 1 card from your hand and trash this Character: If your Lea |
| OP01-013 | OP01-013 | OP01-013, OP01-013_p1, OP01-013_p4 | [Activate: Main] [Once Per Turn] You may add 1 card from your Life area to your hand: This |
| OP01-013 | OP01-013 | OP01-013_p2, OP01-013_p3 | [Activate: Main] [Once Per Turn] You may add 1 card from the top of your Life cards to you |
| OP01-022 | OP01-022 | OP01-022 | [DON!! x1] [When Attacking] Give up to 2 of your opponent's Characters −2000 power during  |
| OP01-022 | OP01-022 | OP01-022_p1 | [DON!! x1] [When Attacking] Give up to 2 of your opponent's Characters －2000 power during  |
| ST07-008 | ST07-008 | ST07-008 | [On Play] Look at up to 1 card from the top of your or your opponent's Life cards, and pla |
| ST07-008 | ST07-008 | ST07-008_p1 | [On Play] Look at up to 1 card from the top of yours or your opponent's Life cards, and pl |
| P-017 | P-017 | P-017 | [On Play] Give up to 1 of your opponent's Characters −2000 power during this turn. |
| P-017 | P-017 | P-017_p1 | [On Play] Give up to 1 of your opponent's Characters －2000 power during this turn. |
| P-052 | P-052 | P-052 | [DON!! x1] This Character cannot be K.O.'d in battle by <Slash> attribute cards. |
| P-052 | P-052 | P-052_p1 | [DON!! x1] This Character cannot be K.O.'d in battle by  attribute cards. |

## Échantillon à graine fixe (`one-piece-E4-0.2`)

- **OP16-048** — [On Play] If your Leader has the {Impel Down} type, draw 1 card and play up to 1 [Prisoner of Impel Down] card from your hand. ⏎ [Once Per Turn] This effect can be activated when your opponent attacks. Up to 1 of your [Prisoner of Impel Down] cards gains [Blocker] during this turn.
  - non rangé : `activated` · `attacks`
- **OP06-095** — [Main]/[Counter] Your Leader gains +1000 power during this turn. Then, you may K.O. any number of your {Thriller Bark Pirates} type Characters with a cost of 2 or less. Your Leader gains an additional +1000 power during this turn for every Character K.O.'d. ⏎ [Trigger] Draw 2 cards and trash 1 card from your hand.
  - non rangé : `an additional` · `for every Character K.O.'d`
- **OP03-015** — [Blocker] (After your opponent declares an attack, you may rest this card to make it the new target of the attack.) ⏎ [Opponent's Turn] When this Character is K.O.'d, give up to 1 of your opponent's Leader or Character cards −2000 power during this turn.
  - non rangé : `K.O.'d`
- **OP04-026** — [When Attacking] ➀ (You may rest the specified number of DON!! cards in your cost area.): If your Leader has the {Donquixote Pirates} type, rest up to 1 of your opponent's Characters with a cost of 4 or less. Then, set up to 1 of your DON!! cards as active at the end of this turn.
  - non rangé : `at the end of this turn`
- **ST30-001** — If you have a Character with 7000 base power or more, give this Leader −2000 power. ⏎ [Opponent's Turn] All of your [Portgas.D.Ace] and [Monkey.D.Luffy] cards gain +3000 power.
  - non rangé : `cards gain`
- **OP12-107** — If you have 2 or less Life cards, this Character gains [Rush]. ⏎ (This card can attack on the turn in which it is played.) ⏎ [Opponent's Turn] [On K.O.] Add up to 1 card from the top of your deck to the top of your Life cards.
  - non rangé : *rien*
- **EB02-024** — Also treat this card's name as [Usopp] according to the rules. ⏎ [On Play] Draw 2 cards and place 2 cards from your hand at the bottom of your deck in any order. Then, return up to 1 Character with a cost of 1 or less to the owner's hand.
  - non rangé : `Also treat` · `name as` · `according to the rules`
- **EB05-017** — [On Your Opponent's Attack] You may rest 1 of your DON!! cards and trash this Character: Your {Fish-Man} or {Merfolk} type Leader gains +4000 power during this battle.
  - non rangé : *rien*
- **OP08-014** — [DON!! x1] [When Attacking] Give up to 1 of your opponent's Characters −2000 power during this turn. Then, this Character gains +2000 power until the end of your opponent's next turn.
  - non rangé : *rien*
- **OP01-041** — [Activate: Main] ➀ (You may rest the specified number of DON!! cards in your cost area) You may rest this Character: Look at 5 cards from the top of your deck; reveal up to 1 {Land of Wano} type card and add it to your hand. Then, place the rest at the bottom of your deck in any order.
  - non rangé : `rest`
- **ST11-004** — [Main] If your Leader is [Uta], look at 3 cards from the top of your deck; reveal up to 1 {FILM} type card other than [New Genesis] and add it to your hand. Then, place the rest at the bottom of your deck in any order and set up to 1 of your DON!! cards as active.
  - non rangé : *rien*
- **OP06-072** — If your Leader has the {GERMA 66} type and the number of DON!! cards on your field is at least 2 less than the number on your opponent's field, this Character gains [Blocker]. ⏎ (After your opponent declares an attack, you may rest this card to make it the new target of the attack.)
  - non rangé : `the number of DON!! cards` · `is at least 2 less than the number`
- **OP12-007** — [On Play] Up to 1 of your Characters with a type including "Roger Pirates" other than [Shanks] gains [Rush] during this turn. ⏎ (This card can attack on the turn in which it is played.)
  - non rangé : *rien*
- **OP15-034** — [Your Turn] [On Play] Up to 1 of your [Brook] cards gains +2000 power during this turn.
  - non rangé : *rien*
- **OP17-087** — If there is a Character with a cost of 12 or more, this Character gains +3000 power. ⏎ [On Play] If there is a Character with a cost of 12 or more, give up to 1 of your opponent's Characters −3000 power during this turn.
  - non rangé : `there is` · `there is`
- **OP08-114** — [DON!! x1] If you have less Life cards than your opponent, this Character cannot be K.O.'d in battle by <Slash> attribute cards and gains +2000 power. ⏎ [Trigger] You may trash 1 card from your hand: If you have 2 or less Life cards, play this card.
  - non rangé : `less Life cards than` · `K.O.'d in battle by <Slash> attribute cards` · `gains`
- **OP10-053** — If you have a {The Tontattas} type Character other than [Bian], this Character gains [Blocker].
  - non rangé : *rien*
- **OP17-060** — [On Play] If your Leader has the {Animal Kingdom Pirates} type, add up to 1 DON!! card as active from your DON!! deck. Then, K.O. up to 1 of your opponent's Characters with 3000 power or less.
  - non rangé : `as active`
- **OP03-115** — [On Play] You may trash 1 card with a [Trigger] from your hand: K.O. up to 1 of your opponent's Characters with a cost of 1 or less.
  - non rangé : *rien*
- **EB01-058** — [DON!! x1] [Your Turn] If you have 2 or less Life cards, this Character gains +2000 power.
  - non rangé : *rien*
