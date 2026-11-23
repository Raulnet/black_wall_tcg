# ADR 0333 — Une description de carte One Piece lit le coût modifié par l'effet permanent de la carte elle-même

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui aux quatre, relance l'agent de l'analyse* », en réponse aux quatre recommandations de Fable) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md`

## Contexte

L'[ADR 0329](0329-une-description-de-carte-one-piece-se-decide-sur-les-caracteristiques-imprimees.md) décide
l'appartenance d'une carte à une description sur ses caractéristiques imprimées. Dans le deck Koala, neuf conditions
demandent « a Character with a cost of 12 or more » ; aucune carte n'imprime 12, mais `EB05-047`, `OP17-089` et
`OP17-119` portent un effet permanent « +12 cost ». Ces neuf conditions ne trouvaient aucune carte.

## Décision

Une description lit le coût de la carte **modifié par l'effet permanent que la carte porte elle-même**. Cet ADR amende
l'ADR 0329 sur ce point.

## Conséquences

- Les trois cartes répondent aux neuf conditions du deck Koala.
- Seul un permanent de la carte sur elle-même compte, sans condition ou sous une condition que le deck remplit
  toujours ; un bonus venu d'une autre carte ou d'un effet résolu n'est pas lu.
- Lecture de Fable : la même règle vaut pour la puissance.
