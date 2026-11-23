# L'artefact compilé d'une carte One Piece — `CardAst.schema.json` 1.10

Le compilateur du texte de carte écrit, pour chaque **numéro** de carte, un artefact JSON validé par
[`Resources/Schema/CardAst.schema.json`](../../Resources/Schema/CardAst.schema.json). Ce document en dit la structure,
nœud par nœud, avec la règle qui fonde chaque champ, et un exemple réel commenté. Le schéma est la source : ce qui est
écrit ici le lit, et un champ qui n'y figure pas n'existe pas. Il a été posé par la
[fiche E4/1.2](../../../../../docs/tasks/one-piece/E4-compilateur/1.2-cardast-schema-json.md) et suit ses dictionnaires
en 1.1 ([ADR 0210](../../../../../docs/adr/0210-les-dictionnaires-du-compilateur-one-piece-remis-d-accord-avec-le-schema-et-le-lexique.md)) ;
la **1.2** ([ADR 0216](../../../../../docs/adr/0216-le-schema-cardast-one-piece-1-2-permet-les-familles-du-set-temoin.md)) **permet** les familles que le Set témoin a nommées, que les parseurs
apprennent une à une ([plus bas](#montee-1-2)) ; la **1.3**
([ADR 0217](../../../../../docs/adr/0217-le-lexique-du-compilateur-one-piece-apres-le-schema-1-2.md)) ajoute le verbe
`attack` à `InstructionId` ; la **1.4**
([ADR 0219](../../../../../docs/adr/0219-leave-et-also-entrent-dans-le-schema-cardast-one-piece-1-4.md)) le verbe
`leave` et le drapeau `also` ; la **1.5**
([ADR 0220](../../../../../docs/adr/0220-le-schema-cardast-one-piece-1-5-l-alternative-reprise-et-l-evenement-qui-change-de-zone.md))
l'anaphore qui reprend une alternative, la zone et la durée d'un événement, `replaces` avant `instructions` et le code
`no_face` ([plus bas](#montee-1-5)) ; la **1.6** ([ADR 0222](../../../../../docs/adr/0222-le-schema-cardast-one-piece-1-6-la-circonstance-l-exception-et-la-forme-longue.md)) la circonstance et l'exception
d'une interdiction, et la marque d'un mot-clef lu de sa forme longue ([plus bas](#montee-1-6)) ; la **1.7**
([ADR 0226](../../../../../docs/adr/0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md)) l'événement
remplacé qui est un prédicat, le compte de noms distincts, la valeur fixée, le filtre `multicolored` et la carte dont
l'effet est la cause ([plus bas](#montee-1-7)) ; la **1.8**
([ADR 0227](../../../../../docs/adr/0227-le-schema-cardast-one-piece-monte-en-1-8.md)) la somme sur la sélection, le
tour d'une condition, l'écart entre deux comptes, la fenêtre déclarée, l'instruction différée et sa condition d'arrêt
([plus bas](#montee-1-8)) ; la **1.9**
([ADR 0281](../../../../../docs/adr/0281-le-schema-cardast-one-piece-monte-en-1-9.md)) la sélection, les valeurs, les
comptes, les événements et les conditions ([plus bas](#montee-1-9)) ; la **1.10**
([ADR 0352](../../../../../docs/adr/0352-le-schema-cardast-one-piece-monte-en-1-10.md)) la zone alternative, le
destinataire alternatif, la carte du combat, les deux acteurs et la carte à laquelle des DON!! sont données
([plus bas](#montee-1-10)). Un artefact d'une autre version est refusé.

## Trois principes

- **Aucun mot d'une langue.** Hors du fragment lu (`source`), du texte laissé (`_unparsed`) et du texte d'une
  référence (un nom de carte, un type), l'artefact ne porte que des **identifiants** de dictionnaire
  (`Resources/Dictionary/`), des nombres et des numéros de carte. Le lexique d'une langue relie une forme imprimée à un
  identifiant ; l'artefact ne le voit pas. Le palier B (le français) ne change donc pas la structure.
- **Rien n'est omis.** Un nœud que la lecture n'a pas pu construire existe et le dit (`resolved: false`) ; un nœud
  construit en jetant du texte garde ce texte (`_unparsed`). Les deux nourrissent les rapports « non résolu » et
  « non parsé ».
- **Chaque vocabulaire fermé est un dictionnaire.** Chaque `enum` du schéma est égal, dans les deux sens, aux
  identifiants du dictionnaire qu'il recopie (`CardAstSchemaTest`) ; un identifiant inconnu est refusé par le schéma.
  Quatre petits vocabulaires sont au schéma lui-même, chacun avec sa règle dans sa `description` : le lien entre deux
  instructions (`Link`), l'opérateur d'une condition composée (`Operator`), la sorte d'une référence
  (`ReferenceKind`), le code d'un diagnostic (`DiagnosticCode`).

## Les nœuds

### L'artefact

| champ | ce qu'il porte | règle |
|---|---|---|
| `schemaVersion` | `1.10` | ADR 0216, ADR 0217, ADR 0219, ADR 0220, ADR 0222, ADR 0226, ADR 0227, ADR 0281, ADR 0352 |
| `card` | le numéro compilé ; une illustration alternative n'a pas d'artefact | 2.14, ADR 0206 |
| `language` | `en`, la langue des `source` | ADR 0206 |
| `text`, `trigger` | deux listes **ordonnées** d'effets : le texte, et le `[Trigger]` | 2.8.3, 2.11, 10.1.5 |
| `diagnostics` | ce que la compilation a laissé, avec sa section | — |

Une carte sans texte a deux listes vides (2.8.5). Les positions d'un `source` se lisent dans la section de la face
anglaise du corpus (`english.text`, `english.triggerText`, intitulé `[Trigger]` compris), en caractères.

### L'effet — `Effect`

| champ | ce qu'il porte | règle |
|---|---|---|
| `category` | `automatic`, `activated`, `permanent`, `replacement` ; `null` seulement si l'effet n'est pas résolu | 8.1.3 |
| `windows` | **une liste** : un mot-clef entre crochets de rôle fenêtre (`[Main]/[Counter]` en donne deux), ou une fenêtre sans crochets de `windows.json` avec l'événement (une condition) ou la phase qu'elle nomme — `at_start_of_phase` porte toujours la sienne | 8.1.3.1.1, 8.1.3.2.1, 8.3.1.8 |
| `restrictions` | **une liste** de conditions de validité ; `[DON!! xN]` porte sa valeur ; « during your opponent's turn » est `opponents_turn` imprimé sans crochets | 10.2.9, 10.2.11 à 10.2.13 |
| `effectKeywords` | les mots-clefs d'effet imprimés seuls (`[Blocker]`) ; `[Trigger]` en tête de la section `trigger` ; un mot-clef que la carte porte écrit en toutes lettres, sa forme longue (`longForm: true`, 1.6) | 10.1 |
| `condition` | la condition de validité d'un effet **permanent** | 8.1.3.3.2 |
| `replaces` | pour un remplacement, l'événement remplacé, écrit comme une instruction au prédicat `would` — **avant** les instructions, l'ordre où il est imprimé (1.5) : une anaphore des instructions peut reprendre sa cible ; quand l'événement est lui-même un prédicat, il le porte dans `replacedPredicate` (1.7) | 8.1.3.4 |
| `cost` | le coût d'activation, ou `null` | 8.3.1 |
| `instructions` | les instructions, dans l'ordre imprimé | 2.8.3 |
| `duration` | la durée quand elle porte sur l'effet entier | 8.1.4.2 |
| `accordingToRules` | « selon les règles » : valide même en zone secrète | 8.1.3.3.3 |

La catégorie suit l'en-tête : une fenêtre automatique donne `automatic`, une fenêtre d'activation `activated`
(`[Counter]` compris, par son rôle dans `keywords.json`), « instead » `replacement`, une ligne sans fenêtre `permanent`
(8.1.3.3.1). Un mot-clef d'effet seul (`[Blocker]`) est un effet `permanent` : la carte le porte en permanence, et sa
fenêtre est celle que la règle du mot-clef donne (10.1.4.1), pas le texte. L'effet de `[Trigger]` est `automatic` :
il s'active sur un événement, les dégâts (10.1.5.1).

### Le coût — `Cost`

Une liste **ordonnée** d'actions (8.3.1.1) et `optional` quand le texte dit « You may » (8.3.1.4). Une action est le
symbole cerclé avec son chiffre (`don_rest_symbol`, 8.3.1.5), `DON!! −X` avec sa valeur (`don_minus_x`, 8.3.1.6), ou
une instruction (« trash 1 card from your hand »).

### L'instruction — `Instruction`

| champ | ce qu'il porte | règle |
|---|---|---|
| `link` | le lien à la précédente : `then` ne lie pas, `if` lie, `and` coordonne, `or` ouvre une option d'une alternative ; `null` quand aucun connecteur n'est imprimé | 4.10.2, 4.10.1, 8.4.4 |
| `optional` | « You may » | 8.1.2 |
| `condition` | la condition qui ouvre la clause (« Then, if … , ») | 4.10.1 |
| `actor` | qui accomplit le verbe (« Your opponent chooses »), ou celui qu'une interdiction vise (« Your opponent cannot activate ») ; `null` à l'impératif (le joueur de l'effet) et quand le sujet subit le verbe | 8.4.4.3 |
| `verb` | un verbe d'`instructions.json`, ou le mot-clef `ko` ou `trash` | 10.2.1, 10.2.14 |
| `predicate` | une phrase déclarative (`gains`, `has`, `would`…) de `predicates.json` | — |
| `replacedPredicate` | pour l'événement remplacé (`would`), le prédicat qu'il remplace quand ce n'est pas un verbe (« If you would **take damage** », `takes_damage`) ; **absent** sinon (1.7) | 8.1.3.4, 4.6 |
| `target`, `recipient` | ce qui **subit** le verbe, à qui elle donne : un sélecteur (un joueur en est un) ; `target` peut être l'effet d'une carte (`CardEffect`) | — |
| `from`, `to` | la zone de départ (« from »), la zone d'arrivée (« to », « at ») avec sa position et son ordre | 3.1 |
| `zone` | la zone **objet** du verbe (« shuffle your deck ») : ni une source, ni une destination | 3.2.4 |
| `modifier` | un modificateur, sa valeur **signée** (`power_decrease`, −2000) ou un `Count`, et `additional` | 2.6.3, 2.7.6 |
| `value` | la caractéristique **fixée** et sa valeur (`{characteristic, value}`), portée par `set_value` ou `becomes` ; **absente** quand le texte ne fixe rien (1.7) | 4.12.1 |
| `grants` | les mots-clefs d'effet donnés (« gains [Rush] »), ou la forme longue d'un mot-clef accordée à ce que le sujet désigne (`longForm: true`, 1.6) | 10.1 |
| `state` | l'état visé ou d'arrivée | 4.4 |
| `duration` | sa durée | 8.1.4 |
| `circumstance` | la circonstance où une interdiction ou une permission vaut (`circumstances.json`) — « on the turn in which it is played » : pas une durée (1.6) | 3.7.4 |
| `unless` | l'exception d'une interdiction, une `Condition` lue **telle qu'imprimée**, jamais niée (1.6) | — |
| `phase` | la phase nommée (« in your next Refresh Phase ») | 6.2 à 6.6 |
| `cause` | ce par quoi le verbe arrive (« in battle », « by your opponent's effects ») | 10.2.1.3 |
| `name` | pour `treat_name_as`, le nom que la carte porte en plus du sien (une référence) | 2.1.3 |
| `each`, `swapped`, `chosen` | la quantité de la cible vaut pour chaque destinataire ; la caractéristique que `swap` échange ; celle dont `choose` fait choisir une valeur (1.9) | 6.5.5.1, 4.9.2, 1.3.5 |
| `choices` | pour `choose` et `apply`, une liste d'instructions par option ; pour une **alternative** (ni verbe ni prédicat), au moins deux options, chacune après la première ouverte par `or` | 8.4.4 |

Tous les champs d'une instruction sont présents, sauf ceux de la 1.7 (`replacedPredicate`, `value`), de la 1.8
(`window`, `until`) et de la 1.9 (`each`, `swapped`, `chosen`), absents quand le texte ne les imprime pas : un artefact
d'une version mineure reste valide dans la suivante. Une instruction a un `verb`, un `predicate` ou les deux (« would be K.O.'d » : `ko` et `would`) ; une instruction
résolue sans verbe a un prédicat, ou elle est une alternative. **`target` subit toujours le verbe, `actor`
l'accomplit** : « This Character cannot be K.O.'d » n'a pas d'acteur (le sujet est la cible), « Your opponent cannot
activate a [Blocker] Character » a l'adversaire pour acteur et le Personnage pour cible.

### Le sélecteur — `Selector`

Une **composition de parties**, jamais une forme : le recensement compte 577 groupes nominaux entiers mais 18
quantités, 18 déterminants, 35 catégories et 42 filtres.

| champ | ce qu'il porte | règle |
|---|---|---|
| `quantity` | `up_to_n` (« up to 1 »), `exactly_n`, `all`…, sa valeur (un nombre ou un `Count`), sa comparaison (« 2 or less »), et `implicit` pour un pluriel nu, lu `all` sans `source` | 4.8.1 |
| `owner` | le déterminant ou le propriétaire (`your`, `opponents`, `this`, `demonstrative`…) | — |
| `categories` | une ou plusieurs catégories (`leader_or_character`, `don_card`…) | 2.2 |
| `filters` | les filtres : caractéristique, comparateur, valeur (nombre, référence, état, mot-clef, couleur, attribut, `Count`, `CardValue`, `EventValue`), `valueMax` pour `between`, `negated` ; une alternative entre deux caractéristiques est un `FilterAny` ; `multicolored` n'a pas de valeur (1.7) | 2.1 à 2.7, 2.10 |
| `any`, `distinct` | les branches d'une alternative de descriptions, chacune un sélecteur avec sa catégorie ; ce que les cartes choisies ont de différent (`card_name`) — 1.9 | 8.4.4, 2.1 |
| `zone` | où se trouve ce qu'il désigne (« in your hand », « on your field ») | 3.1 |
| `refersTo` | pour une **anaphore** (`it`, `the rest`, `that card`, « the revealed card ») : l'identifiant du sélecteur antérieur qu'elle reprend, ou (1.5) d'une **alternative** antérieure — ce que l'option appliquée a désigné ; exigé d'une anaphore **résolue** seulement. Sur un sélecteur qui n'est pas une anaphore, le **domaine** où il choisit : la cible d'un `reveal` imprimé juste après un `look_at` désigne **parmi** les cartes regardées, ses catégories et ses filtres disant lesquelles ([`assembler.md`](assembler.md#parmi-les-cartes-regardees)) | 11.3.3 |

Un nom de carte, un type entre accolades ou un texte entre guillemets sont des **références** (`Reference`) : le
texte sans délimiteurs, et la preuve de leur résolution contre le corpus — le nombre de numéros anglais qui les
portent et l'un d'eux —, ou `null` quand la référence est pendante (⚖️ E4-6). Plusieurs valeurs coordonnées par
« or » (« {Supernovas} or {Straw Hat Crew} type ») sont une seule valeur `{any: […]}`.

Un joueur nommé comme tel (« you », « your opponent » sujet ou cible) est un **sélecteur** de catégorie `self_player`
ou `opponent_player` : c'est la seule façon dont l'artefact nomme un joueur. La **direction** d'une zone (`zones.json`,
`kind` `direction` : `source`, `destination`, `location`) n'est pas une valeur : c'est le champ qui tient la zone —
`Instruction.from`, `Instruction.to`, `Selector.zone`. Le déterminant d'une phase (`PhaseRef.owner`) est celui d'une
zone (`your`, `their`).

### La condition — `Condition`

Une feuille — un sujet (un sélecteur), un prédicat, le verbe d'un événement (`verb`), `negated`, ce que le prédicat
lit du sujet (un sélecteur « 2 or less Life cards », ou un filtre « the {X} type », un fait passé `past_event`) et la
`cause` —, ou une composition `and`/`or` d'au moins deux conditions. Le `verb` d'une feuille est l'événement d'une
fenêtre **au moment où il arrive** : avec le prédicat `is`, le sujet le subit (« When this Character is K.O.'d ») ;
sans prédicat, le sujet l'accomplit sur l'objet (« When you activate an Event »). Un fait passé sur une durée (« was
played on this turn ») n'est pas ce verbe : c'est le filtre `past_event`. L'événement porte (1.5) la zone qu'il fait
quitter (`from` : « is trashed **from your hand** ») ou atteindre (`to` : « is returned **to your DON!! deck** ») et la
durée sur laquelle il est attendu (`duration` : « would be K.O.'d in battle **during this turn** ») ; l'objet peut être
une alternative entre deux caractéristiques (`FilterAny`).

### Le diagnostic — `Diagnostic`

Un code, la section, le nœud concerné (ou `null`), le fragment, et pour une note écartée le mot-clef ou le symbole
dont elle est la note : `unresolved`, `unparsed`, `dangling_reference`, `parenthesis_dropped` (2.8.4.1),
`parenthesis_unexplained` (2.8.4.2), `consumed_unrepresented`, et `no_face` (1.5) pour une carte sans face dans la
langue de référence, sans nœud ni source.

### Les identifiants de nœud

`t` (texte) ou `g` (`[Trigger]`), l'indice de l'effet, puis un segment par descente : `t0.i1` (deuxième instruction
du premier effet), `t0.i1.target`, `t0.k` (le coût), `t0.c` (la condition), `t0.r` (l'événement remplacé). Un
identifiant ne porte aucun sens ; il sert à `refersTo` et aux diagnostics. Son unicité et l'antériorité d'une
anaphore sont ce que le schéma ne peut pas tenir seul : le validateur (E4/3.2) les tient.

## Un exemple réel — `OP01-016`, Nami

> [On Play] Look at 5 cards from the top of your deck; reveal up to 1 {Straw Hat Crew} type card other than [Nami]
> and add it to your hand. Then, place the rest at the bottom of your deck in any order.

L'artefact entier est la fixture
[`tests/Plugin/OnePieceCardGame/Fixtures/CardAst/valid/OP01-016.json`](../../../../../tests/Plugin/OnePieceCardGame/Fixtures/CardAst/valid/OP01-016.json) ;
en voici l'ossature, les `source` réduits au texte et les champs `null` ou vides retirés :

```jsonc
{
  "schemaVersion": "1.5", "card": "OP01-016", "language": "en",
  "text": [{
    "id": "t0", "category": "automatic",                        // 8.1.3.1 : une fenêtre automatique
    "windows": [{"keyword": "on_play"}],                         // [On Play], 10.2.6
    "instructions": [
      {"id": "t0.i0", "verb": "look_at",                         // « Look at »
       "target": {"id": "t0.i0.target", "quantity": {"quantity": "exactly_n", "value": 5}, "categories": ["card"]},
       "from": {"zone": "deck_zone", "owner": "your", "position": "top"}},
      {"id": "t0.i1", "verb": "reveal", "link": "and",           // « ; reveal » : la même phrase
       "target": {"id": "t0.i1.target", "quantity": {"quantity": "up_to_n", "value": 1},   // 4.8.1
                  "categories": ["card"],
                  "filters": [
                    {"filter": "type", "value": {"reference": "type", "text": "Straw Hat Crew",
                                                 "target": {"cards": 452, "example": "EB01-006"}}},
                    {"filter": "other_than", "value": {"reference": "name", "text": "Nami",
                                                       "target": {"cards": 34, "example": "EB02-017"}}}],
                  "refersTo": "t0.i0.target"}},                  // parmi les 5 cartes regardées (11.3.3)
      {"id": "t0.i2", "verb": "add", "link": "and",
       "target": {"id": "t0.i2.target", "categories": ["pronoun"], "refersTo": "t0.i1.target"},  // « it »
       "to": {"zone": "hand_zone", "owner": "your"}},
      {"id": "t0.i3", "verb": "place", "link": "then",           // « Then, » ne lie pas : 4.10.2
       "target": {"id": "t0.i3.target", "owner": "definite", "categories": ["rest_of_cards"],
                  "refersTo": "t0.i0.target"},                   // « the rest » : les 5 cartes regardées
       "to": {"zone": "deck_zone", "owner": "your", "position": "bottom", "order": "any_order"}}
    ]
  }],
  "trigger": [], "diagnostics": []
}
```

Les champs `null` ou `false` des 1.2 à 1.5 (`actor`, `zone`, `cause`, `name`, `also`, `implicit: false`) sont retirés comme les autres.
Ce qu'il montre : la fenêtre est un identifiant de `keywords.json`, pas `[On Play]` ; « up to 1 » est une quantité
et non un morceau de forme ; `{Straw Hat Crew}` et `[Nami]` sont des références résolues contre le corpus ; « it » et
« the rest » reprennent deux sélecteurs différents ; seul « Then, » est un `then`. Les quatorze fixtures valides couvrent
chacune une partie du contrat (`covers`) ; les fixtures fautives (`invalid/`) disent chacune la faute qu'elles portent
et l'erreur que le schéma rend.

## La montée 1.2 — ce que le schéma permet et qu'aucun parseur ne produit encore

<a id="montee-1-2"></a>

La 1.2 écrit les familles que le Set témoin a nommées ([`op-01.md`](op-01.md#montee), ⚖️ E4-11 à E4-19 de
l'[ADR 0214](../../../../../docs/adr/0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md)) ;
elle les **permet**, et le compilateur les écrit à mesure que ses parseurs les apprennent : l'acteur, la cause,
l'événement d'une fenêtre et la zone objet le sont (E4/2.4.1, [`instruction.md`](instruction.md#acteur)) ; l'anaphore
par participe, le fait passé, l'alternative, le pluriel nu et la `CardValue` aussi (E4/2.3.2,
[`selector.md`](selector.md)) ; l'alternative entre deux actions, le `Count`, `additional`, `treat_name_as` et le
`CardEffect` aussi (E4/2.4.2, [`instruction.md`](instruction.md#alternative)). Chaque famille a eu une fixture **du contrat** (`tests/Plugin/OnePieceCardGame/Fixtures/CardAst/contract/`, vide depuis la E4/2.4.2),
l'artefact d'aujourd'hui d'une carte réelle où les nœuds de la famille sont écrits à la main comme le schéma les veut,
relus contre le texte anglais ; `producedBy` nomme la task dont le parseur les produira, et cette task la déplace dans
`valid/` (ou dans un test d'or) le jour où sa sortie lui est égale — toutes y sont. `CardAstContractFixturesTest`
les tient valides, où qu'elles soient, et y compte chaque famille.

**La 1.4** ([ADR 0219](../../../../../docs/adr/0219-leave-et-also-entrent-dans-le-schema-cardast-one-piece-1-4.md))
ajoute le verbe `leave` (4.11, « removed from the field ») à `InstructionId` et le drapeau **exigé**
`Instruction.also` : l'instruction s'ajoute à ce que les règles ou la carte permettent déjà sans le remplacer (« can
also attack », « Also treat this card's name as »), `false` quand le texte ne l'imprime pas.

| nœud ou champ | ce qu'il porte | carte témoin (fixture) | règle | appris par |
|---|---|---|---|---|
| `Instruction.actor` | l'acteur d'un verbe conjugué ou d'une interdiction, un sélecteur | `OP01-038` « Your opponent chooses 1 card », `OP01-120` « Your opponent cannot activate … » | 8.4.4.3 | 2.4.1 |
| `Cause`, `causes.json` | `battle` ou `card_effect`, le propriétaire de l'effet, l'auteur (un sélecteur) | `OP01-024` « in battle by ＜Strike＞ attribute Characters », `OP01-099` « in battle » | 10.2.1.3 | 2.4.1 |
| `ConditionLeaf.verb`, `ConditionLeaf.cause` | l'événement d'une fenêtre nommé par un verbe, subi ou accompli, et sa cause | `EB01-057` « When this Character is K.O.'d by your opponent's effect » | 8.3.1.8 | 2.4.1 |
| `Instruction.zone` | la zone objet d'un verbe | `OP01-069` « then shuffle your deck » | 3.2.4 | 2.4.1 |
| l'anaphore par participe | `definite` + `refersTo` vers la cible du verbe du participe | `OP01-063` « If the revealed card is an Event », `OP01-002` « the returned Character » | — | 2.3.2 |
| `past_event`, `EventValue` | un fait passé : un verbe, son objet quand le qualifié l'a accompli, sa cause, sa durée | `EB03-013` « If this Character was played on this turn » | — | 2.3.2 |
| `FilterAny` | l'alternative entre deux caractéristiques d'un groupe | `OP18-047` « with the {Cross Guild} type or a type including "Baroque Works" » | — | 2.3.2 |
| `choices` + `Link` `or` | l'alternative entre deux actions : une instruction sans verbe ni prédicat | `OP11-050` « Return … to the owner's hand or place it at the bottom of their deck » | 8.4.4 | 2.4.2 |
| `Quantity.implicit` | le pluriel nu, `all` sans `source` | `OP01-067` « Give blue Events in your hand −1 cost », `OP01-099` | — | 2.3.2 |
| `Count` | une valeur calculée : un sélecteur compté (quantité `null`), un diviseur, un multiplicateur | `OP01-083` « +1000 power for every 2 Events in your trash » | 1.3.6 | 2.4.2 |
| `Modifier.additional` | « an additional +2000 power » | `OP01-029` | — | 2.4.2 |
| `CardValue` | la caractéristique lue sur d'autres cartes ; pour `other_than`, les cartes exclues | `OP01-002` « a different color than the returned Character », `OP01-099` « other than your [Kurozumi Semimaru] » | — | 2.3.2 |
| `treat_name_as`, `Instruction.name` | un nom de plus pour la carte | `OP01-121` « Also treat this card's name as [Kouzuki Oden] » | 2.1.3 | 2.4.2 |
| `CardEffect` | l'effet d'une carte comme cible, désigné par sa fenêtre | `OP01-115` « Activate this card's [Main] effect » | 8.1.1 | 2.4.2 |
| le verbe `attack` (1.3) | l'action d'attaquer qu'une interdiction ou une permission vise (« cannot attack », « can also attack ») ; la carte qui attaque est l'`actor`, ce qu'elle attaque la cible — l'événement d'une fenêtre reste le prédicat `attacks` | `OP01-051` « your opponent cannot attack any card other than the Character [Eustass"Captain"Kid] » | 7.1 | 2.4.1 |

**Ce qu'un parseur doit savoir en les produisant**, que la table ne dit pas :

- **L'identifiant** d'un nœud nouveau suit la descente : `t1.i0.actor`, `t0.i0.cause` (l'auteur), `t0.i0.count` (le
  sélecteur compté), `t0.i1.target.of` (le sélecteur d'une `CardValue` ou d'un `CardEffect`), `t0.i0.o1.i0` (la
  deuxième option d'une alternative). Une option de l'alternative peut reprendre la cible d'une option précédente
  (« or place **it** » : `refersTo` vers `t0.i0.o0.i0.target`).
- **Les sources** : la phrase du compte est celle du `Count` (« for every 2 Events in your trash »), le modificateur
  garde la sienne ; « an additional +2000 power » est la source du modificateur entier ; un filtre écrit en relative
  (« that has 2000 or less power », « that is a different color than … ») a pour source la relative ; un sélecteur
  peut avoir des filtres hors de sa propre étendue (« … from your hand that is … »).
- **L'anaphore par participe suit la règle des anaphores** ([`instruction.md`](instruction.md#anaphores)) : « the
  revealed card » reprend la cible du `reveal`, et si cette cible est elle-même une anaphore (« reveals that card »),
  `refersTo` nomme son référent à elle.
- **« haven't drawn a card using this Leader's effect during this turn »** (`OP01-062`) s'écrit : une feuille de
  sujet `self_player`, prédicat `has`, `negated`, objet le filtre `past_event` (`draw`, objet « a card », cause
  `card_effect` d'auteur « this Leader », durée `this_turn`). Le sujet y est élidé après `and` : la condition
  composée qui le porte attend la lecture du sujet élidé (une limite du parseur, [`instruction.md`](instruction.md#limites)).

## La montée 1.5 — l'alternative reprise, l'événement qui change de zone

<a id="montee-1-5"></a>

La 1.5 ([ADR 0220](../../../../../docs/adr/0220-le-schema-cardast-one-piece-1-5-l-alternative-reprise-et-l-evenement-qui-change-de-zone.md))
écrit ce que la montée 1.1 → 1.4 avait laissé à l'assembleur :

| nœud ou champ | ce qu'il porte | carte témoin |
|---|---|---|
| `refersTo` vers une alternative | l'option appliquée : une anaphore après une alternative (« reveal up to 1 [X] or 1 red Event and add **it** to your hand ») ou un participe du verbe de ses options (« Select your Leader or 1 of your … Characters. Change the attack target to **the selected card** ») | `OP12-006`, `OP14-060` |
| `Effect.replaces` avant `instructions` | l'événement remplacé, imprimé avant, est un référent des instructions (« … would be removed from the field …, you may add **it** … instead ») | `OP11-101` |
| `ConditionLeaf.from`, `to`, `duration` | la zone que l'événement fait quitter ou atteindre, sa durée | `OP06-042` « is returned to your DON!! deck », `OP14-045` « is trashed from your hand by an effect », `EB02-030` « during this turn » |
| `ConditionLeaf.object` `FilterAny` | l'alternative entre deux caractéristiques, objet d'une condition | `OP13-025` |
| le code `no_face` | une carte sans face dans la langue de référence | — (aucune au corpus) |

**L'action `attack` est une condition posée sur l'attaque** (décision de Raulnet : « *attack, c'est l'action
d'attaquer une unité adverse ou le leader, et donc ces cartes donnent une condition à la réalisation de l'attaque* ») :
une instruction `attack` n'est jamais une attaque — l'attaque est celle que la règle définit (7.1) — mais ce qu'une
interdiction ou une permission en dit ; elle porte toujours un prédicat, `can` ou `cannot`. `SchemaOneFiveReadingsTest`
le tient sur le corpus entier.

**Le drapeau `also` ne se lève qu'aux deux places où le corpus l'imprime** (ADR 0219, réserve de Raulnet : « *also
peut aussi dire AND ou OR* ») : entre un auxiliaire et son verbe, et en tête de « Also treat this card's name as ». Un
« also » ailleurs — qui coordonne deux groupes ou deux actions — reste dans `_unparsed`, et le nœud non résolu.

## La montée 1.6 — la circonstance, l'exception, la forme longue

<a id="montee-1-6"></a>

La 1.6 ([ADR 0222](../../../../../docs/adr/0222-le-schema-cardast-one-piece-1-6-la-circonstance-l-exception-et-la-forme-longue.md)) écrit les conditions de l'attaque qu'une instruction `attack` portait sans les
représenter, et la décision de Raulnet qu'une forme longue se compile en son mot-clef ([ADR 0221](../../../../../docs/adr/0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md)) :

| nœud ou champ | ce qu'il porte | carte témoin |
|---|---|---|
| `Instruction.circumstance` | la circonstance d'une interdiction ou d'une permission, `circumstances.json` (`turn_played`, 3.7.4) | `OP03-004` « This Character cannot attack a Leader on the turn in which it is played » |
| `Instruction.unless` | l'exception d'une interdiction : la `Condition` sous laquelle elle ne vaut pas, imprimée après `unless` (identifiant `{instruction}.u`) | `EB04-051` « … cannot attack unless there is a Character with 12000 base power or more » |
| `EffectKeywordNode.longForm` | le mot-clef est lu de sa forme longue, déclarée dans `keywords.json` ; `source` est le texte en toutes lettres | `OP07-032` (porté), `OP11-001` (accordé) |

**`circumstance` n'est pas `duration`** : une durée dit combien de temps un effet dure à partir de son application
(8.1.4) ; la circonstance dit quand ce qu'il interdit ou permet est concerné — l'interdiction d'`OP03-004` vaut en
permanence, et ne porte que sur le tour où la carte est jouée. **`unless` n'est pas une condition niée** : « cannot
attack unless X » permet l'attaque quand X est vrai ; X s'écrit tel qu'imprimé, et qui lit le nœud lève
l'interdiction quand X tient.

**Une forme longue porte son mot-clef de deux façons.** Quand l'effet ne dit rien d'autre — permanent, sans fenêtre,
sans condition de validité, sans condition ni coût — et que le sujet est la carte elle-même, la carte **porte** le
mot-clef : il s'écrit dans `effectKeywords`, comme un `[Rush: Character]` imprimé, et l'effet n'a plus d'instruction.
Sinon le mot-clef est **accordé** à ce que le sujet désigne, comme « gains [Rush] » : prédicat `gains`, `grants`, sous
la condition de l'effet ou pour sa durée.

## La montée 1.7 — l'événement remplacé, le compte distinct, la valeur fixée, « multicolored », la carte cause

<a id="montee-1-7"></a>

La 1.7 ([ADR 0226](../../../../../docs/adr/0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md)) **ajoute**
cinq champs et n'en change aucun : chacun est **absent** quand le texte ne l'imprime pas, si bien qu'un artefact 1.6 reste
valide et qu'aucun champ existant ne change de sens.

| nœud ou champ | ce qu'il porte | carte témoin (fixture) | règle |
|---|---|---|---|
| `Instruction.replacedPredicate` | le prédicat de l'événement qu'un remplacement remplace, quand c'est un prédicat et non un verbe ; l'instruction garde `would` (une règle du schéma l'exige) | `EB05-052` « If you would take damage, you may trash this Character instead » : `takes_damage`, la cible `self_player` (le joueur subit le dégât) | 8.1.3.4, 4.6 |
| `Count.distinct` | ce que le compte rend distinct : `card_name` (`values.json`, `kind: distinct`) — le nombre de noms différents parmi les cartes comptées | `OP16-034` « +1000 power for each of your Characters with a different card name » | 2.1, 1.3.6 |
| `Instruction.value` | `{characteristic, value}` : la caractéristique **fixée** — un filtre comparable de `selector.json` (`power`, `base_power`, `cost`, `base_cost`, `counter_symbol`) — et le nombre qu'elle vaut, au lieu d'un ajout signé (`modifier`) | `OP17-008` « Your [Edward.Newgate] Leader's base power becomes 8000 … », `OP16-118` « The counter of … becomes +2000 », `OP07-002` « Set the power of … to 0 » | 4.12.1, 2.10.3 |
| le filtre `multicolored` | la carte a au moins deux couleurs ; sans valeur | `EB02-026` « If your Leader is multicolored and … » | 2.3.6 |
| `Cause.of` | la carte dont l'**effet** est la cause, un sélecteur — l'effet qualifie, la carte n'est pas l'auteur (`agent`) de l'événement | `OP18-080` « … by your [Marshall.D.Teach] Leader's effect » ; `OP12-081` « … using a Character's effect » | 10.2.1.3 |

**Ce qu'un lecteur du schéma doit savoir** :

- **« would be K.O.'d » garde sa forme** : le prédicat `would` et le verbe `ko`, sans `replacedPredicate` — le K.O. est un
  verbe (10.2.1.2), et c'est le verbe que lisent ceux qui lisent un remplacement de K.O. Le champ ne s'écrit que pour un
  événement qu'aucun verbe ne nomme.
- **`base_power` n'est pas `power`** (4.9.2) : « base power becomes 7000 » fixe la puissance de base, « Set the power of
  … to 0 » la puissance. La valeur d'un Contre est `counter_symbol` (2.10.3) — `counter` est le mot-clef `[Counter]`,
  et un identifiant n'est défini qu'une fois dans les dictionnaires.
- **« with different card names » ailleurs que dans un compte** (« Play up to 4 … Character cards with different card
  names », `OP06-062`) n'est pas un `Count` : c'est une contrainte sur ce qui est choisi, qu'aucun champ ne porte ; elle
  reste non lue.

## La montée 1.8 — la somme, le tour, l'écart, la fenêtre déclarée, l'instruction différée

<a id="montee-1-8"></a>

La 1.8 ([ADR 0227](../../../../../docs/adr/0227-le-schema-cardast-one-piece-monte-en-1-8.md)) **ajoute** six champs et
une valeur de quantité, et n'en change aucun : chaque champ est **absent** quand le texte ne l'imprime pas, si bien qu'un
artefact 1.7 reste valide.

| nœud ou champ | ce qu'il porte | carte témoin | règle |
|---|---|---|---|
| `Selector.total` | `{characteristic, comparator, value, source}` : une **somme** sur les cartes choisies, la caractéristique un filtre comparable de `selector.json` — une contrainte sur l'ensemble choisi, pas un filtre de chaque carte | `OP09-018` « K.O. up to 2 of your opponent's Characters with a total power of 4000 or less » | 8.4.4, 8.4.4.1 |
| la quantité `chosen` | un **choix** du joueur sans nombre imprimé, `implicit: true` : le pluriel nu sous une somme ([ADR 0229](../../../../../docs/adr/0229-un-cout-total-sans-quantite-imprimee-one-piece-le-joueur-choisit-les-cartes.md)) | `OP17-119` « K.O. your opponent's Characters with a total cost of 4 or less » | 8.4.4 |
| `ConditionLeaf.turn` | `your_turn` ou `opponents_turn` (des `RestrictionKeyword`) : le tour imprimé en mots dans une clause ; `subject` et `object` `null`, le prédicat `is` (une règle du schéma l'exige) | `OP17-119` « … and if it is your opponent's turn, this Character gains +3000 power » | 10.2.11.1, 10.2.12.1 |
| `Count.offset` | un entier ajouté au compte, après `divisor` et `multiplier` | `EB05-033` « … is at least 6 less than the number on your opponent's field » : `or_less`, `offset` −6 | 1.3.6 |
| `Window.declared` | `true` sur une fenêtre déclarée dans une phrase à elle ; l'effet reste `automatic` | `OP16-048` « [Once Per Turn] This effect can be activated when your opponent attacks. » | 8.1.3.1.1, ADR 0257 |
| `Instruction.window` | une `Window` sans événement ni phase où l'instruction **différée** s'applique | `OP08-074` « Then, at the end of this turn, return … » : `at_end_of_turn` | 6.6.1.1, 10.2.7.1 |
| `Instruction.until` | une `Condition` qui **arrête** une instruction répétée, lue telle qu'imprimée | `OP14-054` « Trash cards from your hand until you have 5 cards in your hand » | 1.3.2 |

**Ce qu'un lecteur du schéma doit savoir** :

- **Le « it » de « if it is your opponent's turn » n'est pas une anaphore** : la forme entière (« it is your
  opponent's turn ») est une forme de `keywords:opponents_turn`, et la feuille n'a pas de sujet.
- **Comparer deux comptes s'écrit « le joueur a ces cartes, en quantité calculée »** : « the number of DON!! cards on
  your field is at least 6 less than the number on your opponent's field » est `self_player` `has` les DON!! de son
  terrain, quantité `exactly_n` `or_less` le `Count` des DON!! du terrain adverse, `offset` −6 (« les miennes ≤ les
  siennes − 6 ») — la forme que porte déjà « you have 2 or less Life cards », le nombre calculé au lieu d'imprimé. Le
  second compte au nom élidé (« the number on your opponent's field ») est le premier groupe, compté dans la zone
  imprimée. Le sujet `self_player` a pour `source` le compte imprimé (« the number of DON!! cards on your field »).
- **« the same number of X … as your opponent »** est `equal` le `Count` du même groupe chez le joueur que « as »
  nomme : la zone du groupe compté a pour `source` les mots qui nomment ce joueur.
- **« field » pour des DON!! est le terrain entier** ([ADR 0230](../../../../../docs/adr/0230-les-don-du-terrain-one-piece-comprennent-les-don-donnees.md)) :
  « DON!! cards from your field », « … on your field » désignent toutes les DON!! du joueur en jeu, la zone de Coût
  **et** celles données à son Leader ou à ses Personnages, comme « DON!! −X » (8.3.1.6). L'artefact écrit `field`, le
  groupe de zones de 3.1.2, jamais `cost_zone`, pour un compte (`EB05-033`, `OP16-058`) comme pour un départ
  (`OP08-074`).
- **Une somme sans quantité imprimée** est un choix (`chosen`, ADR 0229) ; que le joueur puisse n'y désigner aucune
  carte n'est pas dit — le texte n'imprime pas « up to » — et l'artefact ne le dit pas non plus.

## La montée 1.9 — la sélection, les valeurs, les comptes, les événements et les conditions

<a id="montee-1-9"></a>

La 1.9 ([ADR 0281](../../../../../docs/adr/0281-le-schema-cardast-one-piece-monte-en-1-9.md)) **ajoute** des champs et
des valeurs, et n'en change aucun : chaque champ est **absent** quand le texte ne l'imprime pas, si bien qu'un artefact
1.8 reste valide. Deux élargissements seulement : `CardEffect.of` accepte `null` (un effet que son mot-clef désigne sans
nommer de carte), et `ConditionLeaf.subject` et `object` acceptent un `CardEffect`. La E4/5.1.24 en écrit la sélection,
les valeurs et les comptes, la E4/5.1.25 les événements et les conditions
([ADR 0283](../../../../../docs/adr/0283-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-seconde-part-de-la-montee-1-9.md),
[`instruction.md#evenements-1-9`](instruction.md#evenements-1-9)) ; la E4/5.1.26 les instructions et les remplacements
([ADR 0284](../../../../../docs/adr/0284-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-troisieme-part-de-la-montee-1-9.md),
[`instruction.md#instructions-1-9`](instruction.md#instructions-1-9)), la E4/5.1.26.1 les dernières familles
([ADR 0285](../../../../../docs/adr/0285-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-derniere-part-de-la-montee-1-9.md)),
sans changer le numéro (ADR 0281).

| nœud ou champ | ce qu'il porte | carte témoin | règle |
|---|---|---|---|
| `CardEffect.keyword` | l'effet désigné par son **mot-clef d'effet** (`blocker`, `trigger`) : objet d'un verbe, objet ou sujet d'un événement ; `of` la carte quand elle est imprimée, `null` sinon | `OP02-061` « your opponent cannot activate the [Blocker] of any Character with a cost of 5 or less » ; `OP05-109` « When a [Trigger] activates » | 10.1 |
| `Selector.any` | une **alternative de descriptions** d'un même groupe, une branche (un sélecteur) par description, catégorie comprise ; la quantité reste sur le groupe | `OP03-096` « up to 1 of your opponent's Characters with a cost of 0 or your opponent's Stages with a cost of 3 or less » | 8.4.4, ADR 0268, ADR 0278 |
| `Selector.distinct` | ce que les cartes **choisies** ont de différent deux à deux (`card_name`) | `OP06-062` « Play up to 4 {GERMA 66} type Character cards with different card names » | 2.1 |
| les filtres `no_base_effect`, `name_including`, `given_don` | une carte sans effet de base ; un nom qui contient un texte entre guillemets ; le nombre de DON!! données à la carte, comparable | `OP02-026`, `OP16-015`, `OP15-018` | 2.8.5, 2.1.2.1, 6.5.5.1 |
| `Instruction.chosen` et la valeur `ChosenValue` | la caractéristique dont le joueur **choisit** une valeur (`choose`, sans option) ; le filtre qui la reprend plus loin, par l'identifiant de l'instruction | `OP11-066` « Choose a cost … If the revealed card has the chosen cost » | 1.3.5 |
| `ZoneRef.orderBy` | qui choisit l'ordre d'arrivée (`owners`) | `OP17-041` « … in any order of the owner's choosing » | 3.1.7 |
| `CardValue.characteristic` et `SetValue.value` un `CardValue` | une valeur **recopiée** d'une autre carte, et la caractéristique lue sur elle quand ce n'est pas celle qui est fixée | `EB01-061` « This Character's base power becomes the same as the selected Character's power » | 4.9.2 |
| `Instruction.each` | la quantité de la cible vaut **pour chaque** destinataire | `OP08-001` « Give up to 3 of your … Characters up to 1 rested DON!! card each » | 6.5.5.1 |
| `Count.plus` | les cartes d'autres groupes **ajoutées** au compte | `OP04-112` « … the total of your and your opponent's Life cards » | 1.3.6 |
| `Count.sum` | la caractéristique **additionnée** sur les cartes comptées, au lieu de leur nombre | `OP15-119` « +1000 power … per 1 cost on the revealed card » | 1.3.6 |
| `Instruction.swapped` | la caractéristique que `swap` **échange** entre les cartes de la cible | `OP14-001` « Swap the base power of the selected Characters with each other » | 4.9.2 |
| `EventValue.phase` | la phase pendant laquelle un fait passé est arrivé, le filtre `past_event` d'un sujet qu'un participe suit | `OP13-003` « 1 DON!! card placed during your DON!! Phase » | 6.4.1 |
| `ConditionLeaf.recipient` | ce qui **reçoit** : la carte à qui une DON!! est donnée (le sujet est la DON!!, `is` `give_don`) ; le joueur à qui des dégâts sont infligés (`deal_damage`, la Vie imprimée est son joueur) | `OP02-002` « When this Leader or any of your Characters is given a DON!! card » ; `OP03-043` « When you deal damage to your opponent's Life » | 6.5.5.1, 4.6.2, ADR 0266 |
| `ConditionLeaf.count`, `quantity` | un **compte** que la feuille compare au nombre imprimé (`exactly_n` et son comparateur) ; `subject` et `object` `null`, le prédicat `is` ou `becomes` | `OP10-022` « If the total cost of your Characters is 5 or more » ; `OP05-098` « When your number of Life cards becomes 0 » | 1.3.6 |
| `ConditionLeaf.past` | `true` : l'événement de la feuille est un **fait arrivé** pendant `duration`, pas un événement attendu | `OP16-100` « If your opponent's Character has been K.O.'d during this turn » | 7.1, 10.2.1.1 |
| `ConditionLeaf.outside` | la phase **hors** de laquelle l'événement arrive (un `PhaseRef`) | `OP05-053` « When you draw a card outside of your Draw Phase » | 6.3.1 |
| `ConditionLeaf.turnNumber` | `{value, comparator, source}` : le **rang** du tour du joueur de l'effet ; `subject` et `object` `null`, le prédicat `is` | `OP15-058` « If it is your second turn or later » | 6.1.1 |
| `PhaseRef.plus` | les **autres** joueurs dont la même phase est désignée | `OP05-040` « in your and your opponent's Refresh Phases » | 6.2 |
| `Instruction.insteadOf` | le nœud du même effet qu'une **variante** remplace quand sa condition tient — une instruction, ou une cible | `OP04-094` « … instead of a Character with a cost of 4 or less » ; `OP04-040` « … instead of drawing 1 card » | 8.1.3.4.4, ADR 0269 |
| `ModifierId` `play_cost_decrease` | ce qui se **paie** pour jouer les cartes désignées, réduit — pas leur caractéristique de coût | `OP05-097` « The cost of playing … will be reduced by 1 » | 1.3.9.1, ADR 0270 |
| `Instruction.limit` | `once_per_turn` : l'interdiction vaut pour le premier événement du tour, **d'office** | `OP10-118` « Once per turn, this Character cannot be K.O.'d by your opponent's effects » | 10.2.13, ADR 0272 |
| `CauseId` `player` | un **joueur** pour cause : ses effets et le combat de ses cartes, le joueur dans `owner` | `OP15-098` « … would be removed from the field by your opponent » | 10.2.1.3, ADR 0273 |
| `ZoneRef.perCard` | la position `top_or_bottom` choisie **carte par carte**, pour N cartes | `OP01-073` « … place them at the top or bottom of the deck in any order » ; `OP17-050` « reorganize them in any order and place them … » | 3.1.7, ADR 0277, ADR 0280 |
| `Instruction.amount` | le **nombre** que la forme du verbe ou du prédicat imprime | `OP14-115` « you take 1 damage » | 4.6.2.2 |
| `Instruction.attribute` | l'**attribut** que la phrase donne, à côté de `grants` | `OP15-093` « … and the <Slash> attribute during this turn » | 2.5 |
| `Instruction.actorOptional` | le « may » de l'**acteur** imprimé, un autre joueur ; `optional` reste faux | `OP12-075` « your opponent may add 1 DON!! card … » | 8.1.2 |
| `Instruction.optionalScope` | la **dernière** instruction que couvre le « may » de celle-ci | `OP11-024` « you may trash 1 card from your hand and rest 1 of your DON!! cards » | 8.1.2 |
| `Instruction.unlessCost` | le **coût** qui lève une interdiction pour une occurrence, payé à chaque fois par l'acteur de son action ; `unless` reste `null` | `OP08-043` « none of the selected Characters can attack unless your opponent trashes 2 cards from their hand whenever they attack » | 7.1.1.1, ADR 0271 |
| `Selector.refersToAll` | les sélections qu'une anaphore **plurielle** reprend ensemble, au moins deux ; `refersTo` reste `null` | `OP07-059` « select your opponent's rested Leader and up to 1 Character card. The selected cards … » | ADR 0268 |
| `Instruction.granted` | l'**effet de remplacement** que l'instruction crée, pour sa `duration` ; ni verbe ni prédicat, `choices` vide | `EB02-030` « [Counter] If any of your Characters would be K.O.'d in battle during this turn, you may trash 1 card from your hand instead. » | 8.1.3.4 |

**Ce qu'un lecteur du schéma doit savoir** :

- **Deux descriptions d'une même catégorie restent un `FilterAny`** (E4/5.1.4) ; `any` porte des branches de catégories
  différentes. Deux descriptions qui impriment **chacune sa quantité** (« your Leader or 1 of your DON!! cards ») ne
  sont pas une branche chacune : la famille `alternative`, une représentation à décider. Deux **destinataires**
  (« to your {X} type Leader or 1 of your Characters ») non plus : `Selector.oneOf` depuis la 1.10.
- **Une précision imprimée une fois** va sur chaque branche qui peut la porter (ADR 0268) : le possessif imprimé
  devant la première, le complément imprimé après la seconde — jamais un coût, une puissance ou un Contre sur une
  branche de DON!! seules (ADR 0278 : une carte DON!! n'en a pas).
- **Un effet qui « s'active »** (« When a [Trigger] activates ») est écrit `is` `activate` : l'effet subit son
  activation (8.1), comme un Personnage « is K.O.'d ».
- **Une valeur recopiée sans caractéristique imprimée** (« the same as your opponent's Leader ») lit la **puissance**
  ACTUELLE de la carte, jamais sa puissance de base (ADR 0305, la réponse officielle de Bandai : `OP06-009`,
  `EB04-052`, `OP16-036`).
- **Dans un compte, « with a different card name » reste `Count.distinct`** (1.7) ; sur une sélection, « with different
  card names » est `Selector.distinct`.
- **Sans précision, un dégât est tout dégât** (ADR 0266) : « When you deal damage » n'a pas de cause ; « this Character's
  attack deals damage » donne la carte qui attaque pour sujet et la cause `battle`.
- **Un fait passé se lit quand le texte le dit** : le parfait, ou « During the turn in which » ; un présent sur une durée
  (« if the selected Character attacks during this turn ») reste l'événement attendu sur `duration`.
- **« do not become active »** est l'interdiction `will_not` de « will not become active » (6.2.4).
- **Deux événements remplacés joints par « or »** sont une ALTERNATIVE dans `Effect.replaces` — une instruction sans
  verbe ni prédicat, ses `choices` les deux événements `would` (8.1.3.4) — et non deux effets, qui diraient deux
  [Une fois par tour].
- **Une variante n'est pas un remplacement** (ADR 0269) : `Effect.replaces` reste `null` ; l'instruction porte sa
  condition et `insteadOf`.
- **« None of X can … »** est l'interdiction `cannot` sur X ; aucun champ ne la distingue de « X cannot … ».
- **« DON!! −X » en instruction** est `return` X `don_card` du terrain au deck DON!! (10.2.10.1) ; `don_minus_x` ne
  reste qu'un mot-clef de coût.
- **Une condition de défaite remplacée** (ADR 0267) : « When your deck is reduced to 0, you win the game instead of
  losing » est un effet `replacement` sans fenêtre, `Effect.replaces` `would` `loses_game` sur le joueur, sa
  `condition` le compte des cartes du deck qui devient 0 ; l'événement de défaite remplaçable, au moteur, reste à
  confirmer avec Raulnet.

## La montée 1.10 — la zone alternative, le destinataire alternatif, la carte du combat, deux acteurs, les DON!! données à une carte

<a id="montee-1-10"></a>

La 1.10 ([ADR 0352](../../../../../docs/adr/0352-le-schema-cardast-one-piece-monte-en-1-10.md),
[ADR 0353](../../../../../docs/adr/0353-les-cinq-champs-du-schema-cardast-one-piece-1-10.md)) **ajoute** un champ pour
chacune des cinq familles que la [fiche E4/5.1.30](../../../../../docs/tasks/one-piece/E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md#propositions-de-montee)
a relevées, et n'en change aucun : chaque champ est **absent** quand le texte ne l'imprime pas, si bien qu'un artefact
1.9 reste valide. Aucune n'est écrite par deux options recopiées. La E4/5.1.31 les lit
([ADR 0354](../../../../../docs/adr/0354-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-montee-1-10.md)).

| nœud ou champ | ce qu'il porte | carte témoin | règle |
|---|---|---|---|
| `ZoneRef.any` | une **alternative de zones**, une branche (une `ZoneRef`) par zone, le propriétaire imprimé une fois donné à la branche qui n'en imprime pas ; le nœud parent n'a ni zone, ni propriétaire, ni position, ni ordre. Une **origine** : une seule sélection sur les cartes de toutes les branches (FAQ de `ST13-003` : une carte de la main et une de la défausse) ; une **destination** : la branche choisie pour chaque carte | `OP06-060` « play up to 1 [Vinsmoke Ichiji] with a cost of 7 from your hand or trash » ; `OP04-043` « Return up to 1 Character … to the owner's hand or the bottom of their deck » | 3.1 |
| `Selector.oneOf` | une **alternative de groupes**, chacun avec **sa** quantité et **ses** filtres ; le parent n'a ni quantité, ni propriétaire, ni catégorie, ni filtre. Ce n'est pas `any`, dont la quantité unique vaut sur l'union des descriptions | `P-136` « Give up to 1 rested DON!! card to your {Straw Hat Crew} type Leader or 1 of your Characters » ; `OP16-080` « Change the target of that attack to this Leader or to one of your {Blackbeard Pirates} type Character cards » | 8.4.4 |
| `Selector.battle` | la **carte d'un combat** que le groupe désigne : `battled_card`, celle qu'a combattue la carte que l'événement de la fenêtre nomme, `event` l'identifiant de cet événement ; `attacking_card`, la carte qui attaque, `event` `null` sous une fenêtre entre crochets | `OP04-047` « At the end of a battle in which this Character battles …, place the opponent's Character you battled with … » ; `OP04-069` « … the power of your opponent's attacking Leader or Character » | 7.1.5.2, 7.1.1.1 |
| `Instruction.eachActor` | les **deux joueurs** de `actor` agissent **chacun sur ses cartes** : le propriétaire `your` des zones et le sujet de `until` désignent chaque acteur, la condition s'évalue pour chacun — « you each » est le sujet `self_player` de quantité `each` | `OP05-058` « you and your opponent trash cards from your hands until you each have 5 cards in your hands » | 1.2 |
| `Selector.givenTo` | la carte à laquelle les DON!! du groupe sont **données** | `P-159` « If you have any DON!! cards given to your Leader » | 6.5.5.1 |

**Ce qu'un lecteur du schéma doit savoir** :

- **`BattleId`** est un vocabulaire fermé de `values.json` (`kind` `battle`), comme `DistinctId` (`kind` `distinct`).
- **L'événement repris par `battled_card` est écrit avant le groupe** : le validateur le tient (`earlier_referent`).
- **Une cible n'est une alternative de groupes que derrière une destination imprimée deux fois** (« to this Leader or
  to one of your … ») : « Select your Leader or 1 of your … Characters » reste l'`Alternative` de la 1.5 (deux options).
- **« your currently given DON!! cards to 1 of your Characters »** (`OP07-001`) n'a pas de `givenTo` : l'état est
  imprimé avant les DON!!, et « to » est le destinataire du verbe.

## Ce que la 1.2 laisse dehors

<a id="dehors"></a>

- **La règle de construction de deck** (`OP01-075`, « Under the rules of this game, you may have any number of this
  card in your deck ») : elle relève de la légalité du deck (`deck-construction-overrides.json`), pas du `CardAst`.
- **La fenêtre imprimée dans une clause** (« …, when your opponent activates an Event », `OP01-004`, 13 clauses) :
  elle demande de revoir comment l'assembleur catégorise un effet, pas un champ ; reportée.
- **L'événement d'un effet que l'assembleur classe permanent** (« If a Character is rested by your effect », `OP07-031`,
  `OP10-036`) : le schéma porte sa forme (le verbe `rest`, la cause), mais « If … » y ouvre un effet automatique — la
  famille de la fenêtre imprimée dans une clause, pas un champ.
- **Une condition de validité dans une option** (`OP15-092`, « during your opponent's turn » dans « Apply each of the
  following ») : `choices` reste une liste d'instructions sans `restrictions` ; un champ de plus sur chaque
  instruction pour une carte n'est pas pris.
- **Les comparaisons strictes et l'existence** (« less … than », « there is / there are ») : aucun comparateur strict
  n'existe, et une condition d'existence n'a pas de sujet ; `Count` couvre « equal to (or less than) the number of ».
- **« from your hand or trash »** (une alternative entre deux zones) : `ZoneRef.zone` reste une zone ; la 1.10 l'écrit
  par `ZoneRef.any` ([plus bas](#montee-1-10)).

Ce que la fiche 5.1 avait laissé « à reprendre avec la montée » : `stage_card` est redéfinie contre les cartes
(`selector.json` 1.3, comme `character_card` en 1.1) ; `has_keyword` compté deux fois et `next` sans forme sont au
lexique : le premier n'y est pas un défaut, le second y est un repli (E4/1.4.2,
[`lexicon.md`](lexicon.md#replis)) ; `Effect.replaces` écrit après `instructions` et le diagnostic d'une carte sans face sont à
l'assembleur, levés par la 1.5 (E4/3.1.1) ; `choices` sans `restrictions` est ci-dessus.

## Comment le schéma évolue

- **Une montée qui AJOUTE un champ absent par défaut** (la 1.7, la 1.8, la 1.9) garde valides les artefacts de la version d'avant ; le
  moteur, qui refuse une version qu'il ne connaît pas, la lit seulement quand il l'a déclarée.
- **E5 (l'exécution)** ajoute ce qu'elle calcule à côté des nœuds lus — l'ordre de résolution, l'état d'un effet
  continu —, jamais dans un nœud lu.
- **Une montée mineure** (1.x) ajoute un champ ou une valeur d'enum : un dictionnaire qui gagne une entrée fait rougir
  le test d'égalité tant que le schéma ne la porte pas. **Une montée majeure** (2.0) change le sens d'un champ
  existant, avec un ADR.
- **Le palier B** ajoute `fr` à `language` : une montée mineure, aucun nœud ne change.

Les formes que la 1.0 ne représentait pas, et leur fréquence, sont mesurées dans la fiche
([`#mesures-e4-1-2`](../../../../../docs/tasks/one-piece/E4-compilateur/1.2-cardast-schema-json.md#mesures-e4-1-2)) ;
la montée 1.2, dans la sienne
([`#mesures-e4-1-2-1`](../../../../../docs/tasks/one-piece/E4-compilateur/1.2.1-cardast-schema-json-1-2.md#mesures-e4-1-2-1)).
