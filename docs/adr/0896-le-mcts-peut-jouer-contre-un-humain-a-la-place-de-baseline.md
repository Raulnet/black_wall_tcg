# ADR 0896 — Le MCTS peut jouer contre un humain, à la place de `baseline`

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (deux messages du 2026-12-23, en ordonnant la suite d'E13) — rédigé par Fable
**Task** : aucune — amende les ADR 0701, 0705 et 0887 avant le cadrage de la recherche pour Cyberpunk

## Contexte

Les ADR 0701, 0705 et 0887 réservent la recherche par arbre (expectimax, MCTS) à l'analyse hors ligne, CPU contre CPU, et font décider le siège CPU d'une partie jouée contre un humain par la chaîne à quatre étages (ADR 0163). Cyberpunk n'a ni chaîne ni plan : son seul comportement est `baseline`, qui joue la première action légale. Son moteur Rust joue une partie en 2 ms.

## Décision

Le MCTS peut jouer contre un humain, à la place de `baseline`, pour expérimenter.

## Conséquences

- **Les ADR 0701, 0705 et 0887 sont amendés sur un point** : la recherche n'est plus limitée aux parties simulées. Leurs trois usages hors ligne (découverte, « What if », analyse brute), les scénarios de l'ADR 0706 et l'arrêt par circularité de l'ADR 0887 tiennent.
- **Le MCTS est un comportement nommé de plus** *(lecture de Fable)* : il se choisit à la création d'une partie comme tout `behaviour` (ADR 0105), au plateau comme dans une simulation.
- **`baseline` reste la politique des 81 parties de référence** *(lecture de Fable)* : c'est elle que `measure.md` et la parité comparent à l'octet (ADR 0816). Ce que le MCTS remplace est le siège qu'un humain affronte et celui d'une simulation.
- **La chaîne à quatre étages reste la forme d'une décision explicable** (ADR 0163, ADR 0890) *(lecture de Fable)* : cet ADR ne la retire pas de la feuille de route de Cyberpunk et ne dit rien du plateau de Riftbound, dont le siège suit son plan.
- **Le MCTS ne lit que ce que son siège voit** : les données publiques, le board, le trash et sa main ; il connaît aussi les deux listes de decks. Il ne lit donc ni la main adverse ni l'ordre d'un deck *(lecture de Fable)* : ce qu'il ne voit pas, il le tire parmi les cartes des listes qui ne sont pas encore visibles.
- **Un coup au plateau a un budget** : le nombre de tirages par décision, donc le délai à l'écran, se fixe au cadrage et se publie avec ce que la recherche joue.
- **« Pour expérimenter »** : aucun niveau de jeu n'est promis, et le défaut du plugin ne change pas par cet ADR.

## Corps

Raulnet, 2026-12-23, à la relecture des ADR sur la recherche :

> « Oui relis les ADR et propose l'ordre après E13, ATTENTION certain ADR sont devenue obsolète, on peut très bien remplacer le "baseline" par le "MCTS" (pour experimenté) »

Puis, à la question « le MCTS remplace `baseline` dans les simulations seulement, ou aussi comme adversaire au plateau contre un humain ? » :

> « Je pense qu'on peut très bien utiliser le MCTS contre un humain, enremplacement de baseline. (il faut mettre à jours les ADR) »

Puis, sur ce que la recherche a le droit de lire :

> « Pour le MCTS celui-ci ne peu lire que les données public, board, trash et sa main il connais aussi les 2 deck listes »

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
