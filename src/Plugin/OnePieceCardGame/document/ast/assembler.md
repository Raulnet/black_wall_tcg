# L'assembleur du compilateur du texte One Piece — `OnePieceAstAssembler`

L'assembleur compose les étages du compilateur : une carte — son **numéro** et sa face dans la langue de référence —
devient son **artefact** au format de [`schema.md`](schema.md), avec ses diagnostics. Il décide ce que les étages lui
laissent : la **catégorie** de chaque effet, la **place de la condition d'en-tête**, la **cible** de chaque référence de
nom ou de type, la forme d'une anaphore sans référent, et les **diagnostics**. Il est pur — ni base, ni horloge, aucun
fichier hors des dictionnaires et du port du corpus — et la même face rend le même artefact, à l'octet. Il ne valide
rien : [`OnePieceAstValidator`](../../Ast/OnePieceAstValidator.php) le fait, et un artefact qu'il rend et que le
validateur refuse est un défaut de l'assembleur.

| fichier | rôle |
|---|---|
| `Ast/OnePieceAstAssembler.php` | `assemble(string $number, ?CardFace $face): array` — la carte, ses deux sections |
| `Ast/Assembly/EffectAssembler.php` | un `EffectSegment` → un nœud `Effect` et ses diagnostics |
| `Ast/Assembly/EffectCategory.php` | la règle de catégorie (8.1.3) |
| `Ast/Assembly/ReferenceCorpus.php` | le port de lecture du corpus : `named()`, `typed()`, `typedIncluding()` |
| `Ast/Assembly/TrackedCardCorpus.php` | le port sur le corpus suivi (`Cards/cards.normalized.json`, clef `english`) ; les faces par numéro |
| `Ast/Assembly/ReferenceResolver.php` | la cible de chaque `Reference` |
| `Ast/Assembly/OpenAnaphora.php` | une anaphore sans référent, dans une forme que le schéma accepte |
| `Ast/Assembly/DeclaredWindow.php` | la fenêtre qu'une première clause déclare (« This effect can be activated when … ») |
| `Ast/Assembly/LookedCards.php` | la source d'un `reveal` qui suit un `look_at` : parmi les cartes regardées |
| `Ast/Assembly/Diagnostics.php`, `Coverage.php` | les six codes, dérivés de l'artefact et du segment |
| `Ast/Assembly/AssemblyVocabulary.php` | les rôles des mots-clefs, les catégories des fenêtres sans crochets, leurs formes |
| `Ast/Assembly/CardFace.php`, `ReferenceTarget.php` | ce que l'assembleur reçoit, ce qu'une référence résolue porte |
| `tools/onepiece/ast/assembler-measure.php` | la mesure sur le corpus suivi |

## La chaîne

<a id="chaine"></a>

```php
$artifact = $assembler->assemble('OP01-016', new CardFace('en', $text, $triggerText));   // ou null : pas de face
```

Pour chaque section (`text`, puis `trigger` — `english.text`, `english.triggerText`), le lexeur, puis le segmenteur,
puis, **effet par effet dans l'ordre du texte** (2.8.3), les parties de l'effet dans l'ordre où le texte les imprime :

