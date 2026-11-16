# L'artefact compilé d'une carte One Piece — `CardAst.schema.json` 1.1

Le compilateur du texte de carte écrit, pour chaque **numéro** de carte, un artefact JSON validé par
[`Resources/Schema/CardAst.schema.json`](../../Resources/Schema/CardAst.schema.json). Ce document en dit la structure,
nœud par nœud, avec la règle qui fonde chaque champ, et un exemple réel commenté. Le schéma est la source : ce qui est
écrit ici le lit, et un champ qui n'y figure pas n'existe pas. Il a été posé par la
[fiche E4/1.2](../../../../../docs/tasks/one-piece/E4-compilateur/1.2-cardast-schema-json.md) et suit ses dictionnaires
en 1.1 ([ADR 0210](../../../../../docs/adr/0210-les-dictionnaires-du-compilateur-one-piece-remis-d-accord-avec-le-schema-et-le-lexique.md)) : un artefact 1.0 est refusé.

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
| `schemaVersion` | `1.1` | ADR 0210 |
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
| `effectKeywords` | les mots-clefs d'effet imprimés seuls (`[Blocker]`) ; `[Trigger]` en tête de la section `trigger` | 10.1 |
| `condition` | la condition de validité d'un effet **permanent** | 8.1.3.3.2 |
| `cost` | le coût d'activation, ou `null` | 8.3.1 |
| `instructions` | les instructions, dans l'ordre imprimé | 2.8.3 |
| `duration` | la durée quand elle porte sur l'effet entier | 8.1.4.2 |
| `accordingToRules` | « selon les règles » : valide même en zone secrète | 8.1.3.3.3 |
| `replaces` | pour un remplacement, l'événement remplacé, écrit comme une instruction au prédicat `would` | 8.1.3.4 |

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
| `link` | le lien à la précédente : `then` ne lie pas, `if` lie, `and` coordonne ; `null` quand aucun connecteur n'est imprimé | 4.10.2, 4.10.1 |
| `optional` | « You may » | 8.1.2 |
| `condition` | la condition qui ouvre la clause (« Then, if … , ») | 4.10.1 |
| `verb` | un verbe d'`instructions.json`, ou le mot-clef `ko` ou `trash` | 10.2.1, 10.2.14 |
| `predicate` | une phrase déclarative (`gains`, `has`, `would`…) de `predicates.json` | — |
| `target`, `recipient` | ce sur quoi elle porte, à qui elle donne : un sélecteur (un joueur en est un) | — |
| `from`, `to` | la zone de départ (« from »), la zone d'arrivée (« to », « at ») avec sa position et son ordre | 3.1 |
| `modifier` | un modificateur et sa valeur **signée** (`power_decrease`, −2000) | 2.6.3, 2.7.6 |
| `grants` | les mots-clefs d'effet donnés (« gains [Rush] ») | 10.1 |
| `state` | l'état visé ou d'arrivée | 4.4 |
| `duration` | sa durée | 8.1.4 |
| `phase` | la phase nommée (« in your next Refresh Phase ») | 6.2 à 6.6 |
| `choices` | pour `choose`, une liste d'instructions par option | — |

Une instruction a un `verb`, un `predicate` ou les deux (« would be K.O.'d » : `ko` et `would`) ; une instruction
résolue sans verbe a un prédicat.

### Le sélecteur — `Selector`

Une **composition de parties**, jamais une forme : le recensement compte 577 groupes nominaux entiers mais 18
quantités, 18 déterminants, 35 catégories et 42 filtres.

| champ | ce qu'il porte | règle |
|---|---|---|
| `quantity` | `up_to_n` (« up to 1 »), `exactly_n`, `all`…, sa valeur, et sa comparaison (« 2 or less ») | 4.8.1 |
| `owner` | le déterminant ou le propriétaire (`your`, `opponents`, `this`, `demonstrative`…) | — |
| `categories` | une ou plusieurs catégories (`leader_or_character`, `don_card`…) | 2.2 |
| `filters` | les filtres : caractéristique, comparateur, valeur (nombre, référence, état, mot-clef, couleur, attribut), `valueMax` pour `between`, `negated` | 2.1 à 2.7 |
| `zone` | où se trouve ce qu'il désigne (« in your hand », « on your field ») | 3.1 |
| `refersTo` | pour une **anaphore** (`it`, `the rest`, `that card`) : l'identifiant du sélecteur antérieur qu'elle reprend | — |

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

Une feuille — un sujet (un sélecteur), un prédicat, `negated`, et ce que le prédicat lit du sujet (un sélecteur
« 2 or less Life cards », ou un filtre « the {X} type ») —, ou une composition `and`/`or` d'au moins deux conditions.

### Le diagnostic — `Diagnostic`

Un code, la section, le nœud concerné (ou `null`), le fragment, et pour une note écartée le mot-clef ou le symbole
dont elle est la note : `unresolved`, `unparsed`, `dangling_reference`, `parenthesis_dropped` (2.8.4.1),
`parenthesis_unexplained` (2.8.4.2), `consumed_unrepresented`.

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
  "schemaVersion": "1.1", "card": "OP01-016", "language": "en",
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
                                                       "target": {"cards": 34, "example": "EB02-017"}}}]}},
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

Ce qu'il montre : la fenêtre est un identifiant de `keywords.json`, pas `[On Play]` ; « up to 1 » est une quantité
et non un morceau de forme ; `{Straw Hat Crew}` et `[Nami]` sont des références résolues contre le corpus ; « it » et
« the rest » reprennent deux sélecteurs différents ; seul « Then, » est un `then`. Les dix fixtures valides couvrent
chacune une partie du contrat (`covers`) ; les fixtures fautives (`invalid/`) disent chacune la faute qu'elles portent
et l'erreur que le schéma rend.

## Comment le schéma évolue

- **E5 (l'exécution)** ajoute ce qu'elle calcule à côté des nœuds lus — l'ordre de résolution, l'état d'un effet
  continu —, jamais dans un nœud lu.
- **Une montée mineure** (1.x) ajoute un champ ou une valeur d'enum : un dictionnaire qui gagne une entrée fait rougir
  le test d'égalité tant que le schéma ne la porte pas. **Une montée majeure** (2.0) change le sens d'un champ
  existant, avec un ADR.
- **Le palier B** ajoute `fr` à `language` : une montée mineure, aucun nœud ne change.

Les formes que la 1.1 ne représente pas plus que la 1.0, et leur fréquence, sont mesurées dans la fiche
([`#mesures-e4-1-2`](../../../../../docs/tasks/one-piece/E4-compilateur/1.2-cardast-schema-json.md#mesures-e4-1-2)).
