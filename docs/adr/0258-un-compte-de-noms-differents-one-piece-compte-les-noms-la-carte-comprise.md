# ADR 0258 — Un compte de « noms de carte différents » One Piece compte les noms, la carte comprise

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui A luffy ce compte lui même* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP16-034` imprime « [DON!! x1] [Your Turn] This Character gains +1000 power for each of your Characters with a
different card name. ». Le schéma 1.7 porte ce compte par `Count.distinct: card_name`
([ADR 0226](0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md)). Le texte ne dit pas « différent de quoi » :
on peut compter les noms différents présents, ou les Personnages dont le nom n'est pas celui de la carte. Les deux
lectures divergent dès qu'un nom se répète. Le moteur en Draft laissait l'effet sauté avec la question.

## Décision

On compte les **noms** : un par nom de carte différent parmi les Personnages du joueur. La carte qui porte l'effet est
l'un de ces Personnages et **se compte elle-même**.

## Conséquences

- Seule sur le terrain, la carte compte un nom ; trois autres Personnages de même nom en ajoutent un, pas trois.
- Deux cartes de même nom que la carte ne comptent qu'une fois, avec elle.
