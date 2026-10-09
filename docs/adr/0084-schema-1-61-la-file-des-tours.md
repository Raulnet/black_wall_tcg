# ADR 0084 — Schéma 1.61 — la file des tours (735-738)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°4 de la task-150, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md`

## Contexte

```
735. Certain Game Effects will instruct a player to "take a turn after this." These effects create
     a temporary Additional Turn owned by that player that is inserted into the turn queue after
     the current turn.
736. Turn order is established when the game begins as a repeating set of players. This populates
     a looping queue of turns …
737. When an Additional Turn is inserted into this queue, it does not change the Turn Order of the
     game. The owner of the Additional Turn just has the next queued turn. After that turn is
     completed, it will be removed and the queue will proceed with its previously queued turns.
738. If multiple Additional Turns are queued, they are added to the queue in the order the Game
     Effects that generated them occurred. …
```

`Time Warp` (ogn-122-298) : « *Take a turn after this one. Banish this.* » — refusée sous
`unsupported_effect:take_additional_turn`, et jouée par trois listes du corpus, dont
`Orn Power Nexus 9 Seals`, une paire de mesure. `Boardgame::advanceToNextTurn()` écrivait
`turnPlayerIndex = 1 - turnPlayerIndex` : une alternance codée en dur, aucune file — la 736 en
décrit une, et le docblock de la 317.3 la nommait déjà (« *the next player with their Turn
queued* ») sans la porter.

## Décision

**⚖️ n°4 (option A).** `Boardgame` gagne **`turnQueue`**, la file des tours à venir quand un tour
supplémentaire l'a déformée, et `Boardgame::SCHEMA_VERSION` passe de **1.60 à 1.61**.

| Ce qui change | Où |
|---|---|
| la file est portée par le plateau, consommée EN TÊTE avant l'alternance | `Boardgame::advanceToNextTurn()`, `#la-file-des-tours` |
| un tour inséré passe en tête ; une file vide reçoit le tour inséré PUIS le tour régulier qu'il repousse | `Boardgame::insertAdditionalTurn()` |
| l'effet insère pour le siège qui accomplit (411.1) | `ExecutableEffect::TakeAdditionalTurn` (735), `EffectExecutor` |

**⚠️ ÉCART AU CADRAGE, NOMMÉ.** Le cadrage nommait le champ `additionalTurns[]` — « la liste des tours
INSÉRÉS ». Une liste des seuls tours insérés ne sait pas dire qui joue APRÈS eux : un `Time Warp` du
siège 1 joué pendant le tour du siège 0 (par `Promising Future`) donne `[1*]`, et l'alternance
repartirait du siège 1 vers le 0 alors que la 737 rend le tour au siège 1 (« *the queue will proceed
with its previously queued turns* »). La file porte donc aussi le tour RÉGULIER repoussé — `[1, 1]` —,
et s'appelle `turnQueue`, le mot de la 736.

**L'ordre de la 738 est celui de son second exemple** : l'insertion la plus récente passe DEVANT
(« *[> A > B* > D* > B > C > D >]* » — B*, inséré après D*, joue avant lui).

**La 485.7 ne se rejoue pas** : la rune du second joueur est lue par `hasChannelled()`, jamais par le
numéro du tour.

**L'option B — nommer la carte et ne rien écrire — est écartée** : trois listes la jouent.

## Ce qu'un payload 1.60 signifie

**« *Aucun tour n'a été inséré.* »** C'est la lecture **EXACTE** et non un défaut : le compilateur
refusait `take_additional_turn`, donc rien ne pouvait déformer la file. La clef est **TOUJOURS
présente** (`[]` compris) sur un payload 1.61, et la relecture **LÈVE** sur une entrée qui n'est pas
un siège de la partie.

## Conséquences

- `Time Warp` entre ;
- la file ne se dessine nulle part : aucun écran ne dit « tour supplémentaire », et c'est une remontée
  consignée (`src/Plugin/Riftbound/.agent/plateau.md#un-tour-supplementaire`) ;
- un `Time Warp` que `Promising Future` ferait jouer reste hors de portée : un SORT n'est pas joué en
  résolution (`play:spell`).

## Origine

Rédigé pour la task-150, ⚖️ n°4 (option A), confirmé d'avance par Raulnet le 2026-09-23.
