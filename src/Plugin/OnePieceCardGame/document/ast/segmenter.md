# Le segmenteur du compilateur du texte One Piece

Le segmenteur est le deuxième étage du compilateur : les jetons d'une section ([`lexer.md`](lexer.md)) deviennent ses
**effets**, dans l'ordre du texte (2.8.3), chacun découpé en **parties** — en-têtes, fenêtre, condition, coût,
clauses, notes — mais **pas compris** : le verbe d'une clause, ses sélecteurs et les actions d'un coût restent des
jetons, que les parseurs lisent ensuite. Il est pur — ni base, ni horloge — et les mêmes jetons rendent les mêmes
segments.

| fichier | rôle |
|---|---|
| `Ast/Segmentation/OnePieceEffectSegmenter.php` | `segment(LexedText)` → `SegmentedSection` ; où un effet commence |
| `Ast/Segmentation/EffectReader.php` | un effet : en-têtes, ouverture, coût, puis ses clauses |
| `Ast/Segmentation/ClauseReader.php`, `BodyReader.php` | les clauses, leurs liens, leurs conditions, les listes d'options |
| `Ast/Segmentation/NoteReader.php` | une parenthèse : note écartée ou gardée |
| `Ast/Segmentation/SegmenterVocabulary.php` | ce que le segmenteur lit du lexique d'une langue |
| `Ast/Segmentation/SegmentedSection.php`, `EffectSegment.php`, `SegmentCost.php`, `Clause.php`, `ClauseOption.php`, `SegmentPart.php` | ce qu'il rend |
| `tools/onepiece/ast/segmenter-measure.php` | la mesure sur le corpus suivi et sur les sections du recensement |

## Ce qu'il rend

<a id="parties"></a>

Une `SegmentedSection` porte les effets (`EffectSegment`) et les blancs qui les séparent. **Ses parties recouvrent
exactement la section** : recollées dans l'ordre, elles rendent le texte caractère pour caractère, chaque jeton dans
une seule partie (`covers()`). Une partie (`SegmentPart`) a son genre, ses jetons, son étendue en points de code
(`start` inclus, `end` exclu — celle d'un `source` d'artefact, [`schema.md`](schema.md)) et, selon son genre, le
mot-clef, le symbole, la valeur, le lien ou la raison qu'elle porte.

| genre | ce qu'il découpe | règle |
|---|---|---|
| `window` | un mot-clef entre crochets de rôle `automatic_window` ou `activation_window` | 8.1.3.1.1, 8.1.3.2.1 |
| `restriction` | un mot-clef de rôle `validity_condition`, avec la valeur de `[DON!! xN]` ; ou sa forme sans crochets ouvrant l'effet | 10.2.9, 10.2.11 à 10.2.13 |
| `effect_keyword` | un mot-clef de rôle `effect_keyword` imprimé seul en tête (`[Blocker]`, `[Trigger]`) | 10.1 |
| `header_separator` | la barre entre deux en-têtes : `[Main]/[Counter]` est **un** effet à deux fenêtres | — |
| `text_window` | une fenêtre écrite sans crochets (`When …`, `At the end of …`), jusqu'à sa virgule | 8.3.1.8 |
| `condition` | `If …`, jusqu'à sa virgule, le connecteur compris | 4.10.1 |
| `optional` | `You may` ou `You can` devant un coût ou une clause | 8.3.1.4, 8.1.2 |
| `cost`, `cost_colon` | ce qui précède les deux points, et les deux points | 8.3.1 |
| `list_colon` | des deux points qui annoncent une liste d'options | — |
| `connector` | `Then,`, `, then`, `and then`, `;`, `and` devant un verbe ou une condition, avec son lien | 4.10.1, 4.10.2 |
| `body` | le texte d'une clause, laissé en jetons | — |
| `replacement` | `instead` qui ferme une clause | 8.1.3.4 |
| `according_to_rules` | `according to the rules`, `Under the rules of this game` | 8.1.3.3.3 |
| `option_marker` | un jeton `bullet` : la puce `•`, ou le tiret que le lexeur lit comme elle en tête de ligne (`ST07-010`, `ST07-015`) | — |
| `note_dropped` | une note explicative, écartée et comptée, avec le mot-clef ou le symbole qu'elle explique | 2.8.4.1 |
| `note_kept` | une parenthèse qui n'est la note d'aucun mot-clef, gardée comme écart à relire | 2.8.4.2 |
| `punctuation`, `space` | la virgule ou le point qui ferme une partie ; les blancs, sauts de ligne compris | — |
| `unsegmented` | ce que le segmenteur ne sait pas ranger, avec sa raison (`UnsegmentedReason`) | — |

