# ADR 0970 — Les quatorze lectures du contrat de la main sont validées, une Legend face cachée compte sur le board et la main ultime peut être plus courte que six

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.4-le-contrat-de-la-main.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.4-le-contrat-de-la-main.md)

## Contexte

La fiche E18/1.4 écrit le contrat de la main de départ et du mulligan, dans le playbook en `2.2` (clef `hands`), et ce que la fonction rend pour une main et un board. Son agent a posé quatorze lectures. Deux restreignent une décision écrite : la 2, sur une Legend comptée sur le board du départ ([ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)), et la 11, sur la main ultime de six pièces ([ADR 0930](0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md), point 5). Fable a mergé la fiche sur la consigne d'enchaîner E18 ; Raulnet a gardé les quatorze.

## Décision

Les quatorze lectures sont gardées :

1. Une main fonctionnelle est celle qui ouvre le plan généraliste par défaut, le premier de sa liste à cette position.
2. Une Legend face cachée compte sur le board, la réponse la nommant sans compter la chance de l'appeler.
3. La fonction rend les croyances dont la chance n'est pas nulle, sans autre seuil ni classement.
4. Une croyance porte sur un premier pas, avec tous les plans qui commencent par lui, et demande qu'une carte au moins soit déjà là.
5. Une seule carte de la liste sans poids laisse toute la position sans réponse, sans prendre le poids généraliste à la place.
6. Le poids compare les mains avec la carte aux mains sans elle, et non à la moyenne de toutes.
7. Seules les mains de départ gardées comptent, pas celles reçues par un mulligan.
8. Un poids tiré d'une seule main s'écrit comme un autre, son échantillon à côté, sans plancher.
9. Un second exemplaire dans la main compte pour rien.
10. À valeur égale, on garde la main.
11. La main ultime d'un plan de moins de six pièces est plus courte, les Legends n'y comptant jamais.
12. Le tour où un plan a besoin d'une carte est le tour moyen de son pas, arrondi au tour entier d'avant.
13. Les mains ont aussi leur ligne tous adversaires confondus, prise quand la position contre cet adversaire n'est pas écrite.
14. Après un BREAK, ce qu'il faut de plus à l'entrée reste ouvert : les cartes déjà parties du deck, le retour là où la ligne a été quittée, et l'échéance.

## Conséquences

- **Le point 5 de l'ADR 0930 est précisé** (lecture 11) : la main ultime a six pièces au plus ; une main à changer peut tenir la main ultime d'un plan d'un pas.
- **Un plan « ouvert » qui nomme une Legend cachée peut attendre** (lecture 2) : ce qu'elle permet face cachée est cité par numéro de règle dans le document du playbook.
- **Ce contrat ne chiffre que le mulligan** (lecture 14) : le même calcul en cours de partie est à E19.
- **Les lectures 5 et 7 demandent du volume** : une position n'a de réponse que si chaque carte de la liste a été vue dans une main gardée et absente d'une autre.
- **La graine fixe la main de départ** : à une graine par matchup, aucune carte n'a de poids. Pour que les 19 cartes de `yyr_river` en aient toutes un, la chance est de 7 % à 8 graines, 78 % à 20, 97 % à 32 (tirage simulé hors dépôt, tenu par aucun test). Le volume de la série rejouée (4.3) se choisit avec ce chiffre.
- **La série ne demande pas la main de départ** aujourd'hui : la 4.3 l'ajoute, et les campagnes n° 31 et 32 ne la portent pas.
- **À la 3.2** : `PlaybookGuard` ne vérifie rien de `hands`. La réponse de la fonction n'a pas de schéma ; le test de l'exemple la recalcule.
- **Non vérifié à la validation** : la suite entière, les tests Rust. Les plans et les comptes de parties de l'exemple sont écrits à la main.

## Corps

Raulnet, 2026-12-30 :

> « oui aux quatorze lectures, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
