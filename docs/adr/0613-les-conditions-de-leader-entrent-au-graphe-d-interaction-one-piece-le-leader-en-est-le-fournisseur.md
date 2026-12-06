# ADR 0613 — Les conditions de Leader entrent au graphe d'interaction One Piece, le Leader en est le fournisseur

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 6 du relevé de la one-piece E8/0.1 : 452 cartes du corpus demandent quelque chose de leur Leader, et le KPI `leader_conditions` dit déjà pour chacune si le Leader du deck remplit sa condition. Fable a proposé : A, oui, le Leader est le fournisseur d'une clef par condition remplie, et une condition jamais remplie est listée à part ; B, non, elles restent au seul KPI `leader_conditions`.

## Décision

Raulnet, le 2026-12-06 : « A — oui, le Leader est le fournisseur ».

## Conséquences

- Les conditions de Leader entrent au graphe d'interaction : le Leader est le fournisseur d'une clef par condition qu'il remplit.
- Lecture de Fable, marquée comme telle : une condition que le Leader du deck ne remplit pas est listée à part, comme l'option A le disait ; le graphe et le KPI `leader_conditions` rendent le même verdict pour une même carte.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