Sur ces parties, un `EffectSegment` donne des **vues** : ses fenêtres, ses restrictions et ses mots-clefs d'effet,
sa fenêtre sans crochets, sa condition d'en-tête, son coût (`SegmentCost` : `optional`, `actions()`, `colon()`), ses
clauses (`Clause` : `link`, `optional`, `condition`, `body()`, `options`, `replacement`, `accordingToRules`) et
`readEnd()`, la fin de ce que l'effet lit sans les notes qui le suivent. L'étendue d'une clause (`start()`, `end()`)
va de sa condition — ou de `you may`, ou de son corps — à la fin de son corps : le connecteur, le point final et les
marqueurs restent dehors, comme dans le `source` d'une instruction.

## Où un effet commence

<a id="effets"></a>

Le texte s'applique du haut vers le bas (2.8.3) ; un effet commence :

- au premier jeton de la section ;
- après un saut de ligne, **sauf** si la ligne s'ouvre sur un marqueur d'option (elle est une option de la liste
  au-dessus) ou sur une parenthèse (la note de la ligne au-dessus) ;
- sur un mot-clef d'en-tête qui suit, sur la même ligne, la fin d'une phrase ou d'une note
  (`…Characters.[On Your Opponent's Attack]`, `EB01-002` ; `…attack.)[DON!! x2]`, `EB01-006`). Un mot-clef précédé
  d'un mot (`Your [On Play] effects`, `Activate this card's [Main] effect`) est un renvoi du corps, pas un en-tête.

**Un en-tête est une suite de mots-clefs qui ouvre l'effet**, séparés par des blancs ou une barre, rangés par le rôle
que leur donne `keywords.json` ([ADR 0209](../../../../../docs/adr/0209-les-dictionnaires-du-compilateur-one-piece-se-referent-aux-mots-clefs-par-role.md)) ; le premier jeton d'un autre genre — un mot, un nom de carte — ouvre le corps.
C'est ici, et non au lexeur, qu'un en-tête se distingue d'un crochet du corps.

## Les règles de coupe

<a id="coupe"></a>

Dans un effet, dans cet ordre :

1. **Les en-têtes**, et une note qui les suit (`[Blocker] (After …)`).
2. **L'ouverture**, chaque élément au plus une fois : une restriction imprimée sans crochets suivie d'une virgule,
   `Under the rules of this game,`, une **fenêtre sans crochets** (une forme de `windows.json`) jusqu'à sa virgule,
   puis une **condition** `If …` jusqu'à sa virgule. Une virgule ne ferme pas l'ouverture quand elle continue une
   liste : devant un type, un texte entre guillemets, un nom de carte, un attribut, `or` ou `and`
   (`If your Leader has the {Blackbeard Pirates} type, and this Character was played on this turn`, `OP10-086`).
   <a id="condition-en-liste"></a>Elle ne ferme pas non plus une **condition imprimée en liste**
   (`ClauseReader::listedLeaf()`, E4/5.1.30, ADR 0351) : « If your Leader has the {Fish-Man} type**,** you have 3 or
   less Life cards and your opponent has 5 or more rested cards, give … » (`OP11-023`) — le tronçon qui la suit s'ouvre
   sur le joueur (`selector:self_player`) sans `you may`, porte un `and`, et finit sur une virgule qui n'ouvre ni une
   liste ni `then` ; un corps qui s'ouvre sur son sujet (« add … and set it as active, and add … », `OP16-075`) n'en
   est pas un. Le lecteur de conditions joint alors les feuilles d'une virgule seule comme d'un `and`.
3. **Le coût** (8.3.1) : ce qui précède **les premiers deux points de la première phrase**, quand ils n'annoncent pas
   une liste. `You may` qui l'ouvre le rend optionnel (8.3.1.4), y compris imprimé après une condition qui ouvre le
   corps (« If your Leader is [Shirahoshi], **you may** rest this Character and turn 1 card …: », `OP11-103`,
   E4/5.1.14) — le coût entier, toutes ses actions un seul choix, jamais sa première action seule ; un symbole cerclé (8.3.1.5) ou `DON!! −X` (8.3.1.6)
   y sont des actions comme les autres ; une note entre le coût et ses deux points en est sortie (`➃ (You may rest …):`,
   `OP01-003`). <a id="cout-sans-deux-points"></a>**Sans deux points**, le marqueur `connectors:activation`
   (« to activate this effect ») suivi de la fin de la PREMIÈRE phrase tient leur place (`EffectReader::activationCost()`,
   E4/5.1.30, ADR 0351) : « When your Leader … attacks or is attacked, **you may trash 1 card from your hand to activate
   this effect.** Your Leader gains +3000 power … » (`OP17-040`) — ce qui le précède est le coût, optionnel sous
   `You may`, et la phrase suivante le corps.
4. **Une fenêtre sans crochets APRÈS le coût** (`EffectReader::windowAfterCost()`) : « [Your Turn] [Once Per Turn] You
   may trash 2 cards from your hand: **When your opponent's Character is K.O.'d,** set this Leader as active. »
   (`OP03-076`, `OP09-052`, `OP09-080`) — le coût d'un effet automatique se paie quand sa fenêtre s'ouvre (8.1.3.1,
   8.3.1), et la carte l'imprime d'abord : c'est la même fenêtre sans crochets que celle de l'ouverture. Seulement quand
   rien n'a ouvert le corps avant le coût et que l'effet n'imprime aucune fenêtre entre crochets : après `[Activate:
   Main] … DON!! −1:`, « The next time you play … » est une instruction différée, pas la fenêtre de l'effet.
5. **Les clauses**, jusqu'à la fin de l'effet.

<a id="deux-points"></a>

**Des deux points ne ferment pas un coût** dans trois cas : ils sont dans un mot-clef entre crochets
(`[Activate: Main]`, `[Rush: Character]` — un seul jeton) ; ils sont suivis, sur la ligne d'après, d'un marqueur
d'option — ils annoncent alors une liste (`Choose one:`, `Your opponent chooses one:`,
`Apply each of the following effects …:`), et la clause qui les précède porte les options ; ou ils viennent après la
fin de la première phrase, ou après un premier coût — une partie `unsegmented` de raison `stray_colon`. La règle est
typographique : elle ne lit aucun mot.

<a id="clauses"></a>

**Une clause** s'ouvre sur son connecteur, puis sa condition, puis `you may`, puis son corps. Elle finit à :

- la fin de sa phrase — un point qui ne finit pas une abréviation du lexique (`K.O.` est le mot `K.O` et un point
  collé ; `K.O.` étant une forme de `keywords:ko`, ce point-là ne ferme rien) ;
- un `;` — la clause suivante a le lien `and` ;
- `, then` ou `and then` — la suivante a le lien `then` (4.10.2) ;
- `and` devant un verbe du lexique (une forme d'`instructions.json` ou d'un mot-clef de rôle `instruction`) ou devant
  une condition `if` — la suivante a le lien `and` ; un `and` devant autre chose est une liste et reste au corps
  (`this Character and up to 1 of your opponent's Characters`) ;
