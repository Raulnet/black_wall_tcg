# ADR 0290 — Un Événement One Piece dont le coût « You may » de l'effet ne peut pas être réglé reste offert

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, offert* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.14-le-cout-avant-le-si.md` (la question enregistrée)

## Contexte

`OP17-098` imprime « [Main] You may rest 6 of your DON!! cards: If there is a Character with a cost of 12 or more, K.O. up
to 2 … ». Quand le joueur peut payer le coût de la carte mais n'a pas 6 DON!! actives, le moteur en Draft offre de jouer
l'Événement pour son seul coût de carte : il va à la Défausse et son effet ne s'active pas (`8.3.1.3`). L'autre lecture ne
l'offrait pas. Dans les 70 parties mesurées, le CPU l'a joué 6 fois ainsi.

## Décision

Lecture **A** : l'Événement reste **offert**. Il se joue pour son coût de carte, et son effet ne s'active pas.

## Conséquences

- Le moteur ne change pas : c'est la lecture qu'il écrit déjà.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
- Lecture de Fable : qu'un siège CPU joue cette carte pour rien est un défaut de sa politique de décision, pas de la
  règle.
