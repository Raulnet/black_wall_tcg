# ADR 0294 — Le symbole ① One Piece devant un effet automatique est un coût facultatif

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *alors le symbole "1" veux dire qu'on peux epuiser un DON! pour activer l'effect* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 2 du bilan), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP01-093` imprime « [On Play] ① (You may rest the specified number of DON!! cards in your cost area.): Add up to 1 DON!!
card from your DON!! deck and rest it. » ; `OP05-032` imprime « [End of Your Turn] ①: Set this Character as active. »
`2.8.4.1` dit qu'une note explicative n'influence pas la manière de jouer, `8.3.1.5` dit que le joueur « doit choisir »
les DON!! et les épuiser, `8.1.2` qu'un effet sans « peut » doit toujours être activé. L'[ADR 0251](0251-l-effet-automatique-a-cout-don-x-est-une-action-facultative.md)
a tranché le cas voisin `DON!! −X` et ne couvre pas le symbole. Le moteur en Draft saute ces effets.

## Décision

Le symbole ① devant un effet automatique veut dire que le joueur **peut** épuiser les DON!! pour activer l'effet. Le coût
est **facultatif** : le joueur choisit de payer ou non.

## Conséquences

- Le moteur demande au joueur s'il paie, puis ouvre le paiement ; refusé, l'effet n'est pas activé.
- Sans assez de DON!! actives, rien n'est demandé et l'effet n'est pas activé (`8.3.1.3`).
- L'AST ne change pas : le coût reste écrit `don_rest_symbol`.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
- Lecture de Fable : la règle vaut pour tout nombre dans le symbole (①, ②, …), comme l'ADR 0251 pour tout X.
