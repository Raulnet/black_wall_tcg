# ADR 0477 — L'étape du combat franchie est servie par un genre de mouvement nouveau, `battle_step` (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.2.2-l-etape-du-combat-franchie-le-mouvement-battle-step.md`

## Contexte

Un combat passe par cinq étapes (Attaque, Blocage, Contre, Dégât, Fin). Quand il passe de l'Attaque au Blocage ou au Contre, ou du Blocage au Contre, le rang imposé ne change que l'étape, et parfois ouvre ou clôt un effet : 1 491 rangs `partial` sur les soixante-dix parties du protocole, la première famille que l'ADR 0476 ouvre. Le serveur sert un mouvement `phase` pour la phase du tour, rien pour l'étape d'un combat.

## Décision

La question posée à Raulnet le 2026-11-30 : A, un genre nouveau `battle_step` qui porte l'étape atteinte ; B, réutiliser `phase` avec l'étape du combat comme valeur ; C, une liste vide. Réponse : « A ».

## Conséquences

- `StepMoveKind` gagne `battle_step`, qui porte l'étape atteinte. `phase` reste la phase du tour, rien d'autre.
- L'effet qui s'ouvre ou se clôt dans le même rang est servi par le mouvement `effect` existant.
- L'écran lève aujourd'hui sur un genre de mouvement qu'il ne connaît pas : le genre s'ajoute à son vocabulaire dans la même livraison ou juste derrière, par une task E6, avant qu'une partie réelle le rencontre.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
