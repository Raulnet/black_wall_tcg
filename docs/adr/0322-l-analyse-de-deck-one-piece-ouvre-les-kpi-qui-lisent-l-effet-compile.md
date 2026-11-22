# ADR 0322 — L'analyse de deck One Piece ouvre les KPI qui lisent l'effet compilé

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, propose la liste des mesures, on faire tourner 2 agens sur ces 2 task différente* », puis « *On peut mettre un agens qui enchaine les task pour le Moteur, et un Deuxième agent pour les task d'analyse ?* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md`

## Contexte

L'[ADR 0204](0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md) a ouvert l'analyse de deck avant
le compilateur : ses KPI ne lisent aucun texte d'effet, et « tout KPI qui lit un effet compilé » était hors périmètre.
Le compilateur lit aujourd'hui en entier 2 596 cartes sur les 2 703 qui ont un texte, et l'index des effets par famille
existe (`onepiece:index:build`). Fable a proposé dix mesures nourries par l'AST et recommandé un premier lot.

## Décision

L'analyse de deck One Piece ouvre un palier de KPI **qui lisent l'effet compilé**, mené par un agent à part pendant
qu'un autre enchaîne les tasks du moteur.

## Conséquences

- Premier lot, sur la recommandation de Fable que Raulnet n'a pas amendée : pioche et recherche, retrait, accélération
  en DON!!, conditions de Leader, couverture du deck par le moteur.
- Second lot, à cadrer ensuite : les cibles de recherche, la protection et la défense par effet, les Déclenchements
  utiles, les enchaînements entre cartes, la dépendance à la Défausse et à la Vie.
- Une carte que le compilateur ne lit pas en entier est comptée à part et nommée, jamais devinée.
- Les deux agents travaillent sur des fichiers disjoints ; Fable relit et merge entre deux tasks de chacun.
