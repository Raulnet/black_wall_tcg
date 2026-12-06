# ADR 0615 — Les demandes sur l'adversaire forment une famille à part dans le graphe d'interaction One Piece

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 8 du relevé de la one-piece E8/0.1 : 576 cartes du corpus lisent une carte ou une Vie de l'adversaire, et le deck du joueur peut en nourrir une partie — 160 cartes reposent un Personnage adverse et 60 lisent « your opponent's rested Characters » ; 28 retirent une Vie adverse et 28 la lisent. Fable a proposé : A, une famille « contre l'adversaire », avec les cartes du deck qui agissent sur lui comme fournisseurs ; B, hors du graphe, nommées dans les limites. Cyberpunk a une telle famille ([ADR 0601](0601-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction.md)).

## Décision

Raulnet, le 2026-12-06 : « A — une famille « contre l'adversaire » ».

## Conséquences

- Le graphe d'interaction One Piece porte une famille « contre l'adversaire » : les demandes qui portent sur l'adversaire, nourries par les cartes du deck qui agissent sur lui.
- Lecture de Fable, marquée comme telle : la famille se distingue à l'écran des clefs que la liste nourrit pour elle-même ; une demande adverse qu'aucune carte du deck ni aucune règle ne nourrit reste nommée dans les limites.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
