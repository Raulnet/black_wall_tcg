# ADR 0263 — Un effet One Piece dont le « si » est faux n'est pas proposé

**Date** : 2026-11-21
**Statut** : acceptée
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
- Lecture de Fable, non tranchée par Raulnet : pour un effet AUTOMATIQUE (`[On Play] If …`, `[When Attacking] if …`),
  qu'aucun joueur ne choisit d'activer, la même règle s'écrit « non activé » — il ne pose aucune demande et ne consomme
  pas `[Once Per Turn]`.
- Un « si » placé plus loin dans le texte, après une première instruction qui s'applique, reste une condition de la
  clause qu'il ouvre ([ADR 0259](0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md)).
