# ADR 0964 — Les sept lectures du contrat de l'index des plays sont validées, ce qu'une chaîne rapporte se relève à part

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.5-le-contrat-de-l-index-des-plays.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.5-le-contrat-de-l-index-des-plays.md)

## Contexte

La fiche E18/1.5 écrit le contrat de l'index des plays décidé par l'[ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md) : d'une carte vers ses pools, d'un pool vers ses plays. Rangé ainsi, le premier livre montre que ce qu'il porte ne sépare pas deux chaînes : 104 pools sur les 186 qui ont plusieurs plays ne disent que « chaîne ». Son agent a posé sept lectures. Raulnet les a gardées toutes.

## Décision

Les sept lectures sont gardées :

1. Sous « intention », l'index écrit la catégorie du play, et pour un counter sa forme et ses cibles.
2. Cette intention est un fait relevé, et non un but : « counter » dit qu'une carte du play a pris quelque chose à l'adversaire dans une partie au moins.
3. Ce qu'une chaîne rapporte à son siège, €$, cartes, Gigs ou Power, se relève séparément, au lieu de leur seule somme, dans une fiche à part, avant la série rejouée.
4. L'index vit dans un fichier à part, `Resources/Plays/index.json`, et non dans la bibliothèque.
5. Un pool approché nomme les cartes qui manquent, sans seuil.
6. Un play écarté pour tous sort de l'index ; un play écarté pour une seule liste y reste.
7. Un pool est nommé par la liste de ses cartes, et non par une empreinte.

## Conséquences

- **E18 reçoit une fiche de plus** (lecture 3), à cadrer : le relevé de ce qu'une chaîne rapporte, en Rust, avec une version de plus de la synthèse et du playbook. C'est un poids, écrit dans le playbook par adversaire et par position, et non dans l'index. La série rejouée (4.3) l'attend.
- **Le but d'un play reste à E19** (lecture 2) : un counter arrivé par hasard se lit dans le livre comme un counter voulu.
- **Deux fichiers peuvent ne plus aller ensemble** (lecture 4) : l'index écrit l'empreinte de la bibliothèque dont il est tiré.
- **Un pool approché n'est pas une réponse courte** (lecture 5) : une seule *Zetatech Faceplate* en main approche 123 pools ; ce qui est assez proche se calcule dans la 2.3.
- **Savoir si un play est écarté pour une liste demande de lire aussi son playbook** (lecture 6).
- **Correction de l'ADR 0963** : les paires de plays aux mêmes cartes qui ne diffèrent que par « équipée sur » et « joué par » sont dix, et non neuf. Le moteur écrit les deux liens quand une Unit joue un Gear sur elle-même ; rien n'est à corriger.
- **Non vérifié à la validation** : la suite entière du plugin ; aucun test ne tient les comptes du livre entier cités dans le document.

## Corps

Raulnet, 2026-12-30 :

> « oui aux sept lectures, merge la 1.5, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
