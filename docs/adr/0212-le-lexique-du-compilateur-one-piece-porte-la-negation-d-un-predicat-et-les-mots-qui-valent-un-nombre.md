# ADR 0212 — Le lexique du compilateur One Piece porte la négation d'un prédicat, `next`, et les mots qui valent un nombre

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.4.2 (huit points, « un seul ADR » par la règle 3 du découpage) — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.4.2-le-lexique-apres-le-parseur-d-instructions.md`

## Contexte

Le parseur d'instructions (E4/2.4) a listé les formes qui lui manquent sans en écrire aucune dans une classe : la
négation d'un prédicat (`don't`, `do not`), `one` et `no` à la place d'un nombre, `there is` / `there are`, `next` devant
une phase, `multicolored`, `as` devant un état, `the only` dans le sujet d'une condition, `can` comme marqueur d'option,
`during your opponent's turn` là où le schéma attend une durée, et `an additional` devant un modificateur — la seule
de ces formes qui faisait diverger une fixture (`OP01-029 t0.i1`) de ce que le parseur produit. La règle 3 du découpage
veut qu'un contrat livré ne change que par version et ADR.

## Décision

Chaque fichier changé monte de version ; un fichier de la version précédente signifie ce qui suit :

- **`lexicon.en.json` et `Lexicon.schema.json` 1.3** —
  - **la négation d'un prédicat est un repli `read`**, `predicate_negation` (marqueurs `do not`, `don't`, dictionnaire
    `predicates`), et non une forme par prédicat : elle s'imprime devant `have` (OP01-044, OP09-051), `become`
    (OP05-040), `lose` (OP15-022), et une forme par prédicat la recopierait — la raison du repli `negation` des filtres
    (ADR 0211). `did` garde ses formes `don't` et `do not`, que les cartes impriment seules (« If they do not, »
    OP05-099, OP17-117) : la forme lue s'ouvre sur le marqueur, et la condition est niée. Seule une condition porte
    `negated` : une instruction niée (« do not become active ») garde le marqueur dans `_unparsed`, non résolue ;
  - **`next` devant une phase est un repli `read`**, `next` (marqueur `next`, dictionnaire `phases`, EB02-015,
    EB02-021) : `PhaseRef.next` le porte ;
  - **`can` entre dans les marqueurs du repli `optional`** (« You can trash … : », OP01-031) ;
  - **une forme peut valoir un nombre hors d'un chiffre cerclé** : `value` admet 0, et `selector:exactly_n` gagne
    `one` et `one of` (1 : EB01-052, OP16-014…) et `no` (0 : « you have no other [Cavendish] Characters », EB01-012,
    EB03-004) — « no » est un compte nul, que `Quantity.value` (minimum 0) représente déjà ;
  - **`there is`, `there are` sont des formes de `predicates:is`** (OP10-058, EB04-045…) : le prédicat d'une condition
    d'existence, imprimé avant son sujet ; aucune entrée nouvelle, `PredicateId` ne change pas ;
  - **`the only` est une forme de `selector:all`** dans le sujet d'une condition (« If the only Characters on your
    field are {X} type Characters », EB02-010, OP05-084, OP13-097) ;
  - **`as rested` est une forme de `card-states:rested`** (OP18-075, EB05-033, OP17-077) — une forme et non un repli :
    une seule carte-forme est imprimée (`as active` ne l'est que dans `set … as active`, déjà forme d'un verbe).

  Un lexique 1.2 n'a ni ces deux replis, ni `can`, ni ces sept formes ; sa `value` ne descend pas sous 1.
- **`multicolored` ne reçoit rien.** 2.3.6 le définit comme une carte de plusieurs couleurs : ce n'est pas une valeur de
  `OnePieceColor` mais un filtre à part, et l'un comme l'autre demande une valeur nouvelle d'un `enum` de
  `CardAst.schema.json` (`Color` ou `FilterId`), que la task ne change pas ; la famille reste comptée (15 clauses).
- **`during your opponent's turn` en position de durée n'a pas de place dans le schéma 1.1** : la seule carte qui
  l'imprime ainsi (OP15-092) le fait dans le corps d'une option, et `choices` porte des `Instruction`, sans
  `restrictions` ; `opponents_turn` est une condition de validité (ADR 0210), pas une `DurationId`. Le texte reste dans
  `_unparsed`, le nœud non résolu, et la mesure le nomme comme une famille.
- **`an additional` ne reçoit aucune forme** : le schéma 1.1 ne représente pas « additional ». La fixture `OP01-029`
  est corrigée pour dire ce que le compilateur produit : `t0.i1` porte `_unparsed` (« an additional +2000 power »),
  `resolved: false` et `modifier: null`, l'effet `t0` passe `resolved: false`, et le diagnostic
  `consumed_unrepresented` (« additional ») est remplacé par `unresolved` et `unparsed` sur `t0.i1` ; `covers` gagne
  `unresolved` et `unparsed`.
- **`CardAst.schema.json` reste en 1.1** ; aucun dictionnaire ne change de version.

## Conséquences

- Le parseur d'instructions lit tout du lexique : la négation et `next` sont deux groupes de marqueurs
  d'`InstructionVocabulary` ; une condition dont le prédicat précède le sujet se lit comme une feuille inversée (la
  première feuille seulement) ; un groupe de quantité nulle n'est jamais l'objet d'un verbe élidé ; une clause dont le
  corps ne lit rien après `you can` se relit depuis le marqueur. Le parseur de sélecteurs lit la `value` d'un mot de
  quantité. Aucune signature publique ne change.
- Le segmenteur marque désormais `You can` comme `you may` : un coût optionnel de plus (OP01-031) et une clause
  optionnelle de plus (P-117, « you can only include »), que le parseur d'instructions relit comme avant.
- Les nœuds des fixtures sont tous égaux à ce que le parseur lit (23 sur 23).
- Aucun artefact n'a été produit par un compilateur : rien à migrer.

## Origine

Fiche 1.4.2 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
