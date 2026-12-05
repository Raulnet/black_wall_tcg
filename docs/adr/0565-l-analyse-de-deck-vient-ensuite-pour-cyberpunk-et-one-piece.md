# ADR 0565 — L'analyse de deck vient ensuite, pour Cyberpunk et pour One Piece

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E4-construction-de-deck/README.md`

## Contexte

L'étape E4 de Cyberpunk livre le constructeur de deck ([ADR 0564](0564-le-constructeur-de-deck-a-une-base-commune-au-core-et-des-vues-assets-controleurs-et-services-dedies-par-jeu.md)). Le constructeur de Riftbound montre l'analyse du deck dans un tiroir. One Piece a son analyse de deck (ses KPI, sa ligne de base, sa page d'analyse) mais son constructeur ne la montre pas ; Cyberpunk n'a aucune analyse de deck.

## Décision

Raulnet, le 2026-12-05 : « Il faudra aussi rajouter l'analyse pour Cyberpunk et Onepiece ensuite ».

## Conséquences

- L'analyse s'ajoute après le constructeur de deck de Cyberpunk, pour les deux jeux.
- Lecture de Fable, marquée comme telle : pour One Piece, l'analyse existe et il s'agit de la montrer dans son constructeur ; pour Cyberpunk, il faut d'abord une étape d'analyse de deck (son modèle de jeu, ses KPI, son `DeckAnalyseInterface`), puis la montrer dans son constructeur. À confirmer par Raulnet avant de cadrer.
- Rien n'est cadré par cette décision ; l'étape E4 de Cyberpunk se ferme sans analyse.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.
