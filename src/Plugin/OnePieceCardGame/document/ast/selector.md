# Le parseur de sélecteurs du compilateur du texte One Piece

Le parseur de sélecteurs lit un **groupe nominal** du texte de carte (« up to 1 of your opponent's Characters with a
cost of 4 or less ») et en rend un nœud `Selector` au format exact de [`schema.md`](schema.md) — tous les champs
présents, à `null` ou `[]`. Il est pur — ni base, ni horloge — et la même étendue rend la même lecture, à l'octet.

| fichier | rôle |
|---|---|
| `Ast/Selector/OnePieceSelectorParser.php` | `parse(jetons, préfixe, rôle, section, langue)` → `ParsedSelector` ; `opens(jetons, langue)` |
| `Ast/Selector/ParsedSelector.php` | la lecture rendue : ce que l'étendue ouvre, les jetons consommés, le nœud, la zone et sa direction, l'anaphore |
| `Ast/Selector/SelectorReading.php` | ce qu'une étendue ouvre : `selection`, `count`, `zone`, `determiner`, `filter`, `none` |
| `Ast/Selector/SelectorReader.php` | les étapes d'une lecture, dans leur ordre |
| `Ast/Selector/FilterReader.php`, `FilterValues.php` | les filtres et leur valeur |
| `Ast/Selector/ZoneReader.php` | une zone, partie d'un groupe ou groupe à elle seule |
| `Ast/Selector/FilterAlternative.php`, `CardValueReader.php`, `PastEventReader.php`, `RelativeClause.php` | l'alternative entre deux caractéristiques, la valeur lue sur d'autres cartes, le fait passé, la relative (E4/2.3.2) |
| `Ast/Selector/SelectorForms.php` | les formes du lexique, compilées une fois par langue, lues sur les jetons |
| `Ast/Selector/SelectorGrammar.php`, `SelectorVocabulary.php` | ce que le parseur lit des dictionnaires et du lexique d'une langue |
| `tools/onepiece/ast/selector-measure.php` | la mesure sur le corpus suivi |

**Aucun mot d'une langue n'est écrit dans le code.** Chaque partie est une forme du lexique
(`OnePieceLexicon::table(langue)`, [`lexicon.md`](lexicon.md)), lue par la lecture de référence de la notation
(`LexiconFormPattern`) sur le texte des jetons ; une forme ne compte que si elle commence et finit sur une frontière de
jeton. Parmi les formes possibles, la plus longue gagne ; à longueur égale, celle qui imprime le plus de caractères.
Ce que les dictionnaires rangent (une quantité, un propriétaire, une catégorie, un filtre, un comparateur, une zone,
une position, un ordre, une direction, un état) vient de `selector.json`, `zones.json` et `card-states.json`. La
**coordination** de deux valeurs est la forme d'un mot du connecteur `or` (`connectors.json`) ; la **négation** d'un
filtre est le repli `negation` du lexique (`without`, `without a`, `without an`), que le parseur ne lit que devant un
filtre.

## Les parties, dans leur ordre

<a id="parties"></a>

Le parseur lit des **parties**, jamais un groupe entier comme une forme :

1. **la quantité** — `up to {n}`, `up to {n} of`, `{n}`, `{n} of`, `all of`, `any number of`, `each of`,
   `up to a total of {n}`… ; un mot imprimé à la place d'un nombre porte sa valeur dans le lexique (`one`, `one of`
   valent 1, `no` vaut 0 — « you have no other [Cavendish] Characters »). Après un nombre nu, un comparateur (`or less`, `or more`) fait du groupe un **compte**
   (`count`) : la quantité porte son comparateur, `quantity.source` le couvre (« 2 or less ») ;
2. **le propriétaire** ou le déterminant — `your`, `your opponent's`, `this`, `the`, `a`, `that`, `their`, `the
   owner's`… ; un propriétaire imprimé **avant** la quantité est suivi d'elle (« your 1 active Leader », « the 1
   Character ») ;
   Après l'article défini, le **participe passé** d'un verbe (une forme du repli `past_participle` d'une entrée
   d'`instructions` ou d'un mot-clef de rôle `instruction`) que suit une catégorie fait du groupe une **anaphore par
   participe** (« the revealed card », « The selected Character ») : voir [la frontière](#frontiere) ;
3. **les épithètes**, des filtres imprimés avant la catégorie — une forme qui s'ouvre sur une valeur (`{type} type`,
   `{type} or {type} type`, `{name}`, une couleur, `{attribute} attribute`), un état (`rested`, `active`, `face-up`),
   `other` ;
4. **la catégorie**, ou deux catégories coordonnées en une **composition** déclarée de `selector.json`
   (`Leader or Stage cards` → `leader`, `stage_card`). Quand la paire lue n'est pas déclarée, le nom qui ferme la
   seconde est lu aussi avec la première (`Character or Stage card` : `Character card` ou `Stage card`) ; une paire
   qui reste non déclarée est rendue avec ses deux catégories et `resolved: false`. Un joueur (`you`, `your opponent`)
   est une catégorie, `self_player` ou `opponent_player`, sans propriétaire ;
