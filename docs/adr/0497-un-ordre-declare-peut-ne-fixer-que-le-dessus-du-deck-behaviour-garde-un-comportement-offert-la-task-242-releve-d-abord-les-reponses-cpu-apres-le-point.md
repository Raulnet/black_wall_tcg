# ADR 0497 — Un ordre déclaré peut ne fixer que le dessus du deck ; `behaviour` garde un comportement offert ; la task 242 relève d'abord les réponses CPU attendues après le point

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md`, `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

La E5/5.4, livrée, laisse deux questions (6 et 7). Elle établit aussi un fait pour la task 242 : la déclaration d'une partie ne vit que dans le processus qui l'a créée, sous `APP_ENV=test`, alors que le serveur de l'e2e tourne en `dev`. Une partie de fixture rechargée par l'e2e refuse donc (`undeclared`) la première réponse du CPU après le point d'un scénario.

## Décision

Raulnet, le 2026-12-02 :

1. **Question 6 — un ordre déclaré peut-il ne donner que le dessus du deck ?** — « Oui (livré) » : l'ordre déclaré fixe le dessus, le reste du deck garde son ordre.
2. **Question 7 — que porte la colonne `behaviour` du siège CPU d'une partie déclarée ?** — « Un comportement offert (livré) » : la colonne garde `random_legal:kind`, seul `session_decisions.decided_by` dit `declared`.
3. **Comment la task 242 prend le refus d'une réponse CPU après le point** — « Relever d'abord » : la 242 démarre telle quelle ; son relevé compte, sur les deux fichiers pilotes puis les 37 autres, les scénarios qui jouent après leur point un geste attendant une réponse CPU, puis s'arrête. La suite se tranche sur ce chiffre.

## Conséquences

- Le code de la E5/5.4 reste tel quel.
- Ni « la fixture porte sa déclaration » ni « le hasard reprend après le point » ne sont retenus à ce stade ; les réponses 2 et 3 de l'ADR 0495 tiennent.
- Le relevé de la task 242 porte ce compte, et l'agent s'arrête dessus avant tout code.

## Corps

*(décision dite en conversation : les réponses de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
