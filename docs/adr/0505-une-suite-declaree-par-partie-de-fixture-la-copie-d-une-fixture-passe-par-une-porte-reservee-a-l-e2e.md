# ADR 0505 — Une suite déclarée par partie de fixture ; la copie d'une fixture passe par une porte réservée à l'e2e

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md`, `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

La E5/5.6, livrée, persiste la déclaration d'une partie dans une table du plugin (`one_piece_declaration`) et laisse deux questions pour la task 242.

## Décision

Raulnet, le 2026-12-02 :

1. **Les branches** — quand plusieurs scénarios reviennent au même point d'une partie de fixture et y jouent des gestes différents : « Une suite par partie (livré) ». Chaque branche de scénario demande sa propre partie de fixture.
2. **La copie par worker** (ADR 0494) — qui écrit la ligne de déclaration de la copie dans la base de l'e2e : « Une porte de copie réservée à l'e2e ». Copier une fixture n'est pas créer une partie : le plugin offre une porte qui recopie la session, ses snapshots et sa déclaration, réservée à la construction de la base de l'e2e.

## Conséquences

- Le code de la E5/5.6 reste tel quel : aucune suite nommée.
- La task 242 écrit la porte de copie et un test tient qu'elle n'existe dans aucun autre environnement ; la création d'une partie déclarée reste réservée à `test` (ADR 0495, 0498).
- La carte des parties de fixture de la task 242 compte une partie par branche.

## Corps

*(décision dite en conversation : les réponses de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
