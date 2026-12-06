# ADR 0623 — La vue d'un deck reçoit un bouton « Edit » pour le modifier

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/ecrans/E2-fiche-de-deck/5.1-le-bouton-edit-de-la-fiche-d-un-deck.md`

## Contexte

Le lien vers le constructeur d'un deck (« Build ») n'existe que dans la liste `/decks` : la fiche `/decks/{id}` n'en a pas.

## Décision

Raulnet, le 2026-12-06 : « Ok, j'ai compît, l'analyse d'un deck doit ce trouver dans le builder mais aussi dans la vue du deck. On ne devrais pas à avoir beosin de revenir au builder pour faire une analyse, et il faut aussi rajoute run bouton edit pour modifier un deck ».

## Conséquences

- La vue d'un deck reçoit un bouton « Edit » qui mène à son constructeur.
- Lecture de Fable, marquée comme telle : le bouton s'affiche pour tout jeu qui a un constructeur, Riftbound compris ; il mène à `/decks/{id}/build` ; ce que le constructeur fait d'un deck importé, qu'aucune écriture ne doit atteindre, ne change pas.
- La première demande de la même phrase, l'analyse dans la vue du deck, est l'[ADR 0622](0622-l-analyse-d-un-deck-se-trouve-aussi-dans-la-vue-du-deck.md).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
