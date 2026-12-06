# ADR 0596 — La donnée du graphe d'interaction Cyberpunk passe par une route du plugin

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md`

## Contexte

[Question 2 du relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#q2), après l'[ADR 0595](0595-le-graphe-d-interaction-d-un-deck-cyberpunk-se-voit-dans-le-tiroir-d-analyse-de-son-constructeur.md). Fable a proposé : A, le contrat du Core `DeckChainsInterface` et la route générique `/api/decks/{id}/chains` ; B, une route du plugin `/api/cyberpunk/decks/{id}/interactions`.

## Décision

Raulnet, le 2026-12-06 : « B — par une route du plugin Cyberpunk ».

## Conséquences

- Le graphe d'interaction d'un deck Cyberpunk est servi par une route du plugin ; Cyberpunk n'implémente pas `DeckChainsInterface`, et le Core ne change pas.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
