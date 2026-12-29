# ADR 0944 — Les dix lectures du relevé des issues d'un début sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0936](0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md) et l'[ADR 0939](0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md`](../tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md)

## Contexte

La fiche E17/2.1 a écrit en Rust le relevé des issues d'un début, sur les chaînes de la fiche 2.8 : `starts`, dans la synthèse au format `3.1`. Son agent a dû faire dix lectures seul, chacune posée à Raulnet avec une recommandation et ce qu'elle fait perdre.

## Décision

Les dix lectures sont gardées :

1. Une branche est nommée par sa carte et par ce qui la lie au début.
2. « Venue ensuite » compte une branche jouée à n'importe quelle fois du début dans la partie.
3. La value de `then` est celle de la branche qui a suivi d'abord.
4. `then` liste toutes les autres branches, même celles qu'aucune chaîne écrite ne porte.
5. `rivalTurn` porte ses victoires et sa value ; la clef absente veut dire « aucune partie ».
6. Un début dont la fenêtre se ferme pendant que la partie finit au tour adverse suivant est interrompu.
7. `starts` est refusée sans `combos`.
8. Le PHP exige un moteur au contenu `3.1`, même pour une partie ordinaire.
9. L'exemple de la 1.1 reste tel qu'il est, sur les anciennes combos, à côté du nouveau.
10. Les issues restent sans table ni écran pour l'instant.

## Conséquences

- **Deux DRIFT vers la même carte sont possibles** quand leurs liens diffèrent (lecture 1) : les fiches 3.1 et 3.2 nomment un DRIFT par sa carte et ses liens.
- **La fiche 3.2 dérive le playbook de `starts`** : la value d'un DRIFT par soustraction (lectures 2 à 4), le DRIFT du tour adverse par `rivalTurn` (lecture 5), lus de la synthèse (lecture 10).
- **Le contre n'est pas écrit** : il vient avec la fiche 2.2, après le cadrage du counter ([ADR 0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md)), qui dira aussi ce que devient l'ancien exemple de la 1.1 (lecture 9).
- **Le moteur et le worker se mettent à jour avec le PHP** (lecture 8), sans migration.

## Corps

Raulnet, 2026-12-29, aux dix lectures présentées ensemble :

> « oui aux dix lectures, merge la 2.1 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre.
