# ADR 0017 — Schéma Boardgame 1.12 — `units` et `contestedBy` sur le Battlefield

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : tranché par les règles 141.1.a.1, 323.11 et 464.2.c.1
**Task** : `docs/tasks/task-06-move-combat-showdown.md`

## Contexte

La 141.1.a.1 fait d'un Battlefield l'une des deux Locations d'une unité sur le Board, et aucune zone ne la portait.

## Décision

Le Battlefield porte ses `units` et l'INDEX du siège qui conteste, là où la 1.11 n'avait qu'un booléen.

## Conséquences

- Le Standard Move, le Combat et cinq sous-étapes du Cleanup deviennent écrivables.
- `contestedBy` sert deux règles pour le prix d'une : la 323.11 (de qui l'absence fait tomber le statut) et la 464.2.c.1 (l'Attacker d'un Combat).
- Un payload 1.11 se lit « aucune unité, personne ne conteste » — ce que ce plateau DISAIT, pas une valeur par défaut.

## Corps

La **1.12** (task-06, 2026-08-15) a donné au Battlefield les deux choses que la règle lui prête
depuis toujours :

- **`units`** — les Units présentes *à* ce Battlefield. La 141.1.a.1 en fait l'une des deux
  Locations d'une unité sur le Board (l'autre étant sa Base) ; aucune zone ne la portait, ce qui
  bloquait le Standard Move, le Combat et cinq sous-étapes du Cleanup ;
- **`contestedBy`** — l'index du siège qui a appliqué Contested, là où la 1.11 n'avait qu'un
  booléen. Deux règles en ont besoin **du nom** et pas de l'état : la 323.11 (de qui l'absence
  fait tomber le statut) et la 464.2.c.1, qui en fait l'**Attacker** d'un Combat.

Un payload 1.11 se lit « aucune unité, personne ne conteste », et c'est **ce que ce plateau disait**
plutôt qu'une valeur par défaut : rien n'appliquait Contested avant cette tranche, et aucune zone ne
pouvait tenir une unité à un Battlefield.

## Origine

`.agent/database.md` (lignes 564–576), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
