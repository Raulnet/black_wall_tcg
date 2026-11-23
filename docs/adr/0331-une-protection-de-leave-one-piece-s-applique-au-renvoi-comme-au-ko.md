# ADR 0331 — Une protection de `leave` One Piece s'applique au renvoi d'une carte du terrain comme au K.O.

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0330 → 0332), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md`

## Contexte

L'[ADR 0320](0320-un-effet-one-piece-qui-renvoie-une-carte-du-terrain-est-saute-devant-une-protection-de-leave.md)
sautait un effet qui renvoie une carte du terrain (`return`, `place` au deck) tant qu'une protection de `leave` en jeu
pouvait le concerner, en attendant qu'une task l'applique au renvoi comme au K.O. La fiche 3.6.20 le demande :
l'interdiction rend le renvoi impossible (`1.3.3`), le remplacement pose sa demande (`8.1.3.4`).

## Décision

Un renvoi d'une carte du terrain par un effet passe par le même endroit que le K.O. (`Resolve/KnockOut::leaving()`) :
seules les protections de `leave` le concernent (un renvoi n'est pas un K.O., `10.2.1.3`, donc « cannot be K.O.'d » ne
le concerne pas). Interdit, il n'a pas lieu ; remplaçable, le joueur du remplacement est demandé, le renvoi en attente
dans l'état (`PendingKnockOut::$to`, la zone de destination) ; refusé ou sans protection, la carte va à sa destination,
sans aucune fenêtre de K.O. Un effet qui renvoie n'est plus sauté que devant une protection que le moteur ne lit pas.
Cet ADR remplace l'ADR 0320.

## Conséquences

- Les cartes suivantes d'une même instruction (« return up to 2 ») attendent avec la première, comme au K.O.
- Un Lieu renvoyé ne lit aucune protection : aucune n'en nomme un.
- Le manque « protection … en jeu, et un effet qui renvoie une carte du terrain » disparaît ; seule la forme non lue
  d'une protection se nomme encore.

## Corps

Un renvoi d'une carte du terrain par un effet lit les protections de `leave` comme un K.O. : l'interdiction le rend
impossible, le remplacement le demande à son joueur, et aucune fenêtre de K.O. ne s'ouvre.

## Origine

Rédigé pour la fiche 3.6.20 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#remplacer-un-ko`).
