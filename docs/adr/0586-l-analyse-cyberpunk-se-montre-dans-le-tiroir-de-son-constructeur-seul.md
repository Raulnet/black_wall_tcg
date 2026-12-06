# ADR 0586 — L'analyse Cyberpunk se montre dans le tiroir de son constructeur seul

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md`

## Contexte

[Question 5 du relevé](../tasks/cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md#q5). La fiche d'un deck et la page d'analyse ne lisent que l'analyse de Riftbound. Fable a proposé : A, le tiroir du constructeur seul, par un contrôleur et un tiroir propres au plugin, sans changement au Core ; B, aussi la fiche et la page d'analyse, par un contrat optionnel de vue au Core derrière lequel Riftbound passerait.

## Décision

Raulnet, le 2026-12-06 : « A — le tiroir du constructeur seul ».

## Conséquences

- L'analyse d'un deck Cyberpunk se lit dans le tiroir de son constructeur ; le Core ne bouge pas, et la fiche `/decks/{id}` ne montre pas d'analyse pour ce jeu.
- Lecture de Fable, marquée comme telle : un contrat de vue d'analyse au Core, pour la fiche et la page d'analyse de tous les jeux, reste une étape à part, non ouverte.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
