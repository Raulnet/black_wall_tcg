# ADR 0227 — Le schéma `CardAst` de One Piece monte en 1.8

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour la montée 1.8* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.5-la-montee-1-8.md`

## Contexte

Après la montée 1.7 ([ADR 0226](0226-le-schema-cardast-one-piece-monte-en-1-7-cinq-familles.md)), trois cartes des
quatre decks en place gardent un texte que le schéma ne porte pas, et le moteur reconnaît une fenêtre déclarée en
relisant des mots. La [fiche 5.1.4](../tasks/one-piece/E4-compilateur/5.1.4-les-quatre-dernieres-cartes-des-decks.md)
propose une montée, famille par famille, avec une carte, le champ, sa règle et le nombre de cartes du corpus. Elle a
été présentée à Raulnet : quatre familles avec un avis favorable, une que l'agent proposait de laisser de côté parce
qu'elle ne touche que deux cartes.

## Décision

Le schéma monte en **1.8** :

1. **une somme sur la sélection** — « with a total cost of 4 or less » : `Selector.total` ; règle `8.4.4` ;
2. **une condition de tour dans une clause** — « if it is your opponent's turn » : `ConditionLeaf.turn`
   (`your_turn`, `opponents_turn`) ; règles `10.2.11.1`, `10.2.12.1` ;
3. **l'écart entre deux comptes** — « at least 6 less than the number on your opponent's field » : `Count.offset` ;
   règle `1.3.6` ;
4. **la marque d'une fenêtre déclarée** — « This effect can be activated when … » : `Window.declared` ; règle
   `8.1.3.1.1`, [ADR 0257](0257-un-effet-one-piece-qui-peut-etre-active-quand-est-une-action-facultative.md) ;
5. **une instruction différée et une répétition** — « at the end of this turn, return … until you have the same number
   … » : `Instruction.window` et `Instruction.until` ; règles `6.6.1.1`, `10.2.7.1`, `1.3.2`.

La cinquième famille entre dans la montée malgré l'avis de la laisser nommée : c'est une décision de Fable, prise sur
la règle de travail de Raulnet (avancer par Set et par noyau, sans écarter une carte parce qu'elle est moins rentable) —
elle porte une carte des decks en place.

## Conséquences

- Le schéma de One Piece est séparé de celui de Riftbound : la montée ne touche aucun autre jeu.
- Le moteur lit `Window.declared` dans la même livraison que la montée : une fenêtre qui porte un champ qu'il ne
  connaît pas serait refusée.
- Le sens de deux formes dépend de questions posées à Raulnet (la somme sans quantité imprimée ; « DON!! cards from
  your field ») : tant qu'elles ne sont pas tranchées, ces formes restent des restes nommés.
