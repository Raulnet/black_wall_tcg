# ADR 0498 — Une partie de fixture One Piece porte sa déclaration, et le serveur de l'e2e la relit

**Date** : 2026-12-02
**Statut** : acceptée — amende la réponse 3 de l'[ADR 0495](0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md)
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`, `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md`

## Contexte

La E5/5.4 tient la déclaration d'une partie dans le processus qui l'a créée, sous `APP_ENV=test` ; le serveur de l'e2e tourne en `dev`. Le relevé de la task 242 (`#releve-compte`, lecture du code, aucun scénario joué) compte 158 scénarios e2e One Piece : 72 n'attendent rien après leur point, 28 affirment une réponse du CPU, 21 en traversent une sans l'affirmer, 22 dépendent d'un tirage, 15 sont à vérifier ; toutes les réponses du CPU sont fixées d'avance. Les deux lectures rendues demandent une ligne de moteur.

## Décision

Raulnet, le 2026-12-02, entre « A — la fixture porte sa déclaration », « B — le hasard reprend après le point » et « Fixtures pour les 72 seulement » : « A — la fixture porte sa déclaration ».

## Conséquences

- La déclaration d'une partie est persistée avec elle et relue par le processus qui la joue ensuite, le serveur de l'e2e compris : les réponses du CPU et les tirages après le point d'un scénario sont ceux de la déclaration.
- La réponse 2 de l'ADR 0495 tient : une partie déclarée l'est pour toujours, un tirage ou une réponse sans déclaration lève.
- La réponse 3 de l'ADR 0495 est amendée : la CRÉATION d'une partie déclarée reste réservée à l'environnement `test` ; la relecture d'une déclaration persistée ne l'est plus.
- Une suite déclarée est indexée par `policyPicks` : il en faut une par branche de scénario, pas une par partie. La task 242 en tient compte dans sa carte des parties de fixture.
- Une task du moteur (E5/5.6) l'écrit avant que la task 242 reprenne.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
