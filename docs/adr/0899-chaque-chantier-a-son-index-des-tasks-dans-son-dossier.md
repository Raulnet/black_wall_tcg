# ADR 0899 — Chaque chantier a son index des tasks, dans son dossier

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-23) — rédigé par Fable
**Task** : aucune — outillage de la méthode (`tools/docs/tasks_index.py`, `.claude/DECOUPAGE.md`)

## Contexte

`docs/tasks/INDEX.md` est l'index généré de toutes les tasks, tous chantiers confondus (ADR 0160). Pour suivre un seul jeu, il faut y chercher son chantier parmi les autres.

## Décision

Chaque chantier reçoit son propre index généré, `docs/tasks/{chantier}/INDEX.md`, qui ne porte que ses étapes et ses tasks ; Cyberpunk est le premier demandé.

## Conséquences

- **L'index général reste** *(lecture de Fable)* : `docs/tasks/INDEX.md` continue de couvrir tous les chantiers ; l'index d'un chantier en est la vue restreinte.
- **Il est généré comme lui**, par `make tasks-index`, jamais édité à la main, et `make tasks-check` rougit quand l'un des deux ne correspond plus à ses sources.
- **Tous les chantiers en reçoivent un** *(lecture de Fable)*, pas seulement Cyberpunk : la règle est la même pour chacun.
- Amende `.claude/DECOUPAGE.md`, qui ne nomme qu'un index.

## Corps

Raulnet, 2026-12-23, en confirmant le cadrage d'E12 :

> « important pour le suivis de sTask Cyberpunk il me faudrait l'INDEX.md pour cyberpunk dans le repertoire docs/tasks/cyberpunk le fichier actuel contient tout les jeux »

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
