# ADR 0534 — Le CardAst Cyberpunk se lance, le Set « Welcome to Night City — Retail » d'abord

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

L'étape cyberpunk/E2 a livré le recensement du texte anglais (0.1) et le dictionnaire des mots-clefs (1.1) ; l'[ADR 0516](0516-cyberpunk-e2-s-ouvre-le-compilateur-du-texte-anglais-commence-par-son-recensement.md) réservait le schéma de l'AST à un cadrage avec Raulnet sur ces deux relevés. Le corpus compte 154 cartes ; le Set « Welcome to Night City — Retail » (`welcometonightcityretail`) en imprime 140.

## Décision

Raulnet, le 2026-12-04 : « purge les Worktree en lance l'ast pour Cyberpunk le set PRIO est "Welcome to Night City — Retail", le reste suivra tous seul ».

## Conséquences

- Le schéma du CardAst Cyberpunk et son compilateur s'écrivent maintenant, sur le recensement et le dictionnaire livrés, sans cadrage préalable du schéma avec Raulnet : ce que le schéma ne sait pas trancher revient en question, carte par carte.
- Le compilateur est générique et sa couverture se publie par Set ; « Welcome to Night City — Retail » est le Set dont la couverture est poussée d'abord, les autres Sets suivent par le même code.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
