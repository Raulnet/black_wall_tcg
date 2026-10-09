# ADR 0043 — Schéma Boardgame 1.32 — `alternateCost`, POUR QUOI une carte a été jouée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-04
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-65, confirmé par Raulnet le 2026-09-04
**Task** : `docs/tasks/task-65-flow-et-le-trash-comme-origine.md`

## Contexte

La 419.1.a ouvre par défaut **deux** zones d'origine — la main et la Chosen Champion Zone. La
task-65 en ouvre une troisième, le Trash, et **trois familles de cartes** l'empruntent : les sorts à
`[Flow]` (829, 15 cartes du corpus), les cartes qu'un EFFET rejoue (« *play me from your trash* »,
16 nœuds) et une permission globale (`Endless Riches`).

**Une seule des trois bannit** (829.1.b.1).

## Décision

`ChainItem` gagne un champ à lui, `alternateCost: ?AlternatePlayCost` (vocabulaire fermé, une seule
valeur aujourd'hui : `flow`), et le schéma monte en **1.32**.

## Conséquences

- **`origin: trash` ne suffit pas.** Décider du bannissement en lisant l'origine enverrait au
  Bannissement les 16 rejeux d'effet et la permission globale, que rien n'y envoie — un état faux et
  silencieux, sur une carte qui devait revenir au Trash.
- **`ChainItem::$origin` gagne `trash` sans faire monter la version à lui seul** : c'est un `?ZoneId`
  depuis la 1.14, donc une valeur de plus dans un champ existant. La version monte pour la **clef**.
- **Un payload 1.31 se lit « aucune carte n'a été jouée pour un coût alternatif »**, ce qui est la
  lecture EXACTE : le compilateur refusait `[Flow]` par la **sorte** de sa capacité
  (`unsupported_ability: alternate_play_cost`), donc aucune carte ne pouvait quitter le Trash pour
  la Chain.
- **La relecture LÈVE sur une valeur inconnue** (`AlternatePlayCost::from()`), la stance de
  `TriggeredKeyword::from()`, d'`AbilitySection::from()` et de `SuspensionStage::from()`.

## Corps

```
829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
829.1.b.1. This is a delayed replacement effect. If the spell would leave the Chain after becoming
           a Finalized Chain Item, and that departure is not instructed by its own execution, it is
           banished instead.
829.1.c.1. This is an alternative cost, replacing the base cost of the card, paid during
           finalization of playing the card.
```

**C'est un FAIT et pas une décision**, la stance de `ChainItem::$origin` `#origin` : personne ne
choisit « pour son Flow » à côté de choisir « depuis le Trash » — l'offre ne porte le geste QUE sous
cette forme (829.1.b, « *for its flow cost* »), donc le constater à la pose est exact. Le jour où une
carte porterait deux Flow (829.1.c.3, **aucun occupant mesuré**), le rang retenu s'ajouterait dans
`choices` à côté, sans que ce champ bouge.

**Un enum et pas un booléen.** La 356.1 (« *for [Cost]* ») et la 356.5 (« *ignoring any and all
costs* ») sont deux autres coûts alternatifs sans producteur ; un `playedForItsFlow: true` les aurait
obligées à un second champ disant la même chose sous un autre nom. Le corollaire est le refus de
relecture : lire l'un d'eux comme un Flow ferait **bannir** une carte que la règle renvoie au Trash.

**Une REPRISE n'écrit rien de tout ça, et c'est ce qui rend le remplacement exact.** La 444.2.a défait
un acte de jeu sur un item **Pending** (358.5), donc la carte n'a jamais quitté la Chain « *after
becoming a Finalized Chain Item* » : elle repart par `PlayCard::originZone()`, qui la rend au Trash
d'où elle venait. Le bannissement vit au seul site où un sort **résolu** quitte la Chain
(`PlayCard::leavesChain()` `#la-sortie`), donc « au lieu du Trash » est une branche et non un second
chemin à tenir d'accord.

**La seconde réserve de la 829.1.b.1 est vraie par VACUITÉ, et c'est mesuré** : « *not instructed by
its own execution* » n'a **aucun occupant** — aucun des 15 sorts à `[Flow]` ne se déplace lui-même
(aucun ne porte de `play`, de `return` ni de `place_in_zone` visant `self`). Le jour où un Set la
peuplera, c'est l'exécution qui devra dire qu'elle a bougé la carte, pas ce site.
