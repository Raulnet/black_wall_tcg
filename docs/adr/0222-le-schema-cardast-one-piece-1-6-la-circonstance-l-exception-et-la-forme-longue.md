# ADR 0222 — Le schéma `CardAst` One Piece 1.6 : la circonstance, l'exception et la forme longue

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : la fiche E4/2.4.3, sur l'ADR 0221 (décision de Raulnet : une forme longue qui dit la même chose qu'un
mot-clef se compile en ce mot-clef ; lecture de Fable : l'équivalence se déclare) et sur le cadrage de Fable au
lancement (« les noms de champ sont à toi ») — forme rédigée par l'agent de la task ; l'ajout « any sous une
interdiction se lit `each` » est une décision de Fable et Raulnet transmise en cours de task
**Task** : `docs/tasks/one-piece/E4-compilateur/2.4.3-les-conditions-de-l-attaque-et-les-formes-longues-d-un-mot-clef.md`

## Contexte

Onze instructions `attack` restaient non résolues en 1.5. Huit impriment « can attack Characters on the turn in which
it is / they are played », le rappel de `[Rush: Character]` mot pour mot (10.1.6.1) ; une, « cannot attack a Leader
on the turn in which it is played » (`OP03-004`), une interdiction bornée au tour où la carte est jouée (3.7.4) ; deux,
« cannot attack unless … » (`EB04-005`, `EB04-051`), une interdiction levée par une condition. Aucun champ ne portait
ni le tour où la carte est jouée — ce n'est pas une durée —, ni la condition qui lève une interdiction — ce n'est pas
un `Link`, et la condition niée se lirait trop facilement à l'envers —, ni la trace qu'un mot-clef venait d'un texte
en toutes lettres.

## Décision

`CardAst.schema.json` monte en **1.6** ; un artefact 1.5 est refusé (`schemaVersion`). Un artefact 1.5 signifie ce
qui suit :

- **`Instruction.circumstance`** (exigé, `null` quand le texte ne l'imprime pas) : la circonstance dans laquelle une
  interdiction ou une permission vaut, `CircumstanceId`, recopiée d'un dictionnaire nouveau `circumstances.json` 1.0
  dont la première valeur est `turn_played` (3.7.4, « on the turn in which it is played »). Le nom dit ce que le champ
  n'est pas : une `duration` dit combien de temps un effet dure à partir de son application (8.1.4) ; la circonstance
  dit quand ce que l'effet interdit ou permet est concerné. En 1.5, ce texte restait dans `_unparsed`.
- **`Instruction.unless`** (exigé, `null` sinon) : une `Condition`, lue **telle qu'imprimée** après le connecteur
  `unless` (`connectors.json` 1.2, `rule: null` — le règlement ne le définit pas), identifiant `{instruction}.u`. Le
  nom est le mot imprimé parce que le sens en est fixe : « cannot attack unless X » permet l'attaque quand X est vrai.
  Ce n'est pas `condition` (qui conditionne l'application) ni une condition niée. En 1.5, la condition restait dans
  `_unparsed`.
- **`EffectKeywordNode.longForm`** (exigé, booléen) : vrai quand le mot-clef est lu de sa **forme longue** (ADR 0221),
  sa `source` étant alors le texte en toutes lettres ; faux quand il est imprimé entre crochets. Un nœud 1.5 n'a pas le
  champ et vient toujours de crochets.

Une forme longue porte son mot-clef de deux façons, sans champ de plus : **portée** par la carte (`effectKeywords`,
plus d'instruction) quand l'effet est permanent et ne dit rien d'autre et que le sujet est la carte elle-même
(`OP07-032`) ; **accordée** sinon (prédicat `gains`, `grants`), sous la condition de l'effet, pour sa durée, ou à ce que
le sujet désigne (`OP11-001`, `EB02-019`, `OP11-031`).

Les vocabulaires suivent, chacun par sa version : `keywords.json` et `Keywords.schema.json` **1.3** (`english.longForms`
— la forme, une carte qui l'imprime hors de son rappel, son amorce, ce qui la distingue d'une forme voisine) ;
`lexicon.en.json` et `Lexicon.schema.json` **1.8** (le dictionnaire `circumstances`, `connectors:unless`, la marque
`longForm` d'une forme de `keywords`, l'ambiguïté `any` entre `any_number` et `each` que le prédicat tranche, le
recouvrement de `can` par les formes longues) ; `connectors.json` 1.2 ; `circumstances.json` 1.0.
`card-ledger.json` reste en 1.2 : `time_permission` et `unless` disent au présent ce qui les a débloquées.

**« any » sous une interdiction est `each`** (Fable et Raulnet, transmis en cours de task) : « your opponent cannot
attack any card other than the Character [X] » (`OP01-051`) ne laisse personne choisir ; `any_number` est un choix du
joueur. Aucune valeur d'enum ne bouge : le lexique déclare l'ambiguïté, le parseur d'instructions la tranche sur
`cannot`.

## Conséquences

- Les 2 941 artefacts sont régénérés en 1.6 ; les 64 fixtures et tests d'or passent en 1.6 mécaniquement (les deux
  champs, la marque) ; le test d'or `OP01-051` change de lecture (`each`), relu.
- Dix des onze instructions sortent résolues, relues une par une contre le texte anglais ; `EB04-005` garde un reste
  dans sa condition (« with a base power of 5000 or more », une forme du sélecteur que le lexique ne porte pas).
- Le garde `onepiece:keywords:long-forms` liste les cartes qui impriment une forme longue déclarée et, à part, une
  forme voisine (même amorce, autre fin) ; il ne réécrit rien.
- Reste dehors : toute forme longue qu'aucune carte n'imprime hors de son rappel (la forme de `[Rush]`), toute forme
  voisine (une autre cible, une interdiction) — chaque task de Set déclare celles de son Set.

## Origine

Fiche 2.4.3 de l'étape E4 du chantier One Piece, livrée le 2026-11-17.
