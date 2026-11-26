# ADR 0446 — Un Événement One Piece dont l'effet n'applique rien ne montre rien de plus à l'écran

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md`

## Contexte

La E6/4.19 joue un Événement à l'écran : la carte passe par « En jeu », s'illumine au rang du fait, part au Trash.
Quand son effet n'applique rien, deux lectures étaient posées (question 2 de la fiche) : A, le rang d'effet vide ne
montre rien ; B, un repère « sans effet » sur la carte avant son départ, ce qui demande de garder la carte au panneau
jusqu'au rang d'effet ou que le serveur serve la ligne `effect.nothing` de la E5/4.25.

## Décision

Raulnet retient **A** : rien de plus n'est montré.

## Conséquences

- Le code de la E6/4.19 est celui-là : rien à reprendre.
- La ligne `effect.nothing` n'a pas à être servie pour ce cas.
