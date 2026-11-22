# ADR 0319 — `[Fin de votre tour]` One Piece s'ouvre une fois par effet ; les instructions différées se résolvent après

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (le cadrage tranche d'avance qu'une capacité se lit par sa règle, et la
FAQ officielle avant une question) ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md`

## Contexte

La place `6.6.1.1` (« Les effets "Fin de votre tour" sont activés ») ne recevait que les instructions différées « à la
fin de ce tour » (fiche 3.6.15), toutes ouvertes ensemble et ordonnées par leur joueur. La fenêtre `[Fin de votre tour]`
(`10.2.7.1`) y entre maintenant. Trois points ne sont pas écrits en toutes lettres : ce que veut dire « une seule fois »
(`6.6.1.1.1`) quand la phase de Fin revient à `6.6.1.1` (`6.6.1.4` : « quand il n'y a aucun effet "Fin de votre tour"
pour lesquels les conditions n'ont pas encore été remplies ») ; si une instruction différée et un `[Fin de votre tour]`
du même joueur s'ordonnent librement entre eux ; et à quel moment, par rapport à `6.6.1.2`.

La FAQ officielle tranche le deuxième point : « this [On Play] effect will set 1 of your DON!! cards as active after all
of your [End of Your Turn] effects have activated and resolved » (`qa_st-23-28`, X.Drake, une instruction « … at the end
of this turn »), et le troisième : un `[Fin de votre tour]` s'active « before the power returns to normal »
(`qa_op10`, Sugar).

## Décision

- **Une seule fois, par effet et par carte** : chaque effet `[Fin de votre tour]` ouvert est retenu pour le tour ; la
  phase de Fin, revenue à `6.6.1.1` une fois la file vide, n'ouvre que ceux qui ne l'ont pas été — ceux d'une carte
  arrivée pendant la phase de Fin, ou revenue sur le terrain (une nouvelle carte, `3.1.6`).
- **Les instructions différées après** : elles n'entrent dans la file qu'une fois qu'aucun `[Fin de votre tour]` ne
  reste à ouvrir, celles du joueur actif d'abord ; elles ne forment jamais un groupe avec un `[Fin de votre tour]`.
- **Avant `6.6.1.2`** : les effets « pour tout le tour » tombent une fois ces deux files résolues.

## Conséquences

- La mémoire est celle de `[Une fois par tour]` (`EffectResolution::$activated`), sous une clef propre
  (`end_of_your_turn:{effet}`) : oubliée avec le tour, et pour une carte qui quitte le terrain.
- Plusieurs `[Fin de votre tour]` d'un même joueur forment un groupe que ce joueur ordonne (ADR 0296, 0311) ; plusieurs
  instructions différées d'un même joueur aussi, entre elles.
- La lecture de la fiche 3.6.15 (« plusieurs d'un même joueur ensemble attendent en groupe ») reste vraie pour les
  instructions différées entre elles.

## Corps

À la phase de Fin, les effets `[Fin de votre tour]` du joueur actif s'ouvrent d'abord, chacun une seule fois dans le
tour ; quand la phase revient à l'activation des effets « Fin de votre tour », seuls ceux qui ne se sont pas encore
ouverts s'ouvrent. Les instructions différées « à la fin de ce tour » se résolvent ensuite, une fois tous les
`[Fin de votre tour]` activés et résolus, comme le dit la FAQ officielle. Les effets « pour tout le tour » ne tombent
qu'après.

## Origine

Rédigé pour la fiche 3.6.18, sur la FAQ officielle (`qa_st-23-28`, `qa_op10`) ; la doctrine courante est dans
`src/Plugin/OnePieceCardGame/document/engine/README.md` (`#fin-de-votre-tour`).
