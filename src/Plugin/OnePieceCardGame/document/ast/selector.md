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
   `owner: null`, comme l'article défini, la `source` couvrant les deux.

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

- un filtre de nombre (`cost`, `base_cost`, `power`, `base_power`) sans comparateur imprimé est `equal` ;
  `with a cost of {n} to {m}` est la forme composée que le lexique déclare, `between` avec `valueMax` ;
- deux noms ou deux types joints par la coordination sont **une** valeur `{any: […]}` ; `both the {type} and
  {type} types` donne un filtre par type, tous requis ;
- `other than` suivi d'un nom prend ce nom ; suivi de `this` et d'une catégorie, il exclut la carte qui porte l'effet
  (valeur `null`). La forme **elliptique** `other` — celle qu'une autre forme de la même entrée prolonge — devant un
  nom exclut la carte qui porte l'effet et laisse le nom au groupe : « no other [Fossa] » est une carte nommée ainsi
  autre que celle-ci (`other_than` à `null`, puis `name`), jamais une carte autre que [Fossa] ;
- une **couleur** et un **attribut** prennent la valeur de `OnePieceColor` / `OnePieceAttribute` à laquelle la
  variable du lexique mène leur mot (`values` : `red` → `{color: rouge}`, `<Slash>` → `{attribute: tranche}`) ; un mot
  que la table ne mène à rien laisse le filtre `resolved: false`, sans valeur ;
- un **mot-clef** se lit entre crochets (`[Blocker] Characters`, `with [Blocker]`) ou derrière `with a` / `and a`
  (formes de `selector:has_keyword`) ; des crochets qui y tiennent un nom de carte laissent le filtre non résolu ;
- un filtre derrière un marqueur du repli `negation` (« without a Counter », « without [Blocker] ») est ce filtre,
  `negated: true`.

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
| `filter` | un filtre en tête, plus long que toute quantité ou tout propriétaire au même endroit (« the {Navy} type », « 7000 power or more » après `has`) | aucun ; `filters` |
| `none` | l'étendue n'ouvre pas de groupe : rien n'est consommé | aucun |

## Les ambiguïtés et leur critère

<a id="ambiguites"></a>

Le critère est **la position dans le groupe**, jamais le silence :

- **`Life cards`** (`selector:life_card` ou `zones:life_zone`) et **`rest`** (`instructions:rest` ou
  `selector:rest_of_cards`) sont la **catégorie** quand une partie du groupe les précède (« your Life cards », « 2 or
  less Life cards », « the rest ») ; en tête de l'étendue, rien ne tranche : la lecture est `none` et rend les deux
  candidats (`ParsedSelector::$candidates`) — `rest` y est le verbe ;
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
effect ») : le schéma 1.2 l'écrit `CardEffect` ([`schema.md`](schema.md#montee-1-2)), que ce parseur ne produit pas
encore (E4/2.4.2). Rien n'est forcé — les mots possédés vont dans `_unparsed`, le groupe est `resolved: false` et n'est
plus possessif ; la mesure les compte à part. Ce qui n'est pas un effet (« your Leader's base power », « the opponent's Character ») reste à l'appelant.

## La frontière avec le parseur d'instructions et l'assembleur

<a id="frontiere"></a>

- **L'anaphore** (`it`, `them`, `they` → `pronoun` ; `the rest` → `rest_of_cards` ; `that card`, `those cards` →
  déterminant `demonstrative`) est rendue avec `refersTo: null` et `ParsedSelector::$anaphora` qui dit sa sorte. Le
  schéma exige `refersTo` pour ces trois lectures : le nœud rendu n'est donc **pas encore un nœud d'artefact**.
  L'appelant, qui connaît les sélecteurs précédents, le complète par `withReferent(identifiant)`.
- **La direction d'une zone** est rendue à côté de la zone (`$direction` : `source`, `destination`, `location`, ou
  `null` sans préposition). Une zone `location` (« on your field ») est déjà dans `Selector.zone` et dans la `source`
  du nœud ; une zone `source` ou `destination` n'y est pas : elle est consommée, rendue dans `$zone`, et l'appelant la
  range dans `Instruction.from` ou `Instruction.to`.
- **Un reste que l'appelant attribue au groupe** (« 1 DON!! card placed during your DON!! Phase ») se rattache par
  `withRemainder(jetons)` : la `source` s'étend, le texte va dans `_unparsed`, la résolution ne change pas.
- **L'identifiant** du nœud est composé du préfixe et du rôle reçus (`t0.i1` et `target` → `t0.i1.target`) ; le
  préfixe doit être celui de la section (`t` pour `text`, `g` pour `trigger`).
- **Les noms et les types** sont des `Reference` à `target: null` ; l'assembleur (E4/3.1) les résout.

## Ce que le parseur ne lit pas

<a id="limites"></a>

- **Les comparaisons à une quantité calculée** (« the number of », « equal to or less than the number of ») : le mot
  sauté les garde dans `_unparsed`, le nœud est non résolu, la mesure les compte.
- **Une forme que le lexique ne porte pas** n'est pas lue : `any of` (« any of your Characters », `any` seul est une
  quantité), `with the {attribute} attribute` et `{attribute} or {attribute} attribute`, `a total of {n}` sans
  `up to` et `a total of up to {n}`, `{n} total of` sans `up to`. La mesure les nomme.
- **Une composition non déclarée** est lue non résolue : `selector.json` déclare celles que les cartes impriment.
- **Un attribut sans mot** (OP04-042, OP06-026, ST32-001 impriment « your  attribute », l'attribut perdu à la récolte)
  laisse le filtre non résolu.
- **`or` entre deux filtres** (« with a cost of 0 or with a cost of 8 or more »), **entre un nom et un type** (« [Megalo]
  or {Neptunian} type cards ») ou **entre une catégorie et un mot-clef** (« an Event or [Trigger] ») : `Selector.filters`
  sont tous requis, et `{any: […]}` coordonne les valeurs d'**une** caractéristique (`ReferenceAlternatives`) ;
  l'alternative entre deux caractéristiques est le `FilterAny` du schéma 1.2, que ce parseur n'écrit pas encore
  (E4/2.3.2). La coordination est sautée, le second filtre non résolu.
- **`and` entre deux épithètes** (« all of your [San-Gorou] and [Sanji] Characters », « [Donquixote Rosinante] and
  {Heart Pirates} type Characters ») : c'est une réunion, pas deux filtres requis ; le groupe reste non résolu.
- **« with both the {T} type and a [Trigger] »**, **« no base effect »**, **« Choose one »** (une quantité sans
  catégorie, `CategoryId` n'ayant rien pour une option) : non résolus.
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
[la fiche E4/2.3.1](../../../../../docs/tasks/one-piece/E4-compilateur/2.3.1-le-parseur-de-selecteurs-apres-le-parseur-d-instructions.md#mesures-e4-2-3-1).
