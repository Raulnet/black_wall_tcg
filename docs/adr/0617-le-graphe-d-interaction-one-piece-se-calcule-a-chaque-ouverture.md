# ADR 0617 — Le graphe d'interaction One Piece se calcule à chaque ouverture

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 10 du relevé de la one-piece E8/0.1 : les KPI de One Piece sont calculés puis stockés, et le tiroir relit l'analyse stockée sans rien calculer. Fable a proposé : A, le graphe calculé à chaque ouverture depuis les CardAst sur disque — il suit la liste courante, se dit « non mesuré » sans artefacts, coût non mesuré ; B, stocké avec l'analyse comme un KPI de plus — aucun calcul à l'ouverture, périmé après une modification, présent dans la ligne de base.

## Décision

Raulnet, le 2026-12-06 : « A — calculé à chaque ouverture ».

## Conséquences

- Le graphe d'interaction d'un deck One Piece se calcule à chaque ouverture, depuis la liste courante ; il n'est pas stocké dans `deck_analyse.payloads` et n'entre pas dans la ligne de base.
- Lecture de Fable, marquée comme telle : sans les CardAst sur disque, la route répond « non mesuré » plutôt qu'un graphe vide ; le coût du calcul se mesure à la livraison du service.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
