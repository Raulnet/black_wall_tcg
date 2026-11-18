# ADR 0233 — Le registre du compilateur One Piece 1.5 : « will not become active » se lit, cinq familles entrent

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.7-op-04.md`

## Contexte

La E4/5.1.7 mène `OP-04` à zéro reste `unnamed`. Sa forme la plus portée — « … will not become active in your
opponent's next Refresh Phase », trente-deux cartes du corpus — était rangée dans la famille `refresh_active`
(`card-ledger.json` 1.2, ADR 0220) avec la note « deux prédicats et la négation d'une instruction : à décider ». Le
schéma 1.8 a pourtant tout ce qu'il faut : le prédicat `will_not` de `predicates.json` (« Ce que la règle ferait à la
carte désignée, au moment nommé, ne se produit pas », preuve `EB02-015`, cette forme même), `Instruction.state` (« l'état
visé ou d'arrivée ») et `Instruction.phase` (« in your next Refresh Phase », l'exemple du schéma). Les autres formes du
Set demandent un champ que le schéma 1.8 n'a pas, ou une décision de représentation : elles se nomment, et le registre
n'a pas de famille pour cinq d'entre elles. La règle 3 du découpage veut qu'un contrat livré ne change que par version
et ADR. Le schéma `CardAst` reste 1.8 ; le lexique ne change pas (1.13).

## Décision

**« X will not become active in [your | your opponent's | the] next Refresh Phase » se lit sans montée** : après
`will not` ou `cannot`, le prédicat `becomes` suivi **immédiatement** d'un état de carte n'est pas un second prédicat
mais l'**état d'arrivée** — l'auxiliaire reste le prédicat de l'instruction (`will_not`), l'état est
`Instruction.state` (`active`), la phase nommée `Instruction.phase` (`refresh_phase`, son déterminant, `next`). Aucun
verbe et aucune négation : la règle qui redresserait la carte (6.2.4) ne s'applique pas à elle à ce moment-là, ce que
`will_not` dit. `would become` reste un événement remplacé (`replacedPredicate`), et `becomes` sans état juste après
(« base power becomes the same as … ») n'est pas lu ainsi.

**Un nom de carte suivi de l'exclusion de la carte elle-même est un groupe sans catégorie** (« If you have a [Kung Fu
Jugon] **other than this Character** ») : comme « a [Sarfunkel] », le filtre `name` porte le groupe, et `other_than`
sans valeur ne lui retire rien.

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.5** : cinq familles qu'`OP-04` nomme entrent, chacune avec
une carte qui l'imprime — `combined_total` (`OP04-112`), `instead_of_instruction` (`OP04-094`, 8.1.3.4, 8.1.3.4.4),
`battle_partner` (`OP04-047`, 7.1.5.2), `copied_value` (`OP04-069`, 4.9.2) et `none_of_prohibition` (`OP04-083`) ;
`refresh_active` dit au présent ce qui l'a lue (cette task) et ce qui reste (une interdiction différée, `OP15-025`).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; aucune entrée de lexique ni de dictionnaire du compilateur n'entre.
- Les artefacts régénérés : aucune carte ne recule dans le registre ; `OP-04` passe à zéro `unnamed`, vingt-sept cartes
  passent à `treated` dont vingt-quatre hors d'`OP-04` ; aucune carte des listes de deck ne change d'artefact. Les
  mesures sont dans la fiche E4/5.1.7.
- `instruction.md` et `op-04.md` portent la lecture et les restes nommés ; la montée de schéma que les familles nommées
  attendent est proposée dans la fiche (« Montée de schéma proposée — 1.9 »), pas prise.

## Corps

*(rédigé directement pour la E4/5.1.7, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.7-op-04.md`, section « Livrée ».
