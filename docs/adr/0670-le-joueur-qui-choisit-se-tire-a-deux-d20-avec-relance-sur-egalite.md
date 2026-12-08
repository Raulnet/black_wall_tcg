# ADR 0670 — Le joueur qui choisit se tire à deux d20, avec relance sur égalité

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (question de cadrage du 2026-12-08, réponse « *Deux d20, relance sur égalité* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (fiches 2.3 et 4.1) ; le doute est nommé par la fiche `2.1` de la même étape

## Contexte

La règle `7.5.1` demande « *a method to randomly choose a player* » sans en imposer une ; le conseil qui la suit
recommande que chaque joueur lance un d20, le plus haut choisissant, et de relancer sur égalité. Le design du plateau
anime ce lancer. La task 2.1 avait écrit, à la lecture la plus littérale, un seul tirage entre les deux sièges.

## Décision

Le moteur tire le joueur qui choisit par deux d20, un par siège ; le plus haut choisit, et une égalité se relance.

## Conséquences

- **Deux tirages par lancer**, le siège 0 puis le siège 1, chacun un entier de 1 à 20 pris au port du hasard ; une
  égalité en ajoute deux. Le nombre de tirages d'une mise en place n'est donc pas fixe.
- **Une partie déclarée déclare ces valeurs** comme tout autre tirage, relances comprises.
- **Les valeurs tirées ne sont pas dans l'état** : le pas qui tire les rend avec son nom, pour que l'écran les montre.
- **Ces d20 ne sont pas les dés de Gig des joueurs** : aucun dé ne quitte le Fixer.

## Corps

Voir la fiche E8/2.1, doute n°1.

## Origine

Réponse de Raulnet du 2026-12-08, sans texte antérieur à recopier.
