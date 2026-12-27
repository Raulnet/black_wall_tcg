# ADR 0928 — Le play de Cyberpunk est la suite qui creuse le plus de value ; il vit dans une bibliothèque et se pèse par matchup

**Date** : 2026-12-27
**Statut** : acceptée ; son point 15 est tranché par l'[ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) — deux plays de même première carte sont des DRIFT mutuels
**Décideur** : Raulnet (six réponses, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

[E17](0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md) doit écrire le playbook d'un deck depuis les combos que les campagnes comptent. Six points revenaient à Raulnet : ce qu'est un play, lequel est la ligne, où il vit, lesquels entrent au livre, qui les valide, et de quelles parties le livre sort. Le vocabulaire DRIFT et BREAK est dans l'[ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md).

## Décision

Un play est une combo de plusieurs cartes, sur plusieurs tours s'il le faut, et il prend la logique du Play de Riftbound : sa ligne, ses dérives, ce qui l'interrompt. Le play décidé est celui qui génère le plus de value ou en fait perdre le plus à l'adversaire ; c'est lui qu'on garde en mémoire, et c'est contre lui qu'un DRIFT ou un BREAK se lit. Un play est composé de cartes : tout deck qui les contient peut l'utiliser, avec un poids qui dépend des Legends du deck et de l'adversaire. On garde d'abord les plays qui ont le plus de value, puis on enregistre leur poids matchup par matchup ; leur nombre n'est pas figé. La découverte suffit à faire entrer un play au livre, et Raulnet peut en écarter un. Le livre sort de campagnes propres à E17, jouées par `mcts`. Le contre et le BREAK se relèvent dans E17, le retour au plan initial dans E18.

## Conséquences

1. **Un play est un arbre, pas une liste** *(lecture de Fable, sur l'ADR 0927)* : un début, sa ligne, et les dérives où il part. La synthèse d'une campagne écrit déjà un début à côté de chacune de ses dérives.
2. **La ligne est la suite la plus forte, quelle que soit sa longueur** : si `A-B` creuse plus de value que `A-B-C`, le play est `A-B`. La value d'une combo compte déjà les deux côtés (ADR 0918, ADR 0919).
3. **La ligne se désigne par adversaire et par position** *(lecture de Fable)* : un même début peut avoir une autre ligne contre un autre adversaire.
4. **La mémoire du play décidé est celle du siège, en partie** *(lecture de Fable)* : le livre désigne le play (E17), le siège le retient et constate qu'il est touché (E19). Elle ne contredit pas l'ADR 0913, qui refuse au siège la mémoire des cartes adverses vues puis recachées.
5. **Une bibliothèque porte les plays, par leurs cartes** (ADR 0915), **et le playbook d'un deck porte leurs poids**, par adversaire et par position. Le deck fixe ses trois Legends : un poids écrit pour une liste est un poids pour ses Legends.
6. **L'adversaire reste rangé par sa signature de domaines** *(lecture de Fable)* : elle vient des couleurs de ses Legends, pas des Legends elles-mêmes ; la scinder multiplierait les cases et les graines.
7. **Un play fort contre un adversaire et faible contre un autre est écrit avec ses deux poids.**
8. **« Pas de ligne » n'est pas « poids nul »** *(lecture de Fable)* : un play absent des combos gardées d'un matchup n'y a aucun poids connu. Une campagne peut recevoir les plays déjà au livre et écrit alors toujours leur ligne.
9. **Le nombre de combos gardées devient un réglage**, 100 par défaut, 200 quand il le faut.
10. **Le livre grandit de simulation en simulation** : chaque play cite la campagne qui l'a fait entrer et celles qui l'ont pesé.
11. **Un play au livre est jouable dès qu'il a sa provenance et ses poids** ; un play écarté l'est avec un motif écrit, qui survit aux dérivations suivantes.
12. **Les campagnes d'E17 sont les siennes**, jouées par `mcts`, dimensionnées pour les plays ; l'étude du siège MCTS d'E15 reste à jouer de son côté. Raulnet les lance.
13. **Trois relevés manquent aux combos** *(lecture de Fable)* : le contre (ce que l'adversaire a joué avant le DRIFT ou le BREAK), le BREAK (un début sans suite dans sa fenêtre, distinct de la fin de partie), le retour (le play repris après un BREAK). Les deux premiers sont dans E17, le troisième dans E18.
14. **Pas de table en base ni d'écran dans E17** *(choix de Fable, annoncés à Raulnet et non contredits)* : le livre est un fichier suivi, lu par une commande et par l'API ; la racine `deck_plan` de l'ADR 0883 se crée avec son premier lecteur.
15. **Non tranché** : un play qui dérive dès sa deuxième carte, que le contrat des combos ne relie à aucun début ; le volume des campagnes d'E17.

## Corps

| Question | Réponse de Raulnet |
|---|---|
| Le contre et le BREAK entrent-ils dans E17, avec le retour en E18 ? | « oui, le contre et le break dans E17, le retour en E18 » |
| Quelle dérive est la ligne d'un play ? | « Si un "play" est décider celui-ci peut être de plusieurs carte et même sur plusieurs tours, et c'est forement celui-qui génère le plus de value et/ou en fait perdre le plus à l'adversaire. donc c'est lui qui est en mémoire ensuite si il y à un break ou un drift, on sait qu'elle play est impacter » |
| Où vit un play : une bibliothèque commune, ou le playbook de chaque deck ? | « Les play sont composer de Cartes, donc tout les deck qui contienne ses cartes peuvent les utiliser, mais ceci peuvent avoir des poids différent en fonction des legend du deck et de l'adversaire » |
| Quels plays entrent dans le livre ? | « Alors un play peu avoir plusieur poids en fonction de l'adversaire, un paly peut être ford contre BBG et faible contre YYY, donc je pense qu'il faut garder au début ce qui ont le plus de valeur est ensuite enregistré leur poids en fonction du match up. Il faudras peut être augmenter le nombre 100 > 200, ce n'est pas figer. De plus il est prévus de relancer de nouvelle simulation pour de nouveau play » |
| Qui valide un play ? Option 1 : la découverte suffit, Raulnet peut écarter. | « 1 » |
| De quelles parties le livre sort-il ? | « des campagnes propres à E17, jouées par mcts » |

Ce qu'est un play, et la forme du Play de Riftbound, sont dans les trois messages cités par l'[ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md).

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.
