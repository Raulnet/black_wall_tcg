# ADR 0263 — Un effet One Piece dont le « si » est faux n'est pas proposé

**Date** : 2026-11-21
**Statut** : remplacée par ADR 0309
**Décideur** : Raulnet (« *Non, si le « si » est faux l'effet n'est pas proposé* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md`

## Contexte

`OP16-022` imprime « [Activate: Main] [Once Per Turn] If the only Characters on your field are {Impel Down} type
Characters, set up to 2 of your DON!! cards as active. ». Le moteur en Draft lisait le « si » comme une condition de
l'instruction (`4.10.1`) et non de l'activation (`8.3.2`, qui ne nomme que `[DON!! xX]`, `[Votre tour]`,
`[Tour adverse]`) : il proposait l'effet, l'activait, n'appliquait rien et consommait `[Once Per Turn]`. Dans les
parties mesurées, le CPU activait ainsi ce Leader pour rien. La même lecture valait pour `OP09-093`.

## Décision

Quand le « si » d'un effet est faux, l'effet **n'est pas proposé** au joueur.

## Conséquences

- Une `[Activate: Main]` dont la condition « If … » ne tient pas n'apparaît pas parmi les actions offertes ; elle ne
  consomme pas `[Once Per Turn]` et redevient offerte dans le même tour si la condition vient à tenir.
- La décision est écrite pour les effets que le joueur choisit d'activer : `[Activate: Main]`, le `[Main]` et le
  `[Counter]` d'un Événement.
- Elle n'est PAS étendue à un effet AUTOMATIQUE (`[On Play] … : If …`). Fable l'avait proposé dans la première
  rédaction de cet ADR ; le règlement dit le contraire — un effet automatique « s'active toujours » (`8.1.3.1`), le « si »
  est après les deux points donc dans l'effet (`8.3.1.4`), et `[Une fois par tour]` compte un effet « activé et résolu »
  (`10.2.13.1`). Le moteur garde donc l'effet automatique activé, son coût facultatif demandé ; la question est
  enregistrée pour Raulnet (fiche E5/3.6.13).
- Un « si » placé plus loin dans le texte, après une première instruction qui s'applique, reste une condition de la
  clause qu'il ouvre ([ADR 0259](0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md)).
