# ADR 0268 — Une précision imprimée une fois One Piece vaut pour tous les groupes qu'elle accompagne

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui reponse A* », à la question de principe posée sur six cartes) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md`

## Contexte

Plusieurs cartes nomment deux ou trois groupes, ou deux actions, puis impriment une précision une seule fois, sans
virgule qui dise à quoi elle se rapporte : un complément de coût (`OP09-046`, « … {Cross Guild} type Character card or
Character card with a type including "Baroque Works" with a cost of 5 or less »), une source (`OP14-084`, « … and up to 1
Character card … from your trash »), les deux à la fois pour trois groupes (`OP16-105`), une relative (`OP13-064`,
« Your Leader and all of your Characters that do not have a type including "Roger Pirates" »), un compte (`EB04-048`,
« +1000 power and +2 cost for every 5 cards in your trash »), ou, devant, un possessif et un état (`OP07-059`, « your
opponent's rested Leader and up to 1 Character card »). Raulnet avait déjà tranché le cas où la précision est entre
virgules ([ADR 0228](0228-un-complement-entre-virgules-apres-deux-descriptions-one-piece-vaut-pour-les-deux.md)).

## Décision

La précision imprimée une fois vaut pour **tous** les groupes, ou toutes les actions, qu'elle accompagne — avec ou sans
virgule, qu'elle soit placée après ou devant.

## Conséquences

- Les six cartes présentées se lisent ainsi : les deux Personnages de `OP09-046` coûtent 5 ou moins ; les deux de
  `OP14-084` et les trois de `OP16-105` viennent de la Défausse, ces trois-là au coût de 4 ou moins ; un Leader « Roger
  Pirates » garde ses effets sous `OP13-064` ; les deux bonus de `EB04-048` se comptent par tranche de cinq cartes ; le
  Personnage de `OP07-059` est un Personnage adverse épuisé.
- Les familles `trailing_complement`, `shared_source`, `shared_relative`, `shared_count` et la question du possessif
  devant deux sélections n'attendent plus de réponse.
- Une carte dont le texte borne expressément un seul groupe (un complément accolé à un nom et suivi d'un autre groupe
  qui porte le sien) garde ce que son texte imprime.