5. **les compléments**, des filtres imprimés après la catégorie — un nom de carte imprimé juste après elle (« your
   Leader [Shirahoshi] », « the Character [Captain John] », le filtre `name` du groupe), puis une forme qui s'ouvre
   sur un mot imprimé (`with a cost of {n}`, `and {n} power`, `other than`, `with a type including {quote}`,
   `Counter`) et un mot-clef entre crochets ; jamais un état, qui après la catégorie appartient à l'instruction
   (« set … as active »). Deux compléments joints par la **conjonction** — la forme d'un mot du connecteur `and`
   (`connectors.json`) — sont deux filtres, tous deux requis, ce que dit `Selector.filters` (« with 4000 base power
   and the {Big Mom Pirates} type ») ;
6. **la zone**, une direction (`from`, `to`, `at`, `back in`, `in`, `on`), une position (`the top of`), un
   propriétaire, la zone, puis un ordre (`in any order`). Deux propriétaires joints par la coordination (« your or
   your opponent's Life cards ») font la zone de l'un ou l'autre joueur, que les deux joueurs d'un Duel épuisent :
   `owner: null`, comme l'article défini, la `source` couvrant les deux. Après une zone **où se trouve** le groupe
   (`location` : « in your hand »), les compléments se lisent encore : « All Character cards in your hand **without a
   Counter** » (`OP17-063`) porte le filtre comme s'il précédait la zone. Après une zone **d'où vient** le groupe
   (`source`, E4/5.1.11) aussi : « Play up to 1 {Shandian Warrior} type Character card from your hand **with a cost
   equal to or less than the number of DON!! cards on your field** » (`OP08-098`) — la zone reste celle de
   l'instruction, le filtre celui de la carte jouée.

7. **la relative** <a id="relative"></a>, une forme d'un prédicat qui s'ouvre sur une forme du démonstratif (`that has`,
   `that is` — les `overlaps` du lexique) : ce qu'elle dit est un **filtre** du groupe, sa source la relative entière
   (« a [Blocker] Character that has 2000 or less power », « … from your hand that is a different color than the
   returned Character » — après une zone `source`, la source du nœud s'arrête avant la zone). Une relative qu'aucun
   filtre ne lit (« that has 2 or more DON!! cards given ») reste au groupe, dans `_unparsed`, jusqu'au premier mot qui
   ouvre un prédicat, une durée, un connecteur (un comparateur n'en est pas un) ou un verbe, ou à une ponctuation ; le
   groupe est non résolu, et l'appelant ne prend pas son prédicat pour celui de la clause. Une relative qu'aucun filtre
   n'ouvre mais qu'un comparateur et un compte suivent **borne le filtre d'avant** (E4/5.1.11) : « with a cost of 3 or
   more **that is equal to or less than the number of DON!! cards on your opponent's field** » (`OP08-062`) — une
   carte n'est jamais égale à un nombre, son coût l'est : un second filtre de la même caractéristique, comparé au
   `Count`. Seulement après un filtre comparé à un nombre.

Un nom de carte entre crochets lu en épithète et que rien ne suit est la **tête** du groupe (« up to 1 [Enel] with a
cost of 7 or less ») : aucune catégorie n'est imprimée, aucune n'est inventée. Un possessif (`your Leader's`) ferme le
groupe : ce qu'il possède est à l'appelant (`ParsedSelector::$possessive`), sauf un effet
([plus bas](#non-resolu)).

## Les filtres

<a id="filtres"></a>

Chaque filtre porte sa caractéristique, son comparateur, sa valeur, `valueMax`, `negated` et sa `source`. La valeur
vient d'un **jeton**, jamais d'un mot : un nombre (`number`), un type (`type` → `Reference` de sorte `type`), un nom
(`card_name` → `Reference` de sorte `name`), un texte entre guillemets (`quote`, pour `type_including`), un état
(l'entrée de `card-states.json`), un mot-clef (un jeton `keyword` à la place de `{name}` : `has_keyword`). Une
`Reference` a toujours `target: null` : la résolution contre le corpus est l'affaire de l'assembleur (E4/3.1).

- un filtre de nombre (`cost`, `base_cost`, `power`, `base_power`, `counter_symbol`) sans comparateur imprimé est
  `equal` ; « {n} cost » se lit aussi AVANT la catégorie (« your opponent's **0 cost** Characters », `OP14-083`,
  lexique 1.23), comme « {n} power » ; la puissance s'imprime aussi « with a power of {n} » (`OP15-003`, lexique 1.24),
  comme la puissance de base « with a base power of {n} » ; `counter_symbol`, la valeur d'un Contre (2.10.3), n'a de forme que celle qui
  **nomme** la caractéristique d'une valeur fixée, que ce parseur ne lit pas ([`lexicon.md`](lexicon.md#caracteristiques)) ;
- **`multicolored`** (2.3.6) : une carte d'au moins deux couleurs, un filtre sans valeur (« If your Leader is
  **multicolored** », objet seul d'une condition ; « [Boa Hancock] or multicolored », une branche d'un `FilterAny`) ; « Your **monocolored** Leader » (`OP17-005`) est
  ce filtre nié, lu devant la catégorie (lexique 1.26) ;
  `with a cost of {n} to {m}` et `with {n} to {m} power` (lexique 1.15) sont les formes composées que le lexique
  déclare, `between` avec `valueMax` ; « with a base power of {n} » est une forme de `base_power` (lexique 1.15) ;
- deux noms ou deux types joints par la coordination sont **une** valeur `{any: […]}`, comme trois noms qu'une forme
  liste (`{name}, {name}, or {name}`, « [King], [Queen], or [Jack] », lexique 1.9 ; `{name}, {name} or {name}`, sans
  virgule devant « or », lexique 1.22) ; `both the {type} and
  {type} types` donne un filtre par type, tous requis ;
- **`other_than` sans valeur (`null`) veut toujours dire « autre que la carte qui porte l'effet »** — « other than this
  Character », « other Characters », « no other [Fossa] » ; le moteur le lit ainsi, jamais comme une valeur manquante ;
- `other than` suivi d'un nom prend ce nom ; suivi de `this` et d'une catégorie, il exclut la carte qui porte l'effet
  (valeur `null`). La forme **elliptique** `other` — celle qu'une autre forme de la même entrée prolonge — devant un
  nom exclut la carte qui porte l'effet et laisse le nom au groupe : « no other [Fossa] » est une carte nommée ainsi
  autre que celle-ci (`other_than` à `null`, puis `name`), jamais une carte autre que [Fossa] ;
- une **couleur** et un **attribut** prennent la valeur de `OnePieceColor` / `OnePieceAttribute` à laquelle la
  variable du lexique mène leur mot (`values` : `red` → `{color: rouge}`, `<Slash>` → `{attribute: tranche}`) ; un mot
  que la table ne mène à rien laisse le filtre `resolved: false`, sans valeur ;
- un **mot-clef** se lit entre crochets (`[Blocker] Characters`, `with [Blocker]`) ou derrière `with a` / `and a`
  (formes de `selector:has_keyword`) ; des crochets qui y tiennent un nom de carte laissent le filtre non résolu ;
- **l'alternative entre deux caractéristiques** (E4/2.3.2, ⚖️ E4-16) — deux filtres joints par la coordination :
  deux compléments (« with a cost of 0 or with a cost of 8 or more », « with the {Cross Guild} type or a type including
  "Baroque Works" »), deux épithètes devant la catégorie (« [Megalo] or {Neptunian} type cards », « {Muggy Kingdom}
  type or <Slash> attribute Character card »), deux valeurs d'attribut d'une même forme (« with the <Special> or
  <Wisdom> attribute ») ou une catégorie imprimée deux fois, une épithète avant la première et un complément après la
  seconde (« {Land of Wano} type card or card with a type including … ») — est un `FilterAny` : la carte remplit au
  moins un des filtres. <a id="seconde-valeur"></a>Une **seconde valeur** sans sa forme (« with a cost of 3 **or 4** »,
  `P-084`, E4/5.1.27) — après un filtre comparable `equal`, la coordination et un nombre nu qu'aucun comparateur ne
  suit — est la même alternative, deux filtres `equal`. Seulement quand UN filtre suit la coordination ; avant la catégorie, seulement quand une
  catégorie suit ; une alternative qui tient un nom de carte n'est résolue que devant `card` (« [Portgas.D.Ace] or red
  Event » : Ace n'est pas un Événement) ; après la catégorie, un nom de carte n'ouvre la seconde branche que devant
  `card` aussi (« up to 1 card with a type including "Whitebeard Pirates" **or [Monkey.D.Luffy]** », `OP08-053`, E4/5.1.11 ;
  « {Neptunian} type card or [Shirahoshi] », `OP11-036`) ; <a id="complement-partage"></a>une catégorie imprimée deux
  fois avec un complément de plus après la seconde branche le donne aux deux (ADR 0268, E4/5.1.23) : « {Cross Guild}
  type Character card or Character card with a type including "Baroque Works" **with a cost of 5 or less** »
  (`OP09-046`, `OP09-056`, `OP17-007`) — l'alternative des deux caractéristiques, et le complément filtre du groupe à
  côté d'elle ; non lue quand la première branche imprime deux caractéristiques, ou quand le complément est d'une
  caractéristique qu'une branche imprime elle-même. Un filtre lu seul (`filter`) n'en lit aucune :
  `ConditionLeaf.object` ne porte pas de `FilterAny` ;
- <a id="conjonction-sous-all"></a>**la conjonction sous `all`** (ADR 0268, E4/5.1.23) : « all of your [San-Gorou]
  **and** [Sanji] Characters » (`ST26-001`, `ST30-001`) est chaque carte de l'un ou l'autre nom — un filtre `name` dont
  la valeur est l'alternative des deux, comme « [A] or [B] » ; deux caractéristiques différentes (« all of your
  [Donquixote Rosinante] and {Heart Pirates} type Characters », `OP12-073`) font un `FilterAny`. La quantité, le
  possessif et la catégorie imprimés une fois valent pour les deux. Seulement parmi les épithètes et sous `all` :
  ailleurs (« if you have [A] and [B] Characters ») `and` demande deux cartes. **Deux catégories au pluriel jointes
  par `and`**, sans quantité (« your {Supernovas} or {Navy} type **Leaders and Characters** », `ST02-014`), sont les
  deux catégories d'une composition déclarée, comme jointes par `or` — le pluriel nu dit chaque carte ;
- **« the other »** (E4/5.1.11) : après l'article défini, `other` elliptique n'est jamais l'exclusion de la carte
  elle-même (`other_than` sans valeur) — « give 1 Character −3000 power and **the other** −2000 power » (`OP08-118`)
  désigne la carte qu'une instruction d'avant n'a pas prise : le filtre reste non résolu (`split_selection`) ;
  « no **other** [Black Maria] Characters » garde sa lecture ;
- **une valeur lue sur d'autres cartes**, le `CardValue` (E4/2.3.2, ⚖️ E4-18) : `other than` suivi d'un groupe qui
  s'ouvre sur un propriétaire (« other than your [Kurozumi Semimaru] », « other than the Character [Eustass"Captain"Kid] »
  — les cartes exclues), et une forme de couleur ou d'attribut qui n'imprime aucune valeur suivie d'un groupe (« a
  different color than the returned Character », le repli `negation` lisant « a different ») ; le groupe est lu par un
  lecteur à lui, nommé d'après celui qui le tient (`t0.i0.target.of`, puis `.of2`) ;
- <a id="total"></a>**une somme sur la sélection** (`SelectionTotal`, schéma 1.8, ADR 0227) : une forme marquée
  `total` au lexique (« with a total cost of {n} », « with a total power of {n} ») se lit comme un filtre, que le groupe
  met à part en `Selector.total` — la caractéristique additionnée sur les cartes choisies (8.4.4). La quantité imprimée
  reste la sienne (« up to 2 of … », `OP09-018`) ; un pluriel nu sous une somme est un choix du joueur, la quantité
  `chosen` implicite ([ADR 0229](../../../../../docs/adr/0229-un-cout-total-sans-quantite-imprimee-one-piece-le-joueur-choisit-les-cartes.md),
  `OP17-119`) ; toute autre absence de quantité, ou deux sommes, laissent le texte non lu. Une zone `field` sous des
  DON!! (« DON!! cards on your field ») est le terrain entier, DON!! données comprises
  ([ADR 0230](../../../../../docs/adr/0230-les-don-du-terrain-one-piece-comprennent-les-don-donnees.md)) ;
- <a id="compte"></a>**un filtre comparé à un compte** (E4/5.1.8, lexique 1.14, [ADR 0234](../../../../../docs/adr/0234-le-lexique-du-compilateur-one-piece-1-14-un-filtre-compare-a-un-compte-more-than-et-neuf-familles.md)) :
  une forme d'un filtre comparable qui n'imprime aucun nombre (« with a cost ») n'est un filtre que si un comparateur
  et une forme de `values:count` la suivent (« with a cost **equal to or less than the number of** your opponent's Life
  cards ») ; la valeur est le `Count` du groupe qui suit, lu par un lecteur à lui (`t0.i0.target.count`), `divisor` et
  `multiplier` 1. Seul compte un groupe qui nomme une catégorie, sans quantité, lu en entier ; « the total of **your
  and your opponent's** Life cards » est le compte du premier joueur, celui du second AJOUTÉ (`Count.plus`, schéma 1.9,
  [plus bas](#deux-joueurs)) ; une zone d'origine
  que le groupe compté prendrait (« … on your field from your hand ») reste au groupe qui le tient. Un **joueur**
  imprimé avant le marqueur (« equal to or less than **your number of** Life cards », `OP08-102`, lexique 1.17 :
  « number of ») est le propriétaire du groupe compté ; sans joueur, le marqueur s'ouvre sur l'article défini ;
- <a id="don-donnees-a"></a>**un filtre comparé aux DON!! données à une carte** (`GivenDonValue`, E4/5.1.28, lexique
  1.31, ADR 0274) : « If the chosen Character has **a cost equal to the number of DON!! cards given to it** »
  (`OP15-031`) — après le comparateur et le marqueur `values:count`, un groupe de seules DON!!, l'état `given`, la
  destination et un groupe lu comme une sélection : la valeur est un `CardValue` de `characteristic` `given_don` sur ce
  groupe (toutes les DON!! que la carte porte), pas un `Count` des DON!! d'un terrain. Lu seul comme objet d'une
  condition, le filtre n'a pas de groupe qui le tienne : son `of` est nommé `{feuille}.object.of`, et un pronom y est une
  anaphore de la feuille, que la portée de l'instruction résout (« it », le Personnage choisi) ;
- **une forme `compound`** porte son comparateur : `with a cost of {n} to {m}`, `with {n} to {m} power` (`between`), `{n} or less power`,
  `{n} or more power`, `with {n} or more power` (le comparateur imprimé entre le nombre et « power ») ;
- **le fait passé** <a id="fait-passe"></a> (E4/2.3.2, ⚖️ E4-15) : un participe passé puis une forme de
  `selector:past_event` (« played on this turn », après le `was` qui reste le prédicat `is` de la condition) est le
  filtre `past_event`, lu seul (`filter`) ; sa valeur porte le verbe du participe, `object` et `cause` à `null`, et la
  durée dont une forme finit comme la sienne après le premier mot (`on this turn`, `during this turn`) — sans telle
  durée, le filtre est non résolu ;
- un filtre derrière un marqueur du repli `negation` (« without a Counter », « without [Blocker] ») est ce filtre,
  `negated: true`.

**Les formes de `values.json` ne sont pas des formes du groupe** : un compte, « additional », « also », un compte de
noms distincts se lisent autour d'un groupe, par le parseur d'instructions — jamais une partie que ce parseur attend,
ni un mot qui l'arrête ; seul le compte qu'un filtre compare ([ci-dessus](#compte)) se lit ici, après le comparateur.

## Les lectures

<a id="lectures"></a>

L'étendue reçue **commence** au groupe ; le parseur dit ce qu'elle ouvre, et l'appelant reprend au jeton
`ParsedSelector::$consumed` :

| lecture | ce que c'est | nœud |
|---|---|---|
| `selection` | un groupe qui désigne des cartes ou un joueur | `Selector` |
| `count` | un **compte** : la quantité porte un comparateur (« 2 or less Life cards ») — l'objet d'une condition, jamais des cartes à choisir | `Selector` |
| `zone` | une zone seule (« your hand », « from the top of your deck ») | aucun ; `zone` et `direction` |
| `determiner` | un déterminant ou le possessif d'un joueur qui n'ouvre aucun groupe de cartes (« your opponent's » devant `turn`, `next End Phase` ; « this » devant `turn`) | aucun ; `owner` |
| `filter` | un filtre en tête, plus long que toute quantité ou tout propriétaire au même endroit (« the {Navy} type », « 7000 power or more » après `has`), ou un fait passé (« played on this turn » après `was`) | aucun ; `filters` |
| `none` | l'étendue n'ouvre pas de groupe : rien n'est consommé | aucun |

## Les ambiguïtés et leur critère

<a id="ambiguites"></a>

Le critère est **la position dans le groupe**, jamais le silence :

- **`Life cards`** (`selector:life_card` ou `zones:life_zone`) et **`rest`** (`instructions:rest` ou
  `selector:rest_of_cards`) sont la **catégorie** quand une partie du groupe les précède (« your Life cards », « 2 or
  less Life cards », « the rest ») ; en tête de l'étendue, **`Life cards` est encore la catégorie** (E4/5.1.1) : la zone
  ne se lit qu'après une direction, une position ou un propriétaire de zone, qui n'ouvrent jamais l'étendue d'un groupe
  (« you cannot add **Life cards** to your hand », `OP02-004`) ; `rest`, dont l'autre candidat est un verbe, reste
  `none` et rend les deux candidats (`ParsedSelector::$candidates`) — `rest` y est le verbe ;
- **`Life cards`** et **`trash`** sont la **zone** après une direction, une position ou un propriétaire de zone
  (« to the top of your Life cards », « from your trash ») ;
- **une préposition** n'est celle d'une zone que si une zone la suit : « to your Leader » n'est pas lu, l'appelant le
  reçoit ;
- **`your opponent's`** seul, devant ce qu'aucune catégorie ne nomme, est un `determiner` ; devant une zone
  (« your opponent's hand »), une `zone` ;
- **un nombre nu** sans catégorie n'ouvre rien (« 7000 power », « is 4 or more »).

## Ce qui est sauté, et ce qui est rendu non résolu

<a id="non-resolu"></a>

Rien n'est deviné. Deux mots au plus peuvent être **sautés** devant un filtre — le premier n'ouvrant aucune forme hors
d'un connecteur, le second au plus un déterminant (« with both the {T} type », « or with a cost of 8 or more ») —, et
deux mots au plus devant la catégorie quand aucune épithète n'est lue (« the number of DON!! cards », « up to 1
additional DON!! card »). Le texte sauté est rendu dans `_unparsed`, le nœud est `resolved: false`, et le filtre qui le
suit aussi, puisque le mot sauté peut être sa négation. Un groupe sans catégorie après une quantité ou une épithète est
rendu `resolved: false` avec ce qu'il a lu. Un nœud `resolved: true` n'a jamais de `_unparsed` de la main du parseur.

Un filtre en tête de l'étendue n'est lu seul que s'il s'ouvre sur un mot imprimé, ou s'il compare un nombre (« has
7000 power or more ») ; toute autre épithète en tête ouvre un groupe (« [Koala] or [Monkey.D.Luffy] »).

**Ce qu'un possessif possède**, quand c'est un effet (« this card's [Main] effect », « your opponent's Character's
effect ») : le schéma 1.2 l'écrit `CardEffect` ([`schema.md`](schema.md#montee-1-2)), que le lecteur d'un verbe
produit depuis la E4/2.4.2 ([`instruction.md`](instruction.md#effet)) — ce parseur dit seulement ce que le groupe possède
(`ParsedSelector::$effect` : le mot-clef de fenêtre, s'il est seul, la source du possesseur sans son suffixe). Rien
n'est forcé ici — les mots possédés vont dans `_unparsed`, le groupe est `resolved: false` et n'est plus possessif ; la mesure les compte à part. Ce qui n'est pas un effet (« your Leader's base power », « the opponent's Character ») reste à l'appelant.

## La montée 1.9 — deux descriptions, des cartes distinctes, trois filtres, l'ordre choisi

<a id="alternative-de-descriptions"></a>

**Deux descriptions d'un même groupe** (`GroupAlternative`, schéma 1.9, ADR 0281) : « up to 1 **[Portgas.D.Ace] or red
Event** », « up to 1 of your opponent's **Characters with a cost of 0 or your opponent's Stages with a cost of 3 or
less** » — deux groupes que le coordinateur joint, chacun avec sa catégorie, sont UN sélecteur dont `any` porte une
branche par description (`{id}.any0`, `{id}.any1`) ; `categories` et `filters` du groupe restent vides. Lu seulement là
où la lecture simple du groupe échoue, ou s'arrête juste devant le coordinateur et qu'une description sans quantité à
elle suit. **La quantité est celle du groupe** : imprimée une fois devant la première, ou la même sur les deux ; deux
descriptions qui impriment chacune la sienne sont deux groupes (`alternative`, une représentation à décider). **Deux
descriptions d'une même catégorie** restent deux filtres d'elle (`FilterAny`, E4/5.1.4). **Une précision imprimée une
fois** va sur chaque branche qui peut la porter (ADR 0268) : le possessif imprimé devant la première est celui de la
seconde quand elle n'en imprime pas ; un complément imprimé après le nom de la seconde (après son nom de carte quand
elle n'a pas de catégorie) est celui de la première quand elle n'imprime pas cette caractéristique — jamais dans la
carte elle-même (`this`), et jamais un coût, une puissance ou un Contre dans une branche de DON!! seules (ADR 0278).
**Deux catégories jointes en une composition dont l'une est `don_card`**, suivies d'un complément qu'une carte DON!!
ne porte pas (un coût, une puissance, un Contre) : « rest up to 1 of your opponent's **DON!! cards or Characters with a
cost of 4 or less** » — le groupe lu est écrit en `any` (`GroupAlternative::donBranches()`), une branche par catégorie
dans l'ordre imprimé, la branche DON!! sans ce complément, l'autre avec ; le propriétaire sur chaque branche, la
quantité sur le groupe, la source de chaque branche celle de la coordination (ADR 0278). Un état qu'une DON!! porte
(« rested Character or DON!! cards ») reste celui du groupe, et deux catégories dont aucune n'est `don_card` gardent leur
écriture, le complément valant pour les deux (ADR 0268). Le rôle `recipient` n'est jamais lu ainsi : deux destinataires
chacun avec sa quantité sont `Selector.oneOf` ([plus bas](#une-des-branches)).

<a id="distinct"></a>

**Des cartes choisies distinctes** (`SelectionDistinct`, schéma 1.9) : une forme d'une entrée de `values.json` de
`kind` `distinct` (« with different card names », « and different card names ») lue parmi les compléments du groupe,
que le groupe met à part en `Selector.distinct` — une contrainte sur l'ensemble choisi (8.4.4), comme `total`. Dans un
compte, la même forme est ce que le compte rend distinct : le lecteur de valeurs la reprend en `Count.distinct`
(schéma 1.7) et la source du groupe compté s'arrête devant elle.

<a id="filtres-1-9"></a>

**Trois filtres** (`selector.json` 1.6) : `no_base_effect` sans valeur (« with no base effect », 2.8.5) ;
`name_including`, la référence de nom résolue contre les noms qui CONTIENNENT le texte entre guillemets (« card name
includes "Ace" », 2.1.2.1 — le jumeau de `type_including`) ; `given_don`, comparable, le nombre de DON!! données à la
carte (6.5.5.1) : « with a DON!! card given » (`or_more` 1, le mot « a » valant 1), « with N or more DON!! cards given »
et la relative « that has N or more DON!! cards given ». « If you have any DON!! cards given » reste le compte de
cartes DON!! à l'état `given`.

<a id="deux-joueurs"></a>

**Les cartes de deux joueurs comptées ensemble** (`CountValueReader`, schéma 1.9) : deux propriétaires joints par la
conjonction devant le groupe compté (« the total of your and your opponent's Life cards ») — `counted` le groupe sous
le premier, sa source la coordination entière ; `plus` le groupe tel qu'imprimé, sous le second.

<a id="ordre-choisi"></a>

**Qui choisit l'ordre** (`ZoneReader`, schéma 1.9) : une forme du propriétaire `owners` imprimée juste après l'ordre
(« in any order of the owner's choosing ») est `ZoneRef.orderBy` — le propriétaire des cartes, comme 3.1.7 le dit sauf
indication contraire, ici imprimé.

<a id="zone-alternative"></a>

**Une zone alternative** (`ZoneReader`, E4/5.1.31, schéma 1.10 `ZoneRef.any`, ADR 0352, ADR 0353) : après une zone, la
conjonction `or` (le coordinateur du lexique) puis une seconde zone sans direction à elle (ou la même), qui finit le
segment ou qu'une ponctuation ou une direction suit — « from your hand **or trash** », « from your deck or trash »,
« to the owner's hand **or the bottom of their deck** ». Les deux zones sont les branches de `ZoneRef.any`, le
propriétaire de la première donné à une seconde qui n'en imprime pas ; le nœud parent n'a ni zone, ni propriétaire, ni
position, ni ordre, sa source les deux zones. **Ce qui suit la conjonction et n'est pas une zone qui finit sa clause**
(« or trash it », « or 1 [X] ») n'est pas lu ici : la clause le garde.

<a id="une-des-branches"></a>

**Un Leader OU un Personnage, chacun avec sa quantité et ses filtres** (`LeaderOrCharacter::alternative()`,
E4/5.1.31, schéma 1.10 `Selector.oneOf`) : deux groupes que la catégorie composée ne joint pas — un filtre sur le seul
Leader (« to your {Straw Hat Crew} type Leader or 1 of your Characters »), un autre propriétaire (« this Leader or 1 of
your Characters ») — sont les branches de `oneOf`, la première un Leader simple, la seconde un Personnage (ou une carte
Personnage) qui imprime sa quantité ; la préposition de destination peut être répétée devant la seconde. Pour un
destinataire, toujours ; pour la **cible** d'un verbe, seulement derrière la préposition répétée (« Change the target
of that attack to this Leader **or to** one of your … », `change_attack_target`) : « Select your Leader or 1 of your …
Characters » reste l'`Alternative` à deux options de la 1.5. `their` derrière `your` nomme quelqu'un d'autre et reste
non lu (`sameOwner()`).

<a id="carte-du-combat"></a>

**La carte d'un combat** (`BattleCard`, E4/5.1.31, schéma 1.10 `Selector.battle`) : une forme d'une entrée de
`values.json` de `kind` `battle`, imprimée devant la catégorie (« your opponent's **attacking** Leader or Character »,
`attacking_card`, 7.1.1.1) ou juste après le groupe (« the opponent's Character **you battled with** »,
`battled_card`, 7.1.5.2). Le groupe garde ses catégories et son propriétaire (« the opponent's » est une forme du
propriétaire `opponents`, lexique 1.33) ; l'événement repris est nommé par l'assembleur
([`assembler.md#evenement-du-combat`](assembler.md#evenement-du-combat)).

<a id="donnees-a-une-carte"></a>

**Les DON!! données à une carte** (`ConditionReader::holder()`, E4/5.1.31, schéma 1.10 `Selector.givenTo`, 6.5.5.1) :
« If you have any DON!! cards given **to your Leader** » — l'objet d'une condition, un groupe de seules DON!! dont l'état
`given` est imprimé APRÈS elles, puis la destination et une sélection simple et résolue : la carte à laquelle les DON!!
sont données, nommée `{objet}.holder`. L'état imprimé avant les DON!! (« Give up to 1 of your currently given DON!!
cards **to** 1 of your Characters », `EB02-009`, `OP07-001`) laisse la destination au verbe.

## La frontière avec le parseur d'instructions et l'assembleur

<a id="frontiere"></a>

- **L'anaphore** (`it`, `them`, `they` → `pronoun` ; `the rest` → `rest_of_cards` ; `that card`, `those cards` →
  déterminant `demonstrative`) est rendue avec `refersTo: null` et `ParsedSelector::$anaphora` qui dit sa sorte. Le
  schéma exige `refersTo` pour ces trois lectures : le nœud rendu n'est donc **pas encore un nœud d'artefact**.
  L'appelant, qui connaît les sélecteurs précédents, le complète par `withReferent(identifiant)`.
- **Deux formes d'anaphore, voulues** : le pronom (`it`, `them` — catégorie `pronoun`) ne dit rien de ce qu'il
  reprend ; le démonstratif (`that Character`, `those cards` — déterminant `demonstrative`) imprime une catégorie, que
  le nœud garde. Les deux portent `refersTo` vers le même genre de référent ; la catégorie du démonstratif est ce que le
  texte imprime, pas une seconde écriture du pronom.
- **Deux graphies d'un déplacement, voulues** : le possessif d'une zone est celui que le texte imprime. « … of your
  opponent's Life cards to **the owner's** hand » n'a pas d'acteur (le joueur de l'effet agit) : `from.owner`
  `opponents`, `to.owner` `owners` — le propriétaire de la carte déplacée. « **Your opponent** adds … of **their** Life
  cards to **their** hand » a un acteur : `actor` `opponent_player`, et `their` — le joueur que l'acteur désigne. Les
  deux disent la même main ; les unifier effacerait qui agit, que l'acteur porte.
- **La direction d'une zone** est rendue à côté de la zone (`$direction` : `source`, `destination`, `location`, ou
  `null` sans préposition). Une zone `location` (« on your field ») est déjà dans `Selector.zone` et dans la `source`
  du nœud ; une zone `source` ou `destination` n'y est pas : elle est consommée, rendue dans `$zone`, et l'appelant la
  range dans `Instruction.from` ou `Instruction.to`.
- **Ce que le groupe passe à l'assembleur** (E4/2.3.2), sous deux clefs qu'aucun artefact ne porte :
  `_participle` (le verbe et la source du participe d'une anaphore, `ParsedSelector::PARTICIPLE`) et `_barePlural`
  (une catégorie au pluriel sans quantité ni article, `ParsedSelector::BARE_PLURAL`). Seul l'assembleur connaît les
  instructions de l'effet et la clause : il donne son référent au participe et écrit `all` implicite au pluriel nu là où
  la clause en fait toutes les cartes ([`assembler.md`](assembler.md#anaphores), [`#pluriel-nu`](assembler.md#pluriel-nu)),
  puis retire les deux clefs.
- **Un reste que l'appelant attribue au groupe** (« 1 DON!! card placed during your DON!! Phase ») se rattache par
  `withRemainder(jetons)` : la `source` s'étend, le texte va dans `_unparsed`, la résolution ne change pas.
- **L'identifiant** du nœud est composé du préfixe et du rôle reçus (`t0.i1` et `target` → `t0.i1.target`) ; le
  préfixe doit être celui de la section (`t` pour `text`, `g` pour `trigger`).
- **Les noms et les types** sont des `Reference` à `target: null` ; l'assembleur (E4/3.1) les résout.

## Ce que le parseur ne lit pas

<a id="limites"></a>

- **Un compte qu'un filtre compare imprimé APRÈS la zone du groupe** (« … Character card from your hand with a cost
  equal to or less than the number of DON!! cards on your field », `OP08-098`) et un compte sans « the number of »
  (« equal to or less than your number of Life cards », `OP08-102`) : le texte reste dans `_unparsed`.
- **Un comparateur se lit après toute quantité qui finit sur son nombre** (`{n}`, `up to {n}`, `a total of up to
  {n}` — E4/2.3.2), jamais après `{n} of`. La forme `a total of {n}` n'est pourtant pas au lexique : entrée, elle lirait
  bien « a total of 5 or less Life cards », mais la condition « you and your opponent have a total of … » est coupée
  par le parseur d'instructions en deux feuilles, dont la seconde, « your opponent have a total of 5 or less Life
  cards », deviendrait résolue et fausse (le total est celui des deux joueurs) — mesuré sur neuf cartes
  ([fiche E4/2.3.2](../../../../../docs/tasks/one-piece/E4-compilateur/2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md#mesures-e4-2-3-2)).
- **Une forme que le lexique ne porte pas** n'est pas lue ([`lexicon.md`](lexicon.md#ce-que-le-lexique-ne-porte-pas)) ;
  la mesure les nomme.
- **Une composition non déclarée** est lue non résolue : `selector.json` déclare celles que les cartes impriment.
- **Un attribut sans mot** (OP04-042, OP06-026, ST32-001 impriment « your  attribute », l'attribut perdu à la récolte)
  laisse le filtre non résolu.
- **`or` entre une catégorie et un mot-clef** (« an Event or [Trigger] ») ou entre deux catégories qui ne sont pas une
  composition déclarée : non lu — `FilterAny` est une alternative entre deux caractéristiques d'UN groupe.
- **`and` entre deux épithètes** (« all of your [San-Gorou] and [Sanji] Characters », « [Donquixote Rosinante] and
  {Heart Pirates} type Characters ») : c'est une réunion, pas deux filtres requis ; le groupe reste non résolu.
- **« no base effect »**, **« Choose one »** (une quantité sans catégorie, `CategoryId` n'ayant rien pour une
  option) : non résolus.
- **Un participe que la position ne fait pas anaphore** : « the chosen cost » (une caractéristique, pas une
  catégorie) n'ouvre aucun groupe ; « chosen », irrégulier, n'est pas une forme du repli `past_participle`.
- **Une seconde zone** (« from your trash to your hand ») : l'appelant la lit.
- **Une note entre parenthèses** n'est pas écartée ici : c'est le segmenteur (E4/2.2).

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/selector-measure.php               # Markdown
docker compose exec -T php php tools/onepiece/ast/selector-measure.php --json        # la même chose, en JSON
docker compose exec -T php php tools/onepiece/ast/selector-measure.php --unresolved  # chaque groupe non lu entier, sur stderr
```

La mesure repère les points de départ par les formes de quantité et de propriétaire du lexique (`opens()`) : un banc,
pas la grammaire ; elle compte à part les groupes non résolus parce que leur possessif possède un effet. Ses chiffres
sont publiés dans
[la fiche E4/2.3.2](../../../../../docs/tasks/one-piece/E4-compilateur/2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md#mesures-e4-2-3-2).
