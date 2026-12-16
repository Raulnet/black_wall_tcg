# ADR 0867 — La partie d'effets jouée en entier part du premier point nommé, pas de la mise en place

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md`

## Contexte

La fiche E9/5.41 demande un scénario `@long` qui joue la partie de test `cyberpunk-effects` « de la mise en place à
sa fin, par les gestes de l'écran ». Le scénario livré part du premier point nommé de la partie enregistrée,
`choose-one` (rang 17, tour 1), et joue 35 réponses jusqu'au dernier rang (tour 9). Les cinq réponses d'avant
(`go_first`, `keep_hand`, `roll_gig`, `sell_for_turn`, `call_legend`) ne sont pas jouées à l'écran : la partie
enregistrée n'a aucun point nommé avant le rang 17, et l'écran de création ne permet pas de reproduire la même partie.

## Décision

Le départ au rang 17 est accepté. Le scénario est fusionné tel quel ; la fiche et le README de l'étape disent que la
mise en place n'est pas jouée dans ce scénario.

## Conséquences

- La partie `cyberpunk-effects` n'est pas réenregistrée.
- La mise en place reste tenue par ses propres scénarios (`session-cyberpunk-setup.spec.js`), pas par celui-ci.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.41. La fiche demande un scénario qui joue la partie de test cyberpunk-effects « de la mise en place à sa
> fin, par les gestes de l'écran ». Le scénario livré (rapport de l'agent, que je rejoue en ce moment) part du premier
> point nommé de la partie enregistrée, choose-one, au rang 17 du tour 1, et joue 35 réponses jusqu'au dernier rang
> (tour 9). Les cinq réponses d'avant ne sont pas jouées à l'écran : go_first, keep_hand, roll_gig, sell_for_turn,
> call_legend. Raison donnée : la partie enregistrée n'a aucun point nommé avant le rang 17, et l'écran de création
> d'une partie ne permet pas de reproduire la même partie (ordre des decks, jets, réponses du CPU). Les couvrir demande
> d'ajouter un point au rang 0 de cette partie enregistrée, donc de la réenregistrer. Que fait-on ? »

Réponses proposées, sans recommandation : accepter le départ au rang 17 ; ajouter un point au rang 0 ; fusionner puis
compléter.

Réponse de Raulnet, mot pour mot :

> Accepter le départ au rang 17

## Origine

Écart au cadrage rapporté par l'agent de la fiche 5.41.
