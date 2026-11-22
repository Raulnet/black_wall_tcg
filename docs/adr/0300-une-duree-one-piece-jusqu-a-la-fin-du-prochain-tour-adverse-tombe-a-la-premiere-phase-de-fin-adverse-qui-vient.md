# ADR 0300 — Une durée One Piece « jusqu'à la fin du prochain tour adverse » tombe à la première phase de Fin adverse qui vient

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *le moteur doit gérer uine sorte de "LapTimer", example: à mon tour je joue la carte qui a un effect jusqu'as la fin du tour adverse, je finis mon tour, l'adversaire commence sont tour l'effect est tujours actif. Et à la fin de sont tours avant de me repasser la main, l'effect ce termine, au moment ou l'indicateur d'état du tours passe de "PRINCIPALE" à "FIN" c'est ici que le trigger de de fin de tour declenche la fin de l'effect* », puis « *A, la première phase de Fin adverse qui vient* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 11 du bilan), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP16-032`, `OP17-065` et `OP16-009` impriment « until the end of your opponent's next End Phase », `OP09-081` « until the
end of your opponent's next turn ». Aucune règle ne fait expirer ces durées. Le moteur en Draft les écrit par la lecture
littérale quand l'effet est produit pendant le tour de son joueur (fin à `6.6.1.3` du tour suivant) et saute l'effet
produit pendant le tour adverse, où « prochain » se lisait de deux façons : le tour en cours (lecture A) ou le tour
adverse d'après (lecture B).

## Décision

Le moteur tient un compteur de tours pour ces durées. L'effet posé pendant le tour de son joueur reste actif pendant le
tour adverse et prend fin dans la phase de Fin de ce tour, avant que l'adversaire rende la main.

Lecture **A** pour l'effet produit pendant le tour adverse : il prend fin à **la première phase de Fin adverse qui
vient**, celle du tour en cours.

## Conséquences

- L'effet produit pendant le tour adverse n'est plus sauté : il prend fin à la phase de Fin du tour en cours.
- Lecture de Fable : la réponse vaut pour les deux formules, « next End Phase » et « next turn ».
- Lecture de Fable, dite à Raulnet et non contredite : dans la phase de Fin, l'effet tombe à `6.6.1.3`, après les effets
  `[End of Your Turn]` (`6.6.1.1`), et non à l'entrée dans la phase.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
