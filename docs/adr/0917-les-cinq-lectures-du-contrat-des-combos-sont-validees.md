# ADR 0917 — Les cinq lectures du contrat des combos sont validées

**Date** : 2026-12-26
**Statut** : acceptée
**Décideur** : Raulnet (cinq réponses du 2026-12-26, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

Le contrat des combos, repris sur les ADR 0915 et 0916, reposait sur cinq lectures que son agent avait prises seul. Raulnet a demandé à les valider une par une.

## Décision

Les cinq lectures sont gardées telles que le contrat les écrit.

## Conséquences

1. **Une suite qui mêle cartes liées et non liées n'a pas sa ligne** : ses cartes liées sont comptées comme combo, les suites sans aucun lien comme candidates ; elle reste visible dans les façons d'être jouée de la combo qu'elle contient.
2. **Un exemplaire suffit pour avoir accès à une combo**, même quand elle cite deux fois la même carte. L'ADR 0915 écrivait « en assez d'exemplaires » dans une lecture de Fable : c'est un.
3. **Chaque carte après la première est liée à une carte d'avant**, pas forcément à la précédente.
4. **Une combo garde ses trois façons d'être jouée les plus fréquentes**, et leur nombre total ; une candidate hors du graphe n'en garde aucune.
5. **La limite de 100 vaut pour chaque siège** : le deck étudié et son adversaire ont chacun la leur.

## Corps

Le 2026-12-26, Raulnet : « donne moi les lectures à valider une par une ». La réponse à chacune est le libellé de l'option choisie.

| # | Question | Réponse de Raulnet |
|---|---|---|
| 1 | Une suite qui mêle cartes liées et non liées n'est comptée nulle part telle quelle, seulement ses morceaux. Est-ce bon ? | « Oui, les morceaux suffisent » |
| 2 | Quand dit-on qu'un deck a accès à une combo qui cite deux fois la même carte ? | « Un exemplaire suffit » |
| 3 | Dans une combo de trois ou quatre cartes, chaque carte doit être liée à quoi ? | « À une carte d'avant » |
| 4 | Combien de façons d'être jouée garder par combo ? | « Les trois plus jouées » |
| 5 | La limite de 100 s'applique comment aux deux sièges ? | « 100 pour chaque siège » |

Les deux sièges comptés, posés comme une lecture de Fable dans l'ADR 0915, sont le préalable de la question 5 et n'ont pas été contredits.

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
