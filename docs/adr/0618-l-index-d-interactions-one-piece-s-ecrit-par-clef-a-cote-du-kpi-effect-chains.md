# ADR 0618 — L'index d'interactions One Piece s'écrit par clef, à côté du KPI `effect_chains`

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 11 du relevé de la one-piece E8/0.1 : le KPI `effect_chains` relie déjà une carte à une autre par six relations (recherche, jeu depuis la main, la Défausse ou le deck, reprise depuis la Défausse, condition « sur le terrain »), alors que le graphe passe toujours par une clef. Fable a proposé : A, un index par clef écrit à côté, `effect_chains` restant un KPI, les deux lectures tenues d'accord par un test ; B, le graphe part des paires de `effect_chains` et n'écrit que les familles qui lui manquent.

## Décision

Raulnet, le 2026-12-06 : « A — un index par clef, écrit à côté ».

## Conséquences

- L'index d'interactions de One Piece est un index par clef, écrit à côté du KPI `effect_chains`, qui reste un KPI et ne change pas.
- Lecture de Fable, marquée comme telle : un test tient d'accord les deux lectures sur les six relations que `effect_chains` couvre — une paire du KPI se retrouve en fournisseur et demandeur d'une même clef.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
