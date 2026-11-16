# Le lexeur du compilateur du texte One Piece

Le lexeur est le premier étage du compilateur : une section d'une carte (`english.text`, ou `english.triggerText`
intitulé `[Trigger]` compris) devient une suite de **jetons**. Il est pur — ni base, ni horloge — et la même section
dans la même langue rend les mêmes jetons.

| fichier | rôle |
|---|---|
| `Ast/Lexing/OnePieceTextLexer.php` | `lex(texte, langue)` → `LexedText` |
| `Ast/Lexing/Token.php` | un jeton : son genre, son texte exact, sa position, ses vues |
| `Ast/Lexing/TokenKind.php` | la liste fermée des genres |
| `Ast/Lexing/LexedText.php` | les jetons d'une section, leur recollage, les parenthèses sans paire |
| `Ast/Lexing/LexerAlphabet.php` | ce que le lexeur lit du lexique d'une langue |
| `tools/onepiece/ast/lexer-measure.php` | la mesure sur le corpus suivi et sur les sections du recensement |

## Un jeton

<a id="jeton"></a>

Un jeton garde **son texte exact** et sa position **en points de code** dans la section (`start` inclus, `end` exclu)
— les positions que porte un `source` d'artefact ([`schema.md`](schema.md)). Recoller les jetons rend la section à
l'identique, caractère pour caractère : rien n'est jeté, rien n'est normalisé dans le texte.

Ce qu'une normalisation donnerait est une **vue**, posée à côté du texte :

| vue | ce qu'elle porte |
|---|---|
| `folded` | le texte, chaque caractère d'un repli `equivalents` du lexique lu comme le premier de son groupe : l'apostrophe courbe comme la droite, les quatre signes moins comme U+2212 |
| `value` | l'entier signé d'un nombre, le chiffre d'un symbole de DON!!, la valeur de `[DON!! x2]` ou de `DON!! −1` |
| `keyword` | l'identifiant de `keywords.json` d'un mot-clef entre crochets ou de `DON!! −X` |
| `inner` | ce qui est entre les deux délimiteurs d'une portée (`Straw Hat Crew` pour `{Straw Hat Crew}`) |

## Les genres

<a id="genres"></a>

