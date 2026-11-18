# ADR 0243 — Le lexique du compilateur One Piece 1.23 : le coût avant la catégorie, et une famille

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.17-op14-eb04.md`

## Contexte

La E4/5.1.17 mène `OP14-EB04` à zéro reste `unnamed`. Une forme du Set est lisible dans le schéma 1.8 sans que le
lexique ait de quoi la reconnaître : « Give up to 1 of your opponent's **0 cost** Characters −3000 power during this
turn » (`OP14-083`), un coût imprimé AVANT le nom de la catégorie, quand `selector:cost` ne connaît que les formes
postposées (« with a cost of {n} ») — `selector:power` a déjà la forme « {n} power ». Trois cartes du Set (`OP14-001`,
`OP14-009`, `OP14-017`) impriment « Swap the base power of the selected … with each other during this turn » : le
verbe `swap` est au dictionnaire, mais le schéma 1.8 n'a pas de champ pour une caractéristique échangée sans nombre, et
le registre n'a pas de famille pour ce reste. La règle 3 du découpage veut qu'un contrat livré ne change que par
version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`selector:cost` gagne la forme « {n} cost »**, le coût imprimé avant la catégorie : `cost` `equal` N, comme
« {n} power ». Un modificateur de coût (« −2 cost », « +4 cost ») reste un modificateur, que l'impératif lit avant le
sélecteur.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.23, `card-ledger.json` et `CardLedger.schema.json` en
1.15** : la famille `swapped_characteristic` entre, avec sa carte (`OP14-001`) et ce qui la débloquerait — la montée
1.9 proposée (une caractéristique échangée entre les cartes choisies, sans nombre).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les trois autres lectures de la task (le compte sur la quantité de la cible, un second nom donné par le même
  `treat … name as`, la cause d'un changement d'état après `becomes`) n'ajoutent aucune forme : elles lisent des
  formes que le lexique porte déjà (`values:for_every`, `causes`).
- Les artefacts régénérés : cinq changent (`EB04-011`, `EB04-038`, `OP14-070`, `OP14-083`, et `OP18-005` dont la
  référence de nom sous un compte est désormais résolue), aucun autre ; aucune carte ne recule, aucune carte des listes de deck ne change
  d'artefact. Les mesures sont dans la fiche E4/5.1.17.
- `instruction.md`, `lexicon.md`, `selector.md` et `op-14-eb04.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.17, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.17-op14-eb04.md`, section « Livrée ».
