# ADR 0501 — La partie e2e entière : deux sièges CPU, deux decks définis, une graine, moins de quinze tours par joueur

**Date** : 2026-12-02
**Statut** : acceptée — précise l'[ADR 0500](0500-la-partie-e2e-jouee-en-entier-part-d-une-graine-dediee-du-mulligan-a-la-victoire-son-nombre-de-tours-borne.md)
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

L'ADR 0500 borne le nombre de tours de la partie e2e jouée en entier sans dire la borne, ni qui joue.

## Décision

Raulnet, le 2026-12-02 : « Le scenario peut partir d'une fixture ouverten une graine, 2 joueur CPU, 2 deck definis, ensuite le deroulement importe peu du moment que la partie ce termine en moins de 15 tours par joueurs, Important le nombre de tours max est surtout une securité pour pas à avoir une boucle infinis et bloquer les testU ».

## Conséquences

- Le scénario de la partie entière oppose deux sièges CPU, sur deux decks définis et une graine.
- Il n'affirme pas le déroulement : il affirme que la partie se termine en moins de quinze tours par joueur.
- La borne est une sécurité contre une partie qui boucle et bloque la suite, pas une mesure de la partie.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
