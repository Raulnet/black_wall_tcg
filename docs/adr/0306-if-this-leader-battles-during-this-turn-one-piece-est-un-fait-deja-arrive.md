# ADR 0306 — « If this Leader battles your opponent's Character during this turn » One Piece est un fait déjà arrivé

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, un fait déjà arrivé* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md` (question 1), à cadrer dans `docs/tasks/one-piece/E4-compilateur/`

## Contexte

`OP12-020` imprime « [DON!! x3] [Activate: Main] [Once Per Turn] If this Leader battles your opponent's Character during
this turn, set this Leader as active. Then, this Leader cannot attack your opponent's Characters with a base cost of 7 or
less during this turn. » Le présent « battles » avec « during this turn » se lit comme un fait passé du tour (lecture
A) ou comme un événement attendu que l'effet activé guette (lecture B). L'artefact laisse « during this turn » non lu.

## Décision

Lecture **A** : la condition est un **fait déjà arrivé** — ce Leader a combattu un Personnage adverse pendant ce tour.

## Conséquences

- L'AST écrit la condition comme un fait passé avec objet (`ConditionLeaf.past`), comme `OP15-002`, `OP16-100` et
  `ST33-004`.
- L'effet s'active après le combat ; sans combat contre un Personnage ce tour, son « si » de tête est faux et il n'est
  pas proposé (ADR 0263).
- La forme « if the selected Character attacks during this turn » (`ST21-003`, `ST01-016`, `OP07-057`, `OP12-077`),
  sous une interdiction, reste un événement attendu : cet ADR ne la touche pas.