- des deux points ; la fin de sa ligne.

**Le lien** : aucun pour la première clause d'un effet et pour une phrase qui s'ouvre sans connecteur ; `then` pour
`Then,` (4.10.2) ; `if` pour une phrase qui s'ouvre sur `If` après une autre (`If you do, …`, 4.10.1) ; `then` quand
`Then, if …` les imprime tous deux, la condition restant sur la clause.

**Une liste d'options** : chaque ligne qui s'ouvre sur un marqueur est une **option** de la clause dont les deux points
l'annoncent, lue avec les mêmes règles de clause, sur sa ligne ; une option n'est pas un effet.

**Deux marqueurs ferment une clause** et sont des parties à part, quand rien d'autre que la fin de la clause ne les
suit : `instead` (8.1.3.4) et `according to the rules` (8.1.3.3.3), avec la virgule qui le précède. `instead of …` est
le complément d'une instruction et reste au corps.

**Un effet permanent sans verbe d'instruction** (`Also treat this card's name as …`, `Under the rules of this game,
you may have …`) est un effet comme un autre : une clause dont le corps est la phrase.

<a id="parentheses"></a>

**Une parenthèse** (⚖️ E4-5) est une **note écartée** (2.8.4.1), avec ce qu'elle explique, quand ce qui la précède,
blancs mis à part, est un mot-clef, `DON!! −X` ou un symbole cerclé ; ou, quand elle ouvre une phrase ou une ligne,
quand le dernier de ceux-là que l'effet imprime avant elle en est un (`gains [Rush] during this turn. (This card can
attack …)`) — un nom de carte imprimé entre les deux l'en empêche. Toute autre parenthèse est **gardée** (2.8.4.2) :
une partie `note_kept`, dans le corps de sa clause (`Draw card(s)`, `OP02-051`), jamais jetée. Une parenthèse sans sa
paire sur sa ligne est `unsegmented`.

## La condition d'en-tête, et ce que l'assembleur en fait

<a id="condition"></a>

La condition d'un `EffectSegment` est le `If … ,` qui ouvre l'effet **avant son coût**, ou avant sa première clause
quand il n'a pas de coût. Une condition **après** le coût ouvre la première clause (`[On Play] DON!! −2: If …,`,
`EB04-030`). Le segmenteur ne sait pas la catégorie d'un effet ; c'est l'assembleur (E4/3.1) qui place la condition
d'en-tête : `Effect.condition` pour un effet permanent (`OP13-003`), la fin de `replaces` pour un remplacement
(`If this Character would be K.O.'d, … instead.`, `EB04-030`), la condition de la première instruction sinon — dont le
`source` commence alors à la condition (`EB01-001`).

