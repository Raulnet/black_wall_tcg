# ADR 0940 — Le siège choisit entre un play fort mais sensible au contre et un play moins fort qui garde plusieurs DRIFT

**Date** : 2026-12-29
**Statut** : acceptée ; consigne pour le cadrage d'E18 et d'E19
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

En validant les lectures de la fiche E17/2.8, Raulnet a posé que le tour adverse est un nœud de DRIFT : une même racine y ouvre plusieurs branches selon ce que fait l'adversaire. Il donne ensuite un second cas, le Gear *Overwatch*, dont la ligne {Quick} se joue pendant le tour adverse : le garder, c'est garder une réponse.

Il en tire ce que le siège doit peser au moment de choisir un play, ce que ni E18 ni E19 ne disent encore.

## Décision

- **Au moment de choisir un play, le siège compare deux sortes de plays** : un play très fort mais sensible au contre, et un play moins fort qui garde plusieurs DRIFT pour répondre à l'adversaire.
- **Ce qu'il optimise est la value finale**, celle qui reste une fois le contre et les DRIFT comptés, et non la value du play joué sans opposition.
- **Le livre doit donc porter, pour chaque début, de quoi faire ce calcul** : sa value quand la ligne est tenue, ce que vaut chacun de ses DRIFT, et ce qu'il devient quand il est contré.

## Conséquences

- **E17 fournit les trois faits** et n'en ajoute pas d'autre : les issues d'un début avec la value de chaque DRIFT (fiches 1.1 et 2.1), le contre (fiche 2.2), et les plays du tour adverse qui rendent ces branches visibles ([ADR 0939](0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)).
- **E18 et E19 se cadrent avec ce critère** : la valeur d'un plan et le choix d'un play en partie comptent le nombre de DRIFT ouverts et la sensibilité au contre, par matchup. La formule qui les réunit en une value finale est à poser à ce cadrage.
- **Un début qui n'a qu'une branche n'est pas plus mauvais, il est plus exposé** : le livre le montre par ses issues, sans étiquette.

## Corps

Raulnet, 2026-12-29 :

> « tu as un cas similaire avec la Carte Owerwatch, c'est ICI que le moteur de jeux au moment de selectionner un Combos doit choisir un combos très fort, mais sensible au contre ou Uncombos moins fort mais avec plusieur DRIFT pour réagir a l'adversaire et optimiser sa VALUES final »

## Origine

Rédigé le 2026-12-29 depuis la conversation. Le renvoi aux trois faits du livre est une lecture de Fable : Raulnet a nommé le choix, pas les champs qui le nourrissent.
