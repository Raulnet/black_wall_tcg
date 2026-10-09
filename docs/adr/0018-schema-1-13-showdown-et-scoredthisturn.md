# ADR 0018 — Schéma Boardgame 1.13 — `showdown` et `scoredThisTurn`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : tranché par les règles 466.5.a, 466.7.a et 470
**Task** : `docs/tasks/task-06-move-combat-showdown.md`

## Contexte

Le Showdown en cours et les Battlefields déjà scorés ce tour sont deux faits qu'aucune lecture du plateau ne retrouve.

## Décision

Les deux sont STOCKÉS — le Showdown avec son Step et ses désignations, le scoring clefé par Battlefield et non par joueur.

## Conséquences

- Le Showdown ne se redérive pas : la 466.5.a efface Contested au Step 3 alors que la 466.7.a ne retire les désignations qu'à la fin, et c'est dans cet intervalle que la 466.3 dit qui a gagné.
- Sans ces champs, une partie reprise au milieu d'un Combat rejouerait ses trois Steps, ou marquerait un second point sur le même Battlefield.
- Un payload 1.12 se lit « aucun Showdown, rien de scoré », ce qui est exact.

## Corps

La **1.13** (même task, tranche 2) a ajouté l'autre moitié :

- **`showdown`** — le Showdown ou le Combat en cours, avec son Step (463) et ses désignations
  Attacker/Defender. Il ne se **redérive pas** : la 466.5.a efface Contested au Step 3 alors que la
  466.7.a ne retire les désignations qu'à la toute fin, et c'est précisément dans cet intervalle que
  la 466.3 s'en sert pour dire qui a gagné ;
- **`scoredThisTurn`** — les Battlefields déjà scorés **ce tour** (470), clefés par Battlefield et
  non par joueur, ce que la règle écrit. C'est un fait du passé qu'aucune lecture du plateau ne
  retrouve, et il se vide au passage de tour.

Sans ces deux champs, une partie reprise au milieu d'un Combat repartirait en Neutral State et
rejouerait ses trois Steps — ou marquerait un second point sur le même Battlefield. Un payload 1.12
se lit « aucun Showdown, rien de scoré », ce qui est là encore exact : rien ne pouvait en ouvrir un,
et le Scoring Step était le seul marqueur de points et ne passait qu'une fois par tour.

## Origine

`.agent/database.md` (lignes 578–591), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
