# ADR 0068 — Schéma CardAst 2.162 — `ZoneRefNode.allLocations` : « *at battlefields* » n'est pas « *at a battlefield* » (355.10.b, 141.1.a.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-14
**Statut** : acceptée
**Décideur** : tranché par la mesure (task-119, écart au ⚖️ n°2 — options A confirmées d'avance par Raulnet le 2026-09-14)
**Task** : `docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md`

## Contexte

L'artefact écrivait le MÊME nœud de zone pour « *deal 1 to all units at battlefieldS* » (tous les lieux) et « *deal 3 to all enemy units at A battlefield* » (un lieu à choisir, 449.1), alors que la grammaire lisait déjà les deux formes dans deux branches distinctes.

## Décision

`ZoneRefNode` gagne `allLocations: true`, émis sur la seule forme plurielle ; le schéma CardAst monte de 2.161 à 2.162.

## Conséquences

- Quatre artefacts changent (les quatre pluriels du corpus), les soixante-trois singuliers ne bougent pas d'un octet.
- Le moteur borne un `each` aux Locations Battlefield sur `allLocations`, et pose la question de la 449.1 (l'arrêt `Location`, un énumérateur de plus : tous les Battlefields du Board) sur la forme singulière.
- Le schéma de PLATEAU ne bouge pas : `ActiveEffect::$amount` porte déjà l'entier snapshotté d'un Double, et la Location retenue n'est stockée nulle part — la réponse fait le geste.
- Cet ADR est écrit APRÈS le merge, par le superviseur : l'agent a monté le schéma sans l'ADR que la doctrine exige pour toute montée (`.agent/database.md`, la table des versions ; `docs/adr/0062` pour un schéma CardAst). C'est nommé ici plutôt que tu.

## Corps

Extrait du dossier de la task-119, section « Écarts au cadrage », mot pour mot :

> **Un schéma CardAst monte — 2.161 → 2.162.** Le cadrage tenait le ⚖️ n°2 pour une affaire de
> moteur ; elle ne l'était pas. Le docblock `#each-sans-zone` le disait déjà mot pour mot (« *ce
> qui le débloque est la grammaire, pas le moteur* ») : l'artefact écrivait le **même** nœud de
> zone pour « *at battlefields* » et « *at a battlefield* ». La grammaire, elle, lisait déjà les
> deux dans deux branches distinctes — la plurielle lexe en OBJECT, la singulière en ZONE —, donc
> ce qui manquait était d'**écrire** la différence : `ZoneRefNode.allLocations`, émis sur la seule
> forme plurielle. **4 artefacts changent**, les 63 autres pas d'un octet. Le schéma de PLATEAU,
> lui, ne bouge pas : `ActiveEffect::$amount` porte déjà l'entier snapshotté et la Location retenue
> n'est stockée nulle part.

## Origine

`docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md` § « Écarts au cadrage », commit
`bd6fd823` (T1) ; ADR rédigé au merge (`88803f43` sur `main`).
