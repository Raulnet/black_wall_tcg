# ADR 0622 — L'analyse d'un deck se trouve aussi dans la vue du deck

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/ecrans/E2-fiche-de-deck/README.md`

## Contexte

L'analyse d'un deck Cyberpunk et celle d'un deck One Piece ne se voient que dans le tiroir de leur constructeur ([ADR 0586](0586-l-analyse-cyberpunk-se-montre-dans-le-tiroir-de-son-constructeur-seul.md), one-piece E2/5.4) : la fiche `/decks/{id}` ne les montre pas, n'a aucun lien vers le constructeur, et la page `/decks/{id}/analyse` leur répond 404. Raulnet a cherché l'analyse d'un deck Cyberpunk depuis sa fiche et a reçu ce 404.

## Décision

Raulnet, le 2026-12-06 : « Ok, j'ai compît, l'analyse d'un deck doit ce trouver dans le builder mais aussi dans la vue du deck. On ne devrais pas à avoir beosin de revenir au builder pour faire une analyse, et il faut aussi rajoute run bouton edit pour modifier un deck ».

## Conséquences

- L'analyse d'un deck se trouve dans son constructeur et aussi dans la vue du deck ; on n'a pas à revenir au constructeur pour faire une analyse.
- L'[ADR 0586](0586-l-analyse-cyberpunk-se-montre-dans-le-tiroir-de-son-constructeur-seul.md) est amendé : le tiroir du constructeur n'est plus le seul endroit.
- Lecture de Fable, marquée comme telle : « la vue du deck » est la fiche `/decks/{id}` ; la décision vaut pour Cyberpunk et pour One Piece, Riftbound ayant déjà son analyse sur sa fiche ; « faire une analyse » comprend la rejouer depuis la fiche ; la forme (le même tiroir, une colonne, la page d'analyse) et ce que le Core doit porter pour qu'un plugin montre son analyse sur un écran commun se relèvent d'abord (task 0.1), puis se tranchent.
- La seconde demande de la même phrase, le bouton pour modifier un deck, est l'[ADR 0623](0623-la-vue-d-un-deck-recoit-un-bouton-edit-pour-le-modifier.md).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
