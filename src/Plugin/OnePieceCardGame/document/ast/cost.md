# Le parseur de coût du compilateur One Piece — `OnePieceCostParser`

Le parseur de coût lit le **coût d'activation** d'un effet (8.3.1) — ce qui précède les deux points, tel que le
segmenteur l'a découpé ([`segmenter.md`](segmenter.md)) — et en rend le nœud `Cost` du schéma `CardAst` 1.1
([`schema.md`](schema.md)). Il est pur : ni base, ni horloge ; le même coût rend le même nœud, à l'octet. Aucun mot
d'une langue n'est écrit dans ses classes : toute forme imprimée vient du lexique ([`lexicon.md`](lexicon.md)), lue
par la lecture de référence de la notation (`LexiconFormPattern`), sur des frontières de jeton.

| fichier | ce qu'il fait |
|---|---|
| `Ast/Cost/OnePieceCostParser.php` | le point d'entrée : un `SegmentCost` (ou ses jetons) → `ParsedCost` |
| `Ast/Cost/CostReading.php` | les actions d'un coût, de gauche à droite, et leurs séparateurs |
| `Ast/Instruction/ImperativeReader.php` | **le lecteur d'action**, celui du parseur d'instructions ([`instruction.md`](instruction.md#imperatif)) : une action écrite à l'impératif → une `Instruction` |
| `Ast/Instruction/ImperativeDraft.php`, `ReadImperative.php`, `InstructionNode.php` | l'instruction en cours de lecture, lue, et sa forme au schéma |
| `Ast/Instruction/InstructionVocabulary.php`, `VerbForm.php` | ce que le parseur lit du lexique d'une langue, compilé |
| `Ast/Instruction/TokenSpan.php` | les jetons d'un coût et leurs positions en octets, pour faire correspondre une forme |
| `Ast/Cost/ParsedCost.php` | le nœud `Cost`, les anaphores rencontrées, le statut de la lecture |

## L'entrée et la sortie

<a id="contrat"></a>

```php
$parsed = $parser->parse(SegmentCost $cost, string $prefix, string $section, string $language): ParsedCost;
$parsed = $parser->parseTokens(array $tokens, bool $optional, string $prefix, string $section, string $language);
```

- `$prefix` est l'identifiant de l'effet (`t1`) ; le coût est `t1.k`, l'instruction de sa n-ième action `t1.k.i{n}`
  (n compte toutes les actions, symboles compris), un sélecteur sous elle `t1.k.i{n}.target` ou `.recipient`. Le
  préfixe doit ouvrir sur la lettre de la section (`t` pour `text`, `g` pour `trigger`), sinon l'appel est refusé.
- `parseTokens` prend les jetons d'un coût de son premier à son dernier, sans ses deux points ni ses notes ; quand
  `$optional`, un `you may` qui les ouvre est le marqueur — dans la source, pas une action.
- `ParsedCost::$node` est le nœud `Cost` : `id`, `source` (de `You may` ou de la première action à la dernière),
  `resolved`, `optional` (le drapeau du segmenteur, 8.3.1.4), `actions` dans l'ordre imprimé (8.3.1.1).
  `ParsedCost::$anaphora` nomme les sélecteurs anaphoriques ; `status()` dit `resolved`, `partial` (au moins une action
  lue, un reste ou un nœud non résolu) ou `unresolved` (aucune action lue).

## Les genres d'action

<a id="actions"></a>

| action | ce qui la lit | nœud | règle |
|---|---|---|---|
| le **symbole cerclé** (`➃`) | un jeton `don_symbol` dont le texte est une forme de `don-symbols` | `{symbol, value, source}` | 8.3.1.5 |
| **`DON!! −X`** | un jeton `don_minus` dont le mot-clef a le rôle `cost` dans `keywords.json` | `{keyword, value, source}` | 8.3.1.6, 10.2.10 |
| un **coût écrit en clair** (« trash 1 card from your hand ») | le lecteur d'action | `{instruction}` | 8.3.1 |

Deux actions se séparent par une virgule, par `and`, ou par les deux. `and` donne `link: and` à l'instruction qui suit ;
une virgule seule n'imprime aucun connecteur (`link: null`). `you may` au milieu d'un coût (« DON!! −1, You may rest
this Character ») rend optionnelle l'instruction qu'il ouvre, et sa source le comprend ; `You may` en tête rend le
**coût** optionnel, jamais sa première instruction.

**Le verbe élidé.** Une action sans verbe qu'ouvre un groupe nominal (« rest 1 of your DON!! cards **and this
Character** ») est l'objet du verbe de l'action précédente : une seconde instruction de même verbe, dont la source est
le groupe seul. C'est une lecture de la coordination, pas une hypothèse : sans verbe précédent, l'action est illisible.

## Le lecteur d'action

<a id="lecteur"></a>

`ImperativeReader` est **le seul lecteur d'impératif du plugin** : il vit sous `Ast/Instruction/`, avec le parseur
d'instructions qui lit de lui chaque impératif d'une clause ([`instruction.md`](instruction.md#imperatif)), et le
parseur de coûts l'appelle pour chaque action. Il lit, dans cet ordre :

1. **le verbe** — la plus longue forme, en tête de l'étendue, d'une entrée d'`instructions.json` ou d'un mot-clef de
   rôle `instruction` (`ko`, `trash`) ; une forme à trou `{selector}` (`set {selector} as active`,
   `turn {selector} face-up`) lit son groupe par le parseur de sélecteurs puis sa partie fermante. Quand plusieurs
   formes à trou d'une même entrée ne diffèrent que par leur partie fermante, celle-ci est un **état** de
   `card-states.json` (`face_up`) et va dans `state` ; une forme à trou seule porte son état dans le verbe
   (`set_active` : `state: null`) ;
2. **la cible** — un groupe nominal (`target`), lu par le parseur de sélecteurs ([`selector.md`](selector.md)) ; une
   lecture `count` (« 1 or more DON!! cards ») est une cible dont la quantité porte un comparateur ;
3. **les compléments**, dans n'importe quel ordre, chacun une fois : une zone et sa direction (`source` → `from`,
   `destination` → `to`, la zone rendue à part par le parseur de sélecteurs) ; un **destinataire** (`recipient`) — une
   préposition de destination suivie d'un groupe que nulle zone ne suit (« give 1 active DON!! card **to 1 of your
   Leader** ») ; un modificateur de `modifiers.json` et sa valeur signée, celle du jeton nombre, du signe que le
   dictionnaire donne à son identifiant ; une durée de `durations.json` ; un état de `card-states.json` imprimé après
   le groupe ou la zone (« … Life cards **face-up** ») ; les mots-clefs donnés et une phase, que le corps d'une clause
   imprime et un coût non. Deux compléments peuvent être joints par `and`.

Il s'arrête au premier jeton qu'aucune de ces parties n'ouvre : ce qui reste jusqu'au séparateur suivant est le
`_unparsed` de l'instruction, qui passe `resolved: false`. **Une forme partagée** (`give` : `give_don` ou
`give_modifier`) se tranche par son complément, comme le lexique le déclare : un modificateur lu donne
`give_modifier`, une carte DON!! donnée `give_don` ; sinon le verbe reste `null`.

