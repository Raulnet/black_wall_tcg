# ADR 0598 — Une caractéristique imprimée compte comme fournisseur dans le graphe d'interaction Cyberpunk

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`

## Contexte

[Question 4 du relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#q4). « When you play a Blue Unit », « friendly ARASAKA Units », « friendly equipped Unit » sont nourris par la couleur, le tag ou le type d'une autre carte, pas par son texte. Fable a proposé : A, ces caractéristiques entrent au graphe, les clefs très peuplées repliées en un nœud qui se déplie au clic ; B, le texte seul.

## Décision

Raulnet, le 2026-12-06 : « A — oui, les synergies de tag, couleur et type ».

## Conséquences

- La couleur, les tags et le type imprimés d'une carte nourrissent les demandes qui les citent ; ces clefs entrent au graphe.
- Lecture de Fable, marquée comme telle : une clef très peuplée s'affiche repliée, avec le nombre de cartes qui la nourrissent, et se déplie au clic ; le seuil du repli se cadre avec la task de la vue.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
