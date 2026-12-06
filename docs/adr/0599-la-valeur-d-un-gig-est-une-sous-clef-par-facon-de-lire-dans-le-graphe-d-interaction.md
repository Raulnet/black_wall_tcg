# ADR 0599 — La valeur d'un Gig est une sous-clef par façon de lire dans le graphe d'interaction

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`

## Contexte

[Question 5 du relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#q5). 44 cartes lisent la valeur d'un Gig, de huit façons ; 18 la modifient, et n'importe quel modifieur peut servir n'importe quelle lecture. Fable a proposé : A, une seule clef « valeur de Gig » ; B, une sous-clef par façon de lire, les cartes qui modifient regroupées en un nœud replié qui se déplie au clic.

## Décision

Raulnet, le 2026-12-06 : « B — une sous-clef par façon de lire ».

## Conséquences

- Le graphe porte une sous-clef par façon de lire la valeur d'un Gig ; chaque carte qui modifie un Gig nourrit chacune de ces sous-clefs.
- Lecture de Fable, marquée comme telle : les cartes qui modifient un Gig s'affichent regroupées en un nœud replié, relié à chaque sous-clef, qui se déplie au clic ; les lectures que le découpage ne range pas (*Caliber*, *The Heist* dans le relevé) reçoivent leur sous-clef à la task du vocabulaire.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
