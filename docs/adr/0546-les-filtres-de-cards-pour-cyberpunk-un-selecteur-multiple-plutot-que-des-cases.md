# ADR 0546 — Les filtres de `/cards` pour Cyberpunk : enrichis par le corpus et l'AST, un sélecteur multiple plutôt que des cases à cocher

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/5.1-cards-filtre-le-corpus-cyberpunk.md`

## Contexte

Raulnet, le 2026-12-04 : « maintenant qu'on à l'AST, on va pouvoir enrichir les filtres de la page /cards pour le jeux Cyberpunk, actuellement on à que les filtre de bases ». Le plugin n'a pas de catalogue propre : `/cards` ne lui offre que le filtre commun (nom, Set, type). Fable a proposé une liste mesurée sur les 154 cartes — du corpus : couleur, type, coût, puissance, RAM, classification (39 étiquettes), rareté, vendable, langue, numéro de collection, impression par défaut ou toutes ; de l'AST : mot-clef (9), genre de capacité, ce que fait la carte (36 verbes) — et trois questions : la liste, une carte une fois par défaut, les verbes tels quels ou en familles.

## Décision

Raulnet, le 2026-12-04 : « Ok, tu peux lancer un agent pour c'st filtres, pour les filtres multiple je poréfère un selector multiple plutôt que checkbox ».

## Conséquences

- La task est lancée sur la liste proposée, avec ses défauts : une carte une fois par défaut (son impression par défaut), les 36 verbes tels quels.
- Un filtre à plusieurs valeurs est un sélecteur multiple, pas une série de cases à cocher.
- Regrouper les verbes en familles reste une décision à prendre plus tard.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
