# ADR 0912 — Le siège MCTS imagine un adversaire qui cherche, note un tirage par la fin de partie, et se publie contre `baseline`

**Date** : 2026-12-26
**Statut** : acceptée
**Décideur** : Raulnet (trois réponses du 2026-12-26, au cadrage d'E15) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/README.md`](../tasks/cyberpunk/E15-siege-mcts/README.md)

## Contexte

E15 était proposée et non cadrée. Sa vague 0 réservait trois décisions à Raulnet : l'adversaire que la recherche imagine, ce que vaut un tirage maintenant que les values d'E16 existent, et ce qu'on publie alors que Cyberpunk n'a pas de plan de jeu avant E10 (les scénarios de l'ADR 0706 en demandent un).

## Décision

Pendant sa recherche, le siège MCTS fait chercher aussi l'adversaire qu'il imagine ; un tirage se joue jusqu'à la fin de la partie et ne compte que son résultat ; les trois scénarios publiés mettent `baseline` à la place du siège à plan.

## Conséquences

1. **L'adversaire imaginé cherche aussi.** Ses décisions sont des nœuds de l'arbre, choisies pour son propre résultat ; au-delà de l'arbre, les deux sièges jouent une action légale au hasard. Aucun plan n'est supposé (ADR 0887).
2. **Un tirage se joue jusqu'à la victoire, la défaite ou la nulle**, et rien d'autre ne le note. Les values d'E16 ne notent pas la recherche : elle reste l'arbitre sans plan. Une recherche notée par les values est une variante possible, plus tard, comparée à celle-ci.
3. **Les trois scénarios sont recherche contre recherche, `baseline` contre recherche, recherche contre `baseline`**, sur les mêmes decks et les mêmes graines. « Plan contre recherche » (ADR 0706) se rejouera quand E10 livrera un plan.
4. **La main adverse de l'adversaire imaginé est tirée** parmi les cartes des listes qui ne sont pas visibles (ADR 0896) : l'adversaire imaginé cherche dans ce monde tiré, il ne lit pas la vraie main *(lecture de Fable)*.
5. **Les volumes seront petits** *(lecture de Fable)* : une partie `baseline` coûte environ 2 ms sur un fil, un tirage joué jusqu'au bout au plus autant, et une décision en demande des centaines. Le budget se mesure avant d'être retenu (ADR 0897), et le volume de chaque campagne MCTS est soumis à Raulnet avant d'être joué.

## Corps

Le 2026-12-26, Raulnet : « On peut maintenant commencer E15 ». Fable a posé trois questions, chacune avec ses options ; Raulnet a choisi, pour chacune, l'option recommandée, recopiée ici telle qu'elle lui était présentée.

« E15, l'adversaire imaginé : pendant sa recherche, que fait jouer le MCTS au siège adverse (dont il a tiré la main parmi les cartes non visibles des listes) ? »

> « Il cherche aussi » — Les décisions adverses sont des nœuds de l'arbre, choisies pour le résultat de l'adversaire ; au-delà de l'arbre, les deux sièges jouent une action légale au hasard (la politique random_legal_action existe déjà). Aucun plan supposé, ce que demande l'ADR 0887.

« E15, ce que vaut un tirage : comment la recherche note-t-elle une façon de jouer, maintenant que les values d'E16 existent ? »

> « Fin de partie seule » — Chaque tirage se joue jusqu'à la victoire, la défaite ou la nulle, et rien d'autre ne compte. C'est la recherche « brute, sans plan » qui sert d'arbitre ; une recherche notée par les values serait une variante plus tard, comparée à celle-ci.

« E15, les trois scénarios à publier (ADR 0706) demandent un siège « à plan », et Cyberpunk n'a pas de plan avant E10. Que publie-t-on ? »

> « baseline à la place du plan » — Recherche contre recherche, baseline contre recherche, recherche contre baseline, sur les mêmes decks et les mêmes graines. Le scénario « plan contre recherche » se rejouera quand E10 livrera un plan.

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
