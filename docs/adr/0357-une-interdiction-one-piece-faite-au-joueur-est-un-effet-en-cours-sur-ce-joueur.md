# ADR 0357 — Une interdiction One Piece faite au joueur est un effet en cours sur ce joueur

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0356 → 0358), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.27-l-origine-que-l-artefact-dit-deja.md`

## Contexte

« Then, you cannot play Character cards during this turn » (`OP14-024`), « you cannot add Life cards to your hand using
your own effects during this turn » (`OP02-004`) : une interdiction dont l'acteur est le joueur de l'effet
(`self_player`), qui ne désigne aucune carte. Le cadrage demande de l'écrire si la forme voisine existe au moteur : elle
existe, c'est la forme `player` de `Resolve/BlockProhibitions` — un effet en cours `cannot` posé sur un joueur
(`ActiveEffect::$player`). La FAQ fixe ce qu'elles couvrent : jouer un Personnage par un autre effet est interdit aussi
(`qa_op14_eb04`) ; un coût « You may add 1 card from the top of your Life cards to your hand: » ne peut plus être payé
(`qa_op02`).

## Décision

- Les deux interdictions sont des effets en cours `cannot` sur le joueur de l'effet, nommés `play_character` et
  `add_life` (`Resolve/PlayerProhibitions`), pour la durée imprimée (`EffectDuration`).
- `play_character` est lu là où un Personnage se joue : l'offre et l'applicateur de la phase principale
  (`Play/PlayCardSource`, `Play/PlayApplier`), et `PlayByEffect`, « play this card » d'un `[Déclenchement]` compris.
- `add_life` est lu là où un effet du joueur ajoute une carte de sa Vie à sa main : l'instruction (`Verbs`), le coût
  (`Cost/CostPlan`, non payable), l'action d'un remplacement (`ReplacementActions`). Le dégât est la règle, pas un
  effet : il n'est pas concerné.
- Une interdiction filtrée (« Character cards with a base cost of 7 or more ») n'est pas écrite : l'effet en cours nomme
  ce qu'il interdit et ne porte pas de filtre. Elle reste un manque de cause moteur, nommé.

## Conséquences

- Deux noms de plus dans le vocabulaire des effets en cours de l'état, à côté de `block`.
- Les trois cartes à interdiction filtrée (`OP12-030`, `OP13-023`, `OP13-118`) attendent une forme qui porte le
  filtre.

## Corps

« You cannot play Character cards », « you cannot add Life cards to your hand using your own effects » sont des effets
en cours `cannot` sur le joueur de l'effet (`play_character`, `add_life`), lus là où l'acte se fait.

## Origine

Rédigé pour la fiche 3.6.27 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#interdiction-au-joueur`) et dans le docblock de `Game/Resolve/PlayerProhibitions.php` (`#les-formes`).
