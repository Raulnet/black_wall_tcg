# Le parseur d'instructions du compilateur du texte One Piece

Le parseur d'instructions **comprend une clause** : une clause que le segmenteur a découpée
([`segmenter.md`](segmenter.md)) donne un ou plusieurs nœuds `Instruction` au format exact de [`schema.md`](schema.md)
— tous les champs présents, à `null` ou `[]` —, avec la `Condition` qui l'ouvre quand elle en porte une. Il est pur — ni
base, ni horloge — et la même clause, dans le même contexte, rend les mêmes nœuds à l'octet.

| fichier | rôle |
|---|---|
| `Ast/Instruction/OnePieceInstructionParser.php` | `parse(Clause, InstructionContext, ?SegmentPart)` → `ParsedClause` ; `condition()` ; `replaced()` |
| `Ast/Instruction/InstructionContext.php` | où la clause se lit : préfixe de l'effet, rang de la première instruction, section et son texte, langue, portée des anaphores, acteur de la clause d'avant |
| `Ast/Instruction/ParsedClause.php` | ce qui est rendu : les instructions, le contexte de la clause suivante, les anaphores sans référent, les références à résoudre, l'événement remplacé |
| `Ast/Instruction/ClauseReading.php` | le corps d'une clause, de gauche à droite |
| `Ast/Instruction/ImperativeReader.php` | **le seul lecteur d'impératif du plugin** : le verbe, la cible, les compléments |
| `Ast/Instruction/DeclarativeReader.php` | la phrase déclarative : le sujet, le prédicat, l'auxiliaire |
| `Ast/Instruction/ConditionReader.php` | la condition : feuille ou composée, l'événement d'une fenêtre |
| `Ast/Instruction/CauseReader.php` | la cause d'un verbe ou d'un événement (`in battle`, `by your opponent's effects`) |
| `Ast/Instruction/Alternative.php` | l'alternative entre deux actions ou deux groupes, une instruction-conteneur ([`#alternative`](#alternative)) |
| `Ast/Instruction/ValueReader.php` | le modificateur, son drapeau `additional` et le compte qui le suit ([`#valeurs`](#valeurs)) |
| `Ast/Instruction/CardEffectTarget.php` | l'effet d'une carte comme cible ([`#effet`](#effet)) |
| `Ast/Instruction/AnaphoraScope.php` | les sélecteurs qu'une anaphore peut reprendre, et la règle qui choisit |
| `Ast/Instruction/InstructionVocabulary.php`, `VerbForm.php`, `TokenSpan.php` | ce que les lecteurs lisent du lexique, compilé ; les jetons et leurs positions |
| `Ast/Instruction/ImperativeDraft.php`, `ReadImperative.php`, `InstructionNode.php` | l'instruction en cours de lecture, lue, et sa forme au schéma |
| `tools/onepiece/ast/instruction-measure.php` | la mesure sur le corpus suivi |

**Aucun mot d'une langue n'est écrit dans le code.** Les verbes sont les formes d'`instructions.json` et des mots-clefs
de rôle `instruction` ; les prédicats, les modificateurs, les durées, les phases et les états sont les formes de leurs
dictionnaires ; les connecteurs sont ceux de `connectors.json` ; `you may` est `selector:self_player` suivi d'un
marqueur du repli `optional` ; l'article d'un modificateur est `selector:indefinite`. Une forme que le lexique ne porte
pas n'est pas lue : le texte reste dans `_unparsed`, et la mesure le nomme. Le garde
`python3 tools/onepiece/ast/grammar-literals.py` couvre `Ast/Instruction/`.

## L'entrée et la sortie

<a id="contrat"></a>

```php
$context = new InstructionContext($prefix, $section, $sectionText, $language);   // `t1`, `text`, la face anglaise, `en`
$parsed  = $parser->parse(Clause $clause, InstructionContext $context, ?SegmentPart $header = null): ParsedClause;
$context = $parsed->next;                                                         // la clause suivante du même effet
[$node, $open] = $parser->condition(array $tokens, string $id, InstructionContext $context);  // une condition seule
$replaces      = $parser->replaced(array $tokens, string $id, InstructionContext $context);   // l'événement remplacé
$split         = $parser->conditionedReplaced(array $tokens, string $prefix, InstructionContext $context); // condition, événement
```

- Les instructions d'une clause sont `{prefix}.i{n}`, `n` comptant depuis `InstructionContext::$first` ; un sélecteur
  sous elles `{…}.target`, `{…}.recipient` ; la condition `{…}.c`, son sujet `{…}.c.subject`, son objet `{…}.c.object`,
  les opérandes d'une composée `{…}.c.c0`, `{…}.c.c1` ; l'option `k` d'une liste `{…}.o{k}.i{m}` ; l'événement remplacé
  `{prefix}.r`. Le préfixe doit ouvrir sur la lettre de la section (`t`, `g`), sinon le contexte est refusé.
- Le `source` de la première instruction part du début de la clause — sa condition, son `you may` ou son corps — et
  va jusqu'à la fin de ce qu'elle lit ; les positions sont celles de la section, en points de code, et le texte est
  coupé dans la section : une note écartée entre deux jetons y figure telle qu'imprimée.
- `ParsedClause::$next` est le contexte de la clause suivante : le rang après celles-ci, la portée grandie de leurs
  sélecteurs. L'assembleur lit les clauses d'un effet dans l'ordre, en passant ce contexte de l'une à l'autre ; il ne
  lit pas lui-même les clauses d'une option, que `parse()` lit avec la clause qui les annonce.
- `ParsedClause::$anaphora` nomme les anaphores restées sans référent, `$references` chaque `Reference` lue (un nom, un
  type) avec le sélecteur qui la porte, `$replaces` l'événement remplacé quand la clause close par `instead` l'imprime
  dans sa propre condition, et `status()` dit `resolved` (tout nœud résolu, aucun reste), `partial` (un verbe ou un
  prédicat lu, du texte ou un nœud laissé) ou `unresolved` (ni verbe ni prédicat).

## L'ordre de lecture

<a id="corps"></a>

Le corps (`Clause::body()`) se lit de gauche à droite. À chaque pas, dans cet ordre :

1. **`you may`** (ou `you can`) — l'instruction qu'il ouvre est optionnelle (8.1.2) ; en tête de clause, c'est le
   drapeau du segmenteur. Quand rien ne se lit après le marqueur (« you can only include … »), la clause se relit
   depuis lui, `can` étant alors le prédicat et l'instruction non optionnelle ;
2. **un impératif** — une forme de verbe ouvre l'étendue ([`#imperatif`](#imperatif)) ;
3. **une déclarative** — un groupe nominal, puis un prédicat ([`#declarative`](#declarative)) ;
4. **après `and`, le sujet élidé** (E4/3.1.1) — un prédicat sans sujet après une déclarative a le sujet de celle-ci
   (« This Character cannot be removed from the field by your opponent's effects **and gains [Blocker]** ») : son acteur,
   sinon sa cible, recopié sous l'identifiant de l'instruction comme l'acteur élidé ;
5. **après `and`, le verbe élidé** — un groupe nominal qu'aucun prédicat ne suit est l'objet du verbe de l'instruction
   précédente (« K.O. up to 1 … **and up to 1 of your opponent's Characters** … ») : une seconde instruction de même
   verbe, dont la source est le groupe. <a id="destination-partagee"></a>**La destination imprimée une fois après le
   second objet est celle des deux** (`SharedDestination`, E4/5.1.13) : « Place up to 1 of your opponent's Characters …
   **and** up to 1 Character … at the bottom of the owner's deck » (`EB03-021`), et de même dans un coût (« place this
   Character and 1 [Kin'emon] … from your trash at the bottom of your deck in any order », `OP10-026`) — `to` recopié
   dans la première instruction. Un verbe imprimé deux fois garde chaque destination la sienne.
   <a id="precision-partagee"></a>**Une source, un possessif ou un compte imprimés une fois valent pour les deux
   objets** (`SharedPrecision`, ADR 0268, E4/5.1.23), une fois la clause lue : la source imprimée après le dernier
   (« play up to 1 … and a cost of 4 or less and up to 1 … and a cost of 1 **from your trash** », `OP14-084` ; « Choose
   … and up to 1 … **from your trash** », `OP06-086`) est celle de chacun ; le possessif imprimé devant le premier
   (« select **your opponent's rested** Leader and up to 1 Character card », `OP07-059` ; « Place up to 1 of **your
   opponent's** Characters … and up to 1 Character … », `EB03-021` ; « Select your Leader and 1 Character »,
   `OP14-009`) est le propriétaire du second, avec les épithètes imprimées devant le premier nom quand le premier groupe
   n'imprime pas de quantité ; le compte imprimé après le second modificateur multiplie les deux (`EB04-048`). **La
   borne** : rien n'est donné à un groupe qui imprime le sien — chaque Personnage d'`OP14-084` garde SON coût —, ni à
   la carte elle-même (« place **this Character** and 1 [Kin'emon] … from your trash », `OP10-026` : this Character est
   sur le terrain), à un pronom ou une anaphore, ni depuis une instruction qui n'est pas lue en entier (« … from your
   hand **or trash** », `EB03-049`). Une **série** (« play up to 1 [Absalom], up to 1 [Dr. Hogback], and up to 1
   [Perona]**, with a cost of 4 or less** from your trash », `OP16-105`) lit après une virgule seule l'objet suivant du
   même verbe, la série ne tenant que si `and` la clôt, et le complément imprimé après une virgule derrière le dernier
   objet (`ImperativeReader::commaComplement()`) est donné, avec la source, à chaque objet de la série. **Derrière UN
   objet dont les descriptions sont jointes par `or`** (un `FilterAny`), le complément imprimé après la virgule borne le
   groupe entier, les deux descriptions (« play up to 1 {Egghead} type Character card or Character card with a
   [Trigger]**, with a cost of 5 or less** from your hand », `P-118`, E4/5.1.29 —
   `ImperativeReader::alternativeComplement()`) : la virgule ferme l'alternative comme elle ferme la série.
   <a id="fermeture-partagee"></a>**La fermeture d'une forme à trou imprimée une fois après le second objet est celle des
   deux** (`SharedClosing`, E4/5.1.14) : « set up to 1 of your {Fish-Man} or {Merfolk} type Characters **and** up to 1
   of your DON!! cards **as active** » (`OP11-021`) — la forme `set {selector} as active` lit le premier objet dans son
   trou quand `and`, une sélection entière et la fermeture le suivent, et le second, objet du verbe élidé, consomme la
   fermeture sans en faire un état ; deux `set_active`. Sans fermeture après le second objet, la forme à trou n'est pas
   lue.
   <a id="modificateur-partage"></a>**Le modificateur imprimé une fois après le second objet de `give` est celui des
   deux** (`ImperativeReader::sharedModifier()`, E4/5.1.15) : « give your opponent's Leader **and** all of their
   Characters **−1000 power during this turn** » (`OP12-018`, `OP18-020`) — le premier objet ne dit pas si `give` est
   `give_modifier` ou `give_don` ; quand `and`, une sélection entière (pas des cartes DON!!) et un modificateur le
   suivent, le modificateur et la durée lus après le second objet sont aussi ceux du premier, et le second est l'objet
   du verbe élidé ; deux `give_modifier`. Sans modificateur après le second objet, ou avec un autre complément, `give`
   reste indécis.
   <a id="second-modificateur"></a>**Un second modificateur après `and`, verbe et objet élidés, est une instruction de
   plus** (`ImperativeReader::readElidedModifier()`, E4/5.1.15) : « this Character gains +2000 power **and +5 cost** »
   (`OP12-063`) — une instruction porte un modificateur ; la seconde reprend la cible (recopiée sous son identifiant),
   le prédicat `gains` ou le verbe `give_modifier` et la durée de la première. Seulement quand la première est résolue,
   sans mot-clef donné ni cause, et que le modificateur clôt la clause — ou qu'un compte le suit et la clôt : « +1000
   power and +2 cost **for every 5 cards in your trash** » (`EB04-048`) compte pour les deux (ADR 0268), le premier
   recevant le compte de [`#precision-partagee`](#precision-partagee), multiplié par sa propre valeur.

Après une instruction :

- **`or`** (une virgule devant permise) ouvre l'option suivante d'une **alternative** quand une option entière s'ouvre
  derrière lui : l'instruction lue devient la première option d'un conteneur ([`#alternative`](#alternative)) ;
- **`if`** ouvre une condition qui court jusqu'à la fin du corps (« Draw 1 card **if you have 5 or less cards in your
  hand** ») : c'est la condition de cette instruction, dont la source s'étend sur elle ;
- **`unless`** ouvre de même l'**exception** d'une interdiction (« This Character cannot attack **unless there is a
  Character with 12000 base power or more** ») : `Instruction.unless`, identifiant `{instruction}.u`, la condition lue
  telle qu'imprimée ([`#attaque`](#attaque)) ;
- **`and`** (une virgule devant permise) ouvre l'instruction suivante, `link: and`, quand l'une des lectures 2 à 5
  s'ouvre derrière lui ;
- **une virgule seule** devant un impératif vaut `and` dans une **série** « A, B and C » (« reveal up to 1 … card, **add
  it** to your hand and place the rest … ») — seulement quand la série se ferme par `and` dans le corps, ou que la
  clause suivante de l'effet s'ouvre sur `and` ou `Then,` (le segmenteur coupe « … and place the rest » en clause à
  part) ; sinon le corps se relit sans elle et la virgule reste dans `_unparsed` ;
- **tout autre texte** reste : il va dans le `_unparsed` de la dernière instruction, qui passe `resolved: false`.

Un corps qui n'ouvre aucune instruction rend **une** instruction non résolue qui porte tout son texte dans `_unparsed`.

<a id="and"></a>

**` and ` entre deux clauses, ou dans une liste.** Le critère est **ce qui suit** : dans un groupe nominal, `and` est
au parseur de sélecteurs, qui le lit dans une forme (`Leader and Character cards`, `and a cost of {n}`, `and a
{name}`) ; après une instruction complète, `and` ouvre une instruction seulement si une instruction s'ouvre derrière —
un verbe, un sujet suivi d'un prédicat, ou l'objet d'un verbe élidé. Entre deux **compléments** d'une même instruction
(« gains [Blocker] **and** +3000 power »), `and` lie le second au premier, sans instruction nouvelle. Le connecteur
lu entre deux instructions est le `link` de la seconde.

## L'impératif

<a id="imperatif"></a>

`ImperativeReader` lit, dans cet ordre : **le verbe** (la plus longue forme, une forme à trou `{selector}` lisant son
groupe, une forme partagée — `give` — tranchée par son complément) ; **la cible**, un groupe nominal ; puis **les
compléments**, dans n'importe quel ordre et chacun une fois :

- une **zone** et sa direction (`from` → `from`, `to` / `at` → `to`) ;
- un **destinataire** — une préposition de destination suivie d'un groupe que nulle zone ne suit (« to your
  Leader ») ;
- un **modificateur** et sa valeur signée, celle du jeton nombre ; son signe doit être celui que `modifiers.json`
  donne à son identifiant, sinon l'instruction n'est pas résolue ; un article indéfini peut l'ouvrir (« have **a**
  +1000 Counter ») ;
- une **durée** de `durations.json` (8.1.4) ;
- un **état** de `card-states.json` imprimé après le groupe ou la zone (« … from your trash **rested** ») ;
- les **mots-clefs donnés** — des jetons mot-clef de rôle `effect_keyword`, joints par `and` ou une virgule
  (`grants`) ; une liste que ferme `or` (« gains [Double Attack], [Banish] **or** [Blocker] ») n'en donne qu'UN, au
  choix du joueur, et n'est pas lue : `grants` dirait tous (`alternative_grant`, E4/5.1.12) ;
- une **phase** — une préposition, le propriétaire du tour (un déterminant lu par le parseur de sélecteurs), une forme
  de `phases.json` (`PhaseRef`), `next` quand le marqueur du repli `next` l'ouvre ;
- une **cause** ([`#acteur`](#acteur)).

Une zone imprimée sans préposition à la place de la cible (« shuffle **your deck** ») est la **zone objet** (`zone`).

Un groupe de quantité nulle (« and **no** base effect ») n'est jamais l'objet d'un verbe élidé : `no` est ce qu'une
condition compte. Un groupe qui laisse un mot non lu ne l'est pas non plus (« … with 5000 to 7000 power **and the same
card name as the trashed card** », `EB02-039`) : « the same card » n'est pas une seconde cible du verbe, et le texte
reste le reste de l'instruction d'avant.

**Le double objet** d'un verbe qui peut être `give_don` (« give **this Character** **up to 2 rested DON!! cards** »,
6.5.5.1) : deux groupes sans préposition entre eux, le premier est le destinataire, le second la cible — lu seulement
quand le second nomme des cartes DON!!, la catégorie que la déclaration de `give` désigne ; sinon la lecture est celle
d'une cible ([`op-01.md`](op-01.md#corrige)).

Le parseur de coûts ([`cost.md`](cost.md#lecteur)) lit chaque action d'un coût avec ce même lecteur.

## La déclarative

<a id="declarative"></a>

`DeclarativeReader` lit **le sujet en entier** par le parseur de sélecteurs avant de chercher le prédicat — c'est le
défaut du recensement, qui coupait le sujet trop tôt. Puis :

- **un participe passé** juste après le sujet (« 1 DON!! card **placed during your DON!! Phase** is given … ») appartient
  au sujet quand un prédicat le suit dans la même phrase : il est rattaché au sujet par `ParsedSelector::withRemainder()`
  — dans sa source et son `_unparsed` —, la résolution du sujet inchangée ;
- **le prédicat** est la plus longue forme de `predicates.json` ; le sujet est la `target` ;
- **un auxiliaire** (`would`, `cannot`, `can`, `will not`) suivi d'une forme de `is` (`be`) et d'un verbe est un
  **passif** (« this Character would **be K.O.'d** » : `would` et `ko`, le sujet restant la cible) ; `is` suivi d'un
  verbe aussi ; un auxiliaire suivi d'un verbe sans `be` est un **actif** (« Your opponent cannot **activate** … ») : le
  sujet est celui qui agit, l'**acteur** ([`#acteur`](#acteur)), et l'objet devient la cible ; « also » entre
  l'auxiliaire et le verbe (« can **also** attack ») est le drapeau `also` ([`#valeurs`](#valeurs)), tout autre mot
  qu'aucun dictionnaire ne lit à cette place reste dans `_unparsed`, le verbe lu. Le drapeau ne se lève **qu'à cette place
  et en tête de « Also treat … »** (ADR 0219, réserve de Raulnet : « also » peut dire « et » ou « ou ») ;
- **`would` suivi d'un autre prédicat** que `is` ou un auxiliaire (« If you would **take damage** ») : l'événement
  remplacé est lui-même un prédicat — `would` reste le prédicat de l'instruction, le second est `replacedPredicate`
  (schéma 1.7, 8.1.3.4, 4.6) ;
- **une valeur FIXÉE** (schéma 1.7, 4.12.1) : une forme du lexique qui **nomme** une caractéristique sans la comparer
  (`characteristic` : « the base power of », « the counter of », « base power »), imprimée devant le sujet (« **The base
  power of** all of your Characters … ») ou après un sujet possessif (« your Leader's **base power** », « all of your
  [X] cards' base power »), puis le prédicat `becomes` et le nombre imprimé juste après lui : `Instruction.value`
  (`characteristic`, `value`, signé comme imprimé) ; sans `becomes` et un nombre, rien n'est lu ainsi ;
- **un état d'arrivée après une interdiction** (« … **will not become active** in your opponent's next Refresh Phase »,
  6.2.4) : après `will not` ou `cannot`, `becomes` suivi d'un état de carte n'est pas un second prédicat — l'auxiliaire
  reste le prédicat, l'état est `Instruction.state` (là où la carte arriverait), la phase nommée `Instruction.phase` ;
  sans état juste après, rien n'est lu ainsi, et `would become` reste un événement remplacé ;
- **le marqueur du repli `predicate_negation`** devant le prédicat (« do not become ») : une `Instruction` ne porte pas
  `negated`, si bien que le marqueur reste dans `_unparsed` et le nœud non résolu — jamais lu comme le positif ;
- **les compléments** sont ceux de l'impératif.

Un sujet suivi d'un verbe conjugué sans prédicat (« Your opponent **trashes** 1 card ») se lit comme l'actif : le
sujet est l'acteur.

<a id="groupes-coordonnes"></a>

**Deux groupes DIFFÉRENTS coordonnés par « and », sujets d'un même prédicat** (`DeclarativeReader::coordinated()`) :
« your [Edward.Newgate] **and** all your Characters with a type including "Whitebeard Pirates" gain +2000 power »
(`OP02-024`), « All of your [Shura] cards **and** this Character gain [Unblockable] » (`OP15-070`). Chacun subit le
prédicat : **deux instructions liées par `and`**, la seconde lue telle qu'imprimée, la première le même prédicat relu
avec le premier groupe pour sujet — le prédicat imprimé une fois est partagé, comme le sujet élidé de « … and gains
[Blocker] ». Lu seulement quand rien ne se perd : le premier groupe lu en entier et résolu (ni joueur, ni possessif, ni
anaphore, ni zone, ni caractéristique), la seconde déclarative lue en entier, son groupe imprimant **son propre**
propriétaire ou sa quantité — « your {Supernovas} or {Navy} type **Leaders and Characters** » (`ST02-014`) est une liste
dans un seul groupe — et les deux sujets différents ; « your Leader and all of your Characters », un seul groupe, est
celui de [`#leader-ou-personnage`](#leader-ou-personnage).

<a id="valeur-coordonnee"></a>**Une valeur fixée une fois pour deux groupes coordonnés** (`CoordinatedValue`, ADR 0268,
E4/5.1.23) : « All of your [Shura] cards' base power **and** this Character's base power become 6000 » (`OP15-070`,
`OP15-071`) — chaque groupe imprime sa caractéristique, le prédicat et la valeur une fois ; « Your Leader **and** this
Character's base power becomes 7000 during this turn » (`OP16-015`) — le possessif et la caractéristique imprimés une
fois, après le second. Deux `becomes`, le second lu tel qu'imprimé, le premier sa copie sur le premier groupe, avec ses
compléments (la durée) ; seulement quand le second est lu en entier et, pour une caractéristique imprimée deux fois,
la même.

**Les deux groupes sont aussi les ACTEURS d'une interdiction active** (E4/5.1.21) : « Up to 1 of your opponent's
Characters with 7000 base power or less **and** up to 1 of your opponent's Characters with 5000 base power or less cannot
attack until the end of your opponent's next End Phase » (`OP18-064`) — deux `cannot` `attack`, chaque groupe l'acteur
de son instruction, la durée lue pour chacun. Seulement quand l'instruction n'a pas de cible et que son prédicat est un
auxiliaire suivi d'un verbe : un groupe qui agit sur un autre n'est jamais partagé.

## L'acteur, la cause, la zone objet

<a id="acteur"></a>

**`target` subit toujours le verbe, `actor` l'accomplit** ([`schema.md`](schema.md#montee-1-2)) :

- **`attack` est une condition posée sur l'attaque, jamais une attaque** (décision de Raulnet : « *attack, c'est
  l'action d'attaquer une unité adverse ou le leader, et donc ces cartes donnent une condition à la réalisation de
  l'attaque* ») : l'attaque est celle que la règle définit (7.1) ; une instruction `attack` dit ce qu'une interdiction
  ou une permission en fait, et porte toujours un prédicat, `can` ou `cannot` — la carte qui attaque est l'`actor`, ce
  qu'elle attaque la `target`. Un test le tient sur le corpus entier (`SchemaOneFiveReadingsTest`) ; ses
  conditions sont dans [`#attaque`](#attaque) ;
- **l'acteur** est le sujet d'un verbe conjugué (« Your opponent trashes »), ou d'une interdiction ou d'une permission
  (« This Leader cannot attack », « you cannot play Character cards ») ; un sujet passif (« This Character cannot be
  K.O.'d ») reste la cible. Le sélecteur du sujet est renommé `{instruction}.actor`, son anaphore avec lui. Un impératif
  n'a pas d'acteur (`null`, le joueur de l'effet), **sauf** un verbe à la troisième personne (le repli
  `third_person`) après `and` : son sujet élidé est l'acteur de l'instruction d'avant, dans la clause ou à la fin de la
  clause précédente (« Your opponent trashes 1 card from their hand **and reveals** their hand » —
  `InstructionContext::$actor`) ;
- **la cause** (`CauseReader`, `causes.json`, 10.2.1.3) est un complément : `in battle` (`battle`), `in battle by` et
  son **auteur**, un sélecteur `{instruction}.cause` (« by Leaders », « by ＜Strike＞ attribute Characters ») ; `by` ou
  `using` devant un **groupe d'effet** (catégorie `effect`) est `card_effect`, le propriétaire de l'effet (`your`,
  `opponents`, `their`) en `owner` ; devant **l'effet d'une carte** (« using **a Character's** effect », « by your
  [Marshall.D.Teach] **Leader's** effect ») c'est encore `card_effect`, la carte en `Cause.of` (schéma 1.7, 10.2.1.3),
  sa source celle du possessif sans son suffixe, `owner` à `null` — le propriétaire, quand il est imprimé, est celui de
  la carte `of` (« your [X] Leader's »). « using your opponent's effect » a sa forme : `card_effect`, `owner`
  `opponents`, sans `of`, comme « by your opponent's effect ». `by` devant autre chose (« reduced by 1 », « by your opponent ») n'est pas une
  cause et n'est pas lu — le recouvrement que le lexique déclare. « using **your own** effects » est le propriétaire
  `your` (lexique 1.12, une forme de `selector:your`) ; un groupe d'effet qui porte plus que son propriétaire laisse ce
  surplus dans `_unparsed` ; **les cartes imprimées après un groupe d'effet nu**, derrière le marqueur « of » du repli
  `effect_possessor` (« by **effects of Characters without the ＜Special＞ attribute** », `OP11-005` ; « by effects of
  your opponent's Characters with 5000 base power or less », `OP14-003` ; lexique 1.20, E4/5.1.14) sont `Cause.of`, le
  propriétaire de l'effet `null` ; **une catégorie imprimée sans déterminant
  devant le nom de l'effet** (« using **Character** effects », E4/5.1.13) est `card_effect`, la catégorie en `Cause.of`,
  `owner` à `null`, comme la carte de « using a Character's effect » — seulement une catégorie nue (ni quantité, ni
  propriétaire, ni filtre) suivie d'un groupe d'effet nu ; **le Leader d'un joueur et la catégorie `character` devant
  le nom de l'effet** (« cannot be rested by **your opponent's Leader and Character effects** », `OP15-024`,
  E4/5.1.18) sont les effets de l'une ou l'autre carte : `card_effect`, le propriétaire celui du Leader, `Cause.of` la
  catégorie composée `leader_or_character` — seulement le Leader nu sous son propriétaire, `and`, puis la lecture
  ci-dessus de « Character effects » ; une autre catégorie après `and` n'est pas lue ;
- **la zone objet** d'un verbe est une zone imprimée sans préposition à la place de la cible (« shuffle your deck »,
  « reveals their hand ») : `zone`, ni `from` ni `to` (3.2.4).

## Les conditions de l'attaque et les formes longues d'un mot-clef

<a id="attaque"></a>

Une carte jouée ne peut pas attaquer durant le tour où elle a été jouée, sauf indication contraire (3.7.4) ; `[Rush]`
lève l'interdiction (10.1.1.1), `[Rush: Character]` la lève contre les Personnages adverses seulement, jamais contre le
Leader (10.1.6.1). Ce qu'une instruction `attack` ajoute à l'attaque de la règle (7.1) se lit ainsi (E4/2.4.3,
[ADR 0222](../../../../../docs/adr/0222-le-schema-cardast-one-piece-1-6-la-circonstance-l-exception-et-la-forme-longue.md)) :

- **la circonstance** (`circumstances.json`) : « This Character cannot attack a Leader **on the turn in which it is
  played** » (`OP03-004`) — `circumstance: turn_played`, un complément lu comme la durée et distinct d'elle : la
  durée dit combien de temps l'effet dure, la circonstance quand ce qu'il interdit est concerné ;
- **l'exception** : « This Character cannot attack **unless** your opponent has … » (`EB04-005`, `EB04-051`) — la
  condition après `unless`, lue telle qu'imprimée, jamais niée : l'attaque est permise quand elle est vraie ;
- **la provocation** : « your opponent cannot attack any card other than the Character [X] » (`OP01-051`, `OP17-044`)
  restreint les cibles permises à X ;
- **« any » sous une interdiction est `each`** (décidé avec Raulnet) : personne ne choisit, l'interdiction vaut pour
  chacune des cartes désignées. Le lexique déclare la forme `any` ambiguë entre `any_number` et `each`, et le prédicat
  tranche : le parseur de sélecteurs lit `any_number`, et seul `cannot` fait d'une quantité imprimée par une forme que
  `each` liste aussi un `each` (`ImperativeReader`). « any number of » n'est forme que d'`any_number` et ne bouge
  jamais ; un existentiel (« If you have any DON!! cards given », « If any of your Characters would be K.O.'d ») non
  plus.

<a id="formes-longues"></a>

**Une forme longue se compile en son mot-clef** ([ADR 0221](../../../../../docs/adr/0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md)) : « This Character **can attack
Characters on the turn in which it is played** » dit exactement ce que dit `[Rush: Character]`, son rappel imprimé mot
pour mot (`EB04-011`). L'équivalence se **déclare**, forme par forme, dans `keywords.json` (`english.longForms` : la
forme, une carte qui l'imprime hors de son rappel, son amorce, ce qui la distingue d'une voisine) et se lit par le
lexique (la forme de l'entrée `keywords:rush_character`, marquée `longForm`) ; elle ne se devine jamais. Le lecteur de
la déclarative (`DeclarativeReader`) la cherche juste après le sujet, avant tout prédicat : elle sort en mot-clef
**accordé** au sujet — prédicat `gains`, `grants` avec `longForm: true`, la source du mot-clef étant la forme —, puis
ses compléments (une durée). L'assembleur (`CarriedLongForm`) en fait le mot-clef **porté** par la carte —
`effectKeywords`, la source étant la phrase entière, plus d'instruction — quand le sujet est la carte elle-même et que
l'effet ne dit rien d'autre (permanent, sans fenêtre, condition de validité, condition, coût ni durée). Une forme qui
dit **presque** la même chose n'est pas le mot-clef : « can attack » sans « Characters » serait `[Rush]`, qu'aucune
carte n'imprime hors de son rappel ; « cannot attack a Leader on the turn … » est une interdiction dans une
circonstance. Le texte entre parenthèses d'un mot-clef est son rappel, écarté avant ce parseur : il n'est jamais lu
comme une forme longue. Le garde `onepiece:keywords:long-forms` liste les cartes qui impriment une forme déclarée et,
à part, une forme **voisine** (même amorce, autre fin) — [`README.md`](README.md#commandes).

## L'alternative

<a id="alternative"></a>

**Une alternative** (8.4.4, E4/2.4.2, `Alternative`) : « Return up to 1 Character … to the owner's hand **or place it at
the bottom of their deck** », « reveal up to 1 red Event **or up to 1 Character card with a cost of 3 or more** ». Le
joueur de l'effet applique UNE option. C'est le `choices` d'une **instruction-conteneur** — ni verbe, ni prédicat, ni
cible —, une instruction par option : la première, déjà lue, passe sous `{conteneur}.o0.i0` ; chacune après `or` est
lue sous `{conteneur}.o{k}.i0`, son lien `or`. Le conteneur prend la place de la première : son identifiant, son lien,
son `you may`. Une anaphore d'une option reprend ce que les options d'avant ont lu (« or place **it** ») : la portée
résout les options dans l'ordre (`AnaphoraScope::resolveOptions()`).

**Une option ne se lit qu'entière, et sous deux formes** — une lecture n'est jamais approchée :

- **un impératif** à sa forme de base (`place`, `add`, `rest`) qui agit sur quelque chose, une cible ou une zone
  objet ; un participe (« or rested by … ») ou une troisième personne ferme autre chose ;
- **l'objet du verbe élidé** (« … or up to 1 of … »), comme l'objet de `and`, seulement quand le groupe imprime sa
  propre quantité et lit exactement les compléments que la première option a lus.

Ne forment **pas** une alternative, et restent dans `_unparsed` : deux zones (« from your hand **or trash** »,
[`schema.md`](schema.md#dehors)) ; deux verbes pour un objet (« K.O. **or rest** up to 1 … ») ; deux groupes d'une
seule quantité (« up to 1 X **or** your opponent's Stages », « [Sanji] **or** Event card ») ; un complément imprimé une
fois après la dernière option (« … or up to 1 [Nico Robin] **from your hand** ») ; du texte laissé après la dernière
option (« Set this Character or up to 1 of your DON!! cards **as active** »). Le Leader **ou** un Personnage d'un même
joueur n'est pas une alternative mais **un** groupe ([ci-dessous](#leader-ou-personnage)).

<a id="leader-ou-personnage"></a>

**« your Leader or 1 of your Characters » est un groupe** (`LeaderOrCharacter`, E4/5.1.2) : « Give up to 1 rested DON!!
card to your Leader **or 1 of your Characters** » dit « 1 of your Leader or Character cards » — une carte choisie parmi
le Leader et les Personnages d'un même joueur, la catégorie composée `leader_or_character` que `selector.json` déclare
et que le texte imprime aussi d'un seul groupe (« Leader or Character card »). Lu ainsi, en destinataire comme en
sujet, quand le premier groupe désigne le `leader` et le second le `character` du **même** propriétaire, sans zone, avec
les **mêmes** filtres mot pour mot, et que le premier n'imprime aucune quantité (celle du second est celle du groupe :
« **1 of** your Characters ») ou la même (« **Up to 1** of your Leader with a type including "X" or **up to 1** of your
Characters with a type including "X" gains … »). **`their` reprend le propriétaire du premier groupe** quand celui-ci
est une tierce personne, l'adversaire ou le propriétaire d'une carte (`opponents`, `owners`) : « Give up to 1 rested
DON!! card to **its owner's Leader or 1 of their Characters** » (`OP15-010`, E4/5.1.18) est le groupe
`leader_or_character` du propriétaire de la DON!!, `owners` ; après `your`, `their` nomme quelqu'un d'autre et les deux
groupes ne se joignent pas.

**« your Leader and all of your Characters » est un groupe** (`LeaderOrCharacter`, E4/5.1.1, [ADR 0231](../../../../../docs/adr/0231-le-lexique-du-compilateur-one-piece-1-12-your-own-so-that-et-card-s.md)) : « **Your
Leader and all of your Characters** gain +1000 power … » (`OP02-120`) désigne chaque carte Leader ou Personnage du
joueur — la catégorie composée `leader_or_character` sous la quantité `all`. Lu en destinataire comme en sujet quand le
premier groupe désigne le `leader` sans quantité, le second **tous** (`all`) les `character` du **même** propriétaire,
sans zone, avec les **mêmes** filtres mot pour mot. Deux groupes qui diffèrent (« your [Edward.Newgate] and all your
Characters with a type including … », `OP02-024` ; « … all of your Characters that do not have a type including … »,
`OP13-064`) ne forment pas un groupe : le premier est lu par [`#groupes-coordonnes`](#groupes-coordonnes) ; le
second reste non lu, la relative valant pour les deux (ADR 0268) mais la forme « have their effects negated » n'étant
pas au lexique (`shared_relative`).

**Le même groupe imprimé deux fois sur UNE catégorie, avec deux filtres différents, est une carte de l'une ou l'autre
description** (`TwoDescriptions`, E4/5.1.4) : « Up to 1 of your {Land of Wano} type Characters **or up to 1 of your
Characters with a type including "Whitebeard Pirates"** » désigne un Personnage qui a l'une des deux caractéristiques —
le `FilterAny` (schéma 1.2) que le texte imprime aussi dans un seul groupe (« {Land of Wano} type card or card with a
type including … »). Lu quand les deux groupes ont la même catégorie, le même propriétaire, la même quantité, aucune
zone et **un** filtre chacun (une branche de `FilterAny` est un filtre, jamais une conjonction). **Un complément entre
virgules juste après le second groupe vaut pour les deux descriptions**
([ADR 0228](../../../../../docs/adr/0228-un-complement-entre-virgules-apres-deux-descriptions-one-piece-vaut-pour-les-deux.md)) :
« Up to 1 of your [Monkey.D.Luffy] Characters or up to 1 of your Characters with a type including "Whitebeard
Pirates", **with 8000 power or more,** gains [Rush] … » (`OP16-001`) est le `FilterAny` des deux descriptions et, à côté,
le filtre `power` `or_more` 8000 sur le groupe — il tient pour chaque branche. Le complément se lit en entier jusqu'à
la virgule qui le ferme, des filtres simples tous résolus ; sinon la clause reste non lue. Un complément accolé à une
description sans virgule (« with a type including … ») ne vaut que pour elle : c'est le filtre de sa branche. Le `leader` et le `character` avec deux filtres différents (« your
Leader with X or … your Characters with Y ») ne forment rien : un `FilterAny` sur `leader_or_character` laisserait
passer un Leader avec Y.

**Ce qui suit une alternative** n'en reprend aucune option une à une : une anaphore après elle (« … and add **it** to
your hand ») désigne celle qui a été appliquée — `refersTo` nomme **l'alternative** elle-même (schéma 1.5, E4/3.1.1),
quand chacune de ses options a pour cible des cartes (ni un joueur, ni l'effet d'une carte) ; sinon elle reste
ouverte. L'anaphore par participe que l'assembleur résout fait de même ([`assembler.md`](assembler.md#anaphores)). Le parseur de coûts lit l'alternative de la même
façon (« trash 1 card from your hand **or rest 1 of your DON!! cards** »).

## Les valeurs, le nom, l'effet d'une carte, quitter le terrain

<a id="valeurs"></a>

- **`additional`** (`values:additional`, `ValueReader`) : « gains **an additional** +2000 power » — le drapeau
  `Modifier.additional`, lu seulement devant un modificateur ; la source du modificateur ouvre sur le marqueur.
  Devant un groupe (« and add up to 1 **additional** DON!! card »), « additional » est le seul reste de la cible :
  l'impératif l'en retire et le marque, et l'assembleur donne à l'instruction la zone de l'instruction de même verbe
  qu'elle prolonge ([`assembler.md`](assembler.md#source-additionnelle)), ou remet le mot.
- **Le compte** (`values:for_every`, 1.3.6) : un complément d'une instruction qui a lu un modificateur chiffré. Le
  groupe qui suit le marqueur (« for every », « for each », « for each of ») est le sélecteur `{instruction}.count` ; un
  nombre imprimé en tête (« for every **2** Events », « for every **3** of your rested DON!! cards ») est le
  **diviseur** — une quantité `exactly_n` sans comparateur, ôtée du groupe, dont la source commence alors après lui —,
  sinon 1 ; la valeur imprimée du modificateur, son signe avec elle, est le **multiplicateur**. Le groupe compté doit
  finir le compte (fin, ponctuation, connecteur, durée). <a id="donnees-a"></a>**Les DON!! données à une carte**
  (E4/5.1.27, ADR 0274, 6.5.5.1) : « for every DON!! card **given to that Character** » — un groupe de DON!! seul,
  l'état `given`, la destination, puis un groupe lu en entier jusqu'à la fin du compte — est `Count.sum` `given_don`
  sur ce second groupe : toutes les DON!! que la carte porte, pas seulement celles qu'une instruction d'avant lui a
  données ; son anaphore se résout comme toute autre ([`assembler.md`](assembler.md#anaphore-entre-effets)). Une forme de `values:card_name` juste après le
  groupe (« for each of your Characters **with a different card name** ») est `Count.distinct` (schéma 1.7, 2.1) : le
  compte est celui des noms différents. **Un participe passé imprimé après le nom compté** (« for every card
  **trashed** », `OP03-001` ; « for every Character **K.O.'d** », `OP06-095`) est l'anaphore par participe du groupe
  compté : les cartes que l'instruction de ce verbe d'avant a déplacées (`refersTo`, [`assembler.md`](assembler.md#anaphores)) ;
  un participe suivi d'un complément ne finit pas le compte, sauf la **destination** du verbe (« for every 3 cards placed **at the bottom of your deck** », `OP07-091`) : portée par
  le participe, elle restreint son référent à l'instruction qui a déplacé ses cibles vers cette zone.
  <a id="compte-sur-la-quantite"></a>**Le compte sur la QUANTITÉ de la cible** (`ValueReader::quantity()`, E4/5.1.17) :
  « Draw **a card for each of** your {Neptunian} type Characters » (`EB04-011`) — sans modificateur, une cible d'UNE
  carte par l'article indéfini (son propriétaire `indefinite`, aucune quantité imprimée) ou d'un nombre nu (`exactly_n`,
  sans comparateur) prend pour quantité `exactly_n` d'un `Count` : le multiplicateur est ce nombre (1 pour l'article),
  la source de la quantité l'article ou le nombre, et le propriétaire `indefinite` tombe. Le groupe compté se lit comme
  celui d'un modificateur ; une quantité « up to 2 » ou comparée ne prend aucun compte.
- **`set_value`** (4.12.1) : « Set **the power of** up to 1 of your opponent's Characters **to 0** » — la forme
  `set {selector} to {n}` lit, en tête de son trou, une forme qui nomme la caractéristique, et le nombre de sa partie
  fermante : `Instruction.value` (schéma 1.7).
- **`also`** (`values:also`, ADR 0219) : le drapeau `Instruction.also`, l'instruction **s'ajoute** à ce que les règles
  ou la carte permettent déjà sans le remplacer — après un auxiliaire (« can **also** attack ») ou en tête de
  « **Also** treat this card's name as » ; la source ouvre sur le marqueur. **Nulle part ailleurs** : « also » peut
  aussi dire « et » ou « ou » (réserve de Raulnet) — devant un autre impératif (« and also trash … ») ou entre deux
  groupes, il reste dans `_unparsed` et le nœud non résolu.
- **`treat_name_as`** (2.1.3) : la forme `treat {selector} name as` ; le groupe possessif du trou est la carte, sa
  source sans le suffixe (« this card »), et le nom imprimé après la forme est `Instruction.name`, une `Reference` que
  l'assembleur résout. <a id="second-nom"></a>**Deux noms** (« as [Trafalgar Law] **and** [Donquixote Rosinante] »,
  `EB04-038`, E4/5.1.17) : `name` n'en porte qu'un, le second est une seconde instruction `treat_name_as`
  (`SecondName`), la carte et `also` recopiés, sa source le seul nom — jamais l'objet d'un verbe élidé ; seulement
  quand la clause ouverte par `and` imprime un nom et finit là.

<a id="effet"></a>

- **« negate the effect of … »** (8.2.1.1, lexique 1.9) : la forme `negate the effect of {selector}` (et `the effects
  of`) lit dans son trou la **carte** dont l'effet est invalidé ; la cible est un `CardEffect` — `of` ce groupe,
  `window` à `null` —, la durée imprimée son complément (« … during this turn »). L'objet d'un verbe élidé de `negate`
  (« Negate the effects of your opponent's Leader **and all of their Characters** ») en est un aussi. Une anaphore qui
  suit (« … **and K.O. it** », « **that Character** cannot attack ») reprend la carte `of`, jamais l'effet.
- **l'effet possédé, sujet d'une déclarative** (« **This Character's effect** is negated during this turn », 8.2.1.1,
  E4/5.1.9) : le prédicat dit ce qui arrive à l'effet, pas à la carte — la cible est le même `CardEffect`, `of` la carte
  qui possède l'effet, `window` à `null`. Seulement quand l'effet est simple (aucune fenêtre, ou un mot-clef de
  fenêtre) : « Your opponent's [On Play] effects are negated » (`OP09-081`, les effets d'un joueur) reste un groupe de
  catégorie `effect`.
- **L'effet d'une carte** (`CardEffectTarget`, 8.1.1) : « Activate **this card's [Main] effect** » → la cible est un
  `CardEffect` — `of`, le sélecteur de la carte (`{target}.of`, sa source sans le suffixe possessif), et `window`, le
  mot-clef de rôle `activation_window` ou `automatic_window` imprimé devant `effect`, `null` sans lui. Le parseur de
  sélecteurs dit ce que le groupe possède ([`selector.md`](selector.md#non-resolu)) ; seul un possédé **simple** se lit
  (la catégorie `effect`, et au plus un mot-clef de fenêtre devant elle). Une anaphore ne reprend jamais un
  `CardEffect` : la portée y tient la carte `of`.
- **`leave`** (4.11, « Quitter », ADR 0219) : « **removed** from the field » — le déplacement d'une carte de sa zone vers
  une autre, quelle qu'elle soit, au passif sous une interdiction ou un remplacement (« cannot be removed from the field
  by your opponent's effects », « would be removed from the field ») ; la zone quittée est le `from`, la cause celle de
  l'impératif. La forme est un **participe passé dont aucune carte n'imprime l'impératif** (`participle: true`,
  lexique 1.16) : elle se lit aussi comme l'événement subi d'une fenêtre (« when a Character **is removed from the
  field by your effect** », « when a card is removed from your opponent's Life cards »), [ci-dessous](#condition).
  <a id="zone-quittee"></a>Sa forme **active** « leave » (lexique 1.32, E4/5.1.30, ADR 0351) se lit après un
  auxiliaire comme le passif : « If this Character **would leave the field** » (`OP05-100`) — le sujet reste la cible,
  et la zone que le verbe régit **sans préposition**, lue comme une zone objet, est la zone quittée, en `from`
  (`DeclarativeReader::zoneLeft()`) : l'écriture de « would be removed from the field ».

## La condition

<a id="condition"></a>

`ConditionReader` lit l'étendue entière comme une condition. Le `if` qui l'ouvre est dans la source du nœud, pas une
partie. Une **feuille** est un sujet (un groupe nominal, un joueur compris), un prédicat, et ce que le prédicat lit du
sujet : un groupe ou un compte (« 2 or less Life cards »), ou **un** filtre (« the {X} type »). Un état imprimé après
l'objet (« any DON!! cards **given** ») est un filtre `state` de l'objet ; un état **seul** après le prédicat (« If
this Character **is rested** », « **becomes rested** ») est l'objet lui-même, ce filtre `state` ;
<a id="cause-d-un-etat"></a>après `becomes` seul, une **cause** lue en entier qui finit la feuille est `ConditionLeaf.cause` (« When this Character
becomes rested **by your opponent's Character's effect** », `OP14-070`, E4/5.1.17) — jamais après `is` : « If a
Character is rested by your effect » (`OP07-031`, `OP10-036`) est un événement imprimé comme une condition
(`window_in_clause`, ⚖️ E4-19). Un sujet possessif suivi d'une forme de
filtre qui imprime elle-même le verbe (« your Leader's **type includes** "X" ») donne le prédicat `includes` (2.4.3.1)
et ce filtre pour objet. Deux feuilles jointes par `and` ou `or` sont une **composée** ; une seconde feuille sans
prédicat ne compose pas. Ce qu'aucune feuille ne lit va dans `_unparsed` — de la feuille, ou du dernier opérande d'une
composée —, et le nœud passe non résolu. **`negated`** est lu, jamais deviné : il est vrai quand le marqueur du repli
`predicate_negation` (« don't », « do not ») ouvre le prédicat — « If you don't have [Penguin] », et « If they do
not, » où la forme de `did` s'ouvre sur lui. **Une condition d'existence** imprime son prédicat avant son sujet
(« If there is a Character with a cost of 8 or more », `there is` étant une forme de `is`) : seule la première feuille
se lit ainsi. **Après `and` ou `or`, un prédicat sans sujet a le sujet de la feuille d'avant élidé** : « When this
Leader attacks **or is attacked** » (`OP03-001`), « If your Leader is [Edward.Newgate] **or has the {Land of Wano}
type** » (`OP17-003`) — le sujet recopié sous l'identifiant de la feuille, sa source les mots qui le nomment. Pas quand
le prédicat pourrait aussi ouvrir une feuille **inversée**, son sujet imprimé après lui (« and **there are** no other
[Oars] cards », `OP15-080`). <a id="existence-sans-zone"></a>**Une telle existence, après `and`, regarde la zone
que la feuille d'avant imprime** (E4/5.1.27, ADR 0275) : quand son sujet est un groupe lu en entier sans zone ni
propriétaire et que la feuille d'avant imprime un terrain (« you have [Gecko Moria] … **on your field** »), la feuille
est l'existence, prédicat `is`, son sujet recevant ce terrain — « no other [Oars] cards » est `exactly_n` 0,
`other_than` et le nom, sur `field` `your`. Sans terrain imprimé avant, la feuille reste non lue.
<a id="groupe-indefini-apres-un-compte"></a>**Après un objet compté, un groupe indéfini élide le sujet et le prédicat**
(E4/5.1.27) : « If you have 6 or less cards in your hand **and a Character with a cost of 8 or more** » (`ST14-006`)
est une composée `and` de deux feuilles `has` au sujet recopié, chaque groupe avec sa zone ou aucune ; « a Character
with 8000 power or more and a type including … » (`OP16-005`) reste un seul groupe, que le parseur de sélecteurs lit
avant. Un prédicat
d'**un seul mot** n'ouvre jamais une existence, qui s'imprime en deux (`there is`) : « If your Leader has the {Land of
Wano} type **or is [Portgas.D.Ace]** » (`EB02-006`, `ST23-002`, E4/5.1.22) est une composée `or`, le Leader recopié en
sujet de la seconde feuille, le nom son objet. Un **état seul** ne désigne aucune carte et n'ouvre donc pas de feuille inversée :
« If your Leader has the {Dressrosa} type **and is active** » (`OP06-088`) est une conjonction de deux feuilles, le
Leader recopié en sujet de la seconde, l'état `active` son objet (4.4.1.1). **Deux noms de carte joints par `and`**
après le prédicat (E4/5.1.11) : « If you have [Kuromarimo] **and [Chess]** in your trash » (`OP08-006`) est une
conjonction de deux feuilles, le joueur et le prédicat recopiés, chaque nom l'objet de la sienne ; la zone imprimée
une fois après le second nom vaut pour les deux. Seulement quand les deux groupes ne sont que des noms : « [Portgas.D.Ace]
and [Monkey.D.Luffy] Characters with 6000 base power » (`ST30-016`) reste non lu. Le prédicat `has` lit aussi
« **a cost of** {n} » sans « with » (« If the trashed card **has a cost of 6 or more** », `OP08-096`, lexique 1.17). **Deux
filtres joints par `and`** après le prédicat (E4/5.1.12) : « If your Leader has **7000 power or more and the {Kid
Pirates} type** » (`OP09-017`) est une conjonction de deux feuilles, le sujet et le prédicat recopiés, chaque filtre
l'objet de la sienne — l'objet d'une feuille est UN filtre. **Deux sujets que `either` annonce** (le repli `either`,
lexique 1.18) : « if **either you or your opponent** has 0 Life cards » (`OP09-118`) est une composée `or` de deux
feuilles, le prédicat et son objet imprimés une fois après le second sujet et lus pour les deux ; sans `either`, « you
and your opponent have a total of … » reste `coordinated_subject`. **Un groupe compté après le connecteur**, le
sujet et le prédicat élidés (E4/5.1.13) : « if you have 7 or more DON!! cards on your field **and 5 or less cards in
your hand** » (`OP10-080`) est une conjonction de deux feuilles, le joueur et le prédicat recopiés, chaque groupe compté
l'objet de la sienne avec sa zone ; `or` de même (« 0 DON!! cards on your field **or 8 or more DON!! cards on your
field** », `ST10-002`). Seulement quand l'objet de la feuille d'avant est lui-même compté et que le second groupe, avec
sa quantité, se lit entier jusqu'à la fin de la feuille : deux quantités d'UN groupe (« 0 or 3 or more DON!! cards »,
`OP05-060`) restent `alternative_quantity`. **Une virgule devant `and`** (E4/5.1.13) joint deux feuilles comme `and`
seul : « If your Leader has the {Blackbeard Pirates} type**, and** this Character was played on this turn »
(`OP10-086`) — seulement devant une feuille ENTIÈRE, son sujet et son prédicat imprimés ; aucune lecture élidée n'est
tentée après une virgule.

**L'événement d'une fenêtre** (`ConditionLeaf.verb`, E4/2.4.1) se lit quand le prédicat ne lit rien d'autre : après
`is` (ou un auxiliaire et `be`), un participe passé que le sujet **subit** (« this Character is K.O.'d », « would be
K.O.'d ») ; sans prédicat, un verbe conjugué que le sujet **accomplit** sur un objet lu après lui (« you activate an
Event ») — un verbe sans objet (« a [Trigger] activates ») n'est pas lu, son sujet étant ce qui est activé. Puis sa
cause (« by your opponent's effect »), la zone qu'il fait quitter ou atteindre (« **from your hand** », « **to your DON!!
deck** », `ConditionLeaf.from`, `to`) et sa durée (« **during this turn** »), dans n'importe quel ordre et chacun une
fois (schéma 1.5, E4/3.1.1). Le participe est une forme repliée `past_participle`, ou une forme marquée `participle`
(« removed », 4.11 : l'événement `leave`, la zone quittée en `from`). Un prédicat qui ne lit **aucun objet** peut être
suivi de sa durée, qui clôt la feuille (« if the selected card **attacks during this turn** », `ConditionLeaf.duration` :
la durée sur laquelle l'événement est attendu). L'événement doit **clore** la feuille (fin, ponctuation, `and`, `or`) : « was played on
this turn » est un fait sur une durée — le filtre `past_event` —, pas un événement. **Après `or`, un participe
seul** est un second événement du même sujet, `is` élidé (E4/5.1.12) : « When your {Dressrosa} type Character is
removed from the field by your opponent's effect **or K.O.'d** » (`OP10-042`) est une composée `or` des événements
`leave` et `ko`, le sujet recopié ; la cause imprimée avant `or` est celle du premier seul. Pas après un auxiliaire :
« would be removed … or K.O.'d » (`OP08-045`) est un événement remplacé (`alternative_event`, lu par la E4/5.1.26 en alternative : [ci-dessous](#instructions-1-9)).
<a id="combat-et-ko"></a>**« X battles and K.O.'s Y » est UN événement** (`BattleKnockOut`, E4/5.1.22,
[ADR 0265](../../../../../docs/adr/0265-battles-and-ko-s-one-piece-est-un-seul-evenement-le-ko-par-ce-combat.md)) :
« When this Character battles and K.O.'s your opponent's Character » (`OP02-094`, `OP04-086`) se lit comme « When your
opponent's Character is K.O.'d in battle by this Character » — la feuille a pour sujet la carte mise K.O. (l'objet de
la forme active), le prédicat `is`, l'événement `ko`, la cause `battle` et pour AUTEUR (`Cause.agent`) la carte qui
combat. Seulement le prédicat `battles` juste après le sujet, `and`, le verbe `ko` conjugué et une sélection lue
entière ; un K.O. par effet pendant le combat n'est pas cet événement. Une fenêtre imprimée **deux fois**
(« when A, **or when** B ») est lue par l'assembleur ([`assembler.md`](assembler.md#fenetre-repetee)).

<a id="seulement"></a>

**« you only have X »** (`OnlyHave`, E4/5.1.15, [ADR 0262](../../../../../docs/adr/0262-les-seuls-personnages-one-piece-sur-un-terrain-sans-personnage-la-condition-est-fausse.md))
: « If you **only have** Characters with a type including "GERMA" » (`OP11-046`) s'écrit comme la forme déjà lue « If
**the only** Characters on your field **are** {Impel Down} type Characters » (`OP16-022`), pour qu'une seule règle
s'applique aux deux : le sujet `all` `character` de la zone `field` de `your` (sa quantité le marqueur du repli `only`,
sa zone les mots « you only have »), le prédicat `is`, l'objet le groupe imprimé, son pluriel nu sans quantité. Sans
Personnage, rien ne remplit la condition (« null == false »). Lu seulement après le sujet `you` seul, le repli `only`
puis la forme de `has`, l'objet une sélection de Personnages avec au moins un filtre, lue en entier jusqu'à la fin de
la feuille, sans propriétaire, zone, anaphore ni quantité imprimée. « This effect can be activated when you only have
… » derrière une fenêtre entre crochets (`OP11-043`) reste non lu : `declared_condition`.

<a id="zone-sujet"></a>

**Une ZONE sujet d'un compte** (`ZoneSubject`, E4/5.1.19) : « Then, **if your deck has 0 cards**, set up to 1 of your
Characters as active » (`OP15-022`) s'écrit comme « if you have 0 cards in your deck » — le sujet le joueur qui possède
la zone (`self_player` pour `your`, `opponent_player` pour `opponents`), le prédicat `has`, l'objet le groupe compté,
qui porte la zone (`Selector.zone`, sa source les mots qui la nomment). Lu seulement quand le sujet est une zone seule
qu'un joueur possède, suivie de la forme de `has` sans négation, puis d'un groupe lu en entier (une quantité imprimée,
ni propriétaire, ni zone, ni anaphore à lui), la feuille finissant là. « if the deck has 0 cards », une zone sans
propriétaire-joueur, n'est pas lu.

<a id="total-d-un-groupe"></a>

**« a total of N » devant UN groupe** (`GroupTotal`, E4/5.1.16, lexique 1.22) : « If you have **a total of** 2 or more
given DON!! cards » (`OP13-112`) compte les DON!! données au Leader et aux Personnages (6.5.5.1) — un seul groupe, la
feuille de « If you have 2 or more given DON!! cards », le marqueur du repli `total` dans la source de l'objet et de sa
quantité. Lu seulement après le sujet `you` SEUL et la forme de `has`, l'objet une sélection comptée lue en entier (une
quantité imprimée, ni propriétaire, ni zone, ni anaphore), la feuille finissant sur une ponctuation. Le total de deux
joueurs (« you and your opponent have a total of 4 or less Life cards », `coordinated_subject`) et de deux zones (« a
total of 4 or less cards in your Life area and hand », `combined_total`, une feuille de compte à venir) ne sont pas
lus ici.

<a id="tour"></a>

**Le tour** (`ConditionLeaf.turn`, schéma 1.8) : « … and if **it is your opponent's turn**, this Character gains +3000
power » (`OP17-119`) — la condition de [Tour adverse] (10.2.12.1) imprimée en mots. La forme entière, « it » compris, est
une forme de `keywords:opponents_turn` (`keywords:your_turn` pour « your turn ») et doit clore la feuille : la feuille
n'a ni sujet ni objet, son prédicat est `is`, son `turn` l'identifiant. Le « it » n'est jamais lu comme une anaphore.
La clause qu'ouvre « and if » porte **sa** condition, la clause d'avant n'en dépend pas
([ADR 0259](../../../../../docs/adr/0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md) :
« and if » ouvre une clause, pas une seconde action liée).

<a id="deux-comptes"></a>

**Deux comptes comparés** (`CountComparison`, schéma 1.8) : « If **the number of** DON!! cards on your field **is at
least 6 less than the number** on your opponent's field » (`EB05-033`), « … is equal to or less than the number on your
opponent's field » (`EB02-035`), « the number of your Life cards is equal to or less than the number of your opponent's
Life cards » (`OP10-114`). La feuille se lit comme « le joueur **a** ces cartes, en quantité calculée » : sujet le joueur
que le propriétaire du premier groupe — ou de sa zone — nomme, prédicat `has`, objet le premier groupe dont la quantité
est `exactly_n` comparée (`or_less`…) au `Count` du second. « at least {n} less than » (`values:fewer_by`) donne
`or_less` et `Count.offset` −n (1.3.6 : « les miennes ≤ les siennes − n »). Le second compte imprimé sans nom (« the
number on your opponent's field », « the number in your opponent's hand ») est le premier groupe compté dans la zone
imprimée. **« the same number of X … as your opponent »** (`values:same_number`, objet d'une feuille dont le sujet est
imprimé : « until you have the same number of DON!! cards on your field as your opponent ») est X, quantité `equal` le
`Count` du même groupe chez le joueur que « as » nomme. **« less X than your opponent »** (`values:fewer_than`,
lexique 1.13, [ADR 0232](../../../../../docs/adr/0232-le-lexique-du-compilateur-one-piece-1-13-less-than-et-attacked.md)) a la même forme : « If you have **less** Life cards **than** your opponent » (`OP03-108`)
est X, quantité `or_less` le `Count` des mêmes cartes du joueur que « than » nomme, `Count.offset` −1 — strictement
moins. Le second groupe n'imprimant pas de propriétaire, il prend celui de ce joueur (« your opponent's » Life cards).
Un groupe qui ne nomme aucun joueur n'est pas lu. **« more X than you »** (`values:more_than`, lexique 1.14,
[ADR 0234](../../../../../docs/adr/0234-le-lexique-du-compilateur-one-piece-1-14-un-filtre-compare-a-un-compte-more-than-et-neuf-familles.md)) en est
le pendant : « If your opponent has **more** DON!! cards on their field **than** you » (`OP05-071`) est X, quantité
`or_more` le `Count` des mêmes cartes du joueur que « than » nomme, `Count.offset` +1 — strictement plus ; la zone du
premier groupe garde le propriétaire imprimé (`their`), celle du compte prend le joueur de « than ».

## Les anaphores

<a id="anaphores"></a>

La portée (`AnaphoraScope`) tient, dans l'ordre imprimé, les cibles et les destinataires des instructions lues dans
l'effet, avec le verbe qui les a lus, et les **sujets** des conditions qui désignent des cartes (« If your Character …
would be K.O.'d, … give **that Character** … »). **La règle** :

- `the rest` (`rest_of_cards`) reprend la dernière cible d'un `look_at`, sinon d'un `reveal` — les cartes regardées
  ou révélées ;
- `it`, `them`, `they` (`pronoun`) et `that card`, `those cards` (`demonstrative`) reprennent le **dernier** sélecteur
  de la portée ; un démonstratif ne reprend jamais la carte elle-même (`this`, « this Character ») : « that
  Character » n'est pas « this Character » (E4/5.1.27, ADR 0274) ;
- un joueur (`self_player`, `opponent_player`) n'est jamais le référent d'une carte, ni un compte, ni l'objet d'une
  condition ; **un pronom ACTEUR** (« If your opponent has 9 or more cards in their hand, **they** trash 4 cards ») prend
  le dernier sélecteur de la portée, joueurs compris (E4/3.1.1) ;
- après une alternative dont chaque option a une cible de cartes, le dernier candidat est **l'alternative** ;
- un référent qui est lui-même une anaphore est suivi jusqu'au sien : `refersTo` nomme toujours un sélecteur qui
  désigne quelque chose ;
- sans candidat, l'anaphore reste ouverte (`refersTo: null`), l'instruction non résolue, et `ParsedClause::$anaphora` la
  nomme ; l'assembleur la cherche ensuite dans les effets précédents de la carte
  ([`assembler.md`](assembler.md#anaphore-entre-effets)).

La portée de l'effet est celle de l'assembleur : il la reçoit dans `ParsedClause::$next`, et y ajoute lui-même ce qu'il
place hors des clauses (`AnaphoraScope::withCondition()` pour un `Effect.condition`).

## L'instruction différée, la condition d'arrêt

<a id="instruction-differee"></a>

**Une fenêtre en tête de clause, fermée par une virgule** (`DeferredWindow`, schéma 1.8) : « Then, **at the end of
this turn,** return DON!! cards … » (`OP08-074`), « Then, **at the end of this battle,** place this Character … »
(`OP02-064`) — une fenêtre de `windows.json` qui ne lit aucune phase (6.6.1.1, 10.2.7.1) : l'instruction que la clause
donne est **différée**, `Instruction.window` sur sa première instruction. Pas la fenêtre de l'effet, qui s'est déjà
ouvert : les instructions d'avant « Then, » s'appliquent quand il se résout. Lue sur une clause sans condition.

<a id="fenetre-en-queue"></a>

**La même fenêtre imprimée en QUEUE de clause** : « Then, trash this Character **at the end of this turn**. »
(`OP03-005`), « Return this Character to the owner's hand at the end of this turn » (`OP04-009`) — une forme de fenêtre
sans phase qui court jusqu'au dernier mot du corps, après une espace. C'est le même champ, porté par la **seule**
instruction de la clause : le reste se lit sans la fenêtre, et la coupe ne tient que s'il donne une instruction, rien
en queue. « … add up to 1 DON!! card **and** set it as active at the end of this turn » (`OP13-066`) : le segmenteur
coupe la clause à « and », la fenêtre est celle de « set it as active ». Une clause de deux instructions garde sa queue
non lue : laquelle des deux attend n'est pas imprimé. La source de l'instruction s'étend sur la fenêtre, comme une
fenêtre en tête la commence ; « This effect can be activated **at the start of your turn**. » reste la déclaration
d'une fenêtre ([`assembler.md`](assembler.md#fenetre-declaree)), qui lit la fenêtre en queue comme le reste qu'elle
attendait.

<a id="until"></a>

**« until … » à la fin d'une instruction** (`connectors:until`, `Instruction.until`, schéma 1.8) : la condition qui
**arrête** une instruction répétée — « Trash cards from your hand **until you have 5 cards in your hand** »
(`OP14-054`), « … return DON!! cards from your field to your DON!! deck **until you have the same number of DON!! cards
on your field as your opponent** » (`OP08-074`) —, lue comme une condition d'en-queue (`if`, `unless`), telle
qu'imprimée (1.3.2 : déjà vraie, rien n'est fait). Jamais là où une durée s'ouvre (« until the end of your next
turn »). La cible (« DON!! cards ») garde ce qu'elle imprime, sans quantité : c'est la condition qui borne. **« so
that … »** en est une autre forme (lexique 1.12, [ADR 0231](../../../../../docs/adr/0231-le-lexique-du-compilateur-one-piece-1-12-your-own-so-that-et-card-s.md)) : « draw cards **so that you have 2 cards in
your hand** » (`OP02-069`) pioche jusqu'à ce que la main en compte deux, et rien si elle en compte déjà autant.

## Les options, le remplacement

<a id="options"></a>

**Une liste d'options** (`Clause::$options`, « Choose one: », « Apply each of the following ») est le `choices` de la
dernière instruction de la clause qui l'annonce : une liste d'instructions par option, chaque option lue dans son propre
contexte (`{instruction}.o{k}`), sa portée celle d'avant la liste. **« choose one: »** (8.4.4) choisit UNE option,
qu'aucun sélecteur ne désigne : le verbe `choose` et ses `choices` le disent, et le groupe « one » — une quantité de 1
et rien d'autre — n'est pas gardé en cible (`target: null`) ; un `choose` dont le groupe dit plus le garde.

**Une clause de remplacement** (close par `instead`, 8.1.3.4) : quand sa propre condition imprime l'événement remplacé,
`parse()` le rend dans `ParsedClause::$replaces`, instruction `{prefix}.r` au prédicat `would`, et la clause n'a plus de
condition. Quand l'événement est la condition d'en-tête de l'effet (« If this Character would be K.O.'d, … instead »),
l'assembleur l'appelle lui-même par `replaced()`, dont la source commence après le `If`. **Une condition imprimée
avant l'événement remplacé**, jointe par `and` (« If your Leader has the {The Seven Warlords of the Sea} type **and**
this Character would be removed from the field by your opponent's effect, … instead », `OP07-042`) : quand l'en-tête
entier ne se lit pas comme un seul événement, `conditionedReplaced()` cherche le premier `and` après lequel le reste
est UN événement remplacé résolu, au prédicat `would`, et avant lequel le texte est une condition résolue — la
condition va dans `Effect.condition` (`{effet}.c`), l'événement dans `Effect.replaces` (`{effet}.r`). Deux événements
joints par `or` (« would be K.O.'d or would be removed », `OP13-046`) ne sont pas une condition et restent non lus.
**Un événement remplacé imprimé comme ce qu'un joueur a** (E4/5.1.13) : « If **you have** a green Character other than
[Tashigi] **that would** be removed from the field by your opponent's effect, … instead » (`OP10-032`) se lit « your
green Character other than [Tashigi] would be removed … » — le groupe, objet de `has`, lu entier jusqu'à la relative
« that would » (une forme de `would`, lexique 1.19), puis l'événement depuis l'auxiliaire, le propriétaire du groupe
`your` (celui de « you »). Seulement quand l'en-tête se lit `has` au sujet `you` avec un reste, et que l'événement se
lit entier ; une relative qui n'est pas un événement remplacé (« that has … ») laisse l'en-tête non lu.

## La montée 1.9 — l'effet par son mot-clef, la valeur recopiée ou choisie, chaque destinataire, l'échange

<a id="effet-par-mot-clef"></a>

**L'effet désigné par son mot-clef d'effet** (`KeywordEffect`, schéma 1.9, 10.1) : le parseur de sélecteurs lit un
mot-clef entre crochets sans catégorie comme un groupe d'un seul filtre `has_keyword` ; ce groupe NU (aucune catégorie
— ou le seul mot « effect » —, aucune quantité, zone ni anaphore, un article au plus, le filtre résolu et non nié) est
le `CardEffect` de ce mot-clef : `keyword` pour un mot-clef d'effet (`blocker`, `trigger`), `window` pour un mot-clef de
fenêtre imprimé avec « effect » (« the [Main] effect of … »). Trois places : l'**objet d'un verbe** (« your opponent
cannot activate **[Blocker]** » ; « the [Blocker] **of any Character with a cost of 5 or less** », la carte lue après le
marqueur du repli `effect_possessor`, son « any » sous une interdiction lu `each` comme celui d'une cible) ; l'**objet
d'un événement** (« When your opponent activates **[Blocker]** **or an Event** » — deux feuilles `or`, le sujet et le
verbe recopiés, `eventObjectElided`) ; le **sujet** d'un événement sans objet (« When **a [Trigger]** activates » : `is`
`activate`, l'effet subissant son activation, 8.1). « without a [When Attacking] effect » est le filtre `has_keyword` nié
(lexique 1.27).

<a id="valeur-recopiee"></a>

**Une valeur recopiée** (`DeclarativeReader::copied()`, schéma 1.9, 4.9.2) : après `becomes`, la forme
`values:same_as` (« the same as »), puis un groupe lu en entier et la caractéristique qu'il porte, nommée comme celle
d'une valeur fixée — devant le groupe (« the power of … ») ou après un groupe possessif (« your Leader's base power »).
La valeur est un `CardValue` (`of` nommé `{id}.value.of`, une anaphore résolue comme toute autre) et sa
`characteristic` quand ce n'est pas celle qui est fixée. **Sans caractéristique imprimée** (« the same as your
opponent's Leader », `OP06-009`, `EB04-052`, `OP16-036`), la puissance **actuelle** du Leader, jamais sa puissance de
base : la réponse officielle de Bandai ([ADR 0305](../../../../../docs/adr/0305-becomes-the-same-as-your-opponent-s-leader-one-piece-copie-la-puissance-actuelle.md)),
que la face française d'`EB04-052` et d'`OP16-036` dit aussi (« identique à la puissance du Leader adverse »).

<a id="valeur-choisie"></a>

**Une valeur choisie** (schéma 1.9, 1.3.5) : « **Choose a cost** » est `choose` suivi d'un article indéfini et d'une
forme qui nomme une caractéristique — `Instruction.chosen`, sans cible ; « If the revealed card has **the chosen
cost** » est le filtre de cette caractéristique, `equal`, sa valeur posée par l'assembleur
([`assembler.md`](assembler.md#valeur-choisie)).

<a id="chaque-destinataire"></a>

**Chaque destinataire** (schéma 1.9, 6.5.5.1) : un « each » (une forme de `selector:each`) imprimé après le double objet
de `give_don` est `Instruction.each`. **Deux destinataires**, les DON!! imprimées une fois après le second (« Give your
Leader and 1 Character up to 1 rested DON!! card each », ADR 0268) : deux instructions, la seconde le verbe élidé au
même double objet, les DON!! recopiées dans la première et le possessif imprimé devant le premier destinataire donné au
second (`SharedPrecision`).

<a id="echange"></a>

**L'échange** (schéma 1.9) : la forme `swap {selector} with each other` lit, comme `set {selector} to {n}`, la
caractéristique imprimée en tête du trou (« the base power of ») : `Instruction.swapped`.

<a id="somme-de-caracteristique"></a>

**Un compte de caractéristique** (`ValueReader::summed()`, schéma 1.9) : après le marqueur d'un compte (`values:for_every`,
« per »), un nombre, une forme qui nomme une caractéristique, une préposition de lieu et un groupe lu en entier — « +1000
power … per 1 cost on the revealed card » : `Count.sum` `cost`, `divisor` le nombre, `multiplier` la valeur du
modificateur. La somme comparée à un nombre dans une condition (« If the total cost of your Characters is 5 or more »)
est une feuille de compte ([ci-dessous](#compte-compare)).

**La zone que l'objet d'un événement quitte** (E4/5.1.24) : « When you play a Character with no base effect **from your
hand** » — la zone lue avec sa direction par le groupe objet est le `from` (ou le `to`) de l'événement (schéma 1.5).

## La montée 1.9 — les événements et les conditions

<a id="evenements-1-9"></a>

La E4/5.1.25 lit, dans `ConditionReader` et les classes qu'il compose, les champs de la seconde part de la montée
([`schema.md#montee-1-9`](schema.md#montee-1-9), ADR 0283). Aucun ne s'écrit pour une carte : chacun est une forme du
lexique et sa garde.

<a id="destinataire"></a>

**Un destinataire d'événement** (`EventRecipient`, `ConditionLeaf.recipient`) : après le verbe d'un événement qui
n'imprime pas d'objet, une forme de destination et ce qu'elle ouvre — une sélection lue en entier, ou la zone de Vie d'un
joueur, qui est ce joueur (4.6.2 : les dégâts sont infligés au Leader, le joueur déplace sa Vie). « When you deal damage
to your opponent's Life » : `self_player` `deal_damage`, sans cause (ADR 0266), `recipient` `opponent_player`. Une zone
où des cartes ARRIVENT (« to the top of your Life cards ») reste `ConditionLeaf.to`.

<a id="attaque-d-une-carte"></a>

**L'attaque d'une carte** (`ConditionReader::attack()`) : un sujet possessif, le nom de son attaque (la forme `attack` du
prédicat `attacks`, l'ambiguïté du lexique), puis un événement que le sujet accomplit — « When this Character's attack
deals damage to your opponent's Life » : le sujet est la carte qui attaque, la cause `battle` (7.1.4.1.1), sa source le
nom. C'est la précision que l'ADR 0266 attend d'une carte qui restreint le dégât à une attaque.

<a id="donne-a"></a>

**Une carte à qui une DON!! est donnée** (`GivenEvent`) : « When this Leader or any of your Characters is given a DON!!
card » — le passif de « give {carte} a DON!! card ». La feuille dit l'événement comme il arrive : la DON!! le subit
(`is` `give_don`, son sujet le groupe imprimé après l'état `given`, 6.5.5.1), la carte imprimée en sujet est le
`recipient`. Deux sujets joints par `or`, le prédicat imprimé une fois, font une composée `or` de deux feuilles.

<a id="compte-compare"></a>

**Un compte comparé à un nombre** (`CountLeaf`, `ConditionLeaf.count` et `quantity`, 1.3.6) : « When your number of Life
cards becomes 0 » (le marqueur `values:count`, un joueur imprimé devant ou non, le groupe compté ; le prédicat `becomes`
est l'événement du compte qui devient la valeur), « If the total cost of your Characters is 5 or more » (`values:sum`, une
caractéristique, `of` : `Count.sum`), « If you have a total of 4 or less cards in your Life area and hand » (après `has`
et le joueur seul, le marqueur `total`, un groupe dans une zone, puis `and` et une seconde zone du même joueur :
`Count.plus`). La feuille n'a ni sujet ni objet ; le nombre est l'entier imprimé et le comparateur qui le suit.
<a id="categorie-redite"></a>La catégorie comptée peut être **redite après le nombre** (« your deck becomes 0 **cards** »,
`OP15-022`, E4/5.1.28) : un groupe des seules catégories du groupe compté, sans rien d'autre, lu jusqu'à la fin de la
feuille, qui en étend la source.

<a id="fait-passe"></a>

**Un fait passé** (`ConditionLeaf.past`, 7.1, 10.2.1.1) : le parfait — « If you have activated an Event … during this
turn » (`has`, un participe que le sujet accomplit sur un objet), « If your opponent's Character has been K.O.'d during
this turn » (`has`, `been`, un participe que le sujet subit) —, lu comme un événement et marqué `past` quand une durée est
imprimée ; et « During the turn in which a card in your hand is trashed by an effect », forme de `if` et de
`values:past_turn` à la fois, qui donne `past` et `this_turn` à l'événement de sa feuille. **Un présent sur une durée**
(la durée lue après le prédicat, ou après son objet) est un événement attendu sous une interdiction (« if the selected
Character attacks during this turn », `ST21-003`) et un fait passé avant une action (« If this Leader battles your
opponent's Character during this turn », `OP12-020`, ADR 0306) : c'est l'assembleur qui le marque `past`
([`assembler.md`](assembler.md#fait-du-tour)). « was played on this turn » reste le filtre
`past_event` (1.2) : la carte est encore là, qualifiée ; un Personnage K.O. est dans la défausse, que son groupe ne nomme
plus.

<a id="phases-1-9"></a>

**Les phases** (`PhaseReference`) : la phase hors de laquelle un événement arrive (`values:outside_phase`, « When you
draw a card outside of your Draw Phase », `ConditionLeaf.outside`, 6.3.1) ; la phase de deux joueurs (« in your and your
opponent's Refresh Phases », `PhaseRef.plus`, 6.2) ; la phase d'un fait passé imprimé en participe après le sujet
(`values:during_phase`, « 1 DON!! card placed during your DON!! Phase », le filtre `past_event` du sujet et son
`EventValue.phase`, 6.4.1). « do not become active » (le `becomes` nié du pli `predicate_negation`, puis un état) est
l'interdiction `will_not` de « will not become active » (6.2.4).

<a id="rang-du-tour"></a>

**Le rang du tour** (`ConditionReader::turnNumber()`, `ConditionLeaf.turnNumber`, 6.1.1) : « If it is your second turn
or later » — la forme de `values:turn_number` porte le rang (2), le comparateur imprimé ensuite (« or later », `or_more`) ;
comme pour `turn`, le « it » est le sujet impersonnel de la forme.

**Ce qui ne se lit pas** : « at the start of the game » (`OP13-079`) a sa fenêtre (`at_start_of_game`) mais est imprimé au
milieu de la phrase d'une règle de construction (« Under the rules of this game, … and at the start of the game, … ») —
une fenêtre dans une clause derrière une règle de construction, que le ⚖️ E4-19 attend (`game_start_effect`).

## La montée 1.9 — les instructions et les remplacements

<a id="instructions-1-9"></a>

La E4/5.1.26 lit les champs de la troisième part de la montée ([`schema.md#montee-1-9`](schema.md#montee-1-9),
ADR 0284). Chacun est une forme du lexique et sa garde ; ce qui demande l'effet entier est à l'assembleur
([`assembler.md#variante`](assembler.md#variante), [`#dessus-ou-dessous-par-carte`](assembler.md#dessus-ou-dessous-par-carte),
[`#portee-du-may`](assembler.md#portee-du-may)).

- **Le nombre d'une forme** (`Instruction.amount`, 4.6.2.2) : une forme de verbe sans trou ou de prédicat qui imprime un
  nombre le porte — « deal 1 damage to your opponent », « you take 1 damage ».
- **Un attribut donné** (`Instruction.attribute`, 2.5) : après les mots-clefs que donne « gains », `and` et la forme
  `selector:attribute` (« the <Slash> attribute ») — l'attribut, à côté de `grants`.
- **Une interdiction limitée** (`Instruction.limit`, ADR 0272) : « Once per turn, » (`values:limit_once_per_turn`)
  devant une déclarative `cannot` — `once_per_turn`, sans `optional` : la limite s'applique d'office.
- **Une cause qui est un joueur** (`Cause` `player`, ADR 0273) : « by » devant un joueur seul (« by your opponent ») —
  la cause `player`, le joueur dans `owner` ; « by your opponent's effect(s) » reste `card_effect`.
- **Le « may » d'un autre joueur** (`Instruction.actorOptional`, 8.1.2) : « Your opponent may trash … » — l'acteur
  `opponent_player`, `optional` faux (le joueur de l'effet ne choisit rien), `actorOptional` vrai.
- **Deux événements remplacés** (`alternative_event`, 8.1.3.4) : « If this Character would be removed from the field by
  your opponent's effect or K.O.'d » — l'en-tête qui ne se lit pas en un événement est coupé au premier `or` après
  `would` ; le second événement reprend ce que le premier imprime avant lui (le sujet, `would`, et `be` devant un
  participe nu) ; `Effect.replaces` est l'alternative des deux, le second ouvert par `or`.
- **La réduction du paiement** (`play_cost_decrease`, ADR 0270) : « The cost of playing » (`values:play_cost`), le
  groupe des cartes, « will be reduced by {n} » — `give_modifier`, la valeur signée par le modificateur ; « from your
  hand » est le `from` du groupe, la zone d'où les cartes se jouent.
- **Les marques de l'assembleur** : « …, reorganize them in any order » (`values:reorganized`) et « instead of X »
  (`values:instead_of`) qui ferment une clause sont des marques transitoires (`_reorganized`, `_insteadOf`), jamais
  dans un artefact : ce qu'elles disent porte sur une autre instruction de l'effet. X peut être un prédicat
  (« instead of losing ») : l'événement qu'il nomme, remplacé ([`assembler.md#evenement-remplace`](assembler.md#evenement-remplace)).

La E4/5.1.26.1 lit les dernières familles de la montée ([ADR 0285](../../../../../docs/adr/0285-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-derniere-part-de-la-montee-1-9.md)) :

- **« None of X can … »** (`values:none_of`, 1.3.3) : la déclarative après la marque, son prédicat `can` écrit
  `cannot` — la même instruction que « X cannot … », X sujet (la cible d'un passif, l'acteur d'un verbe actif), son
  pluriel nu `all` comme celui d'un sujet d'énoncé ([`assembler.md#pluriel-nu`](assembler.md#pluriel-nu)).
- **Une durée en tête** : une durée suivie d'une virgule devant l'instruction (« Until the end of your opponent's next
  turn, none of … ») est la `duration` de l'instruction lue après la virgule, quand elle n'en imprime pas d'autre.
- **Un coût répété sous une interdiction** (`Instruction.unlessCost`, ADR 0271, 7.1.1.1) : après `unless`, une
  instruction dont l'acteur est imprimé (qui paie), puis « whenever they » (`values:each_time`) et le verbe que
  l'interdiction défend, jusqu'à la fin — un `Cost` (`{id}.uk`) dont l'action est cette instruction ; `unless` reste
  `null`. Toute autre exception reste la condition que `unless` lit (schéma 1.6).
- **« DON!! −X » en instruction** (10.2.10.1) : le jeton du mot-clef, là où une instruction est attendue, s'écrit
  comme ce que la règle dit qu'il est — `return` X `don_card` de `field` au `don_deck_zone`, `your` —, la forme que
  « return 1 DON!! card from your field to your DON!! deck » imprime en mots ; chaque `source` est le mot-clef imprimé.
  `don_minus_x` garde son seul rôle de mot-clef de coût.
- **« your deck is reduced to 0 »** : « is reduced to » est une forme de `becomes`, et un joueur suivi d'une zone de
  `zones.json` un compte des cartes de cette zone (`ConditionLeaf.count`, le `counted` de catégorie `card` situé dans
  la zone) — la condition de défaite de 1.2.1.1.2.


## Deux acteurs — la montée 1.10

<a id="deux-acteurs"></a>

**Deux joueurs coordonnés en sujet** (`DeclarativeReader::bothPlayers()`, E4/5.1.31, schéma 1.10
`Instruction.eachActor`, ADR 0352, ADR 0353, 1.2) : « **you and your opponent** trash cards from your hands until you
each have 5 cards in your hands » (`OP05-058`) — le joueur de l'effet, la conjonction, puis l'adversaire, chacun un
groupe simple : un acteur des deux catégories (`self_player`, `opponent_player`), sa source les deux. Le verbe qu'il
conjugue est lu comme pour un acteur seul, et l'instruction porte `eachActor` : chacun l'applique à ses propres cartes,
le propriétaire `your` de la zone désignant chaque acteur. **« you each »** est lu par la condition d'arrêt
(`ConditionReader::eachOf()`) : un sujet qui nomme le seul joueur de l'effet, sans quantité, suivi de la forme de la
quantité `each` — la quantité du sujet ; sous `eachActor`, la condition s'évalue pour chacun. « If you and your opponent
have a total of … » reste une condition (la famille `coordinated_subject`).

## La frontière avec l'assembleur

<a id="frontiere"></a>

- **La catégorie d'un effet** et **la place d'une condition d'en-tête** sont à l'assembleur (E4/3.1) : il la passe à
  `parse()` comme `$header` quand elle ouvre la première clause (une fenêtre ou un coût la précède), la lit par
  `condition()` pour l'`Effect.condition` d'un effet permanent, par `replaced()` pour un remplacement.
- **Les références** (un nom, un type) gardent `target: null` ; l'assembleur les résout contre le corpus.
- **Les diagnostics** (non résolu, non parsé, référence pendante) se dérivent des nœuds rendus.
- **La fenêtre écrite dans un corps** (« When … , » après un coût) n'est pas lue ici.

## Ce que le parseur ne lit pas

<a id="limites"></a>

Ce que ce parseur ne lit pas reste dans `source` et `_unparsed`, le nœud non résolu — rien n'est forcé. Le schéma 1.2
permet déjà la forme de plusieurs de ces familles, que les tasks E4/2.3.2 et E4/2.4.2 apprennent aux parseurs
([`schema.md`](schema.md#montee-1-2)) :

- **un événement passé comme filtre** (« played this turn ») ;
- **un compte VALEUR d'une quantité** (« draw cards equal to the number of … », « … equal to the number you returned
  to your deck »), et un compte imprimé avant son instruction (« For every DON!! card rested this way, … ») — le compte
  qui suit un modificateur ([`#valeurs`](#valeurs)), deux comptes comparés ([`#deux-comptes`](#deux-comptes)) et le
  compte qu'un filtre compare ([`selector.md`](selector.md#compte)) sont lus ;
- **ce que la `Cause` ne porte pas** : « your own effects », « Character effects » ;
- **un sujet que le parseur de sélecteurs ne lit pas** (« The selected Character cannot attack », « {X} type Characters
  other than your [Y] cannot be K.O.'d ») : l'instruction entière reste ;
- **l'événement d'un effet que l'assembleur classe permanent** (« If a Character is rested by your effect », `OP07-031`,
  `OP10-036`) : « is rested » y est lu comme l'état, et la cause reste ;
- **une alternative** que la règle d'[`#alternative`](#alternative) ne forme pas (deux zones, deux verbes pour un objet,
  deux groupes d'une quantité) ;
- **un état après `set_value`** (« set X and Y **as active** ») : `set_value` fixe une valeur (4.12.1) et ne prend aucun
  état ; c'est `set_active` coupé par une coordination, qu'aucune forme ne lit — l'état reste dans `_unparsed` ;
- **une valeur fixée sur un sujet que le sélecteur ne lit pas entier** (« Your **monocolored** Leader's base power »,
  « Your Leader and this Character's base power ») : la valeur est lue, le sujet reste non résolu ;
- **ce qu'un possessif possède** quand ce n'est pas un effet simple (« your opponent's Character's effect ») : le
  parseur de sélecteurs le garde dans le `_unparsed` du groupe ([`selector.md`](selector.md#non-resolu)) ;
- **un sujet coordonné** (« you and your opponent have a total of … ») : deux sujets ne composent pas une feuille ;
- **une fenêtre différée sur un événement** (« **The next time you** play … » — lu comme un acteur non résolu,
  `OP02-025`, `OP12-061`), avec la fenêtre imprimée dans une clause ([`schema.md`](schema.md#dehors)) ;
- **deux prédicats** autres qu'un état d'arrivée : l'auxiliaire est lu, le second reste ;
- **la négation d'une instruction** (« do not become active ») : `Instruction` n'a pas de `negated` ;
- **une condition de validité imprimée sans crochets** dans le corps d'une option (« during your opponent's turn »,
  OP15-092) : `choices` porte des `Instruction`, sans `restrictions`, et `opponents_turn` n'est pas une `DurationId`.

Les formes que le lexique ne porte pas, et les groupes que le parseur de sélecteurs ne lit pas entiers, sont nommés par
la mesure.

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/instruction-measure.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/instruction-measure.php --json     # la même chose, en JSON
```

Le banc lit les sections anglaises du corpus suivi, place les conditions d'en-tête comme l'assembleur doit le
faire, et reconnaît les familles que le schéma ne représente pas **dans les restes**, par des motifs écrits dans la
mesure et jamais dans le parseur. Ses chiffres sont publiés dans
[la fiche E4/2.4](../../../../../docs/tasks/one-piece/E4-compilateur/2.4-onepieceinstructionparser.md#mesures-e4-2-4).
