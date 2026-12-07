# ADR 0654 — La matrice des interactions défile à l'horizontale, noms et en-têtes collés

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`

## Contexte

Question 7 du relevé de la cyberpunk E7/0.1 : la plus grande liste compte 19 cartes et 14 clefs (Rare Totem's YYR) ; un nom de clef fait jusqu'à 25 caractères ; la fenêtre prend tout l'écran, 820 px au plus étroit. Fable a proposé : A, défilement horizontal, la colonne des noms et la ligne des en-têtes restent collées ; B, tout tient sans défilement, les en-têtes de colonne écrits en oblique.

## Décision

Raulnet, le 2026-12-08 : « A — défilement horizontal ».

## Conséquences

- Les en-têtes de colonne de la matrice s'écrivent à l'horizontale ; sur un écran étroit, la matrice défile à l'horizontale.
- La colonne des noms de carte et la ligne des en-têtes restent collées pendant le défilement.
- Lecture de Fable, marquée comme telle : la tenue des en-têtes collés dans une fenêtre qui défile elle-même n'est pas vérifiée (relevé) ; elle se prouve dans un navigateur à la task du gabarit.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
