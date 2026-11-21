# ADR 0270 — « The cost of playing … will be reduced » One Piece porte sur le paiement, pas sur le coût de la carte

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Donc les carte de type "Celestial Dragons" avec un "Coup Imprimé" de 2 ou plus (En main) on leur
coup reduis de 1 pour être jouer ?* », puis « *Oui B, coût courant* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `play_cost_reduction`, montée du schéma)

## Contexte

`OP05-097` imprime « [Your Turn] The cost of playing {Celestial Dragons} type Character cards with a cost of 2 or more
from your hand will be reduced by 1. » ; `OP18-097` porte la même construction, et `OP02-025` (« the cost will be reduced
by 1 ») en est proche. La réduction pouvait se lire comme une baisse du coût de la carte tant qu'elle est en main
(lecture A), ou comme une baisse de ce qui se paie au moment de la jouer (lecture B, `1.3.9.1`).

## Décision

Lecture **B** : la réduction porte sur le **paiement**. Une carte que la phrase désigne se joue pour 1 de moins ; son coût
ne change pas en main.

Le filtre « with a cost of 2 or more » se lit sur le **coût courant** de la carte en main, pas sur son coût imprimé.

## Conséquences

- L'artefact porte un modificateur à part, sur le paiement, et non un `cost_decrease` de la caractéristique.
- Un effet qui cherche « a card with a cost of 1 or less » dans la main ne trouve pas une carte de coût 2 que cette phrase
  désigne.
- Une carte de coût 2 vérifie toujours « with a cost of 2 or more » : le filtre n'est pas circulaire.
- Lecture de Fable : la même lecture vaut pour `OP18-097` ; `OP02-025`, qui n'écrit pas « of playing », reste à relire au
  cadrage de la task.
