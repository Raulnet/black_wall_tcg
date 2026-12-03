# ADR 0521 — Cyberpunk : « can't be blocked », l'adversaire ne peut pas utiliser `{Blocker}`

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md`

## Contexte

015 MT0D12 Flathead imprime « If you have less ☆ (Street Cred) than a Rival, this Unit can't be blocked. » ; c'est la seule carte du corpus qui le dit, et le mot « blocked » n'apparaît pas au règlement (cyberpunk E2/0.1, question 4 ; Q4 de la liste des actions du plateau). Le mot-clef Blocker (11.24.1) redirige l'attaque d'une Unit adverse vers l'Unit qui l'utilise. Fable a proposé deux lectures : A, quand cette Unit attaque, l'adversaire ne peut pas utiliser `{Blocker}` pour rediriger l'attaque ; B, une notion non définie, l'effet n'est pas compilé.

## Décision

Raulnet, le 2026-12-03 : « Lecture A, l'adversaire ne peut pas utiliser Blocker ».

## Conséquences

- Quand l'Unit attaque sous cette condition, aucune Unit adverse ne peut utiliser `{Blocker}` contre cette attaque.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
