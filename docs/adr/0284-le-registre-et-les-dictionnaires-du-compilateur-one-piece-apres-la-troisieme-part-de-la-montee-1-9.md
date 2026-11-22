# ADR 0284 — Le registre et les dictionnaires du compilateur One Piece après la troisième part de la montée 1.9

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md`

## Contexte

L'[ADR 0281](0281-le-schema-cardast-one-piece-monte-en-1-9.md) confie à la E4/5.1.26 les points 4, 5 et 6 de la montée
1.9 : onze familles d'instructions et de remplacements, trois familles sans reste au registre, trois besoins nés des
réponses de Raulnet. Leur sens est celui des ADR 0267 à 0280. Les écrire demande des champs que le schéma n'a pas, des
identifiants que les dictionnaires fermés n'ont pas, des formes que le lexique ne porte pas, et un registre qui dise ce
qui reste de chaque famille. La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR ; le
numéro du schéma reste 1.9 (ADR 0281).

## Décision

**Le schéma `CardAst` 1.9 est complété sans changer de numéro** : `Instruction.insteadOf` (le nœud qu'une variante
remplace, ADR 0269), `Instruction.limit` (`once_per_turn`, ADR 0272), `Instruction.amount` (le nombre que la forme du
verbe imprime, 4.6.2.2), `Instruction.attribute` (un attribut donné, 2.5), `Instruction.actorOptional` (le « may » d'un
acteur autre que le joueur de l'effet, 8.1.2), `Instruction.optionalScope` (la dernière instruction que couvre un « may »,
8.1.2), `ZoneRef.perCard` (la position dessus ou dessous choisie carte par carte, ADR 0277 et 0280) ; `CauseId` gagne
`player` (ADR 0273) et `ModifierId` `play_cost_decrease` (ADR 0270) ; deux événements remplacés joints par « or »
s'écrivent en alternative dans `Effect.replaces` (une instruction sans verbe ni prédicat, ses `choices`). Chaque champ
est absent quand le texte ne l'imprime pas.

**Le lexique anglais monte en 1.29, `values.json` en 1.8, `causes.json` en 1.1, `modifiers.json` en 1.1,
`card-ledger.json` en 1.24**, chacun avec son schéma.

- **`values.json` 1.8** : `limit_once_per_turn` (10.2.13), `reorganized` (3.1.7), `instead_of` (8.1.3.4.4) et
  `play_cost` (1.3.9.1).
- **`causes.json` 1.1** : `player` (10.2.1.3), sans forme propre — lu par la forme « by » de `card_effect` quand le
  groupe qui la suit est un joueur.
- **`modifiers.json` 1.1** : `play_cost_decrease` (1.3.9.1, signe `-`).
- **Le lexique 1.29** : « once per turn », « reorganize them in any order », « instead of », « drawing » (le gérondif de
  `draw` que « instead of drawing 1 card » imprime), « the cost of playing », « will be reduced by {n} » ; la forme « the
  {attribute} attribute » cite aussi `OP15-093` ; `causes:player` est listé sans forme.
- **Le registre 1.24** : `instead_of_instruction`, `play_cost_reduction`, `once_per_turn_protection`,
  `alternative_event`, `attribute_grant`, `player_cause` et `reorganized_order` sortent — lues, aucun reste ne les porte
  (le reste d'`OP12-061` « the cost will be reduced by 2 » passe à `deferred_window`, qui seul le bloque).
  `game_result_replacement`, `attack_tax`, `plural_anaphora`, `don_minus_instruction`, `granted_replacement`,
  `coordinated_actor` et `given_don_count` restent, et chacune dit ce qui la bloque encore.

## Conséquences

- La lecture de « place them at the top or bottom of the deck in any order » est écrite pour N : toute arrivée
  `top_or_bottom` en `any_order` des cartes que l'effet a déjà désignées (les cartes regardées) porte `perCard`, quel
  que soit le nombre imprimé ; des cartes choisies dans la main gardent leur lecture, une question est posée.
- Le moteur accepte la version 1.9 et n'en lit aucun de ces champs : un effet qui en porte un est un manque nommé ;
  aucune carte des listes de deck ne change d'artefact.
- Les mesures sont dans la fiche E4/5.1.26 : 13 cartes passent traitées, aucune ne recule, le corpus reste à zéro reste
  `unnamed`.
- `schema.md#montee-1-9`, `assembler.md#variante`, `assembler.md#dessus-ou-dessous-par-carte`,
  `assembler.md#portee-du-may` et `instruction.md#instructions-1-9` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.26, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md`, section « Livrée ».
