# ADR 0609 — Le graphe d'interaction One Piece est servi par une route du plugin

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 2 du relevé de la one-piece E8/0.1 : par où passe la donnée du graphe. Fable a proposé : A, par le contrat du Core `DeckChainsInterface` et la route commune `/api/decks/{id}/chains`, celle de Riftbound ; B, par une route du plugin, `GET /api/onepiece/decks/{id}/interactions`, comme Cyberpunk ([ADR 0596](0596-la-donnee-du-graphe-d-interaction-cyberpunk-passe-par-une-route-du-plugin.md)).

## Décision

Raulnet, le 2026-12-06 : « B — par une route du plugin ».

## Conséquences

- Le graphe d'interaction d'un deck One Piece est servi par une route du plugin One Piece.
- One Piece n'implémente pas `DeckChainsInterface` pour ce graphe ; le Core ne bouge pas.
- Lecture de Fable, marquée comme telle : la route est `GET /api/onepiece/decks/{id}/interactions`, à côté de celles du constructeur One Piece.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
