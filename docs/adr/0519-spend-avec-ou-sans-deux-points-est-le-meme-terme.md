# ADR 0519 — Cyberpunk : `{Spend}` avec ou sans deux-points est le même terme

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md`

## Contexte

Le texte servi par la source porte un deux-points après `{Spend}` sur deux cartes (002 Dexter DeShawn — Off the Grid, 110 Wakako Okada — Peace and Harmony) et aucun sur les quinze autres qui l'impriment (074 Padre — Man of the Cross…), alors que les cartes imprimées montrent toutes l'icône Spend suivie d'un deux-points (cyberpunk E2/0.1, question 2 ; Q2 de la liste des actions du plateau). Le règlement (10.19) dit que ce qui précède le deux-points d'un effet activé est son coût d'activation.

## Décision

Raulnet, le 2026-12-03 : « Ok, j'ai comprit les 2 point sont dans le SVG de l'icon spent, çà affiche un default pour "DEXTER DESHAWN 002" qui se retourve avec 2 foix 2 point le SVg et le text. Donc {Spend} === {Spend}: ».

## Conséquences

- Le compilateur lit `{Spend}` et `{Spend}:` comme un seul terme.
- La fiche détail affiche deux fois le deux-points sur les cartes dont le texte de la source le porte (le SVG de l'icône et le texte) : un défaut d'affichage à corriger.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
