# ADR 0328 — Le KPI Vie One Piece lit le [Déclenchement] sur la face anglaise de la carte

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui aux quatre, relance l'agent de l'analyse* », en réponse aux quatre recommandations de Fable) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md`

## Contexte

`OP07-076`, dans le deck Kaido, porte un `[Trigger]` sur sa face anglaise et aucun texte de Déclenchement sur son
impression française. Le KPI `life_triggers` lit l'impression française et compte la carte à 0, alors que le KPI
`effect_triggers` (fiche E3/2.9), qui lit l'artefact compilé de l'anglais, en lit 4 exemplaires.

## Décision

Le KPI Vie lit la présence d'un `[Déclenchement]` sur **la face anglaise** de la carte, la langue de référence des
cartes ([ADR 0206](0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)).

## Conséquences

- `life_triggers` change de valeur pour les decks qui portent une carte dans ce cas ; le changement est publié, carte
  par carte.
- Toute autre caractéristique qu'un KPI lit sur l'impression française et que la face anglaise contredit est listée
  par la task, sans être corrigée d'office.
