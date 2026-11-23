# ADR 0334 — Les effets permanents One Piece sortent du total de la défense par effet

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui aux quatre, relance l'agent de l'analyse* », en réponse aux quatre recommandations de Fable) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md`

## Contexte

Le KPI `effect_defense` (fiche E3/2.9) compte dans son total `copies` les effets permanents à côté des réactions
jouées pendant le tour adverse. Sur le deck Koala, 19 des 25 exemplaires sont des effets permanents.

## Décision

Les effets permanents **sortent du total** de la défense par effet ; ils restent dans le détail (`by_timing`).

## Conséquences

- Le total ne compte que ce qui se joue ou se déclenche en défense : Contre, attaque adverse, blocage, tour adverse,
  Déclenchement.
- Le total de Koala passe de 25 à 6 exemplaires.
