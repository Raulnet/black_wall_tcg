# ADR 0452 — Le journal One Piece redit les puissances à l'échec d'une attaque et écrit le dégât du coup final

**Date** : 2026-11-27
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.33-les-lignes-du-journal-reprises-le-degat-les-puissances-le-nom-des-cartes.md`

## Contexte

La E5/4.33 a repris les lignes du journal ([ADR 0431](0431-le-journal-one-piece-ecrit-le-degat-puis-le-declenchement-active.md),
[ADR 0432](0432-le-journal-one-piece-donne-les-puissances-de-chaque-combat.md)) : chaque combat écrit d'abord une
ligne de puissances (`battle.clash`), puis son résultat. Elle a enregistré quatre questions de forme, l'option A de
chacune écrite dans le code.

## Décision

1. **Le dégât d'un `[Déclenchement]` activé s'écrit au rang de la réponse**, avec la ligne du déclenchement (A, écrit).
2. **« L'attaque échoue » redit les puissances** (B) : « 5000 contre 6000 » puis « L'attaque échoue (5000 contre
   6000) ». Le code porte A : il est à reprendre.
3. **La ligne de puissances s'écrit « {attaque} contre {défense} » / « {attack} against {defense} »** (A, écrit).
4. **Le coup final écrit sa ligne de dégât** (B) : les puissances, le dégât au Leader, puis la victoire. Le code porte A,
   celui de la E5/4.28 : il est à reprendre.

## Conséquences

- `battle.failed` reprend ses paramètres `attack` et `defense`.
- Le rang du coup final écrit `battle.clash`, `battle.damage`, `game.victory`.
- Le correctif du nom des cartes ([ADR 0433](0433-une-carte-one-piece-porte-le-meme-nom-dans-le-panneau-et-dans-le-journal-dans-la-langue-de-la-page.md)),
  que la E5/4.33 a relevé sans le coder (il est dans le gabarit de la page), revient à une fiche d'écran.