1. **les fenêtres** — chaque mot-clef de fenêtre entre crochets (`{keyword}`) ; puis la fenêtre écrite sans crochets
   (`When …,`), reconnue par les formes de `windows.json` que le segmenteur a coupées, et son **événement** lu comme une
   condition (`{effet}.w{n}`), dont le sujet entre dans la portée des anaphores — deux événements quand la fenêtre est
   imprimée deux fois ([`#fenetre-repetee`](#fenetre-repetee)) ; sinon la fenêtre qu'une première clause **déclare**
   ([`#fenetre-declaree`](#fenetre-declaree)) ;
2. **les restrictions** et **les mots-clefs d'effet**, tels que le segmenteur les a rangés ;
3. **la condition d'en-tête**, placée ([`#condition`](#condition)) ;
4. **le coût** (`OnePieceCostParser`, `{effet}.k`), ses anaphores reprises dans la portée de ce qui le précède ;
5. **les clauses** (`OnePieceInstructionParser`), chacune lue dans le contexte que la précédente rend : les rangs des
   instructions sont **continus** d'une clause à l'autre (`t0.i0`, `t0.i1`…), la portée des anaphores grandit de leurs
   sélecteurs.

**Les sélecteurs d'un coût n'entrent pas dans la portée des clauses** : ce qu'on paie n'est pas ce que l'effet désigne
ensuite, et la règle du « dernier sélecteur » donnerait au `it` d'une clause la cible du coût quand l'objet de la clause
n'a pas été lu (`OP09-080` : « rest this Stage: … add up to 1 DON!! card … and rest it »). **L'événement remplacé y
entre** (schéma 1.5) : il est imprimé avant ce qui le remplace et le schéma l'écrit avant les instructions
(`Effect.replaces`), si bien que « … would be removed from the field …, you may add **it** to the top of your Life
cards … instead » (`OP11-101`) reprend sa cible.

L'`Effect` porte tous ses champs : `source` va du premier jeton de l'effet à la fin de ce qu'il lit, sans les notes qui
le suivent (`EffectSegment::readEnd()`) ; `duration` reste `null` (aucun étage ne lit une durée de l'effet entier) ;
`accordingToRules` vient du segment ou de l'une de ses clauses ; ce que le segmenteur n'a pas su ranger (une partie
`unsegmented`) et une condition d'en-tête qu'aucune place ne prend vont dans l'`_unparsed` de l'effet.

## La catégorie

<a id="categorie"></a>

Chaque partie de l'effet **propose** une catégorie, et l'effet en a une quand les propositions s'accordent (8.1.3) :

| partie | propose | règle |
|---|---|---|
| un mot-clef de fenêtre de rôle `automatic_window` | `automatic` | 8.1.3.1.1 |
| un mot-clef de fenêtre de rôle `activation_window` (`[Counter]` compris) | `activated` | 8.1.3.2.1 |
| une fenêtre sans crochets | la catégorie que `windows.json` lui donne (`when` : `automatic` ; `at_start_of_game` : `permanent`) | 8.1.3.1.1 |
| une clause close par `instead` | `replacement` | 8.1.3.4 |
| le mot-clef d'effet `[Trigger]` | `automatic` : il s'active sur un événement, les dégâts | 10.1.5.1 |
| un autre mot-clef d'effet seul (`[Blocker]`) | `permanent` : la carte le porte, sa fenêtre est celle de sa règle | 10.1.4.1 |

Aucune proposition : l'effet est `permanent`, ce qui n'est ni automatique, ni d'activation, ni de remplacement
(8.1.3.3.1). **Là où la règle hésite, la catégorie est `null`**, l'effet `resolved: false` et un diagnostic `unresolved`
le nomme — jamais un choix par défaut :

- **deux propositions qui diffèrent** : une fenêtre et `instead` (`[Counter] If … would be K.O.'d …, you may trash 1
  card … instead`, `EB02-030` ; `[Main] … instead`, `OP12-096`, où `instead` est une alternative de l'effet plus qu'un
  remplacement) ; deux fenêtres de rôles différents ; un mot-clef d'effet à côté d'une fenêtre qui n'est pas la sienne ;
- **un coût sans fenêtre** : 8.3.1 en fait le coût d'une activation, et rien ne dit laquelle (`OP03-076`) ;
- **un « When … » écrit dans une clause** d'un effet sans fenêtre : 8.1.3.1.1 en fait un automatique, mais le
  segmenteur ne l'a pas coupé comme sa fenêtre et aucune clause ne la déclare ([`#fenetre-declaree`](#fenetre-declaree)) :
  « Draw 1 card when … », `OP01-004` ; « Under the rules of this game, you do not lose when … » (`OP15-022`) en est
  un aussi, que [`#resultat-differe`](#resultat-differe) relit ensuite en remplacement.

<a id="fenetre-declaree"></a>

**Une fenêtre déclarée dans une phrase à elle** (`DeclaredWindow`, E4/5.1.2) : « [Once Per Turn] **This effect can be
activated when** your opponent attacks. Up to 1 of your … gains [Blocker] … » (`OP16-048`), « **This effect can be
activated at the start of your turn.** If you have … » (`OP11-040`). La première clause ne dit que **quand** l'effet
s'active : c'est sa fenêtre écrite sans crochets, et l'effet est automatique (8.1.3.1.1 : « les autres descriptions
d'effets telles que « quand... » … sont également considérées comme des effets automatiques »). Elle se lit sur ce que
le parseur d'instructions rend, jamais sur des mots : la clause lue est **une** instruction — prédicat `can`, verbe
`activate`, cible l'effet de cette carte (`owner: this`, catégorie `effect`), rien d'autre — dont le seul reste
s'ouvre sur une forme de `windows.json` sans paramètre. L'effet ne doit rien avoir d'autre qui l'ouvre (ni fenêtre entre
crochets, ni fenêtre sans crochets en tête, ni condition d'en-tête, ni coût) et une clause doit suivre. La fenêtre
porte l'**événement** lu comme celui d'une fenêtre (`{effet}.w0`, ses sujets entrant dans la portée : « If **that
Character** has … », `OP11-088`), sa `source` est la clause entière, et les instructions commencent à la clause
suivante (`{effet}.i0`). Ce que l'événement ne lit pas reste dans son `_unparsed` (« , or when your opponent plays a
Character using a Character's effect », `OP12-081`). La fenêtre porte la marque **`declared: true`** (schéma 1.8,
[ADR 0227](../../../../../docs/adr/0227-le-schema-cardast-one-piece-monte-en-1-8.md)) : la catégorie reste
`automatic`, c'est la fenêtre qui est imprimée autrement, et le moteur lit la marque au lieu des mots
([ADR 0257](../../../../../docs/adr/0257-un-effet-one-piece-qui-peut-etre-active-quand-est-une-action-facultative.md)).
`OP11-043` (« [On Your Opponent's Attack] … This effect can be activated when you only have Characters with a type
including "GERMA" ») ne l'est pas : son effet a déjà une fenêtre entre crochets, et ce qui suit « when » y est une
condition, pas un événement.

<a id="fenetre-repetee"></a>

**Une fenêtre imprimée deux fois** (« … can be activated **when** your opponent plays a Character with a base cost of
8 or more, **or when** your opponent plays a Character using a Character's effect », `OP12-081`) : la forme de fenêtre
imprimée de nouveau après `or` ouvre un second événement de la **même** fenêtre. `RepeatedWindow` lit l'événement de la
fenêtre comme la condition composée `or` des deux (`{événement}.c0`, `{événement}.c1`), chacun lu comme l'événement d'une
fenêtre ; l'effet s'active quand l'un ou l'autre arrive (8.1.3.1.1). Une autre fenêtre après `or`, ou aucune, laisse
l'événement lu seul.

## La condition d'en-tête

<a id="condition"></a>

La condition d'un `EffectSegment` (`If … ,` avant le coût, ou avant la première clause) va, selon la catégorie :

| catégorie | place | exemple |
|---|---|---|
| `replacement`, sa clause close par `instead` n'imprimant pas elle-même l'événement | `Effect.replaces`, lue par `OnePieceInstructionParser::replaced()` (`{effet}.r`) | `EB04-030` |
| `permanent` | `Effect.condition` (8.1.3.3.2), lue par `condition()` (`{effet}.c`) ; ses sujets entrent dans la portée (`AnaphoraScope::withCondition()`) | `OP13-003` |
| toute autre, `null` comprise | la condition de la première instruction, passée à `parse()` comme `$header` ; sa source commence à la condition | `EB01-001` |

Une condition d'en-tête dont la première clause imprime déjà la sienne n'a aucune place : elle va dans l'`_unparsed` de
l'effet. Quand la clause de remplacement imprime elle-même l'événement (« If you do …, … instead »), `parse()` le rend et
il va dans `Effect.replaces`. Un remplacement sans événement remplacé est `resolved: false`, avec son diagnostic.

## Les références

<a id="references"></a>

Chaque `Reference` (le `value` d'un filtre, chacune d'un `{any: […]}`, et le `name` d'une instruction
`treat_name_as`, E4/2.4.2 — y compris sous le groupe compté d'un `Count`, la valeur d'une quantité ou d'un
modificateur, E4/5.1.17) reçoit sa cible par le port
`ReferenceCorpus` (⚖️ E4-6) : un **nom** (`name`, `other_than`, la tête d'un groupe `[Enel]`) contre les noms anglais
du corpus, un **type** entre accolades contre ses types, le texte entre guillemets d'un filtre `type_including`
(« a type including "…" », 2.4.3.1) contre les types qui le contiennent. La cible est le nombre de **numéros** qui
portent le nom ou le type — un numéro compte une fois, quel que soit son nombre d'impressions — et le premier d'entre
eux dans l'ordre des numéros. Ce que le corpus ne porte pas garde `target: null` : une **référence pendante**,
diagnostic `dangling_reference` ; la résolution ne change aucun drapeau `resolved`.

**Comment un nom se compare** : à la lettre, **casse comprise** — un nom de carte est un nom propre, et aucun repli du
lexique ne lit une capitale comme une minuscule dans un nom —, après le seul repli `typography` du lexique (l'apostrophe
courbe lue comme la droite, l'espace insécable comme une espace), appliqué au texte imprimé et au corpus. Les espaces
ne sont pas réduites. La mesure compte les références qu'une comparaison sans la casse aurait résolues en plus.

## Une anaphore sans référent

<a id="anaphores"></a>

Un « it » qu'aucun sélecteur antérieur ne reprend, l'assembleur le rend pour un sélecteur **non lu** : la catégorie et
le propriétaire anaphoriques retirés, `resolved: false`, et tout son texte dans `_unparsed`, que le diagnostic
`unparsed` rapporte. Les mots restent ; seule l'affirmation qu'ils sont une anaphore est retirée. Relu par la E4/3.1.1,
ce choix reste : le schéma permettrait de garder la catégorie d'une anaphore ouverte, mais trois anaphores seulement
restent sans référent au corpus, chacune un défaut d'un autre étage — un coût dont l'objet n'est pas une carte
(`OP05-080`, « shuffle it » : un deck), une cible de clause non lue (`OP09-080`), un « it » qui ne nomme rien
(`OP15-058`) — et les dire non lues est ce qu'elles sont.

**Une option d'une alternative** (E4/2.4.2) n'est un référent qu'à l'intérieur de l'alternative ; après elle, ce qui
la reprend nomme **l'alternative** (schéma 1.5, E4/3.1.1) — ce que l'option appliquée a désigné : « Select your Leader
or 1 of your … Characters. Change the attack target to **the selected card** » (`OP14-060`) reprend `t0.i0`, le
conteneur, parce que ses deux options sont des `choose` à cible de cartes ; sans verbe commun, ou avec une option dont
la cible est un joueur, le participe n'est pas résolu. Le parseur d'instructions fait de même pour un « it ».

**L'anaphore par participe** (« the revealed card », « The selected Character », E4/2.3.2) : le parseur de
sélecteurs lit le groupe (`definite`, sa catégorie) et lui laisse le verbe du participe ; `ParticipleAnaphora` lui donne
pour référent la cible (puis le bénéficiaire) de la **dernière instruction imprimée avant lui dont le verbe est
celui du participe** — celle d'un coût comprise, payé d'abord (8.3.1) —, suivie jusqu'à son propre référent. Le
participe imprimé **après** le nom d'un groupe compté (« for every card trashed », E4/5.1.6) est lu de même : le
parseur d'instructions laisse le verbe sur le groupe ([`instruction.md`](instruction.md#valeurs)). Quand le participe
imprime sa **destination** (« for every 3 cards placed **at the bottom of your deck** », E4/5.1.10), il ne reprend que
l'instruction de ce verbe qui a déplacé ses cibles **vers cette zone** — même zone, même propriétaire, même position :
la zone imprimée n'est pas jetée, elle choisit le référent. **Un participe au pluriel**
que plusieurs cibles de ce verbe précèdent (« select your opponent's rested Leader and up to 1 Character card. The
selected cards … », OP07-059 ; « Select your Leader and 1 Character. Swap … the selected cards », OP14-009) les reprend
**ensemble** (schéma 1.9, ADR 0268) : `Selector.refersToAll`, les cibles de la dernière suite de candidats de ce verbe
qu'aucun autre candidat n'interrompt, dans l'ordre imprimé — `refersTo` reste `null` ; une option d'alternative dans la
suite la rompt. **« selected » sans instruction qui sélectionne** (« Up to 1 of your … Characters gains +6000 power …
Then, the selected Character … », EB02-021, E4/5.1.27) reprend la cible d'un prédicat que le joueur a choisie — une
quantité `up_to_n` ou `exactly_n`, ni la carte elle-même ni un joueur —, quand l'effet n'en porte qu'une. Sans telle
instruction ni telle cible, le groupe n'est **pas** résolu : le participe va dans `_unparsed`, et chaque nœud qui le
tient est non résolu. Un « it » qui reprenait le groupe reprend alors son référent.

<a id="anaphore-entre-effets"></a>

**Une anaphore qui ne trouve pas son référent dans son effet le cherche dans les effets précédents de la carte**
(`CrossEffectAnaphora`, E4/5.1.27, ADR 0274) : « [On Play] Give up to 3 of your opponent's rested DON!! cards **to 1 of
your opponent's Characters**. … » puis « [Activate: Main] … for every DON!! card given to **that Character** »
(`OP15-008`). Les candidats sont les cibles et les destinataires des instructions des effets précédents de la même
section, options d'une alternative comprises, qui désignent des cartes — ni un joueur, ni la carte elle-même (`this`),
ni l'effet d'une carte (sa carte est prise) — et dont les catégories rencontrent celles que l'anaphore imprime
(« that Character » : un Personnage). **Un seul référent possible**, sinon l'anaphore reste ouverte et
[`OpenAnaphora`](#anaphores) la rend non lue. Mesuré sur le corpus : seul `OP15-008` change.

## Parmi les cartes regardées

<a id="parmi-les-cartes-regardees"></a>

« Look at 5 cards from the top of your deck; **reveal up to 1 {X} type card** and add it to your hand. Then, place the
rest … » : les cartes regardées restent dans leur zone (11.3.2), et ce que le texte en fait est l'action qu'il imprime
ensuite (11.3.3) ; la carte révélée est choisie parmi elles (8.4.4.4), pas dans une zone que le `reveal` nommerait.
`LookedCards` l'écrit : la cible d'un `reveal` qui est **l'instruction suivant directement** un `look_at` dans l'effet
et n'imprime aucune zone (`from` à `null`) prend `refersTo` vers la cible du `look_at` — le champ que « the rest »
(`rest_of_cards`) porte déjà pour les mêmes cartes ; ses quantité, catégories et filtres disent **lesquelles** peuvent
être révélées. Une alternative (« reveal up to 1 [Monkey.D.Luffy] or up to 1 card with a type including … »,
`OP16-118`) le porte sur chaque option qui est un tel `reveal`. Un `reveal` sans `look_at` devant lui (« Reveal 1 card
from the top of your deck », `OP04-011`) garde sa propre zone. L'écriture vient **après** la résolution des anaphores :
« add **it** » reprend toujours la cible du `reveal`, jamais les cartes regardées.

**Une autre action** directement après le `look_at`, dans la **même phrase** (« look at 3 cards … **and add** up to 1
card to your hand », `OP16-021` ; « … and **play** up to 1 … », « … and **trash** … », « … and **place** … »), désigne
de même parmi les cartes regardées (11.3.3) : sa cible prend le même `refersTo` — seulement quand elle est liée par
`and` (un `;` ou un « and » dans la phrase, jamais « Then, »), n'imprime aucune zone, et que sa cible est un groupe de
cartes qui ne reprend encore rien.

**Après un `reveal` qui imprime sa propre zone** (« reveal 1 card from the top of your deck, **play** up to 1 Character
card with a cost of 2, and place the rest … », `OP06-057` ; « Reveal 1 card from the top of your deck **and add** up to
1 {FILM} type card to your hand », `ST11-001`), l'action qui le suit dans la même phrase désigne la carte **révélée**
(décision de Fable, E4/5.1.3) : sa cible prend `refersTo` vers la cible du `reveal`, aux mêmes conditions — jamais un
`from` recopié.

## La source d'une carte « additional »

<a id="source-additionnelle"></a>

« add up to 1 DON!! card from your DON!! deck and set it as active, **and add up to 1 additional DON!! card** and rest
it » (`EB04-031`) : la zone est imprimée une fois, sur le premier `add` ; « additional » dit que le second prend d'autres
cartes de la même zone (décision de Fable, E4/5.1.3). Le parseur d'instructions marque une cible dont le seul reste est
une forme de `values:additional` ; `AdditionalSource` donne à l'instruction le `from` de **l'instruction de même verbe
la plus proche** avant elle qui en imprime un, chaque lien entre elles étant `and` (la même phrase, jamais à travers
« Then, ») — recopié tel qu'imprimé, sa source comprise. Sans une telle instruction, la marque est défaite : le mot
retourne dans l'`_unparsed` de la cible, la cible et l'instruction non résolues.

## La durée imprimée une fois

<a id="duree-partagee"></a>

« negate the effect of up to 1 of your opponent's Characters **and** that Character cannot attack **until the end of
your opponent's next turn** » (`OP09-093`), « Negate the effect of … and give that card −4000 power **during this
turn** » (`OP09-097`) : la durée ferme la phrase, et les deux instructions qu'elle joint sont deux effets continus d'une
même durée (8.1.4 ; décision de Fable, E4/5.1.3). `SharedDuration` la porte sur la première quand : la seconde suit
**directement**, liée par `and` (la même phrase — jamais à travers « Then, » ni un point), imprime la durée, la première
n'en imprime aucune, et **les deux sont continues** — un verbe ou un prédicat qu'une durée qualifie (`give_modifier`,
`negate`, `set_value` ; `gains`, `becomes`, `cannot`, `can`, `will_not`). Une action qui arrive une fois (`draw`, `ko`,
`trash`, `rest`…) ne prend jamais de durée : « Draw 1 card and this Character gains [Rush] during this turn » garde la
pioche telle qu'imprimée. Rien ne cascade : la durée passe d'une instruction à celle qui la précède, pas plus loin.

## Le pluriel nu

<a id="pluriel-nu"></a>

Une catégorie imprimée au pluriel sans quantité ni article (« blue Events », « {Kurozumi Clan} type Characters ») est
marquée par le parseur de sélecteurs ; `BarePlural` y écrit `all` implicite (`implicit: true`, sans `source`) quand la
clause en fait **toutes** les cartes qu'elle décrit — **le sujet d'un énoncé** (la cible ou l'acteur imprimé en tête
de sa clause : « Your Character cards are played rested ») et **la cible d'un modificateur** (« Give blue Events in your
hand −1 cost »). Ailleurs la quantité reste `null` : « draw cards », « you cannot play Character cards », « battles
＜Strike＞ attribute Characters » et l'objet d'une condition ne désignent pas toutes les cartes, et `all` y serait une
lecture résolue et fausse.

<a id="valeur-choisie"></a>

**Une valeur choisie plus tôt** (`ChosenValues`, schéma 1.9, 1.3.5) : le parseur d'instructions écrit le filtre de
« the chosen cost » sans valeur et le marque ; seul l'effet connaît ses instructions, donc le référent se trouve ici —
la DERNIÈRE instruction imprimée avant lui qui fait choisir une valeur de cette caractéristique (`Instruction.chosen`) :
la valeur est `{chosen: <son identifiant>}`. Aucune : le filtre n'est pas résolu, ni ce qui le tient.

<a id="variante"></a>

**Une variante** (`Variant`, schéma 1.9, ADR 0269) : « If you have 15 or more cards in your trash, choose up to 1 …
with a cost of 6 or less **instead of a Character with a cost of 4 or less** » — pas un effet de remplacement : quand sa
condition tient, l'instruction prend la place d'un nœud de l'effet, qu'elle nomme dans `insteadOf`. Le parseur marque
l'instruction et ce que « instead of » nomme ; ici le nœud se cherche parmi les instructions ANTÉRIEURES, la plus proche
d'abord : une instruction nommée (« instead of drawing 1 card ») est celle du même verbe et de la même cible ; un groupe
nommé (« instead of a Character … ») est la cible de mêmes catégories et de mêmes filtres ; « instead » seul après une
sélection (« you may select … instead », une clause qui imprime sa propre condition après une autre — `EffectCategory`
n'en fait pas un remplacement) est la cible de l'instruction d'avant. Aucun nœud : la marque retourne dans
`_unparsed`. « you may … instead » garde `optional` : le joueur choisit la version.

<a id="dessus-ou-dessous-par-carte"></a>

**Dessus ou dessous, carte par carte** (`PerCardPosition`, schéma 1.9, ADR 0277, ADR 0280, ADR 0308) : toute arrivée
`top_or_bottom` en `any_order` porte `ZoneRef.perCard`, d'où que viennent les cartes — les cartes regardées (une cible
qui renvoie, `refersTo` : « them », « the rest ») comme des cartes choisies dans la main (« place 2 cards from your hand
at the top or bottom of your deck in any order », `P-103`) : le joueur place autant de cartes qu'il veut au-dessous, le
reste au-dessus, chaque groupe dans l'ordre qu'il choisit ; une mécanique pour N cartes. « reorganize them in any order
and place them at the top or bottom of your deck » imprime l'ordre avant le `place` : la marque de l'instruction qui
finit sur ces mots donne `any_order` au `place` lié par `and` qui suit, s'il arrive en `top_or_bottom` ; sinon les mots
retournent dans `_unparsed`.

<a id="evenement-remplace"></a>

**Un événement remplacé que nomme un prédicat** (`InsteadOfEvent`, schéma 1.9, ADR 0267) : « When your deck is reduced
to 0, you win the game **instead of losing**, according to the rules. » — ni une variante (aucun nœud antérieur de
l'effet n'est remplacé), ni un effet automatique (rien ne s'active après la défaite) : l'effet REMPLACE l'événement, et
l'événement de la fenêtre est la condition sous laquelle il l'est. Écrit quand l'effet a une instruction, une
déclarative dont le sujet est un joueur, et une fenêtre `when` dont l'événement est lu : catégorie `replacement`, aucune
fenêtre, `Effect.replaces` le sujet, `would` et le prédicat remplacé (`replacedPredicate`), sa `condition` l'événement
de la fenêtre. Sinon la marque retourne dans `_unparsed`. L'événement de défaite remplaçable que l'ADR 0267 évoque est
« une idée à confirmer » : c'est la lecture du texte, pas une règle du moteur.

<a id="remplacement-octroye"></a>

**Un remplacement octroyé** (`GrantedReplacement`, schéma 1.9, 8.1.3.4) : « [Counter] If any of your Characters would be
K.O.'d in battle during this turn, you may trash 1 card from your hand instead. » — la fenêtre propose `activated`, la
clause fermée par « instead » `replacement` ; aucune des deux seule n'est l'effet. Lu quand l'effet n'imprime que des
fenêtres d'activation, ni coût ni mot-clef d'effet, et UNE clause fermée par « instead » dont l'événement remplacé est
imprimé (en en-tête ou dans la clause) : l'effet est `activated`, sa seule instruction n'a ni verbe ni prédicat et porte
dans `granted` l'effet de remplacement (`{id}.e`) et dans `duration` la durée que l'événement imprimait, retirée de
lui : combien de temps l'effet octroyé vaut.

<a id="combat-declenche"></a>

**« If this Character battles … , <une action> » est un effet automatique** (`BattleWindow`, E4/5.1.27, ADR 0279) :
« [DON!! x1] [Once Per Turn] [Your Turn] If this Character battles your opponent's Character, set this card as active. »
(`ST02-010`) est la formulation ancienne de « When this Character battles … » (`ST05-010`, 8.1.3.1.1), déclenchée quand
le combat s'engage. Un effet `permanent` sans fenêtre, dont la condition d'en-tête est UNE feuille résolue du prédicat
`battles` sur `this`, et dont chaque instruction est une action (un verbe, aucun prédicat), devient `automatic` : sa
fenêtre `when` porte la condition comme événement (`{id}.w0`), ses restrictions restent ses conditions. Un effet sous
une fenêtre d'activation (`OP12-020`, `[Activate: Main]`) n'est pas touché.

<a id="fait-du-tour"></a>

**Un présent sur une durée, avant une action, est un fait du tour** (`PastFact`, E4/5.1.28, ADR 0306, schéma 1.9
`ConditionLeaf.past`) : « If this Leader battles your opponent's Character during this turn, set this Leader as
active » (`OP12-020`) — une action s'applique quand l'effet se résout, sa condition ne peut donc se vérifier que sur ce
qui est arrivé pendant la durée : la feuille est `past`, comme « If you have activated an Event … during this turn »
(`OP15-002`). Lu sur la condition d'une instruction qui est une action (un verbe, aucun prédicat) : une feuille d'un
prédicat sans verbe d'événement, une durée lue (après l'objet : `ConditionReader`). **Sous une interdiction, les mêmes
mots restent un événement attendu** : « If the selected Character attacks during this turn, your opponent cannot
activate [Blocker] » (`ST21-003`, `ST01-016`, `OP07-057`, `OP12-077`) — l'interdiction vaut pendant le tour et mord
quand l'attaque vient, après la résolution.

<a id="resultat-differe"></a>

**Un résultat de partie remplacé par le même résultat différé** (`DeferredGameResult`, E4/5.1.28, ADR 0307, 8.1.3.4,
6.6.1.1) : « Under the rules of this game, you do not lose when your deck has 0 cards. You lose at the end of the turn
in which your deck becomes 0 cards. » (`OP15-022`) — l'effet est `replacement` : `replaces` porte `would`, le prédicat
que la première phrase nie (`predicate_negation`, `OnePieceInstructionParser::negation()`) et l'événement que son
« when » imprime ; son instruction est le même prédicat, mis de côté jusqu'à la fenêtre que la seconde phrase imprime
(`Instruction.window`, `at_end_of_turn`), sans condition. Le tour de la fenêtre est celui où l'événement remplacé arrive,
que la seconde phrase redit (« the turn in which your deck becomes 0 cards ») : la redite est lue pour s'assurer qu'elle
est un événement, et reste dans la source de la fenêtre. Lu sur un effet `accordingToRules` sans fenêtre, coût,
condition ni catégorie, de deux phrases d'une instruction chacune, du même prédicat sur le même joueur ; toute autre
forme reste telle quelle.

<a id="portee-du-may"></a>

**La portée d'un « may »** (`OptionalScope`, schéma 1.9, 8.1.2) : « you may trash 1 card from your hand **and** rest 1
of your DON!! cards » — un seul choix pour les deux actions, comme un coût facultatif : l'instruction `optional` porte
`optionalScope`, l'identifiant de la dernière instruction non facultative qui la suit liée par `and`.


## L'événement d'un combat — la montée 1.10

<a id="evenement-du-combat"></a>

**L'événement que reprend la carte d'un combat** (`BattleEvent`, E4/5.1.31, schéma 1.10 `Selector.battle.event`) :
« At the end of a battle **in which this Character battles your opponent's Character** …, place the opponent's
Character you battled with … » (`OP04-047`, `ST08-013`) — la forme de la fenêtre `at_end_of_battle` finit sur « in
which » (lexique 1.33), et l'événement qu'elle ouvre est lu comme une condition (`battles`). Un groupe marqué
`battled_card` désigne l'OBJET de cet événement : son `event` est l'identifiant de la feuille résolue du prédicat
`battles` d'une fenêtre de l'effet ; sans elle, le groupe reste non résolu. Un groupe `attacking_card` garde `event`
`null` : le combat est celui de la fenêtre entre crochets (`on_opponents_attack`), qui n'écrit aucun événement. Le
validateur tient que l'événement repris est écrit avant le groupe (`earlier_referent`).

## Les diagnostics

<a id="diagnostics"></a>

Les diagnostics se **dérivent** de l'artefact et du segment, jamais d'un étage, pour qu'un nœud et son rapport ne
puissent pas se contredire. Ils sont rangés par section, puis par position :

| code | un par… | `node` |
|---|---|---|
| `unparsed` | fragment `_unparsed` | le nœud qui le porte |
| `unresolved` | nœud `resolved: false` qui ne garde aucun texte et ne contient aucun nœud déjà rapporté — la **cause**, pas chacun de ses ancêtres (un filtre non résolu, sans identifiant, se rapporte sur son sélecteur) ; et l'effet dont la lecture propre a échoué (catégorie `null`, remplacement sans événement) | le nœud |
| `dangling_reference` | référence à `target: null`, avec la source de son filtre | le sélecteur qui la porte |
| `parenthesis_dropped` | note explicative écartée (2.8.4.1), avec le mot-clef ou le symbole qu'elle explique | `null` |
| `parenthesis_unexplained` | parenthèse gardée comme écart à relire (2.8.4.2) | `null` |
| `consumed_unrepresented` | suite de jetons d'un corps de clause qu'aucune source d'instruction ni aucun `_unparsed` ne couvre, blancs et connecteurs entre deux instructions mis à part | l'instruction qui la précède |

**Une carte sans face** dans la langue de référence rend un artefact sans effet et **un** diagnostic `no_face` (schéma
1.5), section `text`, `node` et `source` à `null` ; les trois rapports et le registre lisent ce code. **Une carte sans texte** rend deux listes vides et aucun diagnostic (2.8.5).

## Ce que l'assembleur ne fait pas

<a id="limites"></a>

- Il n'écrit rien sur disque et n'est appelé par aucune commande (E4/4.1) ; il ne compte rien par Set (E4/4.2).
- Il ne corrige pas ce que les étages ne lisent pas : un `_unparsed` d'un étage reste tel quel.
- Il ne lit pas la phase d'une fenêtre sans crochets qui en prend une (`at_start_of_phase`) : une telle fenêtre irait
  dans l'`_unparsed` de l'effet, et le corpus n'en imprime aucune en tête d'effet.
- Il ne lit aucune durée de l'effet entier (`Effect.duration` reste `null`) et ne recouvre pas les actions d'un coût :
  ce qu'un coût laisse est déjà dans son `_unparsed`.
- Il ne valide pas : `OnePieceAstValidator` tient le schéma et cinq contrôles nommés — dont, depuis cet étage,
  `no_word` (aucune chaîne hors de `source`, `_unparsed` et du texte d'une référence n'est un mot d'une langue) et
  `modifier_sign` (la valeur d'un modificateur a le signe que `modifiers.json` donne à son identifiant).

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/assembler-measure.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/assembler-measure.php --json     # la même chose, en JSON
```

La mesure assemble chaque numéro du corpus suivi une fois et passe chaque artefact au validateur. Ses chiffres sont
publiés dans [la fiche E4/3.1](../../../../../docs/tasks/one-piece/E4-compilateur/3.1-onepieceastassembler.md#mesures-e4-3-1).
