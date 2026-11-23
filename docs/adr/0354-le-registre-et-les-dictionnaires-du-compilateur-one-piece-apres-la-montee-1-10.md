# ADR 0354 — Le registre et les dictionnaires du compilateur One Piece après la montée 1.10

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ([ADR 0352](0352-le-schema-cardast-one-piece-monte-en-1-10.md) : « un nom
de champ peut changer s'il se lit mieux dans le schéma tel qu'il est ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.31-la-montee-1-10.md`

## Contexte

Lire les cinq familles de la 1.10 demande deux identifiants que les dictionnaires fermés n'ont pas (la carte qui
attaque, la carte combattue), des formes que le lexique ne porte pas (« attacking », « you battled with », « the
opponent's », et la forme de la fenêtre de fin de combat qui ouvre son événement), et la réécriture des notes du
registre des cinq familles.

## Décision

- **`values.json` 1.10** : `attacking_card` (7.1.1.1) et `battled_card` (7.1.5.2), de `kind` `battle` — le `kind`
  gagne cette valeur dans `Values.schema.json`.
- **`lexicon.en.json` 1.33** : « attacking » (`values:attacking_card`), « you battled with » (`values:battled_card`),
  « the opponent's » (`selector:opponents`, `OP04-047`, `ST08-013` : aucune autre carte ne l'imprime) ; la forme de
  `windows:at_end_of_battle` « at the end of a battle » devient « at the end of a battle in which », celle que les deux
  seules cartes impriment.
- **`card-ledger.json` 1.30** : les notes d'`alternative_zone`, `alternative_recipient`, `battle_partner` et
  `coordinated_actor` passent à la task, celle de `given_don_count` nomme `Selector.givenTo`.
- **`attributions.json`** : 31 attributions périmées retirées ; le reste d'`EB03-042` ne garde que `alternative`.

## Conséquences

- `CompilerDictionariesTest` compte deux identifiants et deux règles citées de plus.
- `grammar-literals.py` reste à zéro mot imprimé dans une classe.

## Corps

Après la montée 1.10, `values.json` est en 1.10 (`kind` `battle`), le lexique en 1.33, le registre en 1.30.

## Origine

La fiche E4/5.1.31, le 2026-11-23.
