# ADR 0367 — La fenêtre One Piece « deals damage to your opponent's Life » s'ouvre au dernier dégât d'une `[Double attaque]`

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.29
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.29-le-corpus-entier-neuvieme-lot.md`

## Contexte

`OP03-041` : « [DON!! x1] When this Character's attack deals damage to your opponent's Life, you may trash 7 cards from
the top of your deck. » La FAQ (`qa_op03`, `OP03-043`) dit que l'effet s'active **une fois** pour 2 dégâts, après que
l'adversaire a vérifié sa Vie et avant son `[Déclenchement]` ; elle ne dit pas lequel des deux dégâts l'ouvre.

Deux lectures étaient posées : **A** — au dernier dégât : le premier dégât prend sa carte de Vie et traite son
`[Déclenchement]`, le second prend la sienne, puis l'effet, puis le second `[Déclenchement]` ; **B** — au premier dégât,
et le second n'ouvre rien.

## Décision

Lecture **A**. Avec `[Double attaque]`, la fenêtre s'ouvre une fois, au dernier dégât.

## Conséquences

- Le moteur fait déjà cela (`Resolve/DamageEvents`, `Battle::$checked`) : aucun code ne change.
- La question 1 de la fiche E5/3.6.29 est close.

## Corps

La fenêtre « deals damage to your opponent's Life » s'ouvre une fois, au dernier dégât d'une `[Double attaque]`.

## Origine

Réponse de Raulnet du 2026-11-23 à la question 1 de la fiche E5/3.6.29.
