# ADR 0320 — Un effet One Piece qui renvoie une carte du terrain est sauté devant une protection de `leave` en jeu

**Date** : 2026-11-23
**Statut** : remplacée par ADR 0331
**Décideur** : Fable, sur délégation de Raulnet (E5-8, « en entier ou pas du tout ») ; forme rédigée par l'agent de la
task
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md`

## Contexte

Le verbe `return` fait quitter le terrain à un Personnage ou à un Lieu (vers la main ou le dessous du deck de son
propriétaire). Des effets en jeu protègent une carte de quitter le terrain : « cannot be removed from the field by your
opponent's effects » (prédicat `cannot`, verbe `leave`), « If … would be removed from the field …, … instead »
(remplacement de `leave`). `Resolve/KoGuards` les lit et les applique **au K.O.** (`4.11.2` : un K.O. quitte le
terrain), et `Interference` ne les compte donc jamais comme un manque. Un renvoi n'est pas un K.O. : rien ne les
appliquait à lui.

## Décision

Un effet qui renvoie une carte **du terrain** est **sauté**, avec un manque nommé, tant qu'une protection de `leave` en
jeu — lue ou non — peut concerner une carte quittant le terrain par un effet de ce joueur (`KoGuards::mayAlterLeaving()`,
lu par `Interference` sur le verbe dérivé `leave` qu'`EffectCheck::verbs()` ajoute après un tel `return`). Un renvoi de
DON!! ou des cartes regardées d'un `look_at` n'est pas concerné. Un renvoi n'ouvre aucune fenêtre de K.O.

## Conséquences

- Aucun renvoi n'est exécuté à tort contre une protection : l'effet attend qu'une task applique la protection au renvoi
  comme au K.O. (l'interdiction : l'action impossible, `1.3.3` ; le remplacement : la demande de `8.1.3.4`).
- Le manque se lit dans `onepiece:game:skipped` (« protection `… leave` en jeu, et un effet qui renvoie une carte du
  terrain », ou la forme non lue de la protection), jamais dans le registre statique, qui ne joue pas de partie.

## Corps

Tant que le moteur n'applique une protection contre le fait de quitter le terrain qu'au K.O., un effet qui renvoie une
carte du terrain dans une main ou un deck est sauté quand une telle protection en jeu peut le concerner ; le saut nomme
la protection. Un renvoi de DON!! ou de cartes regardées n'est pas concerné, et un renvoi n'est jamais un K.O.

## Origine

Rédigé pour la fiche 3.6.18 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#verbes-du-terrain`).
