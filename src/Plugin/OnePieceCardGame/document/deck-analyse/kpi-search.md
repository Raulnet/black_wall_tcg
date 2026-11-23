# Les cibles de recherche

Un KPI, `effect_search_targets`, calculé par `Kpi/OnePieceSearchTargetKpi` sur deux lectures que les enchaînements
reprennent ([`kpi-chains.md`](kpi-chains.md)) : `Kpi/OnePieceSearchSelection` (ce qu'une recherche prend) et
`Kpi/OnePieceCardDescription` (quelles cartes du deck répondent à une description). Il lit les artefacts comme les KPI
du premier lot ([lecture](kpi-effect.md#lecture), [groupes](kpi-effect.md#groupes)) : une carte que le compilateur
ne lit pas en entier n'y entre pas et est listée dans `unread` ; sans artefacts, le payload est « non mesuré ». Chaque
règle est citée par son numéro dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="selection"></a>
## Ce qu'une recherche prend

Un **site** est une ligne de la famille `deck_search` de l'index (l'effet regarde ou révèle des cartes du deck,
11.3.1). Une recherche est un `look_at` du deck suivi, dans le même effet, d'une instruction dont la cible renvoie aux
cartes regardées (`refersTo`, [`../ast/assembler.md`](../ast/assembler.md#parmi-les-cartes-regardees)) — un `reveal`, ou
un `add` vers la main —, ou d'un choix dont chaque option s'ouvre sur une telle instruction (« reveal up to 1 [X] or up
to 1 card with a type including "Y" »). La cible de cette instruction est la **description** ; un choix en donne une
par option, et une carte répond quand elle répond à l'une d'elles. Le nombre de cartes regardées `n` est la quantité du
`look_at`.

Un site n'est pas mesuré, et dit pourquoi (`reason`) : `looked_unread` (la quantité regardée n'est pas un nombre),
`no_selection` (rien ne prend une carte regardée : « regardez les 5 du dessus et replacez-les »), `reveal_from_deck`
(un `reveal` du deck sans `look_at`, dont la suite est trop variée pour être lue ici), ou la raison de la description
non lue ci-dessous.

<a id="description"></a>
## Une description, et les cartes qui y répondent

Une carte du deck répond à une description sur ses caractéristiques **imprimées**, telles que le corpus les porte, sur
sa **face anglaise** pour le nom et les types (le texte compilé est anglais,
[ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) :

| Filtre | Répond quand | Règle |
|---|---|---|
| `name`, `name_including` | le nom anglais est X, le contient | 2.1.2, 2.1.2.1 |
| `type`, `type_including` | un type anglais est X, contient X | 2.4.3, 2.4.3.1 |
| `other_than` | le nom n'est pas X ; sans nom, la carte n'est pas celle qui imprime l'effet | — |
| `cost`, `power` | le coût, la puissance respectent le comparateur — imprimés, sauf pour un Personnage sur le terrain ([valeur modifiée](#valeur-modifiee)) | 2.7, 2.6 |
| `base_cost`, `base_power` | le coût, la puissance **imprimés** respectent le comparateur | 4.9.2 |
| `color`, `attribute` | une couleur, un attribut est X | 2.3, 2.5 |
| `has_keyword` | la carte porte le mot-clef ; `trigger` : elle imprime un `[Déclenchement]` | 10.1.5 |

Un `any` réunit plusieurs filtres, une négation inverse le verdict. Une catégorie est `card` (toute carte, de toute
catégorie — « Play up to 1 card » n'est pas réduit à un Personnage,
[ADR 0254](../../../../../docs/adr/0254-play-1-card-one-piece-designe-une-carte-de-toute-categorie.md)),
`character_card`, `character`, `event`, `stage_card` (2.2). **Tout le reste est non lu** et nommé (`filter:state`,
`filter:no_base_effect`, `category:pronoun`, `unresolved`…) : aucune carte n'est dite répondre ou non
([limite](limits.md#cible-de-recherche)).

<a id="valeur-modifiee"></a>
## La valeur modifiée par le permanent de la carte elle-même

Une description d'un **Personnage** — une carte dans la zone de Personnage (2.2.4.1) — lit le coût et la puissance de
la carte **modifiés par son propre effet permanent** ([ADR 0333](../../../../../docs/adr/0333-une-description-de-carte-one-piece-lit-le-cout-modifie-par-le-permanent-de-la-carte.md)) ;
une « carte Personnage » (2.2.4.2, hors de la zone : le deck, la main, la Défausse), toute autre catégorie et un
`base_cost` / `base_power` (4.9.2) lisent la valeur imprimée
([ADR 0336](../../../../../docs/adr/0336-la-valeur-modifiee-d-une-carte-one-piece-ne-se-lit-que-sur-le-terrain.md), et la
FAQ officielle : « *This effect only gives this Character +12 cost while this card is on the field.* »).

`Kpi/OnePieceSelfModifiers` lit ce permanent dans l'artefact : une instruction d'un effet `permanent` du texte (8.1.3.3)
dont la cible est « this Character » (`owner: this`, catégorie `character`) et le modificateur `cost_increase`,
`cost_decrease`, `power_increase` ou `power_decrease` (2.7.6, 2.6.3). Il est **lu** quand l'effet n'a ni fenêtre ni
restriction, que sa valeur est un nombre, et qu'il tient sans condition ou sous des conditions faites de seules
conditions de Leader que le Leader du deck remplit ([conditions de Leader](kpi-leader-conditions.md), la portée d'un
« si » de l'[ADR 0324](../../../../../docs/adr/0324-la-condition-d-un-si-one-piece-porte-sur-les-instructions-qui-la-suivent.md)) ;
une condition de Leader jamais remplie est lue aussi, et **jamais appliquée**. Tout autre permanent sur la carte est
**non lu**, nommé, et la carte garde sa valeur imprimée :

| `reason` | Ce qui n'est pas lu avec certitude |
|---|---|
| `restriction:don_x`, `restriction:your_turn`, `restriction:opponents_turn` | une restriction : la valeur change avec les DON!! données ou le tour |
| `condition:game` | une condition que la partie décide (« if there is a Character … », « if it is your opponent's turn ») |
| `leader_condition:unread` | une condition de Leader de forme non lue, ou dont l'autre branche d'un `or` peut tenir |
| `value:counted` | une valeur comptée (« +1000 power for every 4 cards in your trash ») |
| `target:…` | une cible qui n'est pas ce Personnage (« this card » en main) |
| `window` | un effet à fenêtre classé permanent |

Un bonus qu'une **autre** carte donne et un effet **résolu** (« [On Play] … this Character gains … during this turn »)
ne sont pas des permanents de la carte sur elle-même : ils ne sont pas lus du tout
([limite](limits.md#enchainement-valeur-modifiee)). Les deux KPI qui comparent une carte à une description,
`effect_search_targets` et `effect_chains`, publient cette lecture dans `modified_values` : `{read: [{number, effect,
node, characteristic, value, applied}], unread: [{number, effect, node, characteristic, reason}]}`.

<a id="effect-search-targets"></a>
## `effect_search_targets` — combien de cartes répondent, et la chance de n'en voir aucune

**Mesure** : pour chaque site, les cartes du deck qui répondent (`matching`, `[{number, copies}]`), leurs exemplaires
`k` (`matches`) hors l'exemplaire qui cherche, et la probabilité qu'**aucune** des `n` cartes regardées ne réponde
(`p_none`). **Hypothèse** : la carte qui cherche n'est plus dans le deck — elle est jouée ou se résout quand son effet
regarde (4.7.1) ; le Leader n'y est jamais. Le deck est secret et mélangé (3.2.2, 3.2.4), donc les `n` cartes du dessus
sont un tirage sans remise de la **réserve** `pool` = le deck moins cet exemplaire (`N − 1`, `N` pour le Leader). La
main, la Vie et les cartes déjà piochées ne sont pas retirées de la réserve.

**Formule** : `p_none = C(pool − k, n) / C(pool, n)`, `n` plafonné par `pool`. **Règle** : 11.3.1, 3.2.2, 3.2.4,
4.7.1. Les sites portent aussi la description lue (`descriptions`, `{categories, filters}`), l'instruction qui prend
(`selection`), et les champs d'une ligne ([groupes](kpi-effect.md#groupes)) ; `copies` compte les cartes à site dans les
trois groupes ; `modified_values` la lecture des permanents ([valeur modifiée](#valeur-modifiee)), qu'aucun site de
recherche ne lit puisqu'il prend une « carte » dans le deck. **Ne mesure pas** : un site dont la description n'est pas lue (`unread_descriptions`, `[{number, effect,
node, reason}]`) ; la chance que la carte cherchée soit encore dans le deck au tour où l'on cherche ; un `add` du deck
vers la main sans `look_at`, qu'aucune famille de l'index ne range.

```json
{"copies": {"all": 12, "possible": 12, "unconditional": 12}, "leader": [], "modified_values": {"read": [], "unread": [
   {"characteristic": "power", "effect": "t0", "node": "t0.i0", "number": "OP17-009", "reason": "restriction:opponents_turn"}, …]},
 "population": 50,
 "sites": [{"conditional": false, "copies": 2, "descriptions": [{"categories": ["character_card"],
   "filters": ["cost:or_less:2"]}], "effect": "t0", "family": "deck_search", "leader": false, "looked": 5,
   "matches": 12, "matching": [{"copies": 4, "number": "OP16-002"}, …], "never": false, "node": "t0.i0",
   "number": "OP17-019", "p_none": 0.2285…, "pool": 49, "reason": null, "section": "text", "selection": "t0.i1"}, …],
 "status": "measured", "unread": [{"number": "OP16-004", "state": "partial"}],
 "unread_descriptions": [{"effect": "t0", "node": "t0.i0", "number": "OP16-009", "reason": "filter:state"}]}
```
