# ADR 0973 — Les douze lectures du relevé du parcours sont validées, un pool qui ne tient plus sous la limite perd sa ligne garantie

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md)

## Contexte

La fiche E18/2.1 livre le relevé du parcours par le moteur Rust (synthèse `3.6`) et une seconde passe de la série à une campagne par liste ([ADR 0967](0967-les-dix-lectures-du-contrat-du-parcours-sont-validees-un-counter-d-une-seule-carte-peut-etre-nomme-a-une-campagne.md)). Son agent a posé douze lectures. La 7 restreint ce qu'un document disait : la seconde passe devait écrire la ligne de tous les plays d'une liste. Fable a mergé la fiche dans la nuit du 30 au 31 sur l'accord de Raulnet pour cette nuit, les lectures « retenues en attendant » ; Raulnet les a gardées le matin, fiche par fiche. Avant de garder la 5, Raulnet a demandé de la lire sur les campagnes 33 et 34.

## Décision

Les douze lectures sont gardées :

1. Les noms du parcours seul ont leur propre clef, `journeyPlays`, à côté de `plays`.
2. Avec `journeys`, chaque play porte son intention, `null` compris ; elle est refusée sans `journeys`.
3. Une campagne peut demander `journeys` sans nommer de play : `named` vaut alors 0.
4. Un counter d'une seule carte demande `counters`, et ne va que dans `journeyPlays`.
5. Le parcours prend la limite des chaînes, `combos.limit`, sans réglage à lui.
6. Pour ranger un pool, ses parties sont la somme de celles de ses plays, tous adversaires et positions confondus.
7. Dès qu'un pool ne tient plus en entier sous les 200, lui et tous les suivants perdent leur ligne de chaîne garantie.
8. Toutes les listes prennent la même graine, 1001, et un livre redérivé en demande une autre.
9. Deux pas du même pool se rangent par leur intention, `null` d'abord.
10. La règle « le play le plus long » se lit play par play, et non corps par corps.
11. Le formulaire offre la case sans champ pour les noms.
12. Une partie finie pendant la fenêtre est « finie avec la partie » selon la même règle qu'un début de chaîne.

## Conséquences

- **Le poids sans biais des plays les moins joués est perdu** (lecture 7) : 131 chaînes de *yyr* et 169 de *yyr_river* au livre publié ; avant, une seconde tranche les pesait. La campagne n° 33 nomme 383 plays de *yyr_river*, dont 200 au plus avec leur ligne garantie.
- **La limite de 100 n'a coupé aucun parcours joué deux fois** (lecture 5), lu par Fable sur les campagnes 33 et 34, siège de la liste étudiée : 1 400 lignes écrites dans chacune, dont 652 et 639 jouées deux fois ou plus ; 7 073 et 2 871 lignes coupées, toutes jouées une seule fois. Les quatorze cases de chaque liste sont à la limite.
- **Ce qui revient s'arrête presque toujours au deuxième pas** : lignes jouées deux fois ou plus, par nombre de pas, 557, 88, 7 et 0 pour *yyr_river*, 248, 351, 39 et 1 pour *hanako_control_bbg*, alors qu'une partie fait couramment trois à cinq pas. Les plans de la 3.1 seront surtout des suites de deux plays. La dispersion vient du nombre de plays nommés, pas de la coupe.
- **Une seconde passe après une redérivation prend une autre graine** (lecture 8).
- **Non vérifié à la validation** : la value de ces lignes, le siège adverse.

## Corps

Raulnet, 2026-12-31 :

> « oui aux douze lectures, fait une lecture pour la 5 »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
