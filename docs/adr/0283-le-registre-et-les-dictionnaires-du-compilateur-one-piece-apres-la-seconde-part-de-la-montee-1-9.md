# ADR 0283 — Le registre et les dictionnaires du compilateur One Piece après la seconde part de la montée 1.9

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md`

## Contexte

L'[ADR 0281](0281-le-schema-cardast-one-piece-monte-en-1-9.md) confie à la E4/5.1.25 le point 3 de la montée 1.9 — les
événements et les conditions : huit familles du registre — et la 5.1.24 lui laisse la feuille qui compare un compte à un
nombre et « during » devant une phase. Les écrire demande des champs que `ConditionLeaf` et `PhaseRef` n'ont pas, des
identifiants que les dictionnaires fermés n'ont pas, des formes que le lexique ne porte pas, et un registre qui dise ce
qui reste de chaque famille. La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR ; le
numéro du schéma reste 1.9 (ADR 0281).

## Décision

**Le schéma `CardAst` 1.9 est complété sans changer de numéro** : `ConditionLeaf.recipient` (ce qui reçoit — la carte à
qui une DON!! est donnée, 6.5.5.1 ; le joueur à qui des dégâts sont infligés, 4.6.2), `ConditionLeaf.count` et
`ConditionLeaf.quantity` (un compte comparé à un nombre, 1.3.6), `ConditionLeaf.past` (un fait arrivé pendant la durée,
7.1, 10.2.1.1), `ConditionLeaf.outside` (la phase exclue, 6.3.1), `ConditionLeaf.turnNumber` (le rang du tour du
joueur, 6.1.1) et `PhaseRef.plus` (la même phase d'un autre joueur, 6.2) ; `EventValue.phase` est lu. Chaque champ est
absent quand le texte ne l'imprime pas.

**Le lexique anglais monte en 1.28, `values.json` en 1.7, `card-ledger.json` en 1.23**, chacun avec son schéma.

- **`values.json` 1.7** : `sum` (1.3.6), `turn_number` (6.1.1), `outside_phase` (6.3.1), `past_turn` (6.1.1) et
  `during_phase` (6.4.1).
- **Le lexique 1.28** : « deal damage » et « deals damage » (`deal_damage`, un événement sans nombre) ; « been »
  (`is`, le parfait passif) ; « during the turn in which », forme de `if` et de `past_turn` à la fois (ambiguïté
  `compound` déclarée) ; « the total » (`sum`) ; « it is your second turn » (`turn_number`, qui porte le rang 2) et
  « or later » (`or_more`) ; « outside of » (`outside_phase`) ; « during » (`during_phase`).
- **Le registre 1.23** : `damage_event`, `recipient_event`, `count_event`, `outside_phase_event`, `turn_number`,
  `both_players_phase`, `combined_total`, `characteristic_total` et `placed_in_phase` sortent — lues, aucun reste ne les
  porte. `past_event_object` reste pour `OP12-020` (un présent sur une durée, dont la forme est celle d'un événement
  attendu : question posée à Raulnet) ; `game_start_effect` reste pour `OP13-079` (la fenêtre `at_start_of_game` existe ;
  elle est imprimée dans la phrase d'une règle de construction, ce qu'attend le ⚖️ E4-19).

## Conséquences

- « Sans précision, tout dégât » (ADR 0266) : « When you deal damage » n'a pas de cause ; « this Character's attack »
  donne le sujet de l'attaque et la cause `battle`.
- Le moteur accepte la version 1.9 et n'en lit aucun de ces champs : un effet qui en porte un est un manque nommé.
- Les mesures sont dans la fiche E4/5.1.25 : 13 cartes passent traitées, aucune ne recule, le corpus reste à zéro reste
  `unnamed`.
- `schema.md#montee-1-9`, `instruction.md#evenements-1-9` et `lexicon.md` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.25, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md`, section « Livrée ».
