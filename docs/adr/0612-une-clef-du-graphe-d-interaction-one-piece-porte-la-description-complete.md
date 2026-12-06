# ADR 0612 — Une clef du graphe d'interaction One Piece porte la description complète

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 5 du relevé de la one-piece E8/0.1 : « {Straw Hat Crew} type Character card with a cost of 2 or less » et « {Elbaph} type card » peuvent faire chacune une clef courte par filtre principal, ou une clef qui garde toute la description (type, catégorie, borne). Fable a proposé : A, une clef par filtre principal — moins de clefs, mais les fournisseurs d'une clef mêlent plusieurs descriptions ; B, une clef par description complète, ce que lit le KPI `effect_chains` — chaque arête exacte, un graphe plus gros et des libellés plus longs.

## Décision

Raulnet, le 2026-12-06 : « B — une clef par description complète ».

## Conséquences

- Une clef du graphe d'interaction One Piece porte la description complète de ce qui est demandé : deux descriptions différentes font deux clefs.
- Les fournisseurs d'une clef sont les cartes qui remplissent toute la description.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