## La frontière avec les parseurs

<a id="frontiere"></a>

Le segmenteur **délimite**, il ne comprend pas :

- **le sélecteur (E4/2.3)** et **l'instruction (E4/2.4)** lisent `Clause::body()` : le verbe, ses sélecteurs, sa zone,
  sa durée (`during this turn` reste au corps), `instead of …`, un `if` au milieu d'une phrase (`Draw 1 card if you
  have …`), une coordination `and`/`or` de sélecteurs ; et le texte d'une condition ou d'une fenêtre sans crochets,
  pour en faire une `Condition` ;
- **le coût (E4/2.5)** lit `SegmentCost::actions()` : ses actions et leur ordre (8.3.1.1), un `you may` au milieu
  (`Rest 1 of your DON!! cards and you may rest this Character:`) ;
- **l'assembleur (E4/3.1)** lit la catégorie de l'effet de ses parties (fenêtre, `instead`, absence de fenêtre), place
  la condition d'en-tête, fait des notes écartées et gardées des diagnostics `parenthesis_dropped` et
  `parenthesis_unexplained`, et d'une partie `unsegmented` un diagnostic.

## Aucun mot d'une langue dans le code

<a id="vocabulaire"></a>

Toute forme imprimée vient du lexique de la langue, compilée par sa lecture de référence (`LexiconFormPattern`) et
lue sur des jetons entiers : les fenêtres de `windows.json`, `instead` (`effect-categories:replacement`), les verbes,
`you` (`selector:self_player`) suivi d'un marqueur du repli `optional` (`may`, `can` — « You can trash … : », OP01-031),
les restrictions sans crochets, les
abréviations finies par un point, et les **connecteurs** — les entrées de `connectors.json` (`then` 4.10.2, `if`
4.10.1, `and`, `or`, `according_to_rules` 8.1.3.3.3), chacune lue comme un groupe nommé par son identifiant. Le code
n'écrit que des identifiants de dictionnaire, des rôles de mot-clef et la typographie (`;`, `:`, les parenthèses) ; une
option s'ouvre sur un jeton `bullet`, quel que soit le caractère imprimé. Le segmenteur ne lit pas de verbe : il marque
aussi « you can » devant ce qui n'en est pas un (« you can only include … », P-117) ; c'est le parseur d'instructions qui
y relit alors `can` comme le prédicat ([`instruction.md#corps`](instruction.md#corps)).

## Ce que le segmenteur ne voit pas

<a id="limites"></a>

- **Un `and` entre deux phrases déclaratives** (`and it gains +1000 power`) n'ouvre pas de clause : seul un verbe ou
  `if` après `and` en ouvre une. La coordination reste au corps, pour l'instruction (E4/2.4).
- **Un `if` au milieu d'une phrase** n'est pas une condition découpée ; il reste au corps.
- **Une ouverture sans virgule** (`If …` ou `When …` que rien ne ferme dans sa phrase) est `unsegmented` de raison
  `unclosed_opening` : le corpus anglais n'en imprime pas.
- **Une fenêtre sans crochets au milieu d'une clause** (`Set this Character as active at the end of this turn`) est
  une durée ou un effet différé, laissé au corps : seule une fenêtre qui ouvre l'effet est découpée.
- **Le sens des deux points** : la règle est typographique ; un coût qui viendrait après la première phrase serait
  `stray_colon`, aucun ne l'est.

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/segmenter-measure.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/segmenter-measure.php --json     # la même chose, en JSON
```

La mesure segmente chaque section de la face anglaise du corpus suivi, puis les sections que le recensement lit sur le
cache anglais (`var/onepiece/onepiece-cardlist-cache-en/`, sans réseau), pour se comparer à ses familles
`header_combinations`, `costs` et `parentheses`. Ses chiffres sont publiés dans
[la fiche E4/2.2](../../../../../docs/tasks/one-piece/E4-compilateur/2.2-onepieceeffectsegmenter.md#mesures-e4-2-2).
