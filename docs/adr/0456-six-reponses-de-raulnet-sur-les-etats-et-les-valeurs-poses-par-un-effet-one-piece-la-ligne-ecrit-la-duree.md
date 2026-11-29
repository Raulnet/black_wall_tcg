# ADR 0456 — Six réponses de Raulnet sur les états et les valeurs posés par un effet One Piece : la ligne écrit la durée

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.21-les-etats-et-les-valeurs-poses-par-un-effet-leurs-mouvements-et-leurs-lignes.md`

## Contexte

La E5/4.21 a enregistré six questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option B de la première et l'option A des cinq autres.

1. **La ligne de journal d'une valeur ou d'un état posé écrit sa durée** (« … jusqu'à la fin du tour ») : un trou
   `{until}` dans les gabarits et un libellé par durée. L'écrit (la valeur seule) est à reprendre.
2. **Les dix gabarits et les quatorze libellés sont validés tels qu'écrits.**
3. **Un effet sur un joueur est servi sur le joueur** : `mark` et `expire` portent `player` et `cards: []`.
4. **Une instruction différée est servie par un `mark` `deferred`, sans ligne de journal.**
5. **Le `[Une fois par tour]` utilisé est servi dans tous les rangs**, `partial` compris.
6. **`expire` est coupé par ce qui tombe** : un par siège et par `modifies`.

## Conséquences

- Le point 1 demande une reprise du moteur, qui fait l'objet d'une fiche insérée, E5/4.21.1.
- Le point 3 demande à l'écran une marque sur un joueur, à dessiner à la E6/4.14.
- Rien à reprendre pour les points 2, 4, 5 et 6.
