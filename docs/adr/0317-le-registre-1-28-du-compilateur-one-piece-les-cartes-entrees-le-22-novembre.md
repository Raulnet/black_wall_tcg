# ADR 0317 — Le registre 1.28 du compilateur One Piece : les cartes entrées le 22 novembre

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.29-les-cartes-entrees-le-22-novembre.md`

## Contexte

Les fiches E1/4.1.2 et E1/4.1.3 ont fait entrer 60 cartes au corpus ; cinq d'entre elles, non lues, portaient des
restes `unnamed` au registre (`P-059`, `P-088`, `P-118`, `P-136`, `P-159`). La E4/5.1.29 les lit ou les range sans
montée de schéma (1.9). Quatre se rangent dans une famille existante ; l'une d'elles, `given_don_count`, dit dans sa
note qu'elle est lue, ce qui n'est plus vrai d'une carte. La règle 3 du découpage veut qu'un dictionnaire ne change que
par version et ADR.

## Décision

**Le registre `card-ledger.json` monte en 1.28**, avec son schéma `CardLedger.schema.json` : la note de
`given_don_count` dit ce que `P-159` attend — « If you have any DON!! cards given to your Leader », les DON!! données à
une carte que la condition nomme, qu'aucun champ d'un sélecteur ne porte ; la lire comme « your Leader has a DON!! card
given » réécrirait le sujet imprimé. Aucune famille n'entre ni ne sort.

Les autres dictionnaires ne changent pas : le lexique reste 1.31, le schéma `CardAst` 1.9.

## Conséquences

- `P-118` est lue (`ImperativeReader::alternativeComplement()`) : le complément imprimé après une virgule derrière un
  objet dont les descriptions sont jointes par `or` borne le groupe entier, comme la virgule derrière le dernier objet
  d'une série (ADR 0268). Aucun autre artefact du corpus ne change.
- `P-059` (`for_every`, `participle_anaphora`), `P-088` (`coordinated_subject`, la forme d'`EB04-055`), `P-136`
  (`alternative_recipient`, la forme d'`OP13-044`) et `P-159` (`given_don_count`) sont nommées par
  `Resources/Coverage/attributions.json` ; le registre revient à zéro reste `unnamed`.
- `instruction.md#precision-partagee` et `hors-sets-principaux.md#restes` portent la lecture et les restes.

## Corps

*(rédigé directement pour la E4/5.1.29, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.29-les-cartes-entrees-le-22-novembre.md`, section « Livrée ».
