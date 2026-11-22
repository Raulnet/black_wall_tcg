# Le lexique du compilateur du texte One Piece

Le lexique dit, **pour une langue**, quelles formes les cartes impriment de chaque entrée des dictionnaires fermés du
compilateur : `[On Play]` est `keywords:on_play`, `up to {n}` est `selector:up_to_n`, `during this battle` est
`durations:this_battle`. Les dictionnaires (`Resources/Dictionary/*.json`,
[ADR 0209](../../../../../docs/adr/0209-les-dictionnaires-du-compilateur-one-piece-se-referent-aux-mots-clefs-par-role.md)) nomment
une entrée et disent ce qu'elle fait ; ils ne portent aucune forme imprimée. Le lexique ne redéfinit aucune entrée : il
la désigne par son dictionnaire et son identifiant. Les dictionnaires qu'il couvre forment une liste fermée
(`Lexicon.schema.json`) : les treize de la E4/1.3 et `keywords.json`, `causes.json` (« in battle », « by … effect ») et
`values.json` (« the number of », « for every », « for each of », « an additional », « also »), qui ne sont la valeur
d'aucun `enum` du schéma `CardAst` et nomment ce que le lexique relie aux nœuds `Cause`, `Count` et aux drapeaux
`Modifier.additional` et `Instruction.also`
([ADR 0217](../../../../../docs/adr/0217-le-lexique-du-compilateur-one-piece-apres-le-schema-1-2.md),
[ADR 0219](../../../../../docs/adr/0219-leave-et-also-entrent-dans-le-schema-cardast-one-piece-1-4.md)). Le verbe
`leave` (4.11) a la forme `removed` (« cannot be removed from the field »), lue après un auxiliaire et `be`. La 1.8
([ADR 0222](../../../../../docs/adr/0222-le-schema-cardast-one-piece-1-6-la-circonstance-l-exception-et-la-forme-longue.md)) ajoute le dictionnaire `circumstances` (« on the turn in which it is played », 3.7.4),
le connecteur `unless` et les [formes longues](#formes-longues) d'un mot-clef. La 1.9
([ADR 0225](../../../../../docs/adr/0225-le-lexique-du-compilateur-one-piece-1-9-as-active-une-liste-de-noms-et-negate-the-effect-of.md))
ajoute `as active` (`card-states:active`, l'état d'arrivée d'une carte DON!! ajoutée, 3.9.3), `{name}, {name}, or
{name}` (`selector:name`, trois noms en une valeur `any`) et `negate the effect of {selector}` et son pluriel
(`instructions:negate`, le groupe du trou étant la carte dont l'effet est invalidé, 8.2.1.1). La 1.10
([ADR 0226](../../../../../docs/adr/0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md)) ajoute `multicolored`
(`selector:multicolored`, 2.3.6), les formes qui [nomment une caractéristique](#caracteristiques), le compte de noms
distincts (`values:card_name`), « additional » seul et le possessif d'un pluriel (« cards' »).

| fichier | rôle |
|---|---|
| `Resources/Dictionary/lexicon.en.json` | le lexique anglais, langue de référence ([ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) |
| `Resources/Schema/Lexicon.schema.json` | le schéma d'un lexique, de **n'importe quelle** langue |
| `Ast/Lexicon/OnePieceLexicon.php` | le service de lecture : pour une langue, la table forme → candidats et les formes d'une entrée |
| `Ast/Lexicon/LexiconFormPattern.php` | la lecture de référence de la notation : une forme compilée en expression PCRE |
| `tools/onepiece/ast/lexicon-coverage.php` | la mesure : ce que le lexique reconnaît du recensement et de cent textes réels |

Le service rend des **tables** ; il ne lit aucun texte de carte, ce qui est le travail du lexeur (E4/2.1).

## La notation d'une forme

<a id="notation"></a>

Une forme est **du texte imprimé**, dans une notation fermée qui n'est pas une expression régulière :

- un caractère s'écrit tel que la carte l'imprime : `K.O.`, `[Activate: Main]`, `DON!! −{n}`, `your opponent's` ;
- **une** espace représente toute suite de blancs de la carte ; une forme ne commence ni ne finit par une espace et
  n'en écrit jamais deux de suite ;
- `{nom}` est une **variable**, et son nom est pris dans une liste fermée par le schéma : `n`, `m`, `type`, `quote`,
  `name`, `attribute`, `color`, `selector`. Une accolade hors d'une variable est refusée (`{Navy}` s'écrit `{type}`) ;
- une forme qui commence (finit) par une lettre ou un chiffre ne commence (finit) jamais au milieu d'un mot :
  `trash` ne lit pas `trashed`, `card` ne lit pas `cards`.

Trois exemples :

| forme | ce qu'elle lit | entrée |
|---|---|---|
| `with a cost of {n}` | « with a cost of 3 » | `selector:cost` |
| `set {selector} as active` | « set up to 2 of your DON!! cards as active » | `instructions:set_active` |
| `[DON!! x{n}]` | « [DON!! x1] » | `keywords:don_x` |

Une forme cite **au moins une carte qui l'imprime** (`cards`), vérifiée par le test du lexique sur la face anglaise du
corpus suivi (`Cards/cards.normalized.json`) : aucune forme n'entre sans carte (⚖️ E4-7), et rien n'est complété par
symétrie — `{n} base power` n'est pas une forme, parce que toutes les cartes qui l'impriment l'impriment après `with` ou `and`.

<a id="variables"></a>

**Les variables** sont définies par le fichier de la langue, pas par une classe, en quatre sortes :

| sorte | variables | ce qu'elle lit |
|---|---|---|
| `integer` | `n`, `m` | des chiffres |
| `delimited` | `type` `{…}`, `quote` `"…"`, `name` `[…]`, `attribute` `<…>` ou `＜…＞` | une portée entre deux délimiteurs, résolue contre le corpus par les parseurs (⚖️ E4-6) |
| `words` | `color` | l'un des mots que le fichier liste (`red`, `green`… en anglais) |
| `gap` | `selector` | ce que lit une autre grammaire (le sélecteur, E4/2.3), entre deux parties d'une forme discontinue |

**Les valeurs d'une variable** (`values`) relient un mot imprimé — ou le contenu entre délimiteurs — à la valeur d'un
enum du plugin : `color` mène `red` à `rouge` (`OnePieceColor`), `attribute` mène `Slash` à `tranche`
(`OnePieceAttribute`), chaque mot avec les cartes qui l'impriment dans un texte d'effet. Une valeur de l'enum qu'aucune
carte n'imprime est listée dans `unprintedValues` avec sa raison (`distance`, `interrogation`), jamais inventée ; le
test du lexique tient la table égale à l'enum dans les deux sens. Les valeurs sont celles de l'enum, en français ; les
mots sont ceux de la langue.

Un mot-clef imprimé l'emporte sur `{name}` : à longueur égale, la forme qui imprime le plus de caractères gagne, et
`[Blocker]` en imprime plus que `{name}`.

## Les replis

<a id="replis"></a>

Le recensement (E4/0.2) ne replie que des valeurs : ni la casse, ni le pluriel, ni la personne d'un verbe. C'est ici
que cela se décide, et chaque repli est **nommé** dans le fichier de la langue (`folds`). Deux sortes :

**Les replis `read`** s'appliquent quand une forme est compilée ; ils ne sont jamais listés.

| repli | ce qu'il fait | exemple |
|---|---|---|
| `sentence_case` | une forme écrite en minuscule se lit aussi capitalisée — jamais l'inverse | `up to {n} of` lit « Up to 1 of » ; `Character` ne lit pas « character » |
| `typography` | l'apostrophe courbe est l'apostrophe droite, l'espace insécable une espace | `your opponent's` lit « your opponent’s » |
| `minus_sign` | les quatre signes moins que les cartes impriment se lisent comme U+2212 | `−{n} power` lit « －2000 power », « -2000 power », « –2000 power » |
| `optional` | « may », « can » devant une forme d'`instructions` ou de `keywords` mènent à la même entrée | `add` lit « may add », `trash` lit « can trash » |
| `possessive` | « 's » après une forme de `selector` mène à la même entrée ; « ' » aussi, après un pluriel (1.10) | `Leader` lit « Leader's » ; `card` lit « cards' » |
| `negation` | « without », « without a », « without an », et « a different » devant une caractéristique comparée à d'autres cartes (1.6), devant une forme de `selector` en font la négation — le parseur ne la lit que devant un filtre | `Counter` lit « without a Counter » ; `color than` lit « a different color than » |
| `predicate_negation` | « don't », « do not » devant une forme de `predicates` en font la négation — le parseur ne la lit que dans une condition, seul nœud qui porte `negated` | `have` lit « don't have » |
| `next` | « next » devant une forme de `phases` : la prochaine occurrence de la phase (`PhaseRef.next`) | `Refresh Phase` lit « next Refresh Phase » |
| `obligation` | « must » entre un sujet et une forme d'`instructions` : l'instruction obligatoire, ce que l'absence de « may » dit déjà (8.1.2) — rien de plus n'est écrit, `optional` reste faux (lexique 1.15, [ADR 0235](../../../../../docs/adr/0235-le-lexique-du-compilateur-one-piece-1-15-la-puissance-de-base-une-plage-de-puissance-must-et-distinct-selection.md)) | `place` lit « your opponent must place » |
| `either` | « either » devant le premier de deux sujets que joint `or` en annonce l'alternative, celle que `or` dit seul — le parseur ne le lit qu'en tête d'une condition (lexique 1.18, [ADR 0238](../../../../../docs/adr/0238-le-lexique-du-compilateur-one-piece-1-18-either-et-deux-familles.md)) | « if either you or your opponent has 0 Life cards » |
| `effect_possessor` | « of » après le nom d'un effet nu nomme les cartes dont c'est l'effet, `Cause.of` — rattaché aux causes et non au sélecteur, dont « of » précède des formes dans d'autres sens (« the same number of cards ») ; le lecteur de causes seul le lit (lexique 1.20, [ADR 0240](../../../../../docs/adr/0240-le-lexique-du-compilateur-one-piece-1-20-colors-include-effects-of-et-quatre-familles.md)) | « by effects of Characters without the ＜Special＞ attribute » |
| `only` | « only » entre le joueur sujet et une forme de `has` : une condition sur TOUS les Personnages du joueur, écrite comme « the only Characters on your field are … » — le lecteur de conditions seul le lit, après le sujet `you` d'une feuille (lexique 1.21, [ADR 0241](../../../../../docs/adr/0241-le-lexique-du-compilateur-one-piece-1-21-only-have-et-trois-familles.md)) | « If you only have Characters with a type including "GERMA" » |
| `total` | « a total of » entre une forme de `has` et le groupe compté d'un joueur sujet : le compte d'UN groupe dont les cartes sont réparties sur plusieurs autres, la feuille de « you have N … » — le lecteur de conditions seul le lit, après le sujet `you` SEUL, l'objet une sélection comptée lue en entier sans propriétaire, zone ni anaphore (lexique 1.22, [ADR 0242](../../../../../docs/adr/0242-le-lexique-du-compilateur-one-piece-1-22-trois-noms-sans-virgule-a-total-of-et-trois-familles.md)) | « If you have a total of 2 or more given DON!! cards » |
| `option_dash` | le tiret se lit comme la puce, **en tête de ligne seulement** (`position: line_start`) : jamais dans le repli global des caractères | « - Trash 1 card » ouvre une option |

**La négation est un repli, pas une entrée ni une forme d'un filtre** : elle ne nomme rien que les dictionnaires
définissent (le nœud porte `negated`, pas un identifiant), elle s'imprime devant tout filtre (`Counter`, `[Blocker]`,
`[On Play] effect`) et une forme par filtre la recopierait autant de fois — c'est exactement ce qu'est un marqueur.
**Celle d'un prédicat aussi**, pour la même raison (`predicate_negation`) : « don't » s'imprime devant `have`, `do not`
devant `have`, `become`, `lose` — une forme par prédicat la recopierait. `did` garde ses formes « don't », « do not »,
parce que les cartes les impriment seules (« If they do not, » OP05-099) : la forme lue s'ouvre alors sur le marqueur,
et la condition est niée. **`next` devant une phase est un repli de même sorte** : il ne nomme rien, `PhaseRef.next`
le porte.

**Un chiffre cerclé est une forme de `don-symbols` qui porte sa valeur** (`value` : `➁` vaut 2) ; le lexeur lit les
chiffres cerclés et leur valeur de là, et seulement ceux qu'une carte imprime. **Un mot imprimé à la place d'un nombre**
la porte aussi : `one`, `one of` (1) et `no` (0) sont des formes de `selector:exactly_n`, dont le parseur de sélecteurs
lit la valeur.

`optional` ne dit pas que l'instruction est optionnelle : l'option est lue par le segmenteur (E4/2.2), le lexique dit
seulement que le verbe est le même.

**Les replis `listed`** relient deux formes **listées** d'une même entrée ; ils ne génèrent rien. Une forme qui en
porte un nomme la forme qu'elle replie (`of`), et le test tient qu'elle en est la suite par l'un des suffixes déclarés.

| repli | suffixes | exemples |
|---|---|---|
| `plural` | `s` | `cards` de `card`, `Characters` de `Character`, `Life cards` de `Life card` |
| `third_person` | `s`, `es`, `'s` | `trashes` de `trash`, `adds` de `add`, `K.O.'s` de `K.O.` |
| `past_participle` | `ed`, `d`, `'d` | `revealed` de `reveal`, `placed` de `place`, `K.O.'d` de `K.O.` |

Un pluriel qu'aucune carte n'imprime n'est pas une forme : `Leaders` est listé parce qu'OP09-025 l'imprime, alors que
`gives` ou `selects` ne le sont pas. Une forme irrégulière (`chosen`, OP11-066) est une forme de base de son entrée.

## Les formes ambiguës

<a id="ambiguites"></a>

Une forme que deux entrées listent est **déclarée** (`ambiguities`), avec ses candidats et ce qui la tranche ; le test
refuse une forme partagée sans déclaration, et une déclaration dont les candidats ne sont pas exactement les entrées qui
listent la forme. Le lexique rend **tous** les candidats ; il ne choisit jamais. Deux relations :

- `choice` — la forme est **l'une** de ses entrées, et le parseur tranche ;
- `compound` — la forme est **toutes** ses entrées à la fois.

| forme | relation | candidats | ce qui tranche |
|---|---|---|---|
| `give` | `choice` | `instructions:give_don`, `instructions:give_modifier` | le complément : une carte DON!! donnée à une carte, ou un modificateur signé |
| `trash` | `choice` | `keywords:trash`, `zones:trash_zone` | la position : après un déterminant ou une préposition de zone, la défausse ; en tête de clause, le verbe |
| `rest` | `choice` | `instructions:rest`, `selector:rest_of_cards` | la position : après « the », les cartes restantes ; en tête de clause, le verbe |
| `Life cards` | `choice` | `selector:life_card`, `zones:life_zone` | la position : complément d'une position ou d'une préposition, la zone ; compté ou désigné, la catégorie |
| `than` | `choice` | `values:fewer_than`, `values:more_than` | la forme qui a ouvert la comparaison : après « less », strictement moins ; après « more », strictement plus (lexique 1.14, [ADR 0234](../../../../../docs/adr/0234-le-lexique-du-compilateur-one-piece-1-14-un-filtre-compare-a-un-compte-more-than-et-neuf-familles.md)) |
| `with a cost of {n} to {m}` | `compound` | `selector:cost`, `selector:between` | rien : la forme porte le filtre et son comparateur |
| `with {n} to {m} power` | `compound` | `selector:power`, `selector:between` | rien : la forme porte le filtre et son comparateur (OP06-015 — lexique 1.15) |
| `{n} or less power`, `{n} or more power`, `with {n} or more power` | `compound` | `selector:power`, `selector:or_less` / `selector:or_more` | rien : le comparateur est imprimé entre le nombre et « power » (OP01-120, ST01-002, OP09-019 — lexique 1.6, [ADR 0218](../../../../../docs/adr/0218-le-lexique-du-compilateur-one-piece-apres-le-parseur-de-selecteurs-1-2.md)) |
| `with a DON!! card given`, `with {n} or more DON!! cards given`, `{n} or more DON!! cards given` | `compound` | `selector:given_don`, `selector:or_more` | rien : la forme porte le filtre et son comparateur ; « a » vaut 1 (lexique 1.27) |
| `any` | `choice` | `selector:any_number`, `selector:each` | le prédicat de l'instruction : sous une interdiction (`cannot`), personne ne choisit — `each` (« cannot attack any card other than … », OP01-051) ; ailleurs, un choix ou un existentiel — `any_number` (lexique 1.8) |
| `attack` | `choice` | `instructions:attack`, `predicates:attacks` | la position : après `cannot` ou `can` (« cannot attack », « can also attack »), l'action qu'une instruction interdit ou permet ; nom d'un possesseur ou conjugué après son sujet (« this Leader's attack deals damage », « When this Leader attacks »), l'événement |
| `during the turn in which` | `compound` | `connectors:if`, `values:past_turn` | rien : la forme ouvre la condition et dit que son événement est un fait de ce tour (ST33-004 — lexique 1.28, [ADR 0283](../../../../../docs/adr/0283-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-seconde-part-de-la-montee-1-9.md)) |

`rest` et `rested` ne se confondent pas : `rested` est une autre forme, celle de `card-states:rested`.

**Le verbe `attack` et l'événement `attacks` se distinguent par ce qu'ils disent** : le verbe est ce qu'une instruction
interdit ou permet de faire (« your opponent cannot attack any card other than … », OP01-051 ; « can also attack your
opponent's active Characters », OP01-021) — la carte qui attaque en est l'acteur, ce qu'elle attaque la cible ;
l'événement est ce qu'une fenêtre ou une condition attend (« When this Leader attacks », OP03-001). La forme `attack`
de l'événement cite les cartes où « attack » est le nom de l'attaque (OP03-040, OP03-041, OP03-047), plus des rappels
de [Rush] et de [Blocker] qu'elle citait avant que le verbe existe. **« attacked » est le participe du verbe** (lexique
1.13, [ADR 0232](../../../../../docs/adr/0232-le-lexique-du-compilateur-one-piece-1-13-less-than-et-attacked.md)) : « When this Leader attacks or **is attacked** » (OP03-001) — avec `is`, le sujet
subit l'attaque (`ConditionLeaf.verb` `attack`), ce que l'événement `attacks` ne dit pas. Le nom de l'attaque après un possessif, suivi d'un événement (« this Character's attack
deals damage »), fait de la carte le sujet de l'événement et de `battle` sa cause (lexique 1.28,
[`instruction.md#attaque-d-une-carte`](instruction.md#attaque-d-une-carte)).

## Les recouvrements

<a id="recouvrements"></a>

Une forme peut recouvrir une autre lecture sans qu'une seconde entrée la liste : elle est le début d'une forme plus
longue d'une autre entrée (`longer`), ou les cartes l'impriment aussi hors de son entrée (`outside`). Ce n'est pas une
ambiguïté — une seule entrée liste la forme —, mais c'est une lecture que le parseur doit trancher : le lexique la
**déclare** (`overlaps`), et `LexiconOverlapsTest` tient chaque déclaration contre le lexique et les cartes, et la
liste exacte.

| forme | entrée | ce qui la recouvre | ce qui tranche |
|---|---|---|---|
| `that` | `selector:demonstrative` | `that has`, `that is`, `that would` (`predicates`) | suivi d'un prédicat, le pronom d'une relative (« a [Blocker] Character that has 2000 or less power », OP01-120 ; « … that would be removed », l'événement remplacé de ce qu'un joueur a, OP10-032, lexique 1.19) ; suivi d'un nom, le démonstratif |
| `in` | `zones:location` | `in battle`, `in battle by` (`causes:battle`) | devant une zone, le lieu ; « in battle », la cause (OP02-100) et son auteur (OP01-024) |
| `by` | `causes:card_effect` | hors de l'entrée : « reduced by 1 » (OP02-025, OP05-097), « by your opponent » sans effet (EB05-061, OP15-098) | la cause n'est lue que devant un sélecteur d'effet |
| `the` | `selector:definite` | `the number of`, `the total of` (`values:count`) | devant un groupe nominal, le défini ; « the number of », un compte |
| `equal to` | `selector:equal` | `equal to or less than` (`selector:or_less`) | la plus longue l'emporte |
| `can` | `predicates:can` | les formes longues de `keywords:rush_character` (« can attack Characters on the turn in which it is played ») | la plus longue l'emporte, lue après le sujet avant tout prédicat ; « can » seul est l'auxiliaire d'une permission |
| `an` | `selector:indefinite` | `an additional` (`values:additional`) | devant un modificateur, « an additional » ; « additional DON!! card » (EB04-031) n'est pas un modificateur, et reste un mot |

Aucune forme ne commence par `for` hors de `for every`, `for each` et `for each of` : les cartes anglaises n'impriment aucune durée en
« for » — il n'y a pas de recouvrement à déclarer.

## Les formes longues d'un mot-clef

<a id="formes-longues"></a>

Une forme d'une entrée de `keywords` peut être sa **forme longue** (`longForm: true`, [ADR 0221](../../../../../docs/adr/0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md)) :
le texte en toutes lettres qui dit exactement ce que dit le mot-clef, et que le parseur lit comme lui. Elle n'entre ici
que **déclarée** dans `keywords.json` (`english.longForms`), avec une carte qui l'imprime hors de son rappel — un test
tient les deux listes égales. `rush_character` en a deux : « can attack Characters on the turn in which it is
played » et son pluriel « … they are played ». La forme ouvre sur l'auxiliaire (`can`), qu'elle recouvre
([recouvrements](#recouvrements)) : le rappel du mot-clef l'imprime ainsi mot pour mot.

## Les formes qui nomment une caractéristique

<a id="caracteristiques"></a>

Une forme d'une entrée de `instructions` peut être le **participe passé d'un verbe dont aucune carte n'imprime
l'impératif** (`participle: true`, lexique 1.16) : « **removed** » (`leave`, 4.11). Elle se lit comme une forme repliée
`past_participle`, sans forme de base — `fold` et `of` disent un repli vers une forme **imprimée**, et « remove » ne
l'est sur aucune carte : l'inventer pour la replier serait une forme sans carte.

Une forme d'une entrée de `selector` peut **nommer** la caractéristique d'un filtre comparable sans la comparer
(`characteristic: true`, lexique 1.10) : « **the base power of** all of your Characters … becomes 8000 », « your
Leader's **base power** becomes 7000 », « Set **the power of** … to 0 », « **The counter of** … becomes +2000 » — la
caractéristique qu'une valeur fixée porte (`Instruction.value`, schéma 1.7, 4.12.1). Le parseur de sélecteurs ne la lit
pas (elle ne filtre rien) ; le parseur d'instructions la cherche devant le sujet d'un `becomes`, après un sujet
possessif, en tête du trou de `set_value` et de `swap`, après « Choose a » et « the chosen », après le nombre d'un
compte (« per 1 **cost** on … »). Les entrées qui en portent : `power` (« the power of », « power » après un possessif),
`base_power`, `cost` (« the cost of », « cost ») et `counter_symbol`, dont c'est la seule forme.

**`values:card_name`** a les formes « with a different card name », son pluriel et « and different card names » : le
compte de noms distincts (`Count.distinct`, 2.1), ou ce que les cartes choisies ont de distinct (`Selector.distinct`,
lexique 1.27) ; **`values:same_as`** (« the same as ») ouvre une valeur recopiée et **`values:chosen_value`** (« the
chosen ») une valeur choisie plus tôt (lexique 1.27, schéma 1.9) ; **`values:additional`** a aussi la forme « additional » seule, devant un groupe qu'une
instruction prolonge ([recouvrements](#recouvrements)).

Une forme peut être la **coquille d'une face anglaise**, quand l'autre face de la même carte dit le sens sans
ambiguïté : « K.O. up to 1 of your opponent's Characters **with a cost 5 or less** » (`OP10-079`, la face française
« ayant un coût de 5 ou moins ») est la forme `with a cost {n}` de `selector:cost` (lexique 1.19,
[ADR 0239](../../../../../docs/adr/0239-le-lexique-du-compilateur-one-piece-1-19-une-coquille-une-relative-et-deux-familles.md)),
avec sa seule carte ; la forme dit ce que la carte imprime, elle ne corrige rien.
« Up to 1 of your Leader or **Charactes** gains +3000 power » (`OP17-076`, la face française « Leaders ou
Personnages ») en est une autre : la forme `Charactes` de `selector:character` (lexique 1.26,
[ADR 0246](../../../../../docs/adr/0246-le-lexique-du-compilateur-one-piece-1-26-monocolored-une-coquille-et-trois-familles.md)).

Une forme peut dire la **négation de son entrée** sans en imprimer le marqueur (`negated`, lexique 1.26) :
« Your **monocolored** Leader » (`OP17-005`) est la forme `monocolored` de `selector:multicolored`, lue comme le filtre
nié — une carte d'une seule couleur n'est pas multicolore, toute carte ayant des couleurs (2.3.2, 2.3.6) — et, comme
une épithète, devant la catégorie. « Characters **without a [When Attacking] effect** » (`EB03-001`) est la forme
niée `without a {name} effect` de `selector:has_keyword` (lexique 1.27).

**Les formes de la montée 1.9** (lexique 1.27, [ADR 0282](../../../../../docs/adr/0282-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-montee-1-9.md)) :
`selector:name_including` (« card name includes {quote} »), `selector:no_base_effect` (« with no base effect », « and no
base effect »), `selector:given_don` (« with a DON!! card given », « a » valant 1 comme « one » vaut 1, et deux formes
« … N or more DON!! cards given »), `selector:owners` (« of the owner's choosing », après un ordre),
`instructions:swap` (« swap {selector} with each other »), `values:for_every` (« per »), `selector:cost` (« and a total
cost of {n} », une somme) et `selector:don_card` (« DON!! Card », la majuscule de la face anglaise d'`OP18-078`).

**Un coût peut être imprimé AVANT la catégorie** : « Give up to 1 of your opponent's **0 cost** Characters −3000
power » (`OP14-083`) est la forme `{n} cost` de `selector:cost` (lexique 1.23,
[ADR 0243](../../../../../docs/adr/0243-le-lexique-du-compilateur-one-piece-1-23-le-cout-avant-la-categorie-et-une-famille.md)),
comme `{n} power` ; un modificateur de coût (« −2 cost ») reste un modificateur, que l'impératif lit avant.

**La puissance s'imprime aussi « with a power of {n} »** : « trash 1 Character card **with a power of 6000 or less**
from your hand » (`OP15-003`) est une forme de `selector:power` (lexique 1.24,
[ADR 0244](../../../../../docs/adr/0244-le-lexique-du-compilateur-one-piece-1-24-a-power-of-et-huit-familles.md)),
comme « with a base power of {n} » l'est de `selector:base_power`.

**La cible nouvelle d'une attaque s'imprime aussi « change the target of the attack to »**, et « … of that attack
to » : « Change the target of the attack to your [Eustass"Captain"Kid] with 5000 base power or more » (`ST36-005`) est
une forme de `instructions:change_attack_target` (lexique 1.25,
[ADR 0245](../../../../../docs/adr/0245-le-lexique-du-compilateur-one-piece-1-25-change-the-target-of-the-attack-et-deux-familles.md)),
comme « change the attack target to » ; le groupe qui suit est la carte que l'attaque vise désormais (7.1.1.2).

**Un filtre peut imprimer lui-même son verbe** après un sujet possessif : « your Leader's **type includes** "X" »
(`type includes {quote}`) et « If your Leader's **colors include blue** » (`OP11-080`, la forme `colors include
{color}` de `selector:color`, lexique 1.20) donnent le prédicat `includes` et ce filtre pour objet ; une carte de
plusieurs couleurs possède chacune d'elles (2.3.5).

## Ce qui se lit sans forme propre

<a id="compositions"></a>

Trois familles que le schéma 1.2 écrit n'ont **pas de forme à elles** : elles sont la suite de formes que le lexique
porte déjà, et une forme par carte les recopierait (la raison du repli `negation`). `LexiconOverlapsTest` tient chacune,
sur une carte qui l'imprime, pavée exactement par les formes de ses entrées :

- **l'anaphore par participe** — `the` puis le participe passé du verbe dont elle reprend la cible : « the revealed »
  (OP01-063), « The selected » (OP01-085), « the returned » (OP01-002), « the chosen » (OP15-031 ; « chosen » est
  irrégulier, son repli `past_participle` de « choose » déclaré par le lexique 1.31), « the trashed »
  (EB02-039) ;
- **l'acteur d'un verbe conjugué ou d'une interdiction** — `your` et `opponent`, puis le verbe à la troisième
  personne ou un prédicat : « Your opponent chooses » (OP01-038), « Your opponent cannot activate » (OP01-120), « This
  Character can » (OP01-112) ;
- **l'effet d'une carte** (`CardEffect`) — `this`, `card` et son possessif, la fenêtre entre crochets, `effect` :
  « this card's [Main] effect » (OP01-115).

## Les entrées sans forme imprimée

Une entrée de dictionnaire a au moins une forme, ou elle est listée dans `unprinted` avec sa raison — et le test du
lexique tient cette liste lui-même, de sorte qu'une entrée ajoutée à un dictionnaire le fait échouer tant que le
lexique ne dit pas comment les cartes l'impriment :

| entrée | raison |
|---|---|
| `effect-categories:automatic`, `effect-categories:activated` | se lisent par leur fenêtre (un mot-clef de rôle `automatic_window` ou `activation_window`, `windows:when`) |
| `effect-categories:permanent` | c'est l'absence de fenêtre |
| `keywords:end_of_opponents_turn` | aucune carte anglaise n'imprime `[End of Your Opponent's Turn]` |
| `selector:state` | ses valeurs sont les entrées de `card-states` (`valuesFrom`), qui portent les formes |

## Ce que le lexique ne porte pas

<a id="ce-que-le-lexique-ne-porte-pas"></a>

Le lexique ne porte que des formes d'entrées : un mot qu'aucune entrée ne nomme reste un mot. La mesure les compte ;
ce sont **ce que les dictionnaires n'ont pas** : `multicolored` (2.3.6 : une carte de plusieurs couleurs — ni une
couleur ni un filtre que le schéma porte), « additional » devant une carte DON!! (« give up to 1 additional DON!!
card », EB04-031), « haven't » (OP01-062 : la négation collée au prédicat, que le repli `predicate_negation` ne lit
pas), « own » (« using your own effects », OP02-004). `there is`, `there are` sont des formes de `predicates:is`
(E4/1.4.2) : le prédicat d'une condition d'existence, imprimé avant son sujet.

**Des formes imprimées que le lexique ne porte pas, parce qu'un parseur les lirait faux ou moins bien** — chacune
mesurée ([fiche E4/1.4.3](../../../../../docs/tasks/one-piece/E4-compilateur/1.4.3-le-lexique-apres-le-schema-1-2.md#mesures-e4-1-4-3)) :

| forme | entrée | ce qu'elle ferait aujourd'hui |
|---|---|---|
| `your opponent` | `selector:opponent_player` | avec le repli `possessive`, elle égale `your opponent's` (`selector:opponents`) : 127 groupes de plus non résolus au banc des sélecteurs |
| `a total of {n}` | `selector:exactly_n` | le comparateur qui suit se lit depuis la E4/2.3.2, mais le parseur d'instructions coupe « you and your opponent have a total of 5 or less Life cards » en deux feuilles, dont la seconde deviendrait résolue et fausse (neuf cartes) |
| `was` | `selector:past_event` | le filtre est lu sans son événement : 8 artefacts refusés par le validateur |

Le fait passé a une forme, `on this turn` (« If this Character was played on this turn », EB03-013) ; le participe
qui la précède est le verbe, une forme d'`instructions`.

**Les connecteurs sont des entrées** (`connectors.json`) : `If`, `Then,`, `and`, `or` sont des formes, que la mesure
reconnaît partout où elles sont imprimées — un plafond, comme les prépositions ci-dessous.

**Une préposition de zone se lit partout où elle est imprimée.** `from` (`zones:source`), `to`, `at`, `back in`
(`zones:destination`), `in` et `on` (`zones:location`) disent la direction d'une zone ; mais `to` s'imprime aussi hors
d'une zone (« according to the rules », « give … to your Leader ») ; `in battle` et `equal to` sont des formes plus
longues ([recouvrements](#recouvrements)). La forme ne mène à `zones:*` que devant une zone, ce que le parseur tranche (E4/2.3) ; la mesure, qui pave
sans grammaire, les compte partout — un plafond.

## Ajouter une langue

<a id="ajouter-une-langue"></a>

Une langue est **un fichier**, jamais une classe : `lexicon.fr.json` (palier B) s'écrit à côté de `lexicon.en.json`,
contre le même schéma, et `OnePieceLexicon::table('fr')` le lit sans qu'une ligne de PHP change.

1. Écrire `Resources/Dictionary/lexicon.{langue}.json` : `language`, `source.face` (la face du corpus que la langue
   lit), les huit variables avec les mots de la langue (`color`), les replis que la langue imprime — ses suffixes, ses
   marqueurs — puis, pour chaque entrée, les formes que les cartes de cette langue impriment, chacune avec ses cartes.
2. Déclarer ses ambiguïtés et ses entrées sans forme : elles ne sont pas celles de l'anglais.
3. Donner à la langue son test, sur le modèle de `tests/Plugin/OnePieceCardGame/Resources/LexiconTest.php` (sa liste
   d'entrées sans forme, ses ambiguïtés, ses cartes vérifiées sur la face qu'elle lit).
4. Mesurer ce qu'elle reconnaît.

Une langue sans fichier est refusée (`UnknownLexiconLanguage`), jamais remplacée par une autre.

## Mesurer

```bash
docker compose exec -T php php tools/onepiece/ast/lexicon-coverage.php            # Markdown
docker compose exec -T php php tools/onepiece/ast/lexicon-coverage.php --json     # la même chose, en JSON
```

La mesure lit le cache de la liste anglaise (`var/onepiece/onepiece-cardlist-cache-en/`), sans réseau ni base. Elle
pave chaque ligne du recensement, une valeur imprimée rendue à chaque classe (`N` → `1`, `{T}` → `{Navy}`), et cent
textes tirés à graine fixe, notes entre parenthèses écartées (⚖️ E4-5). Ses chiffres sont publiés dans
[la fiche E4/1.4](../../../../../docs/tasks/one-piece/E4-compilateur/1.4-le-lexique-anglais.md#mesures-e4-1-4).
