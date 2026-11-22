# ADR 0304 — Un effet automatique One Piece dont le « si » de tête est faux ne se déclenche pas

**Date** : 2026-11-22
**Statut** : remplacée par ADR 0309
**Décideur** : Raulnet (« *B, l'effet ne se déclenche pas* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md` (la question enregistrée), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP17-073` imprime « [On Play] You may trash 1 card from your hand: If your Leader has the {Animal Kingdom Pirates} type,
add up to 1 DON!! card as active from your DON!! deck. » L'[ADR 0263](0263-un-effet-one-piece-dont-le-si-est-faux-n-est-pas-propose.md)
a tranché l'effet que le joueur active lui-même : son « si » de tête faux, il n'est pas proposé. Pour l'effet
automatique, `8.1.3.1` dit qu'il s'active toujours quand son événement se produit, `8.4.1.1` qu'un effet ne peut pas
être activé si ses conditions ne sont pas remplies. Le moteur en Draft l'active et bloque sa clause (lecture A).

## Décision

Lecture **B** : un effet automatique dont le « si » de tête est faux **ne se déclenche pas**.

## Conséquences

- Rien n'est demandé au joueur et aucun coût n'est payé.
- `[Once Per Turn]` n'est pas retenu : l'effet se déclenche plus tard dans le tour si son événement se reproduit et que
  le « si » tient.
- L'effet automatique et l'effet activé par le joueur suivent la même règle (ADR 0263).
- Le moteur change : l'issue s'écrit « non activé ».
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
