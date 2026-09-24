# ADR 0085 — La révision du règlement servie est sur `game`, pas sur `game_rules`

**Date** : 2026-08-26
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-46, option A)
**Task** : `docs/tasks/task-46-ingestion-d-un-nouveau-reglement.md`

## Contexte

La base ne disait pas quelle révision du règlement elle servait.

## Décision

`game.rules_version` porte la date que le document déclare, recopiée telle quelle, une fois par jeu, écrite par la seule locale de référence.

## Conséquences

- La poser par règle la recopierait 2 332 fois et laisserait un import interrompu porter deux révisions.
- Une traduction rapporte sa révision sans l'établir.
- `null` est une réponse : pas de règlement importé, ou aucune révision déclarée.

## Corps

**Et depuis la task-46 (2026-08-26), `game.rules_version` dit QUELLE RÉVISION la base sert** — la
date que le document déclare (`Last Updated`), recopiée telle quelle et jamais convertie en date,
les trois règlements chargés l'écrivant dans trois formats. Elle est sur `game` et non sur
`game_rules` (⚖️ n°1, option A) parce que c'est **une** information par jeu : la poser par règle
la recopierait 2 332 fois et laisserait un import interrompu porter deux révisions à la fois.
Écrite par la locale de **référence** et par elle seule — une traduction rapporte sa révision sans
l'établir, sans quoi le français de Riftbound (`30/03/2026`) répondrait pour une hiérarchie de
numéros anglaise. `null` est une réponse : ce jeu n'a pas importé son règlement, ou son document
n'en déclare aucune (le règlement de tournoi est ce cas).

## Origine

`.agent/database.md` (lignes 72–80), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.
