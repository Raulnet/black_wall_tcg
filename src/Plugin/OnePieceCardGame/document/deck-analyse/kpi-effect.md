# Les KPI qui lisent l'effet compilé

Trois KPI, calculés par `Kpi/OnePieceEffectDrawKpi`, `Kpi/OnePieceEffectRemovalKpi` et `Kpi/OnePieceEffectDonKpi`,
assemblés par `Kpi/OnePieceCompiledKpi` à côté des conditions de Leader ([`kpi-leader-conditions.md`](kpi-leader-conditions.md))
et de la couverture par le moteur ([`kpi-engine-coverage.md`](kpi-engine-coverage.md)). Ils lisent ce que le
compilateur a laissé sur le disque ([`../ast/README.md`](../ast/README.md#index)) ; chaque règle est citée par son numéro
dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="lecture"></a>
## Ce qui est lu, et ce qui ne l'est pas

`Kpi/OnePieceCompiledKnowledge` lit trois fichiers, sans jamais recompiler :

- **l'index des effets** (`Resources/Knowledge/EffectIndex.json`, ignoré par git, `make onepiece-index-build`) dit
  **à quelle famille appartient quel effet** — les familles de `Resources/Dictionary/effect-families.json`. Aucune
  seconde classification n'est écrite à côté : une carte qui n'est dans aucune entrée de l'index n'est comptée nulle
  part ;
- **l'artefact** de chaque carte (`Resources/Knowledge/CardAst/`, ignoré par git, `make onepiece-ast-generate`) n'est
  ouvert que pour lire le **nœud que l'index nomme** : sa quantité, sa cible, sa borne, son état, sa condition ;
- **le registre suivi du compilateur** (`resources/ast-coverage/one_piece.cards.json`) dit l'état de chaque numéro.
  **Une carte `partial`, `unread` ou `refused`, ou absente du registre, n'entre dans aucun compte d'effet** : elle est
  listée à part dans chaque payload (`unread`, `[{number, state}]`), et `no_artifact` dit un numéro lu par le registre
  dont l'artefact manque sur le disque ([ADR 0322](../../../../../docs/adr/0322-l-analyse-de-deck-one-piece-ouvre-les-kpi-qui-lisent-l-effet-compile.md)).

**Sans artefacts ou sans index, rien n'est mesuré** — un poste neuf, un worktree, un `make db` d'avant
l'E3/2.8 : le payload est `{"reason": "…", "status": "not_measured"}`, sans aucun nombre, ce que l'appelant distingue
d'un zéro ; les quatorze autres KPI restent calculés et rien ne lève
([ADR 0323](../../../../../docs/adr/0323-un-kpi-one-piece-qui-lit-l-effet-compile-dit-non-mesure-sans-artefacts.md)).
`make db` génère les artefacts et l'index avant l'analyse One Piece (≈ 15 s, sans base ni réseau). Un payload mesuré
porte `"status": "measured"`.

<a id="groupes"></a>
## Une ligne, ses conditions, et les trois groupes

Une **ligne** est un nœud que l'index range dans une famille, lu dans son effet. Elle porte :

- `section` : `text` (le texte de la carte, joué depuis la main ou actif sur le terrain) ou `trigger` (son
  `[Déclenchement]`, qui ne s'active que depuis la zone de Vie, 10.1.5.1) ;
- `conditional` : l'effet ou la ligne est soumis à une condition — une condition de l'effet `[DON!! xX]`,
  `[Votre tour]`, `[Tour adverse]` (8.3.2), ou un « si » (8.3.3) ; `[Une fois par tour]` n'en est pas une ;
- `never` : une de ces conditions ne peut **jamais** tenir avec le Leader du deck
  ([`kpi-leader-conditions.md`](kpi-leader-conditions.md#evaluation)).

**Un « si » porte sur ce qui le suit dans l'effet** : une ligne hérite de la condition de chaque instruction qui la
précède dans le même effet, parce que les effets écrits après la clause « si » ne se résolvent pas tant qu'elle n'est
pas satisfaite (8.3.3) — la FAQ officielle l'applique par-delà un « Then » (EB05-033). L'artefact écrit la condition
sur l'instruction qui l'imprime ; sa portée est lue ici, le compilateur n'est pas touché
([ADR 0324](../../../../../docs/adr/0324-la-condition-d-un-si-one-piece-porte-sur-les-instructions-qui-la-suivent.md)).

Les exemplaires se comptent par **carte distincte** du deck principal, dans trois groupes emboîtés :

| Groupe | Une carte y entre quand elle a au moins une ligne de la famille… |
|---|---|
| `all` | quelle qu'elle soit |
| `possible` | dans son texte (pas un `[Déclenchement]`) et qui n'est pas impossible avec ce Leader |
| `unconditional` | dans son texte, sans aucune condition |

Les lignes du **Leader** sont listées à part (`leader`) : il n'est pas dans la pioche. Les probabilités tirent les
exemplaires `possible` et `unconditional` parmi les cartes vues au tour T (`seen_by_turn`, 6.3.1) : **vues, pas
tenues** ([limite](limits.md#vue-pas-en-main)). Avec `N` la taille du deck, `k` les exemplaires du groupe et `n` les
cartes vues, `P = 1 − C(N − k, n) / C(N, n)`.

<a id="effect-draw-search"></a>
## `effect_draw_search` — la pioche et la recherche par effet

**Mesure** : les cartes dont une ligne est rangée `card_draw` (« piocher une carte », 4.5.1) ou `deck_search` (l'effet
regarde ou révèle des cartes du deck, 11.3.1) ; leurs exemplaires dans les trois groupes (`copies`), par famille
(`by_family`) ; P(au moins une `possible`, une `unconditional`) par siège et par tour 1 à 10 (`seen_by_turn`). Chaque
entrée porte la quantité que le nœud imprime (`quantity: {kind, value}` : « draw 2 », « look at 5 »), `value` nul pour
une valeur comptée. **Règle** : 4.5.1, 11.3.1, 6.3.1. **Ne mesure pas** : ce que la recherche rapporte (la source
d'une révélation n'est pas lue par l'index, [`../ast/README.md`](../ast/README.md#index)), ni la pioche effective
d'une partie (la main qui grossit, [limite](limits.md#vie-en-main)).

La forme, sur le deck de démonstration et les artefacts synthétiques du test (`OnePieceCompiledFixture`, abrégée) :

```json
{"by_family": {"card_draw": {"all": 7, "possible": 4, "unconditional": 4}, "deck_search": {…}},
 "cards": [{"copies": 4, "entries": [{"conditional": false, "effect": "t0", "family": "card_draw", "never": false,
   "node": "t0.i0", "quantity": {"kind": "up_to_n", "value": 1}, "section": "text"}], "number": "OP16-002"}],
 "copies": {"all": 11, "possible": 8, "unconditional": 4}, "leader": [], "population": 50,
 "seen_by_turn": {"first": {"1": {"cards_seen": 5, "possible": 0.59…, "unconditional": 0.35…}}, "second": {…}},
 "status": "measured", "unread": [{"number": "OP17-012", "state": "partial"}]}
```

<a id="effect-removal"></a>
## `effect_removal` — le retrait par effet

**Mesure** : les lignes rangées `removal` (K.O., défausse, retour en main, au deck ou à la Vie — un départ du terrain,
4.11) ou `resting` (épuiser, 4.4.1.2) dont la cible est un **Personnage** (2.2.4) **que l'adversaire peut posséder** :
propriétaire `opponents`, ou aucun propriétaire (« up to 1 Character » se choisit chez l'un ou l'autre). Une cible qui
est cette carte, une des vôtres, un pronom (une anaphore n'est jamais suivie, comme l'index ne la suit pas) ou autre
chose qu'un Personnage n'est pas comptée et va dans `excluded` avec sa raison (`owner:this`, `owner:your`, `anaphora`,
`not_character`). Chaque ligne comptée porte son **genre** (`kind` : `ko`, `trash`, `hand`, `deck_bottom`, `deck_top`,
`deck`, `life`, `rest`) et ses **bornes** (`bounds` : un maximum imprimé sur le coût, le coût de base, la puissance ou
la puissance de base de la cible, ou `total_cost` sur la somme des coûts des cibles). Exemplaires par genre
(`by_kind`) et par borne (`by_bound`, clef `characteristic_comparator_value`, `none` sans borne), dans les trois
groupes ; `seen_by_turn` comme ci-dessus. **Règle** : 4.11, 4.4.1.2, 2.2.4, 2.6, 2.7. **Ne mesure pas** : si une cible
de la borne existe chez l'adversaire (aucun deck adverse n'est lu) ; un retrait de Leader ou de Lieu ; la puissance
retirée par un malus (`power_gain` négatif n'est pas une famille).

<a id="effect-don-acceleration"></a>
## `effect_don_acceleration` — l'accélération en DON!!

**Mesure** : les lignes rangées `don_gain` (ajouter des DON!! du deck DON!!) et `don_return` (en renvoyer au deck
DON!!), chacune avec la quantité et l'état (`state` : `active`, `rested`, nul) que le nœud imprime ; leurs exemplaires
(`gain_copies`, `return_copies`). Puis, **à côté de `don_by_turn` et de `cost_curve` et sans les modifier**, pour chaque
coût imprimé du deck et chaque siège (`by_cost.{coût}.{siège}`) : `without`, le premier tour (1 à 10) où les DON!! du
tour paient ce coût sans effet (6.4.1 à 6.4.3) ; `at_best`, le premier tour où ils le paient **au mieux** avec **une
seule** résolution d'**un seul** effet de gain ; `by`, la carte qui donne `at_best` quand il est plus tôt que
`without` (nul sinon).

**« Au mieux » est un plafond, jamais une prévision** : l'effet se résout au premier tour où sa carte est payable (son
coût imprimé ; 0 pour le Leader, déjà sur le terrain), quelle que soit sa fenêtre ; les DON!! qu'il ajoute restent dans
la zone de Coût, redressées sauf indication contraire (3.9.3) — utilisables le tour même, ou au tour suivant quand
l'effet les épuise ; la zone de Coût ne dépasse jamais les 10 DON!! du deck DON!! (5.1.2) ; les gains d'un même effet
s'additionnent, ceux de deux effets jamais. Avec `D(T)` les DON!! du tour T, `k` le coût de la carte, `a` le gain et
`a⁺` sa part redressée, un coût `c` est payé au tour T si `D(T) ≥ c`, ou si l'effet s'est résolu à un tour `T₀ < T`
(`D(T₀) ≥ k`) et `min(D(T) + a, 10) ≥ c`, ou s'il se résout au tour T même et `min(D(T) + a⁺, 10) − k ≥ c`.

Un gain est **écarté du plafond** et nommé dans `not_in_best` quand il est un `[Déclenchement]` (`trigger`, 10.1.5),
impossible avec ce Leader (`never_with_leader`), sans quantité numérique (`amount_unread`), quand le même effet rend
aussi des DON!! (`also_returns`), ou quand sa carte n'imprime pas de coût (`no_cost`). **Règle** : 6.4.1 à 6.4.3, 3.9.3,
5.1.2, 2.7. **Ne mesure pas** : `[DON!! −X]`, qui est un coût et non un effet (10.2.10) ; les DON!! données (6.5.5) ;
deux gains cumulés ; la probabilité d'avoir la carte d'accélération en main au bon tour.
