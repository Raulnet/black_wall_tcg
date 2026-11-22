# ADR 0286 — Le registre du compilateur One Piece 1.26 : les formes lisibles sans montée

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.27-les-formes-lisibles-sans-montee.md`

## Contexte

La E4/5.1.27 écrit des formes que le schéma `CardAst` 1.9 porte déjà : l'existence sans zone d'Oars (ADR 0275), le
combat déclenché de Basil Hawkins (ADR 0279), le compte et l'anaphore de Krieg (ADR 0274), et trois familles « lisibles
mais pas encore écrites ». Deux familles du registre (`card-ledger.json`) n'ont plus aucun reste ; deux autres ne
gardent qu'une carte, et une famille laissée nommée doit dire ce qui la bloque. La règle 3 du découpage veut qu'un
dictionnaire ne change que par version et ADR. Le schéma, le lexique et les autres dictionnaires ne bougent pas.

## Décision

**`card-ledger.json` monte en 1.26**, avec son schéma `CardLedger.schema.json` :

- `unzoned_existence` (`OP15-080`) et `alternative_value` (`P-084`) sortent — lues, aucun reste ne les porte ;
- `coordinated_object` ne garde que `ST30-016`, son exemple devient cette carte ; `given_don_count` ne garde que
  `OP15-031` (une question posée à Raulnet) ;
- `cause` dit ce qui bloque `PRB02-009` : lire la cause après `is` dans toute condition la lirait aussi sur `OP07-031`
  et `OP10-036`, des déclenchements du ⚖️ E4-19 ;
- `participle_anaphora` dit la lecture de « the selected … » sans instruction qui sélectionne (`EB02-021`).

## Conséquences

- 6 artefacts changent : 5 cartes passent de `partial` à traitées, et une traitée change de lecture (`ST02-010`,
  ADR 0279) ; aucune ne recule, le corpus reste à zéro reste `unnamed`. Aucune carte d'une liste de deck ne change
  d'artefact.
- Le registre du moteur et les 70 parties ne bougent pas.
- `assembler.md#combat-declenche`, `assembler.md#anaphore-entre-effets`, `instruction.md#existence-sans-zone`,
  `instruction.md#donnees-a`, `instruction.md#groupe-indefini-apres-un-compte` et `selector.md#seconde-valeur` portent
  les lectures.

## Corps

*(rédigé directement pour la E4/5.1.27, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.27-les-formes-lisibles-sans-montee.md`, section « Livrée ».
