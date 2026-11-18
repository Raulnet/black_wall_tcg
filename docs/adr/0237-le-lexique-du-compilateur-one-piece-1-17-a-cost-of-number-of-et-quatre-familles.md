# ADR 0237 — Le lexique du compilateur One Piece 1.17 : « a cost of », « number of », et quatre familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.11-op-08.md`

## Contexte

La E4/5.1.11 mène `OP-08` à zéro reste `unnamed`. Deux de ses formes tiennent dans le schéma 1.8 mais n'ont pas de
forme au lexique : le filtre qu'un prédicat `has` lit sans « with » (« If the trashed card **has a cost of 6 or more** »,
`OP08-096` ; cinq cartes du corpus) et le compte qu'un joueur précède (« with a cost equal to or less than **your number
of** Life cards », `OP08-102`, 1.3.6). Quatre autres restes d'`OP-08` n'ont pas de famille au registre : une quantité de
DON!! donnée à chacun des destinataires (« up to 1 rested DON!! card **each** », `OP08-001`), deux événements remplacés
joints par « or » (« would be removed from the field by your opponent's effect **or K.O.'d** », `OP08-045`), une
interdiction d'attaquer levée par un paiement à chaque attaque (« unless your opponent trashes 2 cards from their hand
**whenever they attack** », `OP08-043`), et une sélection partagée dont la seconde instruction prend « **the other** »
(`OP08-118`). La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst`
reste 1.8.

## Décision

**`selector:cost` gagne la forme « a cost of {n} »** : le filtre de coût imprimé sans « with », que lit l'objet d'une
feuille de condition (« has a cost of 4 or more »). **`values:count` gagne la forme « number of »** : le marqueur d'un
compte qu'un JOUEUR précède (`your`, `your opponent's`) — le joueur est le propriétaire du groupe compté ; sans joueur,
un compte s'ouvre toujours sur l'article défini (« the number of »).

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.17, `card-ledger.json` et `CardLedger.schema.json` en 1.9** :
quatre familles entrent, chacune avec sa carte et ce qui la débloquerait — `each_recipient` (`OP08-001`, une quantité
par destinataire, proposée pour la montée 1.9), `alternative_event` (`OP08-045`, `Effect.replaces` porte un seul
événement, proposée pour la montée 1.9), `attack_tax` (`OP08-043`, un coût de l'attaque, proposé pour la montée 1.9) et
`split_selection` (`OP08-118`, la catégorie `rest_of_cards` étendue aux cartes choisies, une représentation à décider).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : `OP-08` passe à zéro `unnamed`. Une carte recule, délibérément : « the other card »
  (`OP06-086`) était lue comme l'exclusion de la carte elle-même, un nœud résolu et faux ; elle passe de traitée à non
  lue, nommée `split_selection`. Aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche
  E4/5.1.11.
- `instruction.md`, `selector.md` et `op-08.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.11, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.11-op-08.md`, section « Livrée ».
