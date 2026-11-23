# ADR 0352 — Le schéma `CardAst` de One Piece monte en 1.10

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« Montée pour les cinq ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.31-la-montee-1-10.md`

## Contexte

La [fiche 5.1.30](../tasks/one-piece/E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md) a relevé 30 cartes
que le schéma 1.9 ne peut pas écrire, en cinq familles, avec pour chacune le champ qui manque et ce que le moteur en
ferait. Pour trois d'entre elles (`alternative_zone`, `alternative_recipient`, `coordinated_actor`) une écriture sans
champ existait aussi, par deux options recopiées ; pour `alternative_zone`, elle ne permet pas de prendre des cartes
dans les deux zones à la fois, ce que la FAQ de `ST13-003` autorise (« add 1 card from my hand and 1 card from my trash
(a total of 2 cards) … Yes, you can »). Les deux branches ont été présentées à Raulnet le 2026-11-23.

## Décision

Le schéma monte en **1.10**, avec un champ pour chacune des cinq familles, et aucune écriture par options recopiées :

1. `alternative_zone` (21 cartes) — une origine ou une destination qui est une alternative de zones (« from your hand
   or trash », « to the owner's hand or the bottom of their deck ») ;
2. `alternative_recipient` (4 cartes) — une alternative de destinataires, chacun avec sa quantité et son filtre ;
3. `battle_partner` (3 cartes) — un renvoi à l'objet de l'événement d'une fenêtre (la carte que ce Personnage a
   combattue) ;
4. `coordinated_actor` (1 carte) — deux acteurs, chacun sur ses cartes ;
5. `given_don_count` (1 carte) — la carte à laquelle les DON!! comptées sont données.

## Conséquences

- La montée dit ce qu'un artefact peut porter. Le moteur ne lit ces champs que par une task de E5 ; d'ici là, un effet
  qui en porte un reste sauté, avec un manque nommé.
- Le nom d'un champ peut changer s'il se lit mieux dans le schéma tel qu'il est, pas ce qu'il porte.
- Le schéma de One Piece est séparé de celui de Riftbound : la montée ne touche aucun autre jeu.

## Corps

Le schéma `CardAst` de One Piece monte en 1.10 : zone alternative, destinataire alternatif, objet de l'événement d'une
fenêtre, deux acteurs, carte à laquelle les DON!! sont données.

## Origine

Réponse de Raulnet du 2026-11-23 à la proposition de montée de la fiche E4/5.1.30.
