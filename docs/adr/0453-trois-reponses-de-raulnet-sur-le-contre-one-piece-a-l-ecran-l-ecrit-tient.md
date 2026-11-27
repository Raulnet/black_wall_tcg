# ADR 0453 — Trois réponses de Raulnet sur le contre One Piece à l'écran : l'écrit tient

**Date** : 2026-11-27
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.30-le-contre-au-double-clic-echap-refuse-le-contre-par-un-evenement.md`

## Contexte

La E6/4.30 a enregistré trois questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option A des trois.

1. **L'indication du double clic est une ligne de la Demande « Contrer ? »**, visible à chaque contre.
2. **`C` lève la première carte de contre offerte, `Entrée` l'envoie, `Échap` défait le choix.**
3. **Un Personnage dont aucune offre ne nomme la carte attaquée est éteint** pendant la demande de contre : le contre va
   toujours à la carte attaquée
   ([ADR 0428](0428-un-contre-one-piece-se-joue-au-double-clic-et-va-directement-a-la-carte-attaquee.md)).

## Conséquences

- Rien à reprendre dans le code de la fiche.
- Au clavier, seule la première carte de contre offerte s'atteint ; les autres se jouent à la souris.
