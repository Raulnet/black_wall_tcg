# ADR 0247 — Le registre du compilateur One Piece 1.19 : « DON!! −X » comme action, et une coquille d'accolades

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.21-op-18.md`

## Contexte

La E4/5.1.21 mène `OP-18`, le dernier Set principal, à zéro reste `unnamed`. Neuf des treize restes `unnamed` du Set
sont des formes que le registre nomme déjà (`apply_each_following`, `given_don_count`, `alternative_in_group`,
`each_recipient`, `alternative_verb`, `keyword_effect`) et une est lisible dans le schéma 1.8 (deux groupes sujets d'une
même interdiction, `coordinated_groups`). Deux formes ne sont nommées par aucune famille :

- « If this Character would be K.O.'d, **you may DON!! −1** instead » (Senor Pink `OP18-068`, Sodomu & Gomora
  `OP18-069`, Trebol `OP18-071`) : le mot-clef `DON!! −X` (8.3.1.6) imprimé comme l'action d'un remplacement
  (8.1.3.4), alors que le schéma 1.8 ne le porte que comme mot-clef de coût (`CostKeyword`) ;
- « If your Leader is **{Sugar}** » (Trebol `OP18-071`) : un nom de carte entre accolades, la marque d'un type ; aucun
  type de ce nom n'existe, et la face française imprime « [Sugar] ».

La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.19** : deux familles entrent, chacune avec sa carte et ce
qui la débloquerait.

- **`don_minus_instruction`** (`OP18-068`) — débloquée par la montée 1.9 : `don_minus_x` parmi les verbes-mots-clefs
  d'une instruction (`InstructionKeyword`, comme `ko` et `trash`), X porté par la quantité de la cible. Une écriture en
  1.8 existe — la forme longue que le rappel imprime, `return` X `don_card` de `field` à `don_deck_zone` — et n'est
  PAS prise : écrire un mot-clef par son rappel est l'inverse de ce que fait l'ADR 0221, et le choix revient à Raulnet
  avec la montée.
- **`misprinted_reference`** (`OP18-071`) — hors du `CardAst` (`outside`) : une coquille de la face anglaise que la face
  française corrige ; la lire demanderait de prendre un type pour un nom.

`coordinated_groups` dit au présent qu'elle lit aussi deux groupes sujets d'une interdiction active, chacun l'acteur de
son instruction (« Up to 1 of … and up to 1 of … cannot attack until … », `OP18-064`).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; ni le lexique ni un dictionnaire de compilation ne bougent.
- Les artefacts régénérés : un change (`OP18-064`, partielle → traitée), aucun autre ; aucune carte ne recule, aucune
  carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.21.
- `op-18.md` porte les lectures et les restes nommés ; la fiche E4/5.1.21 récapitule la montée 1.9 et les questions
  pour Raulnet de toute l'étape.

## Corps

*(rédigé directement pour la E4/5.1.21, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.21-op-18.md`, section « Livrée ».
