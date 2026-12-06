# ADR 0600 — Une carte qui se nourrit elle-même est dans le graphe d'interaction, nourrie par la règle

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`

## Contexte

[Question 6 du relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#q6). Neuf cartes demandent ce qu'elles font elles-mêmes : « When this Unit steals a Gig » (quatre cartes), « When this Unit uses {Blocker} » (deux), la défausse lue par la même capacité (trois). Fable a proposé : A, hors du graphe, comme Riftbound ; B, dans le graphe, nourries par la règle (une Unit qui attaque vole, 9.20.1.2 ; un `{Blocker}` s'active, 11.28.2), ce qui suit l'[ADR 0597](0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md).

## Décision

Raulnet, le 2026-12-06 : « B — dans le graphe, nourrie par la règle ».

## Conséquences

- Une carte qui demande ce qu'elle fait elle-même et que le règlement nourrit est un nœud du graphe, relié au nœud « règle » de sa clef.
- Lecture de Fable, marquée comme telle, proposée avec la question et non contredite : les trois cartes qui lisent leur propre défausse dans la même capacité (*Caliber*, *Overwatch*, *Shattered Memories*) restent hors de cette arête, aucune règle ni autre carte ne les nourrissant.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
