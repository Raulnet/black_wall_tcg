# ADR 0448 — Un Événement One Piece à coût d'effet se joue dans le panneau, qui demande ensuite de compléter le coût

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md`

## Contexte

Un Événement dont le `[Principale]` doit un coût propre, en plus du coût de la carte, est offert par le serveur et
allumé par l'écran, puis refusé `payment_not_served` : ce paiement n'est pas servi. La E6/4.19 demandait quoi faire en
attendant (question 4) : A, le laisser allumé puis refusé ; B, que le serveur ne l'offre pas.

## Décision

Raulnet ne retient ni l'une ni l'autre comme cible : « l'événement est joué dans le panel puis le panel demande de
compléter le coût pour appliquer l'effet de la carte ».

## Conséquences

- La carte se joue comme tout Événement (son coût payé, la carte dans « En jeu »), puis le panneau pose la demande du
  coût de l'effet.
- C'est le périmètre des fiches du coût d'effet : E5/4.24 côté moteur, E6/4.18 côté écran. Elles sont à relire contre
  cette décision avant d'être lancées.
- Raulnet n'a pas tranché l'attente : d'ici là le code reste celui de la E6/4.19 (allumé, puis refusé).
