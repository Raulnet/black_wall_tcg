# ADR 0608 — Le graphe d'interaction d'un deck One Piece se voit dans son constructeur, à côté de son analyse

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 1 du relevé de la one-piece E8/0.1 : où se voit le graphe d'interaction d'un deck One Piece. Riftbound le montre dans un onglet de la page `/decks/{id}/analyse`, qui répond 404 à un deck One Piece ; l'analyse de One Piece se montre dans le tiroir de son constructeur, et Cyberpunk y a mis son graphe ([ADR 0595](0595-le-graphe-d-interaction-d-un-deck-cyberpunk-se-voit-dans-le-tiroir-d-analyse-de-son-constructeur.md)). Fable a proposé : A, sur la page commune `/decks/{id}/analyse` ; B, dans le constructeur One Piece, à côté de son analyse.

## Décision

Raulnet, le 2026-12-06 : « B — dans le constructeur One Piece, à côté de son analyse ».

## Conséquences

- Le graphe d'interaction d'un deck One Piece se voit dans son constructeur, à côté de son analyse.
- La page commune `/decks/{id}/analyse` et l'écran de Riftbound ne bougent pas.
- Lecture de Fable, marquée comme telle : le tiroir d'analyse du constructeur One Piece, qui n'a pas d'onglets, en reçoit ; le dessin est un module propre au plugin ([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
