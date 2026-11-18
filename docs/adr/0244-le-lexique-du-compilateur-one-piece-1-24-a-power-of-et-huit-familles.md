# ADR 0244 — Le lexique du compilateur One Piece 1.24 : « with a power of », et huit familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.18-op15-eb04.md`

## Contexte

La E4/5.1.18 mène `OP15-EB04` à zéro reste `unnamed`. Une forme du Set est lisible dans le schéma 1.8 sans que le
lexique ait de quoi la reconnaître : « you may trash 1 Character card **with a power of 6000 or less** from your hand
instead » (`OP15-003`), quand `selector:power` ne connaît que « with {n} power » et que `selector:base_power` a déjà
« with a base power of {n} ». Le Set imprime aussi huit formes qu'aucune famille du registre ne nomme : trois que le
schéma 1.8 ne porte pas (les DON!! données À une carte, le rang d'un tour, un attribut gagné), deux qu'il porte sans
qu'un parseur les lise (une zone sujet d'un compte, une liste à puces d'effets tous appliqués) et trois questions de
sens (un joueur imprimé comme cause, un compte imprimé une fois après deux modificateurs, une existence sans zone). La
règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`selector:power` gagne la forme « with a power of {n} »** : `power` et son comparateur, comme « with a base power of
{n} » lit `base_power`.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.24, `card-ledger.json` et `CardLedger.schema.json` en
1.16** : huit familles entrent, chacune avec sa carte et ce qui la débloquerait — `given_don_count` (`OP15-018`),
`turn_number` (`OP15-058`) et `attribute_grant` (`OP15-093`), proposées à la montée 1.9 ; `zone_subject` (`OP15-022`)
et `apply_each_following` (`OP15-092`), lisibles en 1.8 par une task ; `player_cause` (`OP15-098`), `shared_count`
(`EB04-048`) et `unzoned_existence` (`OP15-080`), des questions posées à Raulnet.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les deux autres lectures de la task (« its owner's Leader or 1 of **their** Characters » en un groupe
  `leader_or_character`, « by your opponent's **Leader and Character** effects » en une cause `of` la catégorie
  composée) n'ajoutent aucune forme : elles lisent des formes que le lexique porte déjà (`connectors`, `causes`).
- Les artefacts régénérés : six changent (`OP15-003`, `OP15-010`, `OP15-012`, `OP15-017`, `OP15-023`, `OP15-024`),
  aucun autre ; aucune carte ne recule, aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la
  fiche E4/5.1.18.
- `instruction.md`, `lexicon.md`, `selector.md` et `op-15-eb04.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.18, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.18-op15-eb04.md`, section « Livrée ».
