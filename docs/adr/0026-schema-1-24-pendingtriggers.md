# ADR 0026 — Schéma Boardgame 1.24 — `pendingTriggers`, l'instant entre « parti » et « sur la Chain »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-26
**Statut** : acceptée
**Décideur** : tranché par la règle 383.3.d
**Task** : `docs/tasks/task-40-emetteurs-de-combat.md`

## Contexte

La 383.3.d fait choisir l'ordre où PLACER les capacités sur la Chain, donc il existe un instant où une capacité est partie sans y être.

## Décision

Le plateau porte cette file, parce que rien ne la redérive — le fait qui les a fait partir vit dans une file d'événements que rien ne sérialise.

## Conséquences

- Une partie reprise pendant cette question perdrait ses déclenchements EN SILENCE : un tour qui continue avec une capacité de moins.
- Une entrée porte quatre champs et pas un identifiant de Chain Item — il n'y a pas encore d'item.
- L'ORDRE de la liste est la RÉPONSE elle-même : une relecture qui réordonnerait changerait ce que le siège a décidé sans perdre un champ.

## Corps

La **1.24** (task-40, tranche 2b, 2026-08-26) a ajouté `pendingTriggers` — **les capacités
déclenchées qui sont PARTIES et que personne n'a encore placées sur la Chain** (383.3.d, voir
`PendingTriggers` `#pourquoi-le-plateau`). Elle est arrivée avec le producteur de
`AwaitingKind::OrderTriggers`, la dernière des neuf attentes à en obtenir un.

**Elle est stockée parce que rien ne la redérive, et c'est le cas le plus net des quatre états
internes de ce payload.** La 383.3.d fait choisir au contrôleur « *the order to **place them on the
Chain*** » : il existe donc un instant où une capacité est **partie** sans y être — elle n'est pas
sur la Chain (325, c'est précisément ce qu'on ordonne), et le **fait** qui l'a fait partir vit dans
la file d'événements que `RiftboundTriggerDetector::detect()` vient de **vider** et que rien ne
sérialise (`Boardgame` `#transitoire`). Une partie reprise pendant cette question perdrait ses
déclenchements **en silence** — ni une erreur, ni une trace : un tour qui continue avec une capacité
de moins.

**Une entrée porte quatre champs et pas un identifiant de Chain Item** — `instanceId`, `seatIndex`,
`abilityIndex`, `section` (plus l'`event`, pour la vue) — parce qu'il n'y a **pas encore d'item** :
c'est ce que `place()` construira. `section` voyage avec `abilityIndex` pour la raison de la 1.22,
et la relecture **LÈVE** sur une valeur inconnue (`AbilitySection::from()`), la stance de
`SuspensionStage::from()` et de `GrantableKeywords::from()`.

**L'ORDRE de la liste est la réponse elle-même**, et c'est ce qui la distingue de tous les autres
champs de ce payload : `reordered()` ne fait qu'appliquer une **permutation**, donc une relecture qui
réordonnerait la liste changerait ce que le siège a décidé sans perdre un seul champ. C'est
`activeEffects` (1.16) et son timestamp de la 480 pour la seconde fois, sur une question différente.

**Elle n'ajoute AUCUN champ à `ChainItem`, et c'est une décision** : `awaitsController` (1.21) dit
qu'un joueur a des **étapes de jeu** à accomplir sur un item, ce qu'une capacité pas encore posée
n'a pas — et il n'y a rien à reprendre par la 358.5, personne n'ayant « joué » un déclenchement.
Ce qui fait attendre le siège est la **file**, que `RiftboundTurnEngine::awaitedSeat()` lit après la
suspension et **avant** la Chain.

Un payload 1.23 se lit **VIDE**, et c'est la lecture **EXACTE** plutôt qu'un défaut : `detect()`
détectait et plaçait dans le **même geste** jusqu'à cette tranche, donc aucun plateau ne pouvait
porter une capacité partie et non placée. Le champ est absent d'un payload plus ancien et se relit
`[]`, ce qui est ce que ce plateau disait.

## Origine

`.agent/database.md` (lignes 751–785), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
