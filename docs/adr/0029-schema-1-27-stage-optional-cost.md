# ADR 0029 — Schéma Boardgame 1.27 — `stage` peut porter `optional_cost`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-31
**Statut** : acceptée
**Décideur** : tranché par la règle 383.3.a
**Task** : `docs/tasks/task-52-les-you-may.md`

## Contexte

La 383.3.a fait décider au contrôleur s'il paie le coût optionnel d'une capacité déclenchée.

## Décision

Le vocabulaire de `suspended.stage` s'élargit une seconde fois — quatre arrêts écrivent le même objet.

## Conséquences

- Une partie reprise ici aurait vu `pendingAbility()` FINALISER GRATUITEMENT une capacité dont personne n'a dit s'il la payait.
- Les deux prédicats de la 1.25 le rangent sans une ligne neuve : il attend avant la Chain, et ses candidates ne sont pas une main.
- La relecture LÈVE toujours sur une valeur inconnue.

## Corps

La **1.27** (task-52, tranche 1, 2026-08-31) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** de `suspended.stage` une seconde fois. La 383.3.a fait décider au contrôleur s'il
paie le coût **optionnel** d'une capacité déclenchée, donc ce champ peut porter `"optional_cost"`
là où un payload 1.26 ne pouvait porter que `"resolution"` (419.3), `"base_cost"` (383.3.b) ou
`"target"` (355.5.b).

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18, de la 1.20 et de la 1.25 pour la quatrième fois : ce n'est pas la lecture
ancienne qui décide, c'est **ce qu'un payload peut porter**. Un 1.26 se lit « *tout arrêt de ce
plateau est une résolution, un coût de base ou une cible* », ce qui est la lecture **EXACTE** et
non un défaut — le compilateur refusait tout `cost_gated:optional` par son nom, donc rien ne
pouvait ouvrir un arrêt de cette sorte.

**Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **quatre** arrêts écrivent
le même objet — même item, même siège, même compte dû, un `stepIndex` entier dans les quatre cas —,
donc *lequel est ouvert* n'est lisible nulle part ailleurs. Une partie reprise sur un coût optionnel
aurait vu `RiftboundPlayCardAction::pendingAbility()` **finaliser gratuitement** une capacité dont
personne n'a dit s'il la payait, ce qui est exactement le silence que ce champ existe pour éviter.

**Les deux prédicats de la 1.25 le rangent sans une ligne neuve** (`SuspensionStage` `#deux-axes`) :
il attend **avant** la Chain (`onAPendingItem()` répond `true`, comme `base_cost` et `target`) et
ses candidates ne sont **pas** une main (`asksForACardInHand()` répond `false`, comme `target`) —
ce qu'il demande est un oui/non sur des ressources, donc il n'y a rien à masquer (166.3).

**Elle n'ajoute AUCUN champ à `ChainItem`**, comme les 1.23, 1.24 et 1.25 et pour le même motif :
`awaitsController` dit qu'un joueur a des **étapes de jeu** à accomplir (404) ; personne n'a « joué »
un déclenchement, donc il n'y a rien à défaire par la 358.5. Ce qui fait attendre le siège est la
**suspension**, que `RiftboundTurnEngine::awaitedSeat()` lit déjà en premier.

**Et la relecture LÈVE toujours sur une valeur inconnue** (`SuspensionStage::from()`) : un arrêt
d'une cinquième sorte ne doit pas se lire comme une résolution, sans quoi le moteur reprendrait une
exécution que personne n'a commencée.

## Origine

`.agent/database.md` (lignes 855–886), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
