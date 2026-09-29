# ADR 0099 — Schéma 1.68 — la branche réflexe d'un item de la Chain

**Date** : 2026-09-29
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°2 de la task-162 tranché d'avance en **A** (« *schéma : A, un item de Chain gagne une origine `reflexive_of: {itemId, branche}` (ADR) ; l'ordre de la 388.2 pour N items* »)
**Task** : `docs/tasks/task-162-mystic-reversal-twisted-fate-et-divine-judgment.md`

## Contexte

```
387.     Reflexive Triggers are a type of Triggered Ability that create one or more Chain Items when
         their condition is met.
387.1.b. "Do one of the following" can instead be "Do X of the following" or "Do the following". The
         effect will specify which of the related Reflexive Triggers will go on the chain when the
         condition is met.
388.1.   A new ability is created and added to the chain as a Pending Item.
388.2.   If a Reflexive Trigger creates more than one Pending Item it creates them all in order, but
         does not go beyond the first step of adding them to the Chain.
401.2.   If there is currently a game effect being resolved, continue resolving the game effect instead
         of continuing the following steps.
```

`Twisted Fate, Gambler` (ogn-200-298) — « *When I attack, reveal the top rune of your rune deck, then
recycle it. Do one of the following based on its domain: [Fury] — Deal 2 to an enemy unit here and 1 to
all other enemy units here. [Mind] — Draw 1. [Order] — Stun an enemy unit.* » La branche n'est pas un
mode résolu dans la même instruction : c'est un NOUVEL item de la Chain, Pending, dont les cibles se
choisissent à sa finalisation (402.2) et auquel l'adversaire peut répondre (338.1). Aucun payload 1.67
ne sait dire qu'un item de capacité n'exécute qu'UNE branche de la capacité qui l'a créé.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.67 à 1.68**. Un item de la Chain gagne la clef
**`reflexiveBranch`** (un rang, ABSENTE sur tout autre item) : l'item créé porte la MÊME source, le
même rang et la même section de capacité que celui qui l'a créé — c'est son origine —, et ce rang dit
laquelle des branches de la capacité il exécute (`ChainItem` `#la-branche-reflexe`,
`EffectAddress::$reflexiveBranch`). Une recompilation retrouve la branche
(`RiftboundEffectCompiler::reflexiveBranchAt()`), rien de l'effet n'est stocké.

**Le `{itemId, branche}` du cadrage se lit ainsi** : ce moteur n'a pas d'identifiant d'item de la
Chain, et l'item d'origine a fini de résoudre quand la branche est finalisée — ce qui l'identifie
encore est son adresse (source, section, rang de capacité), que l'item créé recopie champ par champ.
Le seul champ nouveau est donc la branche.

**La pose** : le pas `ReflexiveTriggerInstruction` révèle le dessus du Rune Deck (424), le recycle
(416.1.b), lit son domaine imprimé (`PrintedCharacteristics::domainsOf()`) et pose la branche
au-dessus de l'item qui résout. La 401.2 fait finir cette résolution d'abord : le compilateur exige
que ce pas soit le DERNIER de sa capacité (`reflexive:not_last`), et `ChainProcess::resolve()` retire
l'item qui a résolu PAR SON IDENTITÉ (`#la-branche-au-dessus`). La branche est ensuite finalisée par le
chemin de toute capacité déclenchée (`pendingAbility()`, 402.2 puis 337.1). L'ordre de la 388.2 pour N
items n'a pas d'occupant : « *Do one of the following* » n'en crée qu'un.

**Alternatives écartées** :

- *exécuter la branche en ligne, comme un mode* : jouerait sans fenêtre de réponse ce que la règle ouvre
  (le refus de la task-155) ;
- *passer par la file des déclenchements (`PendingTriggers`)* : la 383.3.d ordonne des capacités parties
  ENSEMBLE ; une branche réflexe est posée par une résolution, pas par un fait ;
- *stocker les pas de la branche* : recompilables, donc redondants.

## Ce qu'un payload 1.67 signifie

**« *Aucun item n'est une branche réflexe.* »** La lecture est **EXACTE** : le compilateur refusait
`reveal.target:zone:rune_deck`, donc aucun Reflexive Trigger n'a jamais posé d'item. La relecture
**LÈVE** sur une valeur qui n'est pas un rang (`ChainItem::fromArray()`).

## Conséquences

- `Twisted Fate, Gambler` entre ; c'est le seul « *Do one of the following* » du corpus, et aucun
  texte n'écrit « *Do this* » (relevé de la task-162) ;
- « *all OTHER enemy units here* » se lit contre l'unité désignée juste avant et non contre la source
  (`OtherThanTheDesignatedShape`, 355.9.b) ;
- une carte ou une capacité activée qui porterait un Reflexive Trigger est refusée par son nom
  (`reflexive:not_triggered`), de même qu'un Reflexive Trigger derrière un coût de base
  (`reflexive:base_cost`) — aucun texte du corpus.
