# ADR 0253 — Une puissance ou un coût One Piece imprimé « - » vaut zéro

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *oui - === 0* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.1.1-le-tiret-vaut-zero.md`

## Contexte

Le corpus porte des cartes sans valeur de puissance ou de coût : la liste officielle imprime « - ». Dans les listes en
place, sept Personnages n'ont pas de puissance (`EB05-056`, `EB05-057`, `OP09-089`, `OP09-090`, `OP09-106`, `OP16-034`,
`OP16-049`) et deux Événements n'ont pas de coût (`OP06-115`, `OP15-078`). Le règlement dit qu'un Personnage a une
puissance (`2.6.2`) et qu'un Événement a un coût (`2.7.5`), sans parler de « - ».

Le moteur en Draft ne supposait rien : un Personnage sans puissance n'attaquait pas, n'était ni cible ni bloqueur, et
ne tenait aucun filtre de puissance (`Battle/UnknownPowers`) ; un Événement sans coût n'était jamais offert, ni joué ni
en Contre (`Play/UnknownCosts`).

## Décision

« - » vaut **zéro**, pour la puissance comme pour le coût.

## Conséquences

- Les deux restrictions provisoires du moteur tombent : ces Personnages combattent à 0 et se lisent à 0 dans un filtre
  de puissance ; ces Événements se jouent sans épuiser de DON!! et se lisent à 0 dans un filtre de coût.
- Le coût que le texte d'un effet imprime (« You may trash 1 card from your hand: … », `DON!! −2:`) reste dû comme tout
  coût d'effet.
- Le corpus n'est pas réécrit : la valeur absente reste absente dans `Cards/*.json`, et c'est sa lecture qui vaut zéro.
