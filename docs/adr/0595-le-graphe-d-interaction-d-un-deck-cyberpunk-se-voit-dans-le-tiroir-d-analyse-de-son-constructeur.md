# ADR 0595 — Le graphe d'interaction d'un deck Cyberpunk se voit dans le tiroir d'analyse de son constructeur

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`

## Contexte

[Question 1 du relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#q1). Riftbound montre son graphe dans un onglet de la page commune `/decks/{id}/analyse`, qui ne lit que Riftbound. Fable a proposé : A, sur cette page commune, ce qui touche l'écran de Riftbound ; B, dans un onglet du tiroir d'analyse du constructeur Cyberpunk, par un module de graphe propre au plugin.

## Décision

Raulnet, le 2026-12-06 : « B — dans un onglet du tiroir d'analyse du constructeur ».

## Conséquences

- Le graphe d'interaction d'un deck Cyberpunk est un onglet du tiroir d'analyse de son constructeur ; l'écran commun et Riftbound ne changent pas ([ADR 0586](0586-l-analyse-cyberpunk-se-montre-dans-le-tiroir-de-son-constructeur-seul.md)).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
