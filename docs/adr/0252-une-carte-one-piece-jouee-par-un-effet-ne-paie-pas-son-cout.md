# ADR 0252 — Une carte One Piece jouée par un effet ne paie pas son coût

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui dans le cas de luffy le cout est inclus dans le cout de la première carte sont effet c'est de jouer une
deuxième a 2 ou moin de la trash* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.1-jouer-une-carte-par-un-effet.md`

## Contexte

Treize effets des listes en place jouent une carte : `OP17-093` (« [On Play] Draw 1 card and play up to 1 Character card
with a cost of 2 or less from your trash. »), `OP16-025` depuis la main, `EB05-047` derrière un coût d'effet, des
`[Trigger]` « play this card ». Le règlement ne décrit que l'action de jouer une carte de sa main en s'acquittant de son
coût (`4.7.1`) ; il ne dit ni qu'un `play` par effet en dispense, ni qu'il le demande. Le moteur en Draft sautait ces
effets avec la question pour manque — le premier manque des parties mesurées après l'ADR 0251.

## Décision

Une carte jouée par un effet **ne paie pas son coût** : le coût est inclus dans celui de la carte dont l'effet la joue.
L'effet est de jouer la seconde carte. « With a cost of 2 or less » est un filtre sur la carte que l'on a le droit de
jouer, pas un prix.

## Conséquences

- Le moteur place la carte désignée dans sa zone sans rien épuiser ni rendre, et sans passer par le tampon de paiement.
- Le coût que l'effet lui-même imprime devant ses deux points (« You may trash 1 card from your hand: … ») se règle
  comme tout coût d'effet.
- Lecture de Fable, non tranchée par Raulnet et écrite par les règles déjà en place : la carte ainsi placée est
  « jouée » (`3.7.3`), donc son `[On Play]` s'ouvre, et la limite de cinq Personnages s'applique (`3.7.6.1`).
