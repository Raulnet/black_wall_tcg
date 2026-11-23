# Les enchaînements

Un KPI, `effect_chains`, calculé par `Kpi/OnePieceEffectChainKpi`. C'est une **mesure de l'analyse**, pas le contrat
`DeckChainsInterface` du Core, qu'il n'implémente pas ([ADR 0322](../../../../../docs/adr/0322-l-analyse-de-deck-one-piece-ouvre-les-kpi-qui-lisent-l-effet-compile.md)).
Il lit les artefacts comme les KPI du premier lot ([lecture](kpi-effect.md#lecture)) et les descriptions comme les
cibles de recherche ([description](kpi-search.md#description)). Chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="relations"></a>
## Une paire, et sa relation

Une **paire** `(A, B)` réunit deux numéros **distincts** du deck quand un effet de A désigne une carte que B est — B
répond à la description sur ses caractéristiques imprimées. A est toute carte lue en entier, Leader compris ; B une carte
du deck principal.

| Relation | A… | Règle |
|---|---|---|
| `search` | cherche B : une recherche de A la prend ([sélection](kpi-search.md#selection)) | 11.3.1 |
| `play_from_hand`, `play_from_trash`, `play_from_deck` | joue B depuis cette zone | 4.7.1, 3.5 |
| `recover_from_trash` | ajoute B de la Défausse à la main | 3.5 |
| `requires_in_play` | demande que B soit sur le terrain : « if you have [B] », « if there is a Character with a cost of 12 or more » | 8.3.3, 2.1.2, 2.4.3 |

Une condition qui demande une **absence** (« if you have no other [King] Characters », un compte de 0) n'est pas une
paire : elle est listée à part (`absence`). Une condition sur un compte de la Vie, des DON!! ou d'une zone autre que le
terrain n'en est pas une non plus ([`kpi-trash-life.md`](kpi-trash-life.md)). « Play this card » ne désigne pas une
autre carte.

<a id="effect-chains"></a>
## `effect_chains` — la forme du payload

**Mesure** : les paires (`pairs`, `[{from, from_copies, to, to_copies, relation, effect, node, section, conditional,
never}]`, triées), leur nombre par relation (`by_relation`) et le nombre de couples `A → B` distincts
(`distinct_pairs`) — **jamais un score** ; les sites qui ne désignent aucune carte du deck (`unmatched`, avec leur
description), les conditions d'absence (`absence`), les descriptions non lues (`unread_descriptions`). **Formule** :
aucune, un relevé. **Règle** : 11.3.1, 4.7.1, 3.5, 8.3.3, 2.1.2, 2.4.3. **Ne mesure pas** : une carte qui ne répond qu'avec
une valeur modifiée en partie — un coût qui grandit sur le terrain ne fait pas répondre B à « cost of 12 or more »
([limite](limits.md#enchainement-valeur-modifiee)) ; un renforcement (« your {X} Characters gain +1000 ») ; la chance
de réunir A et B.

Une description sans filtre (« add up to 1 card ») désigne toutes les cartes : la paire est réelle et ne dit rien de
plus que la recherche elle-même.
