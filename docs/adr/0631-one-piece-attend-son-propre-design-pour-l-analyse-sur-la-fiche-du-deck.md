# ADR 0631 — One Piece attend son propre design pour l'analyse sur la fiche du deck

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`

## Contexte

Question 3 du relevé de la cyberpunk E6/0.1. Les réponses de Raulnet d'avant le design (un bouton qui ouvre le panneau, une colonne sans chiffre — [ADR 0624](0624-sur-la-fiche-d-un-deck-l-analyse-s-ouvre-dans-le-meme-panneau-que-dans-le-constructeur.md), [ADR 0625](0625-la-colonne-de-la-fiche-d-un-deck-dit-seulement-que-l-analyse-existe-et-ou-la-lire.md)) valaient pour Cyberpunk et One Piece ; le design ne parle que de Cyberpunk, qui le suit ([ADR 0629](0629-sur-la-fiche-d-un-deck-cyberpunk-l-analyse-s-affiche-dans-la-page-comme-le-design.md), [ADR 0630](0630-la-colonne-de-la-fiche-d-un-deck-cyberpunk-montre-des-chiffres-comme-le-design.md)). Fable a proposé : A, Cyberpunk seul change, One Piece garde le bouton et le panneau sur sa fiche ; B, One Piece prendra la même forme plus tard et attend son propre design.

## Décision

Raulnet, le 2026-12-06 : « B — One Piece attend son propre design ».

## Conséquences

- Rien ne change aujourd'hui pour la fiche d'un deck One Piece : elle ne reçoit ni le panneau ouvert par un bouton ni une colonne d'analyse ; son analyse et son graphe restent dans son constructeur.
- Les [ADR 0624](0624-sur-la-fiche-d-un-deck-l-analyse-s-ouvre-dans-le-meme-panneau-que-dans-le-constructeur.md) à [0627](0627-depuis-la-fiche-l-analyse-se-relance-par-la-meme-regle-que-dans-le-constructeur.md) ne s'appliquent pas à One Piece tant que son design n'existe pas.
- Lecture de Fable, marquée comme telle : le mécanisme par lequel un jeu montre son analyse sur la fiche se pense dès maintenant pour deux jeux ; les tasks de la fiche One Piece proposées par le relevé de l'ecrans E2/0.1 ne se cadrent pas.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
