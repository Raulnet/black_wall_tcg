# ADR 0318 — Lilith `P-118` : le coût imprimé après la virgule borne les deux descriptions jointes par « or »

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, le coût borne les deux il  y à le mots OR, donc c'est sois Egghead, sois un personnage avec un Trigger* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.29-les-cartes-entrees-le-22-novembre.md` (la question enregistrée)

## Contexte

`P-118` imprime « play up to 1 {Egghead} type Character card or Character card with a [Trigger], with a cost of 5 or less
from your hand ». La FAQ officielle n'a aucune entrée pour la carte. Le coût pouvait borner les deux descriptions
(lecture A, écrite par la fiche E4/5.1.29 par analogie avec l'[ADR 0268](0268-une-precision-imprimee-une-fois-one-piece-vaut-pour-tous-les-groupes-qu-elle-accompagne.md))
ou la seule « Character card with a [Trigger] » (lecture B, comme l'[ADR 0278](0278-le-cout-apres-don-cards-or-characters-one-piece-ne-borne-que-les-personnages.md),
dont la phrase n'a pas de virgule).

## Décision

Lecture **A** : le coût de 5 ou moins **borne les deux descriptions**. Le « or » donne le choix : soit un Personnage
{Egghead}, soit un Personnage avec un [Trigger] ; l'un comme l'autre de coût 5 ou moins.

## Conséquences

- L'artefact de `P-118` ne change pas : la lecture écrite par la 5.1.29 est confirmée.
- Un Personnage {Egghead} de coût supérieur à 5 ne peut pas être joué par cet effet.
