# ADR 0913 — La recherche de Cyberpunk est sans mémoire, tire au hasard, descend par UCB1 dans un arbre partagé, et une combo est une suite de cartes jouées

**Date** : 2026-12-26
**Statut** : acceptée
**Décideur** : Raulnet (douze réponses du 2026-12-26, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/README.md`](../tasks/cyberpunk/E15-siege-mcts/README.md)

## Contexte

Le cadrage d'E15 (ADR 0912) laissait onze points ouverts dans ses fiches, chacun avec une recommandation de Fable ; la fiche 1.1, livrée, en a ajouté un. Raulnet a demandé à les recevoir un par un.

## Décision

La recherche ne se souvient pas de ce que son siège a vu puis ne voit plus, mais lit la carte d'un effet en cours ; elle tire ce qui est caché au hasard, descend par UCB1 dans un seul arbre partagé entre les mondes tirés, joue l'action la plus essayée et compte une nulle pour une demi-victoire ; elle a deux budgets, mesurés à quatre valeurs ; une combo est une suite de cartes jouées, comptée depuis le graphe d'interaction et parmi les suites les plus jouées, sous tout comportement, avec quatre mesures et son tour moyen.

## Conséquences

1. **Aucune mémoire du siège dans E15** (fiche 1.1) : une carte regardée ou révélée puis recachée est non vue comme les autres. Une mémoire serait une fiche à part.
2. **Le tirage de ce qui est caché est uniforme** (fiche 2.1) : rien ne se déduit de ce que l'adversaire a joué, gardé ou changé au mulligan.
3. **UCB1 répartit les tirages, et l'action la plus essayée est jouée** (fiche 2.2). La constante d'exploration, √2 par défaut, s'écrit dans `native_config.json` à côté du budget et se recopie dans la campagne.
4. **Un seul arbre, partagé entre les mondes tirés** (fiche 2.2) : une action n'y est suivie que si elle est légale dans le monde du tirage.
5. **La carte d'un effet en cours se lit** (trouvé par la fiche 1.1, pour la 2.1) : tant qu'un effet dure, la recherche sait quelle carte l'a produit, même repartie dans une zone cachée ; elle redevient inconnue quand l'effet s'éteint. *Lecture de Fable* : ce n'est pas une mémoire, l'effet est public ; par le même principe, un fait que les deux joueurs ont vu et que l'état masqué ne porte pas (la dernière Power d'un voleur parti, une « première fois ce tour » déjà passée) entre dans ce que la recherche lit.
6. **Une nulle vaut une demi-victoire** pour chacun des deux sièges (fiche 2.2).
7. **Deux budgets** dans `native_config.json` (fiche 3.1) : celui d'une partie au plateau, celui des parties d'une campagne ; vides tant que rien n'est mesuré, et une campagne recopie celui qu'elle a utilisé.
8. **Le budget se mesure à 50, 200, 1 000 et 5 000 tirages par décision** (fiche 4.1), les deux plus grands sur très peu de parties. Le volume de la mesure reste soumis à Raulnet avant d'être joué.
9. **Une action d'une suite est une carte jouée, par son nom** (fiche 1.2) : une carte jouée, une Legend appelée, une capacité activée. Vendre, attaquer et passer n'y entrent pas.
10. **Une campagne compte les suites du graphe d'interaction, plus les suites les plus jouées qui n'y sont pas**, jusqu'à une limite publiée (fiche 1.2).
11. **Une combo porte ses quatre mesures et son tour moyen de départ** (fiche 1.2), avec ses parties et ses victoires. La courbe de values d'un combo est une fiche d'E16, plus tard.
12. **Les combos se comptent sous tout comportement** (fiche 1.2) : une part de la synthèse, demandée dans la configuration ; sous `baseline` elles décrivent `baseline`.

## Corps

Le 2026-12-26, Raulnet : « donne moi les Open Question une par une ». Chaque question lui a été posée seule, avec ses options ; sa réponse est le libellé de l'option choisie.

| # | Question | Réponse de Raulnet |
|---|---|---|
| 1 | Un siège voit parfois une carte cachée pendant un instant. La recherche doit-elle s'en souvenir aux tours suivants ? | « Non, pas dans E15 » |
| 2 | Comment la recherche tire-t-elle la main adverse et l'ordre des decks parmi les cartes non visibles ? | « Au hasard, sans rien déduire » |
| 3 | Comment répartit-elle ses tirages entre les actions, et laquelle joue-t-elle à la fin ? | « UCB1, puis la plus essayée » |
| 4 | Un seul arbre pour tous les mondes tirés, ou un arbre par monde ? | « Un seul arbre partagé » |
| 5 | Un Program donne un effet « ce tour », puis sa carte repart au deck, cachée. Que lit la recherche ? | « La carte de l'effet en cours » |
| 6 | Quand un tirage finit en partie nulle, combien vaut-il ? | « Une demi-victoire » |
| 7 | Un seul budget, ou deux : un pour le plateau, un pour les campagnes ? | « Deux budgets » |
| 8 | À quelles valeurs le budget se mesure-t-il avant d'en retenir un ? | « 50, 200, 1 000, 5 000 » |
| 9 | Qu'est-ce qui compte comme une action dans une suite ? | « Cartes jouées et attaques », avec une note coupée, « les cartes jouées par » ; la question reposée à sa demande : « Les cartes jouées, par nom » |
| 10 | Quelles suites une campagne compte-t-elle ? | « Graphe + les plus jouées », confirmé quand la question a été reposée à sa demande |
| 11 | Dans E15, que porte une combo ? | « Quatre mesures + tour moyen » |
| 12 | Les combos se comptent-elles seulement en MCTS, ou sous tout comportement ? | « Sous tout comportement » |

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
