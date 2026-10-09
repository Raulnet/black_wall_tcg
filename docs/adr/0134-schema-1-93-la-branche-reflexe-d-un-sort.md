# ADR 0134 — Schéma 1.93 — la branche réflexe d'un sort

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-09
**Statut** : acceptée
**Décideur** : la task-207 (plan 31, regroupement n°2 de la 201), sans ⚖️ — le cadrage n'attendait aucun schéma et
disait « *si l'un s'impose, il monte avec l'ADR 0134 et se nomme* » : celui-ci s'impose, il est nommé ici.
**Task** : `docs/tasks/task-207-mel-et-wild-claw-les-populations-sous-empowered-et-le-reflexive-d-un-sort.md`

## Contexte

```
387.     Reflexive Triggers are a type of Triggered Ability that create one or more Chain Items when their
         condition is met.
387.1.   Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one of the following:".
387.2.   … If no condition is present in the ability then the Reflexive Trigger will always be added to the Chain.
388.1.   A new ability is created and added to the chain as a Pending Item.
```

`Wild Claw` (ven-089-166) — « *Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among
them and play it, reducing its Energy cost by [5]. Recycle the rest. Then you may do this: Empower it.* » — pose un
Reflexive Trigger depuis un SORT. Jusqu'à la task-206, ce moteur n'en posait que depuis une capacité d'une carte du
Board : l'item créé porte la source et le RANG de capacité de son origine (`ChainItem` `#la-branche-reflexe`, schéma
1.68), et la relecture **levait** sur une branche sans rang. Un sort n'a pas de rang de capacité : son effet est
celui de la carte. Et la carte du sort part au Trash à la fin de sa résolution (`LeaveChain`), avant que l'item
créé ne résolve.

## Décision

**Schéma d'état 1.93**, une chose qu'un payload peut désormais PORTER : **un item `reflexiveBranch` sans
`sourceAbilityIndex`** — la branche d'un Reflexive Trigger posé par un SORT (`ChainItem` `#la-branche-dun-sort`).

- l'item est une CAPACITÉ (`kind: ability`, 388.1) dont l'instance est la carte du sort ; son adresse
  (`EffectAddress` sans rang, `reflexiveBranch` posé) se recompile depuis l'effet de la carte
  (`RiftboundEffectCompiler` `#un-reflexe-pose-par-un-sort`), retrouvée au Trash ;
- son « *it* » — l'objet qu'un rang antérieur du sort a désigné, la carte jouée depuis le lot — est porté par la clef
  existante `eventInstanceId` (l'objet du fait, 383.4.a), figé quand l'item est posé
  (`ReflexiveTriggerInstruction` `#lobjet-du-pas-precedent`) ;
- seul un Reflexive Trigger SANS condition (387.2) est lu sur un sort ; un sort qui en poserait un sous un sélecteur
  (domaine, type, tags, Burn) garde `reflexive:not_triggered`, sans occupant.

Un payload 1.92 se lit « ***seule une capacité à un rang posait une branche réflexe*** », lecture EXACTE : la
relecture levait sur la forme nouvelle, et le compilateur refusait `Wild Claw` (`empower:determiner:self`). La
relecture **LÈVE** toujours sur une branche portée par un item qui n'est pas une capacité, ou par une capacité
synthétisée d'un mot-clef.

## Conséquences

- `Wild Claw` entre ; aucune autre carte du corpus ne pose de Reflexive Trigger depuis un sort (diff de couverture
  carte par carte : trois impressions bougent, `Mel` ×2 et `Wild Claw`).
- La branche est posée AU-DESSUS du sort qui résout (401.2) ; derrière une question (« *you may* »), la réponse
  exécute le rang et la reprise finit la résolution — l'item qui résout est alors le plus récent FINALISÉ
  (`Boardgame` `#litem-qui-resout`), la branche Pending en tête partageant l'instance de son origine.
- Aucune ligne de JS : la branche est un item de capacité comme celles de la 1.68.
