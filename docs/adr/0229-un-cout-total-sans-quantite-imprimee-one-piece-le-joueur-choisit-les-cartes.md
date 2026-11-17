# ADR 0229 — « Un coût total de N ou moins » sans quantité imprimée One Piece : le joueur choisit les cartes

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui A, le joueur choisit les personnages* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.5-la-montee-1-8.md`

## Contexte

`OP17-119` imprime « [On Play] K.O. your opponent's Characters with a total cost of 4 or less. ». Le schéma 1.8 porte
la somme par `Selector.total` ([ADR 0227](0227-le-schema-cardast-one-piece-monte-en-1-8.md)). Le texte n'imprime aucune
quantité : on pouvait lire que le joueur choisit des Personnages dont la somme des coûts tient dans le total, ou que
tous les Personnages adverses sont visés si leur somme tient dans le total.

## Décision

Le joueur **choisit** les Personnages : ceux qu'il désigne doivent avoir, ensemble, un coût total de 4 ou moins.

## Conséquences

- La cible est un choix du joueur de l'effet, borné par la somme et non par un nombre de cartes.
- Lecture de Fable, non tranchée par Raulnet : le joueur choisit librement dans la limite du total ; s'il peut ne
  désigner aucune carte alors que le texte ne dit pas « up to » reste une question enregistrée.
