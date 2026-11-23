# ADR 0338 — Un remplacement One Piece appliqué une fois garde tous les Personnages qui quittent le terrain ensemble

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0337 → 0339), sur le livrable de la fiche
et la FAQ officielle
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md`

## Contexte

Le moteur en Draft demandait un remplacement de K.O. ou de départ du terrain Personnage par Personnage : « K.O. up to 2
… » posait la question pour le premier, puis pour le second (`PendingKnockOut::$then`). La FAQ officielle répond le
contraire : « If 2 of my Characters with a type including "Red-Haired Pirates" would leave the field at the same time, do
I have to rest 2 cards? — No. In this case, rest 1 of your cards, and neither Character leaves the field. » (`qa_op17`,
`OP17-021`) ; « you can either choose to rest two of your cards to keep both Characters on the field, or do nothing and
let your opponent remove both Characters from the field » (`faq_op15-eb04`, `OP15-035`) ; « you may keep both of the
targeted {Sky Island} type Characters … by adding 1 card from the top of your Life cards to your hand » (`faq_op15-eb04`,
`OP15-098`).

## Décision

Les Personnages qu'une même instruction met K.O. ou renvoie quittent le terrain **en même temps**. Un remplacement
appliqué pour le premier garde aussi chacun des suivants qu'il pouvait remplacer, sans autre demande ; ce qu'il pouvait
remplacer se lit sur l'état d'avant son action.

## Conséquences

- `Resolve/ReplacementAnswer` retire de `PendingKnockOut::$then` les Personnages que le remplacement appliqué couvre,
  avant de faire son action.
- Refusé pour le premier, le remplacement est encore demandé pour le suivant : la FAQ ne dit pas qu'un refus vaut pour
  tous, et la question est enregistrée dans la fiche.
- La carte qui imprime le remplacement peut être l'une de celles que son action désigne : la réponse nomme chaque
  identité une fois (`KoReplacements::named()`).

## Corps

Un remplacement appliqué une fois garde tous les Personnages qui quittent le terrain ensemble et qu'il pouvait remplacer.

## Origine

Rédigé pour la fiche 3.6.21, sur la FAQ officielle (`qa_op17`, `faq_op15-eb04`) ; la doctrine courante est dans
`src/Plugin/OnePieceCardGame/document/engine/README.md` (`#une-fois-pour-tous`).
