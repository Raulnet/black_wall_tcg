# ADR 0584 — L'analyse Cyberpunk lit le CardAst complet, recompilé en mémoire

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md`

## Contexte

[Question 3 du relevé](../tasks/cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md#q3). Le compilateur produit des facettes courtes écrites en base par l'import (mots-clefs, genres, verbes) et le CardAst complet de chaque carte, dont les artefacts sont ignorés par git. Fable a proposé : A, les facettes en base seulement ; B, le CardAst complet, recompilé en mémoire au moment de l'analyse comme l'import le fait.

## Décision

Raulnet, le 2026-12-06 : « B — le CardAst complet, recompilé en mémoire ».

## Conséquences

- Les KPI qui lisent l'effet d'une carte lisent son CardAst complet (montants, seuils de Street Cred, coûts modifiés), compilé en mémoire au moment de l'analyse ; aucun artefact sur disque n'est requis.
- L'analyse dépend du compilateur : sa version d'algorithme bouge avec lui, et les analyses se rejouent.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
