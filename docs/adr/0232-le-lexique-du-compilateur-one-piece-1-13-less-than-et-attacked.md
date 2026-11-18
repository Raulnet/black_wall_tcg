# ADR 0232 — Le lexique du compilateur One Piece 1.13 : « less … than » et « attacked » ; quatre familles du registre

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.6-op-03.md`

## Contexte

La E4/5.1.6 mène `OP-03` à zéro reste `unnamed`. Deux de ses formes ne sont pas des formes du lexique 1.12, et aucun
mot d'une langue n'entre dans une classe (`grammar-literals.py`) : le parseur ne peut les lire que si le lexique les
porte, et l'une demande une entrée de `values.json`. Quatre autres demandent un champ que le schéma 1.8 n'a pas, ou un
corpus qui porte ce que la carte imprime : elles se nomment, et le registre n'a pas de famille pour elles. La règle 3 du
découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`values.json` et `Values.schema.json` montent en 1.4** : l'entrée `fewer_than` entre — un compte strictement
inférieur à un autre (« If you have **less** Life cards **than** your opponent »), le comparateur `or_less`, un `Count`
et `Count.offset` −1, sur le modèle de `same_number` (1.3.6).

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.13.** Un lexique 1.12 signifie ce qui suit : il n'a aucune
des formes ci-dessous, et « attacked » y est une forme de `predicates:attacks`.

- **`less`, `than`** (`values:fewer_than`, `OP03-108`, `OP03-119`, `OP04-106`) : l'ouverture et la fermeture de la
  comparaison, comme « the same number of » et « as » pour `same_number`.
- **`attacked`** passe de `predicates:attacks` à `instructions:attack` (son participe passé, `OP03-001`, `OP17-040`) :
  « When this Leader attacks or **is attacked** » — avec `is`, le sujet subit l'attaque, l'événement passif
  `ConditionLeaf.verb` `attack` ; l'événement `attacks` est ce que le sujet accomplit, et n'a pas de passif.

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.4** : quatre familles qu'`OP-03` nomme entrent, chacune
avec une carte qui l'imprime — `damage_event` (`OP03-041`, 4.6.1, 10.1.2.1), `game_result_replacement` (`OP03-040`,
1.2.1.1.2, 9.2.1.2), `lost_attribute_icon` (`OP03-032`, hors du `CardAst`) et `alternative_in_group` (`OP03-096`) ;
`coordinated_groups` dit au présent ce qui l'a lue et ce qui reste.

**Cinq lectures du parseur, sans mot ni champ nouveaux** :

- **une fenêtre sans phase en QUEUE de clause** (« trash this Character **at the end of this turn** ») est
  `Instruction.window` (1.8) de la seule instruction de la clause ; une clause de deux instructions garde sa queue ;
- **un sujet élidé après `and` / `or`** dans une condition (« attacks or is attacked », « is [X] or has the {Y}
  type ») est celui de la feuille d'avant, recopié — sauf quand le prédicat pourrait aussi ouvrir une feuille inversée
  (« and there are no other [X] cards »), laissée non lue ;
- **un participe après le nom compté** (« for every card **trashed** ») est l'anaphore par participe du groupe compté ;
- **une fenêtre sans crochets après le coût** (« You may trash 2 cards from your hand: **When** … ») est la fenêtre de
  l'effet, quand rien ne l'ouvre avant le coût et qu'il n'imprime aucune fenêtre entre crochets ;
- **deux groupes différents coordonnés**, sujets d'un même prédicat (« your [X] and all your Characters … gain +2000
  power »), sont deux instructions liées par `and`, le prédicat imprimé une fois lu pour chacun ; le second groupe doit
  imprimer son propriétaire ou sa quantité.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; aucune ambiguïté nouvelle n'est déclarée.
- Les artefacts régénérés : aucune carte ne recule dans le registre ; `OP-03` passe à zéro `unnamed`, trente-deux cartes
  passent à `treated` dont vingt-sept hors d'`OP-03` ; aucune carte des listes de deck ne change d'artefact. Les
  mesures sont dans la fiche E4/5.1.6.
- `instruction.md`, `segmenter.md`, `assembler.md`, `lexicon.md` et `op-03.md` portent les formes, les lectures et les
  restes nommés ; la montée de schéma que les familles nommées attendent est proposée dans la fiche (« Montée de schéma
  proposée — 1.9 »), pas prise.

## Corps

*(rédigé directement pour la E4/5.1.6, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.6-op-03.md`, section « Livrée ».
