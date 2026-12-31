# ADR 0977 — Les trois lectures de la série rejouée sont validées, les deux listes rejouées se dérivent de leurs seules campagnes

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/4.3-la-serie-d-e17-rejouee.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/4.3-la-serie-d-e17-rejouee.md)

## Contexte

La fiche E18/4.3 ajoute la main de départ à la seconde passe de la série. Fable l'a mergée puis a lancé la série dans la nuit du 30 au 31, sur l'accord de Raulnet : campagnes n° 33 (*yyr_river*) et n° 34 (*hanako_control_bbg*), 2 560 parties chacune, 32 graines par matchup, graine 1001. Son agent a posé trois lectures. La 1 reprend la lecture 2 de la 2.5 : de quelles campagnes le livre se redérive. Sous le scénario `playbook-10-lists` ([ADR 0956](0956-les-huit-lectures-des-campagnes-d-e17-sont-validees-leurs-volumes-servent-aux-tests.md)), la base a trois lots : les campagnes 21 à 30 d'E17 (dix listes, 80 parties), 31 et 32 (deux listes, 640 parties), 33 et 34 (les deux mêmes, avec parcours, suite d'un BREAK, huit sommes et main de départ). Fable a posé trois choix : A, les deux listes rejouées se dérivent de 33 et 34 seules et les huit autres restent sur E17 ; B, tout se mêle ; C, le livre entier se dérive de 33 et 34.

## Décision

Les trois lectures sont gardées, la 1 par le choix A :

1. *yyr_river* et *hanako_control_bbg* se dérivent des campagnes 33 et 34 seules ; les huit autres listes gardent les campagnes d'E17.
2. La seconde passe seule demande la main de départ.
3. Les 32 graines d'une liste sont une seule campagne, plutôt que quatre de huit graines.

Le livre dont il s'agit est le playbook, le catalogue des plays d'une liste et de leurs poids. Ce n'est pas le livre de croyance, qui n'existe pas encore et relève d'E19.

## Conséquences

- **Une fiche de code avant la 3.1** : la dérivation ne choisit ses campagnes que par scénario ; il lui faut dire, pour une liste, lesquelles entrent.
- **Les campagnes 31 et 32 ne servent plus au livre** ; elles restent en base.
- **Un même livre porte deux échantillons** : 2 560 parties pour deux listes, 80 pour les huit autres, qui n'ont ni plan, ni poids en main, ni étiquette.
- **Une seconde passe après la redérivation prend une autre graine** (ADR 0973, lecture 8) : les plays nommés changent.
- **Un arrêt coûte toute la campagne** (lecture 3) : 1 h 59 et 2 h 18 cette nuit.
- **`make cyberpunk-playbook-derive-check` reste rouge jusqu'à la redérivation.**
- **La fiche demandait les mêmes listes et graines qu'E17** : le volume joué est celui choisi par Raulnet le 2026-12-30.
- **Non vérifié à la validation** : la preuve des mêmes parties n'est tenue par aucun test ; faite une fois par l'agent sur 80 parties, et l'empreinte de la campagne n° 30 relue par Fable sur la base.

## Corps

Raulnet, 2026-12-31 :

> « On parle de quelle livre pour 4.3 ? »
>
> « Ok, ce nest pas le "livre de croyance", sinon la A ca semble le plussimple »
>
> « oui aux lectures 2 et 3, écris les ADR et commit »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
