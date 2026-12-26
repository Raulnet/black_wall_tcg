# ADR 0919 — La value d'une combo se compte en points d'avance, l'adversaire relevé après sa réponse

**Date** : 2026-12-27
**Statut** : acceptée
**Décideur** : Raulnet (deux réponses, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

L'ADR 0918 classe les combos par l'écart de value qu'elles creusent. Le moteur coupe à 100 à la fin d'une campagne, sans connaître les pourcentages d'E16, dont celui de la Power dépend du pool d'un scénario. La fiche 1.2 a mesuré trois échelles sur 2 000 parties par deck et proposé la sienne ; elle demandait aussi quand relever l'adversaire.

## Décision

L'avance d'un joueur vaut 5 points par €$, par carte reçue et par Gig au-dessus de ce que la règle donne à ce tour, plus 1 point par Power ; la value d'une combo est ce que gagne celui qui la joue moins ce que gagne son adversaire, celui-ci relevé à la fin de son premier tour après la dernière carte.

## Conséquences

- **Le moteur calcule la value seul** : des entiers, sans pool ni division ; deux campagnes s'additionnent, et une référence nulle ne pose aucun problème.
- **5 points valent un tour d'avance** : la règle donne 1 €$, 1 carte et 1 Gig par tour, et un deck moyen gagne 4,4 à 4,7 de Power par tour sur les neuf listes. Le 5 est un nombre choisi sur cette mesure, publié dans la synthèse (`points`).
- **Ce n'est pas l'échelle de l'écran des values**, qui reste en pourcentages : avec eux, 65 des 100 combos gardées en moyenne seraient les mêmes.
- **Ce que l'adversaire fait pendant son tour de réponse entre dans le chiffre**, en échange de quoi une Unit vaincue au dernier tour de la combo se voit dans sa Power.
- La proposition du contrat de la fiche 1.2 devient sa règle.

## Corps

Deux questions posées une à la fois ; la réponse de Raulnet est le libellé de l'option choisie.

« Sur quelle échelle additionner les quatre values (€$, cartes, Gigs, Power) en un seul nombre ? Le moteur doit pouvoir le calculer seul, sans la moyenne du pool. Proposition : « l'avance » d'un joueur = ses €$, cartes et Gigs au-dessus de ce que la règle donne à ce tour, chacun compté 5 points, plus sa Power à 1 point. 5 parce que la règle donne 1 €$, 1 carte et 1 Gig par tour et qu'un deck moyen gagne 4,4 à 4,7 de Power par tour : 5 points valent un tour d'avance. »

> « 5 points par ressource »

« Pour mesurer ce que l'adversaire a perdu, à quel moment relever son avance ? Exemple : ta combo vainc une de ses Units pendant ton tour. Sa Power (« ce qu'il a pu faire attaquer pendant son tour ») ne baisse qu'à son tour suivant. »

> « Après sa réponse »

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.
