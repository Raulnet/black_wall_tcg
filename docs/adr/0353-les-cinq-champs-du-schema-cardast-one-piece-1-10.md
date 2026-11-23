# ADR 0353 — Les cinq champs du schéma `CardAst` One Piece 1.10, leur nom et leur forme

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ([ADR 0352](0352-le-schema-cardast-one-piece-monte-en-1-10.md) : « un nom
de champ peut changer s'il se lit mieux dans le schéma tel qu'il est ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.31-la-montee-1-10.md`

## Contexte

L'ADR 0352 monte le schéma en 1.10 avec un champ pour chacune des cinq familles de la fiche E4/5.1.30, sans écriture
par options recopiées, et laisse le nom et la forme de chaque champ à la task tant que ce qu'il porte ne change pas.
Trois formes demandaient un choix : où vit l'alternative de destinataires quand le destinataire est la CIBLE du verbe
(« Change the target of that attack to this Leader or to … », `OP16-080`) ; comment nommer la carte d'un combat sous
une fenêtre entre crochets qui n'écrit aucun événement (« your opponent's attacking Leader or Character »,
`OP04-069`) ; comment lire « you each » dans la condition d'arrêt de deux acteurs (`OP05-058`).

## Décision

1. **`ZoneRef.any`** : les branches (des `ZoneRef`) d'une alternative de zones ; le parent n'a ni zone, ni
   propriétaire, ni position, ni ordre — le nom de `Selector.any` et de `FilterAny.any`, une alternative.
2. **`Selector.oneOf`** et non un champ de l'instruction : l'alternative de groupes, chacun avec sa quantité et ses
   filtres, vit sur le sélecteur, pour un destinataire (`recipient`) comme pour la cible d'un verbe dont la cible est
   une destination (`change_attack_target`). Une cible n'est lue ainsi que derrière la préposition de destination
   imprimée deux fois (« to … or to … ») : « Select your Leader or 1 of your … Characters » reste l'`Alternative` de la
   1.5.
3. **`Selector.battle`** : `{card, event, source}`, `card` un identifiant de `values.json` de `kind` `battle`
   (`attacking_card` 7.1.1.1, `battled_card` 7.1.5.2), `event` l'identifiant de l'événement de la fenêtre dont la
   carte est l'objet, `null` sous une fenêtre entre crochets. Le renvoi de l'ADR 0352 est `event` ; `refersTo` reste
   l'anaphore d'un sélecteur.
4. **`Instruction.eachActor`** : un drapeau, `actor` portant les deux catégories de joueur ; « you each » est le sujet
   `self_player` de la condition d'arrêt, de quantité `each`.
5. **`Selector.givenTo`** : la carte à laquelle les DON!! du groupe sont données, un sélecteur.

## Conséquences

- Le vocabulaire `BattleId` est égal à `values.json` (`kind` `battle`), tenu par `CardAstSchemaTest`.
- Le validateur tient que l'événement repris par `battle.event` est écrit avant le groupe (`earlier_referent`).
- Le moteur accepte la 1.10 (`KNOWN_VERSIONS`) et ne lit aucun de ces champs : chaque effet qui en porte un est sauté
  avec un manque nommé par le mécanisme existant.

## Corps

Les cinq champs de la 1.10 sont `ZoneRef.any`, `Selector.oneOf`, `Selector.battle` (`card`, `event`),
`Instruction.eachActor` et `Selector.givenTo` ; une cible n'est une alternative de groupes que derrière une destination
imprimée deux fois.

## Origine

La fiche E4/5.1.31, en écrivant les cinq familles de l'ADR 0352 le 2026-11-23.
