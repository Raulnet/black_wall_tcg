# ADR 0305 — « Base power becomes the same as your opponent's Leader » One Piece copie la puissance actuelle du Leader

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Réponse officielle Bandai : le Personnage copie la puissance actuelle du Leader adverse, soit 7000, et non sa puissance imprimée de 5000.* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.27-les-formes-lisibles-sans-montee.md` (la question enregistrée)

## Contexte

`OP06-009` imprime « [When Attacking]/[On Block] [Once Per Turn] This Character's base power becomes the same as your
opponent's Leader until the start of your next turn. » ; `EB04-052` et `OP16-036` impriment la même phrase avec « during
this turn ». La carte ne dit pas quelle puissance du Leader est copiée : la puissance actuelle (lecture A, écrite en
attendant) ou la puissance de base (lecture B).

## Décision

Lecture **A**, réponse officielle de Bandai : le Personnage copie la **puissance actuelle** du Leader adverse. Un Leader
imprimé à 5000 qui porte 2 DON!! vaut 7000 : la puissance de base du Personnage devient 7000.

## Conséquences

- L'AST ne change pas : les trois cartes portent déjà la puissance courante du Leader comme valeur.
- La lecture n'est plus provisoire.
- Lecture de Fable : la valeur est prise une fois, quand l'effet se résout.
