# ADR 0921 — `mcts` cherche à 1 000 tirages au plateau et 200 en campagne, réunit les exemplaires en main, et une Legend face cachée n'a pas de classification

**Date** : 2026-12-27
**Statut** : acceptée
**Décideur** : Raulnet (quatre réponses, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md`](../tasks/cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md)

## Contexte

La mesure du budget ([le rapport](../../src/Plugin/CyberpunkTCG/document/engine/search-budget.md)) est jouée : 1 152 parties à 50, 200, 1 000 et 5 000 tirages. Elle laissait à Raulnet les deux budgets, le sort des exemplaires d'une même carte en main, qui se partagent les tirages, et une question de règle : l'offre de *Pepe Najarro* (« ready up to 2 MERC Legends ») disait à son joueur laquelle de ses Legends face cachée est MERC.

## Décision

Le budget du plateau est de 1 000 tirages par décision, celui d'une campagne de 200, tous deux réglables dans `native_config.json`. Les exemplaires d'une même carte en main sont réunis en une seule action. Un effet qui vise une Legend par ce qu'elle est ne vise que les Legends face visible.

## Conséquences

- **`search.playouts` vaut 1 000 et `search.campaignPlayouts` 200** dans les défauts générés de `native_config.json` ; ils restent des réglages.
- **Réunir n'interdit pas de jouer deux fois la même carte** : la réunion vaut pour une décision. Un exemplaire joué, l'autre reste en main et s'offre à la décision suivante ; une combo où la même carte est jouée deux fois reste donc trouvable *(précision de Fable, en réponse à la remarque de Raulnet)*.
- **La mesure du budget est rejouée** après ces deux corrections, qui changent des décisions *(lecture de Fable : la réponse reprend l'option qui la rejouait)*.
- **Une Legend face cachée n'a pas de classification** : la règle 3.4.1 fait ignorer toute information d'une carte face cachée, hormis qu'elle est une Legend. Tout effet qui vise une Legend par une classification, un nom ou une autre caractéristique suit la même lecture. La FAQ ne dit rien de ce cas.
- Les parties de référence de `baseline` peuvent bouger avec cette correction de règle ; leur rapport se réécrit alors.

## Corps

| Question | Réponse de Raulnet |
|---|---|
| Combien de tirages par décision pour `mcts` au plateau, contre un humain ? | « 1 000 tirages » |
| Combien de tirages par décision pour `mcts` dans une campagne de simulations ? | « 200 tirages, toujours parametrable sur la native config » |
| Faut-il réunir les exemplaires d'une même carte en main ? | « oui les réunir, mais çà veu dire qu'on peut trouver un combo ou on joue 2 fois la même carte » |
| *Pepe Najarro* : comment lire, la règle 3.4.1 disant « While a card is face-down, ignore all card information, except whether or not the card is a Legend. » ? | « Seulement les Legends face visible » |

## Amendement du 2026-12-27 — l'effet qui fait regarder une carte la lit

La correction a laissé une question : *Arasaka Emergency Radioport* fait regarder une Legend face cachée, puis dit « If that Legend is ARASAKA or has {Go Solo}, you may Call it for free. ». Raulnet : « L'effet qui regarde lit la carte ». Une carte face cachée n'a donc aucune information, sauf pour l'effet qui la fait regarder (2.5, 5.3.1.2) ; le moteur le faisait déjà et ne change pas.

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.
