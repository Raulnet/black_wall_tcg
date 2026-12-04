# ADR 0543 — Cyberpunk : « The next time this Unit attacks this turn, it may attack ready Units » est une permission

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.3-les-ecarts-de-la-relecture-sont-corriges.md`

## Contexte

032 Gunpoint Diplomacy offre l'option « The next time this Unit attacks this turn, it may attack ready Units. » ; la relecture indépendante du CardAst (cyberpunk E2/3.1, doute Q1 ; question `q4` du compilateur) relève que le compilateur la lisait comme un effet déclenché par l'attaque, alors qu'un tel effet devient pendant après la déclaration (9.5), donc après le choix de la cible (9.3.2). Fable a proposé deux lectures : A, une permission valable pour la prochaine attaque de ce tour, qui joue au choix de la cible (9.3.2.3) ; B, un effet déclenché par l'attaque.

## Décision

Raulnet, le 2026-12-04 : « A ».

## Conséquences

- La phrase se compile comme une permission bornée à la prochaine attaque de l'Unit ce tour : elle ajoute les Units ready à ses cibles valides.
- « The next time … attacks » n'ouvre pas ici un déclencheur différé.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
