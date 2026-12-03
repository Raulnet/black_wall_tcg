# ADR 0520 — Cyberpunk : `defeat` et `discard` envoient au trash, `defeat` depuis le board, `discard` depuis la main

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md`

## Contexte

18 cartes disent « Defeat… » dans leur effet et 15 disent « discard » (cyberpunk E2/0.1, question 3 ; Q3 de la liste des actions du plateau). Le règlement ne dit où va une Unit vaincue que dans le chapitre du combat (9.19.1.1, « When a Unit is defeated, its owner moves it to their trash ») et ne définit pas « discard ».

## Décision

Raulnet, le 2026-12-03 : « Defeat et discard dans la trash. Mais defeat veux dire une unité sur le board, discard depuis la main ».

## Conséquences

- Une Unit vaincue par un effet va au trash, comme au combat ; `defeat` vise une unité en jeu.
- `discard` envoie des cartes de la main au trash.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