Une instruction est résolue quand son verbe l'est, que chacun de ses sélecteurs est entièrement résolu, qu'aucune zone
consommée n'a dû être jetée, qu'aucune anaphore n'est ouverte et qu'aucun texte ne reste. Dans un coût, ses champs
`condition`, `predicate` et `choices` restent à `null` ou `[]`.

## La frontière avec le parseur d'instructions et l'assembleur

<a id="frontiere"></a>

- **Le parseur d'instructions (E4/2.4)** lit le corps des clauses avec ce même lecteur, et y ajoute ce qu'un coût
  n'imprime pas : la condition, la phrase déclarative, les options, la résolution des anaphores
  ([`instruction.md`](instruction.md)).
- **L'anaphore** (« shuffle **it** ») est rendue avec `refersTo: null` et sa sorte dans `ParsedCost::$anaphora` ;
  l'instruction est non résolue. Le schéma exige `refersTo` pour une anaphore : un tel nœud n'est pas encore un nœud
  d'artefact, et l'appelant qui connaît les sélecteurs précédents le complète.
- **Les références** (un nom, un type) gardent `target: null` : l'assembleur (E4/3.1) les résout contre le corpus.
- **Le paiement** d'un coût est l'affaire de l'exécution (E5) : le parseur ne dit pas si un coût peut être payé.

## Ce que le parseur ne lit pas

<a id="limites"></a>

- **Une alternative** (« trash 1 card from your hand **or** rest 1 of your DON!! cards ») : `or` entre deux actions ou
  deux groupes n'est pas un séparateur ; le second membre reste dans `_unparsed`.
- **Un mot que le lexique ne porte pas** : « You **can** trash » (aucune forme d'option ne l'imprime, l'action est
  illisible) ; « with a [Trigger] », une couleur (« black {Navy} type »), « a total of » sans « up to » — les manques
  du parseur de sélecteurs, que la mesure nomme.
- **Un groupe dont le propriétaire précède la quantité** (« your 1 active Leader ») : le parseur de sélecteurs ne le
  lit pas, et l'instruction reste sans cible.

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/cost-measure.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/cost-measure.php --json     # la même chose, en JSON
```

Le banc lit les sections anglaises du corpus suivi, puis celles du cache anglais du recensement quand il est là. Ses
chiffres sont publiés dans
[la fiche E4/2.5](../../../../../docs/tasks/one-piece/E4-compilateur/2.5-onepiececostparser.md#mesures-e4-2-5).
