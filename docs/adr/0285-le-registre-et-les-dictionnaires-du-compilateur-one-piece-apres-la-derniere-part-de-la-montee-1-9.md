# ADR 0285 — Le registre et les dictionnaires du compilateur One Piece après la dernière part de la montée 1.9

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.26.1-la-montee-1-9-les-sept-familles-restantes.md`

## Contexte

La [E4/5.1.26](../tasks/one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md#restes)
a laissé au registre sept familles `schema 1.9` : quatre non faites (`game_result_replacement`, `granted_replacement`,
`coordinated_actor`, le renvoi de Krieg), trois bloquées. La fiche E4/5.1.26.1 débloque les trois dernières par une
écriture que Fable a retenue (`attack_tax` et `none_of_prohibition`, `don_minus_instruction`, `plural_anaphora`) ;
leur sens est celui des ADR 0267, 0268 et 0271. Les écrire demande des champs que le schéma n'a pas, des identifiants
que `values.json` n'a pas, des formes que le lexique ne porte pas, et un registre qui dise ce qui reste. La règle 3 du
découpage veut qu'un contrat livré ne change que par version et ADR ; le numéro du schéma reste 1.9 (ADR 0281).

## Décision

**Le schéma `CardAst` 1.9 est complété sans changer de numéro** : `Instruction.unlessCost` (un `Cost` qui lève une
interdiction pour une occurrence, payé à chaque fois par l'acteur de son action, ADR 0271 ; `unless` reste `null`),
`Selector.refersToAll` (les sélections qu'une anaphore plurielle reprend ensemble, au moins deux ; `refersTo` reste
`null` et garde son type, ADR 0268), `Instruction.granted` (l'effet de remplacement qu'une instruction crée pour sa
`duration`, 8.1.3.4 ; l'instruction n'a alors ni verbe ni prédicat, et les deux conditions du schéma qui font d'une
telle instruction une alternative excluent celle qui porte `granted`). Chaque champ est absent quand le texte ne
l'imprime pas.

Sans champ nouveau : « None of X can … » s'écrit comme l'interdiction `cannot` sur X ; « DON!! −X » en instruction
s'écrit `return` X `don_card` du terrain au deck DON!! (10.2.10.1), `don_minus_x` gardant son seul rôle de coût ;
« When your deck is reduced to 0, you win the game instead of losing » s'écrit comme un effet `replacement` sans
fenêtre, `Effect.replaces` `would` `loses_game` sur le joueur, sa condition le compte des cartes du deck qui devient 0
(ADR 0267).

**`values.json` monte en 1.9, le lexique anglais en 1.30, `card-ledger.json` en 1.25**, chacun avec son schéma.

- **`values.json` 1.9** : `none_of` (1.3.3) et `each_time` (7.1.1.1).
- **Le lexique 1.30** : « none of » (`values:none_of`), « whenever they » (`values:each_time`), « is reduced to »
  (`predicates:becomes`), « losing » (`predicates:loses_game`).
- **Le registre 1.25** : `none_of_prohibition`, `attack_tax`, `plural_anaphora`, `don_minus_instruction` et
  `granted_replacement` sortent — lues, aucun reste ne les porte. `game_result_replacement` ne garde que `OP15-022`
  (une question posée à Raulnet) et `P-117` (⚖️ E4-19) ; `coordinated_actor` (`OP05-058`) et `given_don_count`
  (Krieg `OP15-008`, `OP15-031`) restent, et chacune dit ce qui la bloque encore.

## Conséquences

- 12 artefacts changent, 11 cartes passent traitées et une partielle perd un reste ; aucune ne recule, le corpus reste à
  zéro reste `unnamed`. Aucune carte d'une liste de deck ne change d'artefact.
- Le moteur accepte la version 1.9 et ne lit aucun des trois champs : un effet qui en porte un est un manque nommé
  (`StaticCoverageTest`) ; le registre du moteur et les 70 parties ne bougent pas.
- La valeur de `SelectorReading::None` devient `no_group` : « none » est désormais un mot imprimé du lexique, qu'aucune
  classe du compilateur n'écrit.
- `schema.md#montee-1-9`, `instruction.md#instructions-1-9`, `assembler.md#anaphores`,
  `assembler.md#evenement-remplace` et `assembler.md#remplacement-octroye` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.26.1, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.26.1-la-montee-1-9-les-sept-familles-restantes.md`, section « Livrée ».
