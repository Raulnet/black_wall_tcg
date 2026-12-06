# ADR 0621 — Une condition de Leader à moitié lue entre au graphe par sa part lue

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/1.1-le-vocabulaire-des-clefs-d-interaction-one-piece.md`

## Contexte

Doute enregistré par la one-piece E8/1.1 sur Wire (OP09-017) : « If your Leader has 7000 power or more and the {Kid Pirates} type » mêle une forme que le KPI `leader_conditions` lit, le type du Leader, et une qu'il ne lit pas, sa puissance. Fable a donné les deux lectures sans recommandation : A, toute la condition est « non lue » et reste hors du graphe ; B, la part de type entre au graphe comme condition de Leader, et seule la puissance est nommée à part comme non lue.

## Décision

Raulnet, le 2026-12-06 : « B — la part de type entre au graphe ».

## Conséquences

- Pour Wire (OP09-017), la part de type de la condition entre au graphe d'interaction comme condition de Leader ; la part de puissance est nommée à part comme non lue.
- Lecture de Fable, marquée comme telle : la même lecture vaut pour toute condition de Leader qui mêle une forme lue et une forme non lue ; le graphe ne dit pas pour autant la condition remplie en entier, la part non lue reste visible avec la clef. Le KPI `leader_conditions` ne change pas.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
