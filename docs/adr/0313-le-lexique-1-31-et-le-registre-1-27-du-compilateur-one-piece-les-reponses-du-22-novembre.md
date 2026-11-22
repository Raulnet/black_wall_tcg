# ADR 0313 — Le lexique 1.31 et le registre 1.27 du compilateur One Piece : les réponses du 22 novembre

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.28-les-reponses-du-22-novembre.md`

## Contexte

La E4/5.1.28 écrit les lectures que Raulnet a tranchées le 22 novembre : Zoro `OP12-020` (ADR 0306), Brook `OP15-022`
(ADR 0307), les quatre cartes « place 2 cards from your hand at the top or bottom of your deck in any order »
(ADR 0308) et Purinpurin `OP15-031` (ADR 0274). Le schéma `CardAst` 1.9 porte tout ce qu'elles disent ; trois formes
imprimées n'ont pas d'entrée au lexique anglais, et trois familles du registre (`card-ledger.json`) disent encore
qu'une question les bloque. La règle 3 du découpage veut qu'un dictionnaire ne change que par version et ADR.

## Décision

**Le lexique anglais `lexicon.en.json` monte en 1.31**, avec son schéma `Lexicon.schema.json` :

- « a cost » (`selector:cost`) : la forme comparable sans nombre, comme « with a cost », lue seulement quand un
  comparateur et une valeur la suivent (« has a cost equal to the number of DON!! cards given to it », `OP15-031`) ;
- « chosen » déclare son repli `past_participle` de « choose » : un participe irrégulier, que le parseur de sélecteurs
  ne lit comme anaphore par participe que parce que le lexique le déclare (« the chosen Character », `OP15-031`) ;
- « at the end of the turn in which » (`windows:at_end_of_turn`, `OP15-022`) : la fenêtre différée suivie de
  l'événement qui nomme son tour.

**Le registre `card-ledger.json` monte en 1.27**, avec son schéma `CardLedger.schema.json` : `past_event_object`
(`OP12-020`) et `given_don_count` (`OP15-031`) disent qu'ils sont lus, `game_result_replacement` que `OP15-022` l'est et
que seul `P-117` attend (⚖️ E4-19). Aucune famille n'entre ni ne sort.

## Conséquences

- 7 artefacts changent, ceux des cartes nommées par la task et aucun autre : 3 passent à `treated` (`OP12-020`,
  `OP15-022`, `OP15-031`), 4 traitées changent de lecture (`P-103`, `OP07-053`, `OP08-050`, `OP11-054`, ADR 0308).
  Aucune carte ne recule ; le corpus reste à zéro reste `unnamed`. Aucune carte d'une liste de deck ne change.
- « Choose a cost » (`OP11-066`…) garde sa lecture : « a cost » sans valeur qui suit n'y est pas un filtre.
- `assembler.md#fait-du-tour`, `assembler.md#resultat-differe`, `assembler.md#dessus-ou-dessous-par-carte`,
  `selector.md#don-donnees-a` et `instruction.md#categorie-redite` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.28, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.28-les-reponses-du-22-novembre.md`, section « Livrée ».
