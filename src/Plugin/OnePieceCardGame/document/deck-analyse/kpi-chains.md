# Les enchaînements

Un KPI, `effect_chains`, calculé par `Kpi/OnePieceEffectChainKpi`. C'est une **mesure de l'analyse**, pas le contrat
`DeckChainsInterface` du Core, qu'il n'implémente pas ([ADR 0322](../../../../../docs/adr/0322-l-analyse-de-deck-one-piece-ouvre-les-kpi-qui-lisent-l-effet-compile.md)).
Il lit les artefacts comme les KPI du premier lot ([lecture](kpi-effect.md#lecture)) et les descriptions comme les
cibles de recherche ([description](kpi-search.md#description)). Chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="relations"></a>
## Une paire, et sa relation

Une **paire** `(A, B)` réunit deux numéros **distincts** du deck quand un effet de A désigne une carte que B est — B
répond à la description sur ses caractéristiques imprimées, et sur le coût et la puissance que son propre permanent lui
donne quand la description vise un Personnage sur le terrain ([valeur modifiée](kpi-search.md#valeur-modifiee)) : sur
le deck Koala, « if there is a Character with a cost of 12 or more » trouve `EB05-047`, `OP17-089` et `OP17-119`
(« This Character gains +12 cost »). A est toute carte lue en entier, Leader compris ; B une carte du deck principal.
Une « card » sans catégorie désigne une carte de toute catégorie
([ADR 0254](../../../../../docs/adr/0254-play-1-card-one-piece-designe-une-carte-de-toute-categorie.md)).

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
description), les conditions d'absence (`absence`), les descriptions non lues (`unread_descriptions`), la lecture des
permanents des cartes du deck sur elles-mêmes (`modified_values`, [valeur modifiée](kpi-search.md#valeur-modifiee)).
**Formule** : aucune, un relevé. **Règle** : 11.3.1, 4.7.1, 3.5, 8.3.3, 2.1.2, 2.4.3, 2.2.4.1. **Ne mesure pas** : une
carte qui ne répondrait qu'avec une valeur qu'une autre carte, un effet résolu ou une condition de partie lui donne
([limite](limits.md#enchainement-valeur-modifiee)) ; un renforcement (« your {X} Characters gain +1000 ») ; la chance
de réunir A et B.

Une description sans filtre (« add up to 1 card ») désigne toutes les cartes : la paire est réelle et ne dit rien de
plus que la recherche elle-même.
