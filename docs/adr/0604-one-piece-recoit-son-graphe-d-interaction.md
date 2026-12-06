# ADR 0604 — One Piece reçoit son graphe d'interaction

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/README.md`

## Contexte

L'étape E5 de Cyberpunk vient de fermer avec son analyse de deck et son graphe d'interaction ([ADR 0594](0594-cyberpunk-recoit-la-vue-avec-l-arbre-d-interaction-comme-riftbound.md)). Raulnet a demandé : « OnePiece à aussi sont analyse avec sont Graph ? ». Fable a répondu que One Piece a son analyse dans le tiroir de son constructeur (one-piece E2/5.4) et pas de graphe : il n'implémente ni `DeckChainsInterface` ni une route propre.

## Décision

Raulnet, le 2026-12-06 : « Ok, lance le graphe d'interaction pour One Piece ».

## Conséquences

- One Piece reçoit un graphe d'interaction de deck.
- Lecture de Fable, marquée comme telle : le travail s'ouvre en une étape à part du chantier, E8, à la suite de E7 (décrite et non ouverte), sans renuméroter ; il commence par un relevé (task 0.1) de ce que le texte compilé de One Piece donne pour dire qu'une carte en nourrit une autre, et ses fiches de code s'écrivent après les réponses de Raulnet à ce relevé. Où le graphe se montre, par quelle route il se sert et ce qui compte comme interaction ne sont pas tranchés par cette phrase.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
