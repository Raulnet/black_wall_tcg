# ADR 0032 — Schéma Boardgame 1.19 — `lastObservedMight`, une MÉMOIRE et non une caractéristique

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par la règle 709
**Task** : `docs/tasks/task-25-became-mighty.md`

## Contexte

La 709 ne décrit pas un seuil mais un CHANGEMENT, et un moteur qui dérive la Might à chaque lecture n'a rien à comparer s'il ne retient rien.

## Décision

Le Cleanup RETIENT la Might qu'il a constatée, sur l'instance.

## Conséquences

- Ce n'est PAS une statistique résolue par couches — c'est une mémoire, écrite et lue par un seul appelant, et un test balaie `Game/Layers/` pour vérifier qu'aucun fichier ne la nomme.
- Elle tombe à `null` en changeant de zone (124.1) : hors du Board une Might vaut l'imprimée (711).
- Un payload 1.18 se lit `null` partout, et une relecture est donc une PREMIÈRE observation, que la 709 rend silencieuse.

## Corps

La **1.19** (task-25, 2026-08-25) a ajouté `lastObservedMight` sur chaque `CardInstance` — la
**Might qu'un Cleanup a CONSTATÉE** sur cet objet (709, voir `CardInstance::$lastObservedMight`).
Elle est arrivée avec le premier détecteur de **transition** de ce moteur : la 709 ne décrit pas un
seuil mais un changement (« *at the moment its Might **changes** from being less than 5* »), et un
moteur qui DÉRIVE la Might à chaque lecture n'a par construction rien à comparer s'il ne retient
rien.

**Elle est stockée pour la raison de la 1.16, appliquée à une question qui n'est même pas une
caractéristique.** Les quatre entrées du calcul sont sur le plateau et la Might courante s'en
recalcule à chaque fois ; mais *ce qu'elle valait au Cleanup précédent* n'est écrit nulle part, donc
une partie reprise crierait au prochain Cleanup pour une unité qui n'a pas bougé, ou se tairait sur
celle qui vient de franchir 5. C'est un fait du passé, exactement comme le `scoredThisTurn` de la
1.13.

**Ce n'est PAS une statistique résolue par couches**, et c'est ce qui l'autorise sur l'instance
malgré §7.3 : c'est une **mémoire**, écrite et lue par un seul appelant (`Cleanup::observeMight()`).
Le résolveur ne la lit jamais — un test balaie `Game/Layers/` et vérifie qu'aucun fichier ne la
nomme, la même forme de garde que la 321 sur `EffectExecutor` : deux sources pour la même valeur,
dont une périmée d'un Cleanup, divergeraient en silence puisqu'elles coïncident la plupart du temps.

**Elle tombe à `null` en changeant de zone** (124.1), avec les dégâts et le compteur de Buff, sous
la condition déjà écrite dans `CardInstance::moveTo()` — une carte qui franchit la ligne Board /
Non-Board est un nouvel objet, et hors du Board une Might vaut l'imprimée (711).

Un payload 1.18 se lit `null` partout, et c'est la lecture **EXACTE** plutôt qu'un défaut : aucun
Cleanup n'avait jamais rien constaté, puisque rien ne constatait. Une relecture est donc une
**première observation**, que la 709 rend silencieuse — une unité déjà à 6 n'a pas *changé*.

## Origine

`.agent/database.md` (lignes 960–987), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
