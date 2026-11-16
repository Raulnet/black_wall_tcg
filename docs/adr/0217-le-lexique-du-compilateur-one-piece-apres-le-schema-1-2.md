# ADR 0217 — Le lexique du compilateur One Piece reçoit les formes du schéma 1.2, et `attack` devient un verbe

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.4.3 ; **le verbe `attack` est une décision de Fable**, donnée au lancement de la task — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.4.3-le-lexique-apres-le-schema-1-2.md`

## Contexte

Le schéma `CardAst` 1.2 ([ADR 0216](0216-le-schema-cardast-one-piece-1-2-permet-les-familles-du-set-temoin.md))
permet l'acteur, la cause, le fait passé, l'alternative, les valeurs calculées, « additional », « treat … as » et
l'effet d'une carte ; aucun parseur ne les produit, et le lexique 1.4 n'en porte pas les formes : `treat_name_as` et
`past_event` y sont déclarés sans forme, `causes.json` n'est pas dans la liste fermée de ses dictionnaires, et
« the number of », « for every », « additional » n'ont aucune entrée qui les nomme. La E4/2.3.1 a listé des formes de
sélecteur sans les écrire. La 1.2.1 a laissé dehors « cannot attack » / « can also attack », faute de verbe. La règle 3
du découpage veut qu'un contrat livré ne change que par version et ADR.

## Décision

Chaque fichier changé monte de version ; un fichier de la version précédente signifie ce qui suit :

- **`lexicon.en.json` et `Lexicon.schema.json` 1.5** —
  - **`causes` et `values` entrent dans la liste fermée** des dictionnaires (`Dictionary`) ; `causes:battle` a pour
    formes `in battle` (OP02-100) et `in battle by` (OP01-024, l'auteur suit), `causes:card_effect` `by` (EB01-057) et
    `using` (OP01-062) ;
  - **`values.json` 1.0 est créé** (`Values.schema.json`) : `count` (« the number of » EB02-035, « the total of »
    EB01-059), `for_every` (« for every » OP01-083, « for each » EB04-011, 1.3.6), `additional` (« an additional »
    OP01-029). Ses entrées ne sont la valeur d'aucun `enum` de `CardAst.schema.json` : elles nomment ce que le lexique
    relie au nœud `Count` et au drapeau `Modifier.additional`, qui sont des structures ;
  - **`treat_name_as`** a la forme `treat {selector} name as` (OP01-121) ; **`past_event`** a la forme `on this turn`
    (EB03-013), le participe qui la précède étant le verbe ; tous deux, et `selector:equal`, quittent `unprinted` ;
  - **la relative** : `that has` et `that is` sont des formes de `predicates:has` et `predicates:is` (OP01-120,
    OP01-002) ; **les comparateurs** : `equal to` (`selector:equal`, OP12-040), `equal to or less than`
    (`selector:or_less`, OP05-102) ;
  - **les formes de la E4/2.3.1** : `any of` (`any_number`), `{n} total of` (`exactly_n`), `a total of up to {n}`
    (`up_to_total_n`), `the {attribute} attribute`, `with the {attribute} attribute`, `with both the {type} and {type}
    types`, `currently given` (`card-states:given`) ;
  - **une ambiguïté nouvelle**, `attack` (`choice` : `instructions:attack`, `predicates:attacks`) ; la forme `attack`
    de l'événement cite désormais les cartes où « attack » est le nom de l'attaque (OP03-040), et non plus des
    rappels de [Rush] qui imprimaient la permission ;
  - **les recouvrements** sont une liste nouvelle, `overlaps` : une forme d'une seule entrée qui commence une forme
    plus longue d'une autre (`that`, `in`, `the`, `equal to`, `an`) ou que les cartes impriment hors de son entrée
    (`by` : « reduced by 1 », « by your opponent ») ; `LexiconOverlapsTest` les tient.

  Un lexique 1.4 n'a ni `causes`, ni `values`, ni `overlaps`, et liste `treat_name_as`, `past_event` et `equal` sans
  forme.
- **`instructions.json` 1.2 — `attack` est un verbe**, décision de Fable : l'action d'attaquer (7.1) qu'une instruction
  interdit (« cannot attack », OP01-051, OP01-085) ou permet (« can also attack », OP01-021), sur le modèle de `ko` qui
  se lit déjà sous `cannot` ; la carte qui attaque est l'`actor`, ce qu'elle attaque la cible. Il se distingue de
  l'événement `attacks` de `predicates.json`, ce qu'une fenêtre attend (« When this Leader attacks »).
- **`CardAst.schema.json` 1.3** : `attack` entre dans `InstructionId`. La règle du schéma veut qu'une valeur d'`enum`
  ajoutée soit une montée mineure ([`schema.md`](../../src/Plugin/OnePieceCardGame/document/ast/schema.md#montee-1-2)),
  et `CardAstSchemaTest` tient l'`enum` égal au dictionnaire : un artefact 1.2 est refusé (`schemaVersion`).
- **`effect-families.json` 1.2** : `attack` est écarté de l'index, avec sa raison.
- **Ne reçoivent pas de forme**, parce qu'un parseur les lirait faux ou moins bien (mesuré) : `your opponent`
  (`opponent_player` ; avec le repli `possessive` elle égale `your opponent's`), `a total of {n}` (le comparateur qui
  suit n'est plus lu), `{attribute} or {attribute} attribute` (un attribut lu sur deux), `with both the {type} type and
  a {name}` (le mot-clef perdu), `was` comme forme de `past_event` (des artefacts refusés). L'anaphore par participe,
  l'acteur et l'effet d'une carte n'ont **aucune forme propre** : ils sont la suite de formes déjà portées.
- **`has_keyword` compté deux fois** n'est pas un défaut du lexique — `[Blocker]` y est une forme de `keywords` et
  `with a {name}` une de `has_keyword`, chacune comptée une fois ; **`next`** a sa lecture depuis la 1.3 (le repli
  `next`, ADR 0212).

## Conséquences

- Aucun code de parseur ne change ; leurs sorties bougent là où une forme est lue, et rien ne recule : clauses
  entièrement résolues 4 227 → 4 239, groupes de sélecteurs entièrement résolus 7 350 → 7 356, aucun artefact refusé.
  `attack` est lu sous `cannot` / `can` dans 45 instructions qui restent non résolues : le sujet, qui attaque, quitte
  la cible pour `_unparsed` jusqu'à la E4/2.4.1.
- Le test d'or `OP01-051` est relu : la cible n'est plus « your opponent » mais « any card other than … » ; une
  fixture du contrat `OP01-051` (`producedBy` 2.4.1) montre l'acteur, le verbe et la `CardValue` de l'exclusion.
- Les 2 941 artefacts sont régénérés en 1.3 ; aucun n'avait été produit hors du dépôt.

## Origine

Fiche 1.4.3 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
