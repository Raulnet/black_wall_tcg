# ADR 0833 — `make test` enchaîne les quatre suites, chacune dans son processus

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/task-243-make-test-enchaine-les-quatre-suites.md`

## Contexte

`make test` sans argument ne va plus au bout à 512 Mo : la mémoire s'épuise par accumulation, aucun test seul ne dépasse (relevé de la fiche cyberpunk E1/1.7.1). Lancées une à une, `engine`, `cardast` et `deck` passent ; `core` s'arrête.

## Décision

`make test` sans argument enchaîne les quatre suites (`engine`, `cardast`, `deck`, `core`), chacune dans son propre processus.

## Conséquences

- La limite de 512 Mo ne bouge pas, et la doctrine de l'ADR 0459 (un test libère dans `tearDown` ce qu'il tient) reste : `core`, qui dépasse seule, se traite par elle.
- `make test SUITE=…` et `make test ARGS=…` gardent leur comportement.

## Corps

La question posée par Fable :

> « Veux-tu que je cadre une fiche pour que `make test` enchaîne les quatre suites, chacune dans son propre processus ? »

La réponse de Raulnet :

> « Oui, cadre la fiche pour make test »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
