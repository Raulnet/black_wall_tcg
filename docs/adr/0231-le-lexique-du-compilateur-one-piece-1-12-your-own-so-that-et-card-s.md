# ADR 0231 — Le lexique du compilateur One Piece 1.12 : « your own », « so that » et « card(s) » ; cinq familles du registre

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.1-op-02.md`

## Contexte

La E4/5.1.1 mène `OP-02` à zéro reste `unnamed`. Trois de ses formes ne sont pas des formes du lexique 1.11, et aucun
mot d'une langue n'entre dans une classe (`grammar-literals.py`) : le parseur ne peut les lire que si le lexique les
porte. Cinq autres demandent un champ que le schéma 1.8 n'a pas, une lecture qu'aucun parseur ne produit encore, ou une
réponse de Raulnet : elles se nomment, et le registre n'a pas de famille pour elles. La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.12.** Un lexique 1.11 signifie ce qui suit : il n'a aucune
des formes ci-dessous.

- **`your own`** (`selector:your`, `OP02-004`, `OP02-023`, `OP12-099`) : « you cannot add Life cards to your hand
  **using your own effects** » nomme les effets du joueur, le propriétaire `your` de la cause `card_effect`
  (10.2.1.3) — « own » insiste, il ne change pas le propriétaire.
- **`so that`** (`connectors:until`, `OP02-051`, `OP02-069`) : « draw cards **so that you have 2 cards in your
  hand** » est la condition qui arrête une instruction répétée, `Instruction.until` (schéma 1.8) : la pioche s'arrête
  quand la main en compte deux, et rien n'est fait quand c'est déjà vrai (1.3.2), comme « until you have 5 cards in
  your hand » (`OP14-054`).
- **`card(s)`** (`selector:card`, `OP02-051`) : « Draw card(s) so that … » — la marque du pluriel imprimée entre
  parenthèses fait partie du nom ; la parenthèse reste rapportée par `report-gaps` (`parenthesis_kept`), elle n'est la
  note d'aucun mot-clef.

**`card-ledger.json` et `CardLedger.schema.json` montent en 1.3** : cinq familles qu'`OP-02` nomme entrent, chacune avec
une carte qui l'imprime — `no_base_effect` (`OP02-026`, 2.8.5), `keyword_effect` (`OP02-061`), `recipient_event`
(`OP02-002`, 6.5.5.1), `battle_ko_event` (`OP02-094`, une question pour Raulnet) et `coordinated_groups` (`OP02-024`).

**Deux lectures du parseur, sans mot ni champ nouveaux** :

- **`Life cards` en tête d'un groupe est la catégorie** `life_card` : la zone `life_zone` ne se lit qu'après une
  direction, une position ou un propriétaire de zone, qui n'ouvrent jamais l'étendue d'un groupe ; l'ambiguïté `choice`
  dont l'autre candidat est un verbe (`rest`) reste ouverte.
- **« your Leader and all of your Characters » est un groupe** : chaque carte Leader ou Personnage du joueur, la
  catégorie composée `leader_or_character` sous la quantité `all` — la lecture que la E4/5.1.2 a donnée de « your
  Leader or 1 of your Characters », sous la même garde (même propriétaire, aucune zone, mêmes filtres mot pour mot ; le
  Leader sans quantité, les Personnages sous `all`).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8) ; aucune ambiguïté nouvelle n'est déclarée.
- Les artefacts régénérés : aucune carte ne recule dans le registre ; dix passent à `treated`, dont cinq hors d'`OP-02`
  (`OP06-020`, `OP13-004`, `OP14-080`, `P-152`, `ST15-001`), et `OP12-099` perd un reste ; aucune carte des listes de
  deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.1.
- `instruction.md`, `selector.md` et `op-02.md` portent les formes, les lectures et les restes nommés ; la montée de
  schéma que les familles `no_base_effect`, `keyword_effect` et `recipient_event` attendent est proposée dans la fiche
  (« Montée de schéma proposée — 1.9 »), pas prise.

## Corps

*(rédigé directement pour la E4/5.1.1, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

Fiche 5.1.1 de l'étape E4 du chantier One Piece (`OP-02`), le 2026-11-18 : les formes à lexique et les familles que le
dépilement du Set a demandées.
