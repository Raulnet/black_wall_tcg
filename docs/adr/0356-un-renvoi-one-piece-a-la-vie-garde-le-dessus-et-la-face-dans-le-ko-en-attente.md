# ADR 0356 — Un renvoi One Piece à la Vie garde le dessus et la face dans le K.O. en attente

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0356 → 0358), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.27-l-origine-que-l-artefact-dit-deja.md`

## Contexte

« Add up to 1 of your opponent's Characters with a cost of 3 or less to the top or bottom of your opponent's Life cards
face-up » (`OP04-117`, quatorze cartes du corpus) : le Personnage quitte le terrain pour la Vie de son propriétaire. Le
cadrage en fait un départ du terrain où les protections de `leave` s'appliquent (ADR 0331) : il passe donc par
`KnockOut::leaving()`, comme un `return`, et peut attendre dans l'état la réponse d'un remplacement
(`PendingKnockOut`, `to`). Une fois la réponse donnée, le mouvement se fait loin de l'instruction qui l'a demandé : la
destination `to` ne dit que la zone, pas l'extrémité de la Vie choisie par le joueur de l'effet ni la face imprimée.

## Décision

- `PendingKnockOut` porte deux champs de plus, `top` et `faceUp`, lus seulement quand `to` est la Vie : la carte arrive
  au-dessus (sinon au-dessous) de la Vie de son propriétaire, face visible (sinon cachée) — `3.10.2`, `3.10.2.1`.
- Chacun ne s'écrit dans l'état que vrai (`toArray()`), à la manière de `CardInstance::$faceUp` ; la relecture lève sur
  une autre valeur, et sur l'un des deux sans `to` à la Vie.
- Le mouvement reste celui d'un renvoi (`Move/MoveCard::inGame()`), suivi d'un placement dans la Vie
  (`Move/MoveCard::inLife()`).

## Conséquences

- Un état du Draft écrit avant cette fiche se relit tel quel : aucune des deux clefs n'y figure.
- Un renvoi vers la main ou le deck n'écrit rien de plus.

## Corps

Le K.O. en attente d'un renvoi à la Vie garde où la carte arrive et sous quelle face (`top`, `faceUp`), écrits
seulement vrais.

## Origine

Rédigé pour la fiche 3.6.27 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
et dans les docblocks de `Game/State/PendingKnockOut.php` (`#vers-la-vie`) et `Game/Resolve/LifeVerbForms.php`
(`#ajouter-a-la-vie`).
