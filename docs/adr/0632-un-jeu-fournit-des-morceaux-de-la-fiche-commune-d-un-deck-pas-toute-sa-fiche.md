# ADR 0632 — Un jeu fournit des morceaux de la fiche commune d'un deck, pas toute sa fiche

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`

## Contexte

Question 4 du relevé de la cyberpunk E6/0.1 : la fiche `/decks/{id}` est un écran commun à tous les jeux, et le design de l'analyse Cyberpunk y ajoute une barre de familles, l'analyse sous la liste et une colonne de synthèse. Fable a proposé : A, des morceaux — l'en-tête, la liste des cartes, la bascule et la checklist restent communs, le jeu ajoute ses sections ; B, toute sa fiche — une copie propre au jeu, qui ne suit plus la fiche commune.

## Décision

Raulnet, le 2026-12-06 : « A — des morceaux ».

## Conséquences

- La fiche d'un deck reste commune : son en-tête, sa liste de cartes, sa bascule de vue et sa checklist. Un jeu y fournit des morceaux — pour Cyberpunk, sa barre de familles, son analyse sous la liste et sa colonne de synthèse.
- Lecture de Fable, marquée comme telle : c'est le chemin A du relevé — un contrat de vue optionnel du Core, résolu par jeu comme les autres contrats optionnels, avec trois ou quatre emplacements dans la fiche commune ; le Core transporte ce que le plugin fournit sans le lire ; le contrat reçoit son ADR à la task qui l'écrit.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
