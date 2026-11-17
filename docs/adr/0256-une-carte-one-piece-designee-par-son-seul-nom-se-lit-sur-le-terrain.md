# ADR 0256 — Une carte One Piece désignée par son seul nom se lit sur le terrain

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, c'est çà Antlerkov doit être sur le terrain* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP16-025` imprime « [When Attacking] If you have [Antlerkov], play up to 1 Character card with a cost of 2 or less from
your hand. », et `OP16-029` son miroir. Le texte désigne une carte par son seul nom, sans zone. Le règlement dit quelles
cartes « [X] » désigne (`2.1.2`), jamais où elles se trouvent. Le moteur en Draft sautait ces effets avec la question
pour manque (fiche E5/3.6.7).

## Décision

« Avoir [nom] » veut dire avoir cette carte **sur le terrain**. Une carte en main, dans le deck ou dans la Défausse ne
satisfait pas la condition.

## Conséquences

- La règle vaut pour toute condition « if you have [nom] » dont le sélecteur n'est fait que d'un nom, pas pour une
  paire de cartes.
- Lecture de Fable, annoncée à Raulnet et non contestée : la même forme comme CIBLE (« Up to 1 of your [nom] gains … »)
  se lit aussi sur le terrain.
