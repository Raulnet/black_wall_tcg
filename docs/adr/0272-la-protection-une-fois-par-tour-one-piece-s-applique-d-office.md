# ADR 0272 — « Once per turn, this Character cannot be K.O.'d » One Piece s'applique d'office au premier K.O.

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *A, d'office* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `once_per_turn_protection`, montée du schéma)

## Contexte

`OP10-118` imprime « Once per turn, this Character cannot be K.O.'d by your opponent's effects. » La protection pouvait
s'appliquer d'office au premier effet adverse du tour qui mettrait ce Personnage K.O. (lecture A), ou au choix de son
contrôleur, qui la garderait pour un K.O. suivant (lecture B). La carte n'imprime ni « may » ni « instead ».

## Décision

Lecture **A** : la protection s'applique **d'office**. Le premier effet adverse du tour qui mettrait ce Personnage K.O. ne
le met pas K.O., et la protection est alors consommée pour ce tour.

## Conséquences

- Un second effet adverse du même tour met le Personnage K.O.
- Le contrôleur ne peut pas laisser passer le premier K.O. pour garder la protection.
- Le moteur applique une règle et ne demande rien au siège : aucune décision n'est journalisée.
- L'artefact porte une limite « une fois par tour » sur l'interdiction, sans drapeau facultatif.
