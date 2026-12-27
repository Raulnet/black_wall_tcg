# ADR 0925 — La découverte produit aussi les mains de départ, et le mulligan se décide par la chance d'une main meilleure

**Date** : 2026-12-27
**Statut** : acceptée
**Décideur** : Raulnet (trois messages du 2026-12-27) — rédigé par Fable
**Task** : aucune — se cadre avec l'étape du raccord de l'[ADR 0923](0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md)

## Contexte

L'ADR 0924 fait dépendre le plan de jeu d'un deck de sa main de départ. Dans Cyberpunk, aucun siège ne décide un mulligan par une lecture : `baseline` garde toujours, `random` tire, `mcts` cherche cette demande comme une autre. Une campagne impose pourtant déjà les deux cas (ADR 0900) et sa synthèse relève la main de départ, gardée, changée et reçue.

## Décision

Le moteur de découverte découvre les combos et les chaînes pour le playbook, mais aussi les mains de départ, pour estimer une réponse au mulligan. Cette réponse compare la chance d'obtenir la main ultime du plan de jeu, la chance d'une main fonctionnelle avec un plan de jeu généraliste, et la pertinence de la main actuelle : combien de chances d'avoir une main meilleure. Les simulations où le mulligan est imposé ou non valident le poids d'un mulligan. Le moteur du mulligan sait répondre à une main partielle — cinq des six cartes de la meilleure main —, selon ce qu'est la sixième, qui peut ralentir la sortie et briser le plan.

## Conséquences

- **La découverte a deux produits, et le playbook deux contenus** *(lecture de Fable)* : les coups d'un deck, tirés des combos, et ses réponses au mulligan, tirées des mains de départ.
- **Une main se range par ce qu'elle ouvre** : ultime (la main du plan de jeu), fonctionnelle (elle ouvre un plan généraliste), ou ni l'une ni l'autre.
- **La décision a deux moitiés** *(lecture de Fable)* : les chances de repiocher une main de chaque rang, qui se calculent sur la liste, et ce que vaut une main de chaque rang, que les simulations mesurent. On change une main qui vaut moins que ce que vaut en moyenne la main repiochée.
- **« Binomial » se lit « hypergéométrique »** *(lecture de Fable, non démentie)* : six cartes se piochent sans remise ; le Core porte déjà cette loi (`Hypergeometric`) et le KPI `mulligan_gain` de Cyberpunk s'en sert. Le calcul est exact parce que la règle de Cyberpunk donne un seul mulligan, qui repioche six cartes.
- **Les variantes imposées d'une campagne sont cette validation** : chaque départ joué une fois main gardée et une fois main changée, tout le reste pareil ; l'écart est le poids mesuré du mulligan pour cette main.
- **Trois rangs ne suffisent pas à la main partielle** *(lecture de Fable)* : une main se décrit aussi par sa distance à la main ultime — les pièces du plan qu'elle a, celles qui manquent — et par ce que sont ses cartes hors plan.
- **Garder une main partielle est un pari sur la pioche** *(lecture de Fable)* : la chance de trouver la pièce manquante avant le tour où le plan en a besoin se calcule ; ce que coûte une sixième carte qui ralentit ou brise le plan ne se calcule pas, c'est un poids que les simulations donnent.
- **Le rang d'une main peut se dériver des mains exactes déjà relevées** *(lecture de Fable, à vérifier au cadrage)* : la synthèse garde chaque main exacte avec ses parties gardées et changées, donc un plan défini après coup y regroupe ses mains.
- **Le poids dépend du comportement qui joue la suite** *(lecture de Fable)* : une main gardée vaut par ce que le siège en fait, et `baseline` prend la première action légale.
- **Non tranché** : qui dit qu'une carte est une pièce de la main ultime et ce qu'elle pèse ; la liste fermée de ce qu'une carte hors plan peut être ; ce que la vente d'une carte change à une sixième carte.

## Corps

Raulnet, 2026-12-27, sur ce que les simulations doivent découvrir :

> « Le moteur de "decouverte" doit decouvire les combos/chains pour le playbook, mais aussi les main de depart pour estimer une reponse au mulligan »

Puis, sur la décision elle-même :

> « Pour le mulligan, la descision reste simple, Avec un bimonial, % pour la main ultime dui plan de jeux, % pour une main fonctionnel avec un plan de jeux generaliste, Vs pertinence de ma main actuel, combien de chance j'ai d'avoir une main meilleur. C'est ici que les simualtion de mulligan ou non imposé à du sens, le moteur peu valder le poids d'un mulligan ou pas »

Puis, en demandant la note de cadrage :

> « Le moteur du mulligan devras pouvoir dire example: j'ai 5/6 carte de la meilleur main, es ce que çà vaus le coup de garder cette main. En fonction de la 6eme carte, elle peut ralentir la sortie et briser le plan »

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.
