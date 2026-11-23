# ADR 0345 — Un remplacement One Piece refusé pour un Personnage est encore demandé pour le suivant

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.21
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md`

## Contexte

`OP15-035` (Laboon) : « If your Character with 7000 base power or less would be removed from the field by your
opponent's effect, you may rest 2 of your cards instead. », mis devant « K.O. up to 2 of your opponent's Characters with
2000 base power or less » (`OP17-016`) qui désigne deux de ses Personnages. La FAQ (`faq_op15-eb04`) dit qu'une
application les garde tous les deux, « or do nothing and let your opponent remove both Characters from the field » ;
elle ne dit pas si refuser pour le premier laisse appliquer pour le second. L'ADR 0338 avait écrit la lecture A et
enregistré la question.

Deux lectures étaient posées : **A** — le refus vaut pour le premier, le joueur est encore demandé pour le second ;
**B** — la décision est une, refuser vaut pour tous ceux que le remplacement couvrait.

## Décision

Lecture **A**. Un remplacement refusé pour un Personnage est encore demandé pour le Personnage suivant de la même
instruction ; appliqué à ce moment, il garde ce Personnage et ceux qui le suivent (ADR 0338), pas celui pour lequel il
a été refusé.

## Conséquences

- Le moteur fait déjà cela (`Resolve/ReplacementAnswer`, `PendingKnockOut::$then`) : aucun code ne change.
- La question de la fiche E5/3.6.21 est close.

## Corps

Un remplacement refusé pour un Personnage est encore demandé pour le suivant.

## Origine

Réponse de Raulnet du 2026-11-23 à la question « Un remplacement refusé pour le premier de deux Personnages qui quittent
le terrain ensemble » de la fiche E5/3.6.21.
