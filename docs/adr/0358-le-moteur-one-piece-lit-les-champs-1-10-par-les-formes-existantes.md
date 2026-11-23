# ADR 0358 — Le moteur One Piece lit les champs 1.10 par les formes qu'il a déjà

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0358 → 0360), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.28-le-moteur-lit-le-schema-1-10.md`

## Contexte

La fiche E5/3.6.28 demande au moteur d'exécuter les cinq champs du schéma `CardAst` 1.10 (ADR 0352, 0353) que la
5.1.31 lit sans que le moteur s'en serve. Chacun demandait une forme : où le joueur choisit la branche d'une
destination, ce qu'est « une des branches » d'un destinataire, combien de temps le combat reste connu pour nommer sa
carte, comment deux joueurs font une même instruction. La FAQ tranche l'ordre (`qa_op05`), qui choisit la destination
(`qa_op04`), la sélection sur deux zones (`qa_st-13`) et l'effet d'une carte mise KO dans ce combat (`qa_st-08`) ; le
reste est une forme.

## Décision

1. **`ZoneRef.any` d'une origine** : une seule sélection sur les cartes de toutes les branches, la quantité imprimée une
   fois ; chaque carte quitte la zone où elle est. **D'une destination** : une demande `choice` au joueur de l'effet,
   une réponse `choose_option` par branche, posée une fois la carte désignée (rien de désigné, rien de demandé) ; `their`
   dans une branche qui suit une branche du propriétaire (`owners`) est ce propriétaire.
2. **`Selector.oneOf`** se lit comme les descriptions de `Selector.any` sous la quantité « exactement 1 » quand chaque
   branche désigne une carte (un Leader ou « cette carte » sans quantité, ou exactement 1) ; une branche de plusieurs
   cartes reste un manque nommé.
3. **`Selector.battle`** nomme la carte du combat en cours (`attacking_card` l'attaquant, `battled_card` l'autre carte
   du combat de la carte de l'effet). **Le combat reste dans l'état** (`Battle::$ending`) tant que les effets « à la fin
   d'un combat où … » ouverts par 7.1.5.2 se résolvent, puis la Fin du combat reprend à 7.1.5.3 ; la fenêtre ne
   s'ouvre que si la carte de l'effet est encore sur le terrain, l'autre carte étant un Personnage adverse qui tient
   les filtres là où il est.
4. **`Instruction.eachActor`** : l'instruction est faite deux fois, le joueur du tour d'abord, chacun sur ses propres
   cartes (« your » est le sien), le second par la forme `Actor` sans transposition des propriétaires ; « trash … from
   your hand until you have N cards in your hand » défausse les cartes au-delà de N.
5. **`Selector.givenTo`** : parmi les DON!! données du côté compté, celles dont le porteur est désigné par le sélecteur
   sur le terrain de ce côté.

## Conséquences

- L'état porte `battle.ending` (sérialisé seulement quand il est vrai) : un état sans lui se relit à l'identique.
- Une résolution garde le premier acteur et la fin de son passage comme décisions de l'instruction
  (`{id}.first{seat}`, `{id}.done`), et la branche de destination choisie (`{id}.to{n}`).
- Les effets qu'aucune de ces formes ne couvre restent sautés avec un manque nommé : un `oneOf` de plusieurs cartes, un
  événement de fin de combat d'une autre forme, un `until` d'une autre forme.

## Corps

Les cinq champs 1.10 se lisent par les formes existantes : une sélection sur les zones d'une origine alternative, la
branche d'une destination demandée après la désignation, un `oneOf` de cartes uniques lu comme `any` d'une carte, le
combat gardé pendant ses effets de fin, deux passages d'une même instruction le joueur du tour d'abord, les DON!!
comptées par leur porteur.

## Origine

Rédigé pour la fiche 3.6.28 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#schema-1-10`) et dans les docblocks de `Game/Resolve/ZoneAlternatives.php`, `Destinations.php`, `OneOf.php`,
`BattleCards.php`, `EndOfBattleEvents.php`, `EachActor.php`, `HandUntil.php`, `GivenDons.php`.
