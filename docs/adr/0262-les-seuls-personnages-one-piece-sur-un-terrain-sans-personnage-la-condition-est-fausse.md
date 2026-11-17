# ADR 0262 — « Les seuls Personnages … » One Piece : sur un terrain sans Personnage, la condition est fausse

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Non ce n'est pas possible, la rêgle dit que tout les personnage doivent être de type impel down hors si
aucun personage, rien de remplsi la condition null == false* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md`

## Contexte

`OP16-022` imprime « [Activate: Main] [Once Per Turn] If the only Characters on your field are {Impel Down} type
Characters, set up to 2 of your DON!! cards as active. ». Les deux lectures ne diffèrent que sur un terrain sans aucun
Personnage : la condition y est vraie en logique pure (aucun Personnage n'est d'un autre type), fausse si elle demande
des Personnages qui la remplissent. Fable recommandait « vraie ». Le moteur en Draft ne proposait pas l'effet, avec la
question pour manque (fiche E5/3.6.7).

## Décision

La condition demande que **tous les Personnages soient** du type nommé : sans aucun Personnage, rien ne remplit la
condition, et elle est **fausse**. « null == false. »

## Conséquences

- « The only X … are Y » est vrai quand il existe au moins un X et que tous les X sont Y.
- La règle vaut pour toute condition de cette forme, pas pour une carte.