| genre | ce qu'il lit | décidé par |
|---|---|---|
| `keyword` | une portée `[…]` que `keywords.json` reconnaît entière, avec son identifiant et sa valeur | l'extracteur des mots-clefs et ses deux normalisations attestées |
| `card_name` | une portée `[…]` qu'il ne reconnaît pas : un nom de carte, résolu plus tard contre le corpus (⚖️ E4-6) | idem |
| `type` | une portée entre accolades | la variable `{type}` du lexique |
| `quote` | une portée entre guillemets | la variable `{quote}` |
| `attribute` | une portée entre chevrons, dans les deux chasses | la variable `{attribute}` |
| `number` | une suite de chiffres, avec le signe collé devant elle (`+`, ou l'un des signes du repli `minus_sign`) | la délimitation |
| `bullet` | la puce `•`, ou le caractère qu'un repli à `position: line_start` lit comme elle en tête de ligne (le tiret de `option_dash`), son texte gardé | la typographie, le repli `option_dash` |
| `don_symbol` | un chiffre cerclé, avec sa valeur | les formes de `don-symbols` du lexique, chacune avec son `value` |
| `don_minus` | le coût `DON!! −X`, tel qu'une forme du lexique l'imprime | les formes de `keywords:don_minus_x` |
| `colon`, `period`, `comma`, `semicolon`, `slash`, `bullet` | un signe de ponctuation qui structure | la typographie |
| `paren_open`, `paren_close` | une parenthèse | la typographie |
| `newline` | un saut de ligne | la typographie |
| `word` | des lettres et des chiffres, liés à l'intérieur par `.`, `'`, `’` ou `-`, finis par `!` ou une apostrophe | la typographie |
| `space` | une suite de blancs horizontaux | la typographie |
| `unbalanced` | un délimiteur ouvrant qui ne se ferme pas sur sa ligne, ou fermant que rien n'a ouvert | la délimitation |
| `unknown` | un caractère que le lexeur ne sait pas ranger, gardé et compté | — |

**Rien n'est lu à l'intérieur d'une portée** : `[Mr.3(Galdino)]` et `[Eustass"Captain"Kid]` sont chacun un nom, la
parenthèse et les guillemets compris. Une portée ne franchit jamais une ligne, et une portée à délimiteurs distincts
s'arrête si son délimiteur ouvrant revient avant le fermant : `[a [b] c]` rend `unbalanced` `[`, le nom `[b]`, puis
`unbalanced` `]` — rapporté, jamais deviné. Une parenthèse est toujours son propre jeton ; qu'elle ait sa paire sur sa
ligne se lit par `LexedText::unpairedParentheses()`.

**Aucun mot d'une langue n'est écrit dans le code.** La langue est un paramètre : ses délimiteurs, ses signes moins, ses
caractères équivalents, le tiret qu'elle imprime pour une puce, ses chiffres cerclés et leur valeur, et ses formes de
`DON!! −X` viennent de son lexique (`OnePieceLexicon::table(langue)`), lu tel qu'il est, sans rien en recopier ; qu'une
portée `[…]` soit un mot-clef vient de `keywords.json`. Le code n'écrit que de la typographie : les signes de
ponctuation et les liants d'un mot. Un chiffre cerclé qu'aucune carte n'imprime (`⑤`) n'est pas un `don_symbol`. Une
langue sans lexique est refusée (`UnknownLexiconLanguage`).

## La frontière avec les parseurs

<a id="frontiere"></a>

**Le lexeur décide ce que la délimitation rend certain, et rien d'autre** : une portée entre deux délimiteurs, une
suite de chiffres et le signe qui la touche, un chiffre cerclé, un signe de ponctuation, une suite de blancs, un mot.
Tout ce qui demande de savoir ce qu'un mot **veut dire**, ou ce qui le suit, revient aux parseurs (E4/2.2 à 2.5) :

- **une forme à plusieurs mots du lexique** (`up to {n}`, `set {selector} as active`, `with a cost of {n}`) est une
  suite de jetons ; le lexeur ne la reconnaît pas ;
- **une forme ambiguë** (`give`, `trash`, `rest`, `Life cards`) est un mot comme un autre ; ses candidats se lisent dans
  la table du lexique ;
- **un point n'est jamais tranché** : `K.O.` est le mot `K.O` puis un point collé, parce que la fin d'une abréviation et
  la fin d'une phrase s'impriment pareil. Un point suivi d'une lettre ou d'une apostrophe est un liant (`K.O.'d` est un
  seul mot), parce que là, la délimitation est certaine ;
- **un en-tête n'est pas distingué d'un crochet du corps** : une portée en tête de ligne et une portée en milieu de
  phrase sont le même genre de jeton ; le segmenteur lit la position (après un `newline`, séparées par un `space` ou un
  `slash`) ;
- **le `DON!! −X` est le seul mot-clef sans crochets lu ici**, parce que sa forme est délimitée par son nombre ; il est
  compilé sans le marqueur du repli `optional`, qui ferait d'« may DON!! −1 » un seul jeton et cacherait au segmenteur
  le mot que l'option porte. `K.O.` et `trash` restent des mots.

## Ce que le lexeur ne voit pas

<a id="limites"></a>

- **Un tiret n'est une puce qu'en tête de ligne** (« `- Trash 1 card` », ST07-010, ST07-015 : un `bullet` dont le
  texte reste `-`) ; ailleurs, un tiret isolé reste `unknown` (aucune carte n'en imprime) et un tiret collé à des
  chiffres reste le signe d'un `number`.
- **Un nom de carte n'est pas résolu** : `card_name` dit seulement que `keywords.json` ne reconnaît pas la portée. Les
  noms du corpus, les exclusions de `bracket-exclusions.json` et le reste se séparent à la résolution (⚖️ E4-6) ; la
  mesure les sépare déjà pour se comparer au recensement.
- **Une note entre parenthèses n'est pas écartée** : ses jetons sont rendus comme les autres (⚖️ E4-5 se décide au
  segmenteur).
- **Une virgule ou un point dans un nombre** (`1,000`) couperait le nombre en deux ; le corpus anglais n'en imprime pas.

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/lexer-measure.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/lexer-measure.php --json     # la même chose, en JSON
```

La mesure lexe chaque section de la face anglaise du corpus suivi, puis les sections que le recensement lit sur le
cache anglais (`var/onepiece/onepiece-cardlist-cache-en/`, sans réseau), avec la règle d'en-tête du recensement, pour
s'y comparer. Ses chiffres sont publiés dans
[la fiche E4/2.1](../../../../../docs/tasks/one-piece/E4-compilateur/2.1-onepiecetextlexer.md#mesures-e4-2-1).
