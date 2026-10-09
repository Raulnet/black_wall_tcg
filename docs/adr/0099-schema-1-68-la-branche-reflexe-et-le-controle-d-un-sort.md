# ADR 0099 — Schéma 1.68 — la branche réflexe, le contrôle d'un sort et ses nouveaux choix

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-29
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 et n°2 de la task-162 tranchés d'avance en **A** (n°1 : « *l'item porte `controllerSeat` (schéma + ADR) et un arrêt `new_choices` qui rejoue la finalisation des choix listés en 752.1 sur l'offre courante* » ; n°2 : « *un item de Chain gagne une origine `reflexive_of: {itemId, branche}` (ADR) ; l'ordre de la 388.2 pour N items* »)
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

`Mystic Reversal` (ogn-080-298) — « *[Reaction] Gain control of a spell. You may make new choices
for it.* » :

```
191.2.   For Spells, they are the Spell's Controller.   191.2.a. That player chooses targets.
751.     Some Game Effects will instruct a player to make new choices for a finalized item on the chain.
752.1.   The relevant choices that can be remade … are locations to be played to, modes, destinations,
         and targets.
753.     … a player can choose any subset of the possible choices to remake …
754.     If, as a result of new choices, the spell or ability targets a Game Object it previously did
         not target, any Targeting Effects of that Game Object will trigger …
755.     Any costs "to play" … incurred as a result of new choices … are ignored.
```

Le contrôleur d'un item de la Chain était `readonly` : rien ne le changeait, et une résolution de
sort lisait ce contrôleur à la fois comme « celui qui choisit » (191.2) et « celui qui l'a joué »
(419.4.a, le `card_played` crié à la résolution). Un sort volé sépare les deux.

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

**Le contrôle d'un sort (⚖️ n°1)** — le même numéro de version, montée dans la même branche :
`ChainItem::$controllerIndex` cesse d'être `readonly` et n'a qu'un écrivain,
`ChainItem::transferControl()` (`#le-controleur-change`) ; le payload gagne la clef **`playedBy`** —
le siège qui a JOUÉ le sort, retenu au premier transfert, ABSENTE tant que le contrôle n'a pas changé
(`playedByIndex()`, lu par le cri `card_played` de la résolution). Le `controllerSeat` du cadrage EST
le `controllerIndex` qui existait déjà ; ce que le schéma devait apprendre à porter est l'autre moitié,
qui l'a joué.

**L'arrêt `new_choices`** (`SuspensionStage::NewChoices`, une valeur nouvelle de `stage` dans une
résolution suspendue) : les clefs `target:*` de l'item sont défaites (`ChainItem::forgetTargets()`,
la seule exception à la 355.15, que la 751 ouvre), gardées sur l'item qui résout
(`new_choices:{rang}` → l'item, `new_choices:{rang}:former` → ses cibles d'origine), puis reposées
par la QUESTION DE CIBLE DE LA FINALISATION (`RiftboundTargetChoice` `#nouveaux-choix`, l'attente
`target`), sans coût (755) et avec « garder » à chaque rang (753) ; un rang sans autre candidate est
gardé sans question (753.2) ; une cible nouvelle crie `chosen` (754). « *You may* » ne pose pas de
oui/non : ne rien refaire est le sous-ensemble vide de la 753.

**Écart nommé** : les MODES ne se refont pas (752.1 les liste) — le mode choisi est gardé et seules
ses cibles se refont. Les Locations ne concernent que les permanents, et les destinations d'un sort
se choisissent à sa résolution (449.1), donc par son contrôleur du moment.

**Alternatives écartées** :

- *B du ⚖️ n°1 — le contrôle sans les nouveaux choix* : refusée par le ⚖️, la carte ferait moins que
  son texte ;
- *rouvrir le sort en Pending pour rejouer sa finalisation entière* : elle referait payer (contre la
  755) et offrirait au nouveau contrôleur la reprise de la 444.2.a sur un sort qu'il n'a pas joué ;
- *exécuter la branche en ligne, comme un mode* : jouerait sans fenêtre de réponse ce que la règle ouvre
  (le refus de la task-155) ;
- *passer par la file des déclenchements (`PendingTriggers`)* : la 383.3.d ordonne des capacités parties
  ENSEMBLE ; une branche réflexe est posée par une résolution, pas par un fait ;
- *stocker les pas de la branche* : recompilables, donc redondants.

## Ce qu'un payload 1.67 signifie

**« *Aucun item n'est une branche réflexe ; aucun sort n'a changé de contrôleur ; aucune résolution
n'attend de nouveaux choix.* »** Les trois lectures sont **EXACTES** : le compilateur refusait
`reveal.target:zone:rune_deck` et `gain_control:on_chain`. La relecture **LÈVE** sur une
`reflexiveBranch` qui n'est pas un rang, un `playedBy` qui n'est pas un siège (`ChainItem::fromArray()`)
et une `stage` inconnue (`SuspensionStage::from()`).

## Conséquences

- `Twisted Fate, Gambler` entre ; c'est le seul « *Do one of the following* » du corpus, et aucun
  texte n'écrit « *Do this* » (relevé de la task-162) ;
- « *all OTHER enemy units here* » se lit contre l'unité désignée juste avant et non contre la source
  (`OtherThanTheDesignatedShape`, 355.9.b) ;
- `Mystic Reversal` entre ; `Rebuttal` (ven-152-166, « *gain control of it and you may make new
  choices for it* ») garde son refus d'amont, `choose:unrecorded_restriction` ;
- un siège CPU répond aux nouveaux choix par sa politique de cible : « garder » est en QUEUE de
  l'offre, comme le « done » de la 355.13 ;
- une carte ou une capacité activée qui porterait un Reflexive Trigger est refusée par son nom
  (`reflexive:not_triggered`), de même qu'un Reflexive Trigger derrière un coût de base
  (`reflexive:base_cost`) — aucun texte du corpus.
