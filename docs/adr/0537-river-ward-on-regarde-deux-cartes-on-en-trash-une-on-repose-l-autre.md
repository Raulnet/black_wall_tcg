# ADR 0537 — Cyberpunk : « search the top 2 … and trash 1 », on regarde deux cartes, on en met une au trash, on repose l'autre

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

Après l'[ADR 0536](0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md), il restait à dire comment se lit 039 River Ward — Detective on the Hunt, « search the top 2 cards of your deck and trash 1 » : le « trash 1 » est-il l'option qui suit le Search (le joueur choisit laquelle des deux cartes regardées part au trash), ou un geste séparé (la carte du dessus part au trash sans choix) ?

## Décision

Raulnet, le 2026-12-04 : « Oui, Ca veux dire Regarde les 2 premiere carte de ton tu en trash une et tu repose celle que tu veux garder ».

## Conséquences

- Un `trash N` qui suit un `search` dans la même phrase porte sur les cartes regardées : le joueur en choisit N pour le trash, les autres retournent sur le dessus du deck.
- La ligne de River Ward se compile ; la question q1 de la E2/2.1 est close.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
