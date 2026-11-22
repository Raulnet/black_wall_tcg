# ADR 0282 — Le registre et les dictionnaires du compilateur One Piece après la montée 1.9

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md`

## Contexte

L'[ADR 0281](0281-le-schema-cardast-one-piece-monte-en-1-9.md) monte le schéma `CardAst` de One Piece en 1.9 et confie
à la E4/5.1.24 la sélection, les valeurs et les comptes : quatorze familles du registre. Les écrire demande des
identifiants que les dictionnaires fermés n'ont pas (trois filtres, deux valeurs), des formes que le lexique ne porte
pas, et un registre qui dise ce qui reste de chaque famille. La règle 3 du découpage veut qu'un contrat livré ne
change que par version et ADR.

## Décision

**Le lexique anglais monte en 1.27, `selector.json` en 1.6, `values.json` en 1.6, `card-ledger.json` en 1.22**, chacun
avec son schéma.

- **`selector.json` 1.6** : les filtres `name_including` (2.1.2.1), `no_base_effect` (2.8.5) et `given_don`
  (6.5.5.1, comparable — il entre donc dans `CharacteristicId`).
- **`values.json` 1.6** : `same_as` (une valeur recopiée, 4.9.2), `chosen_value` (une valeur choisie plus tôt,
  1.3.5) ; `card_name` dit aussi ce que des cartes choisies ont de distinct.
- **Le lexique 1.27** : les formes de ces entrées, trois formes composées de `given_don` et `or_more` (« with a DON!!
  card given », où « a » vaut 1 comme « one » vaut 1, « with {n} or more DON!! cards given », « {n} or more DON!! cards
  given »), « and different card names », « of the owner's choosing » (`selector:owners`, après un ordre), « swap
  {selector} with each other », « per » (`values:for_every`), deux formes niées de `has_keyword` (« without a {name}
  effect »), les caractéristiques nommées « power » et « cost », « and a total cost of {n} » (une somme, 1.8) et
  « DON!! Card » (la majuscule de la face anglaise d'`OP18-078`).
- **Le registre 1.22** : `keyword_effect`, `alternative_in_group`, `no_base_effect`, `distinct_selection`,
  `chosen_value`, `order_chooser`, `name_including`, `copied_value`, `each_recipient` et `swapped_characteristic`
  sortent — lues, aucun reste ne les porte. `given_don_count`, `combined_total`, `characteristic_total` et
  `placed_in_phase` restent et disent ce qui les bloque encore (le renvoi de Krieg, ADR 0274 ; une feuille de compte,
  E4/5.1.25 ; une anaphore dans la valeur d'un filtre de condition ; la forme « during » devant une phase).
  `total_quantity` entre (« a total of N » comme quantité d'une sélection). `alternative` porte les deux groupes
  chacun de sa quantité : `OP13-001`, `OP13-035`, `OP13-079` et `OP15-073`, attribués à `alternative_in_group`, y
  passent — la quantité imprimée une fois est ce que `Selector.any` lit.

## Conséquences

- Le schéma `CardAst` est 1.9 (ADR 0281) ; le moteur accepte la version 1.9 et n'en lit aucun champ : un effet qui en
  porte un est un manque nommé.
- Les mesures sont dans la fiche E4/5.1.24 : 94 cartes passent traitées, aucune ne recule, le corpus reste à zéro
  reste `unnamed`.
- `schema.md#montee-1-9`, `selector.md#alternative-de-descriptions`, `instruction.md#effet-par-mot-clef`,
  `assembler.md#valeur-choisie` et `lexicon.md` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.24, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md`, section « Livrée ».
