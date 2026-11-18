# ADR 0245 — Le lexique du compilateur One Piece 1.25 : « change the target of the attack », et deux familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.19-op-16.md`

## Contexte

La E4/5.1.19 mène `OP-16` à zéro reste `unnamed`. Une forme du Set est lisible dans le schéma 1.8 sans que le lexique
ait de quoi la reconnaître : « Change **the target of that attack** to this Leader or to one of your {Blackbeard
Pirates} type Character cards » (`OP16-080`), et hors du Set « Change **the target of the attack** to your
[Eustass"Captain"Kid] with 5000 base power or more » (`ST36-005`), quand `instructions:change_attack_target` ne connaît
que « change the attack target to ». Le Set imprime aussi deux formes qu'aucune famille du registre ne nomme : une
partie de nom de carte comparée (« If your Leader's card name includes "Ace" », 2.1.2.1), que `FilterId` ne porte pas,
et une zone et un complément imprimés une fois après trois groupes d'un même `play` (« play up to 1 [Absalom], up to 1
[Dr. Hogback], and up to 1 [Perona], with a cost of 4 or less from your trash »), la question de sens `shared_source`
déjà posée par la E4/5.1.17 sans entrer au registre. La règle 3 du découpage veut qu'un contrat livré ne change que par
version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`instructions:change_attack_target` gagne deux formes** : « change the target of the attack to » et « change the
target of that attack to », lues comme « change the attack target to » — le groupe qui suit est la carte que l'attaque
en cours vise désormais (7.1.1.2).

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.25, `card-ledger.json` et `CardLedger.schema.json` en
1.17** : deux familles entrent, chacune avec sa carte et ce qui la débloquerait — `name_including` (`OP16-015`),
proposée à la montée 1.9 ; `shared_source` (`OP16-105`), une question posée à Raulnet. `zone_subject` dit au présent
qu'elle est lue (E4/5.1.19) ; `past_event_object` dit que le même champ porterait le fait passé subi par une carte
(« has been K.O.'d during this turn », `OP16-100`).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- La lecture de la zone sujet d'un compte (« if your deck has 0 cards » écrit comme « you have 0 cards in your deck »,
  `ZoneSubject`) n'ajoute aucune forme : elle lit des formes que le lexique porte déjà (`zones`, `predicates:has`).
- Les artefacts régénérés : trois changent (`OP15-022`, `OP16-080`, `ST36-005`), aucun autre ; aucune carte ne recule,
  aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.19.
- `instruction.md`, `lexicon.md`, `op-15-eb04.md` et `op-16.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.19, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.19-op-16.md`, section « Livrée ».
