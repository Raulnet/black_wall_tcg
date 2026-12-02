# ADR 0508 — Task 242 : un point est une session, la porte se réserve par le nom de la base, les fixtures se régénèrent à la main, la tranche 2 se fait d'un coup

**Date** : 2026-12-02
**Statut** : acceptée — amende l'[ADR 0494](0494-les-scenarios-e2e-reviennent-par-retour-arriere-a-un-point-d-une-partie-de-fixture-partagee-un-minimum-de-snapshots.md)
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

La tranche 1 de la task 242 est livrée et mesurée : `values` seul passe de 449,2 s à 94,6 s, `battle-effect` seul de 946,0 s à 75,0 s, `make js-e2e-onepiece` à quatre workers de 45,1 min à 34,5 / 34,9 min, désormais borné par `session-onepiece-trigger-ranks`. Elle s'écarte de l'ADR 0494 sur un point et laisse trois questions.

## Décision

Raulnet, le 2026-12-02 :

1. **La tranche 2** (les 37 autres fichiers, environ 66 parties de fixture, et la partie entière de l'ADR 0501) — « Oui, tout d'un coup ».
2. **Un point est une session** — l'agent n'a pas pu charger une partie une fois et y faire revenir chaque scénario, le journal One Piece exigeant que le rang recopié existe dans la session ; il a livré chaque point chargé comme rang 0 de sa propre session, copiée par worker : « On garde (livré) ».
3. **La porte de copie « réservée à l'e2e »** — « Par le nom de la base (livré) » : elle refuse toute base dont le nom ne finit pas par `_e2e`.
4. **Quand rejouer `make e2e-fixtures`** — « À la main (livré) » : `make test` vérifie l'empreinte et la relecture de chaque fixture ; on régénère quand le garde rougit.

## Conséquences

- L'ADR 0494 est amendé : une fixture porte ses points nommés, pas tous les rangs de sa partie ; un scénario revient à son point par retour arrière dans la session de ce point. Un scénario ne lit pas le journal des rangs antérieurs à son point.
- Aucun environnement `e2e` n'est créé.
- La tranche 2 se fait en une task.

## Corps

*(décision dite en conversation : les réponses de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
