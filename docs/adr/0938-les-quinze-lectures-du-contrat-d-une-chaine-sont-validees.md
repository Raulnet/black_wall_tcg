# ADR 0938 — Les quinze lectures du contrat d'une chaîne sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0936](0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md`](../tasks/cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md)

## Contexte

La fiche E17/1.4 a réécrit le contrat des combos sur le lien réel (ADR 0936). Son agent a dû faire quinze lectures seul, chacune posée à Raulnet avec une recommandation et ce qu'elle fait perdre.

## Décision

Les quinze lectures sont gardées :

1. Un effet déclenché n'est pas un maillon ; le lien le dit.
2. « Grâce à elle » s'arrête avant le paiement, l'attaque et le vol.
3. Un effet qui lit ou compte une carte sans la toucher ne lie pas, ni un coût réduit.
4. Un lien se fait au plus tard pendant le tour où la seconde des deux cartes est jouée.
5. Le lien est gardé dès que la capacité a fait quelque chose ; « de façon optimale » se lit en comparant la value de deux branches.
6. La capacité de A qui s'exerce à la fin s'écrit A-B-C-D, jamais A-B-C-D-A.
7. La racine est la première carte jouée, et non celle que les autres servent.
8. Une chaîne en ouvre une autre seulement quand son dernier maillon a fait venir la nouvelle racine en main, et que celle-ci commence vraiment une chaîne.
9. Une carte en place depuis plus de trois tours n'est pas un maillon.
10. La chaîne reste une suite ; deux cartes sans rapport qui se rejoignent font deux chaînes.
11. Un lien réel que l'index des interactions ignore est gardé ; les suites sans aucun lien (`outside`) disparaissent.
12. 2 à 4 cartes et quatre tours restent, tant que la fiche 2.8 n'a pas compté.
13. Une carte adverse n'est jamais un maillon.
14. Un mot par chose : chaîne, racine, arbre, branche ; « combo » seulement pour l'ancien compte. La clef JSON `combos` et le réglage gardent leur nom.
15. L'identité d'une chaîne est ses cartes, dans l'ordre, et tous leurs liens.

## Conséquences

- **La question laissée ouverte par l'ADR 0936, « la racine n'est plus forcément la première carte jouée », est fermée** (lecture 7) : la racine est la première carte jouée, et le DRIFT de racine s'écrit en deux chaînes, la première portant le passage dans `opens` (lecture 8).
- **« Le contexte est ouvert, main ou board » de l'ADR 0936 ne s'applique pas au compte d'une campagne** (lecture 9) : la fenêtre de quatre tours vaut pour toutes les cartes d'une chaîne. Reconnaître une chaîne possible depuis la main et le board reste une lecture du livre par un siège, en E18 et E19.
- **La fiche 2.8 relève les quatre formes du lien dans ces bornes** (lectures 1 à 5, 9, 11, 13) et retire `outside`.
- **La fiche 2.1 reprend les issues d'un début sur les chaînes** (lectures 1, 4, 6 à 10, 12, 15) : un début part de la racine, finit sur une carte jouée et se nomme par ses cartes et leurs liens.
- **Les mêmes cartes peuvent faire plusieurs lignes parmi les cent** (lecture 15), une par jeu de liens.

## Corps

Raulnet, 2026-12-29, aux quinze lectures présentées ensemble :

> « oui aux quinze lectures, merge la 1.4 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre.
