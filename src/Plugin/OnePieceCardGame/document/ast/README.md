# Le compilateur du texte One Piece — le pipeline, et comment lui demander son état

Ce document est le **point d'entrée** de tout travail sur le compilateur du texte de carte One Piece
(`src/Plugin/OnePieceCardGame/Ast/`). Il ne porte **aucun compte** : un nombre de cartes, de nœuds non résolus, de
fragments ou un pourcentage est une mesure, il se demande à une commande ci-dessous et se publie dans la fiche de la
task qui l'a produit (`docs/tasks/one-piece/E4-compilateur/`, section `## Mesures`). Ce qu'il porte : l'ordre des
étages, ce que chaque commande produit et où, ce que chaque rapport voit et **ne voit pas**, et la discipline de
débogage.

Le compilateur lit le texte **anglais** de chaque carte, une fois **par numéro**
([ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) ;
il est hors ligne, déterministe, sans base ni réseau, et n'importe aucune classe d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

## Le pipeline, dans l'ordre

<a id="pipeline"></a>

| étage | ce qu'il fait | document |
|---|---|---|
| **corpus suivi** | `Cards/cards.normalized.json` porte la face anglaise de chaque numéro (clef `english` : nom, types, texte, `[Trigger]`), écrite par `onepiece:cards:fetch` depuis le cache de la liste anglaise ; le compilateur lit ce fichier, jamais la base | [ADR 0208](../../../../../docs/adr/0208-le-corpus-one-piece-porte-la-face-anglaise-de-chaque-carte.md) |
| **lexique** | les formes imprimées de chaque entrée des dictionnaires fermés (`Resources/Dictionary/`), pour une langue ; aucun parseur n'écrit un mot d'une langue | [`lexicon.md`](lexicon.md) |
| **lexeur** | une section (`text`, `[Trigger]`) devient une suite de jetons | [`lexer.md`](lexer.md) |
| **segmenteur** | les jetons deviennent des effets, chacun découpé en en-têtes, fenêtre, condition, coût, clauses, notes — sans les comprendre | [`segmenter.md`](segmenter.md) |
| **sélecteurs** | un groupe nominal devient un nœud `Selector` | [`selector.md`](selector.md) |
| **coûts** | ce qui précède les deux points devient un nœud `Cost` | [`cost.md`](cost.md) |
| **instructions** | une clause devient un ou plusieurs nœuds `Instruction`, avec sa `Condition` | [`instruction.md`](instruction.md) |
| **assembleur** | compose les étages : catégorie de chaque effet, place de la condition d'en-tête, références de nom et de type résolues contre le corpus, anaphores, diagnostics | [`assembler.md`](assembler.md) |
| **validateur** | l'artefact contre `Resources/Schema/CardAst.schema.json` et ses contrôles nommés ; un artefact refusé n'est pas écrit | [`schema.md`](schema.md) |
| **artefacts** | un fichier par numéro sous `Resources/Knowledge/CardAst/`, **ignoré par git**, et le journal `_run.json` | [fiche 4.1](../../../../../docs/tasks/one-piece/E4-compilateur/4.1-onepiece-ast-generate.md) |
| **rapports** | non résolu, non parsé, écarts, comptés par Set | [ci-dessous](#rapports) |
| **couverture suivie** | `resources/ast-coverage/one_piece.json`, **suivi par git** : une régénération qui déplace un compte produit un diff | [ci-dessous](#couverture) |
| **registre par carte** | `resources/ast-coverage/one_piece.cards.json`, **suivi par git** : une ligne par numéro, son état et chacun de ses restes avec sa famille | [ci-dessous](#registre) |
| **index des effets** | les cartes rangées par famille d'effet, `Resources/Knowledge/EffectIndex.json`, ignoré par git | [ci-dessous](#index) |

Le recensement ([`census.md`](census.md)) est **à côté** du pipeline, pas dedans : il lit la liste anglaise entière
depuis son cache, par motifs, et c'est de lui que sont partis les dictionnaires. Les restes d'un Set mené de bout en
bout se nomment dans un document par Set ([`op-01.md`](op-01.md), [`op-02.md`](op-02.md), [`op-03.md`](op-03.md), [`op-04.md`](op-04.md), [`op-05.md`](op-05.md), [`op-06.md`](op-06.md), [`op-07.md`](op-07.md), [`op-08.md`](op-08.md), [`op-09.md`](op-09.md), [`op-10.md`](op-10.md), [`op-11.md`](op-11.md), [`op-12.md`](op-12.md), [`op-13.md`](op-13.md), [`op-14-eb04.md`](op-14-eb04.md), [`op-15-eb04.md`](op-15-eb04.md), [`op-16.md`](op-16.md), [`op-17.md`](op-17.md), [`op-18.md`](op-18.md)) ; ceux des Sets hors de la suite principale, dans [`hors-sets-principaux.md`](hors-sets-principaux.md).

## Les commandes

<a id="commandes"></a>

Toutes tournent **dans le conteneur** (`docker compose exec php …`, ou la cible `make`), sauf `grammar-literals.py`,
qui tourne sur l'hôte.

| commande | cible `make` | ce qu'elle produit, et où |
|---|---|---|
| `onepiece:ast:generate` | `make onepiece-ast-generate ARGS=…` | un artefact par numéro et `_run.json` sous `Resources/Knowledge/CardAst/` ; `--set`, `--card-number` (répétables), `--dry-run` (compile et valide, n'écrit rien), `--show-diagnostics` ; un run complet retire l'artefact d'un numéro sorti du corpus ; sortie non nulle si le validateur refuse un artefact |
| `onepiece:ast:report-unresolved`, `report-unparsed`, `report-gaps` | `make onepiece-ast-report LIMIT=… ARGS=…` (les trois) | un rapport à l'écran, ou dans `--output` ; `--set`, `--limit` (coupe les lignes, jamais les comptes), `--format=text\|markdown\|json`, `--fail-on-find` (sortie non nulle quand il trouve ; sans lui, sortie nulle quoi qu'il trouve) |
| `onepiece:ast:coverage` | `make onepiece-ast-coverage` | réécrit `resources/ast-coverage/one_piece.json` depuis les artefacts |
| `onepiece:ast:coverage --check` | `make onepiece-ast-coverage-check` | le garde : n'écrit rien, compare ([ci-dessous](#couverture)) |
| `onepiece:ast:ledger` | `make onepiece-ast-ledger` | réécrit `resources/ast-coverage/one_piece.cards.json` depuis les artefacts et les attributions ([ci-dessous](#registre)) ; sortie non nulle tant qu'une attribution est périmée |
| `onepiece:ast:ledger --check` | `make onepiece-ast-ledger ARGS=--check` | le garde du registre : n'écrit rien, compare carte par carte |
| `onepiece:ast:verify` | `make onepiece-ast-verify` | les deux gardes contre le corpus **recompilé** dans un dossier temporaire, retiré ensuite ; n'écrit rien d'autre — celui qui fait foi avant un merge ([ci-dessous](#garde-recompile)) |
| `onepiece:ast:ledger --status=… --set=… --family=… --card=… --unnamed --singletons` | `make onepiece-ast-ledger ARGS=…` | une question au registre, à l'écran, `--format=text\|markdown\|json` ; n'écrit rien |
| `onepiece:keywords:long-forms` | `make onepiece-keywords-long-forms ARGS=…` | les cartes qui impriment une forme longue d'un mot-clef que `keywords.json` déclare et, à part, celles qui impriment une forme **voisine** (même amorce, autre fin), parenthèses écartées ; `--format=text\|json` ; un rapport : sortie nulle quoi qu'il trouve, sauf `--fail-on-neighbour` ; ne réécrit rien ([`instruction.md`](instruction.md#formes-longues)) |
| `onepiece:index:build` | `make onepiece-index-build` | `Resources/Knowledge/EffectIndex.json` ([ci-dessous](#index)) |
| `onepiece:ast:census` | `make onepiece-ast-census ARGS=…` | le recensement des formes, à l'écran ou dans `--output` ; `--family`, `--card`, `--format`, `--limit` ([`census.md`](census.md)) |
| `tools/onepiece/ast/{lexer,segmenter,selector,cost,instruction,assembler}-measure.php` | — | le banc d'un étage sur le corpus suivi, en Markdown (`--json` : la même chose en JSON) ; la section « Mesurer » du document de l'étage dit ce qu'il lit |
| `tools/onepiece/ast/lexicon-coverage.php` | — | ce que le lexique pave du recensement ([`lexicon.md`](lexicon.md)) ; `lexicon-tiling.php` est sa bibliothèque, il ne se lance pas seul |
| `tools/onepiece/ast/dictionary-coverage.php` | — | ce que les dictionnaires couvrent du recensement, famille par famille |
| `tools/onepiece/ast/card-ast-gaps.php` | — | combien de numéros impriment une forme que le schéma ne représente pas : un **plafond**, compté par expressions régulières sur le texte |
| `python3 tools/onepiece/ast/grammar-literals.py` | — | le garde « aucun mot d'une langue dans une classe » : chaque littéral des étages comparé au lexique ; sortie non nulle quand un mot imprimé est écrit dans le code |
| `make test ARGS=tests/Plugin/OnePieceCardGame/Ast/Golden` | — | les tests d'or ([ci-dessous](#ajouter-un-set)) |

Les bancs se lancent par `docker compose exec -T php php tools/onepiece/ast/<banc>.php`. **Ceux qui lisent le cache
de la liste anglaise** (`var/onepiece/onepiece-cardlist-cache-en/`, rempli par
`onepiece:cards:fetch --fetch-en-all`) — le recensement, `lexicon-coverage`, `dictionary-coverage`, et la seconde
partie des bancs du lexeur, du segmenteur et des coûts — n'appellent jamais le réseau : le cache est ignoré par git,
et dans un worktree il se **recopie** depuis le checkout principal ; le recensement échoue sur une page absente.

**Le cycle complet**, dans cet ordre :

```bash
make onepiece-ast-generate                 # tout le corpus — les rapports, le garde et l'index lisent ce run
make onepiece-ast-report LIMIT=20
make onepiece-ast-coverage-check           # puis `make onepiece-ast-coverage` et `git diff` si l'écart est voulu
make onepiece-index-build
make onepiece-ast-verify                   # avant de rendre : les deux fichiers suivis contre le corpus recompilé
```

## Ce que chaque rapport voit, et ce qu'il ne voit pas

<a id="rapports"></a>

Les trois rapports lisent les artefacts et le `_run.json` que le dernier `onepiece:ast:generate` a laissés — ni base,
ni réseau, ni recompilation. Chacun dit en tête le run qu'il a lu (son heure, sa **portée** : complète ou partielle) et
finit par une section « Ce que ce rapport ne voit pas ». Un numéro est compté une fois, dans le Set de sa carte de base.

**`report-unresolved` — un nœud n'a pas pu être construit.** Il se lit sur le champ `resolved`, pas sur le code de
diagnostic : un nœud `resolved: false` est rangé `cause` (il porte son propre diagnostic `unresolved`), `unparsed` (il
garde un `_unparsed`), `ancestor` (il ne l'est que parce qu'un nœud qu'il contient l'est) ou `silent` (rapporté nulle
part — un défaut des diagnostics). Chaque nœud a un **genre**, la clef qui le tient au schéma (une instruction, une
option d'alternative comprise ; un sélecteur, qu'il soit cible, acteur, auteur d'une cause, compté ou possesseur ; un
filtre, d'un `FilterAny` compris ; l'effet d'une carte, `card_effect`), et un test tient que chaque clef du schéma qui
porte un nœud a le sien. Il compte à part les filtres sans identifiant, les effets sans catégorie et les cartes sans
face anglaise (le code `no_face`). **Il ne voit pas** : un nœud `resolved: true` au sens faux ; le texte qu'un nœud construit a
laissé (`report-unparsed`) ; un texte consommé sans être représenté et une carte refusée par le validateur
(`report-gaps`) ; un artefact plus ancien que le compilateur.

**`report-unparsed` — un nœud construit en laissant du texte.** Un constat par fragment `_unparsed`, lu dans l'arbre
sur le nœud qui le porte, et les fragments au texte exact les plus fréquents : un même reste sur beaucoup de cartes est
une forme à écrire. **Il ne voit pas** : un texte lu puis jeté sans laisser de fragment (`report-gaps`) ; une note
explicative écartée, qui n'est pas un reste ; un nœud non résolu qui ne garde aucun texte (`report-unresolved`) ; un
texte entièrement lu dans un sens faux.

**`report-gaps` — ce qui manque à côté des nœuds.** Carte refusée par le validateur (`abandoned`, lue dans le journal,
avec sa première violation), numéro sans artefact qu'aucun run n'a refusé (`missing`), carte sans face anglaise,
référence de nom ou de type que le corpus ne porte pas (`dangling_reference`), parenthèse gardée parce qu'elle n'est la
note d'aucun mot-clef (`parenthesis_kept`), clause consommée sans être représentée (`consumed_unrepresented`). **Une
note explicative écartée** (`parenthesis_dropped`) est comptée à part, par mot-clef expliqué : ce n'est pas un défaut,
et `--fail-on-find` ne la trouve jamais. **Il ne voit pas** : si une parenthèse écartée était bien la note du mot-clef
qui la précède (le segmenteur l'a décidé, le rapport ne le rejuge pas) ; une référence résolue vers la mauvaise carte ;
le texte français, les FAQ et les errata ; un nœud non résolu ou un reste non lu.

**Aucun rapport ne voit une lecture `resolved: true` fausse.** Un artefact valide, sans diagnostic, peut dire autre
chose que la carte. C'est le rôle des **tests d'or** : des artefacts relus à la main contre le texte imprimé, comparés
en entier (`tests/Plugin/OnePieceCardGame/Fixtures/CardAst/golden/`, [`op-01.md`](op-01.md#tests-dor)). Zéro
diagnostic ne veut pas dire correct : on lit le JSON.

## Le garde de couverture

<a id="couverture"></a>

`resources/ast-coverage/one_piece.json` porte, par Set et au total, les numéros, les artefacts, ceux sans diagnostic et
les colonnes de chacun des trois rapports **tels qu'ils les calculent** — aucune horloge, aucun chemin, aucun seuil.
`make onepiece-ast-coverage-check` le compare, octet pour octet, à ce que les artefacts donnent :

- **vert** quand le fichier suivi est ce que les artefacts donnent ;
- **rouge** sur un écart, en nommant chaque feuille qui a bougé (`bySet.<Set>.<colonne> : suivi → produit`), ou
  « octets différents » à valeurs égales ; rouge aussi si le fichier suivi manque ;
- **« RIEN N'EST VÉRIFIÉ », sortie nulle**, quand les artefacts ne sont pas la sortie d'un run complet : dossier absent
  (un clone neuf, un worktree), journal absent, dernier run partiel (`--set`, `--card-number`). La cible `make` dit de
  même quand le conteneur ne tourne pas. **Ce n'est pas un vert** : rien n'a été comparé. L'écriture
  (`onepiece:ast:coverage`) est alors refusée — un fichier suivi ne se réécrit pas depuis un mélange de runs.

- **« RIEN N'EST VÉRIFIÉ — artefacts d'une autre version du schéma : régénérer »**, sortie nulle, quand un artefact
  du disque déclare un `schemaVersion` que le compilateur n'écrit plus : ils sont périmés, ni comparés ni refusés sur
  une erreur de validation. Le garde du registre dit de même ; l'écriture des deux fichiers et de l'index des effets
  est alors refusée.

**Il ne voit pas un artefact plus ancien que le compilateur à version de schéma égale** : il lit le disque tel que le
dernier run complet l'a laissé, il ne recompile rien. Un vert après une modification de code sans
`onepiece:ast:generate` ne dit rien. C'est le garde rapide de la boucle de travail, pas celui d'avant-merge.

<a id="garde-recompile"></a>

**Le garde qui fait foi avant un merge est `make onepiece-ast-verify`** (`onepiece:ast:verify`) : il recompile tout le
corpus dans un dossier temporaire sous `var/`, en tire la couverture et le registre, les compare aux deux fichiers
suivis et nomme chaque écart comme les deux gardes ci-dessus, attributions périmées et colonne `golden` comprises,
puis retire le dossier, même en cas d'échec. Il ne lit pas `Resources/Knowledge/CardAst/` : il dit vrai sur un clone
neuf et ne se laisse pas tromper par des artefacts anciens — des artefacts périmés à côté de fichiers suivis justes le
laissent vert. Une seule compilation sert aux deux comparaisons, d'où une commande à part plutôt qu'une option de
chaque garde. Sans base ni réseau. `make rules-check` sans `GAME=` le lance après `deck-index-check` ; sans le
conteneur `php`, la cible dit « RIEN N'EST VÉRIFIÉ » et sort à 0. **Ce qu'il ne voit pas** : ce que ne voient ni la
couverture ni le registre — une lecture `resolved: true` fausse.

Ni l'un ni l'autre n'est câblé dans `make db`.

## Le registre par carte

<a id="registre"></a>

Le fichier de couverture compte par Set ; il ne dit pas **quelles** cartes ont un reste, ni si ce reste a été regardé
([ADR 0215](../../../../../docs/adr/0215-chaque-carte-one-piece-a-une-ligne-dans-un-registre-suivi-traitee-partielle-ou-non.md)).
`resources/ast-coverage/one_piece.cards.json` porte **une ligne par numéro du corpus**, une carte par ligne de fichier
(une carte qui bouge est une ligne du diff) : son Set, son **état**, ses effets et ses nœuds non résolus, si un **test
d'or** la lit, et **chacun de ses restes** avec sa famille. Rien n'y est décidé : il se dérive des artefacts, des
attributions et du dossier des tests d'or, sans horloge ni chemin.

- **Les états, les genres de reste et les familles** sont le dictionnaire fermé
  `Resources/Dictionary/card-ledger.json` (schéma `CardLedger.schema.json`) : `no_text`, `treated` (aucun reste, tous
  les effets résolus), `partial`, `unread` (aucun effet résolu), `refused` (pas d'artefact). Chaque famille dit ce qui
  la débloquerait — une fiche et la version du schéma qu'elle porte, une décision, ou rien que le `CardAst` puisse
  faire — et nomme une carte du corpus qui l'imprime ; un test le vérifie mot pour mot.
- **Un reste** est un fragment `_unparsed`, ou un nœud non résolu qui porte son propre diagnostic (`cause`), ou un nœud
  non résolu rapporté nulle part (`silent`), ou un filtre non résolu sous un nœud résolu (`anonymous`), ou une carte
  sans face anglaise (`no_face`). **Un nœud `ancestor` n'est pas un reste** : il n'est non résolu que par ce qu'il
  contient, qui est déjà compté — le nommer serait compter deux fois un même texte non lu.
- **La famille d'un reste ne se devine pas** : elle vient de `Resources/Coverage/attributions.json` (schéma
  `CoverageAttributions.schema.json`), tenu à la main, clefé par **la carte et le texte imprimé du reste** — jamais par
  l'identifiant du nœud, qui bouge quand un parseur apprend une forme. Un reste sans entrée sort `unnamed`.
- **Le garde** (`--check`) rougit sur une carte manquante, en double ou hors du corpus, sur une ligne retouchée, sur un
  reste nouveau (nommé `unnamed` s'il n'a pas d'attribution) ou disparu, et sur une **attribution périmée** — son reste
  a disparu (la carte a progressé : retirer l'entrée), sa carte a quitté le corpus, ou sa famille n'est pas au
  dictionnaire. Il n'exige pas qu'une famille du dictionnaire porte un reste : une famille sans attribution n'est pas
  un écart. Sans run complet, avec des artefacts d'une autre version du schéma ou sans dossier des tests d'or :
  « RIEN N'EST VÉRIFIÉ », sortie nulle, écriture refusée. Avant un merge, c'est
  [`make onepiece-ast-verify`](#garde-recompile) qui fait foi.
- **`--singletons`** liste les formes non lues qu'une seule carte du corpus porte (texte comparé en minuscules, espaces
  réduites, ponctuation de bord ôtée) et les familles qu'une seule carte porte : c'est là que vivent les mécaniques
  uniques.

**Ce que le registre ne voit pas** : une lecture `resolved: true` dont le sens est faux — `treated` veut dire construit,
pas vérifié ; seule la colonne `golden` dit qu'une carte a été relue contre son texte ; deux formulations différentes
d'une même mécanique unique, qui sont deux singletons ; une famille dans un Set dont personne n'a encore nommé les
restes, puisqu'un reste `unnamed` n'a pas de famille ; un texte consommé sans être représenté
(`consumed_unrepresented`), qui n'est pas un reste mais un écart (`report-gaps`) ; un artefact plus ancien que le
compilateur.

## L'index des effets

<a id="index"></a>

`onepiece:index:build` range chaque carte dans des **familles d'effet**, depuis les artefacts d'un run complet (un run
partiel est refusé). La table des familles est un dictionnaire fermé, versionné et validé par son schéma :
`Resources/Dictionary/effect-families.json` (`Resources/Schema/EffectFamilies.schema.json`). Chaque famille est une
liste de **motifs** lus sur une instruction (les options d'un choix une à une) ou sur l'événement qu'un remplacement
remplace : verbe, prédicat, modificateur, zones d'origine et d'arrivée, catégories de la cible. Une famille cite sa
règle là où le règlement la définit, `null` sinon. Les verbes qu'aucune famille ne range sont listés dans
`unclassified`, chacun avec sa raison, et un test rougit sur un verbe du dictionnaire qui n'est ni rangé ni écarté.

- **Le grain est la carte entière** : une carte dont un effet n'est pas résolu (un nœud `resolved: false` ou un
  fragment `_unparsed`) est listée à part (`apart`) et n'entre dans **aucune** famille — un effet à moitié lu peut
  changer ce que font les autres. Le compte au grain de l'effet est publié à côté (`cardsAtEffectGrain`), comme une
  mesure, jamais comme ce que l'index range. L'index n'en sait pas plus que les rapports.
- **Une anaphore n'est jamais suivie** : « rest it » ne range pas la carte dans `resting`, un pronom n'est pas un
  Personnage.
- **`deck_search` dit « l'effet regarde ou révèle des cartes du deck »**, pas « une carte du deck rejoint la main » :
  aucun motif ne lit la source d'une révélation, que l'artefact porte (`refersTo` vers les cartes regardées,
  [`assembler.md`](assembler.md#parmi-les-cartes-regardees)).
- **`protection` et `don_return` se remplissent avec le parseur, pas avec la table** : « cannot be K.O.'d by your
  opponent's effects », « in battle » portent une **cause** que le parseur d'instructions lit
  ([`instruction.md`](instruction.md#acteur)), et « Your opponent returns … DON!! cards » un acteur ; une carte dont un
  autre effet n'est pas résolu reste à part, et le coût « DON!! −X » n'est pas un effet. Aucun motif ne lit encore la
  cause ni l'acteur. `protection` range aussi le verbe `leave` interdit ou remplacé (« cannot be removed from the
  field », 4.11 — `effect-families.json` 1.3) : quitter le terrain réunit le K.O. et tout autre départ, et la E4/3.1.1
  l'a relue comme une seule famille (l'interdiction ou le remplacement d'un départ du terrain, le K.O. compris). Le
  bénéficiaire ne se lit pas dans la famille mais dans le propriétaire de la cible que l'entrée porte : « All of your
  opponent's Characters cannot be removed from the field by your effects » (`OP14-079`) protège les cartes adverses.

Chaque entrée porte la carte, l'identifiant de l'effet, ses fenêtres et son coût (sans le texte imprimé), et les nœuds
reconnus avec le propriétaire de leur cible. Deux constructions rendent les mêmes octets.

## La discipline de débogage

<a id="discipline"></a>

Chaque point a été payé par le Set témoin ([fiche 5.1](../../../../../docs/tasks/one-piece/E4-compilateur/5.1-op-01-le-set-temoin.md)).

- **Régénérer d'abord.** Les artefacts et l'index sont ignorés par git : un rapport lu sur un dossier laissé par un
  autre run, ou un run partiel, parle d'un autre compilateur. `make onepiece-ast-generate` sur tout le corpus, puis
  `make onepiece-ast-coverage-check` vert **avant d'écrire du code** : c'est la référence de départ, retrouvée à
  l'identique ou l'écart nommé.
- **Une forme à la fois**, et pour la **forme générale**, jamais pour la carte imprimée : une lecture écrite pour
  `OP01-013` doit lire toutes les cartes qui impriment la même forme, et le diff le montre.
- **Lire le diff de `resources/ast-coverage/one_piece.json` sur tous les Sets** après chaque correction
  (`make onepiece-ast-coverage`, puis `git diff`). Un compte qui recule dans un autre Set est un défaut, même si le Set
  visé avance.
- **Comparer clause à clause par les bancs**, avant et après (`tools/onepiece/ast/*-measure.php`) : le fichier de
  couverture compte par Set, le banc par étage — une correction qui en répare un et en dégrade un autre ne se voit que
  là. Les artefacts n'ayant pas de `git diff`, copier le dossier avant de régénérer pour comparer carte à carte.
- **Un reste que le schéma ne représente pas se NOMME, il ne se corrige pas** avant la montée du schéma : une ligne
  dans le document du Set ([`op-01.md`](op-01.md#restes)), avec sa famille et sa raison. Consommer un texte sans le
  représenter change une perte visible en perte invisible.
- **Le lexique, les dictionnaires et le schéma bougent par version**, avec un ADR (règle 3 de
  [`.claude/DECOUPAGE.md`](../../../../../.claude/DECOUPAGE.md#regles)) : jamais une entrée glissée en passant. Aucun mot
  d'une langue n'entre dans une classe — `grammar-literals.py` le garde.
- **Une fixture ou un test d'or qui bouge se nomme avec sa raison** dans la fiche : un test d'or n'est pas une cible,
  c'est ce que le compilateur lit aujourd'hui, relu à la main ; un mouvement sans raison est le défaut qu'il existe pour
  voir.
- **Le texte entre parenthèses d'un mot-clef est son rappel** : la note est écartée et comptée, elle ne se lit pas comme
  une instruction ; une parenthèse qui n'est la note d'aucun mot-clef est un écart nommé, pas un texte jeté.
- **Toujours partir du texte réel** de la face anglaise du corpus (`onepiece:ast:census --card=<numéro>`, ou
  l'artefact), jamais d'une paraphrase ; et **exécuter la vraie commande** plutôt que prédire un parseur en le relisant.

## Ajouter un Set

<a id="ajouter-un-set"></a>

Un Set est une task `5.1.N`, insérée après le Set témoin dans l'ordre du sélecteur, une par Set. La boucle est celle
d'[`op-01.md`](op-01.md#set-suivant) :

1. régénérer tout le corpus et retrouver la référence (`onepiece-ast-coverage-check` vert) ;
2. lire les trois rapports du Set (`make onepiece-ast-report ARGS="--set=<Set> --limit=0"`) ; corriger une forme à la
   fois, pour la forme générale ; après chaque correction, régénérer, relire le diff du fichier de couverture sur tous
   les Sets et les bancs avant / après ;
3. écrire les **tests d'or** du Set : une vingtaine de cartes, une au moins par catégorie d'effet que le Set imprime,
   l'artefact attendu relu nœud par nœud **contre le texte anglais imprimé**, sous
   `tests/Plugin/OnePieceCardGame/Fixtures/CardAst/golden/<Set>/` ; le test d'or du Set témoin ne lit que son dossier,
   et la task du Set suivant l'étend ;
4. **nommer chaque reste** — nœud non résolu, fragment non lu, écart — dans le document du Set
   (`document/ast/<set>.md`, sur le modèle d'`op-01.md`), en renvoyant aux familles déjà nommées ; signaler les
   lectures résolues que la relecture juge douteuses ; puis verser chaque reste dans
   `Resources/Coverage/attributions.json`, retirer les attributions que le Set a rendues périmées, et réécrire le
   registre (`make onepiece-ast-ledger`) : **le Set sort avec zéro `unnamed`** et le garde du registre vert ;
5. réécrire `resources/ast-coverage/one_piece.json` et publier dans la fiche, section `## Mesures`, les rapports du Set
   avant / après et le diff des autres Sets ;
6. avant de rendre, `make onepiece-ast-verify` vert : les deux fichiers suivis sont ce que le compilateur produit.

Aucune carte n'est écartée parce qu'elle est moins rentable.
