# ADR 0624 — Sur la fiche d'un deck, l'analyse s'ouvre dans le même panneau que dans le constructeur

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/ecrans/E2-fiche-de-deck/0.1-ce-que-l-analyse-dans-la-vue-du-deck-demande.md`

## Contexte

Question 1 du relevé de l'ecrans E2/0.1 : sur la fiche d'un deck Cyberpunk ou One Piece, comment ouvre-t-on son analyse ([ADR 0622](0622-l-analyse-d-un-deck-se-trouve-aussi-dans-la-vue-du-deck.md)). Fable a proposé : A, le même panneau que dans le constructeur, ouvert par un bouton « Analysis » en haut de la fiche ; B, une page « Analyse » à part, ouverte par un lien en haut de la fiche.

## Décision

Raulnet, le 2026-12-06 : « A — le même panneau que dans le constructeur ».

## Conséquences

- Sur la fiche d'un deck Cyberpunk ou One Piece, un bouton « Analysis » ouvre le même panneau d'analyse que dans le constructeur.
- Lecture de Fable, marquée comme telle : c'est le chemin A du relevé — un contrat de vue optionnel au Core, le plugin fournissant son panneau et ses modules ; la page `/decks/{id}/analyse` n'est pas ouverte à ces jeux par cette décision.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
