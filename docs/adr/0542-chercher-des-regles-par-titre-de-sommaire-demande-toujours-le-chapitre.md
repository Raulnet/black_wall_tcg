# ADR 0542 — Chercher des règles par titre de sommaire demande toujours le chapitre

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E0-reglement/3.2-chercher-par-titre-de-sommaire-demande-le-chapitre.md`

## Contexte

Depuis l'[ADR 0531](0531-game-rules-porte-le-titre-de-sommaire-d-une-regle.md), chaque règle porte en base son titre de sommaire. Dans le règlement Cyberpunk, le titre `GENERAL` ouvre deux chapitres (04 et 05) : `GameRuleRepository::findUnderHeading()` rend aujourd'hui les deux groupes à la suite, 97 lignes (question 1 de la cyberpunk E0/3.1). La fonction n'a pas encore d'appelant. Fable a proposé deux lectures : A, laisser ainsi ; B, la recherche par titre demande toujours le chapitre. Fable a recommandé B.

## Décision

Raulnet, le 2026-12-04 : « B ».

## Conséquences

- Une recherche de règles par titre de sommaire nomme toujours le jeu, le chapitre et le titre ; un titre seul ne se cherche plus.
- Un titre de sommaire s'identifie partout par le couple chapitre + titre, comme le font déjà les renvois ([ADR 0535](0535-un-renvoi-vers-un-sous-titre-sans-numero-mene-au-titre-de-sommaire.md)) et les ancres de l'écran.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
