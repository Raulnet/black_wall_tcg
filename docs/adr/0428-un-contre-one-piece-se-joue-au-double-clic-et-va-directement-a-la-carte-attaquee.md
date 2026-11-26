# ADR 0428 — Un contre One Piece se joue au double clic et va directement à la carte attaquée

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.8-etre-attaque-a-l-ecran-l-attaque-adverse-bloquer-contrer.md`

## Contexte

La règle 7.1.3.1.1 laisse le joueur attaqué donner le bonus d'un Personnage à symbole Contre à son Leader ou à l'un de
ses Personnages. Le moteur offre donc chaque receveur, et la E6/4.8 demande deux clics dès qu'il y en a plusieurs : la
carte, puis le receveur. Donner le bonus à une autre carte que celle attaquée est permis et ne sert presque jamais, le
bonus tombant à la fin du combat.

## Décision

Mot pour mot : « Double clic (pour éviter les erreurs), mais direct sur la carte attaquée. Et avec une indication dans
le "info". »

## Conséquences

- Un contre se joue par un **double clic sur la carte de contre** ; le bonus va à la carte attaquée, sans choix de
  receveur à l'écran. Un clic simple n'envoie rien.
- Le choix d'un autre receveur, que la règle permet et que le moteur offre, n'a plus de geste à l'écran.
- Une **indication** le dit dans la fenêtre des touches : « il y a un bouton info qui ouvre une modale avec toutes les
  touches utilisées » (Raulnet, le même jour). Le double clic du contre y figure, avec la carte qui reçoit le bonus.
- La touche `C` et le contre par un Événement
  ([ADR 0427](0427-le-tampon-de-paiement-one-piece-s-ouvre-aussi-au-contre-par-un-evenement.md)) suivent la même
  règle dans leur fiche.
