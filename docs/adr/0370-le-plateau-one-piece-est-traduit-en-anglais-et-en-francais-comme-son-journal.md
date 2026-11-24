# ADR 0370 — Le plateau One Piece est traduit en anglais et en français, comme son journal

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« on pourrait en rajouter une : la traduction du board EN, FR, en plus du
journal ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.2.1-le-plateau-en-deux-langues.md`

## Contexte

L'ADR 0371 donne au journal léger ses gabarits en deux langues, par le composant de traduction de Symfony, dans un pool
propre au jeu. Le plateau livré par la fiche E6/4.2 écrit ses étiquettes en anglais, en dur, dans le gabarit Twig et
dans les modules JS, alors que l'épreuve du design est en français (écart 6 de cette fiche).

## Décision

Les textes du plateau One Piece — étiquettes des zones, phases, barre d'outils, panneau, demandes, boutons — existent en
**anglais et en français**, par le composant de traduction de Symfony, dans un pool propre au jeu, à côté de celui du
journal (`src/Plugin/OnePieceCardGame/Resources/translations/`, domaine `onepiece_board`).

## Conséquences

- Aucun texte du plateau ne reste écrit en dur dans un gabarit ou un module JS : le gabarit traduit, et sert au JS le
  catalogue de la langue rendue.
- L'anglais reste la langue affichée (ADR 0371, « on commence en anglais ») ; le sélecteur de langue est une task à
  part. Le fichier français est tenu à clefs égales par un test.
- Ce que le jeu imprime sur ses cartes (un nom de carte, un mot-clef entre crochets) n'est pas traduit par ce pool.
- Un autre jeu a son propre pool : rien ne se partage (ADR 0064).

## Corps

Les textes du plateau One Piece sont traduits en anglais et en français, dans un pool propre au jeu, comme son journal.

## Origine

Demande de Raulnet du 2026-11-24, en conversation, à la validation des fiches E5/4.6, E5/4.7 et E6/4.3.
