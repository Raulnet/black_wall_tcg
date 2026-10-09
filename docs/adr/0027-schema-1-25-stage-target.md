# ADR 0027 — Schéma Boardgame 1.25 — `stage` peut porter `target`, et les deux axes d'un arrêt

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-27
**Statut** : acceptée
**Décideur** : tranché par la règle 355.5.b
**Task** : `docs/tasks/task-40-emetteurs-de-combat.md`

## Contexte

La 355.5.b fait désigner la cible d'une capacité déclenchée avant qu'elle atteigne la Chain.

## Décision

Le vocabulaire d'un champ existant s'élargit — une valeur de plus est une montée de version comme une autre.

## Conséquences

- Une partie reprise sur une cible attendue aurait vu `resumeResolution()` repartir au rang suivant d'un effet QUI N'A JAMAIS COMMENCÉ.
- Le troisième moment n'est pas de la même nature que les deux autres, et le champ le dit par DEUX prédicats orthogonaux (`onAPendingItem()`, `asksForACardInHand()`) — c'est pourquoi un booléen n'aurait pas suffi.
- Un payload 1.24 se lit « tout arrêt est une résolution ou un coût de base », ce qui est exact.

## Corps

La **1.25** (task-40, tranche 3, 2026-08-27) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** de `suspended.stage`. La 355.5.b fait désigner la cible d'une capacité **déclenchée**
avant qu'elle atteigne la Chain, donc ce champ peut porter `"target"` là où un payload 1.24 ne
pouvait porter que `"resolution"` (419.3) ou `"base_cost"` (383.3.b).

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18 et de la 1.20 pour la troisième fois : ce n'est pas la lecture ancienne qui
décide, c'est **ce qu'un payload peut porter**. Un 1.24 se lit « *tout arrêt de ce plateau est une
résolution ou un coût de base* », ce qui est la lecture **EXACTE** et non un défaut — le compilateur
refusait toute capacité déclenchée qui cible sous `targeting_effect: triggered:*`, donc rien ne
pouvait ouvrir un arrêt de cette sorte.

**Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **trois** arrêts écrivent le
même objet — même item, même siège, même compte dû, un `stepIndex` entier dans les trois cas —, donc
*lequel est ouvert* n'est lisible nulle part ailleurs. Une partie reprise sur une cible attendue
aurait vu `PlayCard::resumeResolution()` repartir au rang `stepIndex + 1` d'un effet **qui n'a
jamais commencé**, sur un item encore Pending.

**Le troisième moment n'est PAS de la même nature que les deux autres, et le champ le dit par deux
prédicats** (`SuspensionStage` `#deux-axes`) : `onAPendingItem()` distingue ce qui attend **avant**
la Chain (`base_cost`, `target`) de ce qui attend **pendant** une résolution (`resolution`), et
`asksForACardInHand()` distingue ce dont les candidates sont une **main** (108.7, donc masquées —
`base_cost`, `resolution`) de ce dont elles sont des objets du **Board** (107.1.d, donc publiques —
`target`). Les deux axes sont **orthogonaux**, et c'est exactement pourquoi un booléen n'aurait pas
suffi : `RiftboundDiscardChoice` décrit une main et ne doit rien décrire ici.

**Elle n'ajoute AUCUN champ à `ChainItem`**, comme la 1.23 et la 1.24 et pour le même motif :
`awaitsController` dit qu'un joueur a des **étapes de jeu** à accomplir (404, une activation qu'il a
déclarée et qu'il peut reprendre par la 358.5) ; personne n'a « joué » un déclenchement, donc il n'y
a rien à défaire. Ce qui fait attendre le siège est la **suspension**, que
`RiftboundTurnEngine::awaitedSeat()` lit déjà en premier.

**Et la relecture LÈVE toujours sur une valeur inconnue** (`SuspensionStage::from()`), la stance
d'`AbilitySection::from()` et de `GrantableKeywords::from()` : un arrêt d'une quatrième sorte ne doit
pas se lire comme une résolution, sans quoi le moteur reprendrait une exécution que personne n'a
commencée.

## Origine

`.agent/database.md` (lignes 787–822), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
