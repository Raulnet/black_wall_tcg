# ADR 0239 — Le lexique du compilateur One Piece 1.19 : une coquille, une relative, et deux familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.13-op-10.md`

## Contexte

La E4/5.1.13 mène `OP-10` à zéro reste `unnamed`. Deux de ses formes tiennent dans le schéma 1.8 mais n'ont pas de
forme au lexique : la face anglaise de God Thread (`OP10-079`) imprime « with a cost 5 or less », sans « of » — une
coquille, la face française imprimant « ayant un coût de 5 ou moins » ; et Tashigi (`OP10-032`) imprime l'événement
qu'il remplace comme une relative sur ce que le joueur a (« If you have a green Character other than [Tashigi] **that
would** be removed from the field by your opponent's effect, you may rest this Character instead »), la face française
disant « Si un de vos Personnages verts autre que [Tashigi] quitte le terrain à cause d'un effet adverse ». Deux autres
restes n'ont pas de famille au registre : la somme d'une caractéristique sur un groupe (« If the total cost of your
Characters is 5 or more », `OP10-022`), que `Count` ne porte pas, et une interdiction qui ne vaut qu'une fois par tour,
imprimée en toutes lettres dans un effet permanent (« Once per turn, this Character cannot be K.O.'d by your opponent's
effects », `OP10-118`), que la restriction `once_per_turn` (10.2.13.1, un effet « activé et résolu ») ne dit pas. La
règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`selector:cost` gagne la forme « with a cost {n} »**, avec sa seule carte (`OP10-079`) : la forme dit ce que la carte
imprime, elle ne corrige rien ; le sens est celui que l'autre face de la même carte imprime sans ambiguïté.

**`predicates:would` gagne la forme « that would »**, rangée dans le recouvrement de « that » à côté de « that has » et
« that is » : la relative qui ouvre l'événement remplacé de ce qu'un joueur a. Le parseur d'instructions lit l'en-tête
« you have <groupe> that would <événement> » comme l'événement remplacé du groupe, son propriétaire `your`.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.19, `card-ledger.json` et `CardLedger.schema.json` en
1.11** : deux familles entrent, chacune avec sa carte et ce qui la débloquerait — `characteristic_total` (`OP10-022`, la
montée 1.9 : `Count.sum`) et `once_per_turn_protection` (`OP10-118`, la montée 1.9 : `Instruction.limit`, et une
question de sens posée à Raulnet).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : `OP-10` passe à zéro `unnamed`, aucune carte ne recule, aucune carte des listes de deck ne
  change d'artefact. Les mesures sont dans la fiche E4/5.1.13.
- `instruction.md`, `lexicon.md` et `op-10.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.13, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.13-op-10.md`, section « Livrée ».
