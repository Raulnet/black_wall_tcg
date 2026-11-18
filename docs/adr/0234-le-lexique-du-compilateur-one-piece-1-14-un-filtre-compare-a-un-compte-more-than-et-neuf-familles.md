# ADR 0234 — Le lexique du compilateur One Piece 1.14 : un filtre comparé à un compte, « more … than », neuf familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.8-op-05.md`

## Contexte

La E4/5.1.8 mène `OP-05` à zéro reste `unnamed`. Sa forme la plus portée — « … Characters **with a cost equal to or
less than the number of** your opponent's Life cards », treize cartes du corpus — tient dans le schéma 1.2 : la valeur
d'un `Filter` peut être un `Count` (1.3.6), mais le lexique n'a pas de forme du filtre `cost` sans nombre, et le parseur
de sélecteurs ne lit pas un compte après un comparateur. La seconde — « If your opponent has **more** DON!! cards on
their field **than** you », cinq cartes — est le pendant strict de `fewer_than` (ADR 0232) et n'a pas d'entrée. Deux
formes d'une seule carte se lisent aussi par le lexique : « all of your Characters **except** this Character » et « take
an extra turn **after this one** ». Les autres formes du Set demandent un champ que le schéma 1.8 n'a pas, ou une
décision de représentation : elles se nomment, et le registre n'a pas de famille pour neuf d'entre elles. La règle 3 du
découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**Un filtre comparable dont la forme n'imprime aucun nombre se compare au compte qui suit** : `selector:cost` gagne la
forme « with a cost » ; lue, elle n'est un filtre que si un comparateur et une forme de `values:count` (« the number
of ») la suivent, puis un groupe qui nomme une catégorie, sans quantité, lu en entier — la valeur du filtre est alors le
`Count` de ce groupe (`divisor` et `multiplier` 1). Sinon la forme ne lit rien, et le texte reste ce qu'il était. « the
total of your and your opponent's Life cards » (`combined_total`) n'ouvre aucun tel groupe et reste non lu.

**`values:more_than` entre** (`values.json` 1.5, règle 1.3.6) : « more X than Y », X compté `or_more` le même groupe
chez le joueur que « than » nomme, `Count.offset` +1 — strictement plus. « than » est désormais une forme de deux
entrées : le lexique déclare l'ambiguïté (`choice`), la forme qui a ouvert la comparaison tranche.

**`selector:other_than` gagne « except »**, et la forme de `instructions:take_extra_turn` devient « take an extra turn
after this one » : la définition du verbe dit déjà « après celui-ci » (le texte est représenté, pas jeté).

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.14, `values.json` et `Values.schema.json` en 1.5,
`card-ledger.json` et `CardLedger.schema.json` en 1.6** : neuf familles qu'`OP-05` nomme entrent, chacune avec une
carte qui l'imprime — `restated_replaced_event` (`OP05-001`, 8.1.3.4), `both_players_phase` (`OP05-040`, 6.2),
`outside_phase_event` (`OP05-053`, 6.3.1), `coordinated_actor` (`OP05-058`), `alternative_quantity` (`OP05-060`),
`zone_anaphora` (`OP05-080`), `play_cost_reduction` (`OP05-097`, 1.3.9.1, 6.5.3.1), `count_event` (`OP05-098`) et
`zone_left` (`OP05-100`, 4.11) ; `number_of` et `keyword_effect` disent au présent ce qui les a lues et ce qui reste.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : aucune carte ne recule dans le registre ; `OP-05` passe à zéro `unnamed`, seize cartes
  passent à `treated` dont neuf hors d'`OP-05` ; aucune carte des listes de deck ne change d'artefact. Les mesures sont
  dans la fiche E4/5.1.8.
- `selector.md`, `instruction.md`, `lexicon.md` et `op-05.md` portent les lectures et les restes nommés ; la montée de
  schéma que les familles nommées attendent est proposée dans la fiche (« Montée de schéma proposée — 1.9 »), pas
  prise.

## Corps

*(rédigé directement pour la E4/5.1.8, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.8-op-05.md`, section « Livrée ».
