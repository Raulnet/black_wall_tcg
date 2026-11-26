# ADR 0449 — La puissance changée par un Contre d'Événement One Piece est posée sans animation jusqu'aux effets servis

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md`

## Contexte

Après un `[Contre]` d'Événement, la puissance de la cible change. Le serveur ne sert pas ce mouvement : l'effet se
résout au rang suivant, servi `partial`. La E6/4.19 posait (question 5) : A, la puissance posée d'un coup ; B, animée
dès maintenant par une lecture de la différence, que l'ADR 0419 réserve à la E6/4.12.

## Décision

Raulnet retient **A** : la puissance est posée, sans voyage ni compteur animé.

## Conséquences

- Le code de la E6/4.19 est celui-là : rien à reprendre.
- L'animation de la valeur vient avec les effets servis (E6/4.12, E6/4.14).
