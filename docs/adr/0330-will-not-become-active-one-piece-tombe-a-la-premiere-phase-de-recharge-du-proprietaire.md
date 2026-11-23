# ADR 0330 — « Will not become active in your opponent's next Refresh Phase » One Piece tombe à la première phase de Recharge du propriétaire

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0330 → 0332)
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md`

## Contexte

Vingt-six cartes impriment « Up to 1 of your opponent's rested Characters will not become active in your opponent's
next Refresh Phase » (prédicat `will_not`, `state: active`, un `phase` et non une `duration`). `6.2.4` redresse toute
carte épuisée du joueur actif ; aucune durée du dictionnaire (`durations.json`) ne dit « jusqu'à la prochaine phase de
Recharge de ce joueur », et l'effet en cours du moteur (`State/ActiveEffect`) porte le siège dont c'est l'effet, pas
celui dont la Recharge compte.

## Décision

L'instruction laisse un effet en cours `cannot` de nom `set_active` sur les cartes désignées, d'une durée propre au
moteur, `next_refresh_phase` (règle `6.2.4`), qui n'est pas une durée du dictionnaire. La **première phase de Recharge du
propriétaire de ces cartes qui vient** ne les redresse pas, et l'effet prend fin sur elles à cet endroit — quel que soit
le tour pendant lequel il a été produit. Il tombe aussi quand sa carte quitte le terrain (`3.1.6`).

## Conséquences

- Une carte désignée pendant le tour de son adversaire reste épuisée à la Recharge qui ouvre son tour suivant, puis se
  redresse à la suivante ; désignée pendant son propre tour (« … in your next Refresh Phase »), de même.
- La forme lue : une cible du terrain (`FieldTargets`), la phase `refresh_phase` du côté que la cible fixe (`opponents` ou
  `your`) ou sans côté. Une carte DON!! désignée, une phase des deux côtés (`plus`, un permanent) ou une quantité
  `up_to_total_n` restent des manques nommés.
- Le test d'égalité des durées avec le dictionnaire nomme `next_refresh_phase` comme la seule durée hors dictionnaire.

## Corps

« … will not become active in … next Refresh Phase » est un effet en cours `cannot set_active` qui dure jusqu'à la
première phase de Recharge du propriétaire de ses cartes : `6.2.4` ne les redresse pas, puis l'effet prend fin sur
elles.

## Origine

Rédigé pour la fiche 3.6.20 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#ne-se-redresse-pas`).
