# ADR 0278 — « DON!! cards or Characters with a cost of 4 or less » One Piece : le coût ne borne que les Personnages

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, le coût ne borne que les Personnages* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `alternative_in_group`, montée du schéma)

## Contexte

`EB03-061` imprime « Then, rest up to 1 of your opponent's DON!! cards or Characters with a cost of 4 or less. » ;
`OP06-020`, `OP09-036` et `ST26-002` portent la même forme. Une carte DON!! n'a pas de coût.
L'[ADR 0268](0268-une-precision-imprimee-une-fois-one-piece-vaut-pour-tous-les-groupes-qu-elle-accompagne.md) dit qu'une
précision imprimée une fois vaut pour tous les groupes qu'elle accompagne ; appliquée mot pour mot, elle bornerait aussi
les DON!! (lecture B), et aucune DON!! ne pourrait alors être choisie.

## Décision

Lecture **A** : « with a cost of 4 or less » ne borne que les **Personnages**. Toute DON!! adverse que le verbe peut
toucher est un choix.

## Conséquences

- Face à un adversaire qui n'a que des Personnages de coût 5 ou plus, le joueur épuise une DON!! adverse.
- L'artefact porte le filtre de coût sur la seule catégorie Personnage du groupe, ce que le schéma 1.8 n'écrit pas.
- Lecture de Fable : c'est une borne de l'ADR 0268 — une précision ne vaut pas pour un groupe qui ne peut pas la porter.
